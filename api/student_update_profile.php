<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");

require_once "../config.php";

// Get form data from POST
$id = $_POST['id'] ?? '';
$name = $_POST['full_name'] ?? '';
$email = $_POST['email'] ?? '';
$dept = $_POST['department'] ?? '';
$year = $_POST['year'] ?? '';
$image = $_POST['profile_image'] ?? ''; // Existing image path if no file uploaded

// Validate required fields
if (empty($id) || empty($name) || empty($email) || empty($dept) || empty($year)) {
    echo json_encode([
        "success" => false,
        "message" => "All fields are required"
    ]);
    exit;
}

// Handle profile image upload
if (!empty($_FILES['profile_image']['tmp_name'])) {
    $file = $_FILES['profile_image'];
    $fileName = basename($file['name']);
    $fileType = pathinfo($fileName, PATHINFO_EXTENSION);
    
    // Validate file type
    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array(strtolower($fileType), $allowedTypes)) {
        echo json_encode([
            "success" => false,
            "message" => "Invalid file type. Only JPG, PNG, GIF allowed"
        ]);
        exit;
    }
    
    // Validate file size (max 5MB)
    if ($file['size'] > 5242880) {
        echo json_encode([
            "success" => false,
            "message" => "File size exceeds 5MB limit"
        ]);
        exit;
    }
    
    // Create unique filename
    $newFileName = time() . "_" . uniqid() . "." . $fileType;
    $uploadDir = "../uploads/";
    $uploadPath = $uploadDir . $newFileName;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        $image = "uploads/" . $newFileName;
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Failed to upload image file"
        ]);
        exit;
    }
}

// Use prepared statement for security
$sql = "UPDATE students 
        SET full_name=?, 
            email=?,
            department=?,
            year=?";

$params = [$name, $email, $dept, $year];
$types = "ssss";

// Add profile_image if we have an image
if (!empty($image)) {
    $sql .= ", profile_image=?";
    $params[] = $image;
    $types .= "s";
}

$sql .= " WHERE id=?";
$params[] = $id;
$types .= "i";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode([
        "success" => false,
        "message" => "Prepare failed: " . $conn->error
    ]);
    exit;
}

if (!$stmt->bind_param($types, ...$params)) {
    echo json_encode([
        "success" => false,
        "message" => "Bind failed: " . $stmt->error
    ]);
    exit;
}

if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Profile updated successfully",
        "profile_image" => $image
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Failed to update: " . $stmt->error
    ]);
}

$stmt->close();
?>
