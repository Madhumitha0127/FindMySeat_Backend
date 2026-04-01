<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once "../config.php";

// Read input JSON
$input = json_decode(file_get_contents("php://input"), true);

if (!$input) {
    echo json_encode([
        "status" => false,
        "message" => "Invalid JSON input"
    ]);
    exit;
}

if (!isset($input['email']) || !isset($input['password'])) {
    echo json_encode([
        "status" => false,
        "message" => "email and password are required"
    ]);
    exit;
}

$email = $conn->real_escape_string($input['email']);
$password = $input['password'];

// Fetch teacher
$query = $conn->query("SELECT * FROM teachers WHERE email='$email' LIMIT 1");

if ($query->num_rows == 0) {
    echo json_encode([
        "status" => false,
        "message" => "Email not found"
    ]);
    exit;
}

$user = $query->fetch_assoc();

// Verify password
if (!password_verify($password, $user['password'])) {
    echo json_encode([
        "status" => false,
        "message" => "Incorrect password"
    ]);
    exit;
}

// Success — return teacher details
echo json_encode([
    "status" => true,
    "message" => "Login successful",
    "teacher" => [
        "id" => $user['id'],
        "full_name" => $user['full_name'],
        "department" => $user['department'],
        "email" => $user['email']
    ]
]);
?>
