<?php
require __DIR__ . '/config.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();
$bookingId = (int) ($_POST['booking_id'] ?? 0);
$stmt = db()->prepare("UPDATE bookings SET booking_status = 'cancelled' WHERE booking_id = ? AND user_id = ? AND booking_status = 'pending'");
$stmt->execute([$bookingId, current_user()['user_id']]);
flash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Your pending booking request was cancelled.' : 'That pending booking could not be cancelled.');
header('Location: ' . app_url('my-bookings.php'));
exit;
