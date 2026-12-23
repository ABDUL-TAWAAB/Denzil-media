<?php
require_once __DIR__ . '/../config/db.php';

if (!$pdo) {
    fwrite(STDERR, "Database unavailable.\n");
    exit(1);
}

try {
    $columns = $pdo->query('SHOW COLUMNS FROM bookings')->fetchAll(PDO::FETCH_COLUMN, 0);
    $columns = array_map('strtolower', $columns);

    if (!in_array('admin_seen_at', $columns, true)) {
        $pdo->exec('ALTER TABLE bookings ADD COLUMN admin_seen_at DATETIME NULL AFTER created_at');
    }
    if (!in_array('customer_email_sent_at', $columns, true)) {
        $pdo->exec('ALTER TABLE bookings ADD COLUMN customer_email_sent_at DATETIME NULL AFTER admin_seen_at');
    }
    if (!in_array('admin_email_sent_at', $columns, true)) {
        $pdo->exec('ALTER TABLE bookings ADD COLUMN admin_email_sent_at DATETIME NULL AFTER admin_seen_at');
    }

    $pdo->exec("UPDATE bookings SET admin_seen_at = COALESCE(admin_seen_at, created_at) WHERE admin_seen_at IS NULL");
    echo "Booking notification migration applied successfully.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . "\n");
    exit(1);
}
