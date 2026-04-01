<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
require_once "../config.php";

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Get teacher_id from POST
$teacher_id = isset($_POST['teacher_id']) ? trim($_POST['teacher_id']) : '';

if (empty($teacher_id)) {
    echo json_encode(["success" => false, "message" => "teacher_id is required"]);
    exit;
}

// Validate teacher exists
$checkStmt = $conn->prepare("SELECT id, profile_image FROM teachers WHERE id = ? LIMIT 1");
if (!$checkStmt) {
    echo json_encode(["success" => false, "message" => "Database error: " . $conn->error]);
    exit;
}
$checkStmt->bind_param("i", $teacher_id);
$checkStmt->execute();
$result = $checkStmt->get_result();

if (!$result || $result->num_rows !== 1) {
    echo json_encode(["success" => false, "message" => "Teacher not found"]);
    $checkStmt->close();
    exit;
}

$existing = $result->fetch_assoc();
$existing_image = $existing['profile_image'];
$checkStmt->close();

// Check if image file was uploaded
if (!isset($_FILES['profile_image']) || $_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(["success" => false, "message" => "No image file uploaded or upload error"]);
    exit;
}

$uploadDir = __DIR__ . '/../uploads';
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) {
        echo json_encode(["success" => false, "message" => "Failed to create upload directory"]);
        exit;
    }
}

$fileTmp = $_FILES['profile_image']['tmp_name'];
$originalName = basename($_FILES['profile_image']['name']);
$ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

// Validate image type
$allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
if (!in_array($ext, $allowed)) {
    echo json_encode(["success" => false, "message" => "Invalid image type. Allowed: jpg, jpeg, png, gif, webp"]);
    exit;
}

// Validate file size (max 5MB)
$maxSize = 5 * 1024 * 1024; // 5MB
if ($_FILES['profile_image']['size'] > $maxSize) {
    echo json_encode(["success" => false, "message" => "Image size exceeds 5MB limit"]);
    exit;
}

// Generate unique filename
try {
    $random = bin2hex(random_bytes(6));
} catch (Exception $e) {
    $random = uniqid();
}
$newName = time() . '_' . $random . '.' . $ext;
$destination = $uploadDir . '/' . $newName;

// Move uploaded file
if (!move_uploaded_file($fileTmp, $destination)) {
    echo json_encode(["success" => false, "message" => "Failed to save image file"]);
    exit;
}

$image_path = 'uploads/' . $newName;

// Update database with new image path
$updateStmt = $conn->prepare("UPDATE teachers SET profile_image = ? WHERE id = ?");
if (!$updateStmt) {
    // Clean up uploaded file if DB update fails
    unlink($destination);
    echo json_encode(["success" => false, "message" => "Database error: " . $conn->error]);
    exit;
}

$updateStmt->bind_param("si", $image_path, $teacher_id);
if ($updateStmt->execute()) {
    // Delete old image if it exists
    if (!empty($existing_image)) {
        $old_path = __DIR__ . '/../' . $existing_image;
        if (file_exists($old_path) && is_file($old_path)) {
            @unlink($old_path);
        }
    }
    
    echo json_encode([
        "success" => true,
        "message" => "Profile image updated successfully",
        "profile_image" => $image_path
    ]);
} else {
    // Clean up uploaded file if DB update fails
    unlink($destination);
    echo json_encode(["success" => false, "message" => "Failed to update profile: " . $updateStmt->error]);
}

$updateStmt->close();
$conn->close();
?>
