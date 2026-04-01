
<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once "../config.php";

$input = json_decode(file_get_contents("php://input"), true);

$email = $input['email'] ?? '';
$newPassword = $input['password'] ?? '';

if (empty($email) || empty($newPassword)) {
    echo json_encode([
        "success" => false,
        "message" => "Email and new password are required"
    ]);
    exit;
}

$newPasswordHashed = password_hash($newPassword, PASSWORD_BCRYPT);

// Escape email for SQL
$email = $conn->real_escape_string($email);

// CHECK IN STUDENTS TABLE
$studentCheck = $conn->query("SELECT id FROM students WHERE email='$email' LIMIT 1");

if ($studentCheck && $studentCheck->num_rows == 1) {

    $update = $conn->query("UPDATE students SET password='$newPasswordHashed' WHERE email='$email'");

    if ($update) {
        echo json_encode([
            "success" => true,
            "message" => "Password updated successfully"
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Failed to update password"
        ]);
    }

    exit;
}

// CHECK IN TEACHERS TABLE
$teacherCheck = $conn->query("SELECT id FROM teachers WHERE email='$email' LIMIT 1");

if ($teacherCheck && $teacherCheck->num_rows == 1) {

    $update = $conn->query("UPDATE teachers SET password='$newPasswordHashed' WHERE email='$email'");

    if ($update) {
        echo json_encode([
            "success" => true,
            "message" => "Password updated successfully"
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Failed to update password"
        ]);
    }

    exit;
}

// IF EMAIL NOT FOUND IN BOTH
echo json_encode([
    "success" => false,
    "message" => "Email not registered"
]);
?>
