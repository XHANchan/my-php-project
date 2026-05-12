<?php
require 'config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Finance') {
    die("Access Denied");
}

$finance_id = $_SESSION['linked_id'] ?? 0;
$stmt = $pdo->prepare("SELECT full_name FROM finance_staff WHERE finance_id = ?");
$stmt->execute([$finance_id]);
$finance = $stmt->fetch();
$finance_name = $finance ? htmlspecialchars($finance['full_name']) : 'Finance Officer';

// ── Fee Configuration ─────────────────────────────────────────────────────────
$tuition_per_unit = TUITION_PER_UNIT; // 650.00 from config.php
$misc_fee = 2500.00;
$other_fee = 1500.00;

$exam_schedule = [
    ['label' => 'Prelim', 'pct' => 0.25],
    ['label' => 'Midterm', 'pct' => 0.25],
    ['label' => 'Semi-Final', 'pct' => 0.25],
    ['label' => 'Final', 'pct' => 0.25],
];

// ── Main Query ────────────────────────────────────────────────────────────────
try {
    $sql = "
        SELECT
            s.student_id,
            s.full_name,
            c.course_code,
            c.course_name,
            se.enrollment_reference,
            se.status        AS enrollment_status,
            subload.school_year,
            subload.semester,
            COALESCE(SUM(COALESCE(subload.units, cs.subject_units)), 0) AS total_units,
            COALESCE(sb.total_fees,          0) AS billed_total,
            COALESCE(sb.total_paid,          0) AS total_paid,
            COALESCE(sb.outstanding_balance, 0) AS outstanding_balance
        FROM students s
        LEFT JOIN student_enrollments se      ON s.student_id   = se.student_id
        LEFT JOIN courses c                   ON se.course_id   = c.course_id
        LEFT JOIN student_subject_loads subload ON se.enrollment_id = subload.enrollment_id
        LEFT JOIN course_subjects cs          ON subload.course_subject_id = cs.course_subject_id
        LEFT JOIN student_balances sb         ON s.student_id   = sb.student_id
        GROUP BY
            s.student_id, s.full_name, c.course_code, c.course_name,
            se.enrollment_reference, se.status,
            subload.school_year, subload.semester,
            sb.total_fees, sb.total_paid, sb.outstanding_balance
        ORDER BY s.full_name, subload.school_year DESC, subload.semester
    ";
    $students = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $students = [];
    $db_error = htmlspecialchars($e->getMessage());
}

// ── Aggregates ────────────────────────────────────────────────────────────────
$total_students_count = count(array_unique(array_column($students, 'student_id')));
$total_collected = array_sum(array_column($students, 'total_paid'));
$total_balance = array_sum(array_column($students, 'outstanding_balance'));
$total_units_all = array_sum(array_column($students, 'total_units'));   // ← NEW: total units
$total_computed_fees = 0;

foreach ($students as $r) {
    $units = (int) $r['total_units'];
    $total_computed_fees += ($units * $tuition_per_unit) + $misc_fee + $other_fee;
}

$collection_rate = $total_computed_fees > 0
    ? ($total_collected / $total_computed_fees) * 100
    : 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finance Dashboard — Penguin University</title>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Mono:wght@400;500&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        /* ── Reset & Root ───────────────────────────────────────────────────────────── */
        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --sidebar-bg: #0f172a;
            --sidebar-hover: #1e293b;
            --sidebar-act: #1e3a5f;
            --sidebar-txt: #94a3b8;
            --accent: #f59e0b;
            --blue: #2563eb;
            --blue-lt: #eff6ff;
            --blue-mid: #bfdbfe;
            --green: #16a34a;
            --green-lt: #f0fdf4;
            --red: #dc2626;
            --red-lt: #fef2f2;
            --amber: #d97706;
            --amber-lt: #fffbeb;
            --bg: #f1f5f9;
            --surface: #ffffff;
            --border: #e2e8f0;
            --txt: #0f172a;
            --txt-2: #475569;
            --txt-3: #94a3b8;
            --mono: 'DM Mono', monospace;
            --font: 'DM Sans', sans-serif;
            --radius: 10px;
            --shadow-sm: 0 1px 3px rgba(0, 0, 0, .06), 0 1px 2px rgba(0, 0, 0, .04);
        }

        body {
            font-family: var(--font);
            background: var(--bg);
            color: var(--txt);
            min-height: 100vh;
            display: flex;
            font-size: 14px;
            line-height: 1.5;
        }

        /* ── Sidebar ────────────────────────────────────────────────────────────────── */
        .sidebar {
            width: 224px;
            min-height: 100vh;
            background: var(--sidebar-bg);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            position: fixed;
            top: 0;
            left: 0;
            height: 100%;
            z-index: 50;
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: 1.25rem 1.25rem 1.1rem;
            border-bottom: 1px solid rgba(255, 255, 255, .06);
        }

        .brand-icon {
            width: 36px;
            height: 36px;
            background: var(--surface);
            border-radius: 9px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }

        .brand-name {
            font-size: .72rem;
            font-weight: 700;
            color: #fff;
            line-height: 1.3;
            text-transform: uppercase;
            letter-spacing: .05em;
        }

        .sidebar-nav {
            padding: .9rem 0;
            flex: 1;
            overflow-y: auto;
        }

        .nav-section {
            font-size: .6rem;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, .2);
            padding: .8rem 1.25rem .3rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: .6rem;
            padding: .55rem 1.25rem;
            color: var(--sidebar-txt);
            font-size: .82rem;
            font-weight: 500;
            text-decoration: none;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            cursor: pointer;
            border-left: 2px solid transparent;
            transition: background .12s, color .12s, border-color .12s;
        }

        .nav-link i {
            font-size: .95rem;
            width: 16px;
            text-align: center;
            flex-shrink: 0;
        }

        .nav-link:hover {
            background: var(--sidebar-hover);
            color: #fff;
        }

        .nav-link.active {
            background: var(--sidebar-act);
            color: #fff;
            border-left-color: var(--accent);
        }

        /* ── Main wrap ──────────────────────────────────────────────────────────────── */
        .main-wrap {
            margin-left: 224px;
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* ── Topbar ─────────────────────────────────────────────────────────────────── */
        .topbar {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: .9rem 1.75rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 40;
            gap: 1rem;
        }

        .topbar-title {
            font-size: 1rem;
            font-weight: 700;
            color: var(--txt);
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: .75rem;
        }

        .user-pill {
            display: flex;
            align-items: center;
            gap: .45rem;
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: 999px;
            padding: .3rem .75rem .3rem .4rem;
            font-size: .78rem;
        }

        .user-pill .avatar {
            width: 24px;
            height: 24px;
            background: var(--blue);
            border-radius: 50%;
            display: grid;
            place-items: center;
            color: #fff;
            font-size: .7rem;
            font-weight: 700;
        }

        .user-pill span {
            color: var(--txt);
            font-weight: 600;
        }

        .user-pill small {
            color: var(--txt-2);
        }

        .btn-logout {
            padding: .32rem .85rem;
            background: transparent;
            border: 1.5px solid var(--red);
            color: var(--red);
            border-radius: 7px;
            font-family: var(--font);
            font-size: .75rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: .3rem;
            transition: all .12s;
        }

        .btn-logout:hover {
            background: var(--red);
            color: #fff;
        }

        /* ── Content ────────────────────────────────────────────────────────────────── */
        main {
            padding: 1.5rem 1.75rem;
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }

        /* ── Welcome bar ────────────────────────────────────────────────────────────── */
        .welcome-bar {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.1rem 1.4rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .welcome-bar h2 {
            font-size: 1.05rem;
            font-weight: 700;
        }

        .welcome-bar p {
            font-size: .8rem;
            color: var(--txt-2);
            margin-top: .15rem;
        }

        .welcome-date {
            font-size: .75rem;
            color: var(--txt-3);
            white-space: nowrap;
        }

        /* ── Stat row ───────────────────────────────────────────────────────────────── */
        .stat-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(155px, 1fr));
            gap: .85rem;
        }

        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1rem 1.15rem;
            display: flex;
            flex-direction: column;
            gap: .15rem;
            box-shadow: var(--shadow-sm);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            border-radius: var(--radius) var(--radius) 0 0;
            background: var(--card-accent, var(--blue));
        }

        .stat-card.c-blue {
            --card-accent: var(--blue);
        }

        .stat-card.c-green {
            --card-accent: var(--green);
        }

        .stat-card.c-red {
            --card-accent: var(--red);
        }

        .stat-card.c-amber {
            --card-accent: var(--amber);
        }

        .stat-card.c-slate {
            --card-accent: #64748b;
        }

        .stat-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            display: grid;
            place-items: center;
            font-size: .9rem;
            margin-bottom: .4rem;
        }

        .c-blue .stat-icon {
            background: var(--blue-lt);
            color: var(--blue);
        }

        .c-green .stat-icon {
            background: var(--green-lt);
            color: var(--green);
        }

        .c-red .stat-icon {
            background: var(--red-lt);
            color: var(--red);
        }

        .c-amber .stat-icon {
            background: var(--amber-lt);
            color: var(--amber);
        }

        .c-slate .stat-icon {
            background: #f1f5f9;
            color: #475569;
        }

        .stat-label {
            font-size: .67rem;
            font-weight: 600;
            color: var(--txt-2);
            text-transform: uppercase;
            letter-spacing: .07em;
        }

        .stat-value {
            font-size: 1.55rem;
            font-weight: 800;
            color: var(--txt);
            line-height: 1.15;
            margin-top: .1rem;
            font-family: var(--mono);
            letter-spacing: -.02em;
        }

        .stat-sub {
            font-size: .7rem;
            color: var(--txt-3);
            margin-top: .2rem;
        }

        /* ── Collection progress bar ───────────────────────────────────────────────── */
        .collect-bar-wrap {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1rem 1.4rem;
            box-shadow: var(--shadow-sm);
        }

        .collect-bar-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: .6rem;
        }

        .collect-bar-head span {
            font-size: .82rem;
            font-weight: 600;
            color: var(--txt);
        }

        .collect-bar-head strong {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--blue);
            font-family: var(--mono);
        }

        .bar-track {
            height: 10px;
            background: var(--border);
            border-radius: 999px;
            overflow: hidden;
        }

        .bar-fill {
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, var(--blue), #60a5fa);
            transition: width .6s ease;
        }

        .bar-labels {
            display: flex;
            justify-content: space-between;
            margin-top: .5rem;
            font-size: .75rem;
            font-weight: 600;
            color: var(--txt-2);
        }

        /* ── Tabs ───────────────────────────────────────────────────────────────────── */
        .tab-shell {
            display: flex;
            flex-direction: column;
        }

        .tab-nav {
            display: flex;
            background: var(--surface);
            border: 1px solid var(--border);
            border-bottom: none;
            border-radius: var(--radius) var(--radius) 0 0;
            padding: 0 1rem;
            gap: .15rem;
        }

        .tab-btn {
            padding: .7rem 1.1rem;
            background: transparent;
            border: none;
            border-bottom: 2px solid transparent;
            color: var(--txt-2);
            font-family: var(--font);
            font-size: .8rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: .35rem;
            margin-bottom: -1px;
            transition: color .12s, border-color .12s;
            white-space: nowrap;
        }

        .tab-btn:hover {
            color: var(--txt);
        }

        .tab-btn.active {
            color: var(--blue);
            border-bottom-color: var(--blue);
        }

        .tab-btn .badge-count {
            background: var(--blue-lt);
            color: var(--blue);
            border-radius: 999px;
            font-size: .62rem;
            padding: .1rem .4rem;
            font-weight: 700;
        }

        /* ── Card panel ─────────────────────────────────────────────────────────────── */
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 0 0 var(--radius) var(--radius);
            padding: 1.25rem 1.4rem;
        }

        .tab-panel {
            display: none;
        }

        .tab-panel.active {
            display: block;
            animation: fadeUp .2s ease;
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(4px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* ── Section head ───────────────────────────────────────────────────────────── */
        .sec-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
            gap: .5rem;
            flex-wrap: wrap;
        }

        .sec-title {
            font-size: .9rem;
            font-weight: 700;
            color: var(--txt);
            display: flex;
            align-items: center;
            gap: .45rem;
        }

        .sec-title i {
            color: var(--blue);
            font-size: 1rem;
        }

        .sec-meta {
            font-size: .72rem;
            color: var(--txt-3);
        }

        /* ── Table ──────────────────────────────────────────────────────────────────── */
        .tbl-wrap {
            overflow-x: auto;
            border: 1px solid var(--border);
            border-radius: 8px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead tr {
            background: #f8fafc;
        }

        th {
            padding: .6rem .85rem;
            text-align: left;
            font-size: .63rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: var(--txt-2);
            border-bottom: 1px solid var(--border);
            white-space: nowrap;
        }

        th.r,
        td.r {
            text-align: right;
        }

        th.c,
        td.c {
            text-align: center;
        }

        tbody tr {
            border-bottom: 1px solid var(--border);
            transition: background .1s;
        }

        tbody tr:last-child {
            border-bottom: none;
        }

        tbody tr:hover {
            background: #f8fafc;
        }

        td {
            padding: .65rem .85rem;
            color: var(--txt);
            white-space: nowrap;
            font-size: .82rem;
        }

        td.dim {
            color: var(--txt-2);
        }

        /* Money cells: bigger, heavier, easier to read at distance */
        td.mono {
            font-family: var(--mono);
            font-size: .93rem;
            font-weight: 500;
            letter-spacing: -.01em;
        }

        td.mono strong {
            font-size: .96rem;
            font-weight: 700;
        }

        /* ── Badges ─────────────────────────────────────────────────────────────────── */
        .badge {
            display: inline-flex;
            align-items: center;
            padding: .18rem .55rem;
            border-radius: 5px;
            font-size: .64rem;
            font-weight: 700;
            letter-spacing: .03em;
            white-space: nowrap;
        }

        .b-green {
            background: #dcfce7;
            color: #15803d;
        }

        .b-red {
            background: #fee2e2;
            color: #dc2626;
        }

        .b-blue {
            background: var(--blue-lt);
            color: #1d4ed8;
        }

        .b-amber {
            background: #fef3c7;
            color: #b45309;
        }

        .b-gray {
            background: #f1f5f9;
            color: #64748b;
        }

        /* ── Progress mini ──────────────────────────────────────────────────────────── */
        .mini-prog {
            height: 3px;
            background: var(--border);
            border-radius: 99px;
            overflow: hidden;
            margin-top: .3rem;
            min-width: 56px;
        }

        .mini-prog-fill {
            height: 100%;
            border-radius: 99px;
        }

        .mp-g {
            background: var(--green);
        }

        .mp-r {
            background: var(--red);
        }

        /* ── Toolbar ────────────────────────────────────────────────────────────────── */
        .toolbar {
            display: flex;
            align-items: center;
            gap: .6rem;
            margin-bottom: .9rem;
            flex-wrap: wrap;
        }

        .search-box {
            display: flex;
            align-items: center;
            gap: .4rem;
            background: var(--bg);
            border: 1.5px solid var(--border);
            border-radius: 7px;
            padding: .38rem .75rem;
            transition: border-color .12s;
            flex: 1;
            max-width: 340px;
        }

        .search-box:focus-within {
            border-color: var(--blue);
            background: var(--surface);
        }

        .search-box i {
            color: var(--txt-3);
            font-size: .85rem;
        }

        .search-box input {
            border: none;
            background: transparent;
            font-family: var(--font);
            font-size: .8rem;
            color: var(--txt);
            outline: none;
            width: 100%;
        }

        .search-box input::placeholder {
            color: var(--txt-3);
        }

        /* ── Filter chips ───────────────────────────────────────────────────────────── */
        .chip-bar {
            display: flex;
            gap: .35rem;
            overflow-x: auto;
            padding-bottom: .3rem;
            margin-bottom: .9rem;
        }

        .chip {
            padding: .28rem .75rem;
            border-radius: 999px;
            border: 1.5px solid var(--border);
            background: transparent;
            color: var(--txt-2);
            font-family: var(--font);
            font-size: .72rem;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: all .12s;
        }

        .chip:hover,
        .chip.active {
            background: var(--blue);
            border-color: var(--blue);
            color: #fff;
        }

        .chip.active-green {
            background: var(--green);
            border-color: var(--green);
            color: #fff;
        }

        .chip.active-red {
            background: var(--red);
            border-color: var(--red);
            color: #fff;
        }

        /* ── Fee schedule ───────────────────────────────────────────────────────────── */
        .fee-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: .85rem;
            margin-bottom: 1.4rem;
        }

        .fee-card {
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: 9px;
            padding: 1rem 1.15rem;
        }

        .fee-card-lbl {
            font-size: .64rem;
            font-weight: 700;
            color: var(--txt-2);
            text-transform: uppercase;
            letter-spacing: .08em;
            margin-bottom: .25rem;
        }

        .fee-card-val {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--txt);
            font-family: var(--mono);
            letter-spacing: -.02em;
        }

        .fee-card-note {
            font-size: .68rem;
            color: var(--txt-3);
            margin-top: .25rem;
        }

        /* ── Exam strip ─────────────────────────────────────────────────────────────── */
        .exam-strip {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: .65rem;
            margin-bottom: 1.4rem;
        }

        @media (max-width: 600px) {
            .exam-strip {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        .exam-card {
            background: var(--blue-lt);
            border: 1px solid var(--blue-mid);
            border-radius: 9px;
            padding: .9rem;
            text-align: center;
        }

        .exam-card-lbl {
            font-size: .63rem;
            font-weight: 700;
            color: #1d4ed8;
            text-transform: uppercase;
            letter-spacing: .08em;
            margin-bottom: .25rem;
        }

        .exam-card-pct {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--blue);
            font-family: var(--mono);
        }

        /* ── Alert / empty ──────────────────────────────────────────────────────────── */
        .alert-err {
            background: var(--red-lt);
            border: 1px solid #fca5a5;
            color: var(--red);
            border-radius: 8px;
            padding: .75rem 1rem;
            font-size: .8rem;
            display: flex;
            align-items: center;
            gap: .5rem;
        }

        .empty-state {
            text-align: center;
            padding: 2.5rem 1rem;
            color: var(--txt-3);
            font-size: .8rem;
        }

        .empty-state i {
            font-size: 1.8rem;
            display: block;
            margin-bottom: .5rem;
            color: #cbd5e1;
        }
    </style>
</head>

<body>

    <!-- ═══ SIDEBAR ══════════════════════════════════════════════════════════════ -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon">
                <svg width="24" height="24" viewBox="0 0 32 32" fill="none">
                    <ellipse cx="16" cy="18" rx="9" ry="11" fill="#0f172a" />
                    <ellipse cx="16" cy="18" rx="5.5" ry="7" fill="white" />
                    <ellipse cx="16" cy="8" rx="5.5" ry="6" fill="#0f172a" />
                    <circle cx="13.5" cy="7" r="1.3" fill="white" />
                    <circle cx="18.5" cy="7" r="1.3" fill="white" />
                    <ellipse cx="10" cy="21" rx="3" ry="1.5" fill="#f59e0b" transform="rotate(-20 10 21)" />
                    <ellipse cx="22" cy="21" rx="3" ry="1.5" fill="#f59e0b" transform="rotate(20 22 21)" />
                    <ellipse cx="16" cy="12.5" rx="2.5" ry="1.5" fill="#f59e0b" />
                </svg>
            </div>
            <div class="brand-name">Penguin<br>University</div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section">Finance</div>
            <a href="#" class="nav-link active" data-tab-trigger="load">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a href="#" class="nav-link" data-tab-trigger="load">
                <i class="bi bi-journal-text"></i> Student Load
            </a>
            <a href="#" class="nav-link" data-tab-trigger="fees">
                <i class="bi bi-receipt"></i> Fee Schedule
            </a>
            <a href="#" class="nav-link" data-tab-trigger="billing">
                <i class="bi bi-calendar2-check"></i> Billing per Exam
            </a>
            <div class="nav-section" style="margin-top:.5rem">Account</div>
            <a href="change_credentials.php" class="nav-link">
                <i class="bi bi-gear"></i> Account Settings
            </a>
            <a href="logout.php" class="nav-link">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </nav>
    </aside>

    <!-- ═══ MAIN ══════════════════════════════════════════════════════════════════ -->
    <div class="main-wrap">

        <!-- Topbar -->
        <div class="topbar">
            <div class="topbar-title">Finance Management</div>
            <div class="topbar-right">
                <div class="user-pill">
                    <div class="avatar"><?= mb_strtoupper(mb_substr($finance_name, 0, 1)) ?></div>
                    <span><?= $finance_name ?></span>
                    <small>· Finance Officer</small>
                </div>
                <a href="logout.php" class="btn-logout">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>

        <main>

            <?php if (!empty($db_error)): ?>
                <div class="alert-err"><i class="bi bi-exclamation-triangle-fill"></i><?= $db_error ?></div>
            <?php endif; ?>

            <!-- Welcome -->
            <div class="welcome-bar">
                <div>
                    <h2>Welcome back, <?= $finance_name ?>!</h2>
                    <p>Student fees &amp; billing summary for the current enrollment period.</p>
                </div>
                <div class="welcome-date">
                    <i class="bi bi-calendar3"></i>
                    <?= date('F j, Y') ?>
                </div>
            </div>

            <!-- ── Stat cards ── -->
            <div class="stat-row">
                <div class="stat-card c-blue">
                    <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
                    <div class="stat-label">Enrolled Students</div>
                    <div class="stat-value"><?= number_format($total_students_count) ?></div>
                    <div class="stat-sub"><?= count($students) ?> record(s) total</div>
                </div>

                <!-- NEW: Total Units enrolled -->
                <div class="stat-card c-slate">
                    <div class="stat-icon"><i class="bi bi-book-fill"></i></div>
                    <div class="stat-label">Total Units Enrolled</div>
                    <div class="stat-value"><?= number_format($total_units_all) ?></div>
                    <div class="stat-sub">Avg
                        <?= $total_students_count > 0 ? number_format($total_units_all / $total_students_count, 1) : '0' ?>
                        units / student</div>
                </div>

                <div class="stat-card c-green">
                    <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                    <div class="stat-label">Total Collected</div>
                    <div class="stat-value">₱<?= number_format($total_collected, 0) ?></div>
                    <div class="stat-sub">of ₱<?= number_format($total_computed_fees, 0) ?> billed</div>
                </div>

                <div class="stat-card c-red">
                    <div class="stat-icon"><i class="bi bi-exclamation-circle-fill"></i></div>
                    <div class="stat-label">Outstanding Balance</div>
                    <div class="stat-value">₱<?= number_format($total_balance, 0) ?></div>
                    <div class="stat-sub">Remaining unpaid</div>
                </div>

                <div class="stat-card c-amber">
                    <div class="stat-icon"><i class="bi bi-graph-up-arrow"></i></div>
                    <div class="stat-label">Collection Rate</div>
                    <div class="stat-value"><?= number_format($collection_rate, 1) ?>%</div>
                    <div class="stat-sub">
                        <?= $collection_rate >= 100 ? 'Fully collected' : number_format(100 - $collection_rate, 1) . '% remaining' ?>
                    </div>
                </div>
            </div>

            <!-- Collection progress bar -->
            <div class="collect-bar-wrap">
                <div class="collect-bar-head">
                    <span><i class="bi bi-bar-chart-fill" style="color:var(--blue)"></i> &nbsp;Collection
                        Progress</span>
                    <strong><?= number_format($collection_rate, 1) ?>%</strong>
                </div>
                <div class="bar-track">
                    <div class="bar-fill" style="width:<?= min(100, $collection_rate) ?>%"></div>
                </div>
                <div class="bar-labels">
                    <span>₱0</span>
                    <span>Collected: ₱<?= number_format($total_collected, 0) ?></span>
                    <span>Target: ₱<?= number_format($total_computed_fees, 0) ?></span>
                </div>
            </div>

            <!-- ── Tabs ── -->
            <div class="tab-shell">
                <div class="tab-nav">
                    <button class="tab-btn active" data-tab="load">
                        <i class="bi bi-journal-text"></i> Student Load
                        <span class="badge-count"><?= count($students) ?></span>
                    </button>
                    <button class="tab-btn" data-tab="fees">
                        <i class="bi bi-receipt"></i> Fee Schedule
                    </button>
                    <button class="tab-btn" data-tab="billing">
                        <i class="bi bi-calendar2-check"></i> Billing per Exam
                    </button>
                </div>

                <!-- ════ TAB 1: Student Load ════ -->
                <div class="tab-panel active card" id="tab-load">
                    <div class="sec-head">
                        <div class="sec-title"><i class="bi bi-people"></i> Student Load &amp; Unit Summary</div>
                        <span class="sec-meta"><?= count($students) ?> record(s)</span>
                    </div>

                    <div class="toolbar">
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" placeholder="Search name, course, school year…"
                                oninput="filterTable('loadTable', this.value)">
                        </div>
                    </div>

                    <?php if (empty($students)): ?>
                        <div class="empty-state"><i class="bi bi-inbox"></i>No enrollment data found.</div>
                    <?php else: ?>
                        <div class="tbl-wrap">
                            <table id="loadTable">
                                <thead>
                                    <tr>
                                        <th>Student Name</th>
                                        <th>Course</th>
                                        <th>Reference #</th>
                                        <th>School Year</th>
                                        <th>Semester</th>
                                        <th class="c">Units</th>
                                        <th class="r">Tuition</th>
                                        <th class="r">Misc</th>
                                        <th class="r">Other</th>
                                        <th class="r">Total Fees</th>
                                        <th class="r">Paid</th>
                                        <th class="r">Balance</th>
                                        <th class="c">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students as $r):
                                        $units = (int) $r['total_units'];
                                        $tuition = $units * $tuition_per_unit;
                                        $total_fees = $tuition + $misc_fee + $other_fee;
                                        $paid = (float) $r['total_paid'];
                                        $balance = (float) $r['outstanding_balance'];
                                        $settled = $balance <= 0;
                                        $pct = $total_fees > 0 ? min(100, ($paid / $total_fees) * 100) : 0;
                                        ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($r['full_name']) ?></strong></td>
                                            <td class="dim"><?= htmlspecialchars($r['course_code'] ?? '—') ?></td>
                                            <td class="mono dim"><?= htmlspecialchars($r['enrollment_reference'] ?? '—') ?></td>
                                            <td class="dim"><?= htmlspecialchars($r['school_year'] ?? '—') ?></td>
                                            <td class="dim"><?= htmlspecialchars($r['semester'] ?? '—') ?></td>
                                            <td class="c"><span class="badge b-blue"><?= $units ?></span></td>
                                            <td class="r mono">₱<?= number_format($tuition, 2) ?></td>
                                            <td class="r mono dim">₱<?= number_format($misc_fee, 2) ?></td>
                                            <td class="r mono dim">₱<?= number_format($other_fee, 2) ?></td>
                                            <td class="r mono"><strong>₱<?= number_format($total_fees, 2) ?></strong></td>
                                            <td class="r mono" style="color:var(--green)">₱<?= number_format($paid, 2) ?></td>
                                            <td class="r mono">
                                                <span
                                                    style="color:<?= $settled ? 'var(--green)' : 'var(--red)' ?>;font-weight:600">
                                                    ₱<?= number_format($balance, 2) ?>
                                                </span>
                                                <div class="mini-prog">
                                                    <div class="mini-prog-fill <?= $settled ? 'mp-g' : 'mp-r' ?>"
                                                        style="width:<?= $pct ?>%"></div>
                                                </div>
                                            </td>
                                            <td class="c">
                                                <span class="badge <?= $settled ? 'b-green' : 'b-red' ?>">
                                                    <?= $settled ? 'SETTLED' : 'UNPAID' ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- ════ TAB 2: Fee Schedule ════ -->
                <div class="tab-panel card" id="tab-fees">
                    <div class="sec-head">
                        <div class="sec-title"><i class="bi bi-receipt"></i> Fee Schedule Configuration</div>
                    </div>

                    <div class="fee-grid">
                        <div class="fee-card">
                            <div class="fee-card-lbl">Tuition Fee</div>
                            <div class="fee-card-val">₱<?= number_format($tuition_per_unit, 2) ?></div>
                            <div class="fee-card-note">Per unit · variable per semester</div>
                        </div>
                        <div class="fee-card">
                            <div class="fee-card-lbl">Miscellaneous Fee</div>
                            <div class="fee-card-val">₱<?= number_format($misc_fee, 2) ?></div>
                            <div class="fee-card-note">Flat rate · every semester</div>
                        </div>
                        <div class="fee-card">
                            <div class="fee-card-lbl">Other Fees</div>
                            <div class="fee-card-val">₱<?= number_format($other_fee, 2) ?></div>
                            <div class="fee-card-note">Flat rate · every semester</div>
                        </div>
                        <div class="fee-card">
                            <div class="fee-card-lbl">Fixed Fees Total</div>
                            <div class="fee-card-val">₱<?= number_format($misc_fee + $other_fee, 2) ?></div>
                            <div class="fee-card-note">Misc + Other · does not vary by units</div>
                        </div>
                    </div>

                    <div class="sec-title" style="margin-bottom:.85rem;font-size:.82rem"><i
                            class="bi bi-calendar2-event"></i> Exam Payment Schedule</div>
                    <div class="exam-strip">
                        <?php foreach ($exam_schedule as $ex): ?>
                            <div class="exam-card">
                                <div class="exam-card-lbl"><?= $ex['label'] ?></div>
                                <div class="exam-card-pct"><?= ($ex['pct'] * 100) ?>%</div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                </div>

                <!-- ════ TAB 3: Billing per Exam ════ -->
                <div class="tab-panel card" id="tab-billing">
                    <div class="sec-head">
                        <div class="sec-title"><i class="bi bi-calendar2-check"></i> Student Billing per Exam Period
                        </div>
                    </div>

                    <?php if (empty($students)): ?>
                        <div class="empty-state"><i class="bi bi-inbox"></i>No billing data available.</div>
                    <?php else:
                        // Build unique SY+Sem combos
                        $sy_sems = [];
                        foreach ($students as $r) {
                            $k = ($r['school_year'] ?? '') . '|' . ($r['semester'] ?? '');
                            if (!isset($sy_sems[$k]) && ($r['school_year'] ?? '-') !== '-') {
                                $sy_sems[$k] = ['sy' => $r['school_year'], 'sem' => $r['semester']];
                            }
                        }
                        $sy_sems = array_values($sy_sems);
                        ?>
                        <!-- Filter row 1: SY + Semester -->
                        <div
                            style="font-size:.72rem;font-weight:700;color:var(--txt-2);margin-bottom:.35rem;text-transform:uppercase;letter-spacing:.06em;">
                            <i class="bi bi-calendar3"></i> &nbsp;School Year / Semester
                        </div>
                        <div class="chip-bar" id="syChips">
                            <button class="chip active" data-filter="all">All Periods</button>
                            <?php foreach ($sy_sems as $ss): ?>
                                <button class="chip" data-filter="<?= htmlspecialchars($ss['sy'] . '|' . $ss['sem']) ?>">
                                    <?= htmlspecialchars($ss['sy']) ?> · <?= htmlspecialchars($ss['sem']) ?> Sem
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <!-- Filter row 2: Balance status (NEW) -->
                        <div
                            style="font-size:.72rem;font-weight:700;color:var(--txt-2);margin-bottom:.35rem;text-transform:uppercase;letter-spacing:.06em;">
                            <i class="bi bi-funnel"></i> &nbsp;Balance Status
                        </div>
                        <div class="chip-bar" id="balChips">
                            <button class="chip active" data-bal="all">All</button>
                            <button class="chip" data-bal="settled">Settled Only</button>
                            <button class="chip" data-bal="unpaid">Unpaid Only</button>
                        </div>

                        <div class="toolbar">
                            <div class="search-box">
                                <i class="bi bi-search"></i>
                                <input type="text" placeholder="Search student name…"
                                    oninput="filterBillingSearch(this.value)">
                            </div>
                        </div>

                        <div class="tbl-wrap">
                            <table id="billingTable">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Course</th>
                                        <th>School Year</th>
                                        <th>Sem</th>
                                        <th class="c">Units</th>
                                        <th class="r">Total Fees</th>
                                        <?php foreach ($exam_schedule as $ex): ?>
                                            <th class="r"><?= $ex['label'] ?><br>
                                                <small
                                                    style="font-size:.57rem;font-weight:400;color:var(--txt-3)"><?= ($ex['pct'] * 100) ?>%</small>
                                            </th>
                                        <?php endforeach; ?>
                                        <th class="r">Paid</th>
                                        <th class="r">Balance</th>
                                        <th class="c">Exam Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students as $r):
                                        $units = (int) $r['total_units'];
                                        $tuition = $units * $tuition_per_unit;
                                        $total_fees = $tuition + $misc_fee + $other_fee;
                                        $paid = (float) $r['total_paid'];
                                        $balance = (float) $r['outstanding_balance'];
                                        $settled = $balance <= 0;
                                        $filter_key = htmlspecialchars(($r['school_year'] ?? '') . '|' . ($r['semester'] ?? ''));

                                        // Determine which exam period is due
                                        $cumulative = 0;
                                        $exam_status = 'SETTLED';
                                        $badge_cls = 'b-green';
                                        if (!$settled && $total_fees > 0) {
                                            foreach ($exam_schedule as $ex) {
                                                $cumulative += $total_fees * $ex['pct'];
                                                if ($paid < $cumulative) {
                                                    $exam_status = strtoupper($ex['label']) . ' DUE';
                                                    $badge_cls = 'b-red';
                                                    break;
                                                }
                                            }
                                        }
                                        ?>
                                        <tr data-filter="<?= $filter_key ?>" data-settled="<?= $settled ? '1' : '0' ?>">
                                            <td><strong><?= htmlspecialchars($r['full_name']) ?></strong></td>
                                            <td class="dim"><?= htmlspecialchars($r['course_code'] ?? '—') ?></td>
                                            <td class="dim"><?= htmlspecialchars($r['school_year'] ?? '—') ?></td>
                                            <td class="dim"><?= htmlspecialchars($r['semester'] ?? '—') ?></td>
                                            <td class="c"><span class="badge b-blue"><?= $units ?></span></td>
                                            <td class="r mono"><strong>₱<?= number_format($total_fees, 2) ?></strong></td>
                                            <?php foreach ($exam_schedule as $ex):
                                                $exam_due = $total_fees * $ex['pct'];
                                                ?>
                                                <td class="r mono" style="color:var(--blue)">₱<?= number_format($exam_due, 2) ?>
                                                </td>
                                            <?php endforeach; ?>
                                            <td class="r mono" style="color:var(--green)">₱<?= number_format($paid, 2) ?></td>
                                            <td class="r mono">
                                                <span
                                                    style="color:<?= $settled ? 'var(--green)' : 'var(--red)' ?>;font-weight:600">
                                                    ₱<?= number_format($balance, 2) ?>
                                                </span>
                                            </td>
                                            <td class="c">
                                                <span class="badge <?= $badge_cls ?>"><?= $exam_status ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div><!-- /tab-shell -->

        </main>
    </div><!-- /main-wrap -->

    <script>
        /* ── Tab switching ──────────────────────────────────────────────────────────── */
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
                btn.classList.add('active');
                document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
            });
        });

        /* ── Sidebar nav links ──────────────────────────────────────────────────────── */
        document.querySelectorAll('[data-tab-trigger]').forEach(link => {
            link.addEventListener('click', e => {
                e.preventDefault();
                const tab = link.dataset.tabTrigger;
                document.querySelectorAll('.tab-btn').forEach(b =>
                    b.classList.toggle('active', b.dataset.tab === tab));
                document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
                const panel = document.getElementById('tab-' + tab);
                if (panel) panel.classList.add('active');
                document.querySelectorAll('.nav-link').forEach(n => n.classList.remove('active'));
                link.classList.add('active');
            });
        });

        /* ── Table search (load tab) ────────────────────────────────────────────────── */
        function filterTable(tableId, query) {
            const q = query.toLowerCase();
            document.querySelectorAll('#' + tableId + ' tbody tr').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        }

        /* ── Billing tab: combined SY + balance filter ──────────────────────────────── */
        let activeSy = 'all';
        let activeBal = 'all';
        let activeSearch = '';

        function applyBillingFilters() {
            document.querySelectorAll('#billingTable tbody tr').forEach(row => {
                const matchSy = activeSy === 'all' || row.dataset.filter === activeSy;
                const matchBal = activeBal === 'all'
                    || (activeBal === 'settled' && row.dataset.settled === '1')
                    || (activeBal === 'unpaid' && row.dataset.settled === '0');
                const matchSearch = activeSearch === '' || row.textContent.toLowerCase().includes(activeSearch);
                row.style.display = (matchSy && matchBal && matchSearch) ? '' : 'none';
            });
        }

        // SY chips
        document.querySelectorAll('#syChips .chip').forEach(chip => {
            chip.addEventListener('click', () => {
                document.querySelectorAll('#syChips .chip').forEach(c => c.classList.remove('active'));
                chip.classList.add('active');
                activeSy = chip.dataset.filter;
                applyBillingFilters();
            });
        });

        // Balance chips
        document.querySelectorAll('#balChips .chip').forEach(chip => {
            chip.addEventListener('click', () => {
                document.querySelectorAll('#balChips .chip').forEach(c => {
                    c.classList.remove('active', 'active-green', 'active-red');
                });
                chip.classList.add('active');
                if (chip.dataset.bal === 'settled') chip.classList.replace('active', 'active-green');
                if (chip.dataset.bal === 'unpaid') chip.classList.replace('active', 'active-red');
                activeBal = chip.dataset.bal;
                applyBillingFilters();
            });
        });

        function filterBillingSearch(val) {
            activeSearch = val.toLowerCase();
            applyBillingFilters();
        }
    </script>
</body>

</html>