<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once "../config.php";
require_once "seating_layout.php";

// Validate teacher_id
if (!isset($_POST['teacher_id'])) {
    echo json_encode(["status" => false, "message" => "teacher_id is required"]);
    exit;
}

$teacher_id = intval($_POST['teacher_id']);
$room_no = $_POST["room_no"] ?? "R101";
$exam_date = isset($_POST['exam_date']) && $_POST['exam_date'] !== '' ? $_POST['exam_date'] : null;
$session = isset($_POST['session']) && $_POST['session'] !== '' ? $_POST['session'] : null;

// Normalize exam_date from DD/MM/YYYY or D/M/YYYY to YYYY-MM-DD for MySQL DATE
if ($exam_date) {
    if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $exam_date, $m)) {
        $d = str_pad($m[1], 2, '0', STR_PAD_LEFT);
        $mo = str_pad($m[2], 2, '0', STR_PAD_LEFT);
        $y = $m[3];
        $exam_date = "$y-$mo-$d";
    }
}

// Validate CSV upload
if (!isset($_FILES["csv_file"]) || $_FILES["csv_file"]["error"] !== UPLOAD_ERR_OK) {
    echo json_encode(["status" => false, "message" => "CSV file upload failed"]);
    exit;
}

// Ensure uploads dir exists
$uploadDir = __DIR__ . '/../uploads';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0755, true);
}

// Move uploaded file to uploads directory with unique name
$origName = basename($_FILES['csv_file']['name']);
$ext = pathinfo($origName, PATHINFO_EXTENSION);
$storedName = uniqid('csv_') . '.' . ($ext ?: 'csv');
$storedPath = $uploadDir . '/' . $storedName;
if (!move_uploaded_file($_FILES['csv_file']['tmp_name'], $storedPath)) {
    echo json_encode(["status" => false, "message" => "Failed to move uploaded file"]);
    exit;
}

// Read CSV file robustly (handle optional header with column mapping)
$students = [];
if (($csv = fopen($storedPath, 'r')) !== false) {
    $first = fgetcsv($csv);
    $cols = [];
    $isHeader = false;
    
    if ($first !== false) {
        $joined = strtolower(implode(',', $first));
        // If header-like (contains roll/name/dept/subject/code) treat as header
        if (preg_match('/roll|name|dept|student|subject|code/i', $joined)) {
            $isHeader = true;
            foreach ($first as $h) $cols[] = strtolower(trim($h));
        } else {
            // treat first row as data
            if (trim($first[0]) !== '') {
                $students[] = [
                    'roll' => trim($first[0]),
                    'name' => trim($first[1] ?? '')
                ];
            }
        }
    }

    while (($row = fgetcsv($csv)) !== false) {
        if (!isset($row[0]) || trim($row[0]) === '') continue;
        
        $entry = [
            'roll' => trim($row[0]),
            'name' => ''
        ];
        
        // If header was detected, map columns by name
        if ($isHeader && !empty($cols)) {
            foreach ($cols as $idx => $colName) {
                if (isset($row[$idx])) {
                    if (preg_match('/roll/i', $colName)) $entry['roll'] = trim($row[$idx]);
                    if (preg_match('/name|student/i', $colName)) $entry['name'] = trim($row[$idx]);
                    if (preg_match('/subject|subcode|code/i', $colName)) $entry['name'] = trim($row[$idx]);
                }
            }
        } else {
            // No header, assume column order: roll, subject_code
            $entry['name'] = trim($row[1] ?? '');
        }
        
        $students[] = $entry;
    }
    fclose($csv);
}

// Create upload entry (prepared)
// store exam_date and session if provided
$ins = $conn->prepare("INSERT INTO csv_uploads (teacher_id, original_name, stored_name, file_path, room_no, exam_date, session) VALUES (?, ?, ?, ?, ?, ?, ?)");
if (!$ins) {
    echo json_encode(["status" => false, "message" => "DB prepare failed: " . $conn->error]);
    exit;
}
// bind exam_date and session (nullable)
$ins->bind_param('issssss', $teacher_id, $origName, $storedName, $storedPath, $room_no, $exam_date, $session);
if (!$ins->execute()) {
    echo json_encode(["status" => false, "message" => "DB insert failed: " . $ins->error]);
    exit;
}
$upload_id = $ins->insert_id;
$ins->close();

// Load seating layout
$layout = get_room_layout($room_no);

// Flatten seats by table/row/col
$flatSeats = [];
foreach ($layout["tables"] as $t) {
    for ($r = 1; $r <= $t["rows"]; $r++) {
        for ($c = 1; $c <= $t["cols"]; $c++) {
            $flatSeats[] = [
                "table" => $t["table_no"],
                "row"   => $r,
                "col"   => $c
            ];
        }
    }
}

// Get all available students from database, ordered by roll_no
$allStudents = [];
$studentQuery = $conn->query("SELECT roll_no, department FROM students ORDER BY roll_no ASC");
if ($studentQuery) {
    while ($row = $studentQuery->fetch_assoc()) {
        $allStudents[$row['roll_no']] = $row['department'];
    }
}

// Build a set of roll numbers from CSV
$csvRolls = array_filter(array_map(function($s) { return $s['roll']; }, $students));

// Get all roll numbers from database
$dbRolls = array_keys($allStudents);

// Find available rolls not in CSV (for filling gaps)
$availableRolls = array_diff($dbRolls, $csvRolls);
$availableRolls = array_values($availableRolls); // re-index

// Merge: use CSV students first, then fill remaining seats with available students from DB
$finalStudents = $students;
$availableIndex = 0;
while (count($finalStudents) < count($flatSeats) && $availableIndex < count($availableRolls)) {
    $nextRoll = $availableRolls[$availableIndex];
    $finalStudents[] = [
        'roll' => $nextRoll,
        'name' => '' // subject code will be empty for auto-filled students
    ];
    $availableIndex++;
}

// Insert seating assignment (prepared)
// Continuous seat assignment: only assign seats to students with valid roll numbers
// Seats increment continuously without gaps
$insert = $conn->prepare(
    "INSERT INTO generated_seats (upload_id, seat_no, student_roll, subject_code, room_no)
     VALUES (?, ?, ?, ?, ?)"
);
if (!$insert) {
    echo json_encode(["status" => false, "message" => "DB prepare failed: " . $conn->error]);
    exit;
}

$seatIndex = 0;
$assignedCount = 0;
foreach ($finalStudents as $student) {
    // Only assign seats to students with valid roll numbers
    $roll = $student['roll'] ?? null;
    if ($roll === null || trim($roll) === '') {
        continue; // Skip students without roll numbers
    }

    // Check if we have seats available
    if ($seatIndex >= count($flatSeats)) {
        break; // No more seats available
    }

    $seat = $flatSeats[$seatIndex];
    $seat_no = "T{$seat['table']}-R{$seat['row']}C{$seat['col']}";

    // CSV second column was read into 'name' — map it to subject_code column
    $subject = $student['name'] ?? null;

    // Ensure variables are strings or null
    $roll_in = ($roll !== null) ? $roll : null;
    $subject_in = ($subject !== null) ? $subject : null;

    $insert->bind_param("issss", $upload_id, $seat_no, $roll_in, $subject_in, $room_no);
    if (!$insert->execute()) {
        // continue but capture error (do not abort all)
        // optionally log: $insert->error
    }

    $seatIndex++;
    $assignedCount++;
}
$insert->close();

// Final response with debug preview of parsed students (first 20)
echo json_encode([
    "status" => true,
    "message" => "Seating generated successfully",
    "upload_id" => $upload_id,
    "students_parsed" => min(count($students), 100),
    "seats_assigned" => $assignedCount,
    "students_preview" => array_slice($students, 0, 20)
]);
?>
