-- Complaint system migration
USE hostel_management;

CREATE TABLE IF NOT EXISTS complaints (
    complaint_id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    room_id INT,
    title VARCHAR(150) NOT NULL,
    category ENUM('room', 'cleanliness', 'security', 'food', 'staff', 'other') DEFAULT 'other',
    description TEXT NOT NULL,
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    status ENUM('open', 'in_progress', 'resolved', 'closed') DEFAULT 'open',
    requested_by INT,
    requested_by_student_id INT,
    requested_by_type ENUM('user', 'student') DEFAULT 'student',
    assigned_to INT,
    resolution_notes TEXT,
    resolved_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE RESTRICT,
    FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE SET NULL,
    FOREIGN KEY (requested_by) REFERENCES users(user_id) ON DELETE SET NULL,
    FOREIGN KEY (requested_by_student_id) REFERENCES students(student_id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_to) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_student_id (student_id),
    INDEX idx_room_id (room_id),
    INDEX idx_status (status),
    INDEX idx_priority (priority),
    INDEX idx_requested_by (requested_by),
    INDEX idx_requested_by_student_id (requested_by_student_id),
    INDEX idx_requested_by_type (requested_by_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
