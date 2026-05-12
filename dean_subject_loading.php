<?php
require 'config.php';
if ($_SESSION['role'] !== 'Dean')
    die("Access Denied");

$student = null;
$loads = [];
$total_units = 0;

// ==================== DELETE SUBJECT LOAD ====================
if (isset($_POST['delete_load_id'])) {
    $load_id = (int) $_POST['delete_load_id'];
    $enrollment_id = (int) $_POST['enrollment_id'];

    $stmt = $pdo->prepare("DELETE FROM student_subject_loads WHERE load_id = ?");
    $stmt->execute([$load_id]);

    $search = $_POST['search'] ?? '';
    header("Location: dean_subject_loading.php?search=" . urlencode($search) . "&deleted=1");
    exit;
}

// ==================== SEARCH STUDENT ====================
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $query = trim($_GET['search']);

    $stmt = $pdo->prepare("
        SELECT s.student_id, s.full_name, s.email, se.enrollment_id, 
               c.course_code, c.course_name, se.enrollment_reference
        FROM students s
        LEFT JOIN student_enrollments se ON s.student_id = se.student_id
        LEFT JOIN courses c ON se.course_id = c.course_id
        WHERE s.student_id = ? OR s.full_name LIKE ? OR se.enrollment_reference = ?
        LIMIT 1
    ");
    $stmt->execute([$query, "%$query%", $query]);
    $student = $stmt->fetch();

    if ($student && $student['enrollment_id']) {
        $loadStmt = $pdo->prepare("
            SELECT ss.load_id, ss.school_year, ss.semester, ss.remarks,
                   cs.subject_units AS units,
                   sub.subject_code,
                   COALESCE(sub.`DESC`, sub.SUBJECT) AS description,
                   sub.TSTART, sub.TEND, sub.ROOM
            FROM student_subject_loads ss
            JOIN course_subjects cs ON ss.course_subject_id = cs.course_subject_id
            JOIN subjects sub ON cs.subject_id = sub.subject_id
            WHERE ss.enrollment_id = ?
            ORDER BY ss.school_year DESC, ss.semester
        ");
        $loadStmt->execute([$student['enrollment_id']]);
        $loads = $loadStmt->fetchAll();
        $total_units = array_sum(array_column($loads, 'units'));
    }
}

// ==================== ADD SUBJECT LOAD ====================
if (isset($_POST['add_load'])) {
    $enrollment_id = (int) $_POST['enrollment_id'];
    $subject_id = (int) $_POST['subject_id'];
    $school_year = $_POST['school_year'];
    $semester = $_POST['semester'];
    $remarks = $_POST['remarks'] ?? '';

    $cs = $pdo->prepare("SELECT course_subject_id FROM course_subjects WHERE subject_id = ? LIMIT 1");
    $cs->execute([$subject_id]);
    $row = $cs->fetch();

    if ($row) {
        $course_subject_id = $row['course_subject_id'];
    } else {
        $pdo->prepare("INSERT INTO course_subjects (course_id, subject_id, subject_units) VALUES (82, ?, 3)")
            ->execute([$subject_id]);
        $course_subject_id = $pdo->lastInsertId();
    }

    $pdo->prepare("INSERT INTO student_subject_loads 
        (enrollment_id, course_subject_id, school_year, semester, remarks) 
        VALUES (?, ?, ?, ?, ?)")
        ->execute([$enrollment_id, $course_subject_id, $school_year, $semester, $remarks]);

    header("Location: dean_subject_loading.php?search=" . urlencode($_GET['search'] ?? '') . "&success=1");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subject Loading - Dean</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .top-bar {
            background: #1a1a2e;
            color: white;
            padding: 12px 0;
        }

        table th {
            background: #1a1a2e;
            color: white;
        }
    </style>
</head>

<body class="bg-light">

    <div class="top-bar">
        <div class="container d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Manage Student Subject Loading</h4>
            <a href="dash_dean.php" class="btn btn-light">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <div class="container py-4">

        <form method="GET" class="row g-3 mb-4">
            <div class="col-md-9">
                <input type="text" name="search" class="form-control form-control-lg"
                    placeholder="Enter Student ID or Full Name" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
                    required autofocus>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary btn-lg w-100">🔍 Search Student</button>
            </div>
        </form>

        <?php if ($student): ?>
            <div class="card mb-4 border-primary">
                <div class="card-header bg-primary text-white">
                    <strong>Student:</strong> <?= htmlspecialchars($student['full_name']) ?>
                </div>
                <div class="card-body">
                    <p><strong>ID:</strong> <?= $student['student_id'] ?></p>
                    <p><strong>Course:</strong> <?= $student['course_code'] ?? 'N/A' ?> -
                        <?= htmlspecialchars($student['course_name'] ?? '') ?>
                    </p>
                    <p><strong>Total Units:</strong> <span class="badge bg-success fs-5"><?= $total_units ?> units</span>
                    </p>
                </div>
            </div>

            <?php if (isset($_GET['deleted'])): ?>
                <div class="alert alert-success">Subject load deleted successfully.</div>
            <?php endif; ?>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">Subject added successfully.</div>
            <?php endif; ?>

            <h5>Current Subject Loads</h5>
            <table class="table table-bordered table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>SY</th>
                        <th>Sem</th>
                        <th>Subject Code</th>
                        <th>Description</th>
                        <th>Units</th>
                        <th>Remarks</th>
                        <th>T-Start</th>
                        <th>T-End</th>
                        <th>Room</th>
                        <th>Prof</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($loads)): ?>
                        <tr>
                            <td colspan="11" class="text-center text-muted">No subjects loaded yet.</td>
                        </tr>
                    <?php else:
                        foreach ($loads as $l): ?>
                            <tr>
                                <td><?= htmlspecialchars($l['school_year']) ?></td>
                                <td><?= $l['semester'] ?></td>
                                <td><?= $l['subject_code'] ?></td>
                                <td><?= htmlspecialchars($l['description']) ?></td>
                                <td><strong><?= $l['units'] ?></strong></td>
                                <td><?= htmlspecialchars($l['remarks'] ?? '-') ?></td>
                                <td><?= $l['TSTART'] ?? '-' ?></td>
                                <td><?= $l['TEND'] ?? '-' ?></td>
                                <td><?= $l['ROOM'] ?? '-' ?></td>
                                <td><em>Not Assigned</em></td>
                                <td>
                                    <form method="POST" onsubmit="return confirm('Delete this subject load?')">
                                        <input type="hidden" name="delete_load_id" value="<?= $l['load_id'] ?>">
                                        <input type="hidden" name="enrollment_id" value="<?= $student['enrollment_id'] ?>">
                                        <input type="hidden" name="search" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <i class="bi bi-trash"></i> Remove
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                </tbody>
            </table>

            <!-- Add Form -->
            <h5 class="mt-5">Add New Subject Load</h5>
            <form method="POST" class="card p-4">
                <input type="hidden" name="enrollment_id" value="<?= $student['enrollment_id'] ?>">

                <div class="row g-3">
                    <div class="col-md-3">
                        <label>School Year</label>
                        <input type="text" name="school_year" class="form-control" value="2026-2027" required>
                    </div>
                    <div class="col-md-3">
                        <label>Semester</label>
                        <select name="semester" class="form-select" required>
                            <option value="1st">1st Semester</option>
                            <option value="2nd">2nd Semester</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label>Select Subject</label>
                        <select name="subject_id" class="form-select" required>
                            <option value="">-- Choose Subject --</option>
                            <?php
                            $subjects = $pdo->query("SELECT subject_id, subject_code, 
                                                       COALESCE(`DESC`, SUBJECT) as description, 
                                                       UNIT as subject_units, TSTART, TEND, ROOM 
                                                FROM subjects ORDER BY subject_code")->fetchAll();
                            foreach ($subjects as $s): ?>
                                <option value="<?= $s['subject_id'] ?>">
                                    <?= $s['subject_code'] ?> - <?= htmlspecialchars($s['description']) ?>
                                    (<?= $s['subject_units'] ?> units) |
                                    <?= $s['TSTART'] ?? '-' ?> - <?= $s['TEND'] ?? '-' ?> | <?= $s['ROOM'] ?? '-' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12">
                        <label>Remarks (Optional)</label>
                        <textarea name="remarks" class="form-control" rows="2"></textarea>
                    </div>

                    <div class="col-12">
                        <button type="submit" name="add_load" class="btn btn-success btn-lg w-100">Add Subject Load</button>
                    </div>
                </div>
            </form>

        <?php elseif (isset($_GET['search'])): ?>
            <div class="alert alert-danger">Student not found.</div>
        <?php endif; ?>

    </div>
</body>

</html>