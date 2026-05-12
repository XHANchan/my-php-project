<?php
require 'config.php';

if ($_SESSION['role'] !== 'Teacher') {
    die("Access Denied. Teacher only.");
}

$teacher_id = $_SESSION['linked_id'];

$stmt = $pdo->prepare("SELECT full_name, department FROM teachers WHERE teacher_id = ?");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch();
$teacher_name = $teacher ? htmlspecialchars($teacher['full_name']) : 'Teacher';
$teacher_dept = $teacher ? htmlspecialchars($teacher['department'] ?? '') : '';

// Get distinct SY/Sem for this teacher
$sy_stmt = $pdo->prepare("
    SELECT DISTINCT school_year, semester
    FROM teacher_assignments
    WHERE teacher_id = ?
    ORDER BY school_year DESC, semester ASC
");
$sy_stmt->execute([$teacher_id]);
$periods = $sy_stmt->fetchAll();
$latest = $periods[0] ?? ['school_year' => date('Y') . '-' . (date('Y') + 1), 'semester' => '1st'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard — Penguin University</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --navy: #1a1a2e;
            --navy-dark: #16213e;
            --accent: #0d6efd;
        }

        body {
            background: #f0f2f5;
            font-size: .93rem;
        }

        .sidebar {
            background: var(--navy);
            min-height: 100vh;
            width: 235px;
            min-width: 235px;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar .nav-link {
            color: #b0b0cc;
            padding: 11px 18px;
            border-radius: 8px;
            margin: 2px 8px;
            transition: all .2s;
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: var(--navy-dark);
            color: #fff;
        }

        .topbar {
            background: #fff;
            box-shadow: 0 1px 6px rgba(0, 0, 0, .08);
        }

        .tab-pane-custom {
            display: none;
        }

        .tab-pane-custom.active {
            display: block;
        }

        .section-header {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--navy);
            border-left: 4px solid var(--accent);
            padding-left: 10px;
        }

        .filter-bar {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .06);
        }

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .07);
        }

        .grade-input {
            width: 74px;
            text-align: center;
            font-size: .85rem;
            padding: 3px 6px;
        }

        .grade-input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 .2rem rgba(13, 110, 253, .18);
        }

        .remark-passed {
            color: #198754;
            font-weight: 700;
            font-size: .8rem;
        }

        .remark-failed {
            color: #dc3545;
            font-weight: 700;
            font-size: .8rem;
        }

        .remark-inc {
            color: #fd7e14;
            font-weight: 700;
            font-size: .8rem;
        }

        .remark-drop {
            color: #6c757d;
            font-weight: 700;
            font-size: .8rem;
        }

        .stat-card {
            border-radius: 14px;
            border: none;
        }

        .table th {
            font-size: .78rem;
            text-transform: uppercase;
            letter-spacing: .04em;
        }

        .table td {
            vertical-align: middle;
        }

        .subject-group-header {
            background: linear-gradient(90deg, var(--navy) 0%, var(--navy-dark) 100%);
            color: #fff;
            padding: 7px 16px;
            border-radius: 8px;
            font-weight: 600;
            margin: 18px 0 6px;
            font-size: .88rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .loading-spinner {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
            gap: 10px;
            color: #6c757d;
        }

        .toast-container {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 9999;
        }

        .cn-badge {
            font-size: .75rem;
            background: #e9ecef;
            color: #495057;
            border-radius: 6px;
            padding: 2px 7px;
            font-weight: 600;
        }
    </style>
</head>

<body>
    <div class="d-flex">

        <!-- SIDEBAR -->
        <div class="sidebar p-3 d-flex flex-column">
            <div class="mb-4 px-2">
                <h5 class="fw-bold text-white mb-0">🐧 PENGUIN</h5>
                <small class="text-secondary">UNIVERSITY</small>
            </div>
            <ul class="nav flex-column flex-grow-1">
                <li><a href="#" onclick="showTab('dashboard')" class="nav-link active" id="nav-dashboard">
                        <i class="bi bi-grid-3x3-gap"></i> Dashboard</a></li>
                <li><a href="#" onclick="showTab('schedule')" class="nav-link" id="nav-schedule">
                        <i class="bi bi-calendar3"></i> My Schedule</a></li>
                <li><a href="#" onclick="showTab('students')" class="nav-link" id="nav-students">
                        <i class="bi bi-people"></i> My Students</a></li>
                <li><a href="#" onclick="showTab('grades')" class="nav-link" id="nav-grades">
                        <i class="bi bi-clipboard-check"></i> Encode Grades</a></li>
                <a href="change_credentials.php" class="btn btn-outline-secondary">
                    <i class="bi bi-gear-fill"></i> Account Settings
                </a>
            </ul>
            <div class="mt-auto pt-3 border-top border-secondary">
                <?php if ($teacher_dept): ?>
                    <div class="px-2 mb-2 text-secondary small">
                        <i class="bi bi-building me-1"></i><?= $teacher_dept ?>
                    </div>
                <?php endif; ?>
                <a href="logout.php" class="btn btn-outline-danger btn-sm w-100">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>

        <!-- MAIN -->
        <div class="flex-grow-1 d-flex flex-column" style="min-width:0;">

            <!-- TOP BAR -->
            <div class="topbar py-3 px-4 d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0 fw-bold"><?= $teacher_name ?></h5>
                    <small class="text-muted">Teacher Portal — Penguin University</small>
                </div>
                <span class="badge bg-primary px-3 py-2"><?= date('F d, Y') ?></span>
            </div>

            <div class="p-4">

                <!-- TAB: DASHBOARD -->
                <div id="tab-dashboard" class="tab-pane-custom active">
                    <div class="section-header mb-4">Overview</div>
                    <?php
                    $cnt_subj = $pdo->prepare("SELECT COUNT(DISTINCT subject_id) FROM teacher_assignments WHERE teacher_id=?");
                    $cnt_subj->execute([$teacher_id]);

                    $cnt_stu = $pdo->prepare("
                    SELECT COUNT(DISTINCT se.student_id)
                    FROM teacher_assignments ta
                    JOIN course_subjects cs ON cs.subject_id=ta.subject_id
                    JOIN student_subject_loads sload ON sload.course_subject_id=cs.course_subject_id
                    JOIN student_enrollments se ON sload.enrollment_id=se.enrollment_id
                    WHERE ta.teacher_id=?
                ");
                    $cnt_stu->execute([$teacher_id]);

                    $cnt_graded = $pdo->prepare("
                    SELECT COUNT(DISTINCT g.load_id)
                    FROM teacher_assignments ta
                    JOIN course_subjects cs ON cs.subject_id=ta.subject_id
                    JOIN student_subject_loads sload ON sload.course_subject_id=cs.course_subject_id
                    JOIN student_grades g ON g.load_id=sload.load_id
                    WHERE ta.teacher_id=? AND (g.prelim_grade IS NOT NULL OR g.midterm_grade IS NOT NULL OR g.final_grade IS NOT NULL)
                ");
                    $cnt_graded->execute([$teacher_id]);
                    ?>
                    <div class="row g-3 mb-4">
                        <div class="col-sm-4">
                            <div class="card stat-card text-white" style="background:var(--navy)">
                                <div class="card-body text-center py-4">
                                    <div class="display-6 fw-bold"><?= $cnt_subj->fetchColumn() ?></div>
                                    <div class="small opacity-75 mt-1"><i class="bi bi-book me-1"></i>Subjects Assigned
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="card stat-card text-white bg-primary">
                                <div class="card-body text-center py-4">
                                    <div class="display-6 fw-bold"><?= $cnt_stu->fetchColumn() ?></div>
                                    <div class="small opacity-75 mt-1"><i class="bi bi-people me-1"></i>Total Students
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="card stat-card text-white bg-success">
                                <div class="card-body text-center py-4">
                                    <div class="display-6 fw-bold"><?= $cnt_graded->fetchColumn() ?></div>
                                    <div class="small opacity-75 mt-1"><i class="bi bi-clipboard-check me-1"></i>Grades
                                        Encoded</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header bg-white fw-semibold">
                            <i class="bi bi-calendar3 me-1"></i>
                            Latest Schedule &mdash; <?= htmlspecialchars($latest['school_year']) ?> &bull;
                            <?= htmlspecialchars($latest['semester']) ?> Semester
                        </div>
                        <div class="card-body p-0">
                            <?php
                            $prev = $pdo->prepare("
                            SELECT ta.*, s.subject_code, s.DESC as subject_name, c.course_code
                            FROM teacher_assignments ta
                            JOIN subjects s ON ta.subject_id=s.subject_id
                            LEFT JOIN courses c ON ta.course_id=c.course_id
                            WHERE ta.teacher_id=? AND ta.school_year=? AND ta.semester=?
                            ORDER BY s.subject_code
                        ");
                            $prev->execute([$teacher_id, $latest['school_year'], $latest['semester']]);
                            $prev_rows = $prev->fetchAll();
                            ?>
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Subject Code</th>
                                        <th>Description</th>
                                        <th>Course</th>
                                        <th>Schedule</th>
                                        <th>Room</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($prev_rows as $r): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($r['subject_code']) ?></strong></td>
                                            <td><?= htmlspecialchars($r['subject_name']) ?></td>
                                            <td><span
                                                    class="badge bg-secondary"><?= htmlspecialchars($r['course_code'] ?? 'N/A') ?></span>
                                            </td>
                                            <td><?= htmlspecialchars($r['schedule_time'] ?? 'TBA') ?></td>
                                            <td><?= htmlspecialchars($r['room'] ?? 'TBA') ?></td>
                                        </tr>
                                    <?php endforeach;
                                    if (empty($prev_rows)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-3">No schedule for this period.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- TAB: MY SCHEDULE -->
                <div id="tab-schedule" class="tab-pane-custom">
                    <div class="section-header mb-3">My Schedule</div>
                    <div class="filter-bar p-3 mb-4 d-flex flex-wrap gap-2 align-items-center">
                        <span class="text-muted small fw-semibold">SCHOOL YEAR:</span>
                        <select id="sched-sy" class="form-select form-select-sm" style="width:160px"
                            onchange="loadSchedule()">
                            <?php foreach ($periods as $p): ?>
                                <option value="<?= htmlspecialchars($p['school_year']) ?>">
                                    <?= htmlspecialchars($p['school_year']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="text-muted small fw-semibold ms-2">SEMESTER:</span>
                        <select id="sched-sem" class="form-select form-select-sm" style="width:160px"
                            onchange="loadSchedule()">
                            <option value="1st">1st Semester</option>
                            <option value="2nd">2nd Semester</option>
                            <option value="Summer">Summer</option>
                        </select>
                    </div>
                    <div id="schedule-content">
                        <div class="loading-spinner">
                            <div class="spinner-border spinner-border-sm"></div> Loading…
                        </div>
                    </div>
                </div>

                <!-- TAB: MY STUDENTS -->
                <div id="tab-students" class="tab-pane-custom">
                    <div class="section-header mb-3">My Students</div>
                    <div class="filter-bar p-3 mb-4 d-flex flex-wrap gap-2 align-items-center">
                        <span class="text-muted small fw-semibold">SCHOOL YEAR:</span>
                        <select id="stu-sy" class="form-select form-select-sm" style="width:160px"
                            onchange="onStudentFilterChange()">
                            <?php foreach ($periods as $p): ?>
                                <option value="<?= htmlspecialchars($p['school_year']) ?>">
                                    <?= htmlspecialchars($p['school_year']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="text-muted small fw-semibold ms-2">SEMESTER:</span>
                        <select id="stu-sem" class="form-select form-select-sm" style="width:160px"
                            onchange="onStudentFilterChange()">
                            <option value="1st">1st Semester</option>
                            <option value="2nd">2nd Semester</option>
                            <option value="Summer">Summer</option>
                        </select>
                        <span class="text-muted small fw-semibold ms-2">SUBJECT:</span>
                        <select id="stu-subject" class="form-select form-select-sm" style="width:240px"
                            onchange="loadStudents()">
                            <option value="">— All Subjects —</option>
                        </select>
                    </div>
                    <div id="students-content">
                        <div class="loading-spinner">
                            <div class="spinner-border spinner-border-sm"></div> Loading…
                        </div>
                    </div>
                </div>

                <!-- TAB: ENCODE GRADES -->
                <div id="tab-grades" class="tab-pane-custom">
                    <div class="section-header mb-3">Encode Grades</div>
                    <div class="filter-bar p-3 mb-4 d-flex flex-wrap gap-2 align-items-center">
                        <span class="text-muted small fw-semibold">SCHOOL YEAR:</span>
                        <select id="grade-sy" class="form-select form-select-sm" style="width:160px"
                            onchange="onGradeFilterChange()">
                            <?php foreach ($periods as $p): ?>
                                <option value="<?= htmlspecialchars($p['school_year']) ?>">
                                    <?= htmlspecialchars($p['school_year']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="text-muted small fw-semibold ms-2">SEMESTER:</span>
                        <select id="grade-sem" class="form-select form-select-sm" style="width:160px"
                            onchange="onGradeFilterChange()">
                            <option value="1st">1st Semester</option>
                            <option value="2nd">2nd Semester</option>
                            <option value="Summer">Summer</option>
                        </select>
                        <span class="text-muted small fw-semibold ms-2">SUBJECT:</span>
                        <select id="grade-subject" class="form-select form-select-sm" style="width:240px"
                            onchange="loadGrades()">
                            <option value="">— All Subjects —</option>
                        </select>
                    </div>
                    <div id="grades-content">
                        <div class="loading-spinner">
                            <div class="spinner-border spinner-border-sm"></div> Loading…
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- TOAST -->
    <div class="toast-container">
        <div id="saveToast" class="toast align-items-center text-white border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body fw-semibold" id="toastMsg">Saved!</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showTab(tab) {
            document.querySelectorAll('.tab-pane-custom').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.sidebar .nav-link').forEach(el => el.classList.remove('active'));
            document.getElementById('tab-' + tab).classList.add('active');
            document.getElementById('nav-' + tab).classList.add('active');
            if (tab === 'schedule') loadSchedule();
            if (tab === 'students') { populateSubjectFilter('stu'); loadStudents(); }
            if (tab === 'grades') { populateSubjectFilter('grade'); loadGrades(); }
        }

        function showToast(msg, color = 'success') {
            const el = document.getElementById('saveToast');
            el.className = `toast align-items-center text-white border-0 bg-${color}`;
            document.getElementById('toastMsg').textContent = msg;
            bootstrap.Toast.getOrCreateInstance(el, { delay: 2800 }).show();
        }

        function populateSubjectFilter(prefix, callback) {
            const sy = document.getElementById(prefix + '-sy')?.value || '';
            const sem = document.getElementById(prefix + '-sem')?.value || '';
            const sel = document.getElementById(prefix + '-subject');
            if (!sel) { if (callback) callback(); return; }
            fetch(`ajax_teacher_subjects.php?sy=${encodeURIComponent(sy)}&sem=${encodeURIComponent(sem)}`)
                .then(r => r.json())
                .then(data => {
                    sel.innerHTML = '<option value="">— All Subjects —</option>';
                    data.forEach(s => {
                        sel.innerHTML += `<option value="${s.assignment_id}">${s.subject_code} — ${s.subject_name}</option>`;
                    });
                    if (callback) callback();
                }).catch(() => { if (callback) callback(); });
        }

        function onStudentFilterChange() { populateSubjectFilter('stu', loadStudents); }
        function onGradeFilterChange() { populateSubjectFilter('grade', loadGrades); }

        function loadSchedule() {
            const sy = document.getElementById('sched-sy')?.value || '';
            const sem = document.getElementById('sched-sem')?.value || '';
            const el = document.getElementById('schedule-content');
            el.innerHTML = '<div class="loading-spinner"><div class="spinner-border spinner-border-sm"></div> Loading…</div>';
            fetch(`ajax_teacher_schedule.php?sy=${encodeURIComponent(sy)}&sem=${encodeURIComponent(sem)}`)
                .then(r => r.text()).then(h => el.innerHTML = h);
        }

        function loadStudents() {
            const sy = document.getElementById('stu-sy')?.value || '';
            const sem = document.getElementById('stu-sem')?.value || '';
            const subject = document.getElementById('stu-subject')?.value || '';
            const el = document.getElementById('students-content');
            el.innerHTML = '<div class="loading-spinner"><div class="spinner-border spinner-border-sm"></div> Loading…</div>';
            fetch(`ajax_teacher_students.php?sy=${encodeURIComponent(sy)}&sem=${encodeURIComponent(sem)}&assignment_id=${encodeURIComponent(subject)}`)
                .then(r => r.text()).then(h => el.innerHTML = h);
        }

        function loadGrades() {
            const sy = document.getElementById('grade-sy')?.value || '';
            const sem = document.getElementById('grade-sem')?.value || '';
            const subject = document.getElementById('grade-subject')?.value || '';
            const el = document.getElementById('grades-content');
            el.innerHTML = '<div class="loading-spinner"><div class="spinner-border spinner-border-sm"></div> Loading…</div>';
            fetch(`ajax_teacher_grades.php?sy=${encodeURIComponent(sy)}&sem=${encodeURIComponent(sem)}&assignment_id=${encodeURIComponent(subject)}`)
                .then(r => r.text()).then(h => el.innerHTML = h);
        }

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.save-grade');
            if (!btn) return;
            const loadId = btn.dataset.load;
            const row = btn.closest('tr');
            const prelim = row.querySelector('[data-type="prelim"]')?.value ?? '';
            const mid = row.querySelector('[data-type="midterm"]')?.value ?? '';
            const third = row.querySelector('[data-type="third"]')?.value ?? '';
            const final_g = row.querySelector('[data-type="final"]')?.value ?? '';

            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

            Promise.all([
                { type: 'prelim', value: prelim },
                { type: 'midterm', value: mid },
                { type: 'third', value: third },
                { type: 'final', value: final_g },
            ].map(item =>
                fetch('ajax_save_grade.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ load_id: loadId, type: item.type, value: item.value })
                }).then(r => r.json())
            )).then(results => {
                const allOk = results.every(r => r.status === 'success');
                if (allOk) { showToast('Grades saved successfully!', 'success'); updateRemarks(row); }
                else showToast('Save failed: ' + (results.find(r => r.status !== 'success')?.message || 'Unknown error'), 'danger');
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-check2"></i> Save';
            }).catch(err => {
                showToast('Request failed: ' + err.message, 'danger');
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-check2"></i> Save';
            });
        });

        document.addEventListener('input', function (e) {
            if (e.target.classList.contains('grade-input')) updateRemarks(e.target.closest('tr'));
        });

        function updateRemarks(row) {
            if (!row) return;
            const cell = row.querySelector('.remarks-cell');
            if (!cell) return;
            const vals = ['prelim', 'midterm', 'third', 'final']
                .map(t => parseFloat(row.querySelector(`[data-type="${t}"]`)?.value))
                .filter(v => !isNaN(v) && v > 0);
            if (!vals.length) { cell.innerHTML = '<span class="text-muted">—</span>'; return; }
            const avg = vals.reduce((a, b) => a + b, 0) / vals.length;
            cell.innerHTML = avg >= 75
                ? '<span class="remark-passed">PASSED</span>'
                : '<span class="remark-failed">FAILED</span>';
        }

        window.onload = () => {
            const latestSem = '<?= addslashes($latest['semester']) ?>';
            ['sched-sem', 'stu-sem', 'grade-sem'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.value = latestSem;
            });
            showTab('dashboard');
        };
    </script>
</body>

</html>