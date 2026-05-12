<?php
require 'config.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$success = '';
$error = '';

// Admin uses hardcoded credentials — block credential change for them
// (or allow if you want; toggle the flag below)
$is_admin = ($role === 'Admin' && $user_id === 999);

/* ─────────────────────────────────────────
   Handle POST
───────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$is_admin) {

    $action = $_POST['action'] ?? '';
    $current_password = $_POST['current_password'] ?? '';

    // Verify current password first
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($current_password, $user['password_hash'])) {
        $error = "Current password is incorrect.";
    } else {

        /* ── Change Username ── */
        if ($action === 'change_username') {
            $new_username = trim($_POST['new_username'] ?? '');

            if (empty($new_username)) {
                $error = "New username cannot be empty.";
            } elseif (strlen($new_username) < 4) {
                $error = "Username must be at least 4 characters.";
            } elseif (!preg_match('/^[a-zA-Z0-9_.\-]+$/', $new_username)) {
                $error = "Username may only contain letters, numbers, underscores, dots, and hyphens.";
            } else {
                // Check uniqueness
                $check = $pdo->prepare("SELECT user_id FROM users WHERE username = ? AND user_id != ?");
                $check->execute([$new_username, $user_id]);
                if ($check->fetch()) {
                    $error = "That username is already taken. Please choose another.";
                } else {
                    $pdo->prepare("UPDATE users SET username = ? WHERE user_id = ?")
                        ->execute([$new_username, $user_id]);
                    $_SESSION['username'] = $new_username;
                    $success = "Username successfully updated to <strong>" . htmlspecialchars($new_username) . "</strong>.";
                }
            }

            /* ── Change Password ── */
        } elseif ($action === 'change_password') {
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';

            if (empty($new_password)) {
                $error = "New password cannot be empty.";
            } elseif (strlen($new_password) < 8) {
                $error = "New password must be at least 8 characters.";
            } elseif ($new_password !== $confirm_password) {
                $error = "New passwords do not match.";
            } elseif ($current_password === $new_password) {
                $error = "New password must be different from the current one.";
            } else {
                $hash = password_hash($new_password, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?")
                    ->execute([$hash, $user_id]);
                $success = "Password successfully updated. Please use your new password next time you log in.";
            }
        }
    }
}

/* ─────────────────────────────────────────
   Role colours & icons
───────────────────────────────────────── */
$role_styles = [
    'Student' => ['color' => '#3B82F6', 'icon' => 'bi-mortarboard-fill', 'label' => 'Student'],
    'Teacher' => ['color' => '#10B981', 'icon' => 'bi-person-video3', 'label' => 'Teacher'],
    'Dean' => ['color' => '#8B5CF6', 'icon' => 'bi-award-fill', 'label' => 'Dean'],
    'Registrar' => ['color' => '#F59E0B', 'icon' => 'bi-clipboard2-data-fill', 'label' => 'Registrar'],
    'Finance' => ['color' => '#EF4444', 'icon' => 'bi-cash-coin', 'label' => 'Finance Officer'],
    'Cashier' => ['color' => '#06B6D4', 'icon' => 'bi-receipt-cutoff', 'label' => 'Cashier'],
    'Admin' => ['color' => '#6366F1', 'icon' => 'bi-shield-lock-fill', 'label' => 'Administrator'],
];
$style = $role_styles[$role] ?? ['color' => '#64748B', 'icon' => 'bi-person-fill', 'label' => $role];
$accent = $style['color'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings — Penguin University</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <style>
        :root {
            --accent: <?= $accent ?>;
            --accent-light: <?= $accent ?>22;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f0f4f8;
            min-height: 100vh;
        }

        /* ── Top bar ── */
        .topbar {
            background: #fff;
            border-bottom: 1px solid #e2e8f0;
            padding: 0.85rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .topbar-brand {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 700;
            font-size: 1.1rem;
            color: #1e293b;
            text-decoration: none;
        }

        .topbar-brand img {
            width: 36px;
            border-radius: 8px;
        }

        .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.3rem 0.9rem;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
            background: var(--accent-light);
            color: var(--accent);
        }

        .btn-back {
            font-size: 0.85rem;
            color: #64748b;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            transition: color .2s;
        }

        .btn-back:hover {
            color: var(--accent);
        }

        /* ── Page layout ── */
        .page-wrapper {
            max-width: 860px;
            margin: 2.5rem auto;
            padding: 0 1.25rem 3rem;
        }

        .page-title {
            font-size: 1.6rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 0.3rem;
        }

        .page-subtitle {
            color: #64748b;
            font-size: 0.9rem;
        }

        /* ── Cards ── */
        .settings-card {
            background: #fff;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 1px 4px rgba(0, 0, 0, .06), 0 4px 16px rgba(0, 0, 0, .04);
            transition: box-shadow .25s;
        }

        .settings-card:hover {
            box-shadow: 0 4px 20px rgba(0, 0, 0, .1);
        }

        .card-header-custom {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #f1f5f9;
        }

        .card-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            background: var(--accent-light);
            color: var(--accent);
            flex-shrink: 0;
        }

        .card-title-text {
            font-size: 1.05rem;
            font-weight: 700;
            color: #1e293b;
        }

        .card-desc-text {
            font-size: 0.8rem;
            color: #94a3b8;
        }

        /* ── Form controls ── */
        .form-label {
            font-size: 0.82rem;
            font-weight: 600;
            color: #475569;
            margin-bottom: 0.35rem;
            letter-spacing: .02em;
        }

        .form-control {
            border-radius: 9px;
            border: 1.5px solid #e2e8f0;
            padding: 0.65rem 1rem;
            font-size: 0.9rem;
            transition: border-color .2s, box-shadow .2s;
        }

        .form-control:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-light);
        }

        .input-group .form-control {
            border-right: none;
        }

        .input-group .btn {
            border: 1.5px solid #e2e8f0;
            border-left: none;
            border-radius: 0 9px 9px 0;
            background: #f8fafc;
            color: #64748b;
        }

        .input-group .btn:hover {
            background: #f1f5f9;
            color: #1e293b;
        }

        .btn-submit {
            background: var(--accent);
            color: #fff;
            border: none;
            border-radius: 9px;
            padding: 0.65rem 1.8rem;
            font-weight: 600;
            font-size: 0.9rem;
            transition: opacity .2s, transform .15s;
        }

        .btn-submit:hover {
            opacity: 0.88;
            transform: translateY(-1px);
            color: #fff;
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        /* ── Strength meter ── */
        .strength-wrap {
            margin-top: 0.5rem;
        }

        .strength-bar {
            height: 5px;
            border-radius: 99px;
            background: #e2e8f0;
            overflow: hidden;
        }

        .strength-fill {
            height: 100%;
            width: 0%;
            border-radius: 99px;
            transition: width .35s, background .35s;
        }

        .strength-label {
            font-size: 0.73rem;
            font-weight: 600;
            margin-top: 0.25rem;
        }

        /* ── Alert ── */
        .alert-custom {
            border-radius: 10px;
            border: none;
            font-size: 0.87rem;
            padding: 0.9rem 1.2rem;
            display: flex;
            align-items: flex-start;
            gap: 0.6rem;
        }

        .alert-success-custom {
            background: #dcfce7;
            color: #166534;
        }

        .alert-danger-custom {
            background: #fee2e2;
            color: #991b1b;
        }

        /* ── Info card for admin ── */
        .info-box {
            background: #fef9c3;
            border: 1.5px solid #fef08a;
            border-radius: 12px;
            padding: 1.2rem 1.5rem;
            display: flex;
            gap: 0.75rem;
            align-items: flex-start;
            color: #713f12;
            font-size: 0.88rem;
        }

        /* ── Current user info strip ── */
        .user-strip {
            background: var(--accent-light);
            border-radius: 10px;
            padding: 0.75rem 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.7rem;
            margin-bottom: 1.4rem;
            font-size: 0.88rem;
            color: var(--accent);
            font-weight: 600;
        }

        /* ── Divider ── */
        .section-divider {
            height: 1px;
            background: #f1f5f9;
            margin: 1.5rem 0;
        }

        @media (max-width: 576px) {
            .topbar {
                padding: 0.75rem 1rem;
            }

            .page-wrapper {
                margin-top: 1.5rem;
            }

            .settings-card {
                padding: 1.4rem;
            }
        }
    </style>
</head>

<body>

    <!-- ── Top bar ── -->
    <header class="topbar">
        <a href="dashboard.php" class="topbar-brand">
            <img src="download.jpg" alt="Penguin U">
            Penguin University
        </a>
        <div class="d-flex align-items-center gap-3">
            <span class="role-badge">
                <i class="bi <?= $style['icon'] ?>"></i>
                <?= htmlspecialchars($style['label']) ?>
            </span>
            <a href="dashboard.php" class="btn-back">
                <i class="bi bi-arrow-left"></i> Dashboard
            </a>
        </div>
    </header>

    <!-- ── Page content ── -->
    <main class="page-wrapper">

        <h1 class="page-title">Account Settings</h1>
        <p class="page-subtitle">Manage your login credentials for your
            <?= htmlspecialchars($style['label']) ?> account.
        </p>

        <!-- Global alerts -->
        <?php if ($success): ?>
            <div class="alert-custom alert-success-custom mt-3 mb-2">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <div>
                    <?= $success ?>
                </div>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert-custom alert-danger-custom mt-3 mb-2">
                <i class="bi bi-exclamation-circle-fill fs-5"></i>
                <div>
                    <?= htmlspecialchars($error) ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($is_admin): ?>
            <!-- Admin notice -->
            <div class="info-box mt-3">
                <i class="bi bi-shield-lock-fill fs-5 flex-shrink-0 mt-1"></i>
                <div>
                    <strong>Admin account credentials are managed separately.</strong><br>
                    The built-in Admin account uses hardcoded credentials. To change them, edit <code>login.php</code> on
                    the server.
                </div>
            </div>

        <?php else: ?>

            <!-- ─────── Change Username ─────── -->
            <div class="settings-card mt-3">
                <div class="card-header-custom">
                    <div class="card-icon"><i class="bi bi-person-badge-fill"></i></div>
                    <div>
                        <div class="card-title-text">Change Username</div>
                        <div class="card-desc-text">Update your login username</div>
                    </div>
                </div>

                <div class="user-strip">
                    <i class="bi bi-person-circle"></i>
                    Current username: <span id="currentUsernameDisplay">
                        <?= htmlspecialchars($_SESSION['username'] ?? '') ?>
                    </span>
                </div>

                <form method="POST" autocomplete="off" id="usernameForm">
                    <input type="hidden" name="action" value="change_username">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">New Username</label>
                            <input type="text" name="new_username" class="form-control" placeholder="e.g. juan_dela_cruz"
                                minlength="4" pattern="[a-zA-Z0-9_.\\-]+"
                                title="Letters, numbers, underscores, dots, hyphens only" required>
                            <div class="form-text text-muted" style="font-size:.76rem">
                                Min 4 characters · Letters, numbers, _ . - only
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Current Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="current_password" id="cp_username" class="form-control"
                                    placeholder="Confirm your password" required>
                                <button type="button" class="btn" onclick="toggleVis('cp_username','eye_cpu')">
                                    <i class="bi bi-eye" id="eye_cpu"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-submit">
                            <i class="bi bi-check2-circle me-1"></i> Update Username
                        </button>
                    </div>
                </form>
            </div>


            <!-- ─────── Change Password ─────── -->
            <div class="settings-card">
                <div class="card-header-custom">
                    <div class="card-icon"><i class="bi bi-key-fill"></i></div>
                    <div>
                        <div class="card-title-text">Change Password</div>
                        <div class="card-desc-text">Keep your account secure with a strong password</div>
                    </div>
                </div>

                <form method="POST" autocomplete="off" id="passwordForm">
                    <input type="hidden" name="action" value="change_password">

                    <div class="mb-3">
                        <label class="form-label">Current Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" name="current_password" id="cp_pass" class="form-control"
                                placeholder="Enter your current password" required>
                            <button type="button" class="btn" onclick="toggleVis('cp_pass','eye_cpp')">
                                <i class="bi bi-eye" id="eye_cpp"></i>
                            </button>
                        </div>
                    </div>

                    <div class="section-divider"></div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">New Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="new_password" id="new_pass" class="form-control"
                                    placeholder="At least 8 characters" minlength="8" oninput="checkStrength(this.value)"
                                    required>
                                <button type="button" class="btn" onclick="toggleVis('new_pass','eye_np')">
                                    <i class="bi bi-eye" id="eye_np"></i>
                                </button>
                            </div>

                            <!-- Strength meter -->
                            <div class="strength-wrap">
                                <div class="strength-bar">
                                    <div class="strength-fill" id="strengthFill"></div>
                                </div>
                                <div class="strength-label" id="strengthLabel" style="color:#94a3b8">Type a password…</div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="confirm_password" id="confirm_pass" class="form-control"
                                    placeholder="Re-enter new password" oninput="checkMatch()" required>
                                <button type="button" class="btn" onclick="toggleVis('confirm_pass','eye_cp')">
                                    <i class="bi bi-eye" id="eye_cp"></i>
                                </button>
                            </div>
                            <div class="form-text" id="matchMsg" style="font-size:.76rem"></div>
                        </div>
                    </div>

                    <!-- Password tips -->
                    <div class="mt-3 p-3" style="background:#f8fafc;border-radius:10px;font-size:.8rem;color:#64748b;">
                        <strong style="color:#475569;">Tips for a strong password:</strong>
                        <ul class="mb-0 mt-1 ps-3">
                            <li>Use at least 8 characters</li>
                            <li>Mix uppercase and lowercase letters</li>
                            <li>Include numbers and special characters (e.g. <code>@#!$</code>)</li>
                            <li>Avoid using your name or username</li>
                        </ul>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-submit" id="submitPassBtn">
                            <i class="bi bi-shield-check me-1"></i> Update Password
                        </button>
                    </div>
                </form>
            </div>

        <?php endif; ?>

        <!-- Back link -->
        <div class="text-center mt-2">
            <a href="dashboard.php" class="btn-back d-inline-flex">
                <i class="bi bi-arrow-left"></i> Back to my dashboard
            </a>
        </div>

    </main>

    <script>
        /* ── Toggle password visibility ── */
        function toggleVis(inputId, iconId) {
            const el = document.getElementById(inputId);
            const ic = document.getElementById(iconId);
            if (el.type === 'password') {
                el.type = 'text';
                ic.classList.replace('bi-eye', 'bi-eye-slash');
            } else {
                el.type = 'password';
                ic.classList.replace('bi-eye-slash', 'bi-eye');
            }
        }

        /* ── Password strength ── */
        function checkStrength(val) {
            const fill = document.getElementById('strengthFill');
            const label = document.getElementById('strengthLabel');

            let score = 0;
            if (val.length >= 8) score++;
            if (val.length >= 12) score++;
            if (/[A-Z]/.test(val)) score++;
            if (/[0-9]/.test(val)) score++;
            if (/[^a-zA-Z0-9]/.test(val)) score++;

            const levels = [
                { pct: '0%', color: '#e2e8f0', text: 'Type a password…', txtColor: '#94a3b8' },
                { pct: '20%', color: '#ef4444', text: 'Very Weak', txtColor: '#ef4444' },
                { pct: '40%', color: '#f97316', text: 'Weak', txtColor: '#f97316' },
                { pct: '60%', color: '#eab308', text: 'Fair', txtColor: '#ca8a04' },
                { pct: '80%', color: '#22c55e', text: 'Strong', txtColor: '#16a34a' },
                { pct: '100%', color: '#10b981', text: 'Very Strong ✓', txtColor: '#059669' },
            ];

            const lvl = val.length === 0 ? levels[0] : levels[Math.min(score, 5)];
            fill.style.width = lvl.pct;
            fill.style.background = lvl.color;
            label.textContent = lvl.text;
            label.style.color = lvl.txtColor;
        }

        /* ── Confirm match ── */
        function checkMatch() {
            const np = document.getElementById('new_pass').value;
            const cp = document.getElementById('confirm_pass').value;
            const msg = document.getElementById('matchMsg');
            if (cp === '') { msg.textContent = ''; return; }
            if (np === cp) {
                msg.textContent = '✓ Passwords match';
                msg.style.color = '#16a34a';
            } else {
                msg.textContent = '✗ Passwords do not match';
                msg.style.color = '#dc2626';
            }
        }

        /* ── Client-side guard: prevent submit if passwords don't match ── */
        document.getElementById('passwordForm')?.addEventListener('submit', function (e) {
            const np = document.getElementById('new_pass').value;
            const cp = document.getElementById('confirm_pass').value;
            if (np !== cp) {
                e.preventDefault();
                document.getElementById('matchMsg').textContent = '✗ Passwords do not match';
                document.getElementById('matchMsg').style.color = '#dc2626';
            }
        });
    </script>

</body>

</html>