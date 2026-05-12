<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_SESSION['role'] === 'Registrar') {
    $enrollment_id = (int) $_POST['enrollment_id'];
    $action = $_POST['action']; // approve or reject

    if ($action === 'approve') {
        // Update enrollment status
        $stmt = $pdo->prepare("UPDATE student_enrollments SET status = 'Active' WHERE enrollment_id = ?");
        $stmt->execute([$enrollment_id]);

        // Get student_id
        $studentStmt = $pdo->prepare("SELECT student_id FROM student_enrollments WHERE enrollment_id = ?");
        $studentStmt->execute([$enrollment_id]);
        $student_id = $studentStmt->fetchColumn();

        if ($student_id) {
            // Create or update balance record
            $pdo->prepare("INSERT INTO student_balances (student_id, total_fees, total_paid) 
                           VALUES (?, 0.00, 0.00)
                           ON DUPLICATE KEY UPDATE total_fees = VALUES(total_fees)")
                ->execute([$student_id]);
        }

        echo "Approved";
    } elseif ($action === 'reject') {
        $stmt = $pdo->prepare("UPDATE student_enrollments SET status = 'Rejected' WHERE enrollment_id = ?");
        $stmt->execute([$enrollment_id]);
        echo "Rejected";
    }
} else {
    echo "Unauthorized";
}
?>