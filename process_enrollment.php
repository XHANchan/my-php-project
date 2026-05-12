<?php
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $birthdate = $_POST['birthdate'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $civil_status = $_POST['civil_status'] ?? '';
    $contact_no = trim($_POST['contact_no'] ?? '');
    $email = trim($_POST['email'] ?? '');

    $region = trim($_POST['region'] ?? '');
    $province = trim($_POST['province'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $religion = trim($_POST['religion'] ?? '');
    $ethnicity = trim($_POST['ethnicity'] ?? '');
    $dialect = trim($_POST['dialect'] ?? '');

    // Guardian fields
    $guardian_name = trim($_POST['guardian_name'] ?? '');
    $guardian_contact = trim($_POST['guardian_contact'] ?? '');
    $guardian_relationship = trim($_POST['guardian_relationship'] ?? '');
    $guardian_address = trim($_POST['guardian_address'] ?? '');

    $course_id = (int) ($_POST['course_id'] ?? 0);

    try {
        // Insert Student
        $stmt = $pdo->prepare("INSERT INTO students 
            (full_name, birthdate, gender, civil_status, contact_no, email, 
             region, province, city, religion, ethnicity, dialect, 
             guardian_name, guardian_contact, guardian_relationship, guardian_address) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->execute([
            $full_name,
            $birthdate,
            $gender,
            $civil_status,
            $contact_no,
            $email,
            $region,
            $province,
            $city,
            $religion,
            $ethnicity,
            $dialect,
            $guardian_name,
            $guardian_contact,
            $guardian_relationship,
            $guardian_address
        ]);

        $student_id = $pdo->lastInsertId();

        // Generate Reference Number
        $ref = "MC-" . date('Y') . "-" . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);

        // Insert Enrollment
        $pdo->prepare("INSERT INTO student_enrollments 
            (student_id, course_id, enrollment_reference, enrollment_date, status) 
            VALUES (?, ?, ?, CURDATE(), 'Pending')")
            ->execute([$student_id, $course_id, $ref]);

        // Create User Account with FIXED PASSWORD "Penguin2026"
        $fixed_password = "Penguin2026";
        $hash = password_hash($fixed_password, PASSWORD_DEFAULT);

        $pdo->prepare("INSERT INTO users (username, password_hash, role, linked_id) 
                       VALUES (?, ?, 'Student', ?)")
            ->execute(["stud" . $student_id, $hash, $student_id]);

        // ==================== SUCCESS PAGE ====================
        ?>
        <!DOCTYPE html>
        <html lang="en">

        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Enrollment Successful - Penguin University</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
            <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
            <style>
                body {
                    background: linear-gradient(135deg, #003087, #0050c0);
                    color: white;
                    min-height: 100vh;
                    display: flex;
                    align-items: center;
                }

                .success-card {
                    background: white;
                    color: #333;
                    border-radius: 15px;
                    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
                }
            </style>
        </head>

        <body>
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="success-card p-5 text-center">
                            <i class="bi bi-check-circle-fill text-success" style="font-size: 4.5rem;"></i>
                            <h2 class="mt-4 text-success">Enrollment Successful!</h2>
                            <hr>

                            <h4>Your Reference Number:</h4>
                            <h3 class="text-primary fw-bold"><?= $ref ?></h3>

                            <div class="mt-4 p-4 bg-light rounded">
                                <h5>Your Login Credentials</h5>
                                <p><strong>Username:</strong> <span class="text-primary">stud<?= $student_id ?></span></p>
                                <p><strong>Password:</strong> <span class="text-primary fw-bold">Penguin2026</span></p>
                                <small class="text-muted">Please save these credentials. You can change your password after
                                    logging in.</small>
                            </div>

                            <div class="mt-5">
                                <a href="login.php" class="btn btn-primary btn-lg px-5">
                                    Go to Login Page →
                                </a>
                            </div>

                            <p class="mt-4 text-muted small">
                                Thank you for choosing Penguin University!<br>
                                Our team will review your enrollment soon.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </body>

        </html>
        <?php

    } catch (Exception $e) {
        echo "<div class='alert alert-danger text-center mt-5'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
} else {
    header("Location: enroll.php");
    exit;
}
?>