<?php
require_once 'config.php';

/* ══════════════════════════════════════════
   GET — Search & render the edit form
══════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $query = trim($_GET['query'] ?? '');

    $stmt = $pdo->prepare("
        SELECT student_id, full_name, birthdate, gender, civil_status, contact_no, email,
               region, province, city, religion, ethnicity, dialect,
               guardian_name, guardian_contact, guardian_relationship, guardian_address
        FROM students
        WHERE student_id = ? OR full_name LIKE ?
        LIMIT 1
    ");
    $stmt->execute([$query, "%$query%"]);
    $student = $stmt->fetch();

    if (!$student) {
        echo "
        <div style='text-align:center; padding:40px 0;'>
            <div style='width:48px;height:48px;border-radius:50%;background:#fbeaf0;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;'>
                <svg width='20' height='20' fill='none' viewBox='0 0 24 24' stroke='#d4537e' stroke-width='1.8'>
                    <path stroke-linecap='round' stroke-linejoin='round' d='M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z'/>
                </svg>
            </div>
            <p style='font-size:14px;color:#6b7a9b;'>No student found matching <strong style=\"color:#0d1b3e;\">" . htmlspecialchars($query) . "</strong>. Try a different name or ID.</p>
        </div>";
        exit;
    }

    // Generate initials for avatar
    $words = array_filter(explode(' ', trim($student['full_name'])));
    $initials = strtoupper(implode('', array_map(fn($w) => $w[0], array_slice($words, 0, 2))));

    $avatar_colors = [
        ['bg' => '#eeedfe', 'color' => '#3c3489'],
        ['bg' => '#e1f5ee', 'color' => '#0f6e56'],
        ['bg' => '#faeeda', 'color' => '#633806'],
        ['bg' => '#e6f1fb', 'color' => '#185fa5'],
        ['bg' => '#fbeaf0', 'color' => '#72243e'],
    ];
    $ac = $avatar_colors[$student['student_id'] % count($avatar_colors)];
    ?>

    <style>
        .ef-wrap {
            font-family: 'DM Sans', sans-serif;
        }

        .ef-student-header {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 16px 20px;
            background: #f8f9fd;
            border-radius: 10px;
            margin-bottom: 24px;
            border: 1px solid #e2e7f3;
        }

        .ef-avatar {
            width: 46px;
            height: 46px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            font-weight: 500;
            flex-shrink: 0;
            background:
                <?= $ac['bg'] ?>
            ;
            color:
                <?= $ac['color'] ?>
            ;
        }

        .ef-student-name {
            font-size: 15px;
            font-weight: 500;
            color: #0d1b3e;
        }

        .ef-student-id {
            font-size: 12px;
            color: #6b7a9b;
            margin-top: 2px;
        }

        .ef-section-label {
            font-size: 10px;
            font-weight: 500;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: #6b7a9b;
            margin-bottom: 14px;
            padding-bottom: 8px;
            border-bottom: 1px solid #e2e7f3;
        }

        .ef-grid {
            display: grid;
            gap: 14px;
            margin-bottom: 24px;
        }

        .ef-grid-2 {
            grid-template-columns: 1fr 1fr;
        }

        .ef-grid-3 {
            grid-template-columns: 1fr 1fr 1fr;
        }

        .ef-grid-1 {
            grid-template-columns: 1fr;
        }

        .ef-field label {
            display: block;
            font-size: 12px;
            font-weight: 500;
            color: #6b7a9b;
            margin-bottom: 5px;
        }

        .ef-field input,
        .ef-field select {
            width: 100%;
            height: 40px;
            border: 1.5px solid #e2e7f3;
            border-radius: 9px;
            padding: 0 12px;
            font-size: 14px;
            font-family: 'DM Sans', sans-serif;
            color: #0d1b3e;
            background: #fff;
            outline: none;
            transition: border-color .15s, box-shadow .15s;
            appearance: none;
        }

        .ef-field input:focus,
        .ef-field select:focus {
            border-color: #4f8ef7;
            box-shadow: 0 0 0 3px rgba(79, 142, 247, .1);
        }

        .ef-field input::placeholder {
            color: #b0b8d0;
        }

        .ef-field select {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%236b7a9b' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            padding-right: 32px;
        }

        .ef-submit {
            width: 100%;
            height: 44px;
            background: #0d1b3e;
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'DM Sans', sans-serif;
            font-weight: 500;
            cursor: pointer;
            transition: background .15s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .ef-submit:hover {
            background: #1e3060;
        }

        .ef-alert {
            padding: 12px 16px;
            border-radius: 9px;
            font-size: 13px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .ef-alert.success {
            background: #e1f5ee;
            color: #0f6e56;
            border: 1px solid #9fe1cb;
        }

        .ef-alert.danger {
            background: #fbeaf0;
            color: #99355 6;
            border: 1px solid #f4c0d1;
        }

        @media (max-width: 600px) {

            .ef-grid-2,
            .ef-grid-3 {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="ef-wrap">
        <div id="ef-feedback"></div>

        <!-- Student header -->
        <div class="ef-student-header">
            <div class="ef-avatar"><?= $initials ?></div>
            <div>
                <div class="ef-student-name"><?= htmlspecialchars($student['full_name']) ?></div>
                <div class="ef-student-id">Student ID: <?= htmlspecialchars($student['student_id']) ?></div>
            </div>
        </div>

        <form id="editStudentForm">
            <input type="hidden" name="student_id" value="<?= $student['student_id'] ?>">

            <!-- Personal Information -->
            <p class="ef-section-label">Personal Information</p>
            <div class="ef-grid ef-grid-2">
                <div class="ef-field" style="grid-column:1/-1;">
                    <label>Full Name</label>
                    <input type="text" name="full_name" value="<?= htmlspecialchars($student['full_name']) ?>" required
                        placeholder="Full legal name">
                </div>
                <div class="ef-field">
                    <label>Birthdate</label>
                    <input type="date" name="birthdate" value="<?= $student['birthdate'] ?>">
                </div>
                <div class="ef-field">
                    <label>Email Address</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($student['email'] ?? '') ?>"
                        placeholder="email@example.com">
                </div>
            </div>

            <div class="ef-grid ef-grid-3">
                <div class="ef-field">
                    <label>Gender</label>
                    <select name="gender">
                        <option value="Male" <?= ($student['gender'] ?? '') == 'Male' ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= ($student['gender'] ?? '') == 'Female' ? 'selected' : '' ?>>Female</option>
                    </select>
                </div>
                <div class="ef-field">
                    <label>Civil Status</label>
                    <select name="civil_status">
                        <option value="Single" <?= ($student['civil_status'] ?? '') == 'Single' ? 'selected' : '' ?>>Single
                        </option>
                        <option value="Married" <?= ($student['civil_status'] ?? '') == 'Married' ? 'selected' : '' ?>>Married
                        </option>
                    </select>
                </div>
                <div class="ef-field">
                    <label>Contact No.</label>
                    <input type="text" name="contact_no" value="<?= htmlspecialchars($student['contact_no'] ?? '') ?>"
                        placeholder="09XX XXX XXXX">
                </div>
            </div>

            <!-- Guardian Information -->
            <p class="ef-section-label" style="margin-top:8px;">Guardian Information</p>
            <div class="ef-grid ef-grid-2">
                <div class="ef-field">
                    <label>Guardian Name</label>
                    <input type="text" name="guardian_name" value="<?= htmlspecialchars($student['guardian_name'] ?? '') ?>"
                        placeholder="Full name">
                </div>
                <div class="ef-field">
                    <label>Guardian Contact</label>
                    <input type="text" name="guardian_contact"
                        value="<?= htmlspecialchars($student['guardian_contact'] ?? '') ?>" placeholder="09XX XXX XXXX">
                </div>
            </div>

            <button type="submit" class="ef-submit">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                Update Student Information
            </button>
        </form>
    </div>

    <script>
        document.getElementById('editStudentForm').addEventListener('submit', function (e) {
            e.preventDefault();
            const btn = this.querySelector('.ef-submit');
            const feedback = document.getElementById('ef-feedback');

            btn.disabled = true;
            btn.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation:ef-spin .7s linear infinite"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg> Saving…';

            const data = new FormData(this);

            fetch('ajax_registrar_update_student.php', { method: 'POST', body: data })
                .then(r => r.text())
                .then(html => {
                    // Try to detect success/failure from the returned HTML
                    const isSuccess = html.toLowerCase().includes('success') || html.toLowerCase().includes('updated');
                    feedback.innerHTML = `
                    <div class="ef-alert ${isSuccess ? 'success' : 'danger'}">
                        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            ${isSuccess
                        ? '<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>'
                        : '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>'}
                        </svg>
                        ${isSuccess ? 'Student information updated successfully.' : 'Update failed. Please try again.'}
                    </div>`;
                    btn.disabled = false;
                    btn.innerHTML = '<svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg> Update Student Information';
                    setTimeout(() => feedback.innerHTML = '', 4000);
                })
                .catch(() => {
                    feedback.innerHTML = '<div class="ef-alert danger">Network error. Please check your connection.</div>';
                    btn.disabled = false;
                    btn.innerHTML = 'Update Student Information';
                });
        });
    </script>

    <style>
        @keyframes ef-spin {
            to {
                transform: rotate(360deg);
            }
        }
    </style>

    <?php
    exit;
}

/* ══════════════════════════════════════════
   POST — Update student record
══════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = (int) ($_POST['student_id'] ?? 0);

    if (!$student_id) {
        echo "<div class='ef-alert danger'>Invalid student ID.</div>";
        exit;
    }

    $stmt = $pdo->prepare("
        UPDATE students SET
            full_name       = ?,
            birthdate       = ?,
            gender          = ?,
            civil_status    = ?,
            contact_no      = ?,
            email           = ?,
            guardian_name   = ?,
            guardian_contact = ?
        WHERE student_id = ?
    ");

    $success = $stmt->execute([
        $_POST['full_name'] ?? '',
        $_POST['birthdate'] ?? null,
        $_POST['gender'] ?? '',
        $_POST['civil_status'] ?? '',
        $_POST['contact_no'] ?? '',
        $_POST['email'] ?? '',
        $_POST['guardian_name'] ?? '',
        $_POST['guardian_contact'] ?? '',
        $student_id,
    ]);

    echo $success
        ? "<div class='ef-alert success'>Student information updated successfully.</div>"
        : "<div class='ef-alert danger'>Failed to update. Please try again.</div>";
}
?>