<?php

function denzilBookingTimeWindows(): array {
    return [
        'Morning (9:00 AM - 1:00 PM)' => ['start' => '09:00:00', 'end' => '13:00:00'],
        'Afternoon (2:00 PM - 6:00 PM)' => ['start' => '14:00:00', 'end' => '18:00:00'],
        'Golden Hour / Sunset (4:00 PM - 7:00 PM)' => ['start' => '16:00:00', 'end' => '19:00:00'],
    ];
}

function denzilLockBookingDate(PDO $pdo, string $bookingDate): void {
    $stmt = $pdo->prepare('INSERT INTO booking_schedule_locks (booking_date) VALUES (?) ON DUPLICATE KEY UPDATE booking_date = VALUES(booking_date)');
    $stmt->execute([$bookingDate]);

    $stmt = $pdo->prepare('SELECT booking_date FROM booking_schedule_locks WHERE booking_date = ? FOR UPDATE');
    $stmt->execute([$bookingDate]);
    if (!$stmt->fetchColumn()) {
        throw new RuntimeException('Could not lock the booking date.');
    }
}

function denzilFindBookingBySubmissionToken(PDO $pdo, string $submissionToken, int $userId): ?string {
    $stmt = $pdo->prepare('SELECT booking_ref FROM bookings WHERE submission_token = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$submissionToken, $userId]);
    $reference = $stmt->fetchColumn();
    return $reference === false ? null : (string)$reference;
}

function denzilFindBookingConflict(PDO $pdo, ?int $serviceId, string $bookingDate, string $startTime, string $endTime, int $excludeBookingId = 0): ?array {
    $serviceFilter = $serviceId === null ? '' : ' AND (service_id = ? OR service_id IS NULL)';
    $params = [$bookingDate, $excludeBookingId];
    if ($serviceId !== null) {
        $params[] = $serviceId;
    }
    $params[] = $endTime;
    $params[] = $startTime;

    $stmt = $pdo->prepare(
        "SELECT id, booking_ref, service_name, booking_date, time_slot, start_time, end_time
         FROM bookings
         WHERE booking_date = ?
           AND id <> ?
           AND status IN ('Pending', 'Confirmed', 'Rescheduled')"
           . $serviceFilter .
         " AND (
               start_time IS NULL
               OR end_time IS NULL
               OR (start_time < ? AND end_time > ?)
           )
         ORDER BY start_time IS NULL DESC, start_time, id
         LIMIT 1"
    );
    $stmt->execute($params);
    $conflict = $stmt->fetch(PDO::FETCH_ASSOC);
    return $conflict ?: null;
}

function denzilFormatBookingTime(?string $time): string {
    if (!$time) {
        return '';
    }
    $date = DateTimeImmutable::createFromFormat('!H:i:s', $time, new DateTimeZone('Africa/Accra'));
    return $date ? $date->format('g:i A') : '';
}

function denzilBookingStatusBadgeClass(string $status): string {
    return [
        'Pending' => 'badge-pending',
        'Confirmed' => 'badge-confirmed',
        'Rescheduled' => 'badge-rescheduled',
        'Completed' => 'badge-completed',
        'Cancelled' => 'badge-cancelled',
        'Rejected' => 'badge-rejected',
    ][$status] ?? 'badge-pending';
}
