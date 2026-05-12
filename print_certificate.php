<?php
require 'config.php';
$enrollment_id = (int) $_GET['id'] ?? 0;

$stmt = $pdo->prepare("SELECT s.full_name, s.birthdate, c.course_name, se.enrollment_reference, se.enrollment_date 
    FROM student_enrollments se 
    JOIN students s ON se.student_id = s.student_id 
    JOIN courses c ON se.course_id = c.course_id 
    WHERE se.enrollment_id = ?");
$stmt->execute([$enrollment_id]);
$student = $stmt->fetch();

if (!$student)
    die("Record not found");
?>

<!DOCTYPE html>
<html>

<head>
    <title>Enrollment Certificate</title>
    <style>
        body {
            font-family: Arial;
            text-align: center;
            margin: 40px;
        }

        .certificate {
            border: 3px solid #003087;
            padding: 50px;
            max-width: 800px;
            margin: auto;
        }
    </style>
</head>

<body>
    <div class="certificate">
        <h1 style="color:#003087;">MIJARES COLLEGES</h1>
        <h3>OFFICIAL ENROLLMENT CERTIFICATE</h3>
        <hr>
        <p>This is to certify that</p>
        <h2>
            <?= htmlspecialchars($student['full_name']) ?>
        </h2>
        <p>has been officially enrolled in</p>
        <h4>
            <?= htmlspecialchars($student['course_name']) ?>
        </h4>
        <p>Enrollment Reference: <strong>
                <?= $student['enrollment_reference'] ?>
            </strong></p>
        <p>Date:
            <?= $student['enrollment_date'] ?>
        </p>
        <br>
        <p>___________________________<br>Registrar</p>
    </div>
    <script>window.print();</script>
</body>

</html>