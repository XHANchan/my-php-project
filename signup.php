<?php
require 'config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $contact_no = trim($_POST['contact_no'] ?? '');

    $allowed_roles = ['Student', 'Teacher', 'Dean', 'Registrar', 'Finance', 'Cashier'];

    if (!in_array($role, $allowed_roles)) {
        $error = "Invalid role selected.";
    } elseif (empty($full_name) || empty($email)) {
        $error = "Full Name and Email are required.";
    } else {
        try {
            $linked_id = 0;

            if ($role === 'Student') {
                $stmt = $pdo->prepare("INSERT INTO students (full_name, email, contact_no) VALUES (?, ?, ?)");
                $stmt->execute([$full_name, $email, $contact_no]);
                $linked_id = $pdo->lastInsertId();
            } elseif ($role === 'Teacher') {
                $stmt = $pdo->prepare("INSERT INTO teachers (full_name, email, contact_no, department) VALUES (?, ?, ?, 'Faculty')");
                $stmt->execute([$full_name, $email, $contact_no]);
                $linked_id = $pdo->lastInsertId();
            } elseif ($role === 'Dean') {
                $stmt = $pdo->prepare("INSERT INTO deans (full_name, email, contact_no, department) VALUES (?, ?, ?, 'Academic Affairs')");
                $stmt->execute([$full_name, $email, $contact_no]);
                $linked_id = $pdo->lastInsertId();
            } elseif ($role === 'Registrar') {
                $stmt = $pdo->prepare("INSERT INTO registrars (full_name, email, contact_no) VALUES (?, ?, ?)");
                $stmt->execute([$full_name, $email, $contact_no]);
                $linked_id = $pdo->lastInsertId();
            } elseif ($role === 'Cashier') {
                $stmt = $pdo->prepare("INSERT INTO cashiers (full_name, email, contact_no) VALUES (?, ?, ?)");
                $stmt->execute([$full_name, $email, $contact_no]);
                $linked_id = $pdo->lastInsertId();
            } elseif ($role === 'Finance') {
                $stmt = $pdo->prepare("INSERT INTO finance_staff (full_name, email, contact_no) VALUES (?, ?, ?)");
                $stmt->execute([$full_name, $email, $contact_no]);
                $linked_id = $pdo->lastInsertId();
            }

            $default_username = strtolower($role) . $linked_id;
            $default_password = "Penguin2026";
            $hash = password_hash($default_password, PASSWORD_DEFAULT);

            $pdo->prepare("INSERT INTO users (username, password_hash, role, linked_id, status) VALUES (?, ?, ?, ?, 'Pending')")
                ->execute([$default_username, $hash, $role, $linked_id]);

            $success = [
                'username' => $default_username,
                'password' => $default_password,
            ];

        } catch (Exception $e) {
            $error = "Registration failed: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up — Penguin University</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">

    <style>
        :root {
            --navy: #001a4d;
            --blue: #003087;
            --sky:  #00b0ff;
            --gold: #f0b429;
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'DM Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            background: var(--navy);
        }

        /* ── LEFT PANEL ── */
        .left-panel {
            width: 42%;
            background: linear-gradient(160deg, var(--navy) 0%, var(--blue) 60%, #0a4a8f 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: flex-start;
            padding: 60px 56px;
            position: relative;
            overflow: hidden;
        }
        .left-panel::before {
            content: '';
            position: absolute;
            top: -100px; right: -100px;
            width: 420px; height: 420px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(0,176,255,.18) 0%, transparent 70%);
            pointer-events: none;
        }
        .left-panel::after {
            content: '';
            position: absolute;
            bottom: -80px; left: -60px;
            width: 320px; height: 320px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(240,180,41,.1) 0%, transparent 70%);
            pointer-events: none;
        }

        .left-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 56px;
            position: relative;
            z-index: 2;
        }
        .left-logo img { height: 42px; }
        .left-logo span {
            font-family: 'Playfair Display', serif;
            font-size: 1.25rem;
            font-weight: 700;
            color: #fff;
        }

        .left-content { position: relative; z-index: 2; }

        .left-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(240,180,41,.15);
            border: 1px solid rgba(240,180,41,.3);
            color: var(--gold);
            font-size: .72rem;
            font-weight: 600;
            letter-spacing: .15em;
            text-transform: uppercase;
            padding: 5px 14px;
            border-radius: 20px;
            margin-bottom: 20px;
        }

        .left-title {
            font-family: 'Playfair Display', serif;
            font-size: clamp(1.9rem, 2.8vw, 2.7rem);
            font-weight: 900;
            color: #fff;
            line-height: 1.15;
            margin-bottom: 18px;
        }
        .left-title span { color: var(--sky); }

        .left-desc {
            font-size: .9rem;
            color: rgba(255,255,255,.65);
            line-height: 1.75;
            max-width: 320px;
            margin-bottom: 44px;
        }

        .step-list { list-style: none; padding: 0; }
        .step-list li {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            color: rgba(255,255,255,.7);
            font-size: .88rem;
            margin-bottom: 14px;
        }
        .step-num {
            flex-shrink: 0;
            width: 24px; height: 24px;
            border-radius: 50%;
            background: var(--sky);
            color: #fff;
            font-size: .7rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 1px;
        }

        /* ── RIGHT PANEL ── */
        .right-panel {
            flex: 1;
            background: #f7f8fc;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 48px 48px;
            overflow-y: auto;
        }

        .signup-box {
            width: 100%;
            max-width: 440px;
        }

        .signup-box h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.85rem;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 6px;
        }
        .signup-box .sub {
            font-size: .9rem;
            color: #6b7280;
            margin-bottom: 32px;
        }

        .form-label {
            font-size: .78rem;
            font-weight: 600;
            letter-spacing: .05em;
            text-transform: uppercase;
            color: #374151;
            margin-bottom: 6px;
        }

        .form-control, .form-select {
            border: 1.5px solid #e5e7eb;
            border-radius: 8px;
            padding: 11px 14px;
            font-size: .93rem;
            color: #1a1a2e;
            background: #fff;
            transition: border-color .2s, box-shadow .2s;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--sky);
            box-shadow: 0 0 0 3px rgba(0,176,255,.12);
            outline: none;
        }

        .btn-submit {
            width: 100%;
            padding: 13px;
            background: var(--blue);
            color: #fff;
            font-weight: 600;
            font-size: .95rem;
            border: none;
            border-radius: 8px;
            letter-spacing: .04em;
            transition: background .2s, transform .15s, box-shadow .2s;
            margin-top: 4px;
        }
        .btn-submit:hover {
            background: #002070;
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(0,48,135,.25);
        }

        .error-box {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 8px;
            padding: 12px 16px;
            color: #b91c1c;
            font-size: .88rem;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
        }

        /* success state */
        .success-wrap {
            text-align: center;
        }
        .success-icon {
            width: 72px; height: 72px;
            border-radius: 50%;
            background: #dcfce7;
            color: #15803d;
            font-size: 2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        .success-wrap h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            color: var(--navy);
            margin-bottom: 8px;
        }
        .success-wrap p {
            font-size: .9rem;
            color: #6b7280;
            margin-bottom: 24px;
        }
        .cred-box {
            background: #f0f4ff;
            border: 1px solid #c7d7ff;
            border-radius: 10px;
            padding: 18px 20px;
            text-align: left;
            margin-bottom: 24px;
        }
        .cred-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: .88rem;
            padding: 5px 0;
        }
        .cred-row:not(:last-child) { border-bottom: 1px solid #dde8ff; margin-bottom: 5px; }
        .cred-label { color: #6b7280; font-weight: 500; }
        .cred-value { font-weight: 700; color: var(--blue); font-family: 'DM Mono', monospace; font-size: .9rem; }
        .pending-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #fff8e6;
            border: 1px solid #f0b429;
            color: #b45309;
            font-size: .78rem;
            font-weight: 600;
            padding: 5px 14px;
            border-radius: 20px;
            margin-bottom: 20px;
        }
        .btn-login-now {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--blue);
            color: #fff;
            font-weight: 600;
            font-size: .95rem;
            padding: 13px 32px;
            border-radius: 8px;
            text-decoration: none;
            transition: background .2s, transform .15s;
        }
        .btn-login-now:hover { background: #002070; color: #fff; transform: translateY(-1px); }

        .login-link {
            font-size: .85rem;
            color: #9ca3af;
            text-align: center;
            margin-top: 20px;
        }
        .login-link a { color: var(--blue); text-decoration: none; font-weight: 500; }
        .login-link a:hover { text-decoration: underline; }

        .back-link {
            font-size: .83rem;
            color: #9ca3af;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-top: 16px;
            transition: color .2s;
        }
        .back-link:hover { color: var(--blue); }

        /* responsive */
        @media (max-width: 900px) {
            .left-panel { display: none; }
            .right-panel { padding: 40px 24px; }
        }
    </style>
</head>
<body>

<!-- LEFT PANEL -->
<div class="left-panel">
    <div class="left-logo">
        <img src="penguin.png" alt="Logo">
        <span>Penguin University</span>
    </div>
    <div class="left-content">
        <div class="left-eyebrow">
            <i class="bi bi-person-plus-fill" style="font-size:.6rem"></i>
            New Registration
        </div>
        <h2 class="left-title">Join Our<br><span>University</span><br>Community</h2>
        <p class="left-desc">
            Register your account and become part of Penguin University's growing family of scholars and professionals.
        </p>
        <ul class="step-list">
            <li><span class="step-num">1</span> Fill in your personal details and role</li>
            <li><span class="step-num">2</span> Submit your registration for admin review</li>
            <li><span class="step-num">3</span> Receive your credentials once approved</li>
            <li><span class="step-num">4</span> Log in and access your portal</li>
        </ul>
    </div>
</div>

<!-- RIGHT PANEL -->
<div class="right-panel">
    <div class="signup-box">

        <?php if ($success): ?>
            <!-- SUCCESS STATE -->
            <div class="success-wrap">
                <div class="success-icon"><i class="bi bi-check-lg"></i></div>
                <h3>Registration Submitted!</h3>
                <p>Your account is pending admin approval. Save your credentials below.</p>

                <div class="pending-badge">
                    <i class="bi bi-hourglass-split"></i> Pending Admin Approval
                </div>

                <div class="cred-box">
                    <div class="cred-row">
                        <span class="cred-label">Username</span>
                        <span class="cred-value"><?= htmlspecialchars($success['username']) ?></span>
                    </div>
                    <div class="cred-row">
                        <span class="cred-label">Password</span>
                        <span class="cred-value"><?= htmlspecialchars($success['password']) ?></span>
                    </div>
                </div>

                <p style="font-size:.82rem;color:#9ca3af;margin-bottom:24px">
                    Please wait for admin approval before logging in.
                </p>

                <a href="login.php" class="btn-login-now">
                    Go to Login <i class="bi bi-arrow-right"></i>
                </a>
            </div>

        <?php else: ?>
            <!-- FORM STATE -->
            <h2>Create Account</h2>
            <p class="sub">Register to access the university portal</p>

            <?php if ($error): ?>
                <div class="error-box">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Register As</label>
                    <select name="role" class="form-select" required>
                        <option value="">— Select Role —</option>
                        <option value="Student"   <?= ($_POST['role'] ?? '') === 'Student' ? 'selected' : '' ?>>Student</option>
                        <option value="Teacher"   <?= ($_POST['role'] ?? '') === 'Teacher' ? 'selected' : '' ?>>Teacher</option>
                        <option value="Dean"      <?= ($_POST['role'] ?? '') === 'Dean' ? 'selected' : '' ?>>Dean / Program Head</option>
                        <option value="Registrar" <?= ($_POST['role'] ?? '') === 'Registrar' ? 'selected' : '' ?>>Registrar</option>
                        <option value="Cashier"   <?= ($_POST['role'] ?? '') === 'Cashier' ? 'selected' : '' ?>>Cashier</option>
                        <option value="Finance"   <?= ($_POST['role'] ?? '') === 'Finance' ? 'selected' : '' ?>>Finance Officer</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="full_name" class="form-control"
                           placeholder="e.g. Juan Dela Cruz"
                           value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control"
                           placeholder="you@example.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
                <div class="mb-4">
                    <label class="form-label">Contact Number <span style="color:#9ca3af;font-weight:400;text-transform:none;letter-spacing:0">(optional)</span></label>
                    <input type="text" name="contact_no" class="form-control"
                           placeholder="+63 9XX-XXX-XXXX"
                           value="<?= htmlspecialchars($_POST['contact_no'] ?? '') ?>">
                </div>

                <button type="submit" class="btn-submit">
                    Submit Registration <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </form>

            <div class="login-link">
                Already have an account? <a href="login.php">Sign In</a>
            </div>

            <div class="text-center">
                <a href="index.php" class="back-link">
                    <i class="bi bi-arrow-left"></i> Back to Homepage
                </a>
            </div>

        <?php endif; ?>
    </div>
</div>

</body>
</html>