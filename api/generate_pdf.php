<?php
/**
 * generate_pdf.php
 * FPDF-based PDF generator using GET ?upload_id=
 */
require_once '../config.php';

// Simple error helper
function json_error($code, $message) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $message]);
    error_log("generate_pdf.php error: $message");
    exit;
}

// Ensure FPDF exists
$fpdfPath = __DIR__ . '/libs/fpdf/fpdf.php';
if (!file_exists($fpdfPath)) {
    json_error(500, 'FPDF library not found on server. Expected: ' . $fpdfPath);
}
require_once $fpdfPath;

// Validate upload_id
if (!isset($_GET['upload_id']) || $_GET['upload_id'] === '') {
    json_error(400, 'Missing upload_id parameter');
}
$upload_id = intval($_GET['upload_id']);
error_log("generate_pdf.php: requested upload_id=$upload_id");

// Query DB
$stmt = $conn->prepare('SELECT room_no, table_no, roll_no FROM generated_seats WHERE upload_id = ? ORDER BY room_no, table_no');
if (!$stmt) {
    json_error(500, 'DB prepare failed: ' . $conn->error);
}
$stmt->bind_param('i', $upload_id);
if (!$stmt->execute()) {
    json_error(500, 'DB execute failed: ' . $stmt->error);
}
$res = $stmt->get_result();
$rows = [];
while ($r = $res->fetch_assoc()) $rows[] = $r;
$stmt->close();

if (empty($rows)) {
    json_error(404, 'Seating data not found for upload_id');
}

// Group rows
$grouped = [];
foreach ($rows as $r) {
    $room = $r['room_no'];
    $table = $r['table_no'];
    $roll = $r['roll_no'];
    if (!isset($grouped[$room])) $grouped[$room] = [];
    if (!isset($grouped[$room][$table])) $grouped[$room][$table] = [];
    $grouped[$room][$table][] = $roll;
}

// Build PDF using FPDF
$pdf = new FPDF('L', 'mm', 'A4');
$pdf->SetAutoPageBreak(true, 10);
$pdf->SetFont('Arial', '', 12);

foreach ($grouped as $roomNo => $tables) {
    $pdf->AddPage();
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->Cell(0, 10, "Room: " . $roomNo, 0, 1, 'C');
    $pdf->Ln(4);
    $pdf->SetFont('Arial', '', 11);

    foreach ($tables as $tableNo => $rolls) {
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 8, "Table: " . $tableNo, 0, 1);
        $pdf->SetFont('Arial', '', 11);

        $perRow = 6; $count = 0;
        foreach ($rolls as $roll) {
            $pdf->Cell(30, 8, $roll, 1, 0, 'C');
            $count++;
            if ($count % $perRow == 0) $pdf->Ln();
        }
        if ($count % $perRow != 0) $pdf->Ln();
        $pdf->Ln(6);
    }
}

$filename = 'Seating_upload_' . $upload_id . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Send PDF
echo $pdf->Output('S');
exit;

?>
