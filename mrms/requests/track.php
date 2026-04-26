<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();
require_role(['student']);

 $user = current_user();
 $pdo = db();
 $studentId = (int)$user['id'];

 $q = isset($_GET['tracking']) ? trim((string)$_GET['tracking']) : '';
 $error = '';
 $found = null;

 if ($q !== '') {
     try {
         $stmt = $pdo->prepare('SELECT tracking_no, status, created_at FROM requests WHERE tracking_no = :t AND user_id = :uid LIMIT 1');
         $stmt->execute(['t' => $q, 'uid' => $studentId]);
         $found = $stmt->fetch();
         if ($found) {
             redirect(base_url('/requests/view.php?tracking=' . urlencode((string)$found['tracking_no'])));
         } else {
             $error = 'No request found for that tracking number.';
         }
     } catch (PDOException $ex) {
         $error = 'Unable to search right now.';
     }
 }

 $unreadNotifications = 0;
 try {
     $stmtUnread = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0');
     $stmtUnread->execute(['uid' => $studentId]);
     $unreadNotifications = (int)$stmtUnread->fetchColumn();
 } catch (PDOException $ex) {
     $unreadNotifications = 0;
 }

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Track Request - MRMS</title>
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
        .menu .nav-link.active{background:rgba(75,107,255,.18); color:#fff; border:1px solid rgba(75,107,255,.25);}
        .menu .nav-link i{width:18px; text-align:center;}
        .content{flex:1; display:flex; flex-direction:column;}
        .topbar{background:#fff; border-bottom:1px solid #e9eef7; padding:14px 22px; display:flex; align-items:center; justify-content:space-between;}
        .topbar .page-title{font-weight:800; font-size:1.05rem; margin:0;}
        .user-pill{display:flex; align-items:center; gap:10px; color:#1f2a44;}
        .panel{background:#fff; border:1px solid #eef2f8; border-radius:var(--card-radius); box-shadow:0 8px 22px rgba(16,24,40,.06);}
        @media (max-width: 767px){.app-shell{flex-direction:column;} .sidebar{width:100%;}}
    </style>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="<?= e(base_url('/dashboards/student.php')) ?>">
            <span class="logo"><i class="bi bi-tools"></i></span>
            <span>
                <div class="title">UNILAK Maintenance</div>
                <div class="subtitle">User Portal</div>
            </span>
        </a>

        <nav class="menu nav flex-column">
            <a class="nav-link" href="<?= e(base_url('/dashboards/student.php')) ?>"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a>
            <a class="nav-link" href="<?= e(base_url('/requests/create.php')) ?>"><i class="bi bi-plus-circle"></i><span>Submit Request</span></a>
            <a class="nav-link" href="<?= e(base_url('/requests/my_requests.php')) ?>"><i class="bi bi-card-list"></i><span>My Requests</span></a>
            <a class="nav-link active" href="<?= e(base_url('/requests/track.php')) ?>"><i class="bi bi-search"></i><span>Track Request</span></a>
            <a class="nav-link" href="<?= e(base_url('/student/notifications.php')) ?>"><i class="bi bi-bell"></i><span>Notifications</span></a>

            <div class="mt-3 pt-2 border-top" style="border-color: rgba(255,255,255,.10) !important;"></div>
            <a class="nav-link" href="<?= e(base_url('/profile/student.php')) ?>"><i class="bi bi-person"></i><span>My Profile</span></a>
            <a class="nav-link" href="<?= e(base_url('/auth/logout.php')) ?>"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a>
        </nav>
    </aside>

    <div class="content">
        <header class="topbar">
            <h1 class="page-title">Track Request</h1>
            <div class="user-pill">
                <a class="position-relative text-decoration-none" href="<?= e(base_url('/student/notifications.php')) ?>" style="color:inherit;">
                    <i class="bi bi-bell"></i>
                    <?php if ($unreadNotifications > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger" style="font-size:.65rem;">
                            <?= e((string)$unreadNotifications) ?>
                        </span>
                    <?php endif; ?>
                </a>
                <a class="btn btn-outline-primary btn-sm" href="<?= e(base_url('/dashboards/student.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Back</a>
            </div>
        </header>

        <main class="p-4">
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <div class="panel p-3">
                <div class="fw-bold mb-2">Enter Tracking Number</div>
                <form method="get" class="row g-2 align-items-end">
                    <div class="col-12 col-md-8">
                        <label class="form-label">Tracking #</label>
                        <input class="form-control" name="tracking" value="<?= e($q) ?>" placeholder="MR-YYMMDD-XXXXXX" required>
                    </div>
                    <div class="col-12 col-md-4 d-grid">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Search</button>
                    </div>
                </form>
                <div class="text-muted mt-2" style="font-size:.9rem;">Tip: You can find the tracking number in your request details and notifications.</div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
