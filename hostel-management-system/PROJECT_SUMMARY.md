# Project Summary

## Overview

This project is a PHP/MySQL hostel management application intended for XAMPP-style deployment. It supports operational management for staff/admin and a self-service portal for students.

## What is implemented

- Staff/admin authentication via `users`
- Student authentication via `students`
- Student creation with initial password generation
- Dashboard with role-aware content
- Student management
- Room management
- Room allocation workflow
- Staff/admin payment history management
- Student payment history view and payment proof upload
- Complaint registration and status updates
- Student room details view
- Student room-change request submission and review workflow
- Audit log writes for core actions

## Core database tables

- `users`
- `students`
- `rooms`
- `room_allocations`
- `payments`
- `maintenance_requests`
- `complaints`
- `room_change_requests`
- `audit_logs`

## Authentication summary

- Staff/admin sign in from `pages/login.php`
- Student sign in from `pages/student-login.php`
- `actions/login_process.php` checks `users` first, then `students`
- Student initial password format is `registration_number@123`

## Current operational notes

- `index.php` routes guests to the student sign-in page.
- Students can submit and track their own complaints.
- Students can view their room details and submit room-change requests.
- Students can view recorded payments and upload proof images for existing payment records.
- Staff and admin can record payment history and update payment status.
- Student password change is still a placeholder in the profile page.
- Existing databases may need migrations for `students.password_hash`, payment proofs, and room-change requests.

## Current limitations

- `maintenance_requests` has schema support but no management UI.
- Some documentation originally described features that were not actually implemented; those docs have now been aligned to the code.
- Real UPI checkout is not an end-to-end verified payment gateway; payment operations remain manually confirmed by staff/admin.

## Upgrade path for old installs

1. Run `database/student_auth_migration.sql`
2. Run `database/backfill_student_passwords.php`
3. If needed, run `database/add_complaints_module.sql`
4. If needed, run `database/payment_proof_migration.sql`
5. If needed, run `database/room_change_requests_migration.sql`

## Recommended next features

1. Password reset/change flows
2. Room-change approval completion tied to real re-allocation
3. Maintenance request UI
4. Production hardening and environment separation
5. Better payment reconciliation and proof review workflow
