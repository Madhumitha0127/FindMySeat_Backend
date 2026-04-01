-- SQL to create seat_allocation table used by seating_generator.php
CREATE TABLE IF NOT EXISTS seat_allocation (
  id INT AUTO_INCREMENT PRIMARY KEY,
  exam_id INT NOT NULL,
  room_id INT NOT NULL,
  table_no INT NOT NULL,
  seat_index INT NOT NULL,
  roll_no VARCHAR(128) NOT NULL,
  department VARCHAR(128),
  subject VARCHAR(128),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
