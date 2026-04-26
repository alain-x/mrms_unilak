<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();
require_role(['admin']);

 $pdo = db();

 $error = '';
 $success = '';

 if ($_SERVER['REQUEST_METHOD'] === 'POST') {
     $action = isset($_POST['action']) ? trim((string)$_POST['action']) : '';

     if ($action === 'create_user') {
         $identifier = post_string('identifier', 100);
         $email = post_string('email', 190);
         $fullName = post_string('full_name', 190);
         $role = post_string('role', 20);
         $password = trim((string)($_POST['password'] ?? ''));

         if ($identifier === '' || $fullName === '' || $role === '' || $password === '') {
             $error = 'Please fill in all required fields.';
         } elseif (!in_array($role, ['student', 'staff', 'admin'], true)) {
             $error = 'Invalid role.';
         } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
             $error = 'Invalid email address.';
         } else {
             $exists = $pdo->prepare('SELECT id FROM users WHERE identifier = :identifier LIMIT 1');
             $exists->execute(['identifier' => $identifier]);
             if ($exists->fetchColumn()) {
                 $error = 'Identifier already exists.';
             }

             if ($error === '' && $email !== '') {
                 $ex2 = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
                 $ex2->execute(['email' => $email]);
                 if ($ex2->fetchColumn()) {
                     $error = 'Email already exists.';
                 }
             }

             if ($error === '') {
                 $hash = password_hash($password, PASSWORD_DEFAULT);
                 $ins = $pdo->prepare('INSERT INTO users (identifier, email, full_name, role, password_hash, is_active) VALUES (:identifier, :email, :full_name, :role, :hash, 1)');
                 $ins->execute([
                     'identifier' => $identifier,
                     'email' => ($email === '' ? null : $email),
                     'full_name' => $fullName,
                     'role' => $role,
                     'hash' => $hash,
                 ]);
                 $success = 'User created successfully.';
             }
         }
     } elseif ($action === 'toggle_active') {
         $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
         $active = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 0;
         if ($userId <= 0) {
             $error = 'Invalid user.';
         } else {
             $up = $pdo->prepare('UPDATE users SET is_active = :a WHERE id = :id');
             $up->execute(['a' => $active, 'id' => $userId]);
             $success = 'User status updated.';
         }
     } elseif ($action === 'reset_password') {
         $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
         $newPassword = trim((string)($_POST['new_password'] ?? ''));
         if ($userId <= 0 || $newPassword === '') {
             $error = 'Invalid request.';
         } elseif (mb_strlen($newPassword) < 6) {
             $error = 'Password must be at least 6 characters.';
         } else {
             $hash = password_hash($newPassword, PASSWORD_DEFAULT);
             $up = $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id');
             $up->execute(['h' => $hash, 'id' => $userId]);
             $success = 'Password reset successfully.';
         }
     } else {
         $error = 'Invalid action.';
     }
 }

 $q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
 $roleFilter = isset($_GET['role']) ? trim((string)$_GET['role']) : '';
 $activeFilter = isset($_GET['active']) ? trim((string)$_GET['active']) : '';

 $where = [];
 $params = [];
 if ($q !== '') {
     $where[] = '(identifier LIKE :q OR email LIKE :q OR full_name LIKE :q)';
     $params['q'] = '%' . $q . '%';
 }
 if ($roleFilter !== '' && in_array($roleFilter, ['student', 'staff', 'admin'], true)) {
     $where[] = 'role = :role';
     $params['role'] = $roleFilter;
 }
 if ($activeFilter !== '' && in_array($activeFilter, ['1', '0'], true)) {
     $where[] = 'is_active = :active';
     $params['active'] = (int)$activeFilter;
 }

 $sql = 'SELECT id, identifier, email, full_name, role, is_active, created_at FROM users';
 if ($where) {
     $sql .= ' WHERE ' . implode(' AND ', $where);
 }
 $sql .= ' ORDER BY created_at DESC LIMIT 300';

 $stmt = $pdo->prepare($sql);
 $stmt->execute($params);
 $users = $stmt->fetchAll();

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>User Management - MRMS</title>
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
            <a class="nav-link active" href="<?= e(base_url('/admin/users.php')) ?>"><i class="bi bi-people"></i><span>User Management</span></a>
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
            <h1 class="page-title">User Management</h1>
            <a class="btn btn-outline-primary btn-sm" href="<?= e(base_url('/dashboards/admin.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Back</a>
        </header>

        <main class="p-4">
            <div class="row g-3">
                <div class="col-12">
                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                    <?php endif; ?>
                    <?php if ($success !== ''): ?>
                        <div class="alert alert-success"><?= e($success) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-12 col-xl-5">
                    <div class="panel p-3">
                        <div class="fw-bold mb-2">Create User</div>
                        <form method="post" class="row g-3">
                            <input type="hidden" name="action" value="create_user">
                            <div class="col-12">
                                <label class="form-label">Full Name</label>
                                <input class="form-control" name="full_name" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Identifier (Student/Staff ID)</label>
                                <input class="form-control" name="identifier" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Email (optional)</label>
                                <input class="form-control" name="email">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Role</label>
                                <select class="form-select" name="role" required>
                                    <option value="student">Student</option>
                                    <option value="staff">Staff</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Password</label>
                                <input type="password" class="form-control" name="password" required>
                            </div>
                            <div class="col-12">
                                <button class="btn btn-primary" type="submit"><i class="bi bi-person-plus me-1"></i>Create</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-12 col-xl-7">
                    <div class="panel p-3 mb-3">
                        <div class="fw-bold mb-2">Users</div>
                        <form method="get" class="row g-2 align-items-end">
                            <div class="col-12 col-md-5">
                                <label class="form-label">Search</label>
                                <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Name / ID / Email">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Role</label>
                                <select class="form-select" name="role">
                                    <option value="" <?= $roleFilter === '' ? 'selected' : '' ?>>All</option>
                                    <option value="student" <?= $roleFilter === 'student' ? 'selected' : '' ?>>Student</option>
                                    <option value="staff" <?= $roleFilter === 'staff' ? 'selected' : '' ?>>Staff</option>
                                    <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-2">
                                <label class="form-label">Active</label>
                                <select class="form-select" name="active">
                                    <option value="" <?= $activeFilter === '' ? 'selected' : '' ?>>All</option>
                                    <option value="1" <?= $activeFilter === '1' ? 'selected' : '' ?>>Yes</option>
                                    <option value="0" <?= $activeFilter === '0' ? 'selected' : '' ?>>No</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-2">
                                <button class="btn btn-primary w-100" type="submit">Filter</button>
                            </div>
                        </form>
                    </div>

                    <div class="panel p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Identifier</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if (!$users): ?>
                                    <tr><td colspan="7" class="text-center text-muted py-4">No users found.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($users as $u): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= e((string)$u['full_name']) ?></td>
                                            <td><?= e((string)$u['identifier']) ?></td>
                                            <td><?= e((string)($u['email'] ?? '—')) ?></td>
                                            <td><span class="badge text-bg-light border" style="font-weight:700;">
                                                <?= e(ucfirst((string)$u['role'])) ?>
                                            </span></td>
                                            <td>
                                                <?php if ((int)$u['is_active'] === 1): ?>
                                                    <span class="badge text-bg-success" style="font-weight:700;">Active</span>
                                                <?php else: ?>
                                                    <span class="badge text-bg-secondary" style="font-weight:700;">Disabled</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= e(date('M j, Y', strtotime((string)$u['created_at']))) ?></td>
                                            <td class="text-end">
                                                <form method="post" class="d-inline">
                                                    <input type="hidden" name="action" value="toggle_active">
                                                    <input type="hidden" name="user_id" value="<?= e((string)$u['id']) ?>">
                                                    <input type="hidden" name="is_active" value="<?= (int)$u['is_active'] === 1 ? '0' : '1' ?>">
                                                    <button class="btn btn-sm btn-outline-secondary" type="submit">
                                                        <?= (int)$u['is_active'] === 1 ? 'Disable' : 'Activate' ?>
                                                    </button>
                                                </form>

                                                <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="modal" data-bs-target="#resetModal<?= e((string)$u['id']) ?>">Reset</button>

                                                <div class="modal fade" id="resetModal<?= e((string)$u['id']) ?>" tabindex="-1" aria-hidden="true">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Reset Password</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <form method="post">
                                                                <div class="modal-body">
                                                                    <input type="hidden" name="action" value="reset_password">
                                                                    <input type="hidden" name="user_id" value="<?= e((string)$u['id']) ?>">
                                                                    <div class="mb-2 text-muted">User: <span class="fw-semibold"><?= e((string)$u['full_name']) ?></span></div>
                                                                    <label class="form-label">New Password</label>
                                                                    <input type="password" class="form-control" name="new_password" required>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                                                                    <button class="btn btn-danger" type="submit">Reset</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
