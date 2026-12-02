CREATE DATABASE IF NOT EXISTS kerjaku
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kerjaku;

CREATE TABLE IF NOT EXISTS work_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    work_date DATE NOT NULL,
    shift ENUM('Pagi','Malam','Lainnya') NOT NULL DEFAULT 'Pagi',
    time_in TIME NOT NULL,
    time_out TIME NOT NULL,
    notes VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_work_date (work_date),
    INDEX idx_work_date (work_date)
) ENGINE=InnoDB;
