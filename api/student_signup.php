<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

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

// Required fields check
$required = ["full_name", "roll_no", "department", "year", "email", "password"];

foreach ($required as $field) {
    if (!isset($input[$field]) || empty($input[$field])) {
        echo json_encode([
            "status" => false,
            "message" => "$field is required"
        ]);
        exit;
    }
}

$full_name = $conn->real_escape_string($input["full_name"]);
$roll_no = $conn->real_escape_string($input["roll_no"]);
$department = $conn->real_escape_string($input["department"]);
$year = $conn->real_escape_string($input["year"]);
$email = $conn->real_escape_string($input["email"]);
$password_hash = password_hash($input["password"], PASSWORD_BCRYPT);

// Check duplicate roll number
$checkRoll = $conn->query("SELECT id FROM students WHERE roll_no='$roll_no'");
if ($checkRoll->num_rows > 0) {
    echo json_encode([
        "status" => false,
        "message" => "Roll number already registered"
    ]);
    exit;
}

// Check duplicate email
$checkEmail = $conn->query("SELECT id FROM students WHERE email='$email'");
if ($checkEmail->num_rows > 0) {
    echo json_encode([
        "status" => false,
        "message" => "Email already registered"
    ]);
    exit;
}

// Insert student data
$sql = "INSERT INTO students (full_name, roll_no, department, year, email, password)
        VALUES ('$full_name', '$roll_no', '$department', '$year', '$email', '$password_hash')";

if ($conn->query($sql)) {
    echo json_encode([
        "status" => true,
        "message" => "Student registered successfully"
    ]);
} else {
    echo json_encode([
        "status" => false,
        "message" => "Something went wrong"
    ]);
}
?>
