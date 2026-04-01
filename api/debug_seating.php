<?php
header("Content-Type: application/json");

require_once '../config.php';

// Check if table exists and show structure
$check = $conn->query("DESCRIBE seating_layout");
if (!$check) {
    echo json_encode([
        "error" => "Table seating_layout does not exist",
        "db_error" => $conn->error
    ]);
    exit;
}

echo json_encode([
    "status" => "Table exists",
    "columns" => [],
    "total_records" => 0,
    "sample_data" => []
], JSON_PRETTY_PRINT);

// Get columns
$columns = [];
while ($row = $check->fetch_assoc()) {
    $columns[] = $row['Field'];
}

// Count records
$countResult = $conn->query("SELECT COUNT(*) as count FROM seating_layout");
$countRow = $countResult->fetch_assoc();
$totalRecords = $countRow['count'];

// Get sample data
$sampleResult = $conn->query("SELECT * FROM seating_layout LIMIT 5");
$sampleData = [];
while ($row = $sampleResult->fetch_assoc()) {
    $sampleData[] = $row;
}

// Test query with specific roll number
$testRoll = $_GET['test_roll'] ?? '1001';
$testResult = $conn->query("SELECT * FROM seating_layout WHERE student_roll = '$testRoll'");
$testData = $testResult->fetch_assoc();

echo json_encode([
    "status" => "success",
    "table_exists" => true,
    "columns" => $columns,
    "total_records" => $totalRecords,
    "sample_data" => $sampleData,
    "test_query" => [
        "roll_tested" => $testRoll,
        "found" => $testData ? true : false,
        "data" => $testData
    ]
], JSON_PRETTY_PRINT);
?>
