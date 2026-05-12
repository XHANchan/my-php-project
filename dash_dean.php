<?php
require 'config.php';

if ($_SESSION['role'] !== 'Dean') {
    die("Access Denied");
}

$dean_id = $_SESSION['linked_id'];

$stmt = $pdo->prepare("SELECT full_name FROM deans WHERE dean_id = ?");
$stmt->execute([$dean_id]);
$dean = $stmt->fetch();
$dean_name = $dean ? htmlspecialchars($dean['full_name']) : 'Dean';

// Get initials from full name
$name_parts = explode(' ', trim($dean_name));
$initials = strtoupper(substr($name_parts[0], 0, 1) . (count($name_parts) > 1 ? substr(end($name_parts), 0, 1) : ''));

$courseCount = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$subjectCount = $pdo->query("SELECT COUNT(*) FROM subjects")->fetchColumn();
$studentCount = $pdo->query("SELECT COUNT(*) FROM student_enrollments")->fetchColumn();

// Recently enrolled students (adjust query to your schema)
$recentStudents = $pdo->query("
    SELECT
        s.full_name,
        c.course_code AS course,
        sload.school_year,
        sload.semester
    FROM student_enrollments se
    INNER JOIN students s ON se.student_id = s.student_id
    INNER JOIN courses c  ON se.course_id  = c.course_id
    LEFT JOIN (
        SELECT enrollment_id, school_year, semester
        FROM student_subject_loads
        GROUP BY enrollment_id, school_year, semester
    ) sload ON sload.enrollment_id = se.enrollment_id
    ORDER BY s.full_name ASC
    LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dean Dashboard — Penguin University</title>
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
            --navy-mid: #161829;
            --navy-light: #1e2140;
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
            --topbar-h: 64px;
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
            line-height: 1;
        }

        .brand-text strong {
            display: block;
            font-family: 'DM Serif Display', serif;
            font-size: 13px;
            color: #fff;
            letter-spacing: 0.01em;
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
            transition: all 0.15s ease;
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
            height: var(--topbar-h);
            background: var(--bg-card);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 28px;
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .topbar-left h1 {
            font-family: 'DM Serif Display', serif;
            font-size: 18px;
            font-weight: 400;
            color: var(--text-primary);
        }

        .topbar-left p {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 1px;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .user-chip {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 6px 12px 6px 6px;
            background: var(--bg-page);
            border: 1px solid var(--border-md);
            border-radius: 99px;
        }

        .avatar {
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
        }

        .user-chip-info strong {
            display: block;
            font-size: 12.5px;
            font-weight: 500;
            color: var(--text-primary);
            line-height: 1.2;
        }

        .user-chip-info span {
            font-size: 11px;
            color: var(--text-muted);
        }

        .btn-logout {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            font-family: 'DM Sans', sans-serif;
            font-size: 12.5px;
            font-weight: 500;
            color: var(--red-600);
            background: var(--red-50);
            border: 1px solid rgba(163, 45, 45, 0.2);
            border-radius: var(--radius-sm);
            text-decoration: none;
            transition: all 0.15s;
            cursor: pointer;
        }

        .btn-logout:hover {
            background: #f7c1c1;
            color: var(--red-600);
        }

        .btn-logout i {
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

        /* ── STAT CARDS ── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 20px;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            display: block;
            transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s;
            position: relative;
            overflow: hidden;
        }

        .stat-card::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: var(--radius-lg);
            opacity: 0;
            transition: opacity 0.18s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 28px rgba(0, 0, 0, 0.08);
        }

        .stat-card:hover::after {
            opacity: 1;
        }

        .stat-card.purple:hover {
            border-color: rgba(127, 119, 221, 0.4);
        }

        .stat-card.teal:hover {
            border-color: rgba(15, 110, 86, 0.3);
        }

        .stat-card.amber:hover {
            border-color: rgba(99, 56, 6, 0.25);
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-bottom: 16px;
        }

        .stat-icon.purple {
            background: var(--purple-50);
            color: var(--purple-800);
        }

        .stat-icon.teal {
            background: var(--teal-50);
            color: var(--teal-800);
        }

        .stat-icon.amber {
            background: var(--amber-50);
            color: var(--amber-800);
        }

        .stat-value {
            font-family: 'DM Serif Display', serif;
            font-size: 32px;
            color: var(--text-primary);
            line-height: 1;
            margin-bottom: 4px;
        }

        .stat-label {
            font-size: 13px;
            color: var(--text-secondary);
            margin-bottom: 14px;
        }

        .stat-cta {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 12px;
            font-weight: 500;
            color: var(--accent-dim);
        }

        .stat-cta i {
            font-size: 13px;
            transition: transform 0.15s;
        }

        .stat-card:hover .stat-cta i {
            transform: translateX(3px);
        }

        /* ── BOTTOM GRID ── */
        .bottom-grid {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 14px;
        }

        /* ── PANEL ── */
        .panel {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            overflow: hidden;
        }

        .panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 20px;
            border-bottom: 1px solid var(--border);
        }

        .panel-title {
            font-size: 13.5px;
            font-weight: 500;
            color: var(--text-primary);
        }

        .panel-action {
            font-size: 12px;
            color: var(--accent-dim);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 3px;
            transition: gap 0.15s;
        }

        .panel-action:hover {
            gap: 6px;
        }

        /* ── STUDENT TABLE ── */
        .student-table {
            width: 100%;
            border-collapse: collapse;
        }

        .student-table th {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--text-muted);
            padding: 10px 20px;
            text-align: left;
            background: #fafbfc;
            border-bottom: 1px solid var(--border);
        }

        .student-table td {
            padding: 12px 20px;
            font-size: 13.5px;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
        }

        .student-table tr:last-child td {
            border-bottom: none;
        }

        .student-table tr:hover td {
            background: #fafbfc;
        }

        .student-row-name {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .s-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 600;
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

        .text-muted {
            color: var(--text-muted);
            font-size: 12.5px;
        }

        /* ── QUICK LINKS ── */
        .quick-links {
            padding: 8px 0;
        }

        .quick-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            text-decoration: none;
            color: var(--text-primary);
            font-size: 13.5px;
            border-bottom: 1px solid var(--border);
            transition: background 0.12s;
        }

        .quick-link:last-child {
            border-bottom: none;
        }

        .quick-link:hover {
            background: #fafbfc;
        }

        .quick-link-icon {
            width: 34px;
            height: 34px;
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
        }

        .quick-link-text strong {
            display: block;
            font-size: 13px;
            font-weight: 500;
        }

        .quick-link-text span {
            font-size: 11.5px;
            color: var(--text-muted);
        }

        .quick-link i.ti-chevron-right {
            margin-left: auto;
            font-size: 15px;
            color: var(--text-muted);
        }

        /* ── ANIMATIONS ── */
        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(12px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .stat-card {
            animation: fadeUp 0.35s ease both;
        }

        .stat-card:nth-child(1) {
            animation-delay: 0.05s;
        }

        .stat-card:nth-child(2) {
            animation-delay: 0.12s;
        }

        .stat-card:nth-child(3) {
            animation-delay: 0.19s;
        }

        .panel {
            animation: fadeUp 0.35s ease 0.22s both;
        }

        /* ── RESPONSIVE ── */
        @media (max-width: 900px) {
            .bottom-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 700px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .sidebar {
                transform: translateX(-100%);
            }

            .main {
                margin-left: 0;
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
            <a href="dashboard.php" class="nav-link active">
                <i class="ti ti-layout-grid"></i> Dashboard
            </a>
            <a href="dean_courses.php" class="nav-link">
                <i class="ti ti-book"></i> Courses & subjects
            </a>
            <a href="dean_students.php" class="nav-link">
                <i class="ti ti-users"></i> Enrolled students
            </a>
            <a href="dean_teachers.php" class="nav-link">
                <i class="ti ti-id-badge"></i> Teachers & schedules
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="change_credentials.php" class="settings-link">
                <i class="ti ti-settings"></i> Account settings
            </a>
        </div>
    </aside>

    <!-- MAIN -->
    <div class="main">

        <!-- TOPBAR -->
        <header class="topbar">
            <div class="topbar-left">
                <h1>Dean Dashboard</h1>
                <p>Academic Affairs &middot; Penguin University</p>
            </div>
            <div class="topbar-right">
                <div class="user-chip">
                    <div class="avatar"><?= $initials ?></div>
                    <div class="user-chip-info">
                        <strong><?= $dean_name ?></strong>
                        <span>Dean</span>
                    </div>
                </div>
                <a href="logout.php" class="btn-logout">
                    <i class="ti ti-logout"></i> Logout
                </a>
            </div>
        </header>

        <!-- CONTENT -->
        <main class="content">

            <p class="section-heading">Overview</p>

            <!-- STAT CARDS -->
            <div class="stats-grid">
                <a href="dean_courses.php?tab=courses" class="stat-card purple">
                    <div class="stat-icon purple"><i class="ti ti-book"></i></div>
                    <div class="stat-value"><?= number_format($courseCount) ?></div>
                    <div class="stat-label">Courses offered</div>
                    <div class="stat-cta">View all <i class="ti ti-arrow-right"></i></div>
                </a>
                <a href="dean_courses.php?tab=subjects" class="stat-card teal">
                    <div class="stat-icon teal"><i class="ti ti-notebook"></i></div>
                    <div class="stat-value"><?= number_format($subjectCount) ?></div>
                    <div class="stat-label">Total subjects</div>
                    <div class="stat-cta">View all <i class="ti ti-arrow-right"></i></div>
                </a>
                <a href="dean_students.php" class="stat-card amber">
                    <div class="stat-icon amber"><i class="ti ti-users"></i></div>
                    <div class="stat-value"><?= number_format($studentCount) ?></div>
                    <div class="stat-label">Enrolled students</div>
                    <div class="stat-cta">View all <i class="ti ti-arrow-right"></i></div>
                </a>
            </div>

            <!-- BOTTOM GRID -->
            <div class="bottom-grid">

                <!-- RECENT STUDENTS -->
                <div class="panel">
                    <div class="panel-header">
                        <span class="panel-title">Recently enrolled students</span>
                        <a href="dean_students.php" class="panel-action">
                            View all <i class="ti ti-arrow-right"></i>
                        </a>
                    </div>
                    <?php if (!empty($recentStudents)): ?>
                        <table class="student-table">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Course</th>
                                    <th>School year</th>
                                    <th>Semester</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $badge_colors = ['badge-purple', 'badge-teal', 'badge-amber'];
                                $avatar_styles = [
                                    'background:var(--purple-50);color:var(--purple-800)',
                                    'background:var(--teal-50);color:var(--teal-800)',
                                    'background:var(--amber-50);color:var(--amber-800)',
                                ];
                                foreach ($recentStudents as $i => $s):
                                    $parts = explode(' ', trim(htmlspecialchars($s['full_name'])));
                                    $ini = strtoupper(substr($parts[0], 0, 1) . (count($parts) > 1 ? substr(end($parts), 0, 1) : ''));
                                    $ci = $i % 3;
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="student-row-name">
                                                <div class="s-avatar" style="<?= $avatar_styles[$ci] ?>"><?= $ini ?></div>
                                                <?= htmlspecialchars($s['full_name']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span
                                                class="badge <?= $badge_colors[$ci] ?>"><?= htmlspecialchars($s['course']) ?></span>
                                        </td>
                                        <td class="text-muted"><?= htmlspecialchars($s['school_year'] ?? '—') ?></td>
                                        <td>
                                            <?php if (!empty($s['semester'])): ?>
                                                <span class="badge badge-teal"><?= htmlspecialchars($s['semester']) ?> sem</span>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div style="padding:32px 20px;text-align:center;color:var(--text-muted);font-size:13px;">
                            <i class="ti ti-users" style="font-size:28px;display:block;margin-bottom:8px;opacity:0.4"></i>
                            No recent enrollments found.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- QUICK LINKS -->
                <div class="panel">
                    <div class="panel-header">
                        <span class="panel-title">Quick access</span>
                    </div>
                    <div class="quick-links">
                        <a href="dean_courses.php?tab=courses" class="quick-link">
                            <div class="quick-link-icon" style="background:var(--purple-50);color:var(--purple-800)">
                                <i class="ti ti-book"></i>
                            </div>
                            <div class="quick-link-text">
                                <strong>Manage courses</strong>
                                <span>Add or edit course offerings</span>
                            </div>
                            <i class="ti ti-chevron-right"></i>
                        </a>
                        <a href="dean_courses.php?tab=subjects" class="quick-link">
                            <div class="quick-link-icon" style="background:var(--teal-50);color:var(--teal-800)">
                                <i class="ti ti-notebook"></i>
                            </div>
                            <div class="quick-link-text">
                                <strong>Manage subjects</strong>
                                <span>View and update subject list</span>
                            </div>
                            <i class="ti ti-chevron-right"></i>
                        </a>
                        <a href="dean_teachers.php" class="quick-link">
                            <div class="quick-link-icon" style="background:var(--amber-50);color:var(--amber-800)">
                                <i class="ti ti-id-badge"></i>
                            </div>
                            <div class="quick-link-text">
                                <strong>Teacher schedules</strong>
                                <span>View teaching assignments</span>
                            </div>
                            <i class="ti ti-chevron-right"></i>
                        </a>
                        <a href="dean_students.php" class="quick-link">
                            <div class="quick-link-icon" style="background:#e6f1fb;color:#185fa5">
                                <i class="ti ti-users"></i>
                            </div>
                            <div class="quick-link-text">
                                <strong>All students</strong>
                                <span>Browse full enrollment list</span>
                            </div>
                            <i class="ti ti-chevron-right"></i>
                        </a>
                    </div>
                </div>

            </div>
        </main>
    </div>

</body>

</html>