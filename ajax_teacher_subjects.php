<?php
require_once 'config.php';
header('Content-Type: application/json');

$teacher_id = $_SESSION['linked_id'] ?? 0;
if (!$teacher_id) {
    echo json_encode([]);
    exit;
}

$sy = trim($_GET['sy'] ?? '');
$sem = trim($_GET['sem'] ?? '');

$where = "WHERE ta.teacher_id = ?";
$params = [$teacher_id];

if ($sy !== '') {
    $where .= " AND ta.school_year = ?";
    $params[] = $sy;
}
if ($sem !== '') {
    $where .= " AND ta.semester = ?";
    $params[] = $sem;
}

$stmt = $pdo->prepare("
    SELECT DISTINCT 
        ta.school_year,
        ta.semester,
        ta.assignment_id, 
        s.subject_code, 
        s.DESC AS subject_name
    FROM teacher_assignments ta
    JOIN subjects s ON ta.subject_id = s.subject_id
    $where
    ORDER BY ta.school_year DESC, ta.semester, s.subject_code
");

$stmt->execute($params);
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));