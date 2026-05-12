<?php
require 'config.php';
if ($_SESSION['role'] !== 'Dean')
    die("Access Denied");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Subjects - Dean</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .top-bar {
            background: #1a1a2e;
            color: white;
            padding: 12px 0;
        }
    </style>
</head>

<body class="bg-light">

    <!-- Top Navigation Bar -->
    <div class="top-bar">
        <div class="container d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Manage Subjects</h4>
            <a href="dash_dean.php" class="btn btn-light">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <div class="container py-5">

        <!-- Add New Subject -->
        <form method="POST" action="ajax_dean_actions.php" class="row g-3 mb-5 card p-4 shadow-sm">
            <input type="hidden" name="action" value="add_subject">
            <div class="col-md-3">
                <input type="text" name="subject_code" class="form-control" placeholder="Subject Code" required>
            </div>
            <div class="col-md-6">
                <input type="text" name="subject_name" class="form-control" placeholder="Subject Name" required>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-success w-100">Add Subject</button>
            </div>
        </form>

        <!-- Subjects Table -->
        <table class="table table-bordered table-hover">
            <thead class="table-dark">
                <tr>
                    <th>Subject Code</th>
                    <th>Subject Name</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subjects as $sub):
                    $subName = htmlspecialchars($sub['DESC'] ?? ''); ?>
                    <tr id="subject-row-<?= $sub['subject_id'] ?>">
                        <!-- VIEW MODE -->
                        <td class="view-mode"><?= htmlspecialchars($sub['subject_code']) ?></td>
                        <td class="view-mode"><?= $subName ?></td>
                        <td class="view-mode">
                            <button class="btn btn-sm btn-primary"
                                onclick="editSubject(<?= $sub['subject_id'] ?>)">Edit</button>
                            <form method="POST" action="ajax_dean_actions.php" style="display:inline"
                                onsubmit="return confirm('Delete this subject?')">
                                <input type="hidden" name="action" value="delete_subject">
                                <input type="hidden" name="subject_id" value="<?= $sub['subject_id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        </td>

                        <!-- EDIT MODE -->
                        <td class="edit-mode" style="display:none" colspan="3">
                            <form method="POST" action="ajax_dean_actions.php" class="row g-2 align-items-center">
                                <input type="hidden" name="action" value="edit_subject">
                                <input type="hidden" name="subject_id" value="<?= $sub['subject_id'] ?>">
                                <div class="col-md-4">
                                    <input type="text" name="subject_code" class="form-control form-control-sm"
                                        value="<?= htmlspecialchars($sub['subject_code']) ?>" required>
                                </div>
                                <div class="col-md-5">
                                    <input type="text" name="subject_name" class="form-control form-control-sm"
                                        value="<?= $subName ?>" required>
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-sm btn-success">Save</button>
                                    <button type="button" class="btn btn-sm btn-secondary"
                                        onclick="cancelEditSubject(<?= $sub['subject_id'] ?>)">Cancel</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    </div>

</body>

</html>