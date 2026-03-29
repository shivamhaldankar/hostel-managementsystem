USE hostel_management;

ALTER TABLE payments
    ADD COLUMN proof_image_path VARCHAR(255) NULL AFTER receipt_number;
