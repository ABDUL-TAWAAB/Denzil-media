-- Denzil Media event and portfolio integration migration
-- Run once. Existing event and portfolio records are preserved.

ALTER TABLE `events`
  ADD COLUMN `summary` VARCHAR(255) NULL AFTER `description`,
  ADD COLUMN `event_start_date` DATE NULL AFTER `event_date`,
  ADD COLUMN `status` ENUM('upcoming','ongoing','completed','cancelled') NOT NULL DEFAULT 'upcoming' AFTER `summary`,
  ADD COLUMN `manual_completed` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`;

-- Preserve existing formatted dates by converting known seed/administrator date formats.
UPDATE `events`
SET `event_start_date` = STR_TO_DATE(`event_date`, '%M %d, %Y')
WHERE `event_start_date` IS NULL AND STR_TO_DATE(`event_date`, '%M %d, %Y') IS NOT NULL;

ALTER TABLE `portfolio`
  ADD COLUMN `event_id` INT NULL AFTER `id`;

CREATE UNIQUE INDEX `uniq_portfolio_event_id` ON `portfolio` (`event_id`);

ALTER TABLE `portfolio`
  ADD CONSTRAINT `fk_portfolio_event`
  FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE SET NULL;

UPDATE `events`
SET `status` = 'completed', `manual_completed` = 1
WHERE `event_start_date` IS NOT NULL AND `event_start_date` < CURDATE();

UPDATE `events`
SET `status` = 'upcoming'
WHERE `manual_completed` = 0
  AND (`event_start_date` IS NULL OR `event_start_date` >= CURDATE());
