# Code Implementation - Complete Reference

## 1. ViewSeatsActivity.java (Updated)

### Imports Added
```java
import android.Manifest;
import android.app.ProgressDialog;
import android.content.pm.PackageManager;
import android.os.Build;
import android.widget.Toast;
import androidx.core.app.ActivityCompat;
import androidx.core.content.ContextCompat;
import com.example.mysample.api.ApiCallback;
import com.example.mysample.network.ApiRepository;
import com.example.mysample.utils.PdfDownloadHelper;
import okhttp3.ResponseBody;
```

### Class Variables Added
```java
private static final int PERMISSION_REQUEST_CODE = 101;
private ApiRepository apiRepository;
private PdfDownloadHelper pdfDownloadHelper;
private int currentUploadId = -1;
private ProgressDialog progressDialog;
```

### In onCreate()
```java
// Initialize API repository and PDF helper
apiRepository = new ApiRepository(this);
pdfDownloadHelper = new PdfDownloadHelper(this);

// Get upload_id from intent (required for PDF generation)
currentUploadId = getIntent().getIntExtra("upload_id", -1);

// SAVE button listener - Generate and download PDF
Button saveButton = findViewById(R.id.saveButton);
saveButton.setOnClickListener(v -> onSaveButtonClicked());
```

### New Methods
```java
private void onSaveButtonClicked() {
    if (currentUploadId == -1) {
        Toast.makeText(this, "Error: Upload ID not found", Toast.LENGTH_SHORT).show();
        return;
    }

    if (!pdfDownloadHelper.hasWritePermission()) {
        requestWritePermission();
        return;
    }

    downloadPDF();
}

private void requestWritePermission() {
    if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.R) {
        downloadPDF();
    } else {
        String[] permissions = pdfDownloadHelper.getRequiredPermissions();
        if (permissions.length > 0) {
            ActivityCompat.requestPermissions(
                    this,
                    permissions,
                    PERMISSION_REQUEST_CODE
            );
        }
    }
}

@Override
public void onRequestPermissionsResult(int requestCode, String[] permissions, int[] grantResults) {
    super.onRequestPermissionsResult(requestCode, permissions, grantResults);

    if (requestCode == PERMISSION_REQUEST_CODE) {
        boolean allGranted = true;
        for (int grantResult : grantResults) {
            if (grantResult != PackageManager.PERMISSION_GRANTED) {
                allGranted = false;
                break;
            }
        }

        if (allGranted) {
            downloadPDF();
        } else {
            Toast.makeText(this, "Permission denied. Cannot save PDF.", Toast.LENGTH_SHORT).show();
        }
    }
}

private void downloadPDF() {
    progressDialog = new ProgressDialog(this);
    progressDialog.setMessage("Generating PDF...");
    progressDialog.setProgressStyle(ProgressDialog.STYLE_SPINNER);
    progressDialog.setCancelable(false);
    progressDialog.show();

    apiRepository.downloadSeatingPDF(currentUploadId, new ApiCallback<ResponseBody>() {
        @Override
        public void onSuccess(ResponseBody response) {
            progressDialog.dismiss();

            try {
                String contentDisposition = response.source().request().header("Content-Disposition");
                String fileName = PdfDownloadHelper.getFileNameFromHeader(
                        contentDisposition,
                        "Exam_Seating_" + System.currentTimeMillis() + ".pdf"
                );

                if (pdfDownloadHelper.savePdfToDownloads(response.byteStream(), fileName)) {
                    Toast.makeText(
                            ViewSeatsActivity.this,
                            "PDF saved successfully!",
                            Toast.LENGTH_LONG
                    ).show();
                }
            } catch (Exception e) {
                Toast.makeText(
                        ViewSeatsActivity.this,
                        "Error saving PDF: " + e.getMessage(),
                        Toast.LENGTH_SHORT
                ).show();
            }
        }

        @Override
        public void onError(String error) {
            progressDialog.dismiss();
            Toast.makeText(
                    ViewSeatsActivity.this,
                    "Failed to download PDF: " + error,
                    Toast.LENGTH_SHORT
            ).show();
        }
    });
}
```

---

## 2. PdfDownloadHelper.java (New File)

```java
package com.example.mysample.utils;

import android.Manifest;
import android.content.Context;
import android.content.pm.PackageManager;
import android.os.Build;
import android.os.Environment;
import android.widget.Toast;

import androidx.core.app.ActivityCompat;
import androidx.core.content.ContextCompat;

import java.io.File;
import java.io.FileOutputStream;
import java.io.IOException;
import java.io.InputStream;

public class PdfDownloadHelper {

    private static final String TAG = "PdfDownloadHelper";
    private final Context context;

    public PdfDownloadHelper(Context context) {
        this.context = context;
    }

    public boolean hasWritePermission() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.R) {
            return true;
        } else {
            return ContextCompat.checkSelfPermission(
                    context,
                    Manifest.permission.WRITE_EXTERNAL_STORAGE
            ) == PackageManager.PERMISSION_GRANTED;
        }
    }

    public String[] getRequiredPermissions() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.R) {
            return new String[0];
        } else {
            return new String[]{
                    Manifest.permission.WRITE_EXTERNAL_STORAGE,
                    Manifest.permission.READ_EXTERNAL_STORAGE
            };
        }
    }

    public boolean savePdfToDownloads(InputStream inputStream, String fileName) {
        try {
            File downloadsDir = getDownloadsDirectory();
            
            if (downloadsDir == null || !downloadsDir.exists()) {
                Toast.makeText(context, "Cannot access Downloads folder", Toast.LENGTH_SHORT).show();
                return false;
            }

            File pdfFile = new File(downloadsDir, fileName);

            if (pdfFile.exists()) {
                String nameWithoutExt = fileName.substring(0, fileName.lastIndexOf('.'));
                String extension = fileName.substring(fileName.lastIndexOf('.'));
                int count = 1;
                while (pdfFile.exists()) {
                    pdfFile = new File(downloadsDir, nameWithoutExt + "_" + count + extension);
                    count++;
                }
            }

            FileOutputStream outputStream = new FileOutputStream(pdfFile);
            byte[] buffer = new byte[1024];
            int bytesRead;
            while ((bytesRead = inputStream.read(buffer)) != -1) {
                outputStream.write(buffer, 0, bytesRead);
            }
            outputStream.close();
            inputStream.close();

            String successMessage = "PDF saved: " + pdfFile.getName();
            Toast.makeText(context, successMessage, Toast.LENGTH_LONG).show();
            return true;

        } catch (IOException e) {
            Toast.makeText(context, "Failed to save PDF: " + e.getMessage(), Toast.LENGTH_SHORT).show();
            return false;
        }
    }

    private File getDownloadsDirectory() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            File downloadsDir = new File(
                    Environment.getExternalStoragePublicDirectory(
                            Environment.DIRECTORY_DOWNLOADS
                    )
            );
            if (!downloadsDir.exists()) {
                downloadsDir.mkdirs();
            }
            return downloadsDir;
        } else {
            if (Environment.getExternalStorageState().equals(Environment.MEDIA_MOUNTED)) {
                File downloadsDir = Environment.getExternalStoragePublicDirectory(
                        Environment.DIRECTORY_DOWNLOADS
                );
                if (!downloadsDir.exists()) {
                    downloadsDir.mkdirs();
                }
                return downloadsDir;
            }
        }
        return null;
    }

    public static String getFileNameFromHeader(String contentDisposition, String defaultFileName) {
        if (contentDisposition != null && !contentDisposition.isEmpty()) {
            String[] parts = contentDisposition.split("filename=");
            if (parts.length > 1) {
                return parts[1].replace("\"", "").trim();
            }
        }
        return defaultFileName;
    }
}
```

---

## 3. ApiRepository.java (Method Added)

```java
public void downloadSeatingPDF(
        int uploadId,
        ApiCallback<okhttp3.ResponseBody> callback
) {
    apiService.generatePDF(uploadId).enqueue(new Callback<okhttp3.ResponseBody>() {
        @Override
        public void onResponse(Call<okhttp3.ResponseBody> call, Response<okhttp3.ResponseBody> response) {
            if (response.isSuccessful() && response.body() != null) {
                callback.onSuccess(response.body());
            } else {
                String errorMsg = "Failed to download PDF";
                try {
                    if (response.errorBody() != null) {
                        String errBody = response.errorBody().string();
                        com.google.gson.JsonElement el = new com.google.gson.JsonParser().parse(errBody);
                        if (el != null && el.isJsonObject()) {
                            com.google.gson.JsonObject obj = el.getAsJsonObject();
                            if (obj.has("message")) {
                                errorMsg = obj.get("message").getAsString();
                            }
                        }
                    }
                } catch (Exception ignore) {
                }
                callback.onError(errorMsg);
            }
        }

        @Override
        public void onFailure(Call<okhttp3.ResponseBody> call, Throwable t) {
            Log.e(TAG, "Download PDF error", t);
            callback.onError(t.getMessage() != null ? t.getMessage() : "Download failed");
        }
    });
}
```

---

## 4. ApiService.java (Method Added)

```java
// Import added
import okhttp3.ResponseBody;

// Method added
@FormUrlEncoded
@POST("generate_pdf.php")
Call<ResponseBody> generatePDF(
        @Field("upload_id") int uploadId
);
```

---

## 5. AndroidManifest.xml (Permissions Added)

```xml
<uses-permission android:name="android.permission.INTERNET" />
<uses-permission android:name="android.permission.WRITE_EXTERNAL_STORAGE" />
<uses-permission android:name="android.permission.READ_EXTERNAL_STORAGE" />
```

---

## 6. GenerateSeatsActivity.java (Line ~327 Updated)

```java
apiRepository.generateSeating(uploadResp.upload_id, perTable, new ApiCallback<SeatingResponse>() {
    @Override
    public void onSuccess(SeatingResponse response) {
        pd.dismiss();
        if (response != null && response.isSuccess()) {
            ArrayList<RoomModel> rooms = (ArrayList<RoomModel>) parseSeatingResponse(response);
            if (rooms != null && !rooms.isEmpty()) {
                Intent intent = new Intent(GenerateSeatsActivity.this, ViewSeatsActivity.class);
                intent.putParcelableArrayListExtra("rooms", rooms);
                intent.putExtra("exam_date", passedExamDate);
                intent.putExtra("session", passedSession);
                // NEW: Pass upload_id for PDF generation
                intent.putExtra("upload_id", uploadResp.upload_id);
                startActivity(intent);
            } else {
                Toast.makeText(GenerateSeatsActivity.this, "No seating data in response", Toast.LENGTH_SHORT).show();
            }
        } else {
            Toast.makeText(GenerateSeatsActivity.this, "Generation failed: " + (response != null ? response.getMessage() : "No response"), Toast.LENGTH_SHORT).show();
        }
    }
    // ... rest of callback
});
```

---

## 7. generate_pdf.php (Complete Rewrite)

```php
<?php
require_once('../config.php');

function fetch_seating_data_from_db($upload_id) {
    global $conn;
    
    try {
        $query = "SELECT seating_data, created_at FROM seating_assignments WHERE upload_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$upload_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$result) {
            return null;
        }
        
        $seating_data = json_decode($result['seating_data'], true);
        
        $upload_query = "SELECT upload_id, exam_date, session, room_no, csv_file FROM uploads WHERE id = ?";
        $upload_stmt = $conn->prepare($upload_query);
        $upload_stmt->execute([$upload_id]);
        $upload_result = $upload_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$upload_result) {
            return null;
        }
        
        return [
            'seating_data' => $seating_data,
            'exam_date' => $upload_result['exam_date'],
            'session' => $upload_result['session'],
            'room_no' => $upload_result['room_no'],
            'created_at' => $result['created_at']
        ];
        
    } catch (Exception $e) {
        error_log("Error fetching seating data: " . $e->getMessage());
        return null;
    }
}

function generate_seating_pdf($upload_id, $assignment, $seats, $room_layout) {
    $tables = [];
    
    foreach ($seats as $seat_idx => $seat) {
        $table_no = $seat['table_no'];
        if (!isset($tables[$table_no])) {
            $tables[$table_no] = [];
        }
        $tables[$table_no][$seat_idx] = $seat;
    }
    
    foreach ($tables as &$table_seats) {
        uasort($table_seats, function($a, $b) {
            if ($a['row'] !== $b['row']) {
                return $a['row'] - $b['row'];
            }
            return $a['col'] - $b['col'];
        });
    }
    unset($table_seats);
    
    $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Seating Arrangement - Upload ' . $upload_id . '</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f5f5f5;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .header h1 {
            margin: 0;
            color: #333;
        }
        .header p {
            margin: 5px 0;
            color: #666;
        }
        .room-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .tables-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 30px;
            margin-top: 20px;
        }
        .table-box {
            border: 2px solid #0066cc;
            border-radius: 10px;
            padding: 15px;
            background-color: #f9f9f9;
        }
        .table-title {
            text-align: center;
            font-weight: bold;
            font-size: 16px;
            margin-bottom: 15px;
            color: #0066cc;
        }
        .seats-grid {
            display: grid;
            gap: 8px;
            margin-top: 10px;
        }
        .seat-row {
            display: grid;
            grid-auto-flow: column;
            gap: 8px;
        }
        .seat-cell {
            width: 60px;
            height: 60px;
            border: 1px solid #ccc;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: bold;
            text-align: center;
            background-color: white;
            padding: 4px;
            box-sizing: border-box;
            word-wrap: break-word;
            overflow: hidden;
        }
        .seat-cell.filled {
            background-color: #e8f4f8;
            border-color: #0066cc;
        }
        .seat-cell.empty {
            background-color: #f0f0f0;
            border-style: dashed;
        }
        .dept-cse {
            background-color: #fff3cd;
        }
        .dept-me {
            background-color: #d1ecf1;
        }
        .dept-bca {
            background-color: #d4edda;
        }
        .dept-bcom {
            background-color: #f8d7da;
        }
        .legend {
            margin-top: 30px;
            padding: 15px;
            background-color: #f9f9f9;
            border-radius: 5px;
        }
        .legend-item {
            display: inline-block;
            margin-right: 20px;
            margin-bottom: 10px;
        }
        .legend-color {
            display: inline-block;
            width: 20px;
            height: 20px;
            border-radius: 3px;
            margin-right: 5px;
            vertical-align: middle;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Seating Arrangement Chart</h1>
        <p>Room: ' . htmlspecialchars($room_layout['room_no']) . '</p>
        <p>Generated: ' . date('Y-m-d H:i:s') . '</p>
    </div>
    
    <div class="room-container">
        <div class="tables-grid">';
    
    foreach ($tables as $table_no => $table_seats) {
        $html .= '<div class="table-box">
            <div class="table-title">Table ' . $table_no . '</div>
            <div class="seats-grid">';
        
        $rows = [];
        foreach ($table_seats as $seat_idx => $seat) {
            if (!isset($rows[$seat['row']])) {
                $rows[$seat['row']] = [];
            }
            $rows[$seat['row']][$seat['col']] = $seat_idx;
        }
        
        ksort($rows);
        
        foreach ($rows as $row_num => $cols) {
            $html .= '<div class="seat-row">';
            ksort($cols);
            
            foreach ($cols as $col_num => $seat_idx) {
                $seat = $table_seats[$seat_idx];
                $student = $assignment[$seat_idx] ?? null;
                
                $class = 'seat-cell';
                if ($student) {
                    $class .= ' filled';
                    $dept_class = 'dept-' . strtolower($student['dept'] ?? 'unknown');
                    $class .= ' ' . $dept_class;
                    $content = $student['roll'];
                } else {
                    $class .= ' empty';
                    $content = '';
                }
                
                $html .= '<div class="' . $class . '" title="' . $seat['label'] . '">' . htmlspecialchars($content) . '</div>';
            }
            
            $html .= '</div>';
        }
        
        $html .= '</div></div>';
    }
    
    $html .= '</div></div>
    <div class="legend">
        <strong>Department Legend:</strong><br>
        <div class="legend-item">
            <span class="legend-color dept-cse"></span>
            <span>CSE</span>
        </div>
        <div class="legend-item">
            <span class="legend-color dept-me"></span>
            <span>ME</span>
        </div>
        <div class="legend-item">
            <span class="legend-color dept-bca"></span>
            <span>BCA</span>
        </div>
        <div class="legend-item">
            <span class="legend-color dept-bcom"></span>
            <span>BCOM</span>
        </div>
    </div>
</body>
</html>';
    
    $uploads_dir = __DIR__ . '/../uploads';
    if (!is_dir($uploads_dir)) mkdir($uploads_dir, 0755, true);
    
    $timestamp = time();
    $html_file = $uploads_dir . '/seating_' . $upload_id . '_' . $timestamp . '.html';
    $pdf_file = $uploads_dir . '/seating_' . $upload_id . '_' . $timestamp . '.pdf';
    
    file_put_contents($html_file, $html);
    
    if (class_exists('Dompdf\Dompdf')) {
        try {
            $dompdf = new \Dompdf\Dompdf();
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();
            file_put_contents($pdf_file, $dompdf->output());
            return 'uploads/seating_' . $upload_id . '_' . $timestamp . '.pdf';
        } catch (Exception $e) {
            return 'uploads/seating_' . $upload_id . '_' . $timestamp . '.html';
        }
    }
    
    return 'uploads/seating_' . $upload_id . '_' . $timestamp . '.html';
}

function handle_pdf_request() {
    $upload_id = isset($_POST['upload_id']) ? intval($_POST['upload_id']) : (isset($_GET['upload_id']) ? intval($_GET['upload_id']) : null);
    
    if (!$upload_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing upload_id parameter']);
        exit;
    }
    
    $data = fetch_seating_data_from_db($upload_id);
    
    if (!$data) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Seating data not found for upload_id: ' . $upload_id]);
        exit;
    }
    
    $seating_data = $data['seating_data'];
    
    if (!$seating_data || !isset($seating_data['rooms'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid seating data structure']);
        exit;
    }
    
    $all_seats = [];
    $all_assignments = [];
    
    foreach ($seating_data['rooms'] as $room) {
        foreach ($room['tables'] as $table) {
            foreach ($table['seats'] as $seat_idx => $seat) {
                $all_seats[$seat_idx] = [
                    'table_no' => $table['table_no'],
                    'row' => $seat['row'],
                    'col' => $seat['col'],
                    'label' => $table['table_no'] . '-' . $seat['row'] . '-' . $seat['col']
                ];
                
                if (isset($seat['assignment'])) {
                    $all_assignments[$seat_idx] = $seat['assignment'];
                }
            }
        }
    }
    
    $room_layout = [
        'room_no' => $data['room_no'],
        'exam_date' => $data['exam_date'],
        'session' => $data['session']
    ];
    
    $pdf_path = generate_seating_pdf($upload_id, $all_assignments, $all_seats, $room_layout);
    
    if (!$pdf_path) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to generate PDF']);
        exit;
    }
    
    $full_path = __DIR__ . '/../' . $pdf_path;
    
    if (!file_exists($full_path)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'PDF file could not be created']);
        exit;
    }
    
    $exam_date = str_replace('-', '', $data['exam_date']);
    $session = $data['session'];
    $room = str_replace(' ', '_', $data['room_no']);
    $download_filename = "Exam_Seating_" . $exam_date . "_" . $session . "_" . $room . ".pdf";
    
    if (pathinfo($full_path, PATHINFO_EXTENSION) === 'pdf') {
        header('Content-Type: application/pdf');
    } else {
        header('Content-Type: text/html');
        $download_filename = str_replace('.pdf', '.html', $download_filename);
    }
    
    header('Content-Disposition: attachment; filename="' . $download_filename . '"');
    header('Content-Length: ' . filesize($full_path));
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    readfile($full_path);
    exit;
}

handle_pdf_request();
?>
```

---

## Implementation Checklist

- [ ] ViewSeatsActivity.java - Added SAVE button handler methods
- [ ] PdfDownloadHelper.java - Created new utility class
- [ ] ApiRepository.java - Added downloadSeatingPDF() method
- [ ] ApiService.java - Added generatePDF() interface method
- [ ] AndroidManifest.xml - Added file access permissions
- [ ] GenerateSeatsActivity.java - Pass upload_id to intent
- [ ] generate_pdf.php - Converted to API endpoint
- [ ] Database - Contains seating_assignments and uploads tables
- [ ] DOMPDF - Installed on PHP server (composer require dompdf/dompdf)
- [ ] uploads/ folder - Created and writable on server

---

## Testing Steps

1. Open app as faculty
2. Upload CSV with student data
3. Generate seating arrangement
4. View Generated Seats page
5. Click SAVE button
6. Grant permission if prompted (Android 6-9)
7. Wait for "Generating PDF..." dialog
8. Check device Downloads folder
9. Verify PDF filename and content

---

End of Code Reference
