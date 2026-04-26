<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/db_connect.php';

ensure_session_started();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = post_string('identifier', 100);
    $password = trim((string)($_POST['password'] ?? ''));

    if ($identifier === '' || $password === '') {
        $error = 'Please enter your ID/Email and password.';
    } else {
        try {
            $stmt = db()->prepare('SELECT id, identifier, email, full_name, role, password_hash, is_active FROM users WHERE (identifier = :identifier OR email = :email_identifier) LIMIT 1');
            $stmt->execute(['identifier' => $identifier, 'email_identifier' => $identifier]);
            $user = $stmt->fetch();
        } catch (PDOException $ex) {
            if (($ex->getCode() ?? '') === '42S02') {
                $error = 'Database is not initialized yet. Please import database/schema.sql into MySQL (database: mrms_unilak), then refresh this page.';
            } else {
                $error = 'Database connection error. Please check your connection settings in config/config.php.';
                $isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true);
                if ($isLocal) {
                    $error .= ' (' . (string)$ex->getCode() . ') ' . $ex->getMessage();
                }
            }
            $user = false;
        }

        $ok = false;
        if ($user && (int)$user['is_active']) {
            $stored = (string)$user['password_hash'];
            $ok = password_verify($password, $stored) || hash_equals($stored, $password);
        }

        if (!$user) {
            if ($error === '') {
                $error = 'Account not found.';
            }
        } elseif (!(int)$user['is_active']) {
            if ($error === '') {
                $error = 'Your account is disabled.';
            }
        } elseif (!$ok) {
            if ($error === '') {
                $error = 'Invalid password.';
            }
        } else {
            if ($user) {
                $stored = (string)$user['password_hash'];
                $looksPlain = ($stored === '' || $stored[0] !== '$');
                $needsRehash = (!$looksPlain && password_needs_rehash($stored, PASSWORD_DEFAULT));

                if ($looksPlain || $needsRehash) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $up = db()->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
                    $up->execute(['hash' => $newHash, 'id' => (int)$user['id']]);
                    $user['password_hash'] = $newHash;
                }

                login_user($user);
                redirect(base_url('/public/index.php'));
            }
        }
    }
}

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - MRMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light" style="min-height: 100vh;">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-11 col-sm-10 col-md-7 col-lg-5 col-xl-4">
            <div class="card shadow-lg border-0 rounded-4 overflow-hidden" style="background: #f8f9fa;">
                <div class="p-4 text-center text-white" style="background: radial-gradient(circle at top left, #b31217 0%, #0b2a56 85%);">
                    <div class="mx-auto mb-2 d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 58px; height: 58px; background: rgba(255,255,255,0.10);">
                        <i class="bi bi-bank" style="font-size: 28px; color: #f2b705;"></i>
                    </div>
                    <h1 class="h3 fw-bold mb-1">Welcome to UNILAK</h1>
                    <div class="small opacity-75">Maintenance Request Management System</div>
                </div>

                <div class="card-body p-4">
                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="post" novalidate>
                        <div class="mb-3">
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-white border-2" style="border-color:#f0b429; border-right:0;">
                                    <i class="bi bi-person-vcard text-danger"></i>
                                </span>
                                <input name="identifier" class="form-control border-2" placeholder="Student ID / Staff ID / Email" style="border-color:#f0b429; border-left:0;" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-white border-2" style="border-color:#dee2e6; border-right:0;">
                                    <i class="bi bi-lock-fill text-danger"></i>
                                </span>
                                <input id="loginPassword" type="password" name="password" class="form-control border-2" placeholder="Password" style="border-color:#dee2e6; border-left:0;" required>
                                <button class="input-group-text bg-white border-2" type="button" style="border-color:#dee2e6;" data-toggle-password="#loginPassword" aria-label="Show/Hide password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button class="btn btn-lg w-100 text-white fw-semibold" type="submit" style="background: linear-gradient(90deg,#8b1b1b,#f0a500); border: none;">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Login
                        </button>
                    </form>

                    <div class="rounded-4 mt-3 p-3" style="border: 2px solid #f0b429; background: #fff;">
                        <div class="d-flex gap-2 align-items-start mb-1">
                            <i class="bi bi-info-circle-fill text-danger"></i>
                            <div class="small">For Students: Use your Student ID</div>
                        </div>
                        <div class="d-flex gap-2 align-items-start mb-1">
                            <i class="bi bi-info-circle-fill text-danger"></i>
                            <div class="small">For Staff: Use your Employee ID</div>
                        </div>
                        <div class="d-flex gap-2 align-items-start mb-1">
                            <i class="bi bi-info-circle-fill text-danger"></i>
                            <div class="small">For Faculty: Use your Staff ID or Email</div>
                        </div>
                        <div class="d-flex gap-2 align-items-start">
                            <i class="bi bi-telephone-fill text-danger"></i>
                            <div class="small">Contact the administrator if you don't have login credentials</div>
                        </div>
                    </div>

                    <div class="rounded-4 mt-3 p-3" style="background: #f1f3f5; border: 1px solid #e9ecef;">
                        <div class="text-danger fw-bold mb-2">Demo Credentials:</div>
                        <div class="small mb-1"><i class="bi bi-person-gear me-2"></i>Admin: admin@unilak.ac.rw / admin123</div>
                        <div class="small mb-1"><i class="bi bi-person-badge me-2"></i>Staff: john.technician@unilak.ac.rw / staff123</div>
                        <div class="small"><i class="bi bi-person me-2"></i>Student: 20210001 / student123</div>
                    </div>

                    <div class="mt-3">
                        <a class="btn btn-outline-primary w-100" href="<?= e(base_url('/auth/register.php')) ?>"><i class="bi bi-person-plus me-2"></i>Create Account</a>
                    </div>

                    <div class="mt-3">
                        <a class="btn btn-outline-secondary w-100" href="<?= e(base_url('/public/index.php')) ?>">Back</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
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
</body>
</html>
