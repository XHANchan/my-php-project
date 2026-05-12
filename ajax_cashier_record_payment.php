<?php
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Cashier') {
    echo json_encode(['status' => 'error', 'message' => 'Access Denied.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

$student_id = $_POST['student_id'] ?? null;
$amount = $_POST['amount'] ?? null;
$payment_method = $_POST['method'] ?? null;
$school_year = $_POST['school_year'] ?? '2024-2025';
$semester = $_POST['semester'] ?? '1st Sem';

if (!$student_id || !$amount || !$payment_method) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields.']);
    exit;
}

$amount = (float) $amount;
if ($amount <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Amount must be greater than zero.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Generate unique receipt number: REC-YYYYMMDD-XXXXXX
    $receipt_number = 'REC-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));

    // Insert payment with sy/sem
    $stmt = $pdo->prepare("
        INSERT INTO payments 
            (student_id, amount, date, payment_method, receipt_number, school_year, semester)
        VALUES (?, ?, CURDATE(), ?, ?, ?, ?)
    ");
    $stmt->execute([$student_id, $amount, $payment_method, $receipt_number, $school_year, $semester]);

    // Check if balance row exists for this student + sy/sem
    $balCheck = $pdo->prepare("
        SELECT balance_id FROM student_balances 
        WHERE student_id  = ? 
          AND school_year = ? 
          AND semester    = ?
    ");
    $balCheck->execute([$student_id, $school_year, $semester]);
    $exists = $balCheck->fetch();

    if ($exists) {
        // Update total_paid; outstanding_balance is STORED GENERATED so it auto-updates
        $upd = $pdo->prepare("
            UPDATE student_balances 
            SET total_paid = total_paid + ?
            WHERE student_id  = ? 
              AND school_year = ? 
              AND semester    = ?
        ");
        $upd->execute([$amount, $student_id, $school_year, $semester]);
    } else {
        // Create balance row for this sy/sem
        $ins = $pdo->prepare("
            INSERT INTO student_balances 
                (student_id, school_year, semester, total_fees, total_paid)
            VALUES (?, ?, ?, 0, ?)
        ");
        $ins->execute([$student_id, $school_year, $semester, $amount]);
    }

    $pdo->commit();

    echo json_encode([
        'status' => 'success',
        'receipt_number' => $receipt_number,
        'amount' => number_format($amount, 2),
        'method' => $payment_method,
        'school_year' => $school_year,
        'semester' => $semester,
    ]);

} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('Payment error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Database error. Please try again.']);
}