<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../config.php';
require_once 'seating_layout.php';

// Read upload_id
$upload_id = isset($_REQUEST['upload_id']) ? intval($_REQUEST['upload_id']) : 0;

if ($upload_id <= 0) {
    echo json_encode(["status" => false, "message" => "upload_id required"]);
    exit;
}

// Always use R101 or layout default
$room_no = isset($_REQUEST['room_no']) ? $_REQUEST['room_no'] : "R101";

// Load room layout
$layout = get_room_layout($room_no);

// Build empty tables structure
$tables = [];
foreach ($layout['tables'] as $tbl) {

    $rows = $tbl['rows'];
    $cols = $tbl['cols'];

    // Initialize with NULL seats
    $seats = [];
    for ($r = 0; $r < $rows; $r++) {
        $seats[$r] = array_fill(0, $cols, null);
    }

    $tables[$tbl['table_no']] = [
        "table_no" => $tbl['table_no'],
        "rows"     => $rows,
        "cols"     => $cols,
        "seats"    => $seats
    ];
}

// Fetch generated seats (NO ROOM_NO FILTER)
$sql = "SELECT seat_no, student_roll, subject_code 
    FROM generated_seats
    WHERE upload_id = ? AND room_no = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $upload_id, $room_no);

$stmt->execute();

// Fetch rows with get_result fallback for servers without mysqlnd
$rows = [];
if (method_exists($stmt, 'get_result')) {
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) {
        // normalize column name for later code
        if (isset($r['student_name']) && !isset($r['subject_code'])) {
            $r['subject_code'] = $r['student_name'];
            unset($r['student_name']);
        }
        $rows[] = $r;
    }
} else {
    $stmt->bind_result($seat_no_b, $roll_b, $subject_b);
    while ($stmt->fetch()) {
        $rows[] = [
            'seat_no' => $seat_no_b,
            'student_roll' => $roll_b,
            'subject_code' => $subject_b
        ];
    }
}

// Seat format: T1-R2C4
$pattern = '/T(\d+)-R(\d+)C(\d+)/';

foreach ($rows as $row) {
    $seat_no = $row['seat_no'];
    $roll    = $row['student_roll'];
    $subject = $row['subject_code'];

    // Validate format
    if (!preg_match($pattern, $seat_no, $m)) {
        continue; // Skip invalid seat numbers
    }

    $tableNo = intval($m[1]);
    $rowNo   = intval($m[2]) - 1; // convert 1-based → 0-based
    $colNo   = intval($m[3]) - 1;

    // Check boundaries
    if (isset($tables[$tableNo]) &&
        isset($tables[$tableNo]['seats'][$rowNo]) &&
        array_key_exists($colNo, $tables[$tableNo]['seats'][$rowNo])) {

        $tables[$tableNo]['seats'][$rowNo][$colNo] = [
            "roll" => $roll,
            "name" => $subject
        ];
    }
}

$stmt->close();

// Convert associative keys to indexed array
$final_tables = array_values($tables);

// Output JSON
echo json_encode([
    "status"  => true,
    "room_no" => $room_no,
    "tables"  => $final_tables
], JSON_PRETTY_PRINT);

exit;
?>
