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

$dbUser = null;
try {
    $stmtMe = $pdo->prepare('SELECT id, identifier, email, full_name, role, password_hash FROM users WHERE id = :id LIMIT 1');
    $stmtMe->execute(['id' => (int)$user['id']]);
    $dbUser = $stmtMe->fetch();
} catch (PDOException $ex) {
    $dbUser = null;
}

if (!$dbUser) {
    $dbUser = $user;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? trim((string)$_POST['action']) : '';

    if ($action === 'update_profile') {
        $fullName = post_string('full_name', 190);
        $email = post_string('email', 190);
        $email = $email === '' ? '' : $email;

        if ($fullName === '') {
            $error = 'Full name is required.';
        } else {
            try {
                $stmt = $pdo->prepare('UPDATE users SET full_name = :n, email = :e WHERE id = :id');
                $stmt->execute([
                    'n' => $fullName,
                    'e' => ($email === '' ? null : $email),
                    'id' => (int)$user['id'],
                ]);

                $_SESSION['user']['full_name'] = $fullName;
                $_SESSION['user']['email'] = ($email === '' ? '' : $email);
                $success = 'Profile updated.';

                $dbUser['full_name'] = $fullName;
                $dbUser['email'] = ($email === '' ? null : $email);
            } catch (PDOException $ex) {
                $error = 'Unable to update profile. Email may already be used.';
            }
        }
    } elseif ($action === 'change_password') {
        $currentPassword = trim((string)($_POST['current_password'] ?? ''));
        $newPassword = trim((string)($_POST['new_password'] ?? ''));
        $confirmPassword = trim((string)($_POST['confirm_password'] ?? ''));

        if ($newPassword === '' || strlen($newPassword) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'New password and confirmation do not match.';
        } else {
            $hash = (string)($dbUser['password_hash'] ?? '');
            $ok = false;

            if ($hash !== '' && (strpos($hash, '$2y$') === 0 || strpos($hash, '$2a$') === 0 || strpos($hash, '$argon2') === 0)) {
                $ok = password_verify($currentPassword, $hash);
            } else {
                $ok = hash_equals($hash, $currentPassword);
            }

            if (!$ok) {
                $error = 'Current password is incorrect.';
            } else {
                try {
                    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id');
                    $stmt->execute(['h' => $newHash, 'id' => (int)$user['id']]);
                    $success = 'Password changed successfully.';
                } catch (PDOException $ex) {
                    $error = 'Unable to change password.';
                }
            }
        }
    }
}

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Profile - MRMS</title>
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
            <a class="nav-link active" href="<?= e(base_url('/profile/admin.php')) ?>"><i class="bi bi-person"></i><span>My Profile</span></a>
            <a class="nav-link" href="<?= e(base_url('/auth/logout.php')) ?>"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a>
        </nav>
    </aside>

    <div class="content">
        <header class="topbar">
            <h1 class="page-title">My Profile</h1>
            <a class="btn btn-outline-primary btn-sm" href="<?= e(base_url('/dashboards/admin.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Back</a>
        </header>

        <main class="p-4">
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>
            <?php if ($success !== ''): ?>
                <div class="alert alert-success"><?= e($success) ?></div>
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-12 col-xl-5">
                    <div class="panel p-3">
                        <div class="fw-bold mb-2">Account</div>
                        <div class="mb-2"><span class="text-muted">Identifier:</span> <span class="fw-semibold"><?= e((string)($dbUser['identifier'] ?? '')) ?></span></div>
                        <div class="mb-2"><span class="text-muted">Role:</span> <span class="fw-semibold"><?= e((string)($dbUser['role'] ?? '')) ?></span></div>
                        <div class="mb-0"><span class="text-muted">Email:</span> <span class="fw-semibold"><?= e((string)($dbUser['email'] ?? '')) ?></span></div>
                    </div>

                    <div class="panel p-3 mt-3">
                        <div class="fw-bold mb-2">Change Password</div>
                        <form method="post" class="row g-3">
                            <input type="hidden" name="action" value="change_password">
                            <div class="col-12">
                                <label class="form-label">Current Password</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">New Password</label>
                                <input type="password" name="new_password" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <button class="btn btn-primary" type="submit"><i class="bi bi-shield-lock me-1"></i>Update Password</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-12 col-xl-7">
                    <div class="panel p-3">
                        <div class="fw-bold mb-2">Edit Profile</div>
                        <form method="post" class="row g-3">
                            <input type="hidden" name="action" value="update_profile">
                            <div class="col-12">
                                <label class="form-label">Full Name</label>
                                <input class="form-control" name="full_name" value="<?= e((string)($dbUser['full_name'] ?? '')) ?>" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Email</label>
                                <input class="form-control" name="email" value="<?= e((string)($dbUser['email'] ?? '')) ?>" placeholder="admin@unilak.ac.rw">
                                <div class="form-text">Leave blank if you don't want to use an email address.</div>
                            </div>
                            <div class="col-12">
                                <button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i>Save Changes</button>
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
