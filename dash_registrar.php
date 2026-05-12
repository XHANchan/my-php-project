<?php
require 'config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Registrar') {
    header("Location: login.php");
    exit;
}

$stmt = $pdo->prepare("SELECT full_name FROM registrars WHERE registrar_id = ?");
$stmt->execute([$_SESSION['linked_id']]);
$registrar = $stmt->fetch();
$registrar_name = $registrar ? htmlspecialchars($registrar['full_name']) : 'Registrar';
$initials = implode('', array_map(fn($w) => strtoupper($w[0]), array_slice(explode(' ', trim($registrar_name)), 0, 2)));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Dashboard — Penguin University</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=DM+Sans:wght@300;400;500&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --navy: #0d1b3e;
            --navy-mid: #162448;
            --navy-lit: #1e3060;
            --accent: #4f8ef7;
            --accent-hover: #6aa3ff;
            --gold: #e8c56a;
            --surface: #f4f6fb;
            --card-bg: #ffffff;
            --text: #0d1b3e;
            --muted: #6b7a9b;
            --border: #e2e7f3;
            --sidebar-w: 260px;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--surface);
            color: var(--text);
            min-height: 100vh;
            display: flex;
        }

        /* ── SIDEBAR ── */
        .sidebar {
            width: var(--sidebar-w);
            min-height: 100vh;
            background: var(--navy);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 100;
            padding: 0 0 24px;
        }

        .sidebar-brand {
            padding: 28px 24px 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.07);
        }

        .sidebar-brand .penguin-icon {
            font-size: 26px;
            line-height: 1;
        }

        .sidebar-brand h1 {
            font-family: 'Instrument Serif', serif;
            font-size: 15px;
            color: #fff;
            line-height: 1.3;
            margin-top: 10px;
            letter-spacing: 0.01em;
        }

        .sidebar-brand span {
            font-size: 11px;
            color: rgba(255, 255, 255, 0.4);
            font-weight: 300;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .sidebar-section {
            padding: 20px 16px 8px;
            font-size: 10px;
            font-weight: 500;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.3);
        }

        .nav-item {
            list-style: none;
            margin: 2px 10px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 10px 14px;
            border-radius: 10px;
            color: rgba(255, 255, 255, 0.55);
            font-size: 14px;
            font-weight: 400;
            text-decoration: none;
            transition: background 0.15s, color 0.15s;
            cursor: pointer;
        }

        .nav-link svg {
            flex-shrink: 0;
            opacity: 0.7;
        }

        .nav-link:hover,
        .nav-link.active {
            background: rgba(79, 142, 247, 0.15);
            color: #fff;
        }

        .nav-link.active svg {
            opacity: 1;
        }

        .nav-link.active {
            color: var(--accent);
        }

        .sidebar-footer {
            margin-top: auto;
            padding: 16px 16px 0;
            border-top: 1px solid rgba(255, 255, 255, 0.07);
        }

        .sidebar-footer a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            border-radius: 10px;
            color: rgba(255, 255, 255, 0.45);
            font-size: 13px;
            text-decoration: none;
            transition: background 0.15s, color 0.15s;
            margin-bottom: 4px;
        }

        .sidebar-footer a:hover {
            background: rgba(255, 255, 255, 0.06);
            color: #fff;
        }

        .sidebar-footer a.logout:hover {
            background: rgba(220, 50, 50, 0.15);
            color: #ff7c7c;
        }

        /* ── MAIN ── */
        .main {
            margin-left: var(--sidebar-w);
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        /* ── TOPBAR ── */
        .topbar {
            background: #fff;
            border-bottom: 1px solid var(--border);
            padding: 0 32px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .topbar-title h2 {
            font-family: 'Instrument Serif', serif;
            font-size: 20px;
            font-weight: 400;
            color: var(--text);
        }

        .topbar-title p {
            font-size: 12px;
            color: var(--muted);
            margin-top: 1px;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, #4f8ef7 0%, #2562d4 100%);
            color: #fff;
            font-size: 13px;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            letter-spacing: 0.03em;
        }

        .topbar-name {
            font-size: 14px;
            font-weight: 500;
            color: var(--text);
        }

        /* ── CONTENT ── */
        .content {
            padding: 32px;
            flex: 1;
        }

        /* ── TAB SECTIONS ── */
        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
            animation: fadeUp 0.2s ease;
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(8px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* ── PAGE HEADER ── */
        .page-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 28px;
        }

        .page-header h3 {
            font-family: 'Instrument Serif', serif;
            font-size: 26px;
            font-weight: 400;
            color: var(--text);
        }

        .page-header p {
            font-size: 13px;
            color: var(--muted);
            margin-top: 4px;
        }

        /* ── SEARCH BAR ── */
        .search-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 24px;
            max-width: 460px;
        }

        .search-bar input {
            flex: 1;
            height: 42px;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            padding: 0 14px;
            font-size: 14px;
            font-family: 'DM Sans', sans-serif;
            color: var(--text);
            background: #fff;
            transition: border-color 0.15s, box-shadow 0.15s;
            outline: none;
        }

        .search-bar input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(79, 142, 247, 0.12);
        }

        .search-bar input::placeholder {
            color: #aab0c5;
        }

        .btn-search {
            height: 42px;
            padding: 0 20px;
            background: var(--navy);
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'DM Sans', sans-serif;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.15s;
            white-space: nowrap;
        }

        .btn-search:hover {
            background: var(--navy-lit);
        }

        /* ── RESULT AREA ── */
        #students-content,
        #tor-content,
        #edit-content {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 24px;
            min-height: 120px;
        }

        /* ── EMPTY STATE ── */
        .empty-state {
            text-align: center;
            padding: 48px 0;
        }

        .empty-icon {
            width: 52px;
            height: 52px;
            background: var(--surface);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 14px;
        }

        .empty-state p {
            font-size: 14px;
            color: var(--muted);
        }

        /* ── SPINNER ── */
        .spinner {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 32px 0;
            color: var(--muted);
            font-size: 14px;
        }

        .spin {
            width: 20px;
            height: 20px;
            border: 2px solid var(--border);
            border-top-color: var(--accent);
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* ── BADGE ── */
        .badge-role {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            background: rgba(79, 142, 247, 0.1);
            color: var(--accent);
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        /* ── RESPONSIVE ── */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main {
                margin-left: 0;
            }

            .content {
                padding: 20px 16px;
            }
        }
    </style>
</head>

<body>

    <!-- ═══════════ SIDEBAR ═══════════ -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="penguin-icon">🐧</div>
            <h1>Penguin University</h1>
            <span>Registrar Portal</span>
        </div>

        <p class="sidebar-section">Navigation</p>
        <ul style="list-style:none; padding: 0;">
            <li class="nav-item">
                <a class="nav-link active" id="nav-students" onclick="showTab('students')">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M17 20h5v-2a4 4 0 00-5-3.87M9 20H4v-2a4 4 0 015-3.87m0 0a4 4 0 118 0M9 14.13A4 4 0 1115 10" />
                    </svg>
                    Student Records
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="nav-tor" onclick="showTab('tor')">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0121 9.414V19a2 2 0 01-2 2z" />
                    </svg>
                    Transcript of Records
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="nav-edit" onclick="showTab('edit')">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    Edit Student Info
                </a>
            </li>
        </ul>

        <div class="sidebar-footer">
            <a href="change_credentials.php">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                Account Settings
            </a>
            <a href="logout.php" class="logout">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                Logout
            </a>
        </div>
    </aside>

    <!-- ═══════════ MAIN ═══════════ -->
    <div class="main">

        <!-- TOPBAR -->
        <header class="topbar">
            <div class="topbar-title">
                <h2 id="topbar-heading">Student Records</h2>
                <p id="topbar-sub">View and manage all enrolled students</p>
            </div>
            <div class="topbar-right">
                <span class="badge-role">
                    <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    Registrar
                </span>
                <div class="avatar"><?= $initials ?></div>
                <span class="topbar-name"><?= $registrar_name ?></span>
            </div>
        </header>

        <!-- CONTENT -->
        <main class="content">

            <!-- ── STUDENTS TAB ── -->
            <div id="students-tab" class="tab-content active">
                <div class="page-header">
                    <div>
                        <h3>All Students</h3>
                        <p>Complete list of enrolled students across all programs</p>
                    </div>
                </div>
                <div id="students-content">
                    <div class="spinner">
                        <div class="spin"></div> Loading student records…
                    </div>
                </div>
            </div>

            <!-- ── TOR TAB ── -->
            <div id="tor-tab" class="tab-content">
                <div class="page-header">
                    <div>
                        <h3>Transcript of Records</h3>
                        <p>Search and generate official academic transcripts</p>
                    </div>
                </div>
                <div class="search-bar">
                    <input type="text" id="student_search" placeholder="Student ID or full name…"
                        onkeydown="if(event.key==='Enter') searchStudentForTOR()">
                    <button class="btn-search" onclick="searchStudentForTOR()">Search</button>
                </div>
                <div id="tor-content">
                    <div class="empty-state">
                        <div class="empty-icon">
                            <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#aab0c5"
                                stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0121 9.414V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <p>Enter a student name or ID to pull up their transcript.</p>
                    </div>
                </div>
            </div>

            <!-- ── EDIT TAB ── -->
            <div id="edit-tab" class="tab-content">
                <div class="page-header">
                    <div>
                        <h3>Edit Student Information</h3>
                        <p>Search for a student to update their personal or academic details</p>
                    </div>
                </div>
                <div class="search-bar">
                    <input type="text" id="edit_search" placeholder="Student ID or full name…"
                        onkeydown="if(event.key==='Enter') searchStudentForEdit()">
                    <button class="btn-search" onclick="searchStudentForEdit()">Search</button>
                </div>
                <div id="edit-content">
                    <div class="empty-state">
                        <div class="empty-icon">
                            <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#aab0c5"
                                stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                        </div>
                        <p>Search for a student above to begin editing their information.</p>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const tabs = {
            students: { heading: 'Student Records', sub: 'View and manage all enrolled students' },
            tor: { heading: 'Transcript of Records', sub: 'Search and generate official academic transcripts' },
            edit: { heading: 'Edit Student Information', sub: 'Search for a student to update their details' },
        };

        function showTab(tab) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.nav-link').forEach(el => el.classList.remove('active'));
            document.getElementById(tab + '-tab').classList.add('active');
            document.getElementById('nav-' + tab).classList.add('active');
            document.getElementById('topbar-heading').textContent = tabs[tab].heading;
            document.getElementById('topbar-sub').textContent = tabs[tab].sub;
            if (tab === 'students') loadAllStudents();
        }

        function loadAllStudents() {
            const el = document.getElementById('students-content');
            el.innerHTML = '<div class="spinner"><div class="spin"></div> Loading student records…</div>';
            fetch('ajax_registrar_students.php')
                .then(r => r.text())
                .then(html => el.innerHTML = html)
                .catch(() => el.innerHTML = '<p style="color:#e24b4a;font-size:14px;padding:16px 0;">Failed to load students. Please refresh.</p>');
        }

        function searchStudentForTOR() {
            const query = document.getElementById('student_search').value.trim();
            if (!query) return;
            const el = document.getElementById('tor-content');
            el.innerHTML = '<div class="spinner"><div class="spin"></div> Searching…</div>';
            fetch('ajax_registrar_tor.php?query=' + encodeURIComponent(query))
                .then(r => r.text())
                .then(html => {
                    el.innerHTML = html;
                    // innerHTML blocks <script> tags — this re-executes them manually
                    el.querySelectorAll('script').forEach(oldScript => {
                        const newScript = document.createElement('script');
                        newScript.textContent = oldScript.textContent;
                        document.body.appendChild(newScript);
                        document.body.removeChild(newScript);
                    });
                });
        }

        function searchStudentForEdit() {
            const query = document.getElementById('edit_search').value.trim();
            if (!query) return;
            const el = document.getElementById('edit-content');
            el.innerHTML = '<div class="spinner"><div class="spin"></div> Searching…</div>';
            fetch('ajax_registrar_edit_student.php?query=' + encodeURIComponent(query))
                .then(r => r.text())
                .then(html => el.innerHTML = html);
        }

        window.onload = () => showTab('students');
    </script>
</body>

</html>