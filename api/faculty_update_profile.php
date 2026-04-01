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

$id = isset($_POST['id']) ? trim($_POST['id']) : '';
$name = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$dept = isset($_POST['department']) ? trim($_POST['department']) : '';

if (empty($id) || empty($email)) {
    echo json_encode(["success" => false, "message" => "teacher_id and email are required"]);
    exit;
}

$checkStmt = $conn->prepare("SELECT id, profile_image FROM teachers WHERE id = ? LIMIT 1");
if (!$checkStmt) {
    echo json_encode(["success" => false, "message" => "Prepare failed: " . $conn->error]);
    exit;
}
$checkStmt->bind_param("i", $id);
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

$image_path = null;
if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/../uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $fileTmp = $_FILES['profile_image']['tmp_name'];
    $originalName = basename($_FILES['profile_image']['name']);
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed)) {
        echo json_encode(["success" => false, "message" => "Invalid image type"]);
        exit;
    }

    try {
        $random = bin2hex(random_bytes(6));
    } catch (Exception $e) {
        $random = uniqid();
    }
    $newName = time() . '_' . $random . '.' . $ext;
    $destination = $uploadDir . '/' . $newName;

    if (!move_uploaded_file($fileTmp, $destination)) {
        echo json_encode(["success" => false, "message" => "Failed to move uploaded file"]);
        exit;
    }
    $image_path = 'uploads/' . $newName;
}

if ($image_path !== null) {
    $stmt = $conn->prepare("UPDATE teachers SET full_name = ?, email = ?, department = ?, profile_image = ? WHERE id = ?");
    if (!$stmt) {
        echo json_encode(["success" => false, "message" => "Prepare failed: " . $conn->error]);
        exit;
    }
    $stmt->bind_param("ssssi", $name, $email, $dept, $image_path, $id);
} else {
    $stmt = $conn->prepare("UPDATE teachers SET full_name = ?, email = ?, department = ? WHERE id = ?");
    if (!$stmt) {
        echo json_encode(["success" => false, "message" => "Prepare failed: " . $conn->error]);
        exit;
    }
    $stmt->bind_param("sssi", $name, $email, $dept, $id);
}

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Profile updated successfully", "profile_image" => $image_path ?? $existing_image]);
} else {
    echo json_encode(["success" => false, "message" => "Failed to update: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
