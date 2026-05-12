<?php
require 'config.php';

if ($_SESSION['role'] !== 'Dean')
    die("Access Denied");

$enrollment_id = (int) ($_GET['enrollment_id'] ?? 0);

$info = $pdo->prepare("
    SELECT s.full_name, c.course_code, c.course_name 
    FROM student_enrollments se 
    JOIN students s ON se.student_id = s.student_id 
    JOIN courses c ON se.course_id = c.course_id 
    WHERE se.enrollment_id = ?
");
$info->execute([$enrollment_id]);
$student = $info->fetch();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Loads - <?= htmlspecialchars($student['full_name'] ?? '') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light p-4">
    <div class="container">
        <h4>
            <?= htmlspecialchars($student['full_name'] ?? '') ?>
            (<?= htmlspecialchars($student['course_code'] ?? '') ?>)
        </h4>

        <table class="table table-bordered">
            <thead class="table-dark">
                <tr>
                    <th>Subject</th>
                    <th>Units</th>
                    <th>SY</th>
                    <th>Semester</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>

                <?php
                $loads = $pdo->prepare("
    SELECT DISTINCT
        cs.course_subject_id,
        s.subject_code,
        s.`DESC` as subject_name,
        cs.subject_units,
        sload.school_year,
        sload.semester,
        sload.load_id
    FROM student_subject_loads sload
    JOIN course_subjects cs ON sload.course_subject_id = cs.course_subject_id
    JOIN subjects s ON cs.subject_id = s.subject_id
    WHERE sload.enrollment_id = ?
    ORDER BY sload.school_year DESC, sload.semester, s.subject_code
");

                $loads->execute([$enrollment_id]);

                while ($row = $loads->fetch()):
                    ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($row['subject_code']) ?> -
                            <?= htmlspecialchars($row['subject_name']) ?>
                        </td>
                        <td><?= $row['subject_units'] ?></td>
                        <td><?= $row['school_year'] ?></td>
                        <td><?= $row['semester'] ?></td>
                        <td>
                            <a href="dean_students.php?remove_load=<?= $row['load_id'] ?>" class="btn btn-danger btn-sm"
                                onclick="return confirm('Remove this subject?')">
                                Remove
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>

            </tbody>
        </table>

        <a href="dean_students.php" class="btn btn-secondary">← Back to Students</a>
    </div>
</body>

</html>