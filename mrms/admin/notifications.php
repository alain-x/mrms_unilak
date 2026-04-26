<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();
require_role(['admin']);

$user = current_user();
$pdo = db();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? trim((string)$_POST['action']) : '';

    try {
        if ($action === 'mark_read') {
            $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :uid');
                $stmt->execute(['id' => $id, 'uid' => (int)$user['id']]);
                $success = 'Notification marked as read.';
            }
        } elseif ($action === 'mark_all_read') {
            $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :uid');
            $stmt->execute(['uid' => (int)$user['id']]);
            $success = 'All notifications marked as read.';
        }
    } catch (PDOException $ex) {
        $error = 'Unable to update notifications.';
    }
}

$notifications = [];
$unreadCount = 0;
try {
    $stmtUnread = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0');
    $stmtUnread->execute(['uid' => (int)$user['id']]);
    $unreadCount = (int)$stmtUnread->fetchColumn();

    $stmt = $pdo->prepare('SELECT id, title, message, is_read, created_at FROM notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT 100');
    $stmt->execute(['uid' => (int)$user['id']]);
    $notifications = $stmt->fetchAll();
} catch (PDOException $ex) {
    $notifications = [];
    $unreadCount = 0;
}

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Notifications - MRMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root{--sb-bg:#0b1e3a;--sb-bg-2:#07162d;--card-radius:16px;}
        body{background:#f5f7fb;}
        .app-shell{min-height:100vh; display:flex;}
        .sidebar{width:260px; background:linear-gradient(180deg,var(--sb-bg),var(--sb-bg-2)); color:#dbe6ff; padding:18px 14px;}
        .brand{display:flex; align-items:center; gap:10px; color:#fff; text-decoration:none; padding:10px 12px; border-radius:12px;}
        .brand .logo{width:36px; height:36px; border-radius:10px; background:rgba(255,255,255,.08); display:grid; place-items:center; border:1px solid rgba(255,255,255,.10);}
        .brand .title{font-weight:800; letter-spacing:.2px; line-height:1.05;}
        .brand .subtitle{font-size:.78rem; opacity:.8;}
        .menu{margin-top:16px;}
        .menu .nav-link{color:#dbe6ff; border-radius:12px; padding:10px 12px; display:flex; align-items:center; gap:10px;}
        .menu .nav-link:hover{background:rgba(255,255,255,.07); color:#fff;}
        .menu .nav-link.active{background:rgba(246,180,0,.15); color:#fff; border:1px solid rgba(246,180,0,.25);}
        .menu .nav-link i{width:18px; text-align:center;}
        .content{flex:1; display:flex; flex-direction:column;}
        .topbar{background:#fff; border-bottom:1px solid #e9eef7; padding:14px 22px; display:flex; align-items:center; justify-content:space-between;}
        .topbar .page-title{font-weight:800; font-size:1.05rem; margin:0;}
        .panel{background:#fff; border:1px solid #eef2f8; border-radius:var(--card-radius); box-shadow:0 8px 22px rgba(16,24,40,.06);}
        .notif{border:1px solid #eef2f8; border-radius:14px; padding:14px;}
        .notif.unread{border-color:#dbe6ff; background:#f2f6ff;}
        .notif .t{font-weight:800; color:#1f2a44;}
        .notif .m{color:#5b6780; white-space:pre-wrap;}
        .notif .meta{font-size:.85rem; color:#7b88a3;}
        @media (max-width: 767px){.app-shell{flex-direction:column;} .sidebar{width:100%;}}
    </style>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="<?= e(base_url('/dashboards/admin.php')) ?>">
            <span class="logo"><i class="bi bi-bank2"></i></span>
            <span>
                <div class="title">UNILAK Admin</div>
                <div class="subtitle">Maintenance System</div>
            </span>
        </a>

        <nav class="menu nav flex-column">
            <a class="nav-link" href="<?= e(base_url('/dashboards/admin.php')) ?>"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a>
            <a class="nav-link" href="<?= e(base_url('/admin/requests.php')) ?>"><i class="bi bi-folder2-open"></i><span>Request Management</span></a>
            <a class="nav-link" href="<?= e(base_url('/admin/users.php')) ?>"><i class="bi bi-people"></i><span>User Management</span></a>
            <a class="nav-link" href="<?= e(base_url('/admin/reports.php')) ?>"><i class="bi bi-bar-chart"></i><span>Reports & Analytics</span></a>
            <a class="nav-link" href="<?= e(base_url('/admin/settings.php')) ?>"><i class="bi bi-gear"></i><span>Settings</span></a>
            <a class="nav-link" href="<?= e(base_url('/admin/support.php')) ?>"><i class="bi bi-life-preserver"></i><span>Support</span></a>
            <div class="mt-3 pt-2 border-top" style="border-color: rgba(255,255,255,.10) !important;"></div>
            <a class="nav-link" href="<?= e(base_url('/profile/admin.php')) ?>"><i class="bi bi-person"></i><span>My Profile</span></a>
            <a class="nav-link" href="<?= e(base_url('/auth/logout.php')) ?>"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a>
        </nav>
    </aside>

    <div class="content">
        <header class="topbar">
            <h1 class="page-title">Notifications</h1>
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted" style="font-size:.9rem;">Unread: <span class="fw-bold"><?= e((string)$unreadCount) ?></span></span>
                <a class="btn btn-outline-primary btn-sm" href="<?= e(base_url('/dashboards/admin.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Back</a>
            </div>
        </header>

        <main class="p-4">
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>
            <?php if ($success !== ''): ?>
                <div class="alert alert-success"><?= e($success) ?></div>
            <?php endif; ?>

            <div class="panel p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="fw-bold">Recent notifications (last 100)</div>
                    <form method="post" class="m-0">
                        <input type="hidden" name="action" value="mark_all_read">
                        <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-check2-all me-1"></i>Mark all read</button>
                    </form>
                </div>

                <?php if (!$notifications): ?>
                    <div class="text-muted py-4 text-center">No notifications available.</div>
                <?php else: ?>
                    <div class="d-grid gap-2">
                        <?php foreach ($notifications as $n): ?>
                            <div class="notif <?= ((int)$n['is_read'] === 0) ? 'unread' : '' ?>">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <div class="t"><?= e((string)$n['title']) ?></div>
                                        <div class="meta mt-1"><i class="bi bi-clock me-1"></i><?= e(date('M j, Y H:i', strtotime((string)$n['created_at']))) ?></div>
                                    </div>
                                    <?php if ((int)$n['is_read'] === 0): ?>
                                        <form method="post" class="m-0">
                                            <input type="hidden" name="action" value="mark_read">
                                            <input type="hidden" name="id" value="<?= e((string)$n['id']) ?>">
                                            <button class="btn btn-sm btn-outline-primary" type="submit">Mark read</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                                <div class="m mt-2"><?= e((string)$n['message']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
