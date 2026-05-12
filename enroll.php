<?php
require 'config.php';

// Fetch lookup data
$courses = $pdo->query("SELECT course_id, course_code, course_name FROM courses WHERE is_active = 1 ORDER BY course_name")->fetchAll();
$regions = $pdo->query("SELECT DISTINCT region FROM lookup_cities ORDER BY region")->fetchAll();
$religions = $pdo->query("SELECT religion FROM religions ORDER BY religion")->fetchAll();
$ethnicities = $pdo->query("SELECT ethnicname FROM ethnicity ORDER BY ethnicname")->fetchAll();
$dialects = $pdo->query("SELECT dialects FROM dialects ORDER BY dialects")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enroll Now - Penguin University</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .top-bar {
            background: #003087;
            color: white;
            font-size: 0.9rem;
            padding: 8px 0;
        }

        .navbar {
            background: #003087 !important;
        }

        .penguin-logo {
            height: 45px;
        }

        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #003087;
            margin: 25px 0 15px;
        }
    </style>
</head>

<body>

    <!-- Top Contact Bar -->
    <div class="top-bar">
        <div class="container">
            <div class="row align-items-center text-center text-md-start">
                <div class="col-md-4 mb-2 mb-md-0"><i class="bi bi-telephone-fill"></i> CALL US <strong>+63
                        909-582-1194</strong></div>
                <div class="col-md-4 mb-2 mb-md-0"><i class="bi bi-envelope-fill"></i> EMAIL US
                    <strong>support@penguinuniversity.com</strong></div>
                <div class="col-md-4 text-md-end"><i class="bi bi-geo-alt-fill"></i> General Santos City, Philippines
                </div>
            </div>
        </div>
    </div>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <img src="penguin.png" class="penguin-logo me-2" alt="Penguin University Logo">
                <span class="fw-bold fs-4">Penguin University</span>
            </a>
            <a href="index.php" class="btn btn-light">Back to Home</a>
        </div>
    </nav>

    <!-- Enrollment Form -->
    <section class="py-5 bg-white">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="card shadow-lg">
                        <div class="card-header bg-primary text-white text-center py-3">
                            <h3><i class="bi bi-pencil-square me-2"></i>Student Enrollment Form</h3>
                        </div>
                        <div class="card-body p-4">

                            <form method="POST" action="process_enrollment.php">

                                <!-- Personal Information -->
                                <h5 class="section-title">Personal Information</h5>
                                <div class="row g-3">
                                    <div class="col-md-12">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" name="full_name" class="form-control" required>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label">Birthdate</label>
                                        <input type="date" name="birthdate" class="form-control" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Gender</label>
                                        <select name="gender" class="form-select" required>
                                            <option value="">Select Gender</option>
                                            <option value="Male">Male</option>
                                            <option value="Female">Female</option>
                                            <option value="Other">Other</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Civil Status</label>
                                        <select name="civil_status" class="form-select" required>
                                            <option value="">Select Status</option>
                                            <option value="Single">Single</option>
                                            <option value="Married">Married</option>
                                            <option value="Widowed">Widowed</option>
                                            <option value="Separated">Separated</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Contact Number</label>
                                        <input type="text" name="contact_no" class="form-control" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Email Address</label>
                                        <input type="email" name="email" class="form-control" required>
                                    </div>

                                    <!-- Region, Province, City -->
                                    <div class="col-md-4">
                                        <label class="form-label">Region</label>
                                        <select name="region" id="region" class="form-select" required>
                                            <option value="">Select Region</option>
                                            <?php foreach ($regions as $r): ?>
                                                <option value="<?= htmlspecialchars($r['region']) ?>">
                                                    <?= htmlspecialchars($r['region']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Province</label>
                                        <select name="province" id="province" class="form-select" required>
                                            <option value="">Select Province</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">City/Municipality</label>
                                        <select name="city" id="city" class="form-select" required>
                                            <option value="">Select City</option>
                                        </select>
                                    </div>

                                    <!-- Religion, Ethnicity, Dialect -->
                                    <div class="col-md-4">
                                        <label class="form-label">Religion</label>
                                        <select name="religion" class="form-select">
                                            <option value="">Select Religion</option>
                                            <?php foreach ($religions as $rel): ?>
                                                <option value="<?= htmlspecialchars($rel['religion']) ?>">
                                                    <?= htmlspecialchars($rel['religion']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Ethnicity</label>
                                        <select name="ethnicity" class="form-select">
                                            <option value="">Select Ethnicity</option>
                                            <?php foreach ($ethnicities as $eth): ?>
                                                <option value="<?= htmlspecialchars($eth['ethnicname']) ?>">
                                                    <?= htmlspecialchars($eth['ethnicname']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Dialect</label>
                                        <select name="dialect" class="form-select">
                                            <option value="">Select Dialect</option>
                                            <?php foreach ($dialects as $d): ?>
                                                <option value="<?= htmlspecialchars($d['dialects']) ?>">
                                                    <?= htmlspecialchars($d['dialects']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- Guardian Information -->
                                <h5 class="section-title mt-5">Guardian / Parent Information</h5>
                                <div class="row g-3">
                                    <div class="col-md-12">
                                        <label class="form-label">Guardian's Full Name</label>
                                        <input type="text" name="guardian_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Guardian's Contact Number</label>
                                        <input type="text" name="guardian_contact" class="form-control" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Relationship to Student</label>
                                        <select name="guardian_relationship" class="form-select" required>
                                            <option value="">Select Relationship</option>
                                            <option value="Mother">Mother</option>
                                            <option value="Father">Father</option>
                                            <option value="Guardian">Legal Guardian</option>
                                            <option value="Sibling">Sibling</option>
                                            <option value="Other">Other</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Guardian's Address (if different)</label>
                                        <textarea name="guardian_address" class="form-control" rows="2"></textarea>
                                    </div>
                                </div>

                                <!-- Course -->
                                <h5 class="section-title mt-5">Program / Course</h5>
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label">Choose Program</label>
                                        <select name="course_id" class="form-select" required>
                                            <option value="">Select Course</option>
                                            <?php foreach ($courses as $course): ?>
                                                <option value="<?= $course['course_id'] ?>">
                                                    <?= htmlspecialchars($course['course_code'] . " - " . $course['course_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-success btn-lg w-100 mt-5">
                                    SUBMIT ENROLLMENT APPLICATION
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Dynamic Province & City -->
    <script>
        document.getElementById('region').addEventListener('change', function () {
            const region = this.value;
            const provinceSelect = document.getElementById('province');
            provinceSelect.innerHTML = '<option value="">Loading provinces...</option>';

            fetch(`get_provinces.php?region=${encodeURIComponent(region)}`)
                .then(r => r.text())
                .then(html => provinceSelect.innerHTML = html);
        });

        document.getElementById('province').addEventListener('change', function () {
            const province = this.value;
            const citySelect = document.getElementById('city');
            citySelect.innerHTML = '<option value="">Loading cities...</option>';

            fetch(`get_cities.php?province=${encodeURIComponent(province)}`)
                .then(r => r.text())
                .then(html => citySelect.innerHTML = html);
        });
    </script>
</body>

</html>