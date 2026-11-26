<?php
require __DIR__ . '/config.php';
require __DIR__ . '/includes/layout.php';
$rooms = db()->query("SELECT * FROM rooms WHERE room_status = 'active' ORDER BY price_per_night")->fetchAll();
$checkIn = trim((string) ($_GET['check_in'] ?? ''));
$checkOut = trim((string) ($_GET['check_out'] ?? ''));
$guests = max(1, (int) ($_GET['guests'] ?? 1));
$searched = $checkIn !== '' || $checkOut !== '';
if ($searched) {
    if (!valid_dates($checkIn, $checkOut)) {
        $error = 'Choose a valid check-in date and a check-out date after it.';
    } else {
        $stmt = db()->prepare("SELECT r.* FROM rooms r WHERE r.room_status = 'active' AND r.max_guests >= ? AND NOT EXISTS (SELECT 1 FROM bookings b WHERE b.room_id = r.room_id AND b.booking_status = 'confirmed' AND b.check_in < ? AND b.check_out > ?) ORDER BY r.price_per_night");
        $stmt->execute([$guests, $checkOut, $checkIn]);
        $rooms = $stmt->fetchAll();
        $nights = nights_between($checkIn, $checkOut);
    }
}
render_header('Rooms & stays', 'rooms');
?>
<section class="page-hero rooms-page-hero">
  <p class="eyebrow">SLEEP WELL. WAKE NEAR THE WATER.</p><h1>Your own little<br><em>piece of the coast.</em></h1>
  <p>Thoughtful stays for slow mornings, sandy feet and one more night.</p>
</section>
<section class="search-panel section-wrap" aria-label="Search room availability">
  <?php if (!empty($error)): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endif; ?>
  <form class="search-form" action="<?= e(app_url('rooms.php')) ?>" method="get">
    <label>Check in<input type="date" name="check_in" min="<?= e(date('Y-m-d')) ?>" value="<?= e($checkIn) ?>" required></label>
    <label>Check out<input type="date" name="check_out" min="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>" value="<?= e($checkOut) ?>" required></label>
    <label>Guests<select name="guests"><?php for ($i = 1; $i <= 8; $i++): ?><option value="<?= $i ?>" <?= $guests === $i ? 'selected' : '' ?>><?= $i ?> guest<?= $i > 1 ? 's' : '' ?></option><?php endfor; ?></select></label>
    <button class="button button-dark" type="submit">Check rooms <span aria-hidden="true">↗</span></button>
  </form>
</section>
<section class="room-listing section-wrap">
  <div class="section-heading"><div><p class="eyebrow"><?= $searched && empty($error) ? 'YOUR DATES, YOUR OPTIONS' : 'FIND YOUR FIT' ?></p><h2><?= $searched && empty($error) ? count($rooms) . ' room' . (count($rooms) === 1 ? '' : 's') . ' for your stay' : 'Made for <em>slow living.</em>' ?></h2></div><?php if ($searched && empty($error)): ?><p class="muted"><?= (int) $nights ?> night<?= $nights === 1 ? '' : 's' ?> · <?= e(date('M j', strtotime($checkIn))) ?> – <?= e(date('M j, Y', strtotime($checkOut))) ?></p><?php endif; ?></div>
  <?php if ($rooms): ?><div class="room-grid"><?php foreach ($rooms as $room) room_card($room); ?></div>
  <?php else: ?><div class="empty-state"><h3><?= $searched ? 'No rooms available for those dates' : 'No rooms available right now' ?></h3><p><?= $searched ? 'Try another date range or fewer guests. We would love to have you.' : 'Please check back soon for available stays.' ?></p><?php if ($searched): ?><a class="text-link" href="<?= e(app_url('rooms.php')) ?>">Clear search <span aria-hidden="true">↗</span></a><?php endif; ?></div><?php endif; ?>
</section>
<?php render_footer(); ?>
