<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Handle OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config.php';

// Get roll number - try multiple ways
$rno = '';

// Method 1: GET query parameter
if (!empty($_GET['roll_no'])) {
    $rno = trim($_GET['roll_no']);
}

// Method 2: POST body (JSON)
if (empty($rno) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);
    if (is_array($input) && isset($input['roll_no'])) {
        $rno = trim($input['roll_no']);
    }
}

// Method 3: POST form data
if (empty($rno) && isset($_POST['roll_no'])) {
    $rno = trim($_POST['roll_no']);
}

// Validate roll number
if (empty($rno)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Roll number is required"
    ]);
    exit;
}

// Try to find the seat in available tables
$seat = null;

// First try: generated_seats table (simple query without complex casting)
$sql = "SELECT seat_no, student_roll, subject_code, room_no 
        FROM generated_seats 
        WHERE student_roll = ? 
        LIMIT 1";

$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("s", $rno);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $seat = $result->fetch_assoc();
        }
    }
    $stmt->close();
}

// Second try: seat_allocation table
if (!$seat) {
    $sql = "SELECT CONCAT(table_no, '-', seat_index) as seat_no, roll_no as student_roll, subject as subject_code, room_id as room_no 
            FROM seat_allocation 
            WHERE CAST(roll_no AS CHAR) = ? 
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("s", $rno);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $seat = $result->fetch_assoc();
            }
        }
        $stmt->close();
    }
}

// No record found in any table
if (!$seat) {
    http_response_code(404);
    echo json_encode([
        "success" => false,
        "message" => "Seat not found for roll number: " . $rno
    ]);
    exit;
}

// Success response
echo json_encode([
    "success" => true,
    "seat" => [
        "roll_no" => (string)$seat['student_roll'],
        "room_no" => (string)$seat['room_no'],
        "seat_no" => (string)$seat['seat_no'],
        "subject_code" => (string)$seat['subject_code']
    ]
]);
?>
