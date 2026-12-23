-- Denzil Media booking idempotency and availability migration.
-- Run once. Existing booking rows are retained; unmatched legacy service/time
-- values remain NULL and are treated as protected schedule conflicts.

ALTER TABLE `bookings`
  ADD COLUMN `submission_token` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL AFTER `booking_ref`,
  ADD COLUMN `service_id` INT NULL AFTER `user_id`,
  ADD COLUMN `start_time` TIME NULL AFTER `time_slot`,
  ADD COLUMN `end_time` TIME NULL AFTER `start_time`;

ALTER TABLE `bookings`
  MODIFY COLUMN `status` ENUM('Pending', 'Confirmed', 'Rescheduled', 'Completed', 'Cancelled', 'Rejected') NULL DEFAULT 'Pending';

CREATE UNIQUE INDEX `uq_booking_submission_token` ON `bookings` (`submission_token`);
CREATE INDEX `idx_booking_service_slot` ON `bookings` (`service_id`, `booking_date`, `status`, `start_time`, `end_time`);

ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_booking_service`
  FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL;

UPDATE `bookings` AS b
JOIN (
  SELECT `name`, MIN(`id`) AS `service_id`
  FROM `services`
  GROUP BY `name`
  HAVING COUNT(*) = 1
) AS s ON s.`name` = b.`service_name`
SET b.`service_id` = s.`service_id`
WHERE b.`service_id` IS NULL;

UPDATE `bookings`
SET `start_time` = '09:00:00', `end_time` = '13:00:00'
WHERE `start_time` IS NULL AND `end_time` IS NULL
  AND `time_slot` = 'Morning (9:00 AM - 1:00 PM)';

UPDATE `bookings`
SET `start_time` = '14:00:00', `end_time` = '18:00:00'
WHERE `start_time` IS NULL AND `end_time` IS NULL
  AND `time_slot` = 'Afternoon (2:00 PM - 6:00 PM)';

UPDATE `bookings`
SET `start_time` = '16:00:00', `end_time` = '19:00:00'
WHERE `start_time` IS NULL AND `end_time` IS NULL
  AND `time_slot` = 'Golden Hour / Sunset (4:00 PM - 7:00 PM)';

CREATE TABLE `booking_schedule_locks` (
  `booking_date` DATE NOT NULL,
  PRIMARY KEY (`booking_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
