USE hostel_management;

ALTER TABLE room_allocations
    ADD INDEX idx_student_status (student_id, allocation_status),
    ADD INDEX idx_room_status (room_id, allocation_status);

ALTER TABLE complaints
    ADD INDEX idx_created_at (created_at),
    ADD INDEX idx_student_status_created (student_id, status, created_at);

ALTER TABLE payments
    ADD INDEX idx_status_payment_date (payment_status, payment_date),
    ADD INDEX idx_allocation_payment_date (allocation_id, payment_date);

ALTER TABLE room_change_requests
    ADD INDEX idx_created_at (created_at),
    ADD INDEX idx_student_status_created (student_id, status, created_at);

ALTER TABLE audit_logs
    ADD INDEX idx_action_created (action, created_at);
