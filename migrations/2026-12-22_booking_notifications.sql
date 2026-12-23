-- Booking notification tracking migration
ALTER TABLE bookings
  ADD COLUMN IF NOT EXISTS admin_seen_at DATETIME NULL AFTER created_at,
  ADD COLUMN IF NOT EXISTS admin_email_sent_at DATETIME NULL AFTER admin_seen_at,
  ADD COLUMN IF NOT EXISTS customer_email_sent_at DATETIME NULL AFTER admin_email_sent_at;

-- Existing bookings are historical and should not appear as unread notifications.
UPDATE bookings SET admin_seen_at = COALESCE(admin_seen_at, created_at)
WHERE admin_seen_at IS NULL;
