<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();
require_role(['admin']);

$pdo = db();

$tracking = isset($_GET['tracking']) ? trim((string)$_GET['tracking']) : '';
$error = '';
$success = '';

if ($tracking === '') {
    http_response_code(400);
    echo 'Bad Request';
    exit;
}

$staffStmt = $pdo->query("SELECT id, full_name, identifier, email FROM users WHERE role='staff' AND is_active=1 ORDER BY full_name ASC");
$staffList = $staffStmt->fetchAll();

$load = function () use ($pdo, $tracking): ?array {
    $stmt = $pdo->prepare(
        "SELECT r.*, c.name AS category_name, u.full_name AS requester_name, u.identifier AS requester_identifier, u.email AS requester_email,
                s.full_name AS staff_name, s.identifier AS staff_identifier
         FROM requests r
         JOIN categories c ON c.id = r.category_id
         JOIN users u ON u.id = r.user_id
         LEFT JOIN users s ON s.id = r.assigned_staff_id
         WHERE r.tracking_no = :t
         LIMIT 1"
    );
    $stmt->execute(['t' => $tracking]);
    $row = $stmt->fetch();
    return $row ?: null;
};

$request = $load();
if (!$request) {
    http_response_code(404);
    echo 'Not Found';
    exit;
}

$notify = function (int $userId, string $title, string $message) use ($pdo): void {
    try {
        $stmtN = $pdo->prepare('INSERT INTO notifications (user_id, title, message) VALUES (:uid, :t, :m)');
        $stmtN->execute(['uid' => $userId, 't' => $title, 'm' => $message]);
    } catch (PDOException $ex) {
    }
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? trim((string)$_POST['action']) : '';
    $adminNote = isset($_POST['admin_note']) ? trim((string)$_POST['admin_note']) : '';

    $oldAssigned = isset($request['assigned_staff_id']) ? (int)$request['assigned_staff_id'] : 0;
    $oldStatus = (string)($request['status'] ?? '');

    if ($action === 'approve') {
        $newStaff = isset($_POST['assigned_staff_id']) ? (int)$_POST['assigned_staff_id'] : 0;
        $assigned = $newStaff > 0 ? $newStaff : null;

        $up = $pdo->prepare("UPDATE requests SET status='approved', assigned_staff_id=:sid, admin_note=:note, updated_at=NOW() WHERE tracking_no=:t");
        $up->execute(['sid' => $assigned, 'note' => ($adminNote === '' ? null : $adminNote), 't' => $tracking]);
        $success = 'Request approved successfully.';

        $msg = 'Your request was approved by admin.';
        if ($adminNote !== '') {
            $msg .= "\n\nAdmin note: " . $adminNote;
        }
        $notify((int)$request['user_id'], 'Request Approved: ' . (string)$request['tracking_no'], $msg);

        if ($newStaff > 0 && $newStaff !== $oldAssigned) {
            $notify($newStaff, 'New Assignment: ' . (string)$request['tracking_no'], 'A request was assigned to you. Please review and update status.');
        }
        if ($newStaff <= 0 && $oldAssigned > 0) {
            $notify($oldAssigned, 'Assignment Updated: ' . (string)$request['tracking_no'], 'This request is no longer assigned to you.');
        }

        $request = $load();
    } elseif ($action === 'reject') {
        $up = $pdo->prepare("UPDATE requests SET status='rejected', assigned_staff_id=NULL, admin_note=:note, updated_at=NOW() WHERE tracking_no=:t");
        $up->execute(['note' => ($adminNote === '' ? null : $adminNote), 't' => $tracking]);
        $success = 'Request rejected.';

        $msg = 'Your request was rejected by admin.';
        if ($adminNote !== '') {
            $msg .= "\n\nAdmin note: " . $adminNote;
        }
        $notify((int)$request['user_id'], 'Request Rejected: ' . (string)$request['tracking_no'], $msg);

        if ($oldAssigned > 0) {
            $notify($oldAssigned, 'Request Closed: ' . (string)$request['tracking_no'], 'This request was rejected by admin and removed from your assignments.');
        }

        $request = $load();
    } elseif ($action === 'assign') {
        $newStaff = isset($_POST['assigned_staff_id']) ? (int)$_POST['assigned_staff_id'] : 0;
        if ($newStaff <= 0) {
            $error = 'Please select a staff member to assign.';
        } else {
            $up = $pdo->prepare("UPDATE requests SET assigned_staff_id=:sid, admin_note=:note, updated_at=NOW() WHERE tracking_no=:t");
            $up->execute(['sid' => $newStaff, 'note' => ($adminNote === '' ? null : $adminNote), 't' => $tracking]);
            $success = 'Assignment updated.';

            if ($newStaff !== $oldAssigned) {
                $notify($newStaff, 'New Assignment: ' . (string)$request['tracking_no'], 'A request was assigned to you. Please review and update status.');
                $notify((int)$request['user_id'], 'Request Assigned: ' . (string)$request['tracking_no'], 'Your request has been assigned to a staff member.');
            }

            $request = $load();
        }
    } elseif ($action === 'mark_in_progress') {
        $up = $pdo->prepare("UPDATE requests SET status='in_progress', admin_note=:note, updated_at=NOW() WHERE tracking_no=:t");
        $up->execute(['note' => ($adminNote === '' ? null : $adminNote), 't' => $tracking]);
        $success = 'Marked as in progress.';

        if ($oldStatus !== 'in_progress') {
            $msg = 'Your request is now in progress.';
            if ($adminNote !== '') {
                $msg .= "\n\nAdmin note: " . $adminNote;
            }
            $notify((int)$request['user_id'], 'Request In Progress: ' . (string)$request['tracking_no'], $msg);
        }

        if ($oldAssigned > 0) {
            $notify($oldAssigned, 'Request Status Updated: ' . (string)$request['tracking_no'], 'Admin marked this request as in progress.');
        }

        $request = $load();
    } elseif ($action === 'mark_resolved') {
        $up = $pdo->prepare("UPDATE requests SET status='resolved', admin_note=:note, updated_at=NOW() WHERE tracking_no=:t");
        $up->execute(['note' => ($adminNote === '' ? null : $adminNote), 't' => $tracking]);
        $success = 'Marked as resolved.';

        if ($oldStatus !== 'resolved') {
            $msg = 'Your request was marked as resolved.';
            if ($adminNote !== '') {
                $msg .= "\n\nAdmin note: " . $adminNote;
            }
            $notify((int)$request['user_id'], 'Request Resolved: ' . (string)$request['tracking_no'], $msg);
        }

        if ($oldAssigned > 0) {
            $notify($oldAssigned, 'Request Status Updated: ' . (string)$request['tracking_no'], 'Admin marked this request as resolved.');
        }

        $request = $load();
    } else {
        $error = 'Invalid action.';
    }
}

$pri = (string)$request['priority'];
$priClass = 'text-bg-secondary';
if ($pri === 'urgent') { $priClass = 'text-bg-danger'; }
if ($pri === 'high') { $priClass = 'text-bg-warning'; }
if ($pri === 'medium') { $priClass = 'text-bg-info'; }
if ($pri === 'low') { $priClass = 'text-bg-secondary'; }

$st = (string)$request['status'];
$stClass = 'text-bg-light border';
if ($st === 'pending') { $stClass = 'text-bg-warning'; }
if ($st === 'approved') { $stClass = 'text-bg-primary'; }
if ($st === 'in_progress') { $stClass = 'text-bg-info'; }
if ($st === 'resolved') { $stClass = 'text-bg-success'; }
if ($st === 'rejected') { $stClass = 'text-bg-danger'; }

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Request Details - MRMS</title>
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
            <h1 class="page-title">Request Details</h1>
            <a class="btn btn-outline-primary btn-sm" href="<?= e(base_url('/admin/requests.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Back</a>
        </header>

        <main class="p-4">
            <div class="row g-3">
                <div class="col-12">
                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger mb-3"><?= e($error) ?></div>
                    <?php endif; ?>
                    <?php if ($success !== ''): ?>
                        <div class="alert alert-success mb-3"><?= e($success) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-12 col-xl-7">
                    <div class="panel p-3">
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                            <div>
                                <div class="text-muted" style="font-size:.85rem;">Tracking #</div>
                                <div class="fw-bold" style="font-size:1.15rem;">
                                    <?= e((string)$request['tracking_no']) ?>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <span class="badge <?= e($priClass) ?>" style="font-weight:700;"><?= e(ucfirst($pri)) ?></span>
                                <span class="badge <?= e($stClass) ?>" style="font-weight:700;"><?= e(str_replace('_', ' ', $st)) ?></span>
                            </div>
                        </div>

                        <div class="mt-3">
                            <div class="fw-bold"><?= e((string)$request['issue_title']) ?></div>
                            <div class="text-muted mt-1" style="white-space: pre-wrap;"><?= e((string)$request['issue_description']) ?></div>
                        </div>

                        <div class="row g-3 mt-1">
                            <div class="col-md-6">
                                <div class="text-muted" style="font-size:.85rem;">Category</div>
                                <div class="fw-semibold"><?= e((string)$request['category_name']) ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="text-muted" style="font-size:.85rem;">Submitted</div>
                                <div class="fw-semibold"><?= e(date('M j, Y H:i', strtotime((string)$request['created_at']))) ?></div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted" style="font-size:.85rem;">Building</div>
                                <div class="fw-semibold"><?= e((string)$request['building']) ?></div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted" style="font-size:.85rem;">Floor</div>
                                <div class="fw-semibold"><?= e((string)$request['floor']) ?></div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted" style="font-size:.85rem;">Room</div>
                                <div class="fw-semibold"><?= e((string)$request['room_no']) ?></div>
                            </div>
                        </div>

                        <?php if ((string)$request['photo_path'] !== ''): ?>
                            <div class="mt-3">
                                <div class="text-muted" style="font-size:.85rem;">Photo</div>
                                <a class="btn btn-sm btn-outline-secondary mt-1" href="<?= e(base_url('/public/' . ltrim((string)$request['photo_path'], '/'))) ?>" target="_blank" rel="noreferrer">Open attachment</a>
                            </div>
                        <?php endif; ?>

                        <?php if ((string)($request['proof_photo_path'] ?? '') !== ''): ?>
                            <div class="mt-3">
                                <div class="text-muted" style="font-size:.85rem;">Completion Proof</div>
                                <a class="btn btn-sm btn-outline-success mt-1" href="<?= e(base_url('/public/' . ltrim((string)$request['proof_photo_path'], '/'))) ?>" target="_blank" rel="noreferrer">Open proof</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-12 col-xl-5">
                    <div class="panel p-3">
                        <div class="fw-bold mb-2">Admin Actions</div>

                        <form method="post" class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Assign Staff</label>
                                <select class="form-select" name="assigned_staff_id">
                                    <option value="">Unassigned</option>
                                    <?php foreach ($staffList as $s): ?>
                                        <option value="<?= e((string)$s['id']) ?>" <?= (int)$request['assigned_staff_id'] === (int)$s['id'] ? 'selected' : '' ?>>
                                            <?= e((string)$s['full_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Admin Note</label>
                                <textarea class="form-control" name="admin_note" rows="3" placeholder="Optional note..."><?= e((string)($request['admin_note'] ?? '')) ?></textarea>
                            </div>

                            <div class="col-12 d-flex flex-wrap gap-2">
                                <button class="btn btn-primary" name="action" value="approve" type="submit"><i class="bi bi-check2-circle me-1"></i>Approve</button>
                                <button class="btn btn-outline-primary" name="action" value="assign" type="submit"><i class="bi bi-person-check me-1"></i>Update Assignment</button>
                                <button class="btn btn-outline-info" name="action" value="mark_in_progress" type="submit"><i class="bi bi-arrow-repeat me-1"></i>Mark In Progress</button>
                                <button class="btn btn-outline-success" name="action" value="mark_resolved" type="submit"><i class="bi bi-check-all me-1"></i>Mark Resolved</button>
                                <button class="btn btn-outline-danger" name="action" value="reject" type="submit"><i class="bi bi-x-circle me-1"></i>Reject</button>
                            </div>
                        </form>
                    </div>

                    <div class="panel p-3 mt-3">
                        <div class="fw-bold mb-2">Requester</div>
                        <div class="mb-1"><span class="text-muted">Name:</span> <span class="fw-semibold"><?= e((string)$request['requester_name']) ?></span></div>
                        <div class="mb-1"><span class="text-muted">ID:</span> <span class="fw-semibold"><?= e((string)$request['requester_identifier']) ?></span></div>
                        <div class="mb-0"><span class="text-muted">Email:</span> <span class="fw-semibold"><?= e((string)($request['requester_email'] ?? '—')) ?></span></div>
                    </div>

                    <div class="panel p-3 mt-3">
                        <div class="fw-bold mb-2">Assigned Staff</div>
                        <?php if ((string)($request['staff_name'] ?? '') === ''): ?>
                            <div class="text-muted">Not assigned</div>
                        <?php else: ?>
                            <div class="mb-1"><span class="text-muted">Name:</span> <span class="fw-semibold"><?= e((string)$request['staff_name']) ?></span></div>
                            <div class="mb-0"><span class="text-muted">ID:</span> <span class="fw-semibold"><?= e((string)$request['staff_identifier']) ?></span></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
</body>
</html>
