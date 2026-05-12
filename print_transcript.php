<?php
require 'config.php';

/* ====================== SECURITY CHECK ====================== */
if (!isset($_SESSION['linked_id'])) {
    die("Please login first.");
}

$student_id = (int) ($_GET['student_id'] ?? 0);

/* ====================== FETCH STUDENT INFO ====================== */
$stmt = $pdo->prepare("
    SELECT student_id, full_name, profile_picture 
    FROM students 
    WHERE student_id = ?
");
$stmt->execute([$student_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    die("Student not found");
}

/* ====================== DEFAULT INITIALS ====================== */
$initials = '';
$name_parts = explode(' ', trim($student['full_name']));
foreach ($name_parts as $part) {
    if (!empty($part[0])) {
        $initials .= strtoupper($part[0]);
    }
}
$initials = substr($initials, 0, 2);

/* ====================== FETCH GRADES ====================== */
$grades = $pdo->prepare("
    SELECT
        subj.subject_code,
        subj.`DESC` AS subject_name,
        cs.subject_units,
        g.prelim_grade,
        g.midterm_grade,
        g.final_grade
    FROM student_grades g
    JOIN student_subject_loads sload ON g.load_id = sload.load_id
    JOIN course_subjects cs ON sload.course_subject_id = cs.course_subject_id
    JOIN subjects subj ON cs.subject_id = subj.subject_id
    WHERE sload.enrollment_id IN (
        SELECT enrollment_id FROM student_enrollments WHERE student_id = ?
    )
    ORDER BY subj.subject_code
");
$grades->execute([$student_id]);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Academic Transcript - Penguin University</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f1f5f9;
            font-family: Arial, sans-serif;
            color: #1e293b;
            padding: 30px;
        }

        .transcript-container {
            max-width: 1200px;
            margin: auto;
            background: white;
            border-radius: 16px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .header-section {
            background: linear-gradient(135deg, #1e40af, #2563eb);
            color: white;
            padding: 35px;
        }

        .back-btn {
            display: inline-block;
            margin-bottom: 20px;
            background: white;
            color: #1e40af;
            padding: 8px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
        }

        .university-title {
            font-size: 34px;
            font-weight: bold;
            margin: 0;
        }

        .subtitle {
            font-size: 20px;
            margin-top: 8px;
        }

        .student-profile {
            display: flex;
            align-items: center;
            gap: 25px;
            background: white;
            margin: -40px 30px 30px;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
            position: relative;
        }

        .profile-wrapper {
            position: relative;
        }

        .profile-image,
        .profile-initials {
            width: 110px;
            height: 110px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid #dbeafe;
        }

        .profile-initials {
            background: #93c5fd;
            color: #1e3a8a;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            font-weight: bold;
        }

        .student-details h2 {
            margin: 0;
            font-size: 30px;
            font-weight: bold;
            color: #111827;
        }

        .student-meta {
            margin-top: 10px;
            color: #475569;
            font-size: 16px;
        }

        .upload-form {
            margin-top: 15px;
        }

        .table-container {
            padding: 0 30px 30px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead th {
            background: #1e40af;
            color: white;
            padding: 14px;
            font-size: 15px;
        }

        tbody td {
            padding: 14px;
            border-bottom: 1px solid #e2e8f0;
        }

        .footer {
            text-align: center;
            padding: 25px;
            color: #64748b;
            font-size: 14px;
        }

        @media print {

            .back-btn,
            .upload-form {
                display: none;
            }

            body {
                background: white;
                padding: 0;
            }
        }

        /* PRINT BUTTON */
        .print-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: #1e40af;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            z-index: 100;
        }
    </style>
</head>

<body>
    <div class="transcript-container">
        <!-- HEADER -->
        <div class="header-section">
            <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
            <h1 class="university-title">PENGUIN UNIVERSITY</h1>
            <div class="subtitle">Official Academic Transcript</div>
        </div>

        <!-- PROFILE SECTION -->
        <div class="student-profile">
            <div class="profile-wrapper">
                <?php if (!empty($student['profile_picture']) && file_exists($student['profile_picture'])): ?>
                    <img src="<?= htmlspecialchars($student['profile_picture']) ?>" class="profile-image"
                        alt="Student Profile">
                <?php else: ?>
                    <div class="profile-initials">
                        <?= htmlspecialchars($initials) ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="student-details">
                <h2>
                    <?= htmlspecialchars($student['full_name']) ?>
                </h2>
                <div class="student-meta">
                    <span><strong>Student ID:</strong>
                        <?= str_pad($student['student_id'], 6, '0', STR_PAD_LEFT) ?>
                    </span>
                </div>
                <!-- PHOTO UPLOAD -->
                <form action="update_student_photo.php" method="POST" enctype="multipart/form-data"
                    class="upload-form mt-3">
                    <input type="hidden" name="student_id" value="<?= $student['student_id'] ?>">
                    <input type="file" name="profile_picture" accept="image/jpeg,image/png" required>
                    <button type="submit" class="btn btn-primary btn-sm mt-2">Upload / Change Photo</button>
                </form>
            </div>
        </div>

        <!-- GRADES TABLE -->
        <div class="table-container">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Subject Code</th>
                        <th>Descriptive Title</th>
                        <th>Units</th>
                        <th>Prelim</th>
                        <th>Midterm</th>
                        <th>Final Exam</th>
                        <th>Final Grade</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $has_records = false;
                    while ($row = $grades->fetch(PDO::FETCH_ASSOC)):
                        $has_records = true;
                        $computed_final = ($row['prelim_grade'] !== null && $row['midterm_grade'] !== null && $row['final_grade'] !== null)
                            ? round(($row['prelim_grade'] + $row['midterm_grade'] + $row['final_grade']) / 3, 2)
                            : 'N/A';
                        $remarks = ($computed_final !== 'N/A' && $computed_final >= 75) ? 'Passed' : 'Incomplete';
                        ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($row['subject_code']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($row['subject_name']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($row['subject_units']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($row['prelim_grade'] ?? '-') ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($row['midterm_grade'] ?? '-') ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($row['final_grade'] ?? '-') ?>
                            </td>
                            <td><strong>
                                    <?= $computed_final ?>
                                </strong></td>
                            <td>
                                <?= $remarks ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                    <?php if (!$has_records): ?>
                        <tr>
                            <td colspan="8" class="text-center p-5 text-muted">No grades recorded yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="footer">
            This is an official transcript generated on
            <?= date('F d, Y') ?>
        </div>
    </div>

    <!-- PRINT BUTTON - Lower Right -->
    <button onclick="window.print()" class="print-btn">
        🖨️ Print Transcript
    </button>
</body>

</html>