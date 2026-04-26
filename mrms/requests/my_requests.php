<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();
require_role(['student']);

 $user = current_user();
 $pdo = db();
 $studentId = (int)$user['id'];

 $q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
 $status = isset($_GET['status']) ? trim((string)$_GET['status']) : '';
 $priority = isset($_GET['priority']) ? trim((string)$_GET['priority']) : '';

 $where = ['r.user_id = :uid'];
 $params = ['uid' => $studentId];

 if ($q !== '') {
     $where[] = '(r.tracking_no LIKE :q OR r.issue_title LIKE :q OR c.name LIKE :q2)';
     $params['q'] = '%' . $q . '%';
     $params['q2'] = '%' . $q . '%';
 }
 if ($status !== '' && in_array($status, ['pending', 'approved', 'in_progress', 'resolved', 'rejected'], true)) {
     $where[] = 'r.status = :status';
     $params['status'] = $status;
 }
 if ($priority !== '' && in_array($priority, ['urgent', 'high', 'medium', 'low'], true)) {
     $where[] = 'r.priority = :priority';
     $params['priority'] = $priority;
 }

 $sql = "SELECT r.tracking_no, r.issue_title, c.name AS category_name, r.priority, r.status, r.created_at
         FROM requests r
         JOIN categories c ON c.id = r.category_id
         WHERE " . implode(' AND ', $where) . "
         ORDER BY r.created_at DESC";

 $rows = [];
 try {
     $stmt = $pdo->prepare($sql);
     $stmt->execute($params);
     $rows = $stmt->fetchAll();
 } catch (PDOException $ex) {
     $rows = [];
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
    <title>My Requests - MRMS</title>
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
        .table thead th{font-size:.85rem; color:#5b6780; background:#fafbfe;}
        .badge-pri{font-weight:700;}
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
            <a class="nav-link active" href="<?= e(base_url('/requests/my_requests.php')) ?>"><i class="bi bi-card-list"></i><span>My Requests</span></a>
            <a class="nav-link" href="<?= e(base_url('/requests/track.php')) ?>"><i class="bi bi-search"></i><span>Track Request</span></a>
            <a class="nav-link" href="<?= e(base_url('/student/notifications.php')) ?>"><i class="bi bi-bell"></i><span>Notifications</span></a>

            <div class="mt-3 pt-2 border-top" style="border-color: rgba(255,255,255,.10) !important;"></div>
            <a class="nav-link" href="<?= e(base_url('/profile/student.php')) ?>"><i class="bi bi-person"></i><span>My Profile</span></a>
            <a class="nav-link" href="<?= e(base_url('/auth/logout.php')) ?>"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a>
        </nav>
    </aside>

    <div class="content">
        <header class="topbar">
            <h1 class="page-title">My Requests</h1>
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
            <div class="panel p-3 mb-3">
                <form class="row g-2 align-items-end" method="get">
                    <div class="col-12 col-md-5">
                        <label class="form-label">Search</label>
                        <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Tracking #, title or category">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="">All</option>
                            <?php foreach (['pending','approved','in_progress','resolved','rejected'] as $s): ?>
                                <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(str_replace('_',' ', $s)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label">Priority</label>
                        <select class="form-select" name="priority">
                            <option value="">All</option>
                            <?php foreach (['urgent','high','medium','low'] as $p): ?>
                                <option value="<?= e($p) ?>" <?= $priority === $p ? 'selected' : '' ?>><?= e(ucfirst($p)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-2 d-grid">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Filter</button>
                    </div>
                </form>
            </div>

            <div class="panel p-0">
                <div class="p-3 border-bottom" style="border-color:#eef2f8 !important;">
                    <div class="fw-bold">Requests</div>
                    <div class="text-muted" style="font-size:.9rem;">All your submitted requests.</div>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Request #</th>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Submitted</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$rows): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">No requests found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rows as $row): ?>
                                <tr>
                                    <td class="fw-semibold"><?= e((string)$row['tracking_no']) ?></td>
                                    <td><?= e((string)$row['issue_title']) ?></td>
                                    <td><?= e((string)$row['category_name']) ?></td>
                                    <td>
                                        <?php
                                            $pri = (string)$row['priority'];
                                            $priClass = 'text-bg-secondary';
                                            if ($pri === 'urgent') { $priClass = 'text-bg-danger'; }
                                            if ($pri === 'high') { $priClass = 'text-bg-warning'; }
                                            if ($pri === 'medium') { $priClass = 'text-bg-info'; }
                                            if ($pri === 'low') { $priClass = 'text-bg-secondary'; }
                                        ?>
                                        <span class="badge badge-pri <?= e($priClass) ?>"><?= e(ucfirst($pri)) ?></span>
                                    </td>
                                    <td><span class="badge text-bg-light border"><?= e(str_replace('_',' ', (string)$row['status'])) ?></span></td>
                                    <td><?= e(date('M j, Y', strtotime((string)$row['created_at']))) ?></td>
                                    <td class="text-end">
                                        <a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('/requests/view.php?tracking=' . urlencode((string)$row['tracking_no']))) ?>">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
