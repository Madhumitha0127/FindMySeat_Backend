<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once __DIR__ . '/../config.php';

// Accept JSON bodies
$rawBody = file_get_contents('php://input');
if ($rawBody) {
    $json = json_decode($rawBody, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
        foreach ($json as $k => $v) {
            if (!isset($_POST[$k])) $_POST[$k] = $v;
        }
    }
}

$upload_id = isset($_POST['upload_id']) ? intval($_POST['upload_id']) : (isset($_GET['upload_id']) ? intval($_GET['upload_id']) : 0);
$per_table = isset($_POST['per_table']) ? intval($_POST['per_table']) : (isset($_GET['per_table']) ? intval($_GET['per_table']) : 8);
if ($per_table <= 0) $per_table = 8;

$debug = [];
if ($upload_id <= 0) {
    $raw = file_get_contents('php://input');
    $received = [
        'method' => $_SERVER['REQUEST_METHOD'] ?? '',
        'get' => $_GET ?? [],
        'post' => $_POST ?? [],
        'raw' => $raw
    ];
    
    echo json_encode(['success' => false, 'message' => 'upload_id required', 'received' => $received]);
    exit;
}

$students = [];

// Load students from uploaded CSV file
if ($upload_id > 0) {
    $stmt = $conn->prepare("SELECT file_path, room_no FROM csv_uploads WHERE id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i', $upload_id);
        $stmt->execute();
        $stmt->bind_result($file_path, $room_no_from_upload);
        if ($stmt->fetch()) {
            $debug[] = "Found csv_uploads record: file_path=" . $file_path;
            $candidates = [];
            $file_path_trim = ltrim($file_path, '\\/' );
            $candidates[] = $file_path;
            $candidates[] = __DIR__ . '/../' . $file_path_trim;
            $candidates[] = __DIR__ . '/../uploads/' . basename($file_path_trim);
            $candidates[] = str_replace('/', '\\', __DIR__ . '/../uploads/' . basename($file_path_trim));

            $path_found = null;
            foreach ($candidates as $c) {
                if (file_exists($c)) {
                    $path_found = $c;
                    $debug[] = "File exists at: $c";
                    break;
                }
            }
            if (!$path_found) {
                $alt = realpath(__DIR__ . '/../' . $file_path_trim);
                if ($alt && file_exists($alt)) {
                    $path_found = $alt;
                    $debug[] = "Found via realpath: $alt";
                }
            }

            if ($path_found) {
                if (is_readable($path_found)) {
                    $debug[] = "File is readable: $path_found";
                    $fh = @fopen($path_found, 'rb');
                    if ($fh !== false) {
                        $first = fgets($fh, 4);
                        if ($first !== false) {
                            rewind($fh);
                        }
                        $header = fgetcsv($fh);
                        $cols = [];
                        if ($header !== false) {
                            foreach ($header as $h) $cols[] = strtolower(trim($h));
                            $debug[] = "CSV header: " . implode(', ', $cols);
                        }
                        $row_count = 0;
                        while (($row = fgetcsv($fh)) !== false) {
                            $allEmpty = true;
                            foreach ($row as $cell) { if (trim((string)$cell) !== '') { $allEmpty = false; break; } }
                            if ($allEmpty) continue;
                            if (!isset($row[0]) || trim($row[0]) === '') continue;
                            $row_count++;
                            $entry = [
                                'roll_no' => trim($row[0]),
                                'student_name' => '',
                                'department' => '',
                                'subject_code' => '',
                                'section' => ''
                            ];
                            if (!empty($cols)) {
                                foreach ($cols as $idx => $colName) {
                                    if (isset($row[$idx])) {
                                        if (preg_match('/name|student/i', $colName)) $entry['student_name'] = trim($row[$idx]);
                                        if (preg_match('/dept|department/i', $colName)) $entry['department'] = trim($row[$idx]);
                                        if (preg_match('/subject|subject_code|subcode|code|paper/i', $colName)) $entry['subject_code'] = trim($row[$idx]);
                                        if (preg_match('/section|sec/i', $colName)) $entry['section'] = trim($row[$idx]);
                                    }
                                }
                            } else {
                                if (isset($row[1])) $entry['student_name'] = trim($row[1]);
                                if (isset($row[2])) $entry['department'] = trim($row[2]);
                                if (isset($row[3])) $entry['subject_code'] = trim($row[3]);
                                if (isset($row[4])) $entry['section'] = trim($row[4]);
                            }
                            $students[] = $entry;
                        }
                        $debug[] = "Parsed $row_count data rows, loaded " . count($students) . " students";
                        fclose($fh);
                    } else {
                        $err = error_get_last();
                        $debug[] = "fopen failed for $path_found";
                        $debug[] = isset($err['message']) ? $err['message'] : 'unknown fopen error';
                    }
                } else {
                    $debug[] = "File exists but not readable: $path_found";
                }
            } else {
                $debug[] = "File not found in candidate locations: " . implode(' | ', $candidates);
            }
        } else {
            $debug[] = "No csv_uploads record for id=$upload_id";
        }
        $stmt->close();
    } else {
        $debug[] = "DB prepare failed for csv_uploads lookup";
    }
}

if (count($students) === 0) {
    $resp = ['success' => false, 'message' => 'No students found for exam or upload'];
    if (!empty($debug)) $resp['debug'] = $debug;
    echo json_encode($resp);
    exit;
}

// Extract department from roll number (positions 5-6)
function extract_department($roll_no) {
    if (strlen($roll_no) >= 6) {
        return substr($roll_no, 4, 2);
    }
    return '00';
}

// Prepare full student pool with extracted department
$pool = array_map(function($s){
    $roll = $s['roll_no'];
    $dept = extract_department($roll);
    return [
        'roll' => $roll,
        'name' => isset($s['student_name']) ? $s['student_name'] : '',
        'department' => $dept,
        'subject' => isset($s['subject_code']) ? $s['subject_code'] : '',
        'section' => isset($s['section']) ? $s['section'] : ''
    ];
}, $students);

// Group students by department
$deptGroups = [];
foreach ($pool as $stu) {
    $dept = $stu['department'];
    if (!isset($deptGroups[$dept])) {
        $deptGroups[$dept] = [];
    }
    $deptGroups[$dept][] = $stu;
}

// Sort departments for consistent ordering
ksort($deptGroups);

$debug[] = "Departments found: " . implode(', ', array_keys($deptGroups));

// include layout helper
require_once __DIR__ . '/seating_layout.php';

// Build room/layout
$room_no = null;
$stmt = $conn->prepare("SELECT room_no FROM csv_uploads WHERE id = ? LIMIT 1");
if ($stmt) {
    $stmt->bind_param('i', $upload_id);
    $stmt->execute();
    $stmt->bind_result($room_no_val);
    if ($stmt->fetch()) {
        $room_no = $room_no_val ?: null;
    }
    $stmt->close();
}

if (!$room_no) $room_no = isset($_POST['room_no']) ? $_POST['room_no'] : 'R101';

// support multiple rooms
$room_list = preg_split('/[\,;]+/', $room_no);
if (count($room_list) === 1) $room_list = preg_split('/[\s,;]+/', $room_no);
$room_list = array_values(array_filter(array_map('trim', $room_list), function($v){ return $v !== ''; }));

// Clear previous generated seats
$del = $conn->prepare("DELETE FROM generated_seats WHERE upload_id = ?");
if ($del) { $del->bind_param('i', $upload_id); $del->execute(); $del->close(); }

// prepare insert
$insert = $conn->prepare("INSERT INTO generated_seats (upload_id, seat_no, student_roll, subject_code, room_no) VALUES (?, ?, ?, ?, ?)");

$assigned = [];
$total_students = count($pool);
$assignments = [];
$total_seats_available = 0;

// NEW LOGIC: Same seat position gets same department across tables
// When department exhausts, move to next available department for that seat

$deptKeys = array_keys($deptGroups);
$numDepts = count($deptKeys);

// Track current department and student index for each seat position
$seatTrackers = []; // [seatIndex] => ['deptIndex' => X, 'studentIndex' => Y]

foreach ($room_list as $roomIndex => $r_label) {
    $layout_room = get_room_layout($r_label);
    $tableSeatMap = [];
    
    // Build seat IDs for each table (even/odd pattern)
    foreach ($layout_room['tables'] as $tbl) {
        $tno = intval($tbl['table_no']);
        $rows = intval($tbl['rows']);
        $cols = intval($tbl['cols']);
        $even = [];
        $odd = [];
        
        for ($rr = 1; $rr <= $rows; $rr++) {
            for ($cc = 1; $cc <= $cols; $cc++) {
                $id = "T{$tno}-R{$rr}C{$cc}";
                if ((($rr + $cc) % 2) == 0) $even[] = $id;
                else $odd[] = $id;
            }
        }
        $tableSeatMap[$tno] = array_merge($even, $odd);
    }

    // Count seats in this room
    $roomSeatCount = 0;
    foreach ($tableSeatMap as $arr) $roomSeatCount += count($arr);
    $total_seats_available += $roomSeatCount;

    $seatMap = [];
    
    // Process each table
    foreach ($tableSeatMap as $tno => $seatIds) {
        foreach ($seatIds as $seatIndex => $seat_no) {
            // Initialize tracker for this seat position
            if (!isset($seatTrackers[$seatIndex])) {
                $seatTrackers[$seatIndex] = [
                    'deptIndex' => $seatIndex % $numDepts, // Start with department based on seat position
                    'studentIndex' => 0
                ];
            }
            
            $tracker = &$seatTrackers[$seatIndex];
            $currentDeptIndex = $tracker['deptIndex'];
            $currentStudentIndex = $tracker['studentIndex'];
            
            // Try to get student from current department
            $assigned_student = null;
            $attempts = 0;
            
            while ($attempts < $numDepts && $assigned_student === null) {
                $deptKey = $deptKeys[$currentDeptIndex];
                $studentsInDept = $deptGroups[$deptKey];
                
                if ($currentStudentIndex < count($studentsInDept)) {
                    // Found a student in this department
                    $assigned_student = $studentsInDept[$currentStudentIndex];
                    $tracker['studentIndex']++;
                    break;
                } else {
                    // This department is exhausted, move to next department
                    $currentDeptIndex = ($currentDeptIndex + 1) % $numDepts;
                    $currentStudentIndex = 0;
                    $tracker['deptIndex'] = $currentDeptIndex;
                    $tracker['studentIndex'] = 0;
                    $attempts++;
                }
            }
            
            if ($assigned_student !== null) {
                $roll = $assigned_student['roll'];
                $subject = $assigned_student['subject'];
                $dept = $assigned_student['department'];
                
                // Insert into database
                if ($insert) {
                    $insert->bind_param('issss', $upload_id, $seat_no, $roll, $subject, $r_label);
                    $insert->execute();
                }
                
                $seatMap[$seat_no] = $roll;
                $assigned[] = [
                    'seat_no' => $seat_no,
                    'roll' => $roll,
                    'subject' => $subject,
                    'room_no' => $r_label,
                    'table_no' => $tno,
                    'department' => $dept
                ];
            } else {
                // No students left, leave empty
                $seatMap[$seat_no] = "";
                if ($insert) {
                    $null_roll = null;
                    $null_subject = null;
                    $insert->bind_param('issss', $upload_id, $seat_no, $null_roll, $null_subject, $r_label);
                    $insert->execute();
                }
            }
        }
    }

    // Build assignments entry for this room
    $tables_out = [];
    foreach ($tableSeatMap as $tno => $seatIds) {
        $rolls = [];
        foreach ($seatIds as $sno) {
            $rolls[] = isset($seatMap[$sno]) ? $seatMap[$sno] : "";
        }
        $tables_out[] = ['table_no' => intval($tno), 'seats' => $rolls];
    }

    $assignments[] = [
        'room_id' => $upload_id,
        'room_name' => $r_label,
        'tables' => $tables_out
    ];
}

if ($insert) $insert->close();

$response = [
    'success' => true,
    'message' => 'Seating generated - departments auto-switch when exhausted',
    'students_count' => $total_students,
    'seats_available' => $total_seats_available,
    'assigned_count' => count($assigned),
    'departments' => array_keys($deptGroups),
    'assigned' => $assigned,
    'assignments' => $assignments
];

if (!empty($debug)) $response['debug'] = $debug;

echo json_encode($response);
exit;