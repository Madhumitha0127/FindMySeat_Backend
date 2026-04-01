<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once "../config.php";

// Read JSON input
$input = json_decode(file_get_contents("php://input"), true);

if (!$input) {
    echo json_encode([
        "status" => false,
        "message" => "Invalid JSON input"
    ]);
    exit;
}

// Validate required fields
if (
    !isset($input['full_name']) ||
    !isset($input['department']) ||
    !isset($input['email']) ||
    !isset($input['password'])
) {
    echo json_encode([
        "status" => false,
        "message" => "full_name, department, email and password are required"
    ]);
    exit;
}

$full_name = $conn->real_escape_string($input['full_name']);
$department = $conn->real_escape_string($input['department']);
$email = $conn->real_escape_string($input['email']);
$password_hash = password_hash($input['password'], PASSWORD_BCRYPT);

// Check duplicate email
$checkQuery = $conn->query("SELECT id FROM teachers WHERE email='$email'");
if ($checkQuery->num_rows > 0) {
    echo json_encode([
        "status" => false,
        "message" => "Email already registered"
    ]);
    exit;
}

// Insert new teacher
$insertQuery = "
    INSERT INTO teachers (full_name, department, email, password)
    VALUES ('$full_name', '$department', '$email', '$password_hash')
";

if ($conn->query($insertQuery)) {
    echo json_encode([
        "status" => true,
        "message" => "Teacher registered successfully"
    ]);
} else {
    echo json_encode([
        "status" => false,
        "message" => "Something went wrong"
    ]);
}
?>

