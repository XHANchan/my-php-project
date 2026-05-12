<?php
require 'config.php';
$province = $_GET['province'] ?? '';

$stmt = $pdo->prepare("SELECT city_municipality, zipcode FROM lookup_cities WHERE province = ? ORDER BY city_municipality");
$stmt->execute([$province]);

echo "<option value=''>Select City/Municipality</option>";
while ($row = $stmt->fetch()) {
    echo "<option value='" . htmlspecialchars($row['city_municipality']) . "' data-zip='" . htmlspecialchars($row['zipcode']) . "'>"
        . htmlspecialchars($row['city_municipality']) . "</option>";
}
?>