<?php
require 'config.php';

if ($_SESSION['role'] !== 'Student') {
    die("Access Denied. Student only.");
}

$student_id = $_SESSION['linked_id'];

// Fetch student info
$stmt = $pdo->prepare("
    SELECT s.*, c.course_code, c.course_name, se.enrollment_id
    FROM students s 
    JOIN student_enrollments se ON s.student_id = se.student_id 
    JOIN courses c ON se.course_id = c.course_id 
    WHERE s.student_id = ? LIMIT 1
");
$stmt->execute([$student_id]);
$student = $stmt->fetch();
$enrollment_id = $student['enrollment_id'] ?? 0;

$msg = '';
$msg_type = 'success';

/* =========================
   DROP SUBJECT (Student)
========================= */
if (isset($_POST['drop_subject']) && $enrollment_id) {
    $load_id = (int) $_POST['load_id'];
    // Verify load belongs to this student
    $verify = $pdo->prepare("
        SELECT load_id FROM student_subject_loads 
        WHERE load_id = ? AND enrollment_id = ?
    ");
    $verify->execute([$load_id, $enrollment_id]);
    if ($verify->fetch()) {
        $pdo->prepare("DELETE FROM student_subject_loads WHERE load_id = ?")
            ->execute([$load_id]);
        $msg = "Subject dropped successfully.";
    } else {
        $msg = "Invalid action.";
        $msg_type = 'danger';
    }
}

/* =========================
   ADD SUBJECT (Student)
========================= */
if (isset($_POST['add_subject']) && $enrollment_id) {
    $course_subject_id = (int) $_POST['course_subject_id'];
    $school_year = trim($_POST['school_year']);
    $semester = trim($_POST['semester']);

    $check = $pdo->prepare("
        SELECT COUNT(*) FROM student_subject_loads 
        WHERE enrollment_id = ? AND course_subject_id = ? AND school_year = ? AND semester = ?
    ");
    $check->execute([$enrollment_id, $course_subject_id, $school_year, $semester]);

    if ($check->fetchColumn() == 0) {
        $pdo->prepare("
            INSERT INTO student_subject_loads (enrollment_id, course_subject_id, school_year, semester)
            VALUES (?, ?, ?, ?)
        ")->execute([$enrollment_id, $course_subject_id, $school_year, $semester]);
        $msg = "Subject added successfully!";
    } else {
        $msg = "You are already enrolled in this subject for the selected period.";
        $msg_type = 'warning';
    }
}

/* =========================
   LOAD SUBJECTS (grouped by SY + Semester)
========================= */
$subjects_raw = $pdo->prepare("
    SELECT 
        sload.load_id,
        sload.school_year,
        sload.semester,
        s.subject_code,
        s.`DESC` AS subject_name,
        cs.subject_units,
        ta.schedule_time,
        ta.room,
        t.full_name AS teacher_name
    FROM student_subject_loads sload
    JOIN student_enrollments se ON sload.enrollment_id = se.enrollment_id
    JOIN course_subjects cs ON sload.course_subject_id = cs.course_subject_id
    JOIN subjects s ON cs.subject_id = s.subject_id
    LEFT JOIN teacher_assignments ta 
        ON ta.subject_id = s.subject_id 
        AND ta.school_year = sload.school_year 
        AND ta.semester = sload.semester
    LEFT JOIN teachers t ON ta.teacher_id = t.teacher_id
    WHERE se.student_id = ?
    ORDER BY sload.school_year DESC, sload.semester ASC, s.subject_code ASC
");
$subjects_raw->execute([$student_id]);
$all_subjects = $subjects_raw->fetchAll();

// Group by SY → Semester
$grouped = [];
foreach ($all_subjects as $row) {
    $grouped[$row['school_year']][$row['semester']][] = $row;
}

// Available school years/semesters for filter dropdowns
$sy_list = array_keys($grouped);
$active_sy = $_GET['sy'] ?? ($sy_list[0] ?? '2025-2026');
$active_sem = $_GET['sem'] ?? '1st';

/* =========================
   BILLING DATA
========================= */
// Per-semester units and fees
$billing_data = $pdo->prepare("
    SELECT 
        sload.school_year,
        sload.semester,
        SUM(cs.subject_units) AS units
    FROM student_subject_loads sload
    JOIN student_enrollments se ON sload.enrollment_id = se.enrollment_id
    JOIN course_subjects cs ON sload.course_subject_id = cs.course_subject_id
    WHERE se.student_id = ?
    GROUP BY sload.school_year, sload.semester
    ORDER BY sload.school_year DESC, sload.semester
");
$billing_data->execute([$student_id]);
$billing_rows = $billing_data->fetchAll();

// Outstanding balance
$balStmt = $pdo->prepare("SELECT total_fees, total_paid, outstanding_balance FROM student_balances WHERE student_id = ?");
$balStmt->execute([$student_id]);
$balance_row = $balStmt->fetch();
$outstanding = $balance_row['outstanding_balance'] ?? 0;
$total_paid = $balance_row['total_paid'] ?? 0;

// Payment history
$pay_stmt = $pdo->prepare("
    SELECT receipt_number, amount, payment_method, date
    FROM payments
    WHERE student_id = ?
    ORDER BY date DESC, payment_id DESC
");
$pay_stmt->execute([$student_id]);
$payments = $pay_stmt->fetchAll();

/* =========================
   EXAM PERMIT CHECK
========================= */
$permit_cleared = ($outstanding <= 0);

// Total units enrolled (current SY/Sem)
$cur_units_stmt = $pdo->prepare("
    SELECT COALESCE(SUM(cs.subject_units), 0)
    FROM student_subject_loads sload
    JOIN student_enrollments se ON sload.enrollment_id = se.enrollment_id
    JOIN course_subjects cs ON sload.course_subject_id = cs.course_subject_id
    WHERE se.student_id = ? AND sload.school_year = ? AND sload.semester = ?
");
$cur_units_stmt->execute([$student_id, $active_sy, $active_sem]);
$current_units = $cur_units_stmt->fetchColumn() ?: 0;

// All available subjects (for Add Subject modal)
$avail_subjects = $pdo->query("
    SELECT MIN(cs.course_subject_id) AS course_subject_id,
           s.subject_code,
           s.`DESC` AS subject_name,
           cs.subject_units
    FROM course_subjects cs
    JOIN subjects s ON cs.subject_id = s.subject_id
    GROUP BY s.subject_id, s.subject_code, s.`DESC`, cs.subject_units
    ORDER BY s.subject_code
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Penguin University</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: #f0f2f5;
        }

        .sidebar {
            background: #1a1a2e;
            color: white;
            min-height: 100vh;
            width: 240px;
            min-width: 240px;
        }

        .sidebar .nav-link {
            color: #b0b0cc;
            padding: 12px 20px;
            border-radius: 8px;
            margin: 2px 8px;
            transition: all 0.2s;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: #16213e;
            color: #fff;
        }

        .sidebar .nav-link i {
            margin-right: 8px;
        }

        .tab-pane-custom {
            display: none;
        }

        .tab-pane-custom.active {
            display: block;
        }

        .stat-card {
            border: none;
            border-radius: 12px;
        }

        .subject-card {
            border-radius: 12px;
            border: none;
            transition: transform 0.18s, box-shadow 0.18s;
        }

        .subject-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, .12);
        }

        .badge-sem {
            font-size: .72rem;
            padding: 4px 10px;
            border-radius: 20px;
        }

        .permit-box {
            border: 3px dashed #198754;
            border-radius: 16px;
            background: #f0fff4;
        }

        .permit-box.blocked {
            border-color: #dc3545;
            background: #fff5f5;
        }

        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .no-print {
                display: none !important;
            }

            body,
            html {
                margin: 0;
                padding: 0;
                background: white !important;
            }

            /* Hide everything except the permit tab */
            .sidebar,
            #tab-subjects,
            #tab-billing,
            #tab-accounts {
                display: none !important;
            }

            #tab-permit {
                display: block !important;
            }

            .flex-grow-1 {
                padding: 0 !important;
            }

            .p-4 {
                padding: 0 !important;
            }

            /* Fit permit to one page */
            .permit-box {
                border: 2px solid #000 !important;
                border-radius: 0 !important;
                padding: 16px !important;
                page-break-inside: avoid;
                break-inside: avoid;
            }

            /* Scale down fonts and spacing */
            .permit-box h4 {
                font-size: 14pt !important;
                margin-bottom: 2px !important;
            }

            .permit-box small {
                font-size: 8pt !important;
            }

            .permit-box table {
                font-size: 8pt !important;
            }

            .permit-box th,
            .permit-box td {
                padding: 2px 4px !important;
            }

            .permit-box img {
                height: 45px !important;
            }

            .permit-box .row.mb-4 {
                margin-bottom: 6px !important;
            }

            .permit-box .row.mb-3 {
                margin-bottom: 6px !important;
            }

            .permit-box h6 {
                font-size: 9pt !important;
                margin-bottom: 2px !important;
            }

            .permit-box .mt-4 {
                margin-top: 8px !important;
            }

            .permit-box .mt-3 {
                margin-top: 6px !important;
            }

            .permit-box .display-4 {
                font-size: 20pt !important;
            }

            .permit-box .p-3 {
                padding: 6px !important;
            }

            @page {
                size: A4 portrait;
                margin: 10mm;
            }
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
                <li class="nav-item">
                    <a href="#" onclick="showTab('subjects')" class="nav-link active" id="nav-subjects">
                        <i class="bi bi-book"></i> My Subjects
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#" onclick="showTab('billing')" class="nav-link" id="nav-billing">
                        <i class="bi bi-wallet2"></i> Billing & Balance
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#" onclick="showTab('accounts')" class="nav-link" id="nav-accounts">
                        <i class="bi bi-receipt"></i> Payment History
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#" onclick="showTab('permit')" class="nav-link" id="nav-permit">
                        <i class="bi bi-file-earmark-check"></i> Exam Permit
                    </a>
                </li>
                <a href="change_credentials.php" class="btn btn-outline-secondary">
                    <i class="bi bi-gear-fill"></i> Account Settings
                </a>
            </ul>
            <div class="mt-auto pt-3 border-top border-secondary">
                <a href="logout.php" class="btn btn-outline-danger btn-sm w-100">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>

        <!-- MAIN -->
        <div class="flex-grow-1 d-flex flex-column" style="min-width:0;">

            <!-- TOP BAR -->
            <div class="bg-white shadow-sm py-3 px-4 d-flex justify-content-between align-items-center no-print">
                <div>
                    <h5 class="mb-0 fw-bold"><?= htmlspecialchars($student['full_name']) ?></h5>
                    <small class="text-muted">
                        <?= htmlspecialchars($student['course_code']) ?> —
                        <?= htmlspecialchars($student['course_name']) ?>
                        &nbsp;|&nbsp; <span class="text-primary fw-semibold">Student ID:
                            <?= htmlspecialchars($student_id) ?></span>
                    </small>
                </div>
                <?php if ($outstanding > 0): ?>
                    <span class="badge bg-danger fs-6 px-3">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        Balance: ₱<?= number_format($outstanding, 2) ?>
                    </span>
                <?php else: ?>
                    <span class="badge bg-success fs-6 px-3">
                        <i class="bi bi-check-circle-fill"></i> Account Cleared
                    </span>
                <?php endif; ?>
            </div>

            <div class="p-4">

                <?php if ($msg): ?>
                    <div class="alert alert-<?= $msg_type ?> alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($msg) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- ==============================
                 TAB: MY SUBJECTS
            ============================== -->
                <div id="tab-subjects" class="tab-pane-custom active">
                    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
                        <div class="section-header">My Subjects</div>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
                            <i class="bi bi-plus-circle"></i> Add Subject
                        </button>
                    </div>

                    <!-- SY / Semester Filter -->
                    <div class="sy-filter-bar p-3 mb-4 d-flex flex-wrap gap-2 align-items-center no-print shadow-sm">
                        <span class="fw-semibold me-2 text-muted small">FILTER:</span>
                        <?php
                        $all_periods = [];
                        foreach ($grouped as $sy => $sems) {
                            foreach ($sems as $sem => $rows) {
                                $all_periods[] = ['sy' => $sy, 'sem' => $sem];
                            }
                        }
                        if (empty($all_periods)) {
                            $all_periods[] = ['sy' => '2025-2026', 'sem' => '1st'];
                        }
                        foreach ($all_periods as $p):
                            $isActive = ($p['sy'] === $active_sy && $p['sem'] === $active_sem);
                            ?>
                            <a href="?sy=<?= urlencode($p['sy']) ?>&sem=<?= urlencode($p['sem']) ?>#subjects"
                                onclick="showTab('subjects')"
                                class="btn btn-sm <?= $isActive ? 'btn-primary' : 'btn-outline-secondary' ?>">
                                <?= htmlspecialchars($p['sy']) ?> — <?= htmlspecialchars($p['sem']) ?> Sem
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <!-- Subjects Grid -->
                    <?php
                    $current_subjects = $grouped[$active_sy][$active_sem] ?? [];
                    $sem_total_units = array_sum(array_column($current_subjects, 'subject_units'));
                    ?>

                    <?php if (empty($current_subjects)): ?>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i>
                            No subjects enrolled for <strong><?= htmlspecialchars($active_sy) ?> —
                                <?= htmlspecialchars($active_sem) ?> Semester</strong>.
                        </div>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($current_subjects as $sub): ?>
                                <div class="col-md-6 col-xl-4">
                                    <div class="card subject-card shadow-sm h-100">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <span class="badge bg-primary badge-sem">
                                                    <?= htmlspecialchars($sub['subject_code']) ?>
                                                </span>
                                                <span class="badge bg-secondary badge-sem">
                                                    <?= $sub['subject_units'] ?> units
                                                </span>
                                            </div>
                                            <h6 class="fw-bold mb-2"><?= htmlspecialchars($sub['subject_name']) ?></h6>
                                            <ul class="list-unstyled small text-muted mb-0">
                                                <li><i class="bi bi-clock me-1"></i>
                                                    <?= htmlspecialchars($sub['schedule_time'] ?? 'Schedule TBA') ?>
                                                </li>
                                                <li><i class="bi bi-door-open me-1"></i>
                                                    <?= htmlspecialchars($sub['room'] ?? 'Room TBA') ?>
                                                </li>
                                                <li><i class="bi bi-person me-1"></i>
                                                    <?= htmlspecialchars($sub['teacher_name'] ?? 'Not Assigned') ?>
                                                </li>
                                            </ul>
                                        </div>
                                        <div
                                            class="card-footer bg-transparent d-flex justify-content-between align-items-center">
                                            <small class="text-muted">
                                                <?= htmlspecialchars($sub['school_year']) ?> •
                                                <?= htmlspecialchars($sub['semester']) ?> Sem
                                            </small>
                                            <form method="POST" onsubmit="return confirm('Drop this subject?')">
                                                <input type="hidden" name="drop_subject" value="1">
                                                <input type="hidden" name="load_id" value="<?= $sub['load_id'] ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">
                                                    <i class="bi bi-dash-circle"></i> Drop
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="mt-4 p-3 bg-white rounded shadow-sm d-flex justify-content-between align-items-center">
                            <span class="text-muted">
                                <?= count($current_subjects) ?> subject(s) for
                                <strong><?= htmlspecialchars($active_sy) ?> — <?= htmlspecialchars($active_sem) ?>
                                    Semester</strong>
                            </span>
                            <span class="fw-bold fs-5 text-primary">
                                Total Units: <?= $sem_total_units ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- ==============================
                 TAB: BILLING & BALANCE
            ============================== -->
                <div id="tab-billing" class="tab-pane-custom">
                    <div class="section-header mb-4">Billing & Balance</div>

                    <!-- Summary Cards -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="card stat-card shadow-sm text-white" style="background:#1a1a2e;">
                                <div class="card-body text-center py-4">
                                    <div class="fs-2 fw-bold">₱<?= number_format($balance_row['total_fees'] ?? 0, 2) ?>
                                    </div>
                                    <div class="small mt-1 opacity-75">Total Assessment</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card stat-card shadow-sm text-white bg-success">
                                <div class="card-body text-center py-4">
                                    <div class="fs-2 fw-bold">₱<?= number_format($total_paid, 2) ?></div>
                                    <div class="small mt-1 opacity-75">Total Paid</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div
                                class="card stat-card shadow-sm text-white <?= $outstanding > 0 ? 'bg-danger' : 'bg-success' ?>">
                                <div class="card-body text-center py-4">
                                    <div class="fs-2 fw-bold">₱<?= number_format($outstanding, 2) ?></div>
                                    <div class="small mt-1 opacity-75">Outstanding Balance</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Billing Breakdown by Semester -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white fw-semibold">
                            <i class="bi bi-table"></i> Fee Breakdown by Semester
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>School Year</th>
                                        <th>Semester</th>
                                        <th class="text-center">Units</th>
                                        <th class="text-end">Tuition (₱<?= number_format(TUITION_PER_UNIT, 2) ?>/unit)
                                        </th>
                                        <th class="text-end">Misc Fees</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($billing_rows)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">No billing records found.
                                            </td>
                                        </tr>
                                    <?php else:
                                        $grand_tuition = 0;
                                        foreach ($billing_rows as $br):
                                            $tuition = $br['units'] * TUITION_PER_UNIT;
                                            $misc = 2500;
                                            $total_s = $tuition + $misc;
                                            $grand_tuition += $total_s;
                                            ?>
                                            <tr>
                                                <td><?= htmlspecialchars($br['school_year']) ?></td>
                                                <td><?= htmlspecialchars($br['semester']) ?> Semester</td>
                                                <td class="text-center"><?= $br['units'] ?></td>
                                                <td class="text-end">₱<?= number_format($tuition, 2) ?></td>
                                                <td class="text-end">₱<?= number_format($misc, 2) ?></td>
                                                <td class="text-end fw-bold">₱<?= number_format($total_s, 2) ?></td>
                                            </tr>
                                        <?php endforeach; endif; ?>
                                </tbody>
                                <?php if (!empty($billing_rows)): ?>
                                    <tfoot class="table-light fw-bold">
                                        <tr>
                                            <td colspan="5" class="text-end">Grand Total:</td>
                                            <td class="text-end text-danger">₱<?= number_format($grand_tuition, 2) ?></td>
                                        </tr>
                                    </tfoot>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>

                    <?php if ($outstanding > 0): ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            You have an outstanding balance of <strong>₱<?= number_format($outstanding, 2) ?></strong>.
                            Please visit the Cashier's Office to settle your account.
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle-fill"></i>
                            Your account is fully settled. No outstanding balance.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- ==============================
                 TAB: PAYMENT HISTORY
            ============================== -->
                <div id="tab-accounts" class="tab-pane-custom">
                    <div class="section-header mb-4">Payment History</div>

                    <?php if (empty($payments)): ?>
                        <div class="alert alert-info">No payment records found.</div>
                    <?php else: ?>
                        <div class="card shadow-sm">
                            <div class="card-body p-0">
                                <table class="table table-hover mb-0">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Date</th>
                                            <th>Receipt No.</th>
                                            <th>Method</th>
                                            <th class="text-end">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($payments as $p): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($p['date']) ?></td>
                                                <td><strong><?= htmlspecialchars($p['receipt_number']) ?></strong></td>
                                                <td>
                                                    <?php
                                                    $icons = [
                                                        'Cash' => 'bi-cash-coin text-success',
                                                        'Bank Transfer' => 'bi-bank text-primary',
                                                        'Online Payment' => 'bi-credit-card text-info',
                                                    ];
                                                    $ic = $icons[$p['payment_method']] ?? 'bi-wallet2 text-secondary';
                                                    ?>
                                                    <i class="bi <?= $ic ?>"></i>
                                                    <?= htmlspecialchars($p['payment_method']) ?>
                                                </td>
                                                <td class="text-end fw-bold text-success">
                                                    ₱<?= number_format($p['amount'], 2) ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot class="table-light">
                                        <tr>
                                            <td colspan="3" class="text-end fw-bold">Total Paid:</td>
                                            <td class="text-end fw-bold text-success">
                                                ₱<?= number_format(array_sum(array_column($payments, 'amount')), 2) ?>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- ==============================
                 TAB: EXAM PERMIT
            ============================== -->
                <div id="tab-permit" class="tab-pane-custom">
                    <div class="section-header mb-4 no-print">Examination Permit</div>

                    <?php if (!$permit_cleared): ?>
                        <div class="alert alert-danger no-print">
                            <i class="bi bi-x-circle-fill"></i>
                            You cannot print an exam permit while you have an outstanding balance of
                            <strong>₱<?= number_format($outstanding, 2) ?></strong>.
                            Please settle at the Cashier's Office.
                        </div>
                    <?php endif; ?>

                    <!-- Permit Card -->
                    <div class="permit-box p-5 <?= !$permit_cleared ? 'blocked' : '' ?>">
                        <div class="row mb-4">
                            <div class="col text-center">
                                <img src="penguin.png" alt="Penguin University" style="height:70px;"
                                    onerror="this.style.display='none'">
                                <h4 class="fw-bold mt-2 mb-0">PENGUIN UNIVERSITY</h4>
                                <small class="text-muted">Official Examination Permit — A.Y.
                                    <?= htmlspecialchars($active_sy) ?></small>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <table class="table table-borderless table-sm">
                                    <tr>
                                        <th width="130">Student Name:</th>
                                        <td><?= htmlspecialchars($student['full_name']) ?></td>
                                    </tr>
                                    <tr>
                                        <th>Student ID:</th>
                                        <td><?= htmlspecialchars($student_id) ?></td>
                                    </tr>
                                    <tr>
                                        <th>Course:</th>
                                        <td><?= htmlspecialchars($student['course_code']) ?> —
                                            <?= htmlspecialchars($student['course_name']) ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>School Year:</th>
                                        <td><?= htmlspecialchars($active_sy) ?></td>
                                    </tr>
                                    <tr>
                                        <th>Semester:</th>
                                        <td><?= htmlspecialchars($active_sem) ?> Semester</td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6 text-center">
                                <div class="p-3 rounded"
                                    style="background:<?= $permit_cleared ? '#d1fae5' : '#fee2e2' ?>;">
                                    <i
                                        class="bi <?= $permit_cleared ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' ?> display-4"></i>
                                    <div class="fw-bold mt-2 <?= $permit_cleared ? 'text-success' : 'text-danger' ?>">
                                        <?= $permit_cleared ? 'CLEARED FOR EXAMINATION' : 'NOT CLEARED' ?>
                                    </div>
                                    <small class="text-muted">Balance: ₱<?= number_format($outstanding, 2) ?></small>
                                </div>
                            </div>
                        </div>

                        <!-- Subjects for Permit -->
                        <h6 class="fw-bold mb-2">Enrolled Subjects — <?= htmlspecialchars($active_sem) ?> Semester</h6>
                        <table class="table table-bordered table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>Subject Code</th>
                                    <th>Description</th>
                                    <th class="text-center">Units</th>
                                    <th>Schedule</th>
                                    <th>Room</th>
                                    <th>Instructor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($current_subjects)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">No subjects enrolled for this
                                            semester.</td>
                                    </tr>
                                <?php else:
                                    foreach ($current_subjects as $sub): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($sub['subject_code']) ?></td>
                                            <td><?= htmlspecialchars($sub['subject_name']) ?></td>
                                            <td class="text-center"><?= $sub['subject_units'] ?></td>
                                            <td><?= htmlspecialchars($sub['schedule_time'] ?? 'TBA') ?></td>
                                            <td><?= htmlspecialchars($sub['room'] ?? 'TBA') ?></td>
                                            <td><?= htmlspecialchars($sub['teacher_name'] ?? 'TBA') ?></td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="2" class="text-end fw-bold">Total Units:</td>
                                    <td class="text-center fw-bold"><?= $sem_total_units ?></td>
                                    <td colspan="3"></td>
                                </tr>
                            </tfoot>
                        </table>

                        <div class="row mt-4">
                            <div class="col text-center">
                                <div
                                    style="border-top: 1px solid #333; display:inline-block; padding-top:6px; min-width:180px;">
                                    <small>Registrar's Signature</small>
                                </div>
                            </div>
                            <div class="col text-center">
                                <div
                                    style="border-top: 1px solid #333; display:inline-block; padding-top:6px; min-width:180px;">
                                    <small>Cashier's Signature</small>
                                </div>
                            </div>
                            <div class="col text-center">
                                <div
                                    style="border-top: 1px solid #333; display:inline-block; padding-top:6px; min-width:180px;">
                                    <small>Dean's Signature</small>
                                </div>
                            </div>
                        </div>

                        <div class="text-center mt-3 text-muted small">
                            Generated: <?= date('F d, Y h:i A') ?> &nbsp;|&nbsp; This permit is valid for
                            <?= htmlspecialchars($active_sy) ?> — <?= htmlspecialchars($active_sem) ?> Semester only.
                        </div>
                    </div>

                    <?php if ($permit_cleared): ?>
                        <div class="text-center mt-3 no-print">
                            <button onclick="window.print()" class="btn btn-success btn-lg px-5">
                                <i class="bi bi-printer"></i> Print Exam Permit
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

            </div><!-- /p-4 -->
        </div><!-- /main -->
    </div>

    <!-- ADD SUBJECT MODAL -->
    <div class="modal fade" id="addSubjectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-circle"></i> Add Subject</h5>
                    <button class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="add_subject" value="1">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Subject</label>
                            <select name="course_subject_id" class="form-select" required>
                                <option value="">-- Select Subject --</option>
                                <?php foreach ($avail_subjects as $s): ?>
                                    <option value="<?= $s['course_subject_id'] ?>">
                                        <?= htmlspecialchars($s['subject_code']) ?> —
                                        <?= htmlspecialchars($s['subject_name']) ?>
                                        (<?= $s['subject_units'] ?> units)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">School Year</label>
                                <input type="text" name="school_year" class="form-control" value="2025-2026"
                                    placeholder="e.g. 2025-2026" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Semester</label>
                                <select name="semester" class="form-select" required>
                                    <option value="1st">1st Semester</option>
                                    <option value="2nd">2nd Semester</option>
                                    <option value="Summer">Summer</option>
                                </select>
                            </div>
                        </div>
                        <div class="alert alert-info mt-3 mb-0 small">
                            <i class="bi bi-info-circle"></i>
                            Adding a subject will reflect in your billing. Contact your Dean or Registrar if you need
                            assistance.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Add Subject
                        </button>
                    </div>
                </form>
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
        }

        // Auto-open correct tab if message was triggered (after form POST)
        <?php if ($msg): ?>
            showTab('subjects');
        <?php endif; ?>
    </script>
</body>

</html>