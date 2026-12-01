<?php
require __DIR__ . '/config.php';
require __DIR__ . '/includes/layout.php';
require_login();
$stmt = db()->prepare('SELECT b.*, r.room_name, r.image_url FROM bookings b JOIN rooms r ON r.room_id = b.room_id WHERE b.user_id = ? ORDER BY b.booking_date DESC');
$stmt->execute([current_user()['user_id']]);
$bookings = $stmt->fetchAll();
render_header('My bookings', 'bookings');
?>
<section class="page-hero compact-hero"><p class="eyebrow">YOUR LITTLE GETAWAYS</p><h1>My <em>bookings.</em></h1><p>All the details for the days you have by the sea.</p></section>
<section class="booking-list section-wrap">
  <?php if ($bookings): ?>
    <?php foreach ($bookings as $booking): ?>
    <article class="booking-item">
      <div class="booking-item-image"><img src="<?= e(room_image_url($booking['image_url'])) ?>" alt="<?= e($booking['room_name']) ?>" width="190" height="140" loading="lazy" decoding="async"></div>
      <div class="booking-item-details"><p class="eyebrow">BOOKING #<?= (int) $booking['booking_id'] ?></p><h2><?= e($booking['room_name']) ?></h2><p><?= e(date('M j, Y', strtotime($booking['check_in']))) ?> – <?= e(date('M j, Y', strtotime($booking['check_out']))) ?> · <?= (int) $booking['guests'] ?> guest<?= (int) $booking['guests'] === 1 ? '' : 's' ?></p><span class="status status-<?= e($booking['booking_status']) ?>"><?= ucfirst(e($booking['booking_status'])) ?></span></div>
      <div class="booking-item-action"><strong><?= money($booking['total_amount']) ?></strong><small><?= nights_between($booking['check_in'], $booking['check_out']) ?> nights</small>
        <?php if ($booking['booking_status'] === 'pending'): ?><form method="post" action="<?= e(app_url('cancel-booking.php')) ?>" data-confirm="Cancel this booking request?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>"><button class="text-link cancel-link" type="submit">Cancel request</button></form><?php endif; ?>
      </div>
    </article>
    <?php endforeach; ?>
  <?php else: ?><div class="empty-state"><span aria-hidden="true">⌂</span><h2>No bookings yet</h2><p>Your coast-side escape is still out there.</p><a class="button button-dark" href="<?= e(app_url('rooms.php')) ?>">Explore rooms <span aria-hidden="true">↗</span></a></div><?php endif; ?>
</section>
<?php render_footer(); ?>
