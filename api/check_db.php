<?php
require_once '../config.php';

// Show all tables
$tables = $conn->query("SHOW TABLES");
$tableList = [];
while ($row = $tables->fetch_row()) {
    $tableList[] = $row[0];
}

header("Content-Type: application/json");
echo json_encode([
    "all_tables" => $tableList
], JSON_PRETTY_PRINT);
?>

