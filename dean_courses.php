<?php
require 'config.php';
if ($_SESSION['role'] !== 'Dean')
    die("Access Denied");

$courses = $pdo->query("SELECT * FROM courses ORDER BY course_code")->fetchAll();
$subjects = $pdo->query("SELECT * FROM subjects ORDER BY subject_code")->fetchAll();

$schoolYears = $pdo->query("SELECT DISTINCT school_year FROM student_subject_loads ORDER BY school_year DESC")->fetchAll(PDO::FETCH_COLUMN);
$semesters = $pdo->query("SELECT DISTINCT semester FROM student_subject_loads ORDER BY semester ASC")->fetchAll(PDO::FETCH_COLUMN);

$filterYear = $_GET['school_year'] ?? ($schoolYears[0] ?? '');
$filterSem = $_GET['semester'] ?? ($semesters[0] ?? '');

$courseSubjectsByYearSem = [];
if ($filterYear && $filterSem) {
    $rows = $pdo->query("
        SELECT
            c.course_id,
            c.course_code,
            c.course_name,
            cs.course_subject_id,
            s.subject_id,
            s.subject_code,
            s.`DESC`      AS subject_name,
            cs.subject_units
        FROM courses c
        INNER JOIN course_subjects cs ON cs.course_id  = c.course_id
        INNER JOIN subjects s         ON cs.subject_id = s.subject_id
        ORDER BY c.course_code, s.subject_code
    ");
    foreach ($rows->fetchAll() as $row) {
        $courseSubjectsByYearSem[$row['course_id']]['info'] = [
            'code' => $row['course_code'],
            'name' => $row['course_name'],
            'id' => $row['course_id'],
        ];
        $courseSubjectsByYearSem[$row['course_id']]['subjects'][] = $row;
    }
}

// All subjects for the add dropdown
$allSubjects = $pdo->query("SELECT subject_id, subject_code, `DESC` FROM subjects ORDER BY subject_code")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courses & Subjects - Dean</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .sidebar {
            background: #1a1a2e;
            color: white;
            min-height: 100vh;
        }

        .sidebar .nav-link {
            color: #b0b0cc;
        }

        .sidebar .nav-link.active {
            background: #16213e;
            color: white;
        }

        .tab-content {
            margin-top: 20px;
        }
    </style>
</head>

<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <div class="sidebar col-lg-2 p-3">
            <h4 class="fw-bold text-white">🐧 PENGUIN UNIVERSITY</h4>
            <ul class="nav flex-column mt-4">
                <li><a href="dashboard.php" class="nav-link"><i class="bi bi-grid"></i> Dashboard</a></li>
                <li><a href="dean_courses.php" class="nav-link active"><i class="bi bi-book"></i> Courses & Subjects</a>
                </li>
                <li><a href="dean_students.php" class="nav-link"><i class="bi bi-people"></i> Students</a></li>
                <li><a href="dean_teachers.php" class="nav-link"><i class="bi bi-person-badge"></i> Teachers</a></li>
            </ul>
        </div>

        <div class="flex-grow-1 p-4">
            <h2>Courses & Subjects Management</h2>

            <!-- Tabs -->
            <ul class="nav nav-tabs mb-4" id="myTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="courses-tab" data-bs-toggle="tab" data-bs-target="#courses"
                        type="button">
                        <i class="bi bi-book"></i> All Courses
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="subjects-tab" data-bs-toggle="tab" data-bs-target="#subjects"
                        type="button">
                        <i class="bi bi-journal-text"></i> All Subjects
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="byyear-tab" data-bs-toggle="tab" data-bs-target="#byyear"
                        type="button">
                        <i class="bi bi-calendar3"></i> By Year & Semester
                    </button>
                </li>
            </ul>

            <div class="tab-content">
                <!-- ==================== COURSES TAB ==================== -->
                <div class="tab-pane fade show active" id="courses">
                    <!-- Add Course -->
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">Add New Course</div>
                        <div class="card-body">
                            <form action="ajax_dean_actions.php" method="POST" class="row g-3">
                                <input type="hidden" name="action" value="add_course">
                                <div class="col-md-3">
                                    <input type="text" name="course_code" class="form-control" placeholder="Course Code"
                                        required>
                                </div>
                                <div class="col-md-5">
                                    <input type="text" name="course_name" class="form-control" placeholder="Course Name"
                                        required>
                                </div>
                                <div class="col-md-2">
                                    <input type="number" name="duration_years" value="4" class="form-control" required>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-success w-100">Add Course</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <h5 class="mb-3">All Courses</h5>
                    <table class="table table-hover table-bordered">
                        <thead class="table-dark">
                            <tr>
                                <th>Code</th>
                                <th>Course Name</th>
                                <th>Duration (Years)</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($courses as $course): ?>
                                <tr id="course-row-<?= $course['course_id'] ?>">
                                    <!-- VIEW MODE -->
                                    <td class="view-mode"><?= htmlspecialchars($course['course_code']) ?></td>
                                    <td class="view-mode"><?= htmlspecialchars($course['course_name']) ?></td>
                                    <td class="view-mode"><?= $course['duration_years'] ?></td>
                                    <td class="view-mode">
                                        <button class="btn btn-sm btn-primary"
                                            onclick="editCourse(<?= $course['course_id'] ?>)">Edit</button>
                                        <form method="POST" action="ajax_dean_actions.php" style="display:inline"
                                            onsubmit="return confirm('Delete this course?')">
                                            <input type="hidden" name="action" value="delete_course">
                                            <input type="hidden" name="course_id" value="<?= $course['course_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                        </form>
                                    </td>

                                    <!-- EDIT MODE (hidden by default) -->
                                    <td class="edit-mode" style="display:none" colspan="4">
                                        <form method="POST" action="ajax_dean_actions.php"
                                            class="row g-2 align-items-center">
                                            <input type="hidden" name="action" value="edit_course">
                                            <input type="hidden" name="course_id" value="<?= $course['course_id'] ?>">
                                            <div class="col-md-2">
                                                <input type="text" name="course_code" class="form-control form-control-sm"
                                                    value="<?= htmlspecialchars($course['course_code']) ?>" required>
                                            </div>
                                            <div class="col-md-5">
                                                <input type="text" name="course_name" class="form-control form-control-sm"
                                                    value="<?= htmlspecialchars($course['course_name']) ?>" required>
                                            </div>
                                            <div class="col-md-2">
                                                <input type="number" name="duration_years"
                                                    class="form-control form-control-sm"
                                                    value="<?= $course['duration_years'] ?>" required>
                                            </div>
                                            <div class="col-md-3">
                                                <button type="submit" class="btn btn-sm btn-success">Save</button>
                                                <button type="button" class="btn btn-sm btn-secondary"
                                                    onclick="cancelEdit(<?= $course['course_id'] ?>)">Cancel</button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- ==================== SUBJECTS TAB ==================== -->
                <div class="tab-pane fade" id="subjects">
                    <!-- Add Subject -->
                    <div class="card mb-4">
                        <div class="card-header bg-success text-white">Add New Subject</div>
                        <div class="card-body">
                            <form action="ajax_dean_actions.php" method="POST" class="row g-3">
                                <input type="hidden" name="action" value="add_subject">
                                <div class="col-md-4">
                                    <input type="text" name="subject_code" class="form-control"
                                        placeholder="Subject Code" required>
                                </div>
                                <div class="col-md-6">
                                    <input type="text" name="subject_name" class="form-control"
                                        placeholder="Subject Name" required>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-success w-100">Add Subject</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <h5 class="mb-3">All Subjects</h5>
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Code</th>
                                <th>Subject Name</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php

                            foreach ($subjects as $sub):
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($sub['subject_code']) ?></td>
                                    <td><?= htmlspecialchars($sub['subject_name'] ?? $sub['DESC']) ?></td>
                                    <td>
                                        <a href="ajax_dean_actions.php?action=delete_subject&subject_id=<?= $sub['subject_id'] ?>"
                                            class="btn btn-sm btn-danger"
                                            onclick="return confirm('Delete subject?')">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <!-- ==================== BY YEAR & SEMESTER TAB ==================== -->
            <div class="tab-pane fade" id="byyear">

                <!-- Search -->
                <div class="mb-3">
                    <input type="text" id="courseSearch" class="form-control"
                        placeholder="Search course code or name..." oninput="filterCourses()">
                </div>

                <?php if (empty($courseSubjectsByYearSem)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-inbox" style="font-size:2rem"></i>
                        <p class="mt-2">No courses with subjects found.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($courseSubjectsByYearSem as $cid => $data): ?>
                        <div class="card mb-4">
                            <div class="card-header d-flex align-items-center gap-2 bg-primary text-white">
                                <span
                                    class="badge bg-light text-dark fw-bold"><?= htmlspecialchars($data['info']['code']) ?></span>
                                <span><?= htmlspecialchars($data['info']['name']) ?></span>
                                <span class="ms-auto badge bg-white text-primary">
                                    <?= count($data['subjects']) ?> subject<?= count($data['subjects']) !== 1 ? 's' : '' ?>
                                </span>
                            </div>
                            <div class="card-body p-0">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Subject Code</th>
                                            <th>Subject Name</th>
                                            <th class="text-center">Units</th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($data['subjects'] as $sub): ?>
                                            <tr>
                                                <td><span
                                                        class="badge bg-secondary"><?= htmlspecialchars($sub['subject_code']) ?></span>
                                                </td>
                                                <td><?= htmlspecialchars($sub['subject_name']) ?></td>
                                                <td class="text-center"><?= $sub['subject_units'] ?></td>
                                                <td class="text-center">
                                                    <form method="POST" action="ajax_dean_actions.php" style="display:inline"
                                                        onsubmit="return confirm('Remove this subject from the course?')">
                                                        <input type="hidden" name="action" value="remove_course_subject">
                                                        <input type="hidden" name="course_subject_id"
                                                            value="<?= $sub['course_subject_id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger">
                                                            <i class="bi bi-trash"></i> Remove
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot class="table-light">
                                        <tr>
                                            <td colspan="2" class="text-end fw-semibold">Total Units:</td>
                                            <td class="text-center fw-bold">
                                                <?= array_sum(array_column($data['subjects'], 'subject_units')) ?>
                                            </td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>

                                <!-- Add Subject Row -->
                                <div class="p-3 border-top bg-light">
                                    <form method="POST" action="ajax_dean_actions.php" class="row g-2 align-items-end">
                                        <input type="hidden" name="action" value="add_course_subject">
                                        <input type="hidden" name="course_id" value="<?= $cid ?>">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold mb-1">Add Subject</label>
                                            <select name="subject_id" class="form-select form-select-sm" required>
                                                <option value="">Select subject...</option>
                                                <?php foreach ($allSubjects as $s): ?>
                                                    <option value="<?= $s['subject_id'] ?>">
                                                        <?= htmlspecialchars($s['subject_code']) ?> —
                                                        <?= htmlspecialchars($s['DESC']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small fw-semibold mb-1">Units</label>
                                            <input type="number" name="subject_units" value="3" min="1" max="9"
                                                class="form-control form-control-sm" required>
                                        </div>
                                        <div class="col-md-2">
                                            <button type="submit" class="btn btn-sm btn-success w-100">
                                                <i class="bi bi-plus-circle"></i> Add
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php if (empty($courseSubjectsByYearSem)): ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-inbox" style="font-size:2rem"></i>
                    <p class="mt-2">No data found for the selected year and semester.</p>
                </div>
            <?php else: ?>
                <?php foreach ($courseSubjectsByYearSem as $cid => $data): ?>
                    <div class="card mb-3">
                        <div class="card-header d-flex align-items-center gap-2 bg-primary text-white">
                            <span class="badge bg-light text-dark fw-bold"><?= htmlspecialchars($data['info']['code']) ?></span>
                            <span><?= htmlspecialchars($data['info']['name']) ?></span>
                            <span class="ms-auto badge bg-white text-primary">
                                <?= count($data['subjects']) ?> subject<?= count($data['subjects']) !== 1 ? 's' : '' ?>
                            </span>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Subject Code</th>
                                        <th>Subject Name</th>
                                        <th class="text-center">Units</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($data['subjects'] as $sub): ?>
                                        <tr>
                                            <td><span
                                                    class="badge bg-secondary"><?= htmlspecialchars($sub['subject_code']) ?></span>
                                            </td>
                                            <td><?= htmlspecialchars($sub['subject_name']) ?></td>
                                            <td class="text-center"><?= $sub['subject_units'] ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <td colspan="2" class="text-end fw-semibold">Total Units:</td>
                                        <td class="text-center fw-bold">
                                            <?= array_sum(array_column($data['subjects'], 'subject_units')) ?>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function filterCourses() {
            const q = document.getElementById('courseSearch').value.toLowerCase();
            document.querySelectorAll('#byyear .card').forEach(card => {
                card.style.display = card.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        }
        // Course edit toggle
        function editCourse(id) {
            const row = document.getElementById('course-row-' + id);
            row.querySelectorAll('.view-mode').forEach(el => el.style.display = 'none');
            row.querySelectorAll('.edit-mode').forEach(el => el.style.display = '');
        }
        function cancelEdit(id) {
            const row = document.getElementById('course-row-' + id);
            row.querySelectorAll('.view-mode').forEach(el => el.style.display = '');
            row.querySelectorAll('.edit-mode').forEach(el => el.style.display = 'none');
        }

        // Subject edit toggle
        function editSubject(id) {
            const row = document.getElementById('subject-row-' + id);
            row.querySelectorAll('.view-mode').forEach(el => el.style.display = 'none');
            row.querySelectorAll('.edit-mode').forEach(el => el.style.display = '');
        }
        function cancelEditSubject(id) {
            const row = document.getElementById('subject-row-' + id);
            row.querySelectorAll('.view-mode').forEach(el => el.style.display = '');
            row.querySelectorAll('.edit-mode').forEach(el => el.style.display = 'none');
        }

        // Tab persistence from URL
        document.addEventListener('DOMContentLoaded', function () {
            const tab = new URLSearchParams(window.location.search).get('tab');
            if (tab === 'subjects') document.getElementById('subjects-tab').click();
            if (tab === 'byyear') document.getElementById('byyear-tab').click();
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>