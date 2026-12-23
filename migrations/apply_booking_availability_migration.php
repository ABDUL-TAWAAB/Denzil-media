<?php
require_once __DIR__ . '/../config/db.php';

if (!$pdo) {
    fwrite(STDERR, "Database unavailable.\n");
    exit(1);
}

function bookingAvailabilityColumnExists(PDO $pdo, string $table, string $column): bool {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $stmt->execute([$table, $column]);
    return (int)$stmt->fetchColumn() > 0;
}

function bookingAvailabilityIndexExists(PDO $pdo, string $table, string $index): bool {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?');
    $stmt->execute([$table, $index]);
    return (int)$stmt->fetchColumn() > 0;
}

try {
    $columns = [
        'submission_token' => "`submission_token` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL AFTER `booking_ref`",
        'service_id' => '`service_id` INT NULL AFTER `user_id`',
        'start_time' => '`start_time` TIME NULL AFTER `time_slot`',
        'end_time' => '`end_time` TIME NULL AFTER `start_time`',
    ];
    foreach ($columns as $column => $definition) {
        if (!bookingAvailabilityColumnExists($pdo, 'bookings', $column)) {
            $pdo->exec("ALTER TABLE `bookings` ADD COLUMN $definition");
            echo "Added bookings.$column\n";
        }
    }

    $status = $pdo->query("SHOW COLUMNS FROM `bookings` LIKE 'status'")->fetch(PDO::FETCH_ASSOC);
    if (!$status || strpos($status['Type'], "'Rejected'") === false) {
        $pdo->exec("ALTER TABLE `bookings` MODIFY COLUMN `status` ENUM('Pending', 'Confirmed', 'Rescheduled', 'Completed', 'Cancelled', 'Rejected') NULL DEFAULT 'Pending'");
        echo "Added Rejected booking status\n";
    }

    if (!bookingAvailabilityIndexExists($pdo, 'bookings', 'uq_booking_submission_token')) {
        $pdo->exec('CREATE UNIQUE INDEX `uq_booking_submission_token` ON `bookings` (`submission_token`)');
        echo "Added unique submission-token index\n";
    }
    if (!bookingAvailabilityIndexExists($pdo, 'bookings', 'idx_booking_service_slot')) {
        $pdo->exec('CREATE INDEX `idx_booking_service_slot` ON `bookings` (`service_id`, `booking_date`, `status`, `start_time`, `end_time`)');
        echo "Added booking availability index\n";
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS `booking_schedule_locks` (
        `booking_date` DATE NOT NULL,
        PRIMARY KEY (`booking_date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $fk = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'bookings' AND CONSTRAINT_NAME = 'fk_booking_service' AND CONSTRAINT_TYPE = 'FOREIGN KEY'");
    $fk->execute();
    if (!(int)$fk->fetchColumn()) {
        $pdo->exec('ALTER TABLE `bookings` ADD CONSTRAINT `fk_booking_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL');
        echo "Added booking service foreign key\n";
    }

    $pdo->exec("UPDATE `bookings` AS b
        JOIN (
            SELECT `name`, MIN(`id`) AS `service_id`
            FROM `services`
            GROUP BY `name`
            HAVING COUNT(*) = 1
        ) AS s ON s.`name` = b.`service_name`
        SET b.`service_id` = s.`service_id`
        WHERE b.`service_id` IS NULL");

    $timeMappings = [
        'Morning (9:00 AM - 1:00 PM)' => ['09:00:00', '13:00:00'],
        'Afternoon (2:00 PM - 6:00 PM)' => ['14:00:00', '18:00:00'],
        'Golden Hour / Sunset (4:00 PM - 7:00 PM)' => ['16:00:00', '19:00:00'],
    ];
    $timeUpdate = $pdo->prepare('UPDATE `bookings` SET `start_time` = ?, `end_time` = ? WHERE `start_time` IS NULL AND `end_time` IS NULL AND `time_slot` = ?');
    foreach ($timeMappings as $slot => [$startTime, $endTime]) {
        $timeUpdate->execute([$startTime, $endTime, $slot]);
    }

    echo "Booking availability migration completed. Unmatched legacy bookings remain protected with NULL service/time fields.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . "\n");
    exit(1);
}
