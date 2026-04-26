<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();
require_role(['student']);

 $user = current_user();
 $pdo = db();
 $config = require __DIR__ . '/../config/config.php';
 $uploadDir = (string)($config['app']['upload_dir'] ?? '');
 $maxUpload = (int)($config['app']['max_upload_bytes'] ?? 0);

 $error = '';
 $success = '';

 $categories = [];
 try {
     $categories = $pdo->query('SELECT id, name, priority FROM categories ORDER BY name ASC')->fetchAll();
 } catch (PDOException $ex) {
     $categories = [];
 }

 $values = [
     'category_id' => '',
     'issue_title' => '',
     'issue_description' => '',
     'building' => '',
     'floor' => '',
     'room_no' => '',
     'priority' => '',
 ];

 $makeTracking = static function (): string {
     $date = date('ymd');
     $rand = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
     return 'MR-' . $date . '-' . $rand;
 };

 if ($_SERVER['REQUEST_METHOD'] === 'POST') {
     $values['category_id'] = post_string('category_id', 20);
     $values['issue_title'] = post_string('issue_title', 150);
     $values['issue_description'] = post_string('issue_description', 2000);
     $values['building'] = post_string('building', 120);
     $values['floor'] = post_string('floor', 50);
     $values['room_no'] = post_string('room_no', 50);
     $values['priority'] = post_string('priority', 20);

     $categoryId = (int)$values['category_id'];
     if ($categoryId <= 0) {
         $error = 'Please select a category.';
     } elseif ($values['issue_title'] === '') {
         $error = 'Issue title is required.';
     } elseif ($values['issue_description'] === '') {
         $error = 'Issue description is required.';
     } elseif ($values['building'] === '' || $values['floor'] === '' || $values['room_no'] === '') {
         $error = 'Please provide building, floor and room number.';
     } else {
         $selectedPriority = $values['priority'];
         if ($selectedPriority !== '' && !in_array($selectedPriority, ['urgent', 'high', 'medium', 'low'], true)) {
             $error = 'Invalid priority selected.';
         }

         $photoPath = null;
         if (isset($_FILES['photo']) && is_array($_FILES['photo']) && (int)($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
             $upErr = (int)($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE);
             if ($upErr !== UPLOAD_ERR_OK) {
                 $error = 'Upload failed. Please try again.';
             } else {
                 $size = (int)($_FILES['photo']['size'] ?? 0);
                 if ($maxUpload > 0 && $size > $maxUpload) {
                     $error = 'Photo is too large.';
                 } else {
                     $tmp = (string)($_FILES['photo']['tmp_name'] ?? '');
                     $orig = (string)($_FILES['photo']['name'] ?? '');
                     $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
                     if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                         $error = 'Only JPG, PNG, or WEBP images are allowed.';
                     } else {
                         $dir = $uploadDir !== '' ? $uploadDir : (__DIR__ . '/../public/uploads');
                         $realDir = realpath($dir);
                         if ($realDir === false) {
                             $realDir = $dir;
                         }
                         if (!is_dir($realDir)) {
                             $error = 'Upload directory is missing. Please contact admin.';
                         } else {
                             $filename = 'req_' . date('Ymd_His') . '_' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)) . '.' . $ext;
                             $dest = rtrim($realDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
                             if (!move_uploaded_file($tmp, $dest)) {
                                 $error = 'Unable to save uploaded photo.';
                             } else {
                                 $photoPath = 'uploads/' . $filename;
                             }
                         }
                     }
                 }
             }
         }

         if ($error === '') {
             $tracking = '';
             for ($i = 0; $i < 5; $i++) {
                 $tracking = $makeTracking();
                 try {
                     $chk = $pdo->prepare('SELECT COUNT(*) FROM requests WHERE tracking_no = :t');
                     $chk->execute(['t' => $tracking]);
                     if ((int)$chk->fetchColumn() === 0) {
                         break;
                     }
                 } catch (PDOException $ex) {
                     break;
                 }
             }

             $priority = 'medium';
             if ($selectedPriority !== '') {
                 $priority = $selectedPriority;
             } else {
                 try {
                     $stmtCat = $pdo->prepare('SELECT priority FROM categories WHERE id = :id LIMIT 1');
                     $stmtCat->execute(['id' => $categoryId]);
                     $priority = (string)($stmtCat->fetchColumn() ?: 'medium');
                     if (!in_array($priority, ['urgent','high','medium','low'], true)) {
                         $priority = 'medium';
                     }
                 } catch (PDOException $ex) {
                     $priority = 'medium';
                 }
             }

             try {
                 $ins = $pdo->prepare(
                     'INSERT INTO requests (tracking_no, user_id, category_id, issue_title, issue_description, building, floor, room_no, photo_path, priority, status) 
                      VALUES (:t, :uid, :cid, :title, :descr, :b, :f, :r, :photo, :pri, \'pending\')'
                 );
                 $ins->execute([
                     't' => $tracking,
                     'uid' => (int)$user['id'],
                     'cid' => $categoryId,
                     'title' => $values['issue_title'],
                     'descr' => $values['issue_description'],
                     'b' => $values['building'],
                     'f' => $values['floor'],
                     'r' => $values['room_no'],
                     'photo' => $photoPath,
                     'pri' => $priority,
                 ]);

                 try {
                     $n = $pdo->prepare('INSERT INTO notifications (user_id, title, message) VALUES (:uid, :t, :m)');
                     $n->execute([
                         'uid' => (int)$user['id'],
                         't' => 'Request Submitted: ' . $tracking,
                         'm' => "Your request has been submitted successfully.\nTracking number: {$tracking}",
                     ]);
                 } catch (PDOException $ex) {
                 }

                 try {
                     $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND is_active = 1")->fetchAll();
                     if ($admins) {
                         $nAdmin = $pdo->prepare('INSERT INTO notifications (user_id, title, message) VALUES (:uid, :t, :m)');
                         foreach ($admins as $a) {
                             $nAdmin->execute([
                                 'uid' => (int)$a['id'],
                                 't' => 'New Request: ' . $tracking,
                                 'm' => 'A new maintenance request was submitted and requires review.',
                             ]);
                         }
                     }
                 } catch (PDOException $ex) {
                 }

                 redirect(base_url('/requests/view.php?tracking=' . urlencode($tracking)));
             } catch (PDOException $ex) {
                 $error = 'Unable to submit request. Please try again.';
             }
         }
     }
 }

 $unreadNotifications = 0;
 try {
     $stmtUnread = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0');
     $stmtUnread->execute(['uid' => (int)$user['id']]);
     $unreadNotifications = (int)$stmtUnread->fetchColumn();
 } catch (PDOException $ex) {
     $unreadNotifications = 0;
 }

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Submit Request - MRMS</title>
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
            <a class="nav-link active" href="<?= e(base_url('/requests/create.php')) ?>"><i class="bi bi-plus-circle"></i><span>Submit Request</span></a>
            <a class="nav-link" href="<?= e(base_url('/requests/my_requests.php')) ?>"><i class="bi bi-card-list"></i><span>My Requests</span></a>
            <a class="nav-link" href="<?= e(base_url('/requests/track.php')) ?>"><i class="bi bi-search"></i><span>Track Request</span></a>
            <a class="nav-link" href="<?= e(base_url('/student/notifications.php')) ?>"><i class="bi bi-bell"></i><span>Notifications</span></a>

            <div class="mt-3 pt-2 border-top" style="border-color: rgba(255,255,255,.10) !important;"></div>
            <a class="nav-link" href="<?= e(base_url('/profile/student.php')) ?>"><i class="bi bi-person"></i><span>My Profile</span></a>
            <a class="nav-link" href="<?= e(base_url('/auth/logout.php')) ?>"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a>
        </nav>
    </aside>

    <div class="content">
        <header class="topbar">
            <h1 class="page-title">Submit Request</h1>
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
            <?php if ($success !== ''): ?>
                <div class="alert alert-success"><?= e($success) ?></div>
            <?php endif; ?>

            <div class="panel p-3">
                <form method="post" enctype="multipart/form-data" class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label">Category</label>
                        <select class="form-select" name="category_id" required>
                            <option value="">Select category</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= e((string)$c['id']) ?>" <?= (string)$values['category_id'] === (string)$c['id'] ? 'selected' : '' ?>>
                                    <?= e((string)$c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Issue Title</label>
                        <input class="form-control" name="issue_title" value="<?= e($values['issue_title']) ?>" required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label">Priority</label>
                        <select class="form-select" name="priority">
                            <option value="" <?= $values['priority'] === '' ? 'selected' : '' ?>>Auto (from category)</option>
                            <?php foreach (['urgent','high','medium','low'] as $p): ?>
                                <option value="<?= e($p) ?>" <?= $values['priority'] === $p ? 'selected' : '' ?>><?= e(ucfirst($p)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Issue Description</label>
                        <textarea class="form-control" name="issue_description" rows="4" required><?= e($values['issue_description']) ?></textarea>
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label">Building</label>
                        <input class="form-control" name="building" value="<?= e($values['building']) ?>" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">Floor</label>
                        <input class="form-control" name="floor" value="<?= e($values['floor']) ?>" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">Room No</label>
                        <input class="form-control" name="room_no" value="<?= e($values['room_no']) ?>" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Photo (optional)</label>
                        <input class="form-control" type="file" name="photo" accept="image/png,image/jpeg,image/webp">
                        <div class="form-text">Max upload: <?= e((string)$maxUpload) ?> bytes</div>
                    </div>

                    <div class="col-12">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-send me-1"></i>Submit</button>
                        <a class="btn btn-outline-secondary" href="<?= e(base_url('/requests/my_requests.php')) ?>">View my requests</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
