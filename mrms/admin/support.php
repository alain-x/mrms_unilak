<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();
require_role(['admin']);

 $pdo = db();

 $logs = [];
 try {
     $logsStmt = $pdo->query(
         "SELECT l.id, l.action, l.details, l.created_at, u.full_name
          FROM logs l
          LEFT JOIN users u ON u.id = l.user_id
          ORDER BY l.created_at DESC
          LIMIT 100"
     );
     $logs = $logsStmt->fetchAll();
 } catch (PDOException $ex) {
     $logs = [];
 }

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Support - MRMS</title>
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
            <a class="nav-link" href="<?= e(base_url('/admin/requests.php')) ?>"><i class="bi bi-folder2-open"></i><span>Request Management</span></a>
            <a class="nav-link" href="<?= e(base_url('/admin/users.php')) ?>"><i class="bi bi-people"></i><span>User Management</span></a>
            <a class="nav-link" href="<?= e(base_url('/admin/reports.php')) ?>"><i class="bi bi-bar-chart"></i><span>Reports & Analytics</span></a>
            <a class="nav-link" href="<?= e(base_url('/admin/settings.php')) ?>"><i class="bi bi-gear"></i><span>Settings</span></a>
            <a class="nav-link active" href="<?= e(base_url('/admin/support.php')) ?>"><i class="bi bi-life-preserver"></i><span>Support</span></a>
            <div class="mt-3 pt-2 border-top" style="border-color: rgba(255,255,255,.10) !important;"></div>
            <a class="nav-link" href="<?= e(base_url('/profile/admin.php')) ?>"><i class="bi bi-person"></i><span>My Profile</span></a>
            <a class="nav-link" href="<?= e(base_url('/auth/logout.php')) ?>"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a>
        </nav>
    </aside>

    <div class="content">
        <header class="topbar">
            <h1 class="page-title">Support</h1>
            <a class="btn btn-outline-primary btn-sm" href="<?= e(base_url('/dashboards/admin.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Back</a>
        </header>

        <main class="p-4">
            <div class="row g-3">
                <div class="col-12 col-xl-5">
                    <div class="panel p-3">
                        <div class="fw-bold mb-2">Help & Contact</div>
                        <div class="text-muted mb-2">If users are unable to login or track requests, verify database connection and account status.</div>
                        <div class="mb-2"><i class="bi bi-envelope me-2"></i><span class="text-muted">Email:</span> <span class="fw-semibold">support@unilak.ac.rw</span></div>
                        <div class="mb-0"><i class="bi bi-telephone me-2"></i><span class="text-muted">Phone:</span> <span class="fw-semibold">+250 7XX XXX XXX</span></div>
                    </div>

                    <div class="panel p-3 mt-3">
                        <div class="fw-bold mb-2">FAQ</div>
                        <div class="accordion" id="faqAcc">
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="h1">
                                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#c1" aria-expanded="true" aria-controls="c1">
                                        Users cannot login
                                    </button>
                                </h2>
                                <div id="c1" class="accordion-collapse collapse show" aria-labelledby="h1" data-bs-parent="#faqAcc">
                                    <div class="accordion-body text-muted">
                                        Check if the account is active, verify the password, and confirm the DB credentials in config/config.php.
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="h2">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#c2" aria-expanded="false" aria-controls="c2">
                                        Requests are not appearing
                                    </button>
                                </h2>
                                <div id="c2" class="accordion-collapse collapse" aria-labelledby="h2" data-bs-parent="#faqAcc">
                                    <div class="accordion-body text-muted">
                                        Ensure the requests table exists and that users are creating requests using the correct portal.
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="h3">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#c3" aria-expanded="false" aria-controls="c3">
                                        How to assign staff
                                    </button>
                                </h2>
                                <div id="c3" class="accordion-collapse collapse" aria-labelledby="h3" data-bs-parent="#faqAcc">
                                    <div class="accordion-body text-muted">
                                        Go to Request Management, open the request, then select a staff member and click Update Assignment.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-xl-7">
                    <div class="panel p-3">
                        <div class="fw-bold mb-2">System Activity (Last 100)</div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Time</th>
                                        <th>User</th>
                                        <th>Action</th>
                                        <th>Details</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if (!$logs): ?>
                                    <tr><td colspan="4" class="text-center text-muted py-4">No logs available.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($logs as $l): ?>
                                        <tr>
                                            <td style="white-space:nowrap;"><?= e(date('M j, Y H:i', strtotime((string)$l['created_at']))) ?></td>
                                            <td><?= e((string)($l['full_name'] ?? 'System')) ?></td>
                                            <td class="fw-semibold"><?= e((string)$l['action']) ?></td>
                                            <td class="text-muted"><?= e((string)($l['details'] ?? '')) ?></td>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
