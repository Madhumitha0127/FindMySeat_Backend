<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once "../config.php";

$data = json_decode(file_get_contents("php://input"), true);

$teacher_id = $data['teacher_id'] ?? '';
$exam_date  = $data['exam_date'] ?? '';
$session    = $data['session'] ?? '';

if (empty($teacher_id) || empty($exam_date) || empty($session)) {
    echo json_encode([
        "success" => false,
        "message" => "All fields are required"
    ]);
    exit;
}

$sql = "INSERT INTO csv_uploads (teacher_id, exam_date, session)
        VALUES ('$teacher_id', '$exam_date', '$session')";

if ($conn->query($sql)) {
    echo json_encode([
        "success" => true,
        "upload_id" => $conn->insert_id,
        "message" => "Exam session created"
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Database error"
    ]);
}
?>
