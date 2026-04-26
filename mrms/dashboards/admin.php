<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();
require_role(['admin']);

$user = current_user();

 $pdo = db();

$totalRequests = (int)$pdo->query("SELECT COUNT(*) FROM requests")->fetchColumn();
$pendingRequests = (int)$pdo->query("SELECT COUNT(*) FROM requests WHERE status = 'pending'")->fetchColumn();
$inProgressRequests = (int)$pdo->query("SELECT COUNT(*) FROM requests WHERE status = 'in_progress'")->fetchColumn();
$completedRequests = (int)$pdo->query("SELECT COUNT(*) FROM requests WHERE status = 'resolved'")->fetchColumn();
$urgentIssues = (int)$pdo->query("SELECT COUNT(*) FROM requests WHERE priority = 'urgent' AND status <> 'resolved'")->fetchColumn();
$highPriority = (int)$pdo->query("SELECT COUNT(*) FROM requests WHERE priority = 'high' AND status <> 'resolved'")->fetchColumn();
$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();
$staffMembers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'staff' AND is_active = 1")->fetchColumn();

$unreadNotifications = 0;
try {
    $stmtUnread = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0');
    $stmtUnread->execute(['uid' => (int)$user['id']]);
    $unreadNotifications = (int)$stmtUnread->fetchColumn();
} catch (PDOException $ex) {
    $unreadNotifications = 0;
}

$trendTotalsByYm = [];
try {
    $trendStmt = $pdo->query(
        "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym,
                COUNT(*) AS total
         FROM requests
         WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
         GROUP BY ym
         ORDER BY ym ASC"
    );
    $trendRows = $trendStmt->fetchAll();
    foreach ($trendRows as $tr) {
        $trendTotalsByYm[(string)$tr['ym']] = (int)$tr['total'];
    }
} catch (PDOException $ex) {
    $trendTotalsByYm = [];
}

$trendLabels = [];
$trendTotals = [];
$start = new DateTimeImmutable('first day of this month');
for ($i = 5; $i >= 0; $i--) {
    $m = $start->modify('-' . $i . ' months');
    $ym = $m->format('Y-m');
    $trendLabels[] = $ym;
    $trendTotals[] = (int)($trendTotalsByYm[$ym] ?? 0);
}

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard - MRMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root{
            --sb-bg:#0b1e3a;
            --sb-bg-2:#07162d;
            --sb-accent:#f6b400;
            --card-radius:16px;
        }
        body{background:#f5f7fb;}
        .app-shell{min-height:100vh; display:flex;}
        .sidebar{
            width:260px;
            background:linear-gradient(180deg,var(--sb-bg),var(--sb-bg-2));
            color:#dbe6ff;
            padding:18px 14px;
        }
        .brand{
            display:flex; align-items:center; gap:10px;
            color:#fff; text-decoration:none;
            padding:10px 12px; border-radius:12px;
        }
        .brand .logo{
            width:36px; height:36px; border-radius:10px;
            background:rgba(255,255,255,.08);
            display:grid; place-items:center;
            border:1px solid rgba(255,255,255,.10);
        }
        .brand .title{font-weight:800; letter-spacing:.2px; line-height:1.05;}
        .brand .subtitle{font-size:.78rem; opacity:.8;}

        .menu{margin-top:16px;}
        .menu .nav-link{
            color:#dbe6ff; border-radius:12px;
            padding:10px 12px;
            display:flex; align-items:center; gap:10px;
        }
        .menu .nav-link:hover{background:rgba(255,255,255,.07); color:#fff;}
        .menu .nav-link.active{
            background:rgba(246,180,0,.15);
            color:#fff;
            border:1px solid rgba(246,180,0,.25);
        }
        .menu .nav-link i{width:18px; text-align:center;}

        .content{flex:1; display:flex; flex-direction:column;}
        .topbar{
            background:#fff;
            border-bottom:1px solid #e9eef7;
            padding:14px 22px;
            display:flex; align-items:center; justify-content:space-between;
        }
        .topbar .page-title{font-weight:800; font-size:1.05rem; margin:0;}
        .user-pill{display:flex; align-items:center; gap:10px; color:#1f2a44;}
        .user-pill .avatar{
            width:34px; height:34px; border-radius:50%;
            display:grid; place-items:center;
            background:#1f2a44; color:#fff;
            font-weight:800; font-size:.9rem;
        }
        .stat{
            border-radius:var(--card-radius);
            border:1px solid #eef2f8;
            box-shadow:0 8px 22px rgba(16,24,40,.06);
            background:#fff;
            overflow:hidden;
        }
        .stat .inner{display:flex; align-items:center; justify-content:space-between; gap:12px; padding:16px;}
        .stat .k{font-size:.8rem; color:#63708b;}
        .stat .v{font-size:1.55rem; font-weight:900; color:#1f2a44; line-height:1.05;}
        .stat .hint{font-size:.78rem; color:#8a97af;}
        .stat .ico{
            width:42px; height:42px; border-radius:14px;
            background:#f2f6ff;
            display:grid; place-items:center;
            color:#335dff;
        }
        .stat.border-accent{border-left:4px solid #4b6bff;}
        .stat.border-warn{border-left:4px solid #f6b400;}
        .stat.border-ok{border-left:4px solid #26a269;}
        .stat.border-danger{border-left:4px solid #e11d48;}

        .panel{
            background:#fff;
            border:1px solid #eef2f8;
            border-radius:var(--card-radius);
            box-shadow:0 8px 22px rgba(16,24,40,.06);
        }
        .chart-box{height:260px; border-radius:12px; background:linear-gradient(180deg,#ffffff,#f7f9ff); border:1px dashed #d7deef; padding:10px;}
        @media (max-width: 991px){
            .sidebar{width:230px;}
        }
        @media (max-width: 767px){
            .app-shell{flex-direction:column;}
            .sidebar{width:100%;}
        }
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
            <a class="nav-link active" href="<?= e(base_url('/dashboards/admin.php')) ?>"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a>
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
            <h1 class="page-title">Admin Dashboard</h1>
            <div class="user-pill">
                <a class="position-relative text-decoration-none" href="<?= e(base_url('/admin/notifications.php')) ?>" style="color:inherit;">
                    <i class="bi bi-bell"></i>
                    <?php if ($unreadNotifications > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger" style="font-size:.65rem;">
                            <?= e((string)$unreadNotifications) ?>
                        </span>
                    <?php endif; ?>
                </a>
                <span class="text-muted">Welcome, <?= e($user['full_name']) ?></span>
                <span class="avatar"><?= e(strtoupper(substr((string)$user['full_name'], 0, 1))) ?></span>
            </div>
        </header>

        <main class="p-4">
            <div class="row g-3">
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="stat border-accent"><div class="inner">
                        <div>
                            <div class="k">Total Requests</div>
                            <div class="v"><?= e((string)$totalRequests) ?></div>
                            <div class="hint">All time</div>
                        </div>
                        <div class="ico"><i class="bi bi-clipboard-check"></i></div>
                    </div></div>
                </div>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="stat border-warn"><div class="inner">
                        <div>
                            <div class="k">Pending</div>
                            <div class="v"><?= e((string)$pendingRequests) ?></div>
                            <div class="hint">Awaiting approval</div>
                        </div>
                        <div class="ico" style="color:#f6b400;background:#fff7e0;"><i class="bi bi-hourglass-split"></i></div>
                    </div></div>
                </div>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="stat border-accent"><div class="inner">
                        <div>
                            <div class="k">In Progress</div>
                            <div class="v"><?= e((string)$inProgressRequests) ?></div>
                            <div class="hint">Being handled</div>
                        </div>
                        <div class="ico"><i class="bi bi-arrow-repeat"></i></div>
                    </div></div>
                </div>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="stat border-ok"><div class="inner">
                        <div>
                            <div class="k">Completed</div>
                            <div class="v"><?= e((string)$completedRequests) ?></div>
                            <div class="hint">Successfully resolved</div>
                        </div>
                        <div class="ico" style="color:#26a269;background:#eaf7f0;"><i class="bi bi-check2-circle"></i></div>
                    </div></div>
                </div>

                <div class="col-12 col-md-6 col-xl-3">
                    <div class="stat border-danger"><div class="inner">
                        <div>
                            <div class="k">Urgent Issues</div>
                            <div class="v"><?= e((string)$urgentIssues) ?></div>
                            <div class="hint">Need immediate attention</div>
                        </div>
                        <div class="ico" style="color:#e11d48;background:#ffe8ee;"><i class="bi bi-exclamation-triangle"></i></div>
                    </div></div>
                </div>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="stat border-warn"><div class="inner">
                        <div>
                            <div class="k">High Priority</div>
                            <div class="v"><?= e((string)$highPriority) ?></div>
                            <div class="hint">Critical issues</div>
                        </div>
                        <div class="ico" style="color:#f6b400;background:#fff7e0;"><i class="bi bi-arrow-up"></i></div>
                    </div></div>
                </div>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="stat border-accent"><div class="inner">
                        <div>
                            <div class="k">Total Users</div>
                            <div class="v"><?= e((string)$totalUsers) ?></div>
                            <div class="hint">Active accounts</div>
                        </div>
                        <div class="ico"><i class="bi bi-people"></i></div>
                    </div></div>
                </div>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="stat border-accent"><div class="inner">
                        <div>
                            <div class="k">Staff Members</div>
                            <div class="v"><?= e((string)$staffMembers) ?></div>
                            <div class="hint">Maintenance team</div>
                        </div>
                        <div class="ico"><i class="bi bi-person-badge"></i></div>
                    </div></div>
                </div>

                <div class="col-12">
                    <div class="panel p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="fw-bold">Request Trends (Last 6 Months)</div>
                            <div class="text-muted" style="font-size:.85rem;"> </div>
                        </div>
                        <div class="chart-box">
                            <canvas id="trendChart" style="width:100%;height:100%;"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    (function () {
        var ctx = document.getElementById('trendChart');
        if (!ctx) return;

        var labels = <?= json_encode($trendLabels, JSON_UNESCAPED_SLASHES) ?>;
        var totals = <?= json_encode($trendTotals, JSON_UNESCAPED_SLASHES) ?>;

        var data = {
            labels: labels,
            datasets: [{
                label: 'Requests',
                data: totals,
                borderColor: '#4b6bff',
                backgroundColor: 'rgba(75, 107, 255, 0.15)',
                fill: true,
                tension: 0.35,
                pointRadius: 3,
                pointHoverRadius: 5
            }]
        };

        new Chart(ctx, {
            type: 'line',
            data: data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { intersect: false, mode: 'index' }
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { precision: 0 } }
                }
            }
        });
    })();
</script>
</body>
</html>
