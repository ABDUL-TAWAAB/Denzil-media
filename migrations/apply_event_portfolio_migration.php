<?php
require_once __DIR__ . '/../config/db.php';

if (!$pdo) {
    fwrite(STDERR, "Database unavailable.\n");
    exit(1);
}

function addColumnIfMissing($pdo, $table, $column, $definition) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    $stmt->execute([$table, $column]);
    if (!(int)$stmt->fetchColumn()) {
        $pdo->exec("ALTER TABLE `$table` ADD COLUMN $definition");
        echo "Added $table.$column\n";
    }
}

addColumnIfMissing($pdo, 'events', 'summary', "`summary` VARCHAR(255) NULL AFTER `description`");
addColumnIfMissing($pdo, 'events', 'event_start_date', "`event_start_date` DATE NULL AFTER `event_date`");
addColumnIfMissing($pdo, 'events', 'status', "`status` ENUM('upcoming','ongoing','completed','cancelled') NOT NULL DEFAULT 'upcoming' AFTER `summary`");
addColumnIfMissing($pdo, 'events', 'manual_completed', "`manual_completed` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`");

$pdo->exec("UPDATE `events` SET `event_start_date` = STR_TO_DATE(`event_date`, '%M %d, %Y') WHERE `event_start_date` IS NULL AND STR_TO_DATE(`event_date`, '%M %d, %Y') IS NOT NULL");

addColumnIfMissing($pdo, 'portfolio', 'event_id', "`event_id` INT NULL AFTER `id`");

$stmt = $pdo->query("SHOW INDEX FROM `portfolio` WHERE Key_name = 'uniq_portfolio_event_id'");
if (!$stmt->fetch()) {
    $pdo->exec("CREATE UNIQUE INDEX `uniq_portfolio_event_id` ON `portfolio` (`event_id`)");
    echo "Added portfolio unique event reference\n";
}

$stmt = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'portfolio' AND CONSTRAINT_NAME = 'fk_portfolio_event'");
if (!(int)$stmt->fetchColumn()) {
    $pdo->exec("ALTER TABLE `portfolio` ADD CONSTRAINT `fk_portfolio_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE SET NULL");
    echo "Added portfolio event foreign key\n";
}

$pdo->exec("UPDATE `events` SET `status` = 'completed', `manual_completed` = 1 WHERE `event_start_date` IS NOT NULL AND `event_start_date` < CURDATE()");
$pdo->exec("UPDATE `events` SET `status` = 'upcoming' WHERE `manual_completed` = 0 AND (`event_start_date` IS NULL OR `event_start_date` >= CURDATE())");

echo "Migration completed successfully.\n";
