<?php
require_once 'config.php';
$student_id = $_SESSION['linked_id'];

// Super simple query - no complex aliases
$subjects = $pdo->prepare("
    SELECT 
        subjects.subject_code, 
        subjects.DESC as subject_name, 
        course_subjects.subject_units,
        teacher_assignments.schedule_time,
        teacher_assignments.room,
        teachers.full_name as teacher_name,
        student_subject_loads.school_year,
        student_subject_loads.semester
    FROM student_subject_loads
    JOIN student_enrollments ON student_subject_loads.enrollment_id = student_enrollments.enrollment_id
    JOIN course_subjects ON student_subject_loads.course_subject_id = course_subjects.course_subject_id
    JOIN subjects ON course_subjects.subject_id = subjects.subject_id
    LEFT JOIN teacher_assignments ON teacher_assignments.subject_id = subjects.subject_id 
        AND teacher_assignments.school_year = student_subject_loads.school_year 
        AND teacher_assignments.semester = student_subject_loads.semester
    LEFT JOIN teachers ON teacher_assignments.teacher_id = teachers.teacher_id
    WHERE student_enrollments.student_id = ?
    ORDER BY student_subject_loads.school_year DESC, student_subject_loads.semester, subjects.subject_code
");
$subjects->execute([$student_id]);
$list = $subjects->fetchAll();

$total_units = 0;
foreach ($list as $row) {
    $total_units += (int) $row['subject_units'];
}
?>

<div class="row g-4">
    <?php if (empty($list)): ?>
        <div class="col-12">
            <div class="alert alert-info">No subjects enrolled yet.</div>
        </div>
    <?php else:
        foreach ($list as $row): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h5><?= htmlspecialchars($row['subject_code']) ?></h5>
                        <p class="text-muted"><?= htmlspecialchars($row['subject_name']) ?></p>
                        <ul class="list-unstyled small">
                            <li><strong>Units:</strong> <?= $row['subject_units'] ?></li>
                            <li><strong>Schedule:</strong> <?= htmlspecialchars($row['schedule_time'] ?? 'Not Set') ?></li>
                            <li><strong>Room:</strong> <?= htmlspecialchars($row['room'] ?? 'Not Set') ?></li>
                            <li><strong>Teacher:</strong> <?= htmlspecialchars($row['teacher_name'] ?? 'Not Assigned') ?></li>
                        </ul>
                    </div>
                    <div class="card-footer text-muted small">
                        <?= htmlspecialchars($row['school_year']) ?> • <?= htmlspecialchars($row['semester']) ?>
                    </div>
                </div>
            </div>
        <?php endforeach; endif; ?>
</div>

<div class="mt-4 p-3 bg-light rounded text-center">
    <strong>Total Units Enrolled: <?= $total_units ?></strong>
</div>