<?php
require 'config.php';

if ($_SESSION['role'] !== 'Dean') {
    die("Access Denied");
}

/* ── ADD ── */
if (isset($_POST['assign_schedule'])) {
    $teacher_id = (int) $_POST['teacher_id'];
    $course_id = !empty($_POST['course_id']) ? (int) $_POST['course_id'] : NULL;
    $subject_id = (int) $_POST['subject_id'];
    $school_year = trim($_POST['school_year']);
    $semester = trim($_POST['semester']);
    $schedule = trim($_POST['schedule_time'] ?? '');
    $room = trim($_POST['room'] ?? '');
    $days = isset($_POST['days']) && is_array($_POST['days'])
        ? implode(', ', array_map('trim', $_POST['days']))
        : trim($_POST['days'] ?? '');

    if (!$schedule || !$room) {
        $error = "Schedule and room are required.";
    } elseif (!$days) {
        $error = "Please select at least one day.";
    } else {
        $chkT = $pdo->prepare("SELECT * FROM teacher_assignments WHERE teacher_id=? AND schedule_time=? AND school_year=? AND semester=?");
        $chkT->execute([$teacher_id, $schedule, $school_year, $semester]);
        $chkR = $pdo->prepare("SELECT * FROM teacher_assignments WHERE room=? AND schedule_time=? AND school_year=? AND semester=?");
        $chkR->execute([$room, $schedule, $school_year, $semester]);

        if ($chkT->rowCount() > 0) {
            $error = "Teacher already has a class at that time.";
        } elseif ($chkR->rowCount() > 0) {
            $error = "Room is already occupied at that time.";
        } else {
            $pdo->prepare("INSERT INTO teacher_assignments (teacher_id, course_id, subject_id, school_year, semester, schedule_time, room, days) VALUES (?,?,?,?,?,?,?,?)")
                ->execute([$teacher_id, $course_id, $subject_id, $school_year, $semester, $schedule, $room, $days]);
            $success = "Schedule assigned successfully.";
        }
    }
}

/* ── UPDATE ── */
if (isset($_POST['update_schedule'])) {
    $days = isset($_POST['days']) && is_array($_POST['days'])
        ? implode(', ', array_map('trim', $_POST['days']))
        : trim($_POST['days'] ?? '');

    $pdo->prepare("UPDATE teacher_assignments SET course_id=?, subject_id=?, school_year=?, semester=?, schedule_time=?, room=?, days=? WHERE assignment_id=?")
        ->execute([$_POST['course_id'], $_POST['subject_id'], $_POST['school_year'], $_POST['semester'], $_POST['schedule_time'], $_POST['room'], $days, $_POST['assignment_id']]);
    $success = "Schedule updated successfully.";
}

/* ── DELETE ── */
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM teacher_assignments WHERE assignment_id=?")->execute([(int) $_GET['delete']]);
    $success = "Schedule deleted.";
}

/* ── FETCH ── */
$teachers = $pdo->query("SELECT * FROM teachers ORDER BY full_name")->fetchAll();
$courses = $pdo->query("SELECT course_id, course_code, course_name FROM courses ORDER BY course_code")->fetchAll();

$allSubjects = $pdo->query("
    SELECT
        cs.course_id,
        s.subject_id,
        s.subject_code,
        s.`DESC`  AS subject_name,
        s.TSTART,
        s.TEND,
        s.ROOM,
        cs.subject_units
    FROM course_subjects cs
    INNER JOIN subjects s ON cs.subject_id = s.subject_id
    ORDER BY s.subject_code
")->fetchAll();

$subjectsByCourse = [];
foreach ($allSubjects as $sub) {
    $subjectsByCourse[$sub['course_id']][] = $sub;
}

$schedules = $pdo->query("
    SELECT ta.*, t.full_name, s.subject_code, s.`DESC` as subject_name, c.course_code
    FROM teacher_assignments ta
    JOIN teachers t     ON ta.teacher_id = t.teacher_id
    JOIN subjects s     ON ta.subject_id = s.subject_id
    LEFT JOIN courses c ON ta.course_id  = c.course_id
    ORDER BY ta.assignment_id DESC
")->fetchAll();

$allDays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teachers & Schedules — Penguin University</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=DM+Serif+Display:ital@0;1&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css">
    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --navy: #0f1021;
            --navy-border: #2a2e52;
            --accent: #7f77dd;
            --accent-dim: #534ab7;
            --accent-bg: rgba(127, 119, 221, 0.12);
            --purple-50: #eeedfe;
            --purple-800: #3c3489;
            --teal-50: #e1f5ee;
            --teal-800: #0f6e56;
            --amber-50: #faeeda;
            --amber-800: #633806;
            --red-50: #fcebeb;
            --red-600: #a32d2d;
            --green-50: #eaf3de;
            --green-800: #27500a;
            --text-primary: #1a1b2e;
            --text-secondary: #6b7280;
            --text-muted: #9ca3af;
            --bg-page: #f4f5f9;
            --bg-card: #ffffff;
            --border: rgba(0, 0, 0, 0.07);
            --border-md: rgba(0, 0, 0, 0.12);
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --sidebar-w: 220px;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg-page);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
        }

        .sidebar {
            width: var(--sidebar-w);
            background: var(--navy);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 100;
        }

        .sidebar-brand {
            padding: 22px 18px 18px;
            border-bottom: 1px solid var(--navy-border);
        }

        .brand-logo {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .brand-penguin {
            font-size: 22px;
        }

        .brand-text strong {
            display: block;
            font-family: 'DM Serif Display', serif;
            font-size: 13px;
            color: #fff;
            line-height: 1.2;
        }

        .brand-text small {
            font-size: 10px;
            color: rgba(255, 255, 255, 0.35);
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .sidebar-nav {
            padding: 12px 0;
            flex: 1;
        }

        .nav-label {
            font-size: 10px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.25);
            padding: 14px 18px 6px;
            font-weight: 500;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 18px;
            font-size: 13.5px;
            color: rgba(255, 255, 255, 0.45);
            text-decoration: none;
            border-left: 2px solid transparent;
            transition: all 0.15s;
        }

        .nav-link i {
            font-size: 17px;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.05);
            color: rgba(255, 255, 255, 0.8);
            border-left-color: rgba(127, 119, 221, 0.4);
        }

        .nav-link.active {
            background: var(--accent-bg);
            color: #fff;
            border-left-color: var(--accent);
        }

        .sidebar-footer {
            padding: 14px 18px;
            border-top: 1px solid var(--navy-border);
        }

        .settings-link {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.35);
            text-decoration: none;
            padding: 8px 0;
            transition: color 0.15s;
        }

        .settings-link:hover {
            color: rgba(255, 255, 255, 0.7);
        }

        .settings-link i {
            font-size: 16px;
        }

        .main {
            margin-left: var(--sidebar-w);
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .topbar {
            background: var(--bg-card);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 28px;
            height: 64px;
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .topbar-left h1 {
            font-family: 'DM Serif Display', serif;
            font-size: 18px;
            font-weight: 400;
        }

        .topbar-left p {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 1px;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            font-family: 'DM Sans', sans-serif;
            font-size: 12.5px;
            font-weight: 500;
            color: var(--text-secondary);
            background: var(--bg-page);
            border: 1px solid var(--border-md);
            border-radius: var(--radius-sm);
            text-decoration: none;
            transition: all 0.15s;
        }

        .btn-back:hover {
            background: #e9eaf0;
        }

        .btn-back i {
            font-size: 15px;
        }

        .content {
            padding: 28px;
            flex: 1;
        }

        .alert {
            padding: 12px 16px;
            border-radius: var(--radius-md);
            font-size: 13.5px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: var(--green-50);
            color: var(--green-800);
            border: 1px solid rgba(39, 80, 10, 0.2);
        }

        .alert-danger {
            background: var(--red-50);
            color: var(--red-600);
            border: 1px solid rgba(163, 45, 45, 0.2);
        }

        .alert i {
            font-size: 17px;
        }

        .page-grid {
            display: grid;
            grid-template-columns: 360px 1fr;
            gap: 20px;
            align-items: start;
        }

        .card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            overflow: hidden;
        }

        .card-header {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-header-icon {
            width: 32px;
            height: 32px;
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }

        .card-header h2 {
            font-size: 14px;
            font-weight: 500;
        }

        .card-body {
            padding: 20px;
        }

        .form-group {
            margin-bottom: 14px;
        }

        .form-label {
            display: block;
            font-size: 12px;
            font-weight: 500;
            color: var(--text-secondary);
            margin-bottom: 5px;
            letter-spacing: 0.02em;
        }

        .form-control {
            width: 100%;
            padding: 8px 12px;
            font-family: 'DM Sans', sans-serif;
            font-size: 13.5px;
            color: var(--text-primary);
            background: var(--bg-card);
            border: 1px solid var(--border-md);
            border-radius: var(--radius-sm);
            outline: none;
            transition: border-color 0.15s;
            appearance: none;
        }

        .form-control:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(127, 119, 221, 0.12);
        }

        .form-control[readonly] {
            background: #f4f5f9;
            color: var(--text-secondary);
            cursor: not-allowed;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .btn-primary {
            width: 100%;
            padding: 10px;
            font-family: 'DM Sans', sans-serif;
            font-size: 13.5px;
            font-weight: 500;
            color: #fff;
            background: var(--accent-dim);
            border: none;
            border-radius: var(--radius-sm);
            cursor: pointer;
            transition: background 0.15s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .btn-primary:hover {
            background: var(--accent);
        }

        .btn-primary i {
            font-size: 16px;
        }

        /* ── Day pills ── */
        .days-picker {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .days-picker input[type="checkbox"] {
            display: none;
        }

        .days-picker label {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 34px;
            font-size: 11.5px;
            font-weight: 600;
            letter-spacing: 0.02em;
            color: var(--text-secondary);
            background: var(--bg-page);
            border: 1px solid var(--border-md);
            border-radius: var(--radius-sm);
            cursor: pointer;
            user-select: none;
            transition: all 0.15s;
        }

        .days-picker input[type="checkbox"]:checked+label {
            background: var(--accent-bg);
            color: var(--accent-dim);
            border-color: var(--accent);
            font-weight: 700;
        }

        .days-picker label:hover {
            border-color: var(--accent);
            color: var(--accent);
        }

        /* day badge chips in table */
        .day-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
        }

        .day-chip {
            font-size: 10px;
            font-weight: 600;
            padding: 2px 7px;
            border-radius: 99px;
            background: var(--purple-50);
            color: var(--purple-800);
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
        }

        thead th {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--text-muted);
            padding: 10px 16px;
            background: #fafbfc;
            border-bottom: 1px solid var(--border);
            text-align: left;
            white-space: nowrap;
        }

        tbody td {
            padding: 12px 16px;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        tbody tr:hover td {
            background: #fafbfc;
        }

        .teacher-cell {
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .t-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: var(--purple-50);
            color: var(--purple-800);
            font-size: 11px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 500;
            padding: 3px 9px;
            border-radius: 99px;
        }

        .badge-purple {
            background: var(--purple-50);
            color: var(--purple-800);
        }

        .badge-teal {
            background: var(--teal-50);
            color: var(--teal-800);
        }

        .badge-amber {
            background: var(--amber-50);
            color: var(--amber-800);
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 5px 10px;
            font-family: 'DM Sans', sans-serif;
            font-size: 12px;
            font-weight: 500;
            border-radius: var(--radius-sm);
            border: 1px solid;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.15s;
        }

        .btn-edit {
            color: var(--amber-800);
            background: var(--amber-50);
            border-color: rgba(99, 56, 6, 0.2);
        }

        .btn-edit:hover {
            background: #f4d8a0;
        }

        .btn-delete {
            color: var(--red-600);
            background: var(--red-50);
            border-color: rgba(163, 45, 45, 0.2);
        }

        .btn-delete:hover {
            background: #f7c1c1;
        }

        .btn-action i {
            font-size: 13px;
        }

        .actions-cell {
            display: flex;
            gap: 6px;
        }

        .empty-state {
            padding: 40px 20px;
            text-align: center;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 32px;
            opacity: 0.35;
            display: block;
            margin-bottom: 8px;
        }

        .empty-state p {
            font-size: 13px;
        }

        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 16, 33, 0.5);
            z-index: 200;
            align-items: center;
            justify-content: center;
        }

        .modal-overlay.open {
            display: flex;
        }

        .modal-box {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            width: 460px;
            max-width: 94vw;
            border: 1px solid var(--border-md);
            animation: fadeUp 0.2s ease;
        }

        .modal-header {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .modal-header h3 {
            font-size: 15px;
            font-weight: 500;
        }

        .modal-close {
            background: none;
            border: none;
            cursor: pointer;
            color: var(--text-muted);
            font-size: 20px;
            display: flex;
            align-items: center;
            transition: color 0.15s;
        }

        .modal-close:hover {
            color: var(--text-primary);
        }

        .modal-body {
            padding: 20px;
        }

        .modal-footer {
            padding: 14px 20px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .btn-modal-cancel {
            padding: 8px 16px;
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            font-weight: 500;
            color: var(--text-secondary);
            background: var(--bg-page);
            border: 1px solid var(--border-md);
            border-radius: var(--radius-sm);
            cursor: pointer;
        }

        .btn-modal-save {
            padding: 8px 20px;
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            font-weight: 500;
            color: #fff;
            background: var(--accent-dim);
            border: none;
            border-radius: var(--radius-sm);
            cursor: pointer;
        }

        .btn-modal-save:hover {
            background: var(--accent);
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 1000px) {
            .page-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 700px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main {
                margin-left: 0;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-logo">
                <div class="brand-penguin">🐧</div>
                <div class="brand-text">
                    <strong>Penguin University</strong>
                    <small>Academic Portal</small>
                </div>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-label">Main</div>
            <a href="dashboard.php" class="nav-link"><i class="ti ti-layout-grid"></i> Dashboard</a>
            <a href="dean_courses.php" class="nav-link"><i class="ti ti-book"></i> Courses & subjects</a>
            <a href="dean_students.php" class="nav-link"><i class="ti ti-users"></i> Enrolled students</a>
            <a href="dean_teachers.php" class="nav-link active"><i class="ti ti-id-badge"></i> Teachers & schedules</a>
        </nav>
        <div class="sidebar-footer">
            <a href="change_credentials.php" class="settings-link"><i class="ti ti-settings"></i> Account settings</a>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <h1>Teachers & Schedules</h1>
                <p>Academic Affairs &middot; Penguin University</p>
            </div>
            <div class="topbar-right">
                <a href="dashboard.php" class="btn-back"><i class="ti ti-arrow-left"></i> Back to dashboard</a>
            </div>
        </header>

        <main class="content">

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><i class="ti ti-circle-check"></i> <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><i class="ti ti-alert-circle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="page-grid">

                <!-- ── ASSIGN FORM ── -->
                <div class="card">
                    <div class="card-header">
                        <div class="card-header-icon" style="background:var(--purple-50);color:var(--purple-800)">
                            <i class="ti ti-calendar-plus"></i>
                        </div>
                        <h2>Assign schedule</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="assignForm">
                            <input type="hidden" name="assign_schedule">
                            <input type="hidden" name="schedule_time" id="schedule_time">
                            <input type="hidden" name="room" id="hidden_room">

                            <div class="form-group">
                                <label class="form-label">Teacher</label>
                                <select name="teacher_id" class="form-control" required>
                                    <option value="">Select teacher</option>
                                    <?php foreach ($teachers as $t): ?>
                                        <option value="<?= $t['teacher_id'] ?>"><?= htmlspecialchars($t['full_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Course</label>
                                <select name="course_id" id="assign_course" class="form-control" required
                                    onchange="filterSubjects(this.value)">
                                    <option value="">Select course first</option>
                                    <?php foreach ($courses as $c): ?>
                                        <option value="<?= $c['course_id'] ?>">
                                            <?= htmlspecialchars($c['course_code']) ?> —
                                            <?= htmlspecialchars($c['course_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Subject</label>
                                <select name="subject_id" id="assign_subject" class="form-control" required
                                    onchange="fillSchedule(this)">
                                    <option value="">Select a course first</option>
                                </select>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Time in</label>
                                    <input type="text" id="show_tstart" class="form-control" readonly
                                        placeholder="Auto-filled">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Time out</label>
                                    <input type="text" id="show_tend" class="form-control" readonly
                                        placeholder="Auto-filled">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Room</label>
                                <input type="text" id="show_room" class="form-control" readonly
                                    placeholder="Auto-filled">
                            </div>

                            <!-- ── DAYS SCHEDULE ── -->
                            <div class="form-group">
                                <label class="form-label">Days <span
                                        style="color:var(--text-muted);font-weight:400">(select all that
                                        apply)</span></label>
                                <div class="days-picker">
                                    <?php foreach ($allDays as $d): ?>
                                        <input type="checkbox" name="days[]" value="<?= $d ?>" id="day_assign_<?= $d ?>">
                                        <label for="day_assign_<?= $d ?>"><?= $d ?></label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">School year</label>
                                    <input type="text" name="school_year" value="2025-2026" class="form-control">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Semester</label>
                                    <select name="semester" class="form-control">
                                        <option value="1st">1st</option>
                                        <option value="2nd">2nd</option>
                                    </select>
                                </div>
                            </div>

                            <button type="submit" class="btn-primary">
                                <i class="ti ti-calendar-plus"></i> Assign schedule
                            </button>
                        </form>
                    </div>
                </div>

                <!-- ── SCHEDULES TABLE ── -->
                <div class="card">
                    <div class="card-header">
                        <div class="card-header-icon" style="background:var(--teal-50);color:var(--teal-800)">
                            <i class="ti ti-table"></i>
                        </div>
                        <h2>All schedules <span
                                style="font-weight:400;color:var(--text-muted);font-size:13px">(<?= count($schedules) ?>)</span>
                        </h2>
                    </div>
                    <div class="table-wrap">
                        <?php if (empty($schedules)): ?>
                            <div class="empty-state">
                                <i class="ti ti-calendar-off"></i>
                                <p>No schedules assigned yet.</p>
                            </div>
                        <?php else: ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Teacher</th>
                                        <th>Subject</th>
                                        <th>Course</th>
                                        <th>Days</th>
                                        <th>Schedule</th>
                                        <th>Room</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($schedules as $row):
                                        $parts = explode(' ', trim($row['full_name']));
                                        $ini = strtoupper(substr($parts[0], 0, 1) . (count($parts) > 1 ? substr(end($parts), 0, 1) : ''));
                                        $rowDays = !empty($row['days']) ? array_map('trim', explode(',', $row['days'])) : [];
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="teacher-cell">
                                                    <div class="t-avatar"><?= $ini ?></div>
                                                    <?= htmlspecialchars($row['full_name']) ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span
                                                    class="badge badge-purple"><?= htmlspecialchars($row['subject_code']) ?></span>
                                                <span
                                                    style="font-size:12px;color:var(--text-secondary);margin-left:4px"><?= htmlspecialchars($row['subject_name']) ?></span>
                                            </td>
                                            <td>
                                                <?php if ($row['course_code']): ?>
                                                    <span
                                                        class="badge badge-teal"><?= htmlspecialchars($row['course_code']) ?></span>
                                                <?php else: ?>
                                                    <span style="color:var(--text-muted);font-size:12px">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($rowDays)): ?>
                                                    <div class="day-chips">
                                                        <?php foreach ($rowDays as $d): ?>
                                                            <span class="day-chip"><?= htmlspecialchars($d) ?></span>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span style="color:var(--text-muted);font-size:12px">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="white-space:nowrap;font-size:13px">
                                                <?= htmlspecialchars($row['schedule_time']) ?></td>
                                            <td><span class="badge badge-amber"><?= htmlspecialchars($row['room']) ?></span>
                                            </td>
                                            <td>
                                                <div class="actions-cell">
                                                    <button class="btn-action btn-edit" onclick="openEdit(
                                                        <?= $row['assignment_id'] ?>,
                                                        <?= $row['course_id'] ?? 'null' ?>,
                                                        <?= $row['subject_id'] ?>,
                                                        '<?= addslashes($row['schedule_time']) ?>',
                                                        '<?= addslashes($row['room']) ?>',
                                                        '<?= addslashes($row['school_year']) ?>',
                                                        '<?= addslashes($row['semester']) ?>',
                                                        '<?= addslashes($row['days'] ?? '') ?>'
                                                    )">
                                                        <i class="ti ti-edit"></i> Edit
                                                    </button>
                                                    <a href="?delete=<?= $row['assignment_id'] ?>" class="btn-action btn-delete"
                                                        onclick="return confirm('Delete this schedule?')">
                                                        <i class="ti ti-trash"></i> Delete
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- ── EDIT MODAL ── -->
    <div class="modal-overlay" id="editModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Edit schedule</h3>
                <button class="modal-close" onclick="closeModal()" aria-label="Close"><i class="ti ti-x"></i></button>
            </div>
            <form method="POST">
                <input type="hidden" name="update_schedule">
                <input type="hidden" name="assignment_id" id="edit_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Course</label>
                        <select name="course_id" id="edit_course" class="form-control">
                            <option value="">None</option>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?= $c['course_id'] ?>"><?= htmlspecialchars($c['course_code']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Subject</label>
                        <select name="subject_id" id="edit_subject" class="form-control">
                            <?php foreach ($allSubjects as $s): ?>
                                <option value="<?= $s['subject_id'] ?>"><?= htmlspecialchars($s['subject_code']) ?> —
                                    <?= htmlspecialchars($s['subject_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- ── DAYS SCHEDULE (modal) ── -->
                    <div class="form-group">
                        <label class="form-label">Days <span style="color:var(--text-muted);font-weight:400">(select all
                                that apply)</span></label>
                        <div class="days-picker">
                            <?php foreach ($allDays as $d): ?>
                                <input type="checkbox" name="days[]" value="<?= $d ?>" id="day_edit_<?= $d ?>">
                                <label for="day_edit_<?= $d ?>"><?= $d ?></label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">School year</label>
                            <input type="text" name="school_year" id="edit_sy" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Semester</label>
                            <select name="semester" id="edit_sem" class="form-control">
                                <option value="1st">1st</option>
                                <option value="2nd">2nd</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Schedule</label>
                        <input type="text" name="schedule_time" id="edit_time" class="form-control"
                            placeholder="e.g. 7:00 AM - 9:00 AM">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Room</label>
                        <input type="text" name="room" id="edit_room" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn-modal-save">Save changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const subjectsByCourse = <?= json_encode($subjectsByCourse) ?>;
        const allDays = <?= json_encode($allDays) ?>;

        function filterSubjects(courseId) {
            const select = document.getElementById('assign_subject');
            select.innerHTML = '<option value="">Select subject</option>';
            document.getElementById('show_tstart').value = '';
            document.getElementById('show_tend').value = '';
            document.getElementById('show_room').value = '';
            document.getElementById('schedule_time').value = '';
            document.getElementById('hidden_room').value = '';

            const subjects = subjectsByCourse[courseId] || [];
            if (subjects.length === 0) {
                select.innerHTML += '<option disabled>No subjects for this course</option>';
            } else {
                subjects.forEach(s => {
                    const opt = document.createElement('option');
                    opt.value = s.subject_id;
                    opt.text = s.subject_code + ' — ' + s.subject_name + ' (' + s.subject_units + ' units)';
                    opt.dataset.tstart = s.TSTART ?? '';
                    opt.dataset.tend = s.TEND ?? '';
                    opt.dataset.room = s.ROOM ?? '';
                    select.appendChild(opt);
                });
            }
        }

        function fillSchedule(selectEl) {
            const opt = selectEl.options[selectEl.selectedIndex];
            const tstart = opt.dataset.tstart || '';
            const tend = opt.dataset.tend || '';
            const room = opt.dataset.room || '';

            document.getElementById('show_tstart').value = tstart;
            document.getElementById('show_tend').value = tend;
            document.getElementById('show_room').value = room;
            document.getElementById('schedule_time').value = tstart + ' - ' + tend;
            document.getElementById('hidden_room').value = room;
        }

        function openEdit(id, course, subject, time, room, sy, sem, days) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_course').value = course ?? '';
            document.getElementById('edit_subject').value = subject;
            document.getElementById('edit_time').value = time;
            document.getElementById('edit_room').value = room;
            document.getElementById('edit_sy').value = sy;
            document.getElementById('edit_sem').value = sem;

            // Restore day checkboxes
            const selectedDays = days ? days.split(',').map(d => d.trim()) : [];
            allDays.forEach(d => {
                const cb = document.getElementById('day_edit_' + d);
                if (cb) cb.checked = selectedDays.includes(d);
            });

            document.getElementById('editModal').classList.add('open');
        }

        function closeModal() {
            document.getElementById('editModal').classList.remove('open');
        }

        document.getElementById('editModal').addEventListener('click', function (e) {
            if (e.target === this) closeModal();
        });
    </script>
</body>

</html>