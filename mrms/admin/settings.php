<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();
require_role(['admin']);

 $pdo = db();
 $config = [];
 try {
     $config = require __DIR__ . '/../config/config.php';
 } catch (Throwable $t) {
     $config = [];
 }

 $error = '';
 $success = '';

 if ($_SERVER['REQUEST_METHOD'] === 'POST') {
     $action = isset($_POST['action']) ? trim((string)$_POST['action']) : '';

     if ($action === 'add_category') {
         $name = post_string('name', 80);
         $priority = post_string('priority', 20);
         if ($name === '' || !in_array($priority, ['urgent', 'high', 'medium', 'low'], true)) {
             $error = 'Please provide a valid category name and priority.';
         } else {
             try {
                 $ins = $pdo->prepare('INSERT INTO categories (name, priority) VALUES (:name, :priority)');
                 $ins->execute(['name' => $name, 'priority' => $priority]);
                 $success = 'Category added.';
             } catch (PDOException $ex) {
                 $error = 'Unable to add category. It may already exist.';
             }
         }
     } elseif ($action === 'update_category') {
         $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
         $name = post_string('name', 80);
         $priority = post_string('priority', 20);
         if ($id <= 0 || $name === '' || !in_array($priority, ['urgent', 'high', 'medium', 'low'], true)) {
             $error = 'Invalid update.';
         } else {
             $up = $pdo->prepare('UPDATE categories SET name = :name, priority = :priority WHERE id = :id');
             $up->execute(['name' => $name, 'priority' => $priority, 'id' => $id]);
             $success = 'Category updated.';
         }
     } elseif ($action === 'delete_category') {
         $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
         if ($id <= 0) {
             $error = 'Invalid category.';
         } else {
             try {
                 $del = $pdo->prepare('DELETE FROM categories WHERE id = :id');
                 $del->execute(['id' => $id]);
                 $success = 'Category deleted.';
             } catch (PDOException $ex) {
                 $error = 'Unable to delete this category. It may be in use by requests.';
             }
         }
     } else {
         $error = 'Invalid action.';
     }
 }

 $uploadDirDisplay = (string)($config['app']['upload_dir'] ?? '');
 if ($uploadDirDisplay !== '') {
     $rp = realpath($uploadDirDisplay);
     if ($rp !== false) {
         $uploadDirDisplay = $rp;
     }
 }

 $categories = [];
 try {
     $categories = $pdo->query('SELECT id, name, priority, created_at FROM categories ORDER BY name ASC')->fetchAll();
 } catch (PDOException $ex) {
     try {
         $categories = $pdo->query('SELECT id, name, priority FROM categories ORDER BY name ASC')->fetchAll();
     } catch (PDOException $ex2) {
         $categories = [];
     }
 }

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Settings - MRMS</title>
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
            <a class="nav-link active" href="<?= e(base_url('/admin/settings.php')) ?>"><i class="bi bi-gear"></i><span>Settings</span></a>
            <a class="nav-link" href="<?= e(base_url('/admin/support.php')) ?>"><i class="bi bi-life-preserver"></i><span>Support</span></a>
            <div class="mt-3 pt-2 border-top" style="border-color: rgba(255,255,255,.10) !important;"></div>
            <a class="nav-link" href="<?= e(base_url('/profile/admin.php')) ?>"><i class="bi bi-person"></i><span>My Profile</span></a>
            <a class="nav-link" href="<?= e(base_url('/auth/logout.php')) ?>"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a>
        </nav>
    </aside>

    <div class="content">
        <header class="topbar">
            <h1 class="page-title">Settings</h1>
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
                        <div class="fw-bold mb-2">System Configuration</div>
                        <div class="mb-2"><span class="text-muted">Base URL:</span> <span class="fw-semibold"><?= e((string)($config['app']['base_url'] ?? '')) ?></span></div>
                        <div class="mb-2"><span class="text-muted">Upload Directory:</span> <span class="fw-semibold"><?= e($uploadDirDisplay) ?></span></div>
                        <div class="mb-0"><span class="text-muted">Max Upload:</span> <span class="fw-semibold"><?= e((string)($config['app']['max_upload_bytes'] ?? '')) ?></span></div>
                    </div>

                    <div class="panel p-3 mt-3">
                        <div class="fw-bold mb-2">Add Category</div>
                        <form method="post" class="row g-3">
                            <input type="hidden" name="action" value="add_category">
                            <div class="col-12">
                                <label class="form-label">Category Name</label>
                                <input class="form-control" name="name" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Default Priority</label>
                                <select class="form-select" name="priority" required>
                                    <option value="urgent">Urgent</option>
                                    <option value="high">High</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="low">Low</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <button class="btn btn-primary" type="submit"><i class="bi bi-plus-circle me-1"></i>Add</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-12 col-xl-7">
                    <div class="panel p-0">
                        <div class="p-3 border-bottom" style="border-color:#eef2f8 !important;">
                            <div class="fw-bold">Categories</div>
                            <div class="text-muted" style="font-size:.9rem;">Used when creating maintenance requests.</div>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Default Priority</th>
                                        <th>Created</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if (!$categories): ?>
                                    <tr><td colspan="4" class="text-center text-muted py-4">No categories found.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($categories as $c): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= e((string)$c['name']) ?></td>
                                            <td><span class="badge text-bg-light border" style="font-weight:700;"><?= e(ucfirst((string)$c['priority'])) ?></span></td>
                                            <td>
                                                <?php if (isset($c['created_at'])): ?>
                                                    <?= e(date('M j, Y', strtotime((string)$c['created_at']))) ?>
                                                <?php else: ?>
                                                    <span class="text-muted">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end">
                                                <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#editCat<?= e((string)$c['id']) ?>">Edit</button>
                                                <form method="post" class="d-inline">
                                                    <input type="hidden" name="action" value="delete_category">
                                                    <input type="hidden" name="id" value="<?= e((string)$c['id']) ?>">
                                                    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                                </form>

                                                <div class="modal fade" id="editCat<?= e((string)$c['id']) ?>" tabindex="-1" aria-hidden="true">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Edit Category</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <form method="post">
                                                                <div class="modal-body">
                                                                    <input type="hidden" name="action" value="update_category">
                                                                    <input type="hidden" name="id" value="<?= e((string)$c['id']) ?>">
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Name</label>
                                                                        <input class="form-control" name="name" value="<?= e((string)$c['name']) ?>" required>
                                                                    </div>
                                                                    <div class="mb-0">
                                                                        <label class="form-label">Default Priority</label>
                                                                        <select class="form-select" name="priority" required>
                                                                            <option value="urgent" <?= (string)$c['priority'] === 'urgent' ? 'selected' : '' ?>>Urgent</option>
                                                                            <option value="high" <?= (string)$c['priority'] === 'high' ? 'selected' : '' ?>>High</option>
                                                                            <option value="medium" <?= (string)$c['priority'] === 'medium' ? 'selected' : '' ?>>Medium</option>
                                                                            <option value="low" <?= (string)$c['priority'] === 'low' ? 'selected' : '' ?>>Low</option>
                                                                        </select>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                                                                    <button class="btn btn-primary" type="submit">Save</button>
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
