# Seating Generation Logic & Functionality - Detailed Documentation

## Overview
The FindSeat system automatically assigns exam seating to students across multiple rooms and tables. The seating is generated based on student roll numbers, departments, and subject codes from uploaded CSV files.

---

## 1. System Architecture

### Components
- **Backend**: PHP API endpoints on XAMPP
- **Database**: MySQL (`generated_seats`, `csv_uploads`, `students` tables)
- **Frontend**: Android app with RecyclerView adapters
- **Room Layout**: Fixed structure (4 tables × 4 rows × 5 columns = 20 seats per table)

### Key Files
1. `seating_generator.php` - Main logic that generates and assigns seating
2. `seating_layout.php` - Defines room and table structure
3. `get_generated_seats.php` - Retrieves generated seating for a specific room
4. `student_search_seat.php` - Allows students to find their seat

---

## 2. Data Flow

### Step 1: CSV Upload
```
User uploads CSV file containing:
  - Roll Number (Student ID)
  - Student Name
  - Department
  - Subject Code
  - Section
    ↓
File is stored in /uploads/ directory
Record is saved in csv_uploads table:
  - id (upload_id)
  - file_path
  - room_no
  - created_at
```

### Step 2: Seating Generation
```
POST/GET /api/seating_generator.php
Parameters:
  - upload_id (required): ID of CSV upload
  - per_table (optional): Students per table (default: 8)
  - room_no (optional): Room number/label
    ↓
Generator reads CSV, parses students
    ↓
Groups students by roll number suffix
    ↓
Assigns groups to tables
    ↓
Assigns students to specific seats
    ↓
Saves to generated_seats table
```

### Step 3: Retrieval & Display
```
Android app calls:
GET /api/get_generated_seats.php?upload_id=X&room_no=R101
    ↓
Returns JSON with table layout and seat assignments
    ↓
Android displays in RecyclerView (TablesAdapter)
```

---

## 3. Seating Generation Algorithm

### 3.1 Student Grouping by Roll Suffix

**Current Logic**: Students are grouped by the **last 2 digits of their roll number** (roll suffix).

**Example**:
```
Roll Number   | Suffix | Group
252534001     | 01     | Group-01
252534002     | 02     | Group-02
252534005     | 05     | Group-05
252534001     | 01     | Group-01  (another student)
```

**Purpose**: 
- Ensures deterministic, consistent grouping
- Students with same suffix are seated together
- Maintains fairness and organization

### 3.2 Roll Suffix Group Creation

```php
// In seating_generator.php, lines 224-238:

foreach ($pool as $stu) {
    $roll = $stu['roll'];
    $suffix = substr($roll, -2);  // Get last 2 digits
    
    if (!isset($rollSuffixGroups[$suffix])) {
        $rollSuffixGroups[$suffix] = [];
    }
    $rollSuffixGroups[$suffix][] = $stu;
}

// Groups are sorted: 01, 02, 03, ..., 30
ksort($rollSuffixGroups);

// Ensure continuous keys (if gaps exist, fill with empty arrays)
for ($s = $min; $s <= $max; $s++) {
    $k = str_pad($s, 2, '0', STR_PAD_LEFT);
    if (!isset($rollSuffixGroups[$k])) {
        $rollSuffixGroups[$k] = [];
    }
}
```

### 3.3 Room & Table Structure

**Layout per Room**:
```
Room Layout (e.g., Room R101):
┌─────────────────────────────┐
│  Table 1    Table 2         │
│  (4×5)      (4×5)           │
│                             │
│  Table 3    Table 4         │
│  (4×5)      (4×5)           │
└─────────────────────────────┘

Each Table:
  - 4 rows
  - 5 columns
  - Total: 20 seats per table
  - Seats labeled: T1-R1C1, T1-R1C2, ..., T1-R4C5

Full Room:
  - 4 tables × 20 seats = 80 seats total
```

**Seat Numbering Format**: `T{table_no}-R{row}C{column}`
- Example: `T1-R2C4` = Table 1, Row 2, Column 4
- Example: `T3-R1C1` = Table 3, Row 1, Column 1

### 3.4 Group-to-Table Assignment (Room-Index Offset Mapping)

**Key Concept**: Different rooms get different starting suffix groups.

**Formula**:
```
For each room:
  room_index = 0, 1, 2, ... (order in room_list)
  numTables = 4 (always 4 tables per room)
  
  start_suffix_index = (room_index × numTables) % total_suffix_groups
  
For each table in the room:
  table_index = 0, 1, 2, 3
  suffix_index = (start_suffix_index + table_index) % total_suffix_groups
  assigned_suffix = suffix_groups[suffix_index]
```

**Example** (with 30 suffix groups: 01 to 30):
```
Room 1 (room_index=0):
  start = (0 × 4) % 30 = 0
  Table 1 → suffix 01 (index 0)
  Table 2 → suffix 02 (index 1)
  Table 3 → suffix 03 (index 2)
  Table 4 → suffix 04 (index 3)

Room 2 (room_index=1):
  start = (1 × 4) % 30 = 4
  Table 1 → suffix 05 (index 4)
  Table 2 → suffix 06 (index 5)
  Table 3 → suffix 07 (index 6)
  Table 4 → suffix 08 (index 7)

Room 3 (room_index=2):
  start = (2 × 4) % 30 = 8
  Table 1 → suffix 09 (index 8)
  Table 2 → suffix 10 (index 9)
  ... and so on
```

**Benefit**: Each room gets a unique set of students, no duplicates across rooms.

### 3.5 Student Assignment to Seats (Within a Table)

**Process**:
```
1. Get students for the assigned suffix
2. Get available seats in the table (20 seats)
3. Assign up to 20 students to the 20 seats
4. Excess students go to "extras" pool
```

**Seat Ordering**: Even/Odd layout optimization
```php
$even = [];
$odd = [];
for ($rr = 1; $rr <= 4; $rr++) {
    for ($cc = 1; $cc <= 5; $cc++) {
        $id = "T{$tno}-R{$rr}C{$cc}";
        if ((($rr + $cc) % 2) == 0) $even[] = $id;
        else $odd[] = $id;
    }
}
$seatOrder = array_merge($even, $odd);
```

This alternates between even and odd seated positions (checkerboard-like pattern).

### 3.6 Overflow/Extras Handling

**What happens if a suffix group has more students than table capacity?**

```
1. Each group is capped at table capacity (≤ 20 students)
2. Excess students are added to "extras" pool
3. After all groups are assigned, extras fill remaining empty seats:
   - Iterate through tables
   - Fill empty seats with extras in order
   - Any remaining extras are listed as "leftover"
```

**Code**:
```php
// Fill remaining seats from extras
if (!empty($extras)) {
    foreach ($tableSeatMap as $tno => $seatIds) {
        $bucketIndex = array_search($tno, $tableNums, true);
        $cap = count($seatIds);
        $current = count($tableBuckets[$bucketIndex]);
        while ($current < $cap && !empty($extras)) {
            $tableBuckets[$bucketIndex][] = array_shift($extras);
            $current++;
        }
    }
}
```

---

## 4. Database Storage

### Table: `csv_uploads`
```sql
CREATE TABLE csv_uploads (
  id INT PRIMARY KEY AUTO_INCREMENT,
  file_path VARCHAR(255),
  room_no VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

**Example Data**:
```
id | file_path                        | room_no
1  | 1764824440_students_dummy.csv   | R101
2  | 1765162347_Exam_Seating_data... | R102, R103
```

### Table: `generated_seats`
```sql
CREATE TABLE generated_seats (
  id INT PRIMARY KEY AUTO_INCREMENT,
  upload_id INT,
  seat_no VARCHAR(20),        -- e.g., T1-R2C4
  student_roll VARCHAR(20),   -- e.g., 252534001
  subject_code VARCHAR(100),  -- e.g., Data Structures
  room_no VARCHAR(50),        -- e.g., R101
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (upload_id) REFERENCES csv_uploads(id)
);
```

**Example Data**:
```
id | upload_id | seat_no     | student_roll | subject_code | room_no | created_at
1  | 1         | T1-R1C1     | 252534001    | DSA          | R101    | 2026-01-04
2  | 1         | T1-R1C2     | 252534002    | DSA          | R101    | 2026-01-04
3  | 1         | T2-R1C1     | 252534005    | DSA          | R101    | 2026-01-04
4  | 1         | T1-R1C1     | 252534001    | DSA          | R102    | 2026-01-04
```

**Key Point**: Same student can appear in multiple rooms with **different seat assignments**.

---

## 5. API Endpoints

### 5.1 Generate Seating
**Endpoint**: `POST /api/seating_generator.php`

**Request** (JSON Body):
```json
{
  "upload_id": 1,
  "per_table": 8,
  "room_no": "R101"
}
```

**Response** (Success):
```json
{
  "success": true,
  "message": "Seating generated and saved",
  "students_count": 120,
  "seats_available": 160,
  "assigned_count": 120,
  "assigned": [
    {
      "seat_no": "T1-R1C1",
      "roll": "252534001",
      "subject": "DSA",
      "room_no": "R101",
      "table_no": 1
    },
    ...
  ],
  "assignments": [
    {
      "room_id": 1,
      "room_name": "R101",
      "tables": [
        {
          "table_no": 1,
          "seats": ["252534001", "252534002", "252534003", ...]
        },
        ...
      ]
    }
  ]
}
```

### 5.2 Retrieve Generated Seats
**Endpoint**: `GET /api/get_generated_seats.php?upload_id=1&room_no=R101`

**Response** (JSON):
```json
{
  "success": true,
  "upload_id": 1,
  "room_no": "R101",
  "tables": [
    {
      "table_no": 1,
      "rows": 4,
      "cols": 5,
      "seats": [
        [
          {"roll": "252534001", "subject": "DSA"},
          {"roll": "252534002", "subject": "DSA"},
          null,
          null,
          null
        ],
        [null, null, null, null, null],
        [null, null, null, null, null],
        [null, null, null, null, null]
      ]
    },
    ...
  ]
}
```

**Filtering**: Includes `WHERE room_no = ?` to ensure room-specific data.

### 5.3 Student Search Seat
**Endpoint**: `GET /api/student_search_seat.php?roll_no=252534001`

**Response** (JSON):
```json
{
  "success": true,
  "seat": {
    "roll_no": "252534001",
    "department": "CSE",
    "room_no": "R101",
    "seat_no": "T1-R2C3"
  }
}
```

---

## 6. Android Frontend Integration

### 6.1 Student Search Flow
```
StudentSearchActivity (user enters roll)
    ↓
searchBtn.setOnClickListener()
    ↓
Pass roll via Intent to StudentResultShowActivity
    ↓
StudentResultShowActivity
    ↓
FetchSeatTask (AsyncTask) calls:
  GET /api/student_search_seat.php?roll_no=XXXX
    ↓
Parse JSON response
    ↓
Create StudentSeat model
    ↓
StudentResultAdapter displays result
```

### 6.2 Data Models

**StudentSeat.java**:
```java
public class StudentSeat {
    public String roll;
    public String department;
    public String room;
    public String seatNo;
}
```

### 6.3 RecyclerView Adapters

**StudentResultAdapter.java**: Displays search results
- Shows 1 result card with roll, room, seat details

**TablesAdapter.java**: Displays seating layout
- Shows 4 tables per room
- Each table shows 4×5 grid of students

---

## 7. Key Features & Logic Points

### 7.1 Deterministic Seating
- Same roll number always gets same seat in same room
- Based on predictable roll-suffix grouping
- Reproducible across multiple runs

### 7.2 Multi-Room Support
- Different rooms get different suffix groups
- No duplicate students across rooms
- Each room is independently managed

### 7.3 Seat Uniqueness
- Each seat can only hold ONE student
- No overallocation
- Empty seats handled gracefully

### 7.4 Overflow Handling
- Groups > 20 students: extras fill remaining tables
- Excess students: marked as "leftover"
- Clear warning in response

### 7.5 CSV Parsing
- Flexible column detection (name, department, subject, section)
- Handles BOM and encoding issues
- Skips empty rows

---

## 8. Example Workflow

### Scenario: Upload CSV with 120 students for 2 rooms

**Input CSV** (Exam Details.csv):
```
Roll Number | Name           | Department | Subject Code | Section
252534001   | Student A      | CSE        | DSA          | A1
252534002   | Student B      | CSE        | DSA          | A1
252534005   | Student C      | IT         | DSA          | B1
...
(120 students total)
```

**Step 1**: Upload file
- File saved: `/uploads/1765162347_Exam_Seating_dataset.csv`
- CSV record created: `id=5, room_no="R101, R102"`

**Step 2**: Generate seating
```
POST /api/seating_generator.php
{
  "upload_id": 5,
  "per_table": 20,
  "room_no": "R101, R102"
}
```

**Step 3**: Backend processes
1. Read CSV → 120 students
2. Group by suffix: 01→4 students, 02→4 students, ..., 30→4 students (example)
3. Assign to Room 1 (R101):
   - Table 1: suffix 01 (4 students)
   - Table 2: suffix 02 (4 students)
   - Table 3: suffix 03 (4 students)
   - Table 4: suffix 04 (4 students)
4. Assign to Room 2 (R102):
   - Table 1: suffix 05 (4 students)
   - Table 2: suffix 06 (4 students)
   - Table 3: suffix 07 (4 students)
   - Table 4: suffix 08 (4 students)
5. Insert all 240 seat assignments into `generated_seats` table

**Step 4**: Student retrieves seating
```
GET /api/student_search_seat.php?roll_no=252534005
```
Response:
```json
{
  "success": true,
  "seat": {
    "roll_no": "252534005",
    "department": "IT",
    "room_no": "R101",
    "seat_no": "T3-R1C1"
  }
}
```

**Step 5**: Android displays
- Student sees: "Room: R101, Seat: Table 3, Row 1, Column 1"

---

## 9. Troubleshooting

### Problem: "Seat not found"
**Cause**: Student roll not in CSV or not generated yet
**Solution**: Verify roll exists in CSV, regenerate seating

### Problem: Duplicate students in same room
**Cause**: Bug in suffix grouping or database not cleared
**Solution**: Check `generated_seats` has correct `room_no` filter, re-run generator

### Problem: Uneven table distribution
**Cause**: Student count not divisible by tables, overflow to extras
**Solution**: Normal behavior, extras fill empty seats

### Problem: Different seating each generation
**Cause**: Using non-deterministic order or missing ksort()
**Solution**: Verify `ksort($rollSuffixGroups)` is applied

---

## 10. Performance Considerations

- **CSV Parsing**: O(n) where n = number of students
- **Grouping**: O(n) hash map construction + O(k log k) where k = unique suffixes
- **Assignment**: O(n) iteration through groups and seats
- **Database**: Single DELETE + Multiple INSERT (batched)
- **Typical time**: < 2 seconds for 1000 students

---

## 11. Future Enhancements

1. **Department-based grouping**: Group by extracted department ID (middle digits of roll)
2. **Section-based sub-grouping**: After department, sort by section within department
3. **Subject-based splitting**: Separate students by subject code into different tables
4. **Conflict detection**: Prevent same subject in same table
5. **Custom layout**: Support variable table sizes and room configurations
6. **Batch generation**: Generate for all rooms in single call
7. **Seat history**: Track seating changes over time
8. **Randomization**: Optional shuffling of seats within constraints

---

## Glossary

- **Roll Number**: Student ID (e.g., 252534001)
- **Roll Suffix**: Last 2 digits of roll (e.g., 01)
- **Suffix Group**: All students with same last 2 digits
- **Table**: Physical exam seating table with 4 rows × 5 columns
- **Room**: Physical exam room with 4 tables
- **Seat No**: Identifier like "T1-R2C4" (Table 1, Row 2, Column 4)
- **Upload ID**: Primary key in `csv_uploads` table
- **Generated Seats**: Complete assignment data stored in `generated_seats` table

