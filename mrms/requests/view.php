<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();
require_role(['student']);

 $user = current_user();
 $pdo = db();
 $studentId = (int)$user['id'];

 $tracking = isset($_GET['tracking']) ? trim((string)$_GET['tracking']) : '';
 if ($tracking === '') {
     redirect(base_url('/requests/my_requests.php'));
 }

 $stmt = $pdo->prepare(
     "SELECT r.*, c.name AS category_name,
             s.full_name AS staff_name, s.identifier AS staff_identifier
      FROM requests r
      JOIN categories c ON c.id = r.category_id
      LEFT JOIN users s ON s.id = r.assigned_staff_id
      WHERE r.tracking_no = :t AND r.user_id = :uid
      LIMIT 1"
 );
 $stmt->execute(['t' => $tracking, 'uid' => $studentId]);
 $req = $stmt->fetch();

 if (!$req) {
     http_response_code(404);
     echo 'Request not found.';
     exit;
 }

 $unreadNotifications = 0;
 try {
     $stmtUnread = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0');
     $stmtUnread->execute(['uid' => $studentId]);
     $unreadNotifications = (int)$stmtUnread->fetchColumn();
 } catch (PDOException $ex) {
     $unreadNotifications = 0;
 }

 $photoUrl = '';
 if (!empty($req['photo_path'])) {
     $photoUrl = base_url('/public/' . ltrim((string)$req['photo_path'], '/'));
 }

 $proofUrl = '';
 if (!empty($req['proof_photo_path'])) {
     $proofUrl = base_url('/public/' . ltrim((string)$req['proof_photo_path'], '/'));
 }

 $status = (string)($req['status'] ?? 'pending');
 $steps = [
     'pending' => ['label' => 'Received', 'states' => ['pending','approved','in_progress','resolved','rejected']],
     'in_progress' => ['label' => 'In Progress', 'states' => ['in_progress','resolved']],
     'resolved' => ['label' => 'Resolved', 'states' => ['resolved']],
 ];

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>View Request - MRMS</title>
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
            <h1 class="page-title">Request <?= e((string)$req['tracking_no']) ?></h1>
            <div class="user-pill">
                <a class="position-relative text-decoration-none" href="<?= e(base_url('/student/notifications.php')) ?>" style="color:inherit;">
                    <i class="bi bi-bell"></i>
                    <?php if ($unreadNotifications > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger" style="font-size:.65rem;">
                            <?= e((string)$unreadNotifications) ?>
                        </span>
                    <?php endif; ?>
                </a>
                <a class="btn btn-outline-primary btn-sm" href="<?= e(base_url('/requests/my_requests.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Back</a>
            </div>
        </header>

        <main class="p-4">
            <div class="row g-3">
                <div class="col-12 col-xl-7">
                    <div class="panel p-3 mb-3">
                        <div class="fw-bold mb-2">Progress</div>
                        <?php if ($status === 'rejected'): ?>
                            <div class="alert alert-danger mb-0">This request was rejected.</div>
                        <?php else: ?>
                            <div class="row g-2">
                                <div class="col-12 col-md-4">
                                    <div class="p-2 border rounded-3 <?= in_array($status, $steps['pending']['states'], true) ? 'bg-light' : '' ?>">
                                        <div class="fw-semibold">1. <?= e($steps['pending']['label']) ?></div>
                                        <div class="text-muted" style="font-size:.9rem;">Submitted</div>
                                    </div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <div class="p-2 border rounded-3 <?= in_array($status, $steps['in_progress']['states'], true) ? 'bg-light' : '' ?>">
                                        <div class="fw-semibold">2. <?= e($steps['in_progress']['label']) ?></div>
                                        <div class="text-muted" style="font-size:.9rem;">Work ongoing</div>
                                    </div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <div class="p-2 border rounded-3 <?= in_array($status, $steps['resolved']['states'], true) ? 'bg-light' : '' ?>">
                                        <div class="fw-semibold">3. <?= e($steps['resolved']['label']) ?></div>
                                        <div class="text-muted" style="font-size:.9rem;">Completed</div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="panel p-3">
                        <div class="fw-bold mb-2">Details</div>
                        <div class="row g-2">
                            <div class="col-12 col-md-6"><span class="text-muted">Category:</span> <span class="fw-semibold"><?= e((string)$req['category_name']) ?></span></div>
                            <div class="col-12 col-md-6"><span class="text-muted">Priority:</span> <span class="fw-semibold"><?= e(ucfirst((string)$req['priority'])) ?></span></div>
                            <div class="col-12 col-md-6"><span class="text-muted">Status:</span> <span class="fw-semibold"><?= e(str_replace('_',' ', (string)$req['status'])) ?></span></div>
                            <div class="col-12 col-md-6"><span class="text-muted">Submitted:</span> <span class="fw-semibold"><?= e(date('M j, Y H:i', strtotime((string)$req['created_at']))) ?></span></div>
                            <div class="col-12"><span class="text-muted">Title:</span> <div class="fw-semibold"><?= e((string)$req['issue_title']) ?></div></div>
                            <div class="col-12"><span class="text-muted">Description:</span> <div><?= nl2br(e((string)$req['issue_description'])) ?></div></div>
                        </div>
                    </div>

                    <div class="panel p-3 mt-3">
                        <div class="fw-bold mb-2">Location</div>
                        <div class="row g-2">
                            <div class="col-12 col-md-4"><span class="text-muted">Building:</span> <span class="fw-semibold"><?= e((string)$req['building']) ?></span></div>
                            <div class="col-12 col-md-4"><span class="text-muted">Floor:</span> <span class="fw-semibold"><?= e((string)$req['floor']) ?></span></div>
                            <div class="col-12 col-md-4"><span class="text-muted">Room:</span> <span class="fw-semibold"><?= e((string)$req['room_no']) ?></span></div>
                        </div>
                    </div>

                    <div class="panel p-3 mt-3">
                        <div class="fw-bold mb-2">Notes & Updates</div>
                        <div class="mb-2"><span class="text-muted">Admin note:</span> <div><?= nl2br(e((string)($req['admin_note'] ?? ''))) ?></div></div>
                        <div class="mb-0"><span class="text-muted">Staff note:</span> <div><?= nl2br(e((string)($req['staff_note'] ?? ''))) ?></div></div>
                    </div>
                </div>

                <div class="col-12 col-xl-5">
                    <div class="panel p-3">
                        <div class="fw-bold mb-2">Assignment</div>
                        <?php if (!empty($req['staff_name'])): ?>
                            <div class="mb-2"><span class="text-muted">Staff:</span> <span class="fw-semibold"><?= e((string)$req['staff_name']) ?></span></div>
                            <div class="mb-0"><span class="text-muted">Identifier:</span> <span class="fw-semibold"><?= e((string)($req['staff_identifier'] ?? '')) ?></span></div>
                        <?php else: ?>
                            <div class="text-muted">Not assigned yet.</div>
                        <?php endif; ?>
                    </div>

                    <div class="panel p-3 mt-3">
                        <div class="fw-bold mb-2">Attachment</div>
                        <?php if ($photoUrl !== ''): ?>
                            <a class="btn btn-outline-primary" href="<?= e($photoUrl) ?>" target="_blank"><i class="bi bi-image me-1"></i>View photo</a>
                        <?php else: ?>
                            <div class="text-muted">No photo uploaded.</div>
                        <?php endif; ?>
                    </div>

                    <div class="panel p-3 mt-3">
                        <div class="fw-bold mb-2">Completion Proof</div>
                        <?php if ($proofUrl !== ''): ?>
                            <a class="btn btn-outline-success" href="<?= e($proofUrl) ?>" target="_blank"><i class="bi bi-check2-circle me-1"></i>View proof</a>
                        <?php else: ?>
                            <div class="text-muted">No completion proof uploaded yet.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
