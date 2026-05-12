<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config.php';

// Extra safety check
if (!isset($pdo)) {
    echo "<div class='alert alert-danger'>Database connection error.</div>";
    exit;
}

$teacher_id = $_SESSION['linked_id'] ?? 0;

if (!$teacher_id) {
    echo "<div class='alert alert-danger'>Session expired. Please <a href='index.php'>log in again</a>.</div>";
    exit;
}

$sy = trim($_GET['sy'] ?? '');
$sem = trim($_GET['sem'] ?? '');

$where = "WHERE ta.teacher_id = ?";
$params = [$teacher_id];
if ($sy !== '') {
    $where .= " AND ta.school_year = ?";
    $params[] = $sy;
}
if ($sem !== '') {
    $where .= " AND ta.semester     = ?";
    $params[] = $sem;
}

$schedule = $pdo->prepare("
    SELECT ta.assignment_id, ta.school_year, ta.semester, ta.schedule_time, ta.room,
           s.subject_code, s.DESC AS subject_name, c.course_code, c.course_name,
           (
               SELECT COUNT(DISTINCT se2.student_id)
               FROM course_subjects cs2
               JOIN student_subject_loads sload2 ON sload2.course_subject_id = cs2.course_subject_id
               JOIN student_enrollments se2 ON sload2.enrollment_id = se2.enrollment_id
               WHERE cs2.subject_id = ta.subject_id
                 AND sload2.school_year = ta.school_year
                 AND sload2.semester   = ta.semester
           ) AS student_count
    FROM teacher_assignments ta
    JOIN subjects s ON ta.subject_id = s.subject_id
    LEFT JOIN courses c ON ta.course_id = c.course_id
    $where
    ORDER BY ta.school_year DESC, ta.semester, s.subject_code
");
$schedule->execute($params);
$rows = $schedule->fetchAll();
?>

<?php if (empty($rows)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle me-1"></i>No schedule found for the selected period.
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($rows as $row): ?>
            <div class="col-md-6 col-xl-4">
                <div class="card h-100" style="border-left:4px solid #0d6efd!important;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge bg-primary"><?= htmlspecialchars($row['subject_code']) ?></span>
                            <span class="badge bg-secondary"><?= htmlspecialchars($row['course_code'] ?? 'N/A') ?></span>
                        </div>
                        <h6 class="fw-bold mb-3"><?= htmlspecialchars($row['subject_name']) ?></h6>
                        <ul class="list-unstyled small text-muted mb-0">
                            <li class="mb-1">
                                <i class="bi bi-mortarboard me-1 text-primary"></i>
                                <?= htmlspecialchars($row['course_code'] ?? '') ?>
                                <?php if ($row['course_name']): ?> —
                                    <em><?= htmlspecialchars($row['course_name']) ?></em>
                                <?php endif; ?>
                            </li>
                            <li class="mb-1">
                                <i class="bi bi-clock me-1 text-warning"></i>
                                <?= htmlspecialchars($row['schedule_time'] ?? 'TBA') ?>
                            </li>
                            <li class="mb-1">
                                <i class="bi bi-door-open me-1 text-success"></i>
                                <?= htmlspecialchars($row['room'] ?? 'TBA') ?>
                            </li>
                            <li>
                                <i class="bi bi-people me-1 text-info"></i>
                                <?= (int) $row['student_count'] ?> student(s) enrolled
                            </li>
                        </ul>
                    </div>
                    <div class="card-footer bg-transparent d-flex justify-content-between align-items-center">
                        <small class="text-muted"><?= htmlspecialchars($row['school_year']) ?></small>
                        <span class="badge bg-light text-dark border">
                            <?= htmlspecialchars($row['semester']) ?> Sem
                        </span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="mt-3 text-muted small">
        Showing <strong><?= count($rows) ?></strong> subject(s)
        <?php if ($sy || $sem): ?>
            for <strong><?= htmlspecialchars($sy) ?></strong> —
            <strong><?= htmlspecialchars($sem) ?> Semester</strong>
        <?php endif; ?>
    </div>
<?php endif; ?>