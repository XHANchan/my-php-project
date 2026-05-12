<?php
require_once 'config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    die("<div class='alert alert-danger text-center mt-5 p-5'>Access Denied. Admin Only.</div>");
}

// Handle Approve / Reject
if (isset($_GET['action']) && isset($_GET['user_id'])) {
    $user_id = (int) $_GET['user_id'];
    $action = $_GET['action'];

    if (in_array($action, ['approve', 'reject'])) {
        $status = $action === 'approve' ? 'Active' : 'Rejected';
        $pdo->prepare("UPDATE users SET status = ? WHERE user_id = ?")
            ->execute([$status, $user_id]);
        header("Location: dash_admin.php?refreshed=1");
        exit;
    }
}

// Fetch Pending Users
$pending_users = [];
try {
    $pending_users = $pdo->query("
        SELECT u.user_id, u.username, u.role, u.status, u.created_at,
               COALESCE(s.full_name, t.full_name, 'N/A') as full_name
        FROM users u 
        LEFT JOIN students s ON u.linked_id = s.student_id AND u.role = 'Student'
        LEFT JOIN teachers t ON u.linked_id = t.teacher_id 
        WHERE u.status = 'Pending' 
        ORDER BY u.created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    echo "<div class='alert alert-warning'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>

<body class="bg-light">

    <div class="container mt-4">

        <h2>👨‍💼 Admin Dashboard - Pending Registrations</h2>

        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h5>Pending User Registrations (<?= count($pending_users) ?>)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($pending_users)): ?>
                    <div class="alert alert-success text-center py-5">
                        No pending registrations at the moment.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th>Role</th>
                                    <th>Name</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_users as $u): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($u['username']) ?></td>
                                        <td><?= htmlspecialchars($u['role']) ?></td>
                                        <td><?= htmlspecialchars($u['full_name']) ?></td>
                                        <td><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                                        <td>
                                            <a href="?action=approve&user_id=<?= $u['user_id'] ?>"
                                                class="btn btn-sm btn-success"
                                                onclick="return confirm('Approve this user?')">Approve</a>
                                            <a href="?action=reject&user_id=<?= $u['user_id'] ?>" class="btn btn-sm btn-danger"
                                                onclick="return confirm('Reject this user?')">Reject</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function goBackToHome() {
            window.location.href = 'dashboard.php';
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>