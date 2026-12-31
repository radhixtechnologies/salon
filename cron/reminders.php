<?php
/**
 * Cron Script: Sends appointment reminders 24 hours and 2 hours before appointment.
 * Run via CLI/Cron every 15 minutes:
 *   php /path/to/salon/cron/reminders.php
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/notifications.php';

$now = time();
$in24hStart = date('Y-m-d H:i:s', $now + 23 * 3600);
$in24hEnd   = date('Y-m-d H:i:s', $now + 25 * 3600);

$in2hStart  = date('Y-m-d H:i:s', $now + 90 * 60);
$in2hEnd    = date('Y-m-d H:i:s', $now + 150 * 60);

// 24-hour reminders
$stmt24 = db()->prepare("SELECT b.*, br.name_en AS branch_name FROM bookings b JOIN branches br ON b.branch_id = br.id WHERE b.status IN ('pending','confirmed') AND b.reminder_24h_sent = 0 AND CONCAT(b.booking_date, ' ', b.start_time) BETWEEN ? AND ?");
$stmt24->execute([$in24hStart, $in24hEnd]);
$count24 = 0;
foreach ($stmt24->fetchAll() as $bk) {
    $msg = "Reminder (24h): Your Lumiere Salon appointment ({$bk['booking_code']}) at {$bk['branch_name']} is tomorrow at " . substr($bk['start_time'], 0, 5) . ".";
    if (!empty($bk['customer_email'])) {
        send_salon_email($bk['customer_email'], '24-Hour Appointment Reminder — ' . $bk['booking_code'], "<p>{$msg}</p>");
    }
    send_salon_sms($bk['customer_phone'], $msg);
    send_salon_whatsapp($bk['customer_phone'], $msg);
    db()->prepare('UPDATE bookings SET reminder_24h_sent = 1 WHERE id = ?')->execute([$bk['id']]);
    $count24++;
}

// 2-hour reminders
$stmt2 = db()->prepare("SELECT b.*, br.name_en AS branch_name FROM bookings b JOIN branches br ON b.branch_id = br.id WHERE b.status IN ('pending','confirmed') AND b.reminder_2h_sent = 0 AND CONCAT(b.booking_date, ' ', b.start_time) BETWEEN ? AND ?");
$stmt2->execute([$in2hStart, $in2hEnd]);
$count2 = 0;
foreach ($stmt2->fetchAll() as $bk) {
    $msg = "Reminder (2h): We look forward to seeing you in 2 hours at {$bk['branch_name']} for {$bk['booking_code']}.";
    if (!empty($bk['customer_email'])) {
        send_salon_email($bk['customer_email'], '2-Hour Appointment Reminder — ' . $bk['booking_code'], "<p>{$msg}</p>");
    }
    send_salon_sms($bk['customer_phone'], $msg);
    send_salon_whatsapp($bk['customer_phone'], $msg);
    db()->prepare('UPDATE bookings SET reminder_2h_sent = 1 WHERE id = ?')->execute([$bk['id']]);
    $count2++;
}

echo date('Y-m-d H:i:s') . " — Sent {$count24} (24h) and {$count2} (2h) reminders.\n";
