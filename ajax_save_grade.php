<?php
require_once 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SESSION['role'] ?? '') !== 'Teacher') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$load_id = (int) ($data['load_id'] ?? 0);

if ($load_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid load_id']);
    exit;
}

$prelim = ($data['prelim'] === '' || $data['prelim'] === null) ? null : (float) $data['prelim'];
$midterm = ($data['midterm'] === '' || $data['midterm'] === null) ? null : (float) $data['midterm'];
$final = ($data['final'] === '' || $data['final'] === null) ? null : (float) $data['final'];

// validate range
foreach (['prelim' => $prelim, 'midterm' => $midterm, 'final' => $final] as $field => $val) {
    if ($val !== null && ($val < 0 || $val > 100)) {
        echo json_encode(['status' => 'error', 'message' => ucfirst($field) . ' must be 0–100']);
        exit;
    }
}

// compute average and remarks only if all 3 are present
$average = null;
$remarks = null;
if ($prelim !== null && $midterm !== null && $final !== null) {
    $average = round(($prelim + $midterm + $final) / 3, 2);
    $remarks = $average >= 75 ? 'PASSED' : 'FAILED';
}

try {
    $check = $pdo->prepare("SELECT grade_id FROM student_grades WHERE load_id = ?");
    $check->execute([$load_id]);

    if ($check->fetch()) {
        $pdo->prepare("
            UPDATE student_grades
            SET prelim_grade = ?, midterm_grade = ?, final_grade = ?,
                average_grade = ?, remarks = ?
            WHERE load_id = ?
        ")->execute([$prelim, $midterm, $final, $average, $remarks, $load_id]);
    } else {
        $pdo->prepare("
            INSERT INTO student_grades (load_id, prelim_grade, midterm_grade, final_grade, average_grade, remarks)
            VALUES (?, ?, ?, ?, ?, ?)
        ")->execute([$load_id, $prelim, $midterm, $final, $average, $remarks]);
    }

    echo json_encode([
        'status' => 'success',
        'average' => $average !== null ? number_format($average, 2) : null,
        'remarks' => $remarks
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}