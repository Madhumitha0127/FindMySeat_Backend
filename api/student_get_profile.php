<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once "../config.php";

$input = json_decode(file_get_contents("php://input"), true);

$roll_no = $input['roll_no'] ?? '';

if (empty($roll_no)) {
    echo json_encode([
        "success" => false,
        "message" => "Roll number is required"
    ]);
    exit;
}

$sql = "SELECT id, full_name, roll_no, email, department, year, profile_image 
        FROM students WHERE roll_no=? LIMIT 1";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode([
        "success" => false,
        "message" => "Prepare failed: " . $conn->error
    ]);
    exit;
}

$stmt->bind_param("s", $roll_no);

if (!$stmt->execute()) {
    echo json_encode([
        "success" => false,
        "message" => "Execute failed: " . $stmt->error
    ]);
    exit;
}

$result = $stmt->get_result();

if ($result && $result->num_rows == 1) {
    $student = $result->fetch_assoc();
    echo json_encode([
        "success" => true,
        "data" => $student
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Student not found"
    ]);
}

$stmt->close();
?>
