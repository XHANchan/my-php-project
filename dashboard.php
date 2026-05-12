<?php
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'] ?? '';

switch ($role) {
    case 'Student':
        include 'dash_student.php';
        break;
    case 'Teacher':
        include 'dash_teacher.php';
        break;
    case 'Dean':
        include 'dash_dean.php';
        break;
    case 'Registrar':
        include 'dash_registrar.php';
        break;
    case 'Finance':
        include 'dash_finance.php';
        break;
    case 'Cashier':
        include 'dash_cashier.php';
        break;
    case 'Admin':
        include 'dash_admin.php';
        break;
    default:
        echo "Access denied. Invalid role: " . htmlspecialchars($role);
        echo "<br><a href='logout.php'>Logout</a>";
        exit;
}
?>