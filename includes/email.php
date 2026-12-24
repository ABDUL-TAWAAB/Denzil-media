<?php

require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;

$denzilEnvFile = __DIR__ . '/../.env';
if (is_file($denzilEnvFile)) {
    foreach (file($denzilEnvFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $denzilEnvLine) {
        $denzilEnvLine = trim($denzilEnvLine);
        if ($denzilEnvLine === '' || str_starts_with($denzilEnvLine, '#') || !str_contains($denzilEnvLine, '=')) continue;
        [$denzilEnvKey, $denzilEnvValue] = array_map('trim', explode('=', $denzilEnvLine, 2));
        $denzilEnvValue = trim($denzilEnvValue, " \t\n\r\0\x0B\"'");
        if ($denzilEnvKey !== '' && getenv($denzilEnvKey) === false) putenv($denzilEnvKey . '=' . $denzilEnvValue);
    }
}

function denzilMailLog(string $message): void {
    $line = '[' . date('Y-m-d H:i:s') . '] ' . str_replace(["\r", "\n"], ' ', $message) . PHP_EOL;
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) @mkdir($logDir, 0755, true);
    @file_put_contents($logDir . '/mail.log', $line, FILE_APPEND | LOCK_EX);
}

function denzilBookingEmailRow(array $booking): array {
    return [
        'reference' => $booking['booking_ref'] ?? '',
        'client_name' => $booking['client_name'] ?? '',
        'client_email' => $booking['client_email'] ?? '',
        'client_phone' => $booking['client_phone'] ?? '',
        'service_name' => $booking['service_name'] ?? '',
        'package_name' => $booking['package_name'] ?? $booking['service_name'] ?? '',
        'booking_date' => $booking['booking_date'] ?? '',
        'time_slot' => $booking['time_slot'] ?? '',
        'event_type' => $booking['event_type'] ?? '',
        'location' => $booking['location'] ?? '',
        'total_amount' => (float)($booking['total_amount'] ?? 0),
        'notes' => $booking['notes'] ?? '',
        'status' => $booking['status'] ?? 'Pending',
    ];
}

function denzilEmailTemplate(string $title, string $intro, array $fields, string $closing = '', ?string $actionUrl = null, string $actionLabel = 'Learn more'): array {
    $rows = '';
    foreach ($fields as $label => $value) {
        $rows .= '<tr><td style="padding:8px 12px;border-bottom:1px solid #eee;color:#666;font-size:13px;width:150px;"><strong>' . htmlspecialchars((string)$label) . '</strong></td><td style="padding:8px 12px;border-bottom:1px solid #eee;color:#111;font-size:13px;">' . nl2br(htmlspecialchars((string)$value)) . '</td></tr>';
    }
    $actionHtml = '';
    $actionText = '';
    if ($actionUrl !== null) {
        $actionScheme = strtolower((string)parse_url($actionUrl, PHP_URL_SCHEME));
        if (filter_var($actionUrl, FILTER_VALIDATE_URL) && in_array($actionScheme, ['http', 'https'], true)) {
            $actionHtml = '<p style="margin:24px 0 0"><a href="' . htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#facc15;color:#111827;padding:12px 18px;border-radius:6px;text-decoration:none;font-weight:bold">' . htmlspecialchars($actionLabel, ENT_QUOTES, 'UTF-8') . '</a></p>';
            $actionText = "\n\n" . $actionLabel . ': ' . $actionUrl;
        } else {
            denzilMailLog('Email action link omitted because the URL is invalid.');
        }
    }
    $html = '<div style="background:#f4f4f4;padding:24px;font-family:Arial,sans-serif;"><div style="max-width:680px;margin:auto;background:#fff;border-radius:10px;overflow:hidden"><div style="background:#111827;padding:20px 24px;color:#fff"><h1 style="margin:0;font-size:20px">DENZIL MEDIA</h1><p style="margin:4px 0 0;color:#d1d5db;font-size:12px">Photography • Videography • Podcast Production</p></div><div style="padding:24px"><h2 style="margin-top:0;color:#111827">' . htmlspecialchars($title) . '</h2><p style="color:#374151;font-size:14px;line-height:1.6">' . nl2br(htmlspecialchars($intro)) . '</p><table style="width:100%;border-collapse:collapse">' . $rows . '</table>' . ($closing ? '<p style="color:#374151;font-size:13px;line-height:1.6;margin-top:20px">' . nl2br(htmlspecialchars($closing)) . '</p>' : '') . $actionHtml . '</div></div></div>';
    $text = $title . "\n\n" . $intro . "\n\n";
    foreach ($fields as $label => $value) $text .= $label . ': ' . $value . "\n";
    if ($closing) $text .= "\n" . $closing;
    $text .= $actionText;
    return [$html, $text];
}

function denzilPublicSiteUrl(string $path): ?string {
    $siteUrl = trim((string)(getenv('SITE_URL') ?: ''));
    if ($siteUrl !== '') {
        $parts = parse_url($siteUrl);
        if (
            !is_array($parts)
            || !isset($parts['scheme'], $parts['host'])
            || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || !filter_var($siteUrl, FILTER_VALIDATE_URL)
        ) {
            denzilMailLog('Event announcement link omitted: SITE_URL is invalid.');
            return null;
        }
        $baseUrl = rtrim($siteUrl, '/');
    } else {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if (!is_string($host) || !preg_match('/^(?:[a-z\d](?:[a-z\d.-]*[a-z\d])?|\[[a-f\d:]+\])(?::\d{1,5})?$/iD', $host)) {
            denzilMailLog('Event announcement link omitted: configure SITE_URL to generate a public registration link.');
            return null;
        }
        $hostParts = parse_url('http://' . $host);
        $hostName = is_array($hostParts) ? ($hostParts['host'] ?? '') : '';
        if (
            ($hostName !== 'localhost' && !filter_var($hostName, FILTER_VALIDATE_IP) && !filter_var($hostName, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME))
            || (isset($hostParts['port']) && ($hostParts['port'] < 1 || $hostParts['port'] > 65535))
        ) {
            denzilMailLog('Event announcement link omitted: configure SITE_URL to generate a public registration link.');
            return null;
        }
        $scheme = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off' ? 'https' : 'http';
        $scriptDirectory = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/.');
        $baseUrl = $scheme . '://' . $host . $scriptDirectory;
    }

    return $baseUrl . '/' . ltrim($path, '/');
}

function denzilSendUpcomingEventAnnouncement($pdo, array $event, int $eventId): array {
    $stmt = $pdo->query("SELECT name, email FROM users WHERE role = 'client' AND COALESCE(marketing_opt_in, 1) = 1 ORDER BY id ASC");
    $recipients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $total = count($recipients);
    $sent = 0;
    $failed = 0;

    if ($total === 0) {
        return ['total' => 0, 'sent' => 0, 'failed' => 0, 'link_included' => false];
    }

    $eventUrl = denzilPublicSiteUrl('event.php?id=' . rawurlencode((string)$eventId));
    $template = denzilEmailTemplate(
        'New Event: ' . (string)$event['title'],
        'A new Denzil Media event is open for registration. Review the details below and reserve your place.',
        [
            'Event' => (string)$event['title'],
            'Date' => (string)$event['event_date'],
            'Time' => (string)($event['event_time'] ?: 'To be announced'),
            'Location' => (string)$event['location'],
            'Entry' => (float)$event['price'] <= 0 ? 'Free' : 'GH₵ ' . number_format((float)$event['price'], 2),
            'Capacity' => (int)$event['capacity'] > 0 ? (string)(int)$event['capacity'] . ' attendees' : 'No capacity limit',
            'Details' => (string)($event['summary'] ?: 'Join us for this upcoming Denzil Media event.'),
        ],
        'Spaces may be limited. We look forward to seeing you there.',
        $eventUrl,
        'View event and register'
    );
    $subject = 'New Denzil Media event: ' . (string)$event['title'];

    foreach ($recipients as $recipient) {
        $email = is_string($recipient['email'] ?? null) ? trim($recipient['email']) : '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $failed++;
            denzilMailLog('Event announcement skipped for a client with an invalid email address; event ID ' . $eventId);
            continue;
        }

        if (denzilSmtpSend($email, (string)($recipient['name'] ?: 'Denzil Media client'), $subject, $template)) {
            $sent++;
        } else {
            $failed++;
        }
    }

    return ['total' => $total, 'sent' => $sent, 'failed' => $failed, 'link_included' => $eventUrl !== null];
}

function denzilSmtpSend(string $to, string $toName, string $subject, array $template, ?string $replyTo = null): bool {
    $host = getenv('SMTP_HOST') ?: '';
    $username = getenv('SMTP_USERNAME') ?: '';
    $password = getenv('SMTP_PASSWORD') ?: '';
    $fromEmail = getenv('SMTP_FROM_EMAIL') ?: '';
    $fromName = getenv('SMTP_FROM_NAME') ?: 'Denzil Media';
    $port = (int)(getenv('SMTP_PORT') ?: 587);
    $encryption = strtolower((string)(getenv('SMTP_ENCRYPTION') ?: 'tls'));

    if (!$host || !$username || !$password || !$fromEmail || $port < 1 || $port > 65535 || !in_array($encryption, ['tls', 'ssl'], true)) {
        denzilMailLog('SMTP delivery skipped: SMTP environment configuration is incomplete or invalid for ' . $to);
        return false;
    }

    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $host;
        $mail->SMTPAuth = true;
        $mail->Username = $username;
        $mail->Password = $password;
        $mail->SMTPSecure = $encryption === 'ssl'
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $port;
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($to, $toName);
        if ($replyTo !== null && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $mail->addReplyTo($replyTo);
        } else {
            $mail->addReplyTo($fromEmail, $fromName);
        }
        $mail->Subject = $subject;
        $mail->isHTML(true);
        $mail->Body = $template[0];
        $mail->AltBody = $template[1];
        return $mail->send();
    } catch (Throwable $e) {
        denzilMailLog('SMTP delivery failed for ' . $to . ': ' . $e->getMessage());
        return false;
    }
}

function denzilSendBookingEmail(string $to, string $toName, string $subject, array $booking, bool $isAdmin = false): bool {
    $b = denzilBookingEmailRow($booking);
    $fields = [
        'Booking reference' => $b['reference'],
        'Client name' => $b['client_name'],
        'Client email' => $b['client_email'],
        'Client phone' => $b['client_phone'],
        'Service' => $b['service_name'],
        'Package' => $b['package_name'],
        'Booking date' => $b['booking_date'],
        'Time slot' => $b['time_slot'],
        'Event type' => $b['event_type'],
        'Location' => $b['location'],
        'Total amount' => 'GHS ' . number_format($b['total_amount'], 2),
        'Booking notes' => $b['notes'] !== '' ? $b['notes'] : 'None',
    ];

    if ($isAdmin) {
        $template = denzilEmailTemplate('New Service Booking Received', 'A customer has submitted a booking request. Please review and confirm it from the administrator dashboard.', $fields, 'Open the Denzil Media admin dashboard to manage this booking.');
    } else {
        $status = $b['status'];
        if ($status === 'Pending') {
            $title = 'Your Booking Request Is Received';
            $intro = 'Thank you for booking with Denzil Media. Your booking is currently PENDING until our administrator reviews and confirms the schedule.';
            $closing = 'We will contact you if any schedule details need clarification.';
        } elseif ($status === 'Confirmed') {
            $title = 'Your Booking Has Been Confirmed';
            $intro = 'Good news — Denzil Media has confirmed your booking.';
            $closing = 'Please keep this email as your booking reference.';
        } elseif ($status === 'Rescheduled') {
            $title = 'Your Booking Has Been Rescheduled';
            $intro = 'Denzil Media has rescheduled your booking. Please review the date and time details below.';
            $closing = 'Contact the team if you need to discuss these updated details.';
        } elseif ($status === 'Cancelled') {
            $title = 'Your Booking Has Been Cancelled';
            $intro = 'Denzil Media has cancelled this booking.';
            $closing = 'Contact us if you would like to submit a new booking request.';
        } elseif ($status === 'Rejected') {
            $title = 'Your Booking Request Was Not Approved';
            $intro = 'Unfortunately, Denzil Media could not approve this booking request.';
            $closing = 'Please contact us if you would like help choosing another date or time.';
        } else {
            $title = 'Your Booking Status Has Been Updated';
            $intro = 'Your Denzil Media booking status is now ' . strtoupper($status) . '.';
            $closing = 'Thank you for choosing Denzil Media.';
        }
        $template = denzilEmailTemplate($title, $intro, $fields, $closing);
    }

    return denzilSmtpSend($to, $toName, $subject, $template);
}
