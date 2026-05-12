<?php
require_once 'config.php';
$student_id = $_SESSION['linked_id'];

// Get ALL subjects the student has loaded (across all enrollments)
$unitsStmt = $pdo->prepare("
    SELECT COALESCE(SUM(course_subjects.subject_units), 0) as total_units
    FROM student_subject_loads
    JOIN course_subjects ON student_subject_loads.course_subject_id = course_subjects.course_subject_id
    WHERE student_subject_loads.enrollment_id IN (
        SELECT enrollment_id 
        FROM student_enrollments 
        WHERE student_id = ?
    )
");
$unitsStmt->execute([$student_id]);
$total_units = $unitsStmt->fetchColumn() ?: 0;

$tuition = $total_units * 650;
$misc_fees = 2500;
$total_fees = $tuition + $misc_fees;
?>

<div class="row g-4">
    <div class="col-md-3">
        <div class="card text-white bg-primary h-100 text-center">
            <div class="card-body">
                <h6>Total Units</h6>
                <h2><?= $total_units ?></h2>
                <small>(from all enrolled subjects)</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-info h-100 text-center">
            <div class="card-body">
                <h6>Tuition Fee</h6>
                <h2>₱<?= number_format($tuition, 2) ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-warning h-100 text-center">
            <div class="card-body">
                <h6>Misc / Other Fees</h6>
                <h2>₱<?= number_format($misc_fees, 2) ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-danger h-100 text-center">
            <div class="card-body">
                <h6>Outstanding Balance</h6>
                <?php
                $balStmt = $pdo->prepare("SELECT COALESCE(outstanding_balance, 0) as balance FROM student_balances WHERE student_id = ?");
                $balStmt->execute([$student_id]);
                $balance = $balStmt->fetchColumn() ?: 0;
                ?>
                <h2>₱<?= number_format($balance, 2) ?></h2>
            </div>
        </div>
    </div>
</div>

<div class="mt-4 p-3 bg-light rounded">
    <strong>Summary:</strong><br>
    Total Tuition: ₱<?= number_format($tuition, 2) ?><br>
    Misc Fees: ₱<?= number_format($misc_fees, 2) ?><br>
    <strong>Total Fees: ₱<?= number_format($total_fees, 2) ?></strong>
</div>