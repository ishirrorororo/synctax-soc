-- Add missing columns to email_verifications table

ALTER TABLE `email_verifications` ADD COLUMN `course` VARCHAR(100) DEFAULT NULL AFTER `student_number`;
ALTER TABLE `email_verifications` ADD COLUMN `year_level` VARCHAR(10) DEFAULT NULL AFTER `course`;
ALTER TABLE `email_verifications` ADD COLUMN `section` VARCHAR(20) DEFAULT NULL AFTER `year_level`;

-- Verify the changes
SHOW COLUMNS FROM `email_verifications`;
