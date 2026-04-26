<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/db_connect.php';

ensure_session_started();

$error = '';
$success = '';

$identifier = '';
$email = '';
$fullName = '';
$role = 'student';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = post_string('identifier', 100);
    $email = post_string('email', 190);
    $fullName = post_string('full_name', 190);
    $role = post_string('role', 20);
    $password = trim((string)($_POST['password'] ?? ''));
    $confirm = trim((string)($_POST['confirm_password'] ?? ''));

    if ($identifier === '' || $fullName === '' || $password === '' || $confirm === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!in_array($role, ['student', 'staff'], true)) {
        $error = 'Invalid role selected.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (mb_strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif (!hash_equals($password, $confirm)) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $pdo = db();

            $existsStmt = $pdo->prepare('SELECT id FROM users WHERE identifier = :identifier LIMIT 1');
            $existsStmt->execute(['identifier' => $identifier]);
            $existsId = $existsStmt->fetchColumn();
            if ($existsId) {
                $error = 'That ID is already registered.';
            } else {
                if ($email !== '') {
                    $existsEmailStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
                    $existsEmailStmt->execute(['email' => $email]);
                    $existsEmailId = $existsEmailStmt->fetchColumn();
                    if ($existsEmailId) {
                        $error = 'That email is already registered.';
                    }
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

                $success = 'Account created successfully. You can now login.';
                $identifier = '';
                $email = '';
                $fullName = '';
                $role = 'student';
            }
        } catch (PDOException $ex) {
            if (($ex->getCode() ?? '') === '42S02') {
                $error = 'Database is not initialized yet. Please import database/schema.sql into MySQL (database: mrms_unilak).';
            } else {
                $error = 'Database connection error. Please check your connection settings in config/config.php.';
                $isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true);
                if ($isLocal) {
                    $error .= ' (' . (string)$ex->getCode() . ') ' . $ex->getMessage();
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
    <title>Register - MRMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light" style="min-height: 100vh;">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-11 col-sm-10 col-md-8 col-lg-6 col-xl-5">
            <div class="card shadow-lg border-0 rounded-4 overflow-hidden" style="background: #f8f9fa;">
                <div class="p-4 text-center text-white" style="background: radial-gradient(circle at top left, #0b2a56 0%, #b31217 85%);">
                    <div class="mx-auto mb-2 d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 58px; height: 58px; background: rgba(255,255,255,0.10);">
                        <i class="bi bi-person-plus" style="font-size: 28px; color: #f2b705;"></i>
                    </div>
                    <h1 class="h3 fw-bold mb-1">Create Account</h1>
                    <div class="small opacity-75">Register to submit and track maintenance requests</div>
                </div>

                <div class="card-body p-4">
                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger mb-3"><?= e($error) ?></div>
                    <?php endif; ?>

                    <?php if ($success !== ''): ?>
                        <div class="alert alert-success mb-3"><?= e($success) ?></div>
                    <?php endif; ?>

                    <form method="post" novalidate>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input name="full_name" value="<?= e($fullName) ?>" class="form-control form-control-lg" placeholder="Your full name" required>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Student ID / Staff ID <span class="text-danger">*</span></label>
                                <input name="identifier" value="<?= e($identifier) ?>" class="form-control form-control-lg" placeholder="e.g. 20210001" required>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Email (optional)</label>
                                <input name="email" value="<?= e($email) ?>" class="form-control form-control-lg" placeholder="name@example.com">
                            </div>

                            <div class="col-12">
                                <label class="form-label">Role <span class="text-danger">*</span></label>
                                <select name="role" class="form-select form-select-lg" required>
                                    <option value="student" <?= $role === 'student' ? 'selected' : '' ?>>Student</option>
                                    <option value="staff" <?= $role === 'staff' ? 'selected' : '' ?>>Staff</option>
                                </select>
                                <div class="form-text">Admin accounts are created by the system administrator.</div>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Password <span class="text-danger">*</span></label>
                                <div class="input-group input-group-lg">
                                    <input id="regPassword" type="password" name="password" class="form-control" placeholder="Create password" required>
                                    <button class="input-group-text" type="button" data-toggle-password="#regPassword" aria-label="Show/Hide password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                <div class="input-group input-group-lg">
                                    <input id="regConfirmPassword" type="password" name="confirm_password" class="form-control" placeholder="Confirm password" required>
                                    <button class="input-group-text" type="button" data-toggle-password="#regConfirmPassword" aria-label="Show/Hide confirm password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <button class="btn btn-lg w-100 text-white fw-semibold mt-4" type="submit" style="background: linear-gradient(90deg,#0b2a56,#f0a500); border: none;">
                            <i class="bi bi-check2-circle me-2"></i>Create Account
                        </button>
                    </form>

                    <div class="mt-3">
                        <a class="btn btn-outline-secondary w-100" href="<?= e(base_url('/auth/login.php')) ?>">Back to Login</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
<script>
    (function () {
        var buttons = document.querySelectorAll('[data-toggle-password]');
        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var sel = btn.getAttribute('data-toggle-password');
                var input = document.querySelector(sel);
                if (!input) return;
                var isPassword = input.getAttribute('type') === 'password';
                input.setAttribute('type', isPassword ? 'text' : 'password');
                var icon = btn.querySelector('i');
                if (icon) {
                    icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
                }
            });
        });
    })();
</script>
</html>
