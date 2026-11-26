<?php
function render_header(string $title, string $active = ''): void
{
    $user = current_user();
    $notice = take_flash();
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f6f3eb">
  <title><?= e($title) ?> · <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/site.css')) ?>?v=<?= hash_file('crc32b', __DIR__ . '/../assets/css/site.css') ?>">
  <script src="<?= e(app_url('assets/js/site.js')) ?>" defer></script>
</head>
<body>
<header class="site-header">
  <a class="brand" href="<?= e(app_url()) ?>"><span class="brand-mark" aria-hidden="true">T</span><span>Tide <i>&</i> Timber<small>MIRISSA · SRI LANKA</small></span></a>
  <button class="menu-toggle" type="button" aria-label="Toggle navigation" aria-controls="primary-nav" aria-expanded="false">☰</button>
  <nav class="main-nav" id="primary-nav" aria-label="Main navigation">
    <a class="<?= $active === 'home' ? 'active' : '' ?>" href="<?= e(app_url()) ?>">The villa</a>
    <a class="<?= $active === 'rooms' ? 'active' : '' ?>" href="<?= e(app_url('rooms.php')) ?>">Stay with us</a>
    <?php if ($user): ?>
      <?php if ($user['role'] === 'guest'): ?><a class="<?= $active === 'bookings' ? 'active' : '' ?>" href="<?= e(app_url('my-bookings.php')) ?>">My bookings</a><?php endif; ?>
      <?php if ($user['role'] === 'admin'): ?><a href="<?= e(app_url('admin.php')) ?>">Manage</a><?php endif; ?>
      <span class="nav-greeting">Hello, <?= e(explode(' ', $user['name'])[0]) ?></span>
      <form class="nav-form" action="<?= e(app_url('logout.php')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="nav-link" type="submit">Sign out</button></form>
    <?php else: ?>
      <a href="<?= e(app_url('login.php')) ?>">Sign in</a>
      <a class="nav-cta" href="<?= e(app_url('register.php')) ?>">Join us <span aria-hidden="true">↗</span></a>
    <?php endif; ?>
  </nav>
</header>
<main>
<?php if ($notice): ?>
  <div class="notice notice-<?= e($notice['type']) ?>" role="status"><?= e($notice['message']) ?></div>
<?php endif; ?>
<?php
}

function render_footer(): void
{
    ?>
</main>
<footer class="site-footer">
  <a class="brand brand-footer" href="<?= e(app_url()) ?>"><span class="brand-mark" aria-hidden="true">T</span><span>Tide <i>&</i> Timber<small>MIRISSA · SRI LANKA</small></span></a>
  <p>Slow mornings. Salt air. A little more time by the sea.</p>
  <span>© <?= date('Y') ?> Tide & Timber Villa</span>
</footer>
</body>
</html>
<?php
}

function room_card(array $room): void
{
    ?>
<article class="room-card" id="room-<?= (int) $room['room_id'] ?>">
  <a class="room-image" href="<?= e(app_url('rooms.php')) ?>#room-<?= (int) $room['room_id'] ?>">
    <img src="<?= e($room['image_url']) ?>" alt="<?= e($room['room_name']) ?>" width="1000" height="667" loading="lazy" decoding="async">
    <span class="room-tag"><?= e($room['room_type']) ?></span>
  </a>
  <div class="room-card-content">
    <div class="room-card-heading"><h3><?= e($room['room_name']) ?></h3><span><?= money($room['price_per_night']) ?><small> / night</small></span></div>
    <p><?= e($room['description']) ?></p>
    <div class="room-card-meta"><span>Sleeps up to <?= (int) $room['max_guests'] ?></span><span><?= e($room['facilities']) ?></span></div>
    <a class="text-link" href="<?= e(app_url('booking.php')) ?>?room_id=<?= (int) $room['room_id'] ?>">Choose this room <span aria-hidden="true">↗</span></a>
  </div>
</article>
<?php
}
