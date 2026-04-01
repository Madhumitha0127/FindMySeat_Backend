# PDF Seating Arrangement - Complete Implementation Guide

## Overview
This document explains the complete flow of generating and downloading a PDF of the exam seating arrangement, from the Android app's SAVE button through the PHP backend.

---

## Architecture Flow Diagram

```
Android App (ViewSeatsActivity)
    ↓
    SAVE Button Click
    ↓
    Check Permissions (WRITE_EXTERNAL_STORAGE)
    ↓
    ApiRepository.downloadSeatingPDF(upload_id)
    ↓
    Retrofit API Call → generate_pdf.php
    ↓
    PHP Backend (generate_pdf.php)
    ↓
    Fetch seating data from database
    ↓
    Generate HTML/PDF with DOMPDF
    ↓
    Return PDF as downloadable file
    ↓
    PdfDownloadHelper.savePdfToDownloads()
    ↓
    Save to Device Downloads Folder
    ↓
    Display Success Toast
```

---

## Component 1: Android Side

### 1.1 ViewSeatsActivity - Main Activity

**Location:** `app/src/main/java/com/example/mysample/ViewSeatsActivity.java`

**Key Methods:**

#### `onSaveButtonClicked()`
- Triggered when user clicks SAVE button
- Validates upload_id from intent
- Checks write permission status

#### `requestWritePermission()`
- For API 29 and below: Requests `WRITE_EXTERNAL_STORAGE` permission
- For API 30+: No specific permission needed (scoped storage)
- Calls `downloadPDF()` on success

#### `onRequestPermissionsResult()`
- Handles permission callback
- Proceeds with download if granted

#### `downloadPDF()`
- Shows progress dialog "Generating PDF..."
- Calls `apiRepository.downloadSeatingPDF(currentUploadId, callback)`
- On success: Uses `PdfDownloadHelper` to save file
- On error: Shows error toast

**Sample Code Flow:**
```java
Button saveButton = findViewById(R.id.saveButton);
saveButton.setOnClickListener(v -> onSaveButtonClicked());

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
```

### 1.2 PdfDownloadHelper - Utility Class

**Location:** `app/src/main/java/com/example/mysample/utils/PdfDownloadHelper.java`

**Key Methods:**

#### `hasWritePermission()`
- Checks if permission is available
- Returns `true` for API 30+
- Checks `WRITE_EXTERNAL_STORAGE` for API 29-

#### `getRequiredPermissions()`
- Returns array of permissions to request
- Empty for API 30+, array for API 29-

#### `savePdfToDownloads(InputStream, fileName)`
- Reads input stream from response
- Creates file in Downloads folder
- Handles file naming conflicts (adds _1, _2, etc.)
- Shows success/error toast

#### `getDownloadsDirectory()`
- Gets proper Downloads folder path
- Handles both scoped storage (API 30+) and traditional storage

#### `getFileNameFromHeader(contentDisposition, defaultFileName)`
- Extracts filename from HTTP response header
- Falls back to default name if header missing

### 1.3 ApiRepository - Network Layer

**Location:** `app/src/main/java/com/example/mysample/network/ApiRepository.java`

**Key Method:**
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
                callback.onError("Failed to download PDF");
            }
        }

        @Override
        public void onFailure(Call<okhttp3.ResponseBody> call, Throwable t) {
            callback.onError(t.getMessage());
        }
    });
}
```

### 1.4 ApiService - Retrofit Interface

**Location:** `app/src/main/java/com/example/mysample/network/ApiService.java`

**Method:**
```java
@FormUrlEncoded
@POST("generate_pdf.php")
Call<ResponseBody> generatePDF(
        @Field("upload_id") int uploadId
);
```

### 1.5 AndroidManifest.xml - Permissions

**Required Permissions:**
```xml
<uses-permission android:name="android.permission.INTERNET" />
<uses-permission android:name="android.permission.WRITE_EXTERNAL_STORAGE" />
<uses-permission android:name="android.permission.READ_EXTERNAL_STORAGE" />
```

### 1.6 Intent Extra - Upload ID

**In GenerateSeatsActivity (line ~327):**
```java
Intent intent = new Intent(GenerateSeatsActivity.this, ViewSeatsActivity.class);
intent.putParcelableArrayListExtra("rooms", rooms);
intent.putExtra("exam_date", passedExamDate);
intent.putExtra("session", passedSession);
// NEW: Pass upload_id for PDF generation
intent.putExtra("upload_id", uploadResp.upload_id);
startActivity(intent);
```

**In ViewSeatsActivity.onCreate():**
```java
// Get upload_id from intent (required for PDF generation)
currentUploadId = getIntent().getIntExtra("upload_id", -1);
```

---

## Component 2: PHP Backend

### 2.1 generate_pdf.php - API Endpoint

**Location:** `api/generate_pdf.php`

**Main Functions:**

#### `fetch_seating_data_from_db($upload_id)`
- Queries database for seating assignment data
- Joins with uploads table to get exam_date, session, room_no
- Returns array with seating_data, exam details

#### `generate_seating_pdf($upload_id, $assignment, $seats, $room_layout)`
- Organizes seats by table
- Generates styled HTML for PDF
- Uses DOMPDF if available, otherwise returns HTML
- Saves file to uploads folder

#### `handle_pdf_request()`
- Main API entry point
- Gets upload_id from POST/GET
- Fetches seating data from DB
- Generates PDF
- Sets proper HTTP headers for download
- Returns PDF as downloadable file

**Key HTTP Headers:**
```php
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="Exam_Seating_19-01-2026_FN.pdf"');
header('Content-Length: ' . filesize($full_path));
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
```

**PDF Filename Format:**
```
Exam_Seating_{DATE}_{SESSION}_{ROOM}.pdf

Examples:
- Exam_Seating_19012026_FN_Room101.pdf
- Exam_Seating_20012026_AN_Lab202.pdf
```

**Database Queries:**
```sql
-- Fetch seating assignment
SELECT seating_data, created_at FROM seating_assignments 
WHERE upload_id = ?

-- Fetch upload details
SELECT upload_id, exam_date, session, room_no, csv_file 
FROM uploads WHERE id = ?
```

**Response Structure:**
- Success: Raw PDF binary file with proper headers
- Error: JSON response with error message (400/404/500 status codes)

---

## Step-by-Step Flow

### **User Action: Click SAVE Button**

1. **ViewSeatsActivity.onSaveButtonClicked()**
   - Validates `currentUploadId != -1`
   - Checks if `pdfDownloadHelper.hasWritePermission()`

2. **Permission Check**
   - If API 30+: No permission needed → proceed to step 4
   - If API 29-: Check `WRITE_EXTERNAL_STORAGE` permission
     - If not granted: Request permission via `ActivityCompat.requestPermissions()`
     - Wait for `onRequestPermissionsResult()` callback

3. **onRequestPermissionsResult() Callback**
   - If all permissions granted: Proceed to step 4
   - If denied: Show toast and return

4. **ViewSeatsActivity.downloadPDF()**
   - Show `ProgressDialog` with "Generating PDF..." message
   - Call `apiRepository.downloadSeatingPDF(currentUploadId, callback)`

5. **ApiRepository.downloadSeatingPDF()**
   - Create Retrofit call: `apiService.generatePDF(uploadId)`
   - Send POST request to `generate_pdf.php` with `upload_id` parameter

### **Backend: Process Request**

6. **generate_pdf.php - handle_pdf_request()**
   - Extract `upload_id` from request
   - Call `fetch_seating_data_from_db(upload_id)`
   - Query database: Get seating assignment data
   - Query database: Get exam_date, session, room_no

7. **generate_pdf.php - generate_seating_pdf()**
   - Parse seating_data JSON
   - Build seats array with table_no, row, col
   - Build assignments array with roll, name, dept
   - Generate styled HTML with seat grid layout
   - Attempt DOMPDF conversion (if available) → PDF
   - Fall back to HTML if DOMPDF unavailable
   - Save to `uploads/` folder

8. **HTTP Response**
   - Set headers: `Content-Type: application/pdf`
   - Set headers: `Content-Disposition: attachment; filename="Exam_Seating_19-01-2026_FN.pdf"`
   - Output file binary data
   - Exit

### **Android: Save File**

9. **ApiRepository Callback - onSuccess(ResponseBody)**
   - Dismiss progress dialog
   - Get filename from response header
   - Call `pdfDownloadHelper.savePdfToDownloads(inputStream, fileName)`

10. **PdfDownloadHelper.savePdfToDownloads()**
    - Get Downloads directory via `getDownloadsDirectory()`
    - Create new File object in Downloads
    - Handle filename conflicts (append _1, _2, etc. if exists)
    - Write input stream to file
    - Show success toast: "PDF saved: Exam_Seating_19-01-2026_FN.pdf"

11. **User Verification**
    - Open device file manager
    - Navigate to **Downloads** folder
    - PDF file is visible and ready to open/share

---

## API Contract

### Request
```
POST /api/generate_pdf.php
Content-Type: application/x-www-form-urlencoded

Body:
upload_id=123
```

### Success Response (200 OK)
```
Content-Type: application/pdf
Content-Disposition: attachment; filename="Exam_Seating_19-01-2026_FN.pdf"
Content-Length: 52840

[Binary PDF data]
```

### Error Response (400/404/500)
```json
{
    "success": false,
    "message": "Seating data not found for upload_id: 123"
}
```

---

## File Locations & Naming

### Android
- **Activity:** ViewSeatsActivity.java
- **Helper:** PdfDownloadHelper.java
- **Repository:** ApiRepository.java (downloadSeatingPDF method)
- **Service:** ApiService.java (generatePDF method)
- **Manifest:** AndroidManifest.xml (permissions)

### PHP
- **API Endpoint:** api/generate_pdf.php
- **Output Directory:** uploads/ (for generated PDFs)
- **Filename Format:** `seating_{upload_id}_{timestamp}.pdf`

### Device Storage
- **Save Location:** `/storage/emulated/0/Download/`
- **Filename Format:** `Exam_Seating_{DATE}_{SESSION}_{ROOM}.pdf`
- **Example:** `Exam_Seating_19012026_FN_Room101.pdf`

---

## Error Handling

### Android Side
| Error | Handling |
|-------|----------|
| Upload ID not found (-1) | Toast: "Error: Upload ID not found" |
| Permission denied | Toast: "Permission denied. Cannot save PDF." |
| Network error | Toast: "Failed to download PDF: [error message]" |
| File save error | Toast: "Error saving PDF: [error message]" |

### PHP Side
| Error | HTTP Code | Response |
|-------|-----------|----------|
| Missing upload_id | 400 | JSON: "Missing upload_id parameter" |
| No seating data found | 404 | JSON: "Seating data not found..." |
| Invalid seating structure | 400 | JSON: "Invalid seating data structure" |
| PDF generation failed | 500 | JSON: "Failed to generate PDF" |

---

## Testing Checklist

- [ ] SAVE button appears in ViewSeatsActivity layout
- [ ] Clicking SAVE shows "Generating PDF..." progress dialog
- [ ] PDF is downloaded from backend
- [ ] File is saved in device Downloads folder
- [ ] Filename format is correct: `Exam_Seating_DDMMYYYY_SESSION_ROOM.pdf`
- [ ] PDF can be opened and displays full seating layout
- [ ] Seating layout shows all rooms, tables, and student roll numbers
- [ ] Department color coding is applied correctly
- [ ] Permissions are requested on API 29 and below
- [ ] File conflicts are handled (files renamed to _1, _2, etc.)
- [ ] Success toast shows correct filename

---

## Troubleshooting

### PDF Not Downloading
1. Check if `upload_id` is being passed correctly in Intent
2. Verify database has seating data for this upload_id
3. Check PHP error logs in `logs/` folder
4. Ensure DOMPDF is installed via composer (optional but recommended)

### File Not Saving to Downloads
1. Check if READ/WRITE_EXTERNAL_STORAGE permissions are granted
2. Verify device has available storage space
3. Check if Downloads folder exists or can be created
4. For API 30+, ensure scoped storage is properly configured

### Wrong Filename
1. Check if `Content-Disposition` header is set in PHP
2. Verify exam_date, session, room_no are correct in database
3. Check for special characters that might be removed

### PDF Shows Wrong Content
1. Verify seating_data JSON in database is valid
2. Check if assignments are properly populated
3. Test with DOMPDF library installed vs. without

---

## Future Enhancements

1. **Email PDF:** Add option to email PDF instead of downloading
2. **Print Dialog:** Show native Android print dialog instead of file save
3. **QR Code:** Embed QR code in PDF linking to online seating viewer
4. **Multiple Formats:** Support download as Excel/CSV in addition to PDF
5. **Compression:** Compress PDF before download to reduce file size
6. **Schedule Download:** Allow scheduled PDF generation and download
7. **PDF Signing:** Add digital signature to generated PDFs for authenticity

---

## Summary

The complete PDF generation and download workflow involves:
1. **Android UI** - SAVE button in ViewSeatsActivity
2. **Permission Handling** - PdfDownloadHelper manages platform-specific permissions
3. **Network Layer** - ApiRepository and ApiService make Retrofit call
4. **PHP Backend** - generate_pdf.php fetches data and generates PDF
5. **File Storage** - PdfDownloadHelper saves PDF to Downloads folder
6. **User Feedback** - Toasts inform user of success/failure

All components work together seamlessly to provide a complete PDF generation and download experience.
