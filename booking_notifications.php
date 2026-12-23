<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (empty($_SESSION['user']['id']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit();
}

if (!$pdo) {
    http_response_code(503);
    echo json_encode(['error' => 'Database unavailable']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (($_GET['action'] ?? '') === 'mark_seen')) {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['admin_status_csrf'] ?? '', $csrf)) {
        http_response_code(403);
        echo json_encode(['error' => 'Invalid CSRF token']);
        exit();
    }
    $pdo->exec('UPDATE bookings SET admin_seen_at = NOW() WHERE admin_seen_at IS NULL');
    echo json_encode(['success' => true, 'unread' => 0]);
    exit();
}

try {
    $count = (int)$pdo->query('SELECT COUNT(*) FROM bookings WHERE admin_seen_at IS NULL')->fetchColumn();
    $recent = $pdo->query('SELECT id, booking_ref, client_name, service_name, total_amount, status, created_at, admin_seen_at FROM bookings ORDER BY created_at DESC, id DESC LIMIT 8')->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['unread' => $count, 'recent' => $recent]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Notifications unavailable']);
}
