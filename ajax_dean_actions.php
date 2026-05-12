<?php
require_once 'config.php';

if ($_SESSION['role'] !== 'Dean') {
    http_response_code(403);
    exit('Unauthorized');
}

$action = $_POST['action'] ?? '';

switch ($action) {

    // ── COURSES ──
    case 'add_course':
        $code = trim($_POST['course_code'] ?? '');
        $name = trim($_POST['course_name'] ?? '');
        $years = (int) ($_POST['duration_years'] ?? 4);
        if ($code && $name) {
            $pdo->prepare("INSERT INTO courses (course_code, course_name, duration_years) VALUES (?, ?, ?)")
                ->execute([$code, $name, $years]);
        }
        header("Location: dean_courses.php?tab=courses");
        exit;

    case 'edit_course':
        $id = (int) $_POST['course_id'];
        $code = trim($_POST['course_code'] ?? '');
        $name = trim($_POST['course_name'] ?? '');
        $years = (int) ($_POST['duration_years'] ?? 4);
        if ($id && $code && $name) {
            $pdo->prepare("UPDATE courses SET course_code=?, course_name=?, duration_years=? WHERE course_id=?")
                ->execute([$code, $name, $years, $id]);
        }
        header("Location: dean_courses.php?tab=courses");
        exit;

    case 'delete_course':
        $id = (int) $_POST['course_id'];
        if ($id) {
            $pdo->prepare("DELETE FROM courses WHERE course_id=?")->execute([$id]);
        }
        header("Location: dean_courses.php?tab=courses");
        exit;

    // ── SUBJECTS ──
    case 'add_subject':
        $code = trim($_POST['subject_code'] ?? '');
        $name = trim($_POST['subject_name'] ?? '');
        if ($code && $name) {
            $pdo->prepare("INSERT INTO subjects (subject_code, `DESC`) VALUES (?, ?)")
                ->execute([$code, $name]);
        }
        header("Location: dean_courses.php?tab=subjects");
        exit;

    case 'edit_subject':
        $id = (int) $_POST['subject_id'];
        $code = trim($_POST['subject_code'] ?? '');
        $name = trim($_POST['subject_name'] ?? '');
        if ($id && $code && $name) {
            $pdo->prepare("UPDATE subjects SET subject_code=?, `DESC`=? WHERE subject_id=?")
                ->execute([$code, $name, $id]);
        }
        header("Location: dean_courses.php?tab=subjects");
        exit;

    case 'delete_subject':
        $id = (int) $_POST['subject_id'];
        if ($id) {
            $pdo->prepare("DELETE FROM subjects WHERE subject_id=?")->execute([$id]);
        }
        header("Location: dean_courses.php?tab=subjects");
        exit;

    // ── COURSE SUBJECTS ──
    case 'add_course_subject':
        $course_id = (int) $_POST['course_id'];
        $subject_id = (int) $_POST['subject_id'];
        $units = (int) ($_POST['subject_units'] ?? 3);
        if ($course_id && $subject_id) {
            $check = $pdo->prepare("SELECT COUNT(*) FROM course_subjects WHERE course_id=? AND subject_id=?");
            $check->execute([$course_id, $subject_id]);
            if ($check->fetchColumn() == 0) {
                $pdo->prepare("INSERT INTO course_subjects (course_id, subject_id, subject_units) VALUES (?,?,?)")
                    ->execute([$course_id, $subject_id, $units]);
            }
        }
        header("Location: dean_courses.php?tab=byyear");
        exit;

    case 'remove_course_subject':
        $course_subject_id = (int) $_POST['course_subject_id'];
        if ($course_subject_id) {
            $pdo->prepare("DELETE FROM course_subjects WHERE course_subject_id=?")->execute([$course_subject_id]);
        }
        header("Location: dean_courses.php?tab=byyear");
        exit;

    default:
        header("Location: dean_courses.php");
        exit;
}