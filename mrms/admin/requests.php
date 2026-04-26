<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();
require_role(['admin']);

 $pdo = db();
 $status = isset($_GET['status']) ? trim((string)$_GET['status']) : '';
 $priority = isset($_GET['priority']) ? trim((string)$_GET['priority']) : '';
 $q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';

 $where = [];
 $params = [];

 if ($status !== '' && in_array($status, ['pending', 'approved', 'in_progress', 'resolved', 'rejected'], true)) {
     $where[] = 'r.status = :status';
     $params['status'] = $status;
 }
 if ($priority !== '' && in_array($priority, ['urgent', 'high', 'medium', 'low'], true)) {
     $where[] = 'r.priority = :priority';
     $params['priority'] = $priority;
 }
 if ($q !== '') {
     $where[] = '(r.tracking_no LIKE :q OR r.issue_title LIKE :q OR u.full_name LIKE :q)';
     $params['q'] = '%' . $q . '%';
 }

 $sql = "SELECT r.id, r.tracking_no, r.issue_title, r.priority, r.status, r.created_at,
                c.name AS category_name,
                u.full_name AS requester_name,
                s.full_name AS staff_name
         FROM requests r
         JOIN users u ON u.id = r.user_id
         JOIN categories c ON c.id = r.category_id
         LEFT JOIN users s ON s.id = r.assigned_staff_id";
 if ($where) {
     $sql .= ' WHERE ' . implode(' AND ', $where);
 }
 $sql .= ' ORDER BY r.created_at DESC LIMIT 200';

 $stmt = $pdo->prepare($sql);
 $stmt->execute($params);
 $rows = $stmt->fetchAll();

 $counts = [
     'pending' => (int)$pdo->query("SELECT COUNT(*) FROM requests WHERE status='pending'")->fetchColumn(),
     'approved' => (int)$pdo->query("SELECT COUNT(*) FROM requests WHERE status='approved'")->fetchColumn(),
     'in_progress' => (int)$pdo->query("SELECT COUNT(*) FROM requests WHERE status='in_progress'")->fetchColumn(),
     'resolved' => (int)$pdo->query("SELECT COUNT(*) FROM requests WHERE status='resolved'")->fetchColumn(),
     'rejected' => (int)$pdo->query("SELECT COUNT(*) FROM requests WHERE status='rejected'")->fetchColumn(),
 ];

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Request Management - MRMS</title>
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
        .table thead th{font-size:.85rem; color:#5b6780; background:#fafbfe;}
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
            <a class="nav-link active" href="<?= e(base_url('/admin/requests.php')) ?>"><i class="bi bi-folder2-open"></i><span>Request Management</span></a>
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
            <h1 class="page-title">Request Management</h1>
            <a class="btn btn-outline-primary btn-sm" href="<?= e(base_url('/dashboards/admin.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Back</a>
        </header>

        <main class="p-4">
            <div class="row g-3">
                <div class="col-12">
                    <div class="panel p-3">
                        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-sm btn-light border" href="<?= e(base_url('/admin/requests.php')) ?>">All</a>
                                <a class="btn btn-sm btn-light border" href="<?= e(base_url('/admin/requests.php?status=pending')) ?>">Pending (<?= e((string)$counts['pending']) ?>)</a>
                                <a class="btn btn-sm btn-light border" href="<?= e(base_url('/admin/requests.php?status=approved')) ?>">Approved (<?= e((string)$counts['approved']) ?>)</a>
                                <a class="btn btn-sm btn-light border" href="<?= e(base_url('/admin/requests.php?status=in_progress')) ?>">In Progress (<?= e((string)$counts['in_progress']) ?>)</a>
                                <a class="btn btn-sm btn-light border" href="<?= e(base_url('/admin/requests.php?status=resolved')) ?>">Resolved (<?= e((string)$counts['resolved']) ?>)</a>
                                <a class="btn btn-sm btn-light border" href="<?= e(base_url('/admin/requests.php?status=rejected')) ?>">Rejected (<?= e((string)$counts['rejected']) ?>)</a>
                            </div>

                            <form class="d-flex flex-wrap gap-2" method="get">
                                <select class="form-select form-select-sm" name="status" style="width:160px;">
                                    <option value="" <?= $status === '' ? 'selected' : '' ?>>All Status</option>
                                    <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Approved</option>
                                    <option value="in_progress" <?= $status === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                                    <option value="resolved" <?= $status === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                                    <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                </select>
                                <select class="form-select form-select-sm" name="priority" style="width:160px;">
                                    <option value="" <?= $priority === '' ? 'selected' : '' ?>>All Priority</option>
                                    <option value="urgent" <?= $priority === 'urgent' ? 'selected' : '' ?>>Urgent</option>
                                    <option value="high" <?= $priority === 'high' ? 'selected' : '' ?>>High</option>
                                    <option value="medium" <?= $priority === 'medium' ? 'selected' : '' ?>>Medium</option>
                                    <option value="low" <?= $priority === 'low' ? 'selected' : '' ?>>Low</option>
                                </select>
                                <div class="input-group input-group-sm" style="width:260px;">
                                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                                    <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search tracking/title/name">
                                </div>
                                <button class="btn btn-sm btn-primary" type="submit">Filter</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <div class="panel p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Tracking #</th>
                                        <th>Title</th>
                                        <th>Category</th>
                                        <th>Requester</th>
                                        <th>Priority</th>
                                        <th>Status</th>
                                        <th>Assigned</th>
                                        <th>Submitted</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if (!$rows): ?>
                                    <tr>
                                        <td colspan="9" class="text-center text-muted py-4">No requests found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($rows as $r): ?>
                                        <?php
                                            $pri = (string)$r['priority'];
                                            $priClass = 'text-bg-secondary';
                                            if ($pri === 'urgent') { $priClass = 'text-bg-danger'; }
                                            if ($pri === 'high') { $priClass = 'text-bg-warning'; }
                                            if ($pri === 'medium') { $priClass = 'text-bg-info'; }
                                            if ($pri === 'low') { $priClass = 'text-bg-secondary'; }

                                            $st = (string)$r['status'];
                                            $stClass = 'text-bg-light border';
                                            if ($st === 'pending') { $stClass = 'text-bg-warning'; }
                                            if ($st === 'approved') { $stClass = 'text-bg-primary'; }
                                            if ($st === 'in_progress') { $stClass = 'text-bg-info'; }
                                            if ($st === 'resolved') { $stClass = 'text-bg-success'; }
                                            if ($st === 'rejected') { $stClass = 'text-bg-danger'; }
                                        ?>
                                        <tr>
                                            <td class="fw-semibold"><?= e($r['tracking_no']) ?></td>
                                            <td><?= e($r['issue_title']) ?></td>
                                            <td><?= e($r['category_name']) ?></td>
                                            <td><?= e($r['requester_name']) ?></td>
                                            <td><span class="badge <?= e($priClass) ?>" style="font-weight:700;">
                                                <?= e(ucfirst($pri)) ?>
                                            </span></td>
                                            <td><span class="badge <?= e($stClass) ?>" style="font-weight:700;">
                                                <?= e(str_replace('_', ' ', $st)) ?>
                                            </span></td>
                                            <td><?= e((string)($r['staff_name'] ?? '—')) ?></td>
                                            <td><?= e(date('M j, Y', strtotime((string)$r['created_at']))) ?></td>
                                            <td class="text-end">
                                                <a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('/admin/request_view.php?tracking=' . urlencode((string)$r['tracking_no']))) ?>">View</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
</body>
</html>
