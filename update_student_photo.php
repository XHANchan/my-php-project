<?php
// update_student_photo.php
require 'config.php';

// No session_start() here - config.php already starts it

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Registrar') {
    die("Unauthorized access.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_picture'])) {

    $student_id = (int) ($_POST['student_id'] ?? 0);

    if ($student_id <= 0) {
        die("Invalid student ID");
    }

    $file = $_FILES['profile_picture'];
    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
    $max_size = 2 * 1024 * 1024; // 2MB

    if (!in_array($file['type'], $allowed_types)) {
        die("Only JPG and PNG files are allowed.");
    }

    if ($file['size'] > $max_size) {
        die("File is too large. Maximum size is 2MB.");
    }

    $upload_dir = "uploads/profile_pictures/";
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $new_filename = "student_" . $student_id . "_" . time() . "." . $file_ext;
    $target_path = $upload_dir . $new_filename;

    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        // Update database
        $stmt = $pdo->prepare("UPDATE students SET profile_picture = ? WHERE student_id = ?");
        $stmt->execute([$target_path, $student_id]);

        header("Location: print_transcript.php?student_id=$student_id&success=1");
        exit;
    } else {
        die("Failed to upload file.");
    }
}

die("Invalid request.");
?>