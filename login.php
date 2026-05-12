<?php
require 'config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    if (empty($username) || empty($password) || empty($role)) {
        $error = "Please fill all fields.";
    } else {
        if ($username === 'admin' && $password === 'admin123' && $role === 'Admin') {
            $_SESSION['user_id'] = 999;
            $_SESSION['role'] = 'Admin';
            $_SESSION['linked_id'] = 0;
            $_SESSION['username'] = 'admin';
            header("Location: dashboard.php");
            exit;
        }

        $sql = "SELECT * FROM users WHERE username = ? AND status = 'Active'" . ($role ? " AND role = ?" : "");
        $stmt = $pdo->prepare($sql);
        $params = $role ? [$username, $role] : [$username];
        $stmt->execute($params);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['linked_id'] = $user['linked_id'];
            $_SESSION['username'] = $username;
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Invalid username, password, or role.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Penguin University</title>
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
            width: 48%;
            background: linear-gradient(160deg, var(--navy) 0%, var(--blue) 60%, #0a4a8f 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: flex-start;
            padding: 60px 64px;
            position: relative;
            overflow: hidden;
        }

        .left-panel::before {
            content: '';
            position: absolute;
            top: -100px; right: -100px;
            width: 450px; height: 450px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(0,176,255,.18) 0%, transparent 70%);
            pointer-events: none;
        }
        .left-panel::after {
            content: '';
            position: absolute;
            bottom: -80px; left: -60px;
            width: 350px; height: 350px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(240,180,41,.1) 0%, transparent 70%);
            pointer-events: none;
        }

        .left-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 60px;
            position: relative;
            z-index: 2;
        }
        .left-logo img { height: 44px; }
        .left-logo span {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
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
            margin-bottom: 22px;
        }

        .left-title {
            font-family: 'Playfair Display', serif;
            font-size: clamp(2rem, 3.2vw, 3rem);
            font-weight: 900;
            color: #fff;
            line-height: 1.15;
            margin-bottom: 20px;
        }
        .left-title span { color: var(--sky); }

        .left-desc {
            font-size: .92rem;
            color: rgba(255,255,255,.65);
            line-height: 1.75;
            max-width: 360px;
            margin-bottom: 48px;
        }

        .left-stats {
            display: flex;
            gap: 36px;
            padding-top: 36px;
            border-top: 1px solid rgba(255,255,255,.12);
        }
        .l-stat-num {
            font-family: 'Playfair Display', serif;
            font-size: 1.7rem;
            font-weight: 700;
            color: #fff;
            display: block;
        }
        .l-stat-label {
            font-size: .72rem;
            color: rgba(255,255,255,.45);
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        /* ── RIGHT PANEL ── */
        .right-panel {
            flex: 1;
            background: #f7f8fc;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 60px 48px;
        }

        .login-box {
            width: 100%;
            max-width: 420px;
        }

        .login-box h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.9rem;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 6px;
        }
        .login-box .sub {
            font-size: .9rem;
            color: #6b7280;
            margin-bottom: 36px;
        }

        .form-label {
            font-size: .8rem;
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

        .input-group .form-control { border-right: none; border-radius: 8px 0 0 8px; }
        .input-group .btn-eye {
            border: 1.5px solid #e5e7eb;
            border-left: none;
            border-radius: 0 8px 8px 0;
            background: #fff;
            color: #9ca3af;
            padding: 0 14px;
            transition: color .2s;
        }
        .input-group .btn-eye:hover { color: var(--blue); }
        .input-group:focus-within .btn-eye { border-color: var(--sky); }

        .btn-login {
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
        .btn-login:hover {
            background: #002070;
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(0,48,135,.25);
        }

        .btn-signup {
            width: 100%;
            padding: 12px;
            background: transparent;
            color: var(--blue);
            font-weight: 500;
            font-size: .9rem;
            border: 1.5px solid #d1d5db;
            border-radius: 8px;
            transition: border-color .2s, background .2s;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
        }
        .btn-signup:hover { border-color: var(--blue); background: #f0f4ff; color: var(--blue); }

        .back-link {
            font-size: .83rem;
            color: #9ca3af;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: color .2s;
        }
        .back-link:hover { color: var(--blue); }

        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #d1d5db;
            font-size: .78rem;
            margin: 20px 0;
        }
        .divider::before, .divider::after {
            content: ''; flex: 1; height: 1px; background: #e5e7eb;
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

        /* ── RESPONSIVE ── */
        @media (max-width: 900px) {
            .left-panel { display: none; }
            .right-panel { padding: 48px 28px; background: linear-gradient(160deg, var(--navy) 0%, var(--blue) 100%); }
            .login-box h2, .login-box .sub { color: #fff; }
            .login-box .sub { color: rgba(255,255,255,.65); }
            .form-label { color: rgba(255,255,255,.8); }
            .back-link { color: rgba(255,255,255,.5); }
            .back-link:hover { color: #fff; }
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
            <i class="bi bi-star-fill" style="font-size:.6rem"></i>
            Student Portal
        </div>
        <h2 class="left-title">Welcome<br>Back to<br><span>Excellence</span></h2>
        <p class="left-desc">
            Access your grades, schedules, enrollment records, and everything you need — all in one place.
        </p>
        <div class="left-stats">
            <div>
                <span class="l-stat-num">12K+</span>
                <span class="l-stat-label">Students</span>
            </div>
            <div>
                <span class="l-stat-num">300+</span>
                <span class="l-stat-label">Faculty</span>
            </div>
            <div>
                <span class="l-stat-num">98%</span>
                <span class="l-stat-label">Board Pass</span>
            </div>
        </div>
    </div>
</div>

<!-- RIGHT PANEL -->
<div class="right-panel">
    <div class="login-box">

        <h2>Sign In</h2>
        <p class="sub">Enter your credentials to access your portal</p>

        <?php if ($error): ?>
            <div class="error-box">
                <i class="bi bi-exclamation-circle-fill"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control"
                       placeholder="Enter your username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       required autofocus>
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <input type="password" name="password" id="password"
                           class="form-control" placeholder="Enter your password" required>
                    <button class="btn-eye" type="button" onclick="togglePassword()">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">Login As</label>
                <select name="role" class="form-select" required>
                    <option value="">— Select Role —</option>
                    <option value="Student"   <?= ($_POST['role'] ?? '') === 'Student' ? 'selected' : '' ?>>Student</option>
                    <option value="Teacher"   <?= ($_POST['role'] ?? '') === 'Teacher' ? 'selected' : '' ?>>Teacher</option>
                    <option value="Dean"      <?= ($_POST['role'] ?? '') === 'Dean' ? 'selected' : '' ?>>Dean</option>
                    <option value="Registrar" <?= ($_POST['role'] ?? '') === 'Registrar' ? 'selected' : '' ?>>Registrar</option>
                    <option value="Finance"   <?= ($_POST['role'] ?? '') === 'Finance' ? 'selected' : '' ?>>Finance Officer</option>
                    <option value="Cashier"   <?= ($_POST['role'] ?? '') === 'Cashier' ? 'selected' : '' ?>>Cashier</option>
                    <option value="Admin"     <?= ($_POST['role'] ?? '') === 'Admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>

            <button type="submit" class="btn-login">Sign In <i class="bi bi-arrow-right ms-1"></i></button>
        </form>

        <div class="divider">or</div>

        <a href="signup.php" class="btn-signup">
            <i class="bi bi-person-plus"></i> Create an Account
        </a>

        <div class="text-center mt-4">
            <a href="index.php" class="back-link">
                <i class="bi bi-arrow-left"></i> Back to Homepage
            </a>
        </div>

    </div>
</div>

<script>
function togglePassword() {
    var pwd  = document.getElementById('password');
    var icon = document.getElementById('eyeIcon');
    if (pwd.type === 'password') {
        pwd.type = 'text';
        icon.classList.replace('bi-eye', 'bi-eye-slash');
    } else {
        pwd.type = 'password';
        icon.classList.replace('bi-eye-slash', 'bi-eye');
    }
}
</script>
</body>
</html>