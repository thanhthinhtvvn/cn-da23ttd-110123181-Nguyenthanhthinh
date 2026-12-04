-- Run this against the existing museum database in phpMyAdmin.
-- Existing registrations/reviews stay marked as seen; new submissions set their flags to 0.
ALTER TABLE `visit_registrations`
    MODIFY COLUMN `email` varchar(100) DEFAULT NULL;

SET @has_notification_column = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'visit_registrations'
      AND COLUMN_NAME = 'admin_notification_seen'
);

SET @notification_column_migration = IF(
    @has_notification_column = 0,
    'ALTER TABLE `visit_registrations` ADD COLUMN `admin_notification_seen` TINYINT(1) NOT NULL DEFAULT 1',
    'SELECT 1'
);

PREPARE visit_registration_migration FROM @notification_column_migration;
EXECUTE visit_registration_migration;
DEALLOCATE PREPARE visit_registration_migration;

SET @has_review_notification_column = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'reviews'
      AND COLUMN_NAME = 'admin_notification_seen'
);

SET @review_notification_column_migration = IF(
    @has_review_notification_column = 0,
    'ALTER TABLE `reviews` ADD COLUMN `admin_notification_seen` TINYINT(1) NOT NULL DEFAULT 1',
    'SELECT 1'
);

PREPARE review_notification_migration FROM @review_notification_column_migration;
EXECUTE review_notification_migration;
DEALLOCATE PREPARE review_notification_migration;
