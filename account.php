<?php
$pageTitle = 'Client Portal';
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
$currentUser = $_SESSION['user'] ?? null;
if (!is_array($currentUser) || empty($currentUser['id'])) {
  header('Location: login.php?next=account.php');
  exit();
}
if ($currentUser['role'] === 'admin') {
  header('Location: admin.php');
  exit();
}
require_once __DIR__ . '/includes/header.php';

$bookings = [];
if ($pdo) {
    try {
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE user_id = ? ORDER BY id DESC LIMIT 10");
    $stmt->execute([$currentUser['id']]);
        $bookings = $stmt->fetchAll();
    } catch (\Exception $e) {
        $bookings = [];
    }
}
?>

<div class="container section">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:32px;">
    <div>
      <span class="section-tag">Client Dashboard</span>
      <h1 class="section-title" style="margin-bottom:4px;">My Bookings & Tickets</h1>
      <p class="section-desc">Welcome, <?php echo htmlspecialchars($currentUser['name']); ?>. Manage your scheduled sessions and event access.</p>
    </div>
    <!-- <a href="booking.php" class="btn-primary">New Booking</a> -->
  </div>

  <div class="card" style="padding:24px;margin-bottom:32px;">
    <h3 style="font-size:16px;font-weight:700;color:#fff;margin-bottom:16px;">Scheduled Productions</h3>

    <div style="overflow-x:auto;">
      <table class="data-table">
        <thead>
          <tr>
            <th>Reference</th>
            <th>Service</th>
            <th>Date</th>
            <th>Location</th>
            <th>Total (GH₵)</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($bookings)): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">No bookings yet. Your confirmed requests will appear here.</td></tr>
          <?php endif; ?>
          <?php foreach ($bookings as $b): ?>
            <tr>
              <td><strong style="color:var(--accent);"><?php echo htmlspecialchars($b['booking_ref']); ?></strong></td>
              <td><?php echo htmlspecialchars($b['service_name']); ?></td>
              <td><?php echo htmlspecialchars($b['booking_date'] . ' • ' . $b['time_slot']); ?></td>
              <td><?php echo htmlspecialchars($b['location']); ?></td>
              <td><strong>GH₵ <?php echo number_format((float)$b['total_amount'], 2); ?></strong></td>
              <td>
                <span class="badge <?php echo $b['status'] === 'Confirmed' ? 'badge-confirmed' : ($b['status'] === 'Cancelled' ? 'badge-cancelled' : 'badge-pending'); ?>">
                  <?php echo htmlspecialchars($b['status']); ?>
                </span>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Email Preferences -->
  <div class="card" style="padding:24px;">
    <h3 style="font-size:16px;font-weight:700;color:#fff;margin-bottom:12px;">Communication & Notifications</h3>
    <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px;">
      Manage the updates you receive from Denzil Media.
    </p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));gap:16px;">
      <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:#fff;">
        <input type="checkbox" checked style="accent-color:var(--accent);"> Booking schedule confirmations
      </label>
      <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:#fff;">
        <input type="checkbox" checked style="accent-color:var(--accent);"> Masterclasses & event announcements
      </label>
      <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:#fff;">
        <input type="checkbox" checked style="accent-color:var(--accent);"> Seasonal discounts & promo codes
      </label>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
