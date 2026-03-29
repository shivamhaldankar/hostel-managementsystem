-- Student authentication migration for existing databases
-- Run this once in phpMyAdmin before using student login.

ALTER TABLE students
ADD COLUMN IF NOT EXISTS password_hash VARCHAR(255) NULL AFTER email;
