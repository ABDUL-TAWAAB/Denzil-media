<?php
function eventStartDate($event) {
  if (!empty($event['event_start_date'])) return $event['event_start_date'];
  if (!empty($event['event_date'])) {
    $timestamp = strtotime($event['event_date']);
    if ($timestamp) return date('Y-m-d', $timestamp);
  }
  return null;
}

function eventComputedStatus($event) {
  if (!empty($event['status']) && $event['status'] === 'cancelled') return 'cancelled';
  if (!empty($event['manual_completed']) || (!empty($event['status']) && $event['status'] === 'completed')) return 'completed';

  // Respect an explicit admin status. This prevents a manually scheduled or
  // ongoing event from being hidden when the stored date is being corrected or
  // has passed while the event lifecycle is still in progress.
  if (!empty($event['status']) && in_array($event['status'], ['upcoming', 'ongoing'], true)) {
    return $event['status'];
  }

  $date = eventStartDate($event);
  if (!$date) return 'upcoming';
  $today = date('Y-m-d');
  if ($date < $today) return 'completed';
  if ($date === $today) return 'ongoing';
  return 'upcoming';
}

function eventDisplayDate($event) {
  $date = eventStartDate($event);
  return $date ? date('F d, Y', strtotime($date)) : ($event['event_date'] ?? 'Date to be announced');
}

function eventRegistrationCount($pdo, $eventId) {
  $stmt = $pdo->prepare('SELECT COUNT(*) FROM event_registrations WHERE event_id = ?');
  $stmt->execute([$eventId]);
  return (int)$stmt->fetchColumn();
}
