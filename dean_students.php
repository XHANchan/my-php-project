<?php
// ====================== DEAN_STUDENTS.PHP ======================
require 'config.php';

// Safe role check — handles missing or wrong session key
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Dean') {
    header("Location: login.php");
    exit;
}

/* ── ADD SUBJECT ── */
if (isset($_POST['add_student_subject'])) {
    $enrollment_id     = (int) $_POST['enrollment_id'];
    $course_subject_id = (int) $_POST['course_subject_id'];
    $school_year       = trim($_POST['school_year']);
    $semester          = trim($_POST['semester']);

    $check = $pdo->prepare("
        SELECT COUNT(*) FROM student_subject_loads
        WHERE enrollment_id=? AND course_subject_id=? AND school_year=? AND semester=?
    ");
    $check->execute([$enrollment_id, $course_subject_id, $school_year, $semester]);

    if ($check->fetchColumn() == 0) {
        $pdo->prepare("
            INSERT INTO student_subject_loads (enrollment_id, course_subject_id, school_year, semester)
            VALUES (?,?,?,?)
        ")->execute([$enrollment_id, $course_subject_id, $school_year, $semester]);
        $success = "Subject added successfully.";
    } else {
        $notice = "Subject is already assigned to this student.";
    }
}

/* ── DELETE ENROLLMENT ── */
if (isset($_POST['delete_enrollment_id'])) {
    $enrollment_id = (int) $_POST['delete_enrollment_id'];
    try {
        $pdo->beginTransaction();

        $pdo->prepare("
            DELETE sg FROM student_grades sg
            INNER JOIN student_subject_loads sload ON sg.load_id = sload.load_id
            WHERE sload.enrollment_id = ?
        ")->execute([$enrollment_id]);

        $pdo->prepare("DELETE FROM student_subject_loads WHERE enrollment_id=?")->execute([$enrollment_id]);
        $pdo->prepare("DELETE FROM student_enrollments WHERE enrollment_id=?")->execute([$enrollment_id]);

        $pdo->commit();
        header("Location: dean_students.php");
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Delete failed: " . $e->getMessage();
    }
}

/* ── FETCH STUDENTS ── */
$students = $pdo->query("
    SELECT
        se.enrollment_id,
        se.course_id,
        s.full_name,
        c.course_code,
        c.course_name,
        ss.school_year,
        ss.semester,
        COALESCE(SUM(cs.subject_units), 0) AS total_units
    FROM student_enrollments se
    INNER JOIN students s  ON se.student_id = s.student_id
    INNER JOIN courses c   ON se.course_id  = c.course_id
    LEFT JOIN student_subject_loads ss ON ss.enrollment_id = se.enrollment_id
    LEFT JOIN course_subjects cs       ON ss.course_subject_id = cs.course_subject_id
    GROUP BY se.enrollment_id, se.course_id, s.full_name, c.course_code, c.course_name, ss.school_year, ss.semester
    ORDER BY s.full_name ASC
")->fetchAll();

/* ── FETCH SUBJECTS FOR MODAL (grouped by course) ── */
$subs = $pdo->query("
    SELECT
        cs.course_subject_id,
        cs.course_id,
        s.subject_code,
        s.`DESC` AS name,
        cs.subject_units
    FROM course_subjects cs
    INNER JOIN subjects s ON cs.subject_id = s.subject_id
    ORDER BY cs.course_id, s.subject_code
")->fetchAll();

$subsByCourse = [];
foreach ($subs as $sub) {
    $subsByCourse[$sub['course_id']][] = $sub;
}

/* ── AVATAR COLORS ── */
$avatar_styles = [
    ['bg' => '#eeedfe', 'color' => '#3c3489'],
    ['bg' => '#e1f5ee', 'color' => '#0f6e56'],
    ['bg' => '#faeeda', 'color' => '#633806'],
    ['bg' => '#e6f1fb', 'color' => '#185fa5'],
    ['bg' => '#fbeaf0', 'color' => '#72243e'],
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Subject Loading — Penguin University</title>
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
            --blue-50: #e6f1fb;
            --blue-800: #0c447c;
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

        /* ── SIDEBAR ── */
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

        /* ── MAIN ── */
        .main {
            margin-left: var(--sidebar-w);
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* ── TOPBAR ── */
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
            transition: background 0.15s;
        }

        .btn-back:hover {
            background: #e9eaf0;
        }

        .btn-back i {
            font-size: 15px;
        }

        /* ── CONTENT ── */
        .content {
            padding: 28px;
            flex: 1;
        }

        .section-heading {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--text-muted);
            margin-bottom: 14px;
        }

        /* ── ALERTS ── */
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

        .alert-notice {
            background: var(--amber-50);
            color: var(--amber-800);
            border: 1px solid rgba(99, 56, 6, 0.2);
        }

        .alert-danger {
            background: var(--red-50);
            color: var(--red-600);
            border: 1px solid rgba(163, 45, 45, 0.2);
        }

        .alert i {
            font-size: 17px;
            flex-shrink: 0;
        }

        /* ── CARD ── */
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
            justify-content: space-between;
        }

        .card-header-left {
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
            background: var(--purple-50);
            color: var(--purple-800);
        }

        .card-header h2 {
            font-size: 14px;
            font-weight: 500;
        }

        .card-count {
            font-size: 12px;
            color: var(--text-muted);
            font-weight: 400;
            margin-left: 4px;
        }

        /* ── SEARCH ── */
        .search-wrap {
            position: relative;
        }

        .search-wrap i {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 15px;
            color: var(--text-muted);
            pointer-events: none;
        }

        .search-input {
            padding: 7px 12px 7px 32px;
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            color: var(--text-primary);
            background: var(--bg-page);
            border: 1px solid var(--border-md);
            border-radius: var(--radius-sm);
            outline: none;
            width: 220px;
            transition: border-color 0.15s;
        }

        .search-input:focus {
            border-color: var(--accent);
        }

        /* ── TABLE ── */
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

        /* ── STUDENT CELL ── */
        .student-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .s-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            font-size: 11px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .s-name {
            font-weight: 500;
            font-size: 13.5px;
        }

        /* ── BADGES ── */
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

        .badge-blue {
            background: var(--blue-50);
            color: var(--blue-800);
        }

        /* ── UNITS PILL ── */
        .units-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 36px;
            height: 24px;
            background: var(--purple-50);
            color: var(--purple-800);
            font-size: 12px;
            font-weight: 600;
            border-radius: 99px;
            padding: 0 8px;
        }

        /* ── ACTION BUTTONS ── */
        .actions-cell {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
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
            background: none;
        }

        .btn-add {
            color: var(--purple-800);
            background: var(--purple-50);
            border-color: rgba(60, 52, 137, 0.2);
        }

        .btn-add:hover {
            background: #d9d7fa;
        }

        .btn-view {
            color: var(--blue-800);
            background: var(--blue-50);
            border-color: rgba(12, 68, 124, 0.2);
        }

        .btn-view:hover {
            background: #c5d9f0;
        }

        .btn-drop {
            color: var(--red-600);
            background: var(--red-50);
            border-color: rgba(163, 45, 45, 0.2);
        }

        .btn-drop:hover {
            background: #f7c1c1;
        }

        .btn-action i {
            font-size: 13px;
        }

        /* ── EMPTY STATE ── */
        .empty-state {
            padding: 48px 20px;
            text-align: center;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 36px;
            opacity: 0.3;
            display: block;
            margin-bottom: 10px;
        }

        .empty-state p {
            font-size: 13px;
        }

        /* ── MODAL ── */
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
            width: 440px;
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

        .modal-student {
            font-size: 12.5px;
            color: var(--text-muted);
            margin-top: 2px;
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

        .form-group {
            margin-bottom: 14px;
        }

        .form-label {
            display: block;
            font-size: 12px;
            font-weight: 500;
            color: var(--text-secondary);
            margin-bottom: 5px;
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

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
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
            transition: background 0.15s;
        }

        .btn-modal-cancel:hover {
            background: #e9eaf0;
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
            transition: background 0.15s;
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

    <!-- SIDEBAR -->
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
            <a href="dean_students.php" class="nav-link active"><i class="ti ti-users"></i> Enrolled students</a>
            <a href="dean_teachers.php" class="nav-link"><i class="ti ti-id-badge"></i> Teachers & schedules</a>
        </nav>
        <div class="sidebar-footer">
            <a href="change_credentials.php" class="settings-link"><i class="ti ti-settings"></i> Account settings</a>
        </div>
    </aside>

    <!-- MAIN -->
    <div class="main">

        <!-- TOPBAR -->
        <header class="topbar">
            <div class="topbar-left">
                <h1>Student subject loading</h1>
                <p>Academic Affairs &middot; Penguin University</p>
            </div>
            <a href="dashboard.php" class="btn-back"><i class="ti ti-arrow-left"></i> Back to dashboard</a>
        </header>

        <!-- CONTENT -->
        <main class="content">

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><i class="ti ti-circle-check"></i> <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if (isset($notice)): ?>
                <div class="alert alert-notice"><i class="ti ti-info-circle"></i> <?= htmlspecialchars($notice) ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><i class="ti ti-alert-circle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <div class="card-header-left">
                        <div class="card-header-icon"><i class="ti ti-notebook"></i></div>
                        <h2>Enrolled students <span class="card-count">(<?= count($students) ?>)</span></h2>
                    </div>
                    <div class="search-wrap">
                        <i class="ti ti-search"></i>
                        <input type="text" class="search-input" id="searchInput" placeholder="Search student…"
                            oninput="filterTable()">
                    </div>
                </div>

                <div class="table-wrap">
                    <?php if (empty($students)): ?>
                        <div class="empty-state">
                            <i class="ti ti-users"></i>
                            <p>No enrolled students found.</p>
                        </div>
                    <?php else: ?>
                        <table id="studentTable">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Course</th>
                                    <th>School year</th>
                                    <th>Semester</th>
                                    <th style="text-align:center">Units</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $i => $row):
                                    $parts = explode(' ', trim($row['full_name']));
                                    $ini = strtoupper(substr($parts[0], 0, 1) . (count($parts) > 1 ? substr(end($parts), 0, 1) : ''));
                                    $av = $avatar_styles[$i % count($avatar_styles)];
                                    $units = (int) $row['total_units'];
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="student-cell">
                                                <div class="s-avatar"
                                                    style="background:<?= $av['bg'] ?>;color:<?= $av['color'] ?>"><?= $ini ?>
                                                </div>
                                                <span class="s-name"><?= htmlspecialchars($row['full_name']) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-purple"><?= htmlspecialchars($row['course_code']) ?></span>
                                            <span
                                                style="font-size:12px;color:var(--text-secondary);margin-left:4px"><?= htmlspecialchars($row['course_name']) ?></span>
                                        </td>
                                        <td style="color:var(--text-secondary);font-size:13px">
                                            <?= htmlspecialchars($row['school_year'] ?? '—') ?>
                                        </td>
                                        <td>
                                            <?php if ($row['semester']): ?>
                                                <span class="badge badge-teal"><?= htmlspecialchars($row['semester']) ?> sem</span>
                                            <?php else: ?>
                                                <span style="color:var(--text-muted);font-size:12px">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align:center">
                                            <span class="units-pill"><?= $units ?></span>
                                        </td>
                                        <td>
                                            <div class="actions-cell">
                                                <button class="btn-action btn-add"
                                                    onclick="openAddModal(<?= $row['enrollment_id'] ?>, '<?= addslashes(htmlspecialchars($row['full_name'])) ?>', '<?= addslashes(htmlspecialchars($row['course_code'])) ?>', <?= $row['course_id'] ?>)"
                                                    <i class="ti ti-plus"></i> Add subject
                                                </button>
                                                <a href="dean_view_loads.php?enrollment_id=<?= $row['enrollment_id'] ?>"
                                                    class="btn-action btn-view">
                                                    <i class="ti ti-eye"></i> View
                                                </a>
                                                <form method="POST" style="display:inline"
                                                    onsubmit="return confirm('Drop this entire enrollment? This cannot be undone.')">
                                                    <input type="hidden" name="delete_enrollment_id"
                                                        value="<?= $row['enrollment_id'] ?>">
                                                    <button type="submit" class="btn-action btn-drop">
                                                        <i class="ti ti-user-minus"></i> Drop
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

        </main>
    </div>

    <!-- ADD SUBJECT MODAL -->
    <div class="modal-overlay" id="addModal">
        <div class="modal-box">
            <div class="modal-header">
                <div>
                    <h3>Add subject</h3>
                    <div class="modal-student" id="modal_student_info"></div>
                </div>
                <button class="modal-close" onclick="closeModal()" aria-label="Close"><i class="ti ti-x"></i></button>
            </div>
            <form method="POST" id="addForm">
                <input type="hidden" name="add_student_subject" value="1">
                <input type="hidden" name="enrollment_id" id="modal_enroll_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Subject</label>
                        <select name="course_subject_id" id="modal_subject_select" class="form-control" required>
                            <option value="">Select subject</option>
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">School year</label>
                            <input type="text" name="school_year" class="form-control" value="2025-2026" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Semester</label>
                            <select name="semester" class="form-control" required>
                                <option value="1st">1st semester</option>
                                <option value="2nd">2nd semester</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn-modal-save">Add subject</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Subjects grouped by course_id — injected from PHP
        const subsByCourse = <?= json_encode($subsByCourse) ?>;

        function openAddModal(enrollmentId, name, courseCode, courseId) {
            document.getElementById('modal_enroll_id').value = enrollmentId;
            document.getElementById('modal_student_info').textContent = name + ' · ' + courseCode;

            // Populate subject dropdown based on course
            const select = document.getElementById('modal_subject_select');
            select.innerHTML = '<option value="">Select subject</option>';

            const subjects = subsByCourse[courseId] || [];
            if (subjects.length === 0) {
                select.innerHTML += '<option disabled>No subjects found for this course</option>';
            } else {
                subjects.forEach(s => {
                    select.innerHTML += `<option value="${s.course_subject_id}">${s.subject_code} — ${s.name} (${s.subject_units} units)</option>`;
                });
            }

            document.getElementById('addModal').classList.add('open');
        }

        function closeModal() {
            document.getElementById('addModal').classList.remove('open');
        }

        document.getElementById('addModal').addEventListener('click', function (e) {
            if (e.target === this) closeModal();
        });

        function filterTable() {
            const q = document.getElementById('searchInput').value.toLowerCase();
            document.querySelectorAll('#studentTable tbody tr').forEach(tr => {
                tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        }
    </script>
</body>

</html>