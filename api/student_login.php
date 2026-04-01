<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once "../config.php";

$input = json_decode(file_get_contents("php://input"), true);

$roll_no = $input['roll_no'] ?? '';
$email = $input['email'] ?? '';
$password = $input['password'] ?? '';

if ((empty($roll_no) && empty($email)) || empty($password)) {
    echo json_encode([
        "status" => false,
        "message" => "Identifier (email/roll_no) and password are required"
    ]);
    exit;
}

// Use correct DB column name: roll_no
$identifier = !empty($roll_no) ? "roll_no='$roll_no'" : "email='$email'";

$sql = "SELECT * FROM students WHERE $identifier LIMIT 1";
$result = $conn->query($sql);

// If SQL failed
if (!$result) {
    echo json_encode([
        "status" => false,
        "message" => "SQL Error: " . $conn->error
    ]);
    exit;
}

if ($result->num_rows === 1) {
    $student = $result->fetch_assoc();

    // Check password - handle both hashed and plain passwords for compatibility
    if (password_verify($password, $student['password']) || $student['password'] === $password) {
        echo json_encode([
            "status" => true,
            "message" => "Login successful",
            "student" => [
                "id" => $student['id'],
                "full_name" => $student['full_name'],
                "roll_no" => $student['roll_no'],
                "email" => $student['email'],
                "department" => $student['department'],
                "year" => $student['year']
            ]
        ]);
    } else {
        echo json_encode([
            "status" => false,
            "message" => "Invalid password"
        ]);
    }
} else {
    echo json_encode([
        "status" => false,
        "message" => "Student not found"
    ]);
}
?>
 