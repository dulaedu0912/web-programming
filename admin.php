<?php
require __DIR__ . '/config.php';
require __DIR__ . '/includes/layout.php';
require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'save_room') {
        $roomId = (int) ($_POST['room_id'] ?? 0);
        $roomName = trim((string) ($_POST['room_name'] ?? ''));
        $roomType = trim((string) ($_POST['room_type'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $facilities = trim((string) ($_POST['facilities'] ?? ''));
        $imageUrl = trim((string) ($_POST['image_url'] ?? ''));
        $price = filter_var($_POST['price_per_night'] ?? null, FILTER_VALIDATE_FLOAT);
        $maxGuests = filter_var($_POST['max_guests'] ?? null, FILTER_VALIDATE_INT);
        $roomImageOptions = room_image_options();
        if ($roomName === '' || strlen($roomName) > 120 || $roomType === '' || strlen($roomType) > 60 || $description === '' || $facilities === '' || strlen($facilities) > 255 || !isset($roomImageOptions[$imageUrl]) || $price === false || $price <= 0 || $price > 99999999.99 || $maxGuests === false || $maxGuests < 1 || $maxGuests > 12) {
            flash('error', 'Check the room details: choose a local room photo, enter a positive price, and set capacity from 1–12.');
        } elseif ($roomId > 0) {
            $stmt = $pdo->prepare('UPDATE rooms SET room_name=?, room_type=?, description=?, facilities=?, image_url=?, price_per_night=?, max_guests=? WHERE room_id=?');
            $stmt->execute([$roomName, $roomType, $description, $facilities, $imageUrl, $price, $maxGuests, $roomId]);
            flash('success', 'Room details updated.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO rooms (room_name, room_type, description, facilities, image_url, price_per_night, max_guests, room_status) VALUES (?, ?, ?, ?, ?, ?, ?, 'active')");
            $stmt->execute([$roomName, $roomType, $description, $facilities, $imageUrl, $price, $maxGuests]);
            flash('success', 'New room added.');
        }
        header('Location: ' . app_url('admin.php#rooms'));
        exit;
    }
    if ($action === 'toggle_room') {
        $stmt = $pdo->prepare("UPDATE rooms SET room_status = IF(room_status = 'active', 'inactive', 'active') WHERE room_id = ?");
        $stmt->execute([(int) ($_POST['room_id'] ?? 0)]);
        flash('success', 'Room availability status updated.');
        header('Location: ' . app_url('admin.php#rooms'));
        exit;
    }
    if ($action === 'booking_status') {
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $newStatus = (string) ($_POST['booking_status'] ?? '');
        if (!in_array($newStatus, ['confirmed', 'cancelled'], true)) {
            flash('error', 'Choose a valid booking status.');
        } elseif ($newStatus === 'confirmed') {
            $pdo->beginTransaction();
            try {
                $query = $pdo->prepare('SELECT room_id, check_in, check_out FROM bookings WHERE booking_id = ? AND booking_status = ? FOR UPDATE');
                $query->execute([$bookingId, 'pending']);
                $booking = $query->fetch();
                if (!$booking) {
                    $pdo->rollBack();
                    flash('error', 'This booking is no longer pending.');
                } else {
                    $lock = $pdo->prepare('SELECT room_id FROM rooms WHERE room_id = ? FOR UPDATE');
                    $lock->execute([$booking['room_id']]);
                    $lock->fetch();
                    $conflict = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE room_id = ? AND booking_status = 'confirmed' AND booking_id <> ? AND check_in < ? AND check_out > ?");
                    $conflict->execute([$booking['room_id'], $bookingId, $booking['check_out'], $booking['check_in']]);
                    if ((int) $conflict->fetchColumn() > 0) {
                        $pdo->rollBack();
                        flash('error', 'Cannot confirm: another confirmed booking overlaps those dates.');
                    } else {
                        $update = $pdo->prepare("UPDATE bookings SET booking_status = 'confirmed' WHERE booking_id = ?");
                        $update->execute([$bookingId]);
                        $pdo->commit();
                        flash('success', 'Booking confirmed.');
                    }
                }
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $exception;
            }
        } else {
            $stmt = $pdo->prepare("UPDATE bookings SET booking_status = 'cancelled' WHERE booking_id = ? AND booking_status IN ('pending', 'confirmed')");
            $stmt->execute([$bookingId]);
            flash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Booking cancelled.' : 'That booking could not be cancelled.');
        }
        header('Location: ' . app_url('admin.php#reservations'));
        exit;
    }
}

$rooms = $pdo->query('SELECT * FROM rooms ORDER BY room_id')->fetchAll();
$bookings = $pdo->query('SELECT b.*, r.room_name FROM bookings b JOIN rooms r ON r.room_id=b.room_id ORDER BY b.booking_date DESC')->fetchAll();
$counts = $pdo->query("SELECT COUNT(*) AS all_bookings, SUM(booking_status='pending') AS pending_count, SUM(booking_status='confirmed') AS confirmed_count FROM bookings")->fetch();
$editRoom = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editing = null;
foreach ($rooms as $candidate) if ((int) $candidate['room_id'] === $editRoom) $editing = $candidate;
$editingImage = $editing ? room_image_path($editing['image_url']) : '';
render_header('Villa management');
?>
<section class="admin-heading section-wrap"><div><p class="eyebrow">VILLA OPERATIONS</p><h1>Manage the <em>villa.</em></h1></div><span class="admin-label">ADMIN DASHBOARD</span></section>
<section class="admin-content section-wrap">
  <div class="stats-row"><article><span>Total bookings</span><strong><?= (int) ($counts['all_bookings'] ?? 0) ?></strong></article><article><span>Awaiting response</span><strong><?= (int) ($counts['pending_count'] ?? 0) ?></strong></article><article><span>Confirmed stays</span><strong><?= (int) ($counts['confirmed_count'] ?? 0) ?></strong></article></div>
  <section class="admin-section" id="reservations"><div class="section-heading"><div><p class="eyebrow">GUEST STAYS</p><h2>Reservations</h2></div></div>
  <?php if ($bookings): ?><div class="table-wrap"><table><thead><tr><th>Guest</th><th>Room & dates</th><th>Total</th><th>Status</th><th>Update</th></tr></thead><tbody>
  <?php foreach ($bookings as $booking): ?><tr><td><strong><?= e($booking['guest_name']) ?></strong><small><?= e($booking['guest_email']) ?> · <?= e($booking['guest_contact']) ?></small></td><td><?= e($booking['room_name']) ?><small><?= e(date('M j', strtotime($booking['check_in']))) ?> – <?= e(date('M j, Y', strtotime($booking['check_out']))) ?></small></td><td><?= money($booking['total_amount']) ?></td><td><span class="status status-<?= e($booking['booking_status']) ?>"><?= ucfirst(e($booking['booking_status'])) ?></span></td><td><?php if ($booking['booking_status'] === 'pending'): ?><form class="inline-actions" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="booking_status"><input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>"><button class="mini-button" name="booking_status" value="confirmed" type="submit">Confirm</button><button class="mini-button mini-danger" name="booking_status" value="cancelled" type="submit">Cancel</button></form><?php elseif ($booking['booking_status'] === 'confirmed'): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="booking_status"><input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>"><button class="text-link cancel-link" name="booking_status" value="cancelled" type="submit">Cancel stay</button></form><?php else: ?><span class="muted">—</span><?php endif; ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php else: ?><p class="empty-note">No reservations yet.</p><?php endif; ?></section>
  <section class="admin-section" id="rooms"><div class="section-heading"><div><p class="eyebrow">YOUR ACCOMMODATION</p><h2>Rooms</h2></div></div>
  <div class="admin-room-list"><?php foreach ($rooms as $room): ?><article><div><strong><?= e($room['room_name']) ?></strong><small><?= e($room['room_type']) ?> · <?= money($room['price_per_night']) ?> / night · Sleeps <?= (int) $room['max_guests'] ?></small></div><span class="status status-<?= e($room['room_status']) ?>"><?= ucfirst(e($room['room_status'])) ?></span><div class="inline-actions"><a class="text-link" href="<?= e(app_url('admin.php')) ?>?edit=<?= (int) $room['room_id'] ?>#rooms">Edit</a><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle_room"><input type="hidden" name="room_id" value="<?= (int) $room['room_id'] ?>"><button class="text-link" type="submit"><?= $room['room_status'] === 'active' ? 'Deactivate' : 'Activate' ?></button></form></div></article><?php endforeach; ?></div>
  <div class="room-editor"><p class="eyebrow"><?= $editing ? 'UPDATE ACCOMMODATION' : 'ADD TO YOUR VILLA' ?></p><h3><?= $editing ? 'Edit room' : 'Add a room' ?></h3>
  <form method="post" class="stack-form admin-room-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_room"><input type="hidden" name="room_id" value="<?= (int) ($editing['room_id'] ?? 0) ?>">
    <div class="form-two"><label>Room name<input name="room_name" required value="<?= e($editing['room_name'] ?? '') ?>"></label><label>Room type<input name="room_type" required value="<?= e($editing['room_type'] ?? '') ?>"></label></div>
    <label>Description<textarea name="description" rows="2" required><?= e($editing['description'] ?? '') ?></textarea></label><div class="form-two"><label>Facilities<input name="facilities" required value="<?= e($editing['facilities'] ?? '') ?>"></label><label>Room photo<select name="image_url" required><option value="" disabled <?= $editing ? '' : 'selected' ?>>Choose a local photo</option><?php foreach (room_image_options() as $path => $label): ?><option value="<?= e($path) ?>" <?= $editingImage === $path ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label></div>
    <div class="form-two"><label>Price per night (LKR)<input name="price_per_night" type="number" min="1" step="1" required value="<?= e((string) ($editing['price_per_night'] ?? '')) ?>"></label><label>Maximum guests<input name="max_guests" type="number" min="1" max="12" required value="<?= e((string) ($editing['max_guests'] ?? '2')) ?>"></label></div>
    <div class="inline-actions"><button class="button button-dark" type="submit"><?= $editing ? 'Save changes' : 'Add room' ?> <span aria-hidden="true">↗</span></button><?php if ($editing): ?><a class="text-link" href="<?= e(app_url('admin.php#rooms')) ?>">Stop editing</a><?php endif; ?></div>
  </form></div></section>
</section>
<?php render_footer(); ?>
