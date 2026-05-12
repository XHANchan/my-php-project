<?php
require_once 'config.php';

header('Content-Type: application/json');

// Accept POST only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$load_id = $_POST['load_id'] ?? null;
$prelim = $_POST['prelim'] ?? null;
$midterm = $_POST['midterm'] ?? null;
$final = $_POST['final'] ?? null;

// Basic validation
if (!$load_id || $prelim === null || $midterm === null || $final === null) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
    exit;
}

$prelim = (float) $prelim;
$midterm = (float) $midterm;
$final = (float) $final;

if ($prelim < 0 || $prelim > 100 || $midterm < 0 || $midterm > 100 || $final < 0 || $final > 100) {
    echo json_encode(['success' => false, 'message' => 'Grades must be between 0 and 100.']);
    exit;
}

try {
    // Check if a grade record exists for this load_id
    $check = $pdo->prepare("SELECT COUNT(*) FROM student_grades WHERE load_id = ?");
    $check->execute([$load_id]);
    $exists = (int) $check->fetchColumn();

    if ($exists) {
        // Update existing record
        $stmt = $pdo->prepare("
            UPDATE student_grades
            SET prelim_grade = ?, midterm_grade = ?, final_grade = ?
            WHERE load_id = ?
        ");
        $stmt->execute([$prelim, $midterm, $final, $load_id]);
    } else {
        // Safety fallback: insert if somehow missing (shouldn't happen per UI logic)
        $stmt = $pdo->prepare("
            INSERT INTO student_grades (load_id, prelim_grade, midterm_grade, final_grade)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$load_id, $prelim, $midterm, $final]);
    }

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    // Log the real error server-side; return a safe message to the client
    error_log('Grade update error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
}