USE hostel_management;

-- Allow student-authored complaints while keeping staff/admin ownership for existing records.
ALTER TABLE complaints
    MODIFY requested_by INT NULL;

ALTER TABLE complaints
    ADD COLUMN requested_by_student_id INT NULL AFTER requested_by,
    ADD COLUMN requested_by_type ENUM('user', 'student') DEFAULT 'student' AFTER requested_by_student_id;

ALTER TABLE complaints
    DROP FOREIGN KEY complaints_ibfk_3;

ALTER TABLE complaints
    ADD CONSTRAINT fk_complaints_requested_by_user
        FOREIGN KEY (requested_by) REFERENCES users(user_id) ON DELETE SET NULL,
    ADD CONSTRAINT fk_complaints_requested_by_student
        FOREIGN KEY (requested_by_student_id) REFERENCES students(student_id) ON DELETE SET NULL;

UPDATE complaints
SET requested_by_type = CASE
    WHEN requested_by IS NULL THEN 'student'
    ELSE 'user'
END
WHERE requested_by_type IS NULL OR requested_by_type = '';

CREATE INDEX idx_requested_by_student_id ON complaints (requested_by_student_id);
CREATE INDEX idx_requested_by_type ON complaints (requested_by_type);
