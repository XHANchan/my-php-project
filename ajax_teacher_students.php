<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';

if (!isset($pdo)) {
    die("<div class='alert alert-danger'>Database connection error.</div>");
}

$teacher_id = $_SESSION['linked_id'] ?? 0;

if (!$teacher_id) {
    echo "<div class='alert alert-danger'>Session expired. Please <a href='login.php'>log in again</a>.</div>";
    exit;
}

$sy = trim($_GET['sy'] ?? '');
$sem = trim($_GET['sem'] ?? '');
$assignment_id = (int) ($_GET['assignment_id'] ?? 0);

$where = "WHERE ta.teacher_id = ?";
$params = [$teacher_id];
if ($sy !== '') {
    $where .= " AND ta.school_year = ?";
    $params[] = $sy;
}
if ($sem !== '') {
    $where .= " AND ta.semester = ?";
    $params[] = $sem;
}
if ($assignment_id > 0) {
    $where .= " AND ta.assignment_id = ?";
    $params[] = $assignment_id;
}

$stmt = $pdo->prepare("
    SELECT DISTINCT
           s.student_id, s.full_name, s.email,
           c.course_code, c.course_name,
           sub.subject_code, sub.DESC AS subject_name,
           ta.school_year, ta.semester,
           ta.assignment_id, ta.room, ta.schedule_time
    FROM teacher_assignments ta
    JOIN subjects sub
        ON ta.subject_id = sub.subject_id
    JOIN course_subjects cs
        ON cs.subject_id = ta.subject_id
    JOIN student_subject_loads sload
        ON  sload.course_subject_id = cs.course_subject_id
        AND sload.school_year       = ta.school_year
        AND sload.semester          = ta.semester
    JOIN student_enrollments se
        ON sload.enrollment_id = se.enrollment_id
    JOIN students s
        ON se.student_id = s.student_id
    JOIN courses c
        ON se.course_id = c.course_id
    $where
    ORDER BY sub.subject_code,
             SUBSTRING_INDEX(TRIM(s.full_name), ' ', -1),
             s.student_id
");
$stmt->execute($params);
$list = $stmt->fetchAll();

// Deduplicate in PHP: group by assignment+subject, then unique by student_id
$grouped = [];
foreach ($list as $row) {
    $key = $row['assignment_id'] . '|' . $row['subject_code'] . '|' . $row['subject_name'];
    $stuKey = $row['student_id'];
    $grouped[$key][$stuKey] = $row; // keyed by student_id — silently overwrites dupes
}
?>

<?php if (empty($grouped)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle me-1"></i>No students found for the selected filters.
    </div>
<?php else: ?>
    <?php
    $global_num = 0;
    foreach ($grouped as $key => $studentsMap):
        [, $subj_code, $subj_name] = explode('|', $key, 3);
        $students = array_values($studentsMap);
        $first = $students[0];
        ?>
        <div
            style="background:linear-gradient(90deg,#1a1a2e,#16213e);color:#fff;padding:7px 16px;border-radius:8px;font-weight:600;margin:18px 0 6px;font-size:.88rem;display:flex;align-items:center;gap:8px;">
            <i class="bi bi-book"></i>
            <span><?= htmlspecialchars($subj_code) ?> — <?= htmlspecialchars($subj_name) ?></span>
            <span class="ms-auto badge bg-white text-dark"><?= count($students) ?> student(s)</span>
            <span class="badge bg-white text-white bg-opacity-25" style="font-weight:400;font-size:.76rem">
                <?= htmlspecialchars($first['school_year']) ?> &bull; <?= htmlspecialchars($first['semester']) ?> Sem
            </span>
        </div>
        <div class="card mb-3">
            <div class="card-body p-0">
                <table class="table table-hover table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:40px">#</th>
                            <th>Last Name, First Name</th>
                            <th>Student ID (CN)</th>
                            <th>Course</th>
                            <th>Schedule</th>
                            <th>Room</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $num = 0;
                        foreach ($students as $stu):
                            $num++;
                            $global_num++;
                            $parts = explode(' ', trim($stu['full_name']));
                            $lastname = end($parts);
                            $firstname = implode(' ', array_slice($parts, 0, -1));
                            ?>
                            <tr>
                                <td class="text-muted"><?= $num ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($lastname) ?></strong>,
                                    <?= htmlspecialchars($firstname) ?>
                                </td>
                                <td>
                                    <span
                                        style="font-size:.78rem;background:#e9ecef;color:#495057;border-radius:6px;padding:2px 8px;font-weight:600">
                                        <?= htmlspecialchars($stu['student_id']) ?>
                                    </span>
                                </td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($stu['course_code']) ?></span></td>
                                <td class="small text-muted"><?= htmlspecialchars($stu['schedule_time'] ?? 'TBA') ?></td>
                                <td class="small text-muted"><?= htmlspecialchars($stu['room'] ?? 'TBA') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endforeach; ?>
    <div class="text-muted small mt-1">
        Total: <strong><?= $global_num ?></strong> student record(s) across
        <strong><?= count($grouped) ?></strong> subject(s).
    </div>
<?php endif; ?>