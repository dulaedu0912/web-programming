<?php
require __DIR__ . '/config.php';
require __DIR__ . '/includes/layout.php';
require_login();

$roomId = max(0, (int) ($_POST['room_id'] ?? $_GET['room_id'] ?? 0));
$stmt = db()->prepare("SELECT * FROM rooms WHERE room_id = ? AND room_status = 'active'");
$stmt->execute([$roomId]);
$room = $stmt->fetch();
if (!$room) {
    http_response_code(404);
    render_header('Room unavailable');
    ?>
    <section class="page-hero compact-hero">
      <p class="eyebrow">YOUR COASTAL STAY</p>
      <h1>This room isn't <em>available.</em></h1>
      <p>Please choose another room from the current availability.</p>
      <a class="button button-dark" href="<?= e(app_url('rooms.php')) ?>">Browse available rooms <span aria-hidden="true">↗</span></a>
    </section>
    <?php
    render_footer();
    exit;
}
$guestQuery = db()->prepare('SELECT name, email, contact_number FROM users WHERE user_id = ?');
$guestQuery->execute([current_user()['user_id']]);
$guest = $guestQuery->fetch();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $checkIn = trim((string) ($_POST['check_in'] ?? ''));
    $checkOut = trim((string) ($_POST['check_out'] ?? ''));
    $guests = (int) ($_POST['guests'] ?? 0);
    $guestName = trim((string) ($_POST['guest_name'] ?? ''));
    $guestEmail = strtolower(trim((string) ($_POST['guest_email'] ?? '')));
    $guestContact = trim((string) ($_POST['guest_contact'] ?? ''));
    if (!valid_dates($checkIn, $checkOut) || $guests < 1 || $guests > (int) $room['max_guests']
        || strlen($guestName) < 2 || strlen($guestName) > 120 || !filter_var($guestEmail, FILTER_VALIDATE_EMAIL)
        || strlen($guestEmail) > 190 || !preg_match('/^[0-9+() .-]{7,20}$/', $guestContact) || strlen($guestContact) > 30) {
        $error = 'Check your guest details, dates and guest count, then try again.';
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare("SELECT room_id, price_per_night, max_guests FROM rooms WHERE room_id = ? AND room_status = 'active' FOR UPDATE");
            $lock->execute([$roomId]);
            $lockedRoom = $lock->fetch();
            $overlap = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE room_id = ? AND booking_status = 'confirmed' AND check_in < ? AND check_out > ?");
            $overlap->execute([$roomId, $checkOut, $checkIn]);
            if (!$lockedRoom || $guests > (int) $lockedRoom['max_guests'] || (int) $overlap->fetchColumn() > 0) {
                $pdo->rollBack();
                $error = 'This room is no longer available for those dates. Please search again.';
            } else {
                $total = nights_between($checkIn, $checkOut) * (float) $lockedRoom['price_per_night'];
                $insert = $pdo->prepare("INSERT INTO bookings (user_id, room_id, guest_name, guest_email, guest_contact, check_in, check_out, guests, total_amount, booking_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
                $insert->execute([current_user()['user_id'], $roomId, $guestName, $guestEmail, $guestContact, $checkIn, $checkOut, $guests, $total]);
                $pdo->commit();
                flash('success', 'Your booking request is in. We will confirm it shortly.');
                header('Location: ' . app_url('my-bookings.php'));
                exit;
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }
}
render_header('Request a stay');
?>
<section class="booking-layout section-wrap">
  <div class="booking-main">
    <a class="back-link" href="<?= e(app_url('rooms.php')) ?>">← Back to rooms</a>
    <p class="eyebrow">MAKE IT YOURS</p><h1>Request your <em>stay.</em></h1>
    <p class="form-intro">Tell us when you would like to come. Your request will be pending until our host confirms it.</p>
    <?php if ($error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="stack-form booking-form" data-booking-form data-price="<?= e((string) $room['price_per_night']) ?>">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="room_id" value="<?= (int) $room['room_id'] ?>">
      <div class="form-two"><label>Guest name<input name="guest_name" autocomplete="name" required minlength="2" maxlength="120" value="<?= e($_POST['guest_name'] ?? $guest['name']) ?>"></label><label>Email address<input name="guest_email" type="email" autocomplete="email" required maxlength="190" value="<?= e($_POST['guest_email'] ?? $guest['email']) ?>"></label></div>
      <label>Contact number<input name="guest_contact" type="tel" autocomplete="tel" required maxlength="30" pattern="[0-9+() .-]{7,20}" value="<?= e($_POST['guest_contact'] ?? $guest['contact_number']) ?>"></label>
      <div class="form-two"><label>Check in<input type="date" name="check_in" min="<?= e(date('Y-m-d')) ?>" required value="<?= e($_POST['check_in'] ?? '') ?>"></label><label>Check out<input type="date" name="check_out" min="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>" required value="<?= e($_POST['check_out'] ?? '') ?>"></label></div>
      <label>Number of guests<select name="guests" required><?php for ($i = 1; $i <= (int) $room['max_guests']; $i++): ?><option value="<?= $i ?>" <?= (int) ($_POST['guests'] ?? 1) === $i ? 'selected' : '' ?>><?= $i ?> guest<?= $i > 1 ? 's' : '' ?></option><?php endfor; ?></select></label>
      <div class="price-estimate" aria-live="polite"><span>Estimated total <small data-night-count>Choose your dates</small></span><strong data-total>—</strong></div>
      <p class="muted small-copy">No payment is collected online. The villa team will review your request.</p>
      <button class="button button-dark button-wide" type="submit">Send booking request <span aria-hidden="true">↗</span></button>
    </form>
  </div>
  <aside class="booking-summary"><div class="summary-image"><img src="<?= e(room_image_url($room['image_url'])) ?>" alt="<?= e($room['room_name']) ?>"></div><p class="eyebrow"><?= e($room['room_type']) ?> · MIRISSA</p><h2><?= e($room['room_name']) ?></h2><p><?= e($room['description']) ?></p><div class="summary-details"><span>Sleeps up to <?= (int) $room['max_guests'] ?></span><strong><?= money($room['price_per_night']) ?> <small>/ night</small></strong></div><p class="muted"><?= e($room['facilities']) ?></p></aside>
</section>
<?php render_footer(); ?>
