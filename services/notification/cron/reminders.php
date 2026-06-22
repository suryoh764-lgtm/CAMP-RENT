<?php
// services/notification/cron/reminders.php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../../../shared/Database/Connection.php';

use CampRent\Shared\Database\Connection;

echo "[" . date('Y-m-d H:i:s') . "] Starting reminder check...\n";

// Increase execution time for large volumes
set_time_limit(300);

try {
    $pdo = Connection::getInstance();

    // H-3 Reminder
    $h3Date = date('Y-m-d', strtotime('+3 days'));
    $stmt = $pdo->prepare("
        SELECT b.id, b.booking_code, b.end_date, b.user_id, u.name, u.phone
        FROM camprent_booking.bookings b
        JOIN camprent_auth.users u ON b.user_id = u.id
        WHERE b.end_date = ? AND b.status IN ('active')
        AND NOT EXISTS (
            SELECT 1 FROM notifications n
            WHERE n.booking_id = b.id AND n.type = 'return_reminder_h3'
        )
    ");
    $stmt->execute([$h3Date]);
    $h3Bookings = $stmt->fetchAll();

    foreach ($h3Bookings as $booking) {
        echo "  Sending H-3 reminder for booking {$booking['booking_code']}\n";

        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, booking_id, type, channel, title, message, recipient, status, sent_at)
            VALUES (?, ?, 'return_reminder_h3', 'sms', 'Pengingat Pengembalian H-3',
                    ?, ?, 'sent', NOW())
        ");
        $message = "Hai {$booking['name']}, pengingat: peralatan booking {$booking['booking_code']} harus dikembalikan pada {$booking['end_date']}. Jangan lupa! - CampRent Pro";
        $stmt->execute([$booking['user_id'], $booking['id'], $message, $booking['phone']]);
    }

    // H-1 Reminder
    $h1Date = date('Y-m-d', strtotime('+1 day'));
    $stmt = $pdo->prepare("
        SELECT b.id, b.booking_code, b.end_date, b.user_id, u.name, u.phone
        FROM camprent_booking.bookings b
        JOIN camprent_auth.users u ON b.user_id = u.id
        WHERE b.end_date = ? AND b.status IN ('active')
        AND NOT EXISTS (
            SELECT 1 FROM notifications n
            WHERE n.booking_id = b.id AND n.type = 'return_reminder_h1'
        )
    ");
    $stmt->execute([$h1Date]);
    $h1Bookings = $stmt->fetchAll();

    foreach ($h1Bookings as $booking) {
        echo "  Sending H-1 reminder for booking {$booking['booking_code']}\n";

        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, booking_id, type, channel, title, message, recipient, status, sent_at)
            VALUES (?, ?, 'return_reminder_h1', 'sms', 'Pengingat Pengembalian H-1',
                    ?, ?, 'sent', NOW())
        ");
        $message = "Hai {$booking['name']}, BESOK adalah batas pengembalian booking {$booking['booking_code']} ({$booking['end_date']}). Segera kembalikan untuk hindari denda Rp 25.000/hari. - CampRent Pro";
        $stmt->execute([$booking['user_id'], $booking['id'], $message, $booking['phone']]);
    }

    // Auto-mark overdue bookings
    $stmt = $pdo->prepare("
        UPDATE camprent_booking.bookings
        SET status = 'overdue'
        WHERE end_date < CURDATE() AND status = 'active'
    ");
    $stmt->execute();
    $overdueCount = $stmt->rowCount();
    if ($overdueCount > 0) {
        echo "  Marked {$overdueCount} bookings as overdue\n";
    }

} catch (\Throwable $e) {
    echo "  ERROR: " . $e->getMessage() . "\n";
}

echo "[" . date('Y-m-d H:i:s') . "] Reminder check complete.\n";
