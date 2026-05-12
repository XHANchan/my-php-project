<?php
require 'config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Records') {
    die("<div class='alert alert-danger text-center mt-5 p-5'>Access Denied. Records Office Only.</div>");
}

// Fetch Records Officer Info
$officer_name = 'Records Officer';
try {
    $stmt = $pdo->prepare("SELECT full_name FROM records_staff WHERE records_id = ?");
    $stmt->execute([$_SESSION['linked_id']]);
    $rec = $stmt->fetch();
    if ($rec)
        $officer_name = htmlspecialchars($rec['full_name']);
} catch (PDOException $e) { /* table may not exist yet */
}

// ── Fetch all students for sidebar list ────────────────────────────────────
try {
    $students = $pdo->query("
        SELECT s.student_id, s.full_name, s.profile_picture,
               c.course_code,
               se.status AS enroll_status,
               ssl.year_level
        FROM students s
        LEFT JOIN student_enrollments se  ON s.student_id = se.student_id
        LEFT JOIN courses c               ON se.course_id  = c.course_id
        LEFT JOIN student_subject_loads ssl ON se.enrollment_id = ssl.enrollment_id
        GROUP BY s.student_id
        ORDER BY s.full_name
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $students = [];
}

// ── Helper: initials ───────────────────────────────────────────────────────
function initials(string $name): string
{
    $parts = explode(' ', trim($name));
    $i = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1)
        $i .= strtoupper(substr(end($parts), 0, 1));
    return $i;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Records Dashboard - Penguin University</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: #f4f6fb;
            display: flex;
            min-height: 100vh;
        }

        /* ── Sidebar ── */
        .sidebar {
            width: 230px;
            flex-shrink: 0;
            background: #1a1a2e;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .sidebar-brand {
            padding: 20px 18px 14px;
            border-bottom: 0.5px solid rgba(255, 255, 255, 0.07);
        }

        .sidebar-brand h5 {
            color: #fff;
            font-weight: 700;
            font-size: 15px;
            margin: 0;
        }

        .sidebar-brand small {
            color: #7878aa;
            font-size: 11px;
        }

        .sidebar nav {
            padding: 10px;
            flex: 1;
        }

        .sidebar .nav-link {
            color: #9898bb;
            font-size: 13.5px;
            padding: 9px 12px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.15s;
            margin-bottom: 2px;
            text-decoration: none;
        }

        .sidebar .nav-link i {
            font-size: 15px;
            width: 18px;
        }

        .sidebar .nav-link:hover {
            background: #16213e;
            color: #fff;
        }

        .sidebar .nav-link.active {
            background: #16213e;
            color: #fff;
            font-weight: 500;
        }

        .sidebar-bottom {
            padding: 14px 10px;
            border-top: 0.5px solid rgba(255, 255, 255, 0.07);
        }

        .su {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 10px;
        }

        .su-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #2e3a5c;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #a0b4d6;
            font-size: 13px;
            font-weight: 600;
            flex-shrink: 0;
        }

        .su-name {
            font-size: 12.5px;
            color: #ccd;
            font-weight: 500;
            line-height: 1.2;
        }

        .su-role {
            font-size: 11px;
            color: #7878aa;
        }

        /* ── Main ── */
        .main {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .topbar {
            background: #fff;
            border-bottom: 0.5px solid #e2e8f0;
            padding: 14px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
        }

        .topbar-title {
            font-size: 16px;
            font-weight: 600;
            color: #1e2a3a;
        }

        .topbar-sub {
            font-size: 12px;
            color: #64748b;
        }

        .content {
            flex: 1;
            padding: 20px 24px;
            overflow-y: auto;
        }

        /* ── Student List ── */
        .student-list-wrap {
            background: #fff;
            border-radius: 14px;
            border: 0.5px solid #e2e8f0;
            overflow: hidden;
            height: 100%;
        }

        .list-search {
            padding: 12px 14px;
            border-bottom: 0.5px solid #e2e8f0;
        }

        .list-search input {
            width: 100%;
            padding: 7px 11px;
            border-radius: 8px;
            border: 0.5px solid #d1d9e0;
            font-size: 13px;
            background: #f8fafc;
            color: #1e2a3a;
        }

        .list-search input:focus {
            outline: none;
            border-color: #378add;
            background: #fff;
        }

        .student-item {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 10px 14px;
            border-bottom: 0.5px solid #f1f5f9;
            cursor: pointer;
            transition: background 0.12s;
        }

        .student-item:last-child {
            border-bottom: none;
        }

        .student-item:hover {
            background: #f8fafc;
        }

        .student-item.active {
            background: #eef4fc;
        }

        .si-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #B5D4F4;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #0C447C;
            font-weight: 600;
            font-size: 13px;
            flex-shrink: 0;
            overflow: hidden;
        }

        .si-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .si-name {
            font-size: 13px;
            font-weight: 500;
            color: #1e2a3a;
            line-height: 1.3;
        }

        .si-meta {
            font-size: 11px;
            color: #64748b;
        }

        /* ── Detail Panel ── */
        .detail-wrap {
            background: #fff;
            border-radius: 14px;
            border: 0.5px solid #e2e8f0;
            overflow: hidden;
            min-height: 520px;
        }

        .detail-empty {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 440px;
            color: #94a3b8;
            gap: 8px;
        }

        .detail-empty i {
            font-size: 44px;
        }

        /* Student header */
        .stu-header {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 16px 20px;
            border-bottom: 0.5px solid #e2e8f0;
            flex-wrap: wrap;
        }

        .stu-avatar-wrap {
            position: relative;
            flex-shrink: 0;
        }

        .stu-avatar {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: #B5D4F4;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #0C447C;
            font-weight: 600;
            font-size: 19px;
            overflow: hidden;
        }

        .stu-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .stu-cam-btn {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #fff;
            border: 0.5px solid #d1d9e0;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: #64748b;
            font-size: 11px;
            transition: all 0.15s;
        }

        .stu-cam-btn:hover {
            background: #f1f5f9;
        }

        .stu-info {
            flex: 1;
        }

        .stu-name-text {
            font-size: 15px;
            font-weight: 600;
            color: #1e2a3a;
        }

        .stu-meta-text {
            font-size: 12px;
            color: #64748b;
            margin-top: 2px;
        }

        .hdr-actions {
            display: flex;
            gap: 7px;
        }

        .btn-xs {
            padding: 5px 12px;
            border-radius: 7px;
            border: 0.5px solid #d1d9e0;
            background: transparent;
            font-size: 12px;
            cursor: pointer;
            color: #64748b;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: all 0.15s;
        }

        .btn-xs:hover {
            background: #f1f5f9;
        }

        .btn-xs-blue {
            background: #E6F1FB;
            color: #185FA5;
            border-color: #B5D4F4;
        }

        .btn-xs-blue:hover {
            background: #B5D4F4;
        }

        /* Detail tabs */
        .detail-tabs {
            display: flex;
            gap: 4px;
            padding: 10px 18px;
            border-bottom: 0.5px solid #e2e8f0;
            background: #fafbfc;
        }

        .d-tab {
            padding: 5px 14px;
            border-radius: 7px;
            border: 0.5px solid transparent;
            background: transparent;
            font-size: 12.5px;
            cursor: pointer;
            color: #64748b;
            font-weight: 500;
            transition: all 0.15s;
        }

        .d-tab.active {
            background: #fff;
            border-color: #d1d9e0;
            color: #1e2a3a;
        }

        .d-tab:hover:not(.active) {
            background: #f1f5f9;
        }

        /* TOR */
        .tor-wrap {
            padding: 14px 20px;
            overflow-x: auto;
        }

        .tor-sy-label {
            font-size: 11px;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 8px 0 4px;
            border-top: 0.5px solid #e2e8f0;
            margin-top: 10px;
        }

        .tor-sy-label:first-child {
            border-top: none;
            margin-top: 0;
        }

        table.tor-tbl {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        table.tor-tbl th {
            text-align: left;
            padding: 6px 8px;
            font-weight: 500;
            color: #64748b;
            font-size: 11.5px;
            border-bottom: 0.5px solid #e2e8f0;
        }

        table.tor-tbl td {
            padding: 7px 8px;
            border-bottom: 0.5px solid #f1f5f9;
            color: #1e2a3a;
        }

        table.tor-tbl tr:last-child td {
            border-bottom: none;
        }

        .g-pass {
            color: #185FA5;
            font-weight: 500;
        }

        .g-fail {
            color: #A32D2D;
            font-weight: 500;
        }

        .g-inc {
            color: #854F0B;
            font-weight: 500;
        }

        .rbadge {
            display: inline-block;
            padding: 2px 9px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 500;
        }

        .rb-passed {
            background: #EAF3DE;
            color: #3B6D11;
        }

        .rb-failed {
            background: #FCEBEB;
            color: #A32D2D;
        }

        .rb-inc {
            background: #FAEEDA;
            color: #854F0B;
        }

        .rb-drop {
            background: #f1f5f9;
            color: #64748b;
        }

        .tor-footer {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            padding: 12px 20px;
            border-top: 0.5px solid #e2e8f0;
            background: #fafbfc;
        }

        .btn-pdf {
            padding: 7px 16px;
            border-radius: 8px;
            border: 0.5px solid #B5D4F4;
            background: #E6F1FB;
            color: #185FA5;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-pdf:hover {
            background: #B5D4F4;
        }

        /* Edit */
        .edit-section {
            padding: 20px;
        }

        .edit-group {
            margin-bottom: 22px;
        }

        .edit-group-title {
            font-size: 11px;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .edit-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .edit-field {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .edit-field.full-col {
            grid-column: 1 / -1;
        }

        .edit-field label {
            font-size: 11.5px;
            color: #64748b;
        }

        .edit-field input,
        .edit-field select {
            padding: 7px 10px;
            border-radius: 8px;
            border: 0.5px solid #d1d9e0;
            font-size: 13px;
            background: #fff;
            color: #1e2a3a;
            width: 100%;
        }

        .edit-field input:focus,
        .edit-field select:focus {
            outline: none;
            border-color: #378add;
            box-shadow: 0 0 0 2.5px #E6F1FB;
        }

        /* Avatar change */
        .avatar-change {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 4px 0 8px;
        }

        .avatar-preview {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: #B5D4F4;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            font-weight: 600;
            color: #0C447C;
            overflow: hidden;
            flex-shrink: 0;
        }

        .avatar-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .btn-upload {
            padding: 7px 14px;
            border-radius: 8px;
            border: 0.5px solid #d1d9e0;
            background: #fff;
            font-size: 12.5px;
            cursor: pointer;
            color: #64748b;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-upload:hover {
            background: #f1f5f9;
        }

        /* Grade edit table */
        table.grade-tbl {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        table.grade-tbl th {
            text-align: left;
            padding: 6px 8px;
            font-size: 11.5px;
            color: #64748b;
            border-bottom: 0.5px solid #e2e8f0;
            font-weight: 500;
        }

        table.grade-tbl td {
            padding: 6px 8px;
            border-bottom: 0.5px solid #f1f5f9;
            color: #1e2a3a;
        }

        table.grade-tbl tr:last-child td {
            border-bottom: none;
        }

        table.grade-tbl input[type="text"],
        table.grade-tbl select {
            padding: 5px 8px;
            border: 0.5px solid #d1d9e0;
            border-radius: 7px;
            font-size: 12px;
            background: #fff;
            color: #1e2a3a;
        }

        table.grade-tbl input[type="text"] {
            width: 72px;
        }

        table.grade-tbl select {
            width: 115px;
        }

        .save-bar {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-top: 16px;
            padding-top: 14px;
            border-top: 0.5px solid #e2e8f0;
        }

        .btn-save {
            padding: 7px 20px;
            border-radius: 8px;
            background: #E6F1FB;
            color: #185FA5;
            border: 0.5px solid #B5D4F4;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .btn-save:hover {
            background: #B5D4F4;
        }

        .btn-cancel-sm {
            padding: 7px 14px;
            border-radius: 8px;
            background: transparent;
            color: #64748b;
            border: 0.5px solid #d1d9e0;
            font-size: 13px;
            cursor: pointer;
        }

        .btn-cancel-sm:hover {
            background: #f1f5f9;
        }

        /* Spinner */
        .spin-center {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 48px;
        }

        .spinner {
            width: 26px;
            height: 26px;
            border: 3px solid #e2e8f0;
            border-top-color: #378add;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* Toast */
        .toast-wrap {
            position: fixed;
            bottom: 22px;
            right: 22px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .toast-msg {
            background: #1e2a3a;
            color: #fff;
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
            animation: toastIn 0.22s ease;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.18);
        }

        @keyframes toastIn {
            from {
                opacity: 0;
                transform: translateY(8px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body>

    <!-- ── SIDEBAR ────────────────────────────────────────────── -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <h5>🐧 PENGUIN</h5>
            <small>UNIVERSITY</small>
        </div>
        <nav>
            <a href="dashboard.php" class="nav-link"><i class="bi bi-grid-3x3-gap"></i> Home</a>
            <a href="#" class="nav-link active"><i class="bi bi-folder2-open"></i> Records</a>
            <a href="logout.php" class="nav-link mt-4" style="color:#e57373;"><i class="bi bi-box-arrow-right"></i>
                Logout</a>
        </nav>
        <div class="sidebar-bottom">
            <div class="su">
                <div class="su-avatar"><?= initials($officer_name) ?></div>
                <div>
                    <div class="su-name"><?= $officer_name ?></div>
                    <div class="su-role">Records Officer</div>
                </div>
            </div>
        </div>
    </div>

    <!-- ── MAIN ───────────────────────────────────────────────── -->
    <div class="main">

        <div class="topbar">
            <div>
                <div class="topbar-title"><i class="bi bi-folder2-open"
                        style="color:#378add;margin-right:6px;"></i>Records Dashboard</div>
                <div class="topbar-sub">Manage student academic records, grades &amp; personal information</div>
            </div>
            <a href="logout.php" class="btn-xs" style="text-decoration:none;"><i class="bi bi-box-arrow-right"></i>
                Logout</a>
        </div>

        <div class="content">
            <div class="row g-3" style="align-items:flex-start;">

                <!-- Left: Student List -->
                <div class="col-lg-3 col-md-4">
                    <div class="student-list-wrap">
                        <div class="list-search">
                            <input type="text" id="listSearch" placeholder="🔍  Search students…"
                                oninput="filterList(this.value)">
                        </div>
                        <div id="studentList" style="overflow-y:auto;max-height:calc(100vh - 200px);">
                            <?php if (empty($students)): ?>
                                <div class="detail-empty" style="min-height:160px;font-size:13px;">
                                    <i class="bi bi-people" style="font-size:30px;"></i>No students found
                                </div>
                            <?php else: ?>
                                    <?php foreach ($students as $s):
                                        $ini = initials($s['full_name']);
                                        $meta = implode(' · ', array_filter([
                                            $s['course_code'] ?? null,
                                            $s['enroll_status'] ?? null
                                        ]));
                                        ?>
                                            <div class="student-item"
                                                 data-id="<?= $s['student_id'] ?>"
                                                 data-name="<?= htmlspecialchars(strtolower($s['full_name'])) ?>"
                                                 onclick="loadStudent(<?= $s['student_id'] ?>, this)">
                                                <div class="si-avatar">
                                                    <?php if (!empty($s['profile_picture'])): ?>
                                                                <img src="<?= htmlspecialchars($s['profile_picture']) ?>" alt="">
                                                    <?php else: ?>
                                                                <?= $ini ?>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <div class="si-name"><?= htmlspecialchars($s['full_name']) ?></div>
                                                    <div class="si-meta"><?= htmlspecialchars($meta ?: '#' . $s['student_id']) ?></div>
                                                </div>
                                            </div>
                                    <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right: Detail -->
            <div class="col-lg-9 col-md-8">
                <div class="detail-wrap" id="detailWrap">

                    <!-- Empty state -->
                    <div class="detail-empty" id="detailEmpty">
                        <i class="bi bi-person-lines-fill"></i>
                        <div style="font-size:14px;font-weight:500;">No student selected</div>
                        <div style="font-size:12.5px;">Choose a student from the list to view their records.</div>
                    </div>

                    <!-- Loaded state -->
                    <div id="detailContent" style="display:none;">

                        <!-- Student header -->
                        <div class="stu-header">
                            <div class="stu-avatar-wrap">
                                <div class="stu-avatar" id="stuAvatar"></div>
                                <button class="stu-cam-btn" onclick="switchTab('edit')" title="Change picture">
                                    <i class="bi bi-camera"></i>
                                </button>
                            </div>
                            <div class="stu-info">
                                <div class="stu-name-text" id="stuHeaderName">—</div>
                                <div class="stu-meta-text" id="stuHeaderMeta">—</div>
                            </div>
                            <div class="hdr-actions">
                                <button class="btn-xs btn-xs-blue" onclick="switchTab('tor')">
                                    <i class="bi bi-file-earmark-text"></i> View TOR
                                </button>
                                <button class="btn-xs" onclick="switchTab('edit')">
                                    <i class="bi bi-pencil"></i> Edit
                                </button>
                            </div>
                        </div>

                        <!-- Tabs -->
                        <div class="detail-tabs">
                            <button class="d-tab active" id="tab-tor" onclick="switchTab('tor')">
                                <i class="bi bi-file-earmark-text" style="font-size:12px;margin-right:4px;"></i>Transcript of Records
                            </button>
                            <button class="d-tab" id="tab-edit" onclick="switchTab('edit')">
                                <i class="bi bi-pencil-square" style="font-size:12px;margin-right:4px;"></i>Edit Info
                            </button>
                        </div>

                        <!-- TOR Panel -->
                        <div id="panel-tor">
                            <div id="torContent" class="tor-wrap">
                                <div class="spin-center"><div class="spinner"></div></div>
                            </div>
                            <div class="tor-footer">
                                <button class="btn-pdf" onclick="printTOR()">
                                    <i class="bi bi-printer"></i> Print TOR (PDF) ↗
                                </button>
                            </div>
                        </div>

                        <!-- Edit Panel -->
                        <div id="panel-edit" style="display:none;">
                            <div class="edit-section">

                                <!-- Profile picture -->
                                <div class="edit-group">
                                    <div class="edit-group-title"><i class="bi bi-camera"></i> Profile Picture</div>
                                    <div class="avatar-change">
                                        <div class="avatar-preview" id="editAvatar"></div>
                                        <div>
                                            <label class="btn-upload">
                                                <i class="bi bi-upload"></i> Upload new photo
                                                <input type="file" id="avatarInput" accept="image/jpeg,image/png"
                                                       style="display:none;" onchange="previewAvatar(this)">
                                            </label>
                                            <div style="font-size:11.5px;color:#94a3b8;margin-top:5px;">JPG or PNG · max 2 MB</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Personal information -->
                                <div class="edit-group">
                                    <div class="edit-group-title"><i class="bi bi-person"></i> Personal Information</div>
                                    <div class="edit-grid">
                                        <div class="edit-field">
                                            <label>Last Name</label>
                                            <input type="text" id="ef_last">
                                        </div>
                                        <div class="edit-field">
                                            <label>First Name</label>
                                            <input type="text" id="ef_first">
                                        </div>
                                        <div class="edit-field">
                                            <label>Middle Name</label>
                                            <input type="text" id="ef_middle">
                                        </div>
                                        <div class="edit-field">
                                            <label>Birthdate</label>
                                            <input type="date" id="ef_birthdate">
                                        </div>
                                        <div class="edit-field full-col">
                                            <label>Address</label>
                                            <input type="text" id="ef_address">
                                        </div>
                                    </div>
                                </div>

                                <!-- Grades & Remarks -->
                                <div class="edit-group">
                                    <div class="edit-group-title"><i class="bi bi-clipboard-data"></i> Edit Grades &amp; Remarks</div>
                                    <div style="overflow-x:auto;">
                                        <table class="grade-tbl">
                                            <thead>
                                                <tr>
                                                    <th>Subject Code</th>
                                                    <th>Descriptive Title</th>
                                                    <th>SY / Sem</th>
                                                    <th>Prelim</th>
                                                    <th>Midterm</th>
                                                    <th>Final</th>
                                                    <th>Remarks</th>
                                                </tr>
                                            </thead>
                                            <tbody id="gradeEditBody">
                                                <tr><td colspan="7" style="text-align:center;color:#94a3b8;padding:22px;">
                                                    Select a student to load grades.
                                                </td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div class="save-bar">
                                    <button class="btn-cancel-sm" onclick="switchTab('tor')">Cancel</button>
                                    <button class="btn-save" onclick="saveChanges()">
                                        <i class="bi bi-check-lg"></i> Save Changes
                                    </button>
                                </div>
                            </div>
                        </div><!-- /panel-edit -->

                    </div><!-- /detailContent -->
                </div><!-- /detail-wrap -->
            </div>

        </div>
    </div>
</div>

<!-- Toast container -->
<div class="toast-wrap" id="toastWrap"></div>

<script>
let currentStudentId = null;

// ── Toast ─────────────────────────────────────────────────────────────────
function toast(msg, icon = 'bi-check-circle-fill') {
    const wrap = document.getElementById('toastWrap');
    const el = document.createElement('div');
    el.className = 'toast-msg';
    el.innerHTML = `<i class="bi ${icon}" style="font-size:14px;"></i>${msg}`;
    wrap.appendChild(el);
    setTimeout(() => el.remove(), 3000);
}

// ── Filter student list ───────────────────────────────────────────────────
function filterList(q) {
    q = q.toLowerCase();
    document.querySelectorAll('.student-item').forEach(el => {
        el.style.display = el.dataset.name.includes(q) ? '' : 'none';
    });
}

// ── Tab switching ─────────────────────────────────────────────────────────
function switchTab(name) {
    ['tor','edit'].forEach(t => {
        document.getElementById('panel-' + t).style.display = (t === name ? 'block' : 'none');
        const tb = document.getElementById('tab-' + t);
        if (tb) tb.classList.toggle('active', t === name);
    });
}

// ── Load student ──────────────────────────────────────────────────────────
function loadStudent(id, el) {
    currentStudentId = id;
    document.querySelectorAll('.student-item').forEach(e => e.classList.remove('active'));
    el.classList.add('active');

    document.getElementById('detailEmpty').style.display = 'none';
    document.getElementById('detailContent').style.display = 'block';
    document.getElementById('torContent').innerHTML = '<div class="spin-center"><div class="spinner"></div></div>';
    switchTab('tor');

    // Load TOR (all SY/Sem regardless of year)
    fetch('ajax_registrar_tor.php?query=' + id)
        .then(r => r.text())
        .then(html => renderTOR(id, html))
        .catch(() => {
            document.getElementById('torContent').innerHTML =
                '<div style="padding:24px;color:#A32D2D;">Failed to load transcript.</div>';
        });

    // Load personal info + grades for edit tab
    fetch('ajax_registrar_edit_student.php?query=' + id)
        .then(r => r.text())
        .then(html => parseEditInfo(html))
        .catch(() => {});

    // Load grades for edit table
    loadGradesForEdit(id);
}

// ── Render TOR ────────────────────────────────────────────────────────────
function renderTOR(id, html) {
    const tmp = document.createElement('div');
    tmp.innerHTML = html;

    // Extract student name & course from existing TOR card
    const nameEl   = tmp.querySelector('.card-header h5');
    const courseEl = tmp.querySelector('.card-body > p');
    const fullName = nameEl ? nameEl.textContent.replace('Transcript of Records -','').trim() : 'Student #' + id;
    const courseTxt = courseEl ? courseEl.textContent.trim() : '';

    updateHeader(fullName, courseTxt);

    // Build styled TOR table from existing ajax output
    const rows = tmp.querySelectorAll('table tbody tr');
    if (!rows.length) {
        document.getElementById('torContent').innerHTML =
            '<div style="padding:24px;color:#94a3b8;text-align:center;">No grades recorded yet.</div>';
        return;
    }

    let out = `<table class="tor-tbl">
        <thead><tr>
            <th>Subject Code</th><th>Descriptive Title</th><th>Units</th>
            <th>Prelim</th><th>Midterm</th><th>Final Exam</th>
            <th>Final Grade</th><th>Remarks</th>
        </tr></thead><tbody>`;

    rows.forEach(tr => {
        const c = tr.querySelectorAll('td');
        if (!c.length) return;
        const code  = c[0]?.innerText.trim() || '';
        const desc  = c[1]?.innerText.trim() || '';
        const units = c[2]?.innerText.trim() || '';
        const pre   = c[3]?.innerText.trim() || '-';
        const mid   = c[4]?.innerText.trim() || '-';
        const fin   = c[5]?.innerText.trim() || '-';
        const fg    = c[6]?.innerText.trim() || 'N/A';

        const fgNum = parseFloat(fg);
        let gClass = 'g-inc', rbClass = 'rb-inc', rbLabel = 'Incomplete';
        if (!isNaN(fgNum)) {
            if (fgNum <= 3.00) { gClass = 'g-pass'; rbClass = 'rb-passed'; rbLabel = 'Passed'; }
            else               { gClass = 'g-fail'; rbClass = 'rb-failed'; rbLabel = 'Failed'; }
        }

        out += `<tr>
            <td>${code}</td><td>${desc}</td><td>${units}</td>
            <td>${pre}</td><td>${mid}</td><td>${fin}</td>
            <td class="${gClass}">${fg}</td>
            <td><span class="rbadge ${rbClass}">${rbLabel}</span></td>
        </tr>`;
    });

    out += '</tbody></table>';
    document.getElementById('torContent').innerHTML = out;
}

// ── Update student header ─────────────────────────────────────────────────
function updateHeader(fullName, meta) {
    document.getElementById('stuHeaderName').textContent = fullName;
    document.getElementById('stuHeaderMeta').textContent = meta || '';

    const parts = fullName.trim().split(' ').filter(Boolean);
    const ini = ((parts[0]?.[0] || '') + (parts[parts.length-1]?.[0] || '')).toUpperCase();

    ['stuAvatar','editAvatar'].forEach(eid => {
        const el = document.getElementById(eid);
        if (el) el.textContent = ini;
    });
}

// ── Parse Edit info from registrar HTML ───────────────────────────────────
function parseEditInfo(html) {
    const tmp = document.createElement('div');
    tmp.innerHTML = html;
    const v = n => tmp.querySelector(`input[name="${n}"]`)?.value || '';

    const fullName = v('full_name');
    if (fullName) {
        // Split into first / last
        const parts = fullName.trim().split(' ');
        document.getElementById('ef_first').value  = parts[0] || '';
        document.getElementById('ef_last').value   = parts[parts.length - 1] || '';
        document.getElementById('ef_middle').value = parts.length > 2 ? parts.slice(1,-1).join(' ') : '';
    }
    document.getElementById('ef_birthdate').value = v('birthdate');

    // Build address from components
    const addr = [v('city'), v('province'), v('region')].filter(Boolean).join(', ');
    document.getElementById('ef_address').value = addr;
}

// ── Load grades for edit table ────────────────────────────────────────────
function loadGradesForEdit(id) {
    document.getElementById('gradeEditBody').innerHTML =
        '<tr><td colspan="7" style="text-align:center;padding:18px;"><div class="spinner" style="margin:auto;"></div></td></tr>';

    // Reuse TOR ajax to get grade data
    fetch('ajax_registrar_tor.php?query=' + id)
        .then(r => r.text())
        .then(html => buildGradeEditTable(html))
        .catch(() => {
            document.getElementById('gradeEditBody').innerHTML =
                '<tr><td colspan="7" style="text-align:center;color:#94a3b8;padding:18px;">Could not load grades.</td></tr>';
        });
}

function buildGradeEditTable(html) {
    const tmp = document.createElement('div');
    tmp.innerHTML = html;
    const rows = tmp.querySelectorAll('table tbody tr');
    const remarks = ['Passed','Failed','Incomplete','Dropped'];

    if (!rows.length) {
        document.getElementById('gradeEditBody').innerHTML =
            '<tr><td colspan="7" style="text-align:center;color:#94a3b8;padding:18px;">No grade records found.</td></tr>';
        return;
    }

    let out = '';
    rows.forEach((tr, i) => {
        const c = tr.querySelectorAll('td');
        if (!c.length) return;
        const code  = c[0]?.innerText.trim() || '';
        const desc  = c[1]?.innerText.trim() || '';
        const pre   = c[3]?.innerText.trim() || '';
        const mid   = c[4]?.innerText.trim() || '';
        const fin   = c[5]?.innerText.trim() || '';
        const fg    = c[6]?.innerText.trim() || '';

        // Auto-detect remark
        const fgNum = parseFloat(fg);
        let detectedRemark = 'Incomplete';
        if (!isNaN(fgNum)) { detectedRemark = fgNum <= 3.00 ? 'Passed' : 'Failed'; }

        const opts = remarks.map(r =>
            `<option value="${r}" ${r === detectedRemark ? 'selected' : ''}>${r}</option>`
        ).join('');

        out += `<tr>
            <td>${code}</td>
            <td style="max-width:180px;">${desc}</td>
            <td>—</td>
            <td><input type="text" name="prelim[${i}]"  value="${pre}" data-row="${i}"></td>
            <td><input type="text" name="midterm[${i}]" value="${mid}"></td>
            <td><input type="text" name="final[${i}]"   value="${fin}"></td>
            <td><select name="remarks[${i}]">${opts}</select></td>
        </tr>`;
    });

    document.getElementById('gradeEditBody').innerHTML = out;
}

// ── Avatar preview ────────────────────────────────────────────────────────
function previewAvatar(input) {
    if (!input.files?.[0]) return;
    if (input.files[0].size > 2 * 1024 * 1024) {
        toast('File too large (max 2 MB).', 'bi-exclamation-triangle-fill'); return;
    }
    const url = URL.createObjectURL(input.files[0]);
    ['stuAvatar','editAvatar'].forEach(eid => {
        const el = document.getElementById(eid);
        if (el) el.innerHTML = `<img src="${url}" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">`;
    });
}

// ── Print TOR ─────────────────────────────────────────────────────────────
function printTOR() {
    if (!currentStudentId) return;
    window.open('print_transcript.php?student_id=' + currentStudentId, '_blank');
}

// ── Save changes ──────────────────────────────────────────────────────────
function saveChanges() {
    if (!currentStudentId) { toast('No student selected.', 'bi-exclamation-triangle-fill'); return; }

    // Collect grade edits
    const grades = [];
    document.querySelectorAll('#gradeEditBody tr').forEach((tr, i) => {
        const cells = tr.querySelectorAll('td');
        if (!cells.length) return;
        grades.push({
            subject_code:  cells[0]?.textContent.trim(),
            prelim_grade:  tr.querySelector(`input[name="prelim[${i}]"]`)?.value || '',
            midterm_grade: tr.querySelector(`input[name="midterm[${i}]"]`)?.value || '',
            final_grade:   tr.querySelector(`input[name="final[${i}]"]`)?.value || '',
            remarks:       tr.querySelector(`select[name="remarks[${i}]"]`)?.value || ''
        });
    });

    const payload = {
        student_id:  currentStudentId,
        first_name:  document.getElementById('ef_first').value.trim(),
        last_name:   document.getElementById('ef_last').value.trim(),
        middle_name: document.getElementById('ef_middle').value.trim(),
        birthdate:   document.getElementById('ef_birthdate').value,
        address:     document.getElementById('ef_address').value.trim(),
        grades
    };

    fetch('ajax_records_save.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            toast('Changes saved successfully.');
            const fn = [payload.first_name, payload.middle_name, payload.last_name].filter(Boolean).join(' ');
            updateHeader(fn, document.getElementById('stuHeaderMeta').textContent);
            // Refresh TOR
            switchTab('tor');
            fetch('ajax_registrar_tor.php?query=' + currentStudentId)
                .then(r => r.text())
                .then(html => renderTOR(currentStudentId, html));
        } else {
            toast(res.message || 'Save failed.', 'bi-exclamation-triangle-fill');
        }
    })
    .catch(() => toast('Server error. Please try again.', 'bi-exclamation-triangle-fill'));
}
</script>
</body>
</html>