<?php
require 'config.php';
$region = $_GET['region'] ?? '';

$stmt = $pdo->prepare("SELECT DISTINCT province FROM lookup_cities WHERE region = ? ORDER BY province");
$stmt->execute([$region]);

echo "<option value=''>Select Province</option>";
while ($row = $stmt->fetch()) {
    echo "<option value='" . htmlspecialchars($row['province']) . "'>" . htmlspecialchars($row['province']) . "</option>";
}
?>