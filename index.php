<?php
require __DIR__ . '/config.php';
require __DIR__ . '/includes/layout.php';
$rooms = db()->query("SELECT * FROM rooms WHERE room_status = 'active' ORDER BY room_id LIMIT 3")->fetchAll();
render_header('A slower kind of coastal escape', 'home');
?>
<section class="hero">
  <div class="hero-copy">
    <p class="eyebrow"><span></span> YOUR LITTLE CORNER OF THE SOUTH</p>
    <h1>Come for the<br>coast. <em>Stay for</em><br>the feeling.</h1>
    <p class="hero-description">A laid-back hideaway tucked between the palms and the Indian Ocean. Find your pace in Mirissa, Sri Lanka.</p>
    <a class="button button-dark" href="<?= e(app_url('rooms.php')) ?>">Find your room <span aria-hidden="true">↗</span></a>
    <div class="hero-note"><span class="note-stars" aria-label="Five out of five stars">★★★★★</span><span>Thoughtful stays, a few steps from the sea</span></div>
  </div>
  <div class="hero-image" role="img" aria-label="Tropical beach and palm trees in southern Sri Lanka">
    <div class="image-caption"><span>05°56' N · 80°27' E</span><span>Mirissa, Sri Lanka</span></div>
    <div class="sun-stamp">SLOW<br>DOWN<span>↘</span></div>
  </div>
  <div class="hero-side-label">INDIAN OCEAN · SOUTHERN PROVINCE</div>
</section>
<section class="intro section-wrap">
  <p class="eyebrow">A PLACE TO EXHALE</p>
  <div class="intro-grid"><h2>Not just a room.<br><em>A softer rhythm.</em></h2><p>Wake to the sound of the surf. Take breakfast beneath the palms. Spend the afternoon exactly where you want to be. At Tide & Timber, the best plans are the ones you don't make.</p></div>
  <div class="feature-row">
    <article><span class="feature-icon">⌁</span><h3>Sea, just there</h3><p>A five-minute stroll takes you from your door to the sand.</p></article>
    <article><span class="feature-icon">✳</span><h3>Made for unwinding</h3><p>Shaded garden corners, an open-air pool and room to breathe.</p></article>
    <article><span class="feature-icon">↗</span><h3>Rooted in the south</h3><p>Local breakfasts, thoughtful hosts and a real sense of place.</p></article>
  </div>
</section>
<section class="rooms-preview section-wrap">
  <div class="section-heading"><div><p class="eyebrow">A ROOM WITH YOUR NAME ON IT</p><h2>Stay a little <em>longer.</em></h2></div><a class="text-link" href="<?= e(app_url('rooms.php')) ?>">Explore all rooms <span aria-hidden="true">↗</span></a></div>
  <?php if ($rooms): ?><div class="room-grid"><?php foreach ($rooms as $room) room_card($room); ?></div>
  <?php else: ?><p class="empty-note">Our rooms are getting ready. Please check back soon.</p><?php endif; ?>
</section>
<section class="booking-strip">
  <div><p class="eyebrow">YOUR COASTAL RESET IS CLOSER THAN YOU THINK</p><h2>Let's get you <em>to the sea.</em></h2></div>
  <a class="button button-light" href="<?= e(app_url('rooms.php')) ?>">See availability <span aria-hidden="true">↗</span></a>
</section>
<?php render_footer(); ?>
