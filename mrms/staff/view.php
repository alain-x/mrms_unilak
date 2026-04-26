<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();
require_role(['staff']);

 $user = current_user();
 $pdo = db();
 $staffId = (int)$user['id'];
 $config = require __DIR__ . '/../config/config.php';
 $uploadDir = (string)($config['app']['upload_dir'] ?? '');
 $maxUpload = (int)($config['app']['max_upload_bytes'] ?? 0);

 $tracking = isset($_GET['tracking']) ? trim((string)$_GET['tracking']) : '';
 if ($tracking === '') {
     redirect(base_url('/staff/assigned.php'));
 }

 $error = '';
 $success = '';

 $stmt = $pdo->prepare(
     "SELECT r.*, c.name AS category_name,
             u.full_name AS requester_name, u.identifier AS requester_identifier, u.email AS requester_email
      FROM requests r
      JOIN categories c ON c.id = r.category_id
      JOIN users u ON u.id = r.user_id
      WHERE r.tracking_no = :t AND r.assigned_staff_id = :sid
      LIMIT 1"
 );
 $stmt->execute(['t' => $tracking, 'sid' => $staffId]);
 $req = $stmt->fetch();

 if (!$req) {
     http_response_code(404);
     echo 'Request not found.';
     exit;
 }

 if ($_SERVER['REQUEST_METHOD'] === 'POST') {
     $action = isset($_POST['action']) ? trim((string)$_POST['action']) : '';

     if ($action === 'update_status') {
         $newStatus = isset($_POST['status']) ? trim((string)$_POST['status']) : '';
         $note = post_string('staff_note', 2000);

         $proofPath = null;
         if (isset($_FILES['proof_photo']) && is_array($_FILES['proof_photo']) && (int)($_FILES['proof_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
             $upErr = (int)($_FILES['proof_photo']['error'] ?? UPLOAD_ERR_NO_FILE);
             if ($upErr !== UPLOAD_ERR_OK) {
                 $error = 'Proof upload failed. Please try again.';
             } else {
                 $size = (int)($_FILES['proof_photo']['size'] ?? 0);
                 if ($maxUpload > 0 && $size > $maxUpload) {
                     $error = 'Proof photo is too large.';
                 } else {
                     $tmp = (string)($_FILES['proof_photo']['tmp_name'] ?? '');
                     $orig = (string)($_FILES['proof_photo']['name'] ?? '');
                     $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
                     if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                         $error = 'Only JPG, PNG, or WEBP images are allowed for proof.';
                     } else {
                         $dir = $uploadDir !== '' ? $uploadDir : (__DIR__ . '/../public/uploads');
                         $realDir = realpath($dir);
                         if ($realDir === false) {
                             $realDir = $dir;
                         }
                         if (!is_dir($realDir)) {
                             $error = 'Upload directory is missing. Please contact admin.';
                         } else {
                             $filename = 'proof_' . (string)$req['tracking_no'] . '_' . date('Ymd_His') . '_' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)) . '.' . $ext;
                             $dest = rtrim($realDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
                             if (!move_uploaded_file($tmp, $dest)) {
                                 $error = 'Unable to save uploaded proof photo.';
                             } else {
                                 $proofPath = 'uploads/' . $filename;
                             }
                         }
                     }
                 }
             }
         }

         if (!in_array($newStatus, ['in_progress', 'resolved'], true)) {
             $error = 'Invalid status.';
         } elseif ($error === '') {
             try {
                 $sqlUp = 'UPDATE requests SET status = :s, staff_note = :n, updated_at = NOW()';
                 if ($proofPath !== null) {
                     $sqlUp .= ', proof_photo_path = :pp';
                 }
                 $sqlUp .= ' WHERE id = :id AND assigned_staff_id = :sid';

                 $up = $pdo->prepare($sqlUp);
                 $params = [
                     's' => $newStatus,
                     'n' => ($note === '' ? null : $note),
                     'id' => (int)$req['id'],
                     'sid' => $staffId,
                 ];
                 if ($proofPath !== null) {
                     $params['pp'] = $proofPath;
                 }
                 $up->execute($params);

                 $title = 'Request Update: ' . (string)$req['tracking_no'];
                 $msg = 'Status changed to ' . str_replace('_', ' ', $newStatus) . '.';
                 if ($note !== '') {
                     $msg .= "\n\nStaff note: " . $note;
                 }
                 if ($proofPath !== null) {
                     $msg .= "\n\nProof photo uploaded.";
                 }
                 $insN = $pdo->prepare('INSERT INTO notifications (user_id, title, message) VALUES (:uid, :t, :m)');
                 $insN->execute([
                     'uid' => (int)$req['user_id'],
                     't' => $title,
                     'm' => $msg,
                 ]);

                 $success = 'Request updated.';

                 $stmt->execute(['t' => $tracking, 'sid' => $staffId]);
                 $req = $stmt->fetch();
             } catch (PDOException $ex) {
                 $error = 'Unable to update request.';
             }
         }
     }
 }

 $unreadNotifications = 0;
 try {
     $stmtUnread = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0');
     $stmtUnread->execute(['uid' => $staffId]);
     $unreadNotifications = (int)$stmtUnread->fetchColumn();
 } catch (PDOException $ex) {
     $unreadNotifications = 0;
 }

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
        <a class="brand" href="<?= e(base_url('/dashboards/staff.php')) ?>">
            <span class="logo"><i class="bi bi-wrench-adjustable"></i></span>
            <span>
                <div class="title">UNILAK Maintenance</div>
                <div class="subtitle">Staff Portal</div>
            </span>
        </a>

        <nav class="menu nav flex-column">
            <a class="nav-link" href="<?= e(base_url('/dashboards/staff.php')) ?>"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a>
            <a class="nav-link active" href="<?= e(base_url('/staff/assigned.php')) ?>"><i class="bi bi-card-checklist"></i><span>Assigned Requests</span></a>
            <a class="nav-link" href="<?= e(base_url('/staff/notifications.php')) ?>"><i class="bi bi-bell"></i><span>Notifications</span></a>

            <div class="mt-3 pt-2 border-top" style="border-color: rgba(255,255,255,.10) !important;"></div>
            <a class="nav-link" href="<?= e(base_url('/profile/staff.php')) ?>"><i class="bi bi-person"></i><span>My Profile</span></a>
            <a class="nav-link" href="<?= e(base_url('/auth/logout.php')) ?>"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a>
        </nav>
    </aside>

    <div class="content">
        <header class="topbar">
            <h1 class="page-title">Request <?= e((string)$req['tracking_no']) ?></h1>
            <div class="user-pill">
                <a class="position-relative text-decoration-none" href="<?= e(base_url('/staff/notifications.php')) ?>" style="color:inherit;">
                    <i class="bi bi-bell"></i>
                    <?php if ($unreadNotifications > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger" style="font-size:.65rem;">
                            <?= e((string)$unreadNotifications) ?>
                        </span>
                    <?php endif; ?>
                </a>
                <a class="btn btn-outline-primary btn-sm" href="<?= e(base_url('/staff/assigned.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Back</a>
            </div>
        </header>

        <main class="p-4">
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>
            <?php if ($success !== ''): ?>
                <div class="alert alert-success"><?= e($success) ?></div>
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-12 col-xl-7">
                    <div class="panel p-3">
                        <div class="fw-bold mb-2">Request Details</div>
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
                </div>

                <div class="col-12 col-xl-5">
                    <div class="panel p-3">
                        <div class="fw-bold mb-2">Requester</div>
                        <div class="mb-2"><span class="text-muted">Name:</span> <span class="fw-semibold"><?= e((string)$req['requester_name']) ?></span></div>
                        <div class="mb-2"><span class="text-muted">Identifier:</span> <span class="fw-semibold"><?= e((string)$req['requester_identifier']) ?></span></div>
                        <div class="mb-0"><span class="text-muted">Email:</span> <span class="fw-semibold"><?= e((string)($req['requester_email'] ?? '')) ?></span></div>
                    </div>

                    <div class="panel p-3 mt-3">
                        <div class="fw-bold mb-2">Update Status</div>
                        <form method="post" enctype="multipart/form-data" class="row g-3">
                            <input type="hidden" name="action" value="update_status">
                            <div class="col-12">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status" required>
                                    <option value="in_progress" <?= (string)$req['status'] === 'in_progress' ? 'selected' : '' ?>>In progress</option>
                                    <option value="resolved" <?= (string)$req['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Staff Note (optional)</label>
                                <textarea class="form-control" name="staff_note" rows="4" placeholder="Work done / parts replaced / next steps..."><?= e((string)($req['staff_note'] ?? '')) ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Completion Proof Photo (optional)</label>
                                <input class="form-control" type="file" name="proof_photo" accept="image/png,image/jpeg,image/webp">
                                <div class="form-text">Max upload: <?= e((string)$maxUpload) ?> bytes</div>
                                <?php if (!empty($req['proof_photo_path'])): ?>
                                    <div class="mt-2">
                                        <a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('/public/' . ltrim((string)$req['proof_photo_path'], '/'))) ?>" target="_blank" rel="noreferrer">Open existing proof</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-12">
                                <button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i>Save Update</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
