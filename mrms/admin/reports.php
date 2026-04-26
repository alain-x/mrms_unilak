<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();
require_role(['admin']);

 $pdo = db();

 $metrics = [
     'total_requests' => (int)$pdo->query("SELECT COUNT(*) FROM requests")->fetchColumn(),
     'pending' => (int)$pdo->query("SELECT COUNT(*) FROM requests WHERE status='pending'")->fetchColumn(),
     'approved' => (int)$pdo->query("SELECT COUNT(*) FROM requests WHERE status='approved'")->fetchColumn(),
     'in_progress' => (int)$pdo->query("SELECT COUNT(*) FROM requests WHERE status='in_progress'")->fetchColumn(),
     'resolved' => (int)$pdo->query("SELECT COUNT(*) FROM requests WHERE status='resolved'")->fetchColumn(),
     'rejected' => (int)$pdo->query("SELECT COUNT(*) FROM requests WHERE status='rejected'")->fetchColumn(),
     'urgent_open' => (int)$pdo->query("SELECT COUNT(*) FROM requests WHERE priority='urgent' AND status <> 'resolved'")->fetchColumn(),
 ];

 $trendStmt = $pdo->query(
     "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym,
             SUM(status='pending') AS pending,
             SUM(status='approved') AS approved,
             SUM(status='in_progress') AS in_progress,
             SUM(status='resolved') AS resolved,
             SUM(status='rejected') AS rejected,
             COUNT(*) AS total
      FROM requests
      WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
      GROUP BY ym
      ORDER BY ym ASC"
 );
 $trend = $trendStmt->fetchAll();

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reports & Analytics - MRMS</title>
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
        .stat{border-radius:var(--card-radius); border:1px solid #eef2f8; box-shadow:0 8px 22px rgba(16,24,40,.06); background:#fff; overflow:hidden;}
        .stat .inner{display:flex; align-items:center; justify-content:space-between; gap:12px; padding:16px;}
        .stat .k{font-size:.8rem; color:#63708b;}
        .stat .v{font-size:1.55rem; font-weight:900; color:#1f2a44; line-height:1.05;}
        .stat .ico{width:42px; height:42px; border-radius:14px; background:#f2f6ff; display:grid; place-items:center; color:#335dff;}
        .stat.border-accent{border-left:4px solid #4b6bff;}
        .stat.border-warn{border-left:4px solid #f6b400;}
        .stat.border-danger{border-left:4px solid #e11d48;}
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
            <a class="nav-link" href="<?= e(base_url('/admin/requests.php')) ?>"><i class="bi bi-folder2-open"></i><span>Request Management</span></a>
            <a class="nav-link" href="<?= e(base_url('/admin/users.php')) ?>"><i class="bi bi-people"></i><span>User Management</span></a>
            <a class="nav-link active" href="<?= e(base_url('/admin/reports.php')) ?>"><i class="bi bi-bar-chart"></i><span>Reports & Analytics</span></a>
            <a class="nav-link" href="<?= e(base_url('/admin/settings.php')) ?>"><i class="bi bi-gear"></i><span>Settings</span></a>
            <a class="nav-link" href="<?= e(base_url('/admin/support.php')) ?>"><i class="bi bi-life-preserver"></i><span>Support</span></a>
            <div class="mt-3 pt-2 border-top" style="border-color: rgba(255,255,255,.10) !important;"></div>
            <a class="nav-link" href="<?= e(base_url('/profile/admin.php')) ?>"><i class="bi bi-person"></i><span>My Profile</span></a>
            <a class="nav-link" href="<?= e(base_url('/auth/logout.php')) ?>"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a>
        </nav>
    </aside>

    <div class="content">
        <header class="topbar">
            <h1 class="page-title">Reports & Analytics</h1>
            <a class="btn btn-outline-primary btn-sm" href="<?= e(base_url('/dashboards/admin.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Back</a>
        </header>

        <main class="p-4">
            <div class="row g-3">
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="stat border-accent"><div class="inner">
                        <div><div class="k">Total Requests</div><div class="v"><?= e((string)$metrics['total_requests']) ?></div></div>
                        <div class="ico"><i class="bi bi-clipboard-check"></i></div>
                    </div></div>
                </div>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="stat border-warn"><div class="inner">
                        <div><div class="k">Pending</div><div class="v"><?= e((string)$metrics['pending']) ?></div></div>
                        <div class="ico" style="color:#f6b400;background:#fff7e0;"><i class="bi bi-hourglass-split"></i></div>
                    </div></div>
                </div>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="stat border-accent"><div class="inner">
                        <div><div class="k">In Progress</div><div class="v"><?= e((string)$metrics['in_progress']) ?></div></div>
                        <div class="ico"><i class="bi bi-arrow-repeat"></i></div>
                    </div></div>
                </div>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="stat border-danger"><div class="inner">
                        <div><div class="k">Urgent Open</div><div class="v"><?= e((string)$metrics['urgent_open']) ?></div></div>
                        <div class="ico" style="color:#e11d48;background:#ffe8ee;"><i class="bi bi-exclamation-triangle"></i></div>
                    </div></div>
                </div>

                <div class="col-12">
                    <div class="panel p-3">
                        <div class="fw-bold mb-2">Request Trends (Last 6 Months)</div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Month</th>
                                        <th>Total</th>
                                        <th>Pending</th>
                                        <th>Approved</th>
                                        <th>In Progress</th>
                                        <th>Resolved</th>
                                        <th>Rejected</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if (!$trend): ?>
                                    <tr><td colspan="7" class="text-center text-muted py-4">No data yet.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($trend as $t): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= e((string)$t['ym']) ?></td>
                                            <td><?= e((string)$t['total']) ?></td>
                                            <td><?= e((string)$t['pending']) ?></td>
                                            <td><?= e((string)$t['approved']) ?></td>
                                            <td><?= e((string)$t['in_progress']) ?></td>
                                            <td><?= e((string)$t['resolved']) ?></td>
                                            <td><?= e((string)$t['rejected']) ?></td>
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
