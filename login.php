<?php
require __DIR__ . '/config.php';
require __DIR__ . '/includes/layout.php';
if (current_user()) {
    header('Location: ' . app_url());
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $stmt = db()->prepare('SELECT user_id, name, email, password, role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        if (password_needs_rehash($user['password'], PASSWORD_BCRYPT, ['cost' => 12])) {
            $rehash = db()->prepare('UPDATE users SET password = ? WHERE user_id = ?');
            $rehash->execute([password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]), $user['user_id']]);
        }
        session_regenerate_id(true);
        unset($user['password']);
        $_SESSION['user'] = $user;
        header('Location: ' . app_url());
        exit;
    }
    $error = 'That email and password combination did not match.';
}
render_header('Sign in');
?>
<section class="auth-shell">
    <div class="auth-art">
        <p class="eyebrow">BACK TO THE GOOD PART</p>
        <h1>The coast<br>is calling.</h1>
        <p>Your next slow morning is just around the corner.</p>
    </div>
    <div class="auth-form-wrap">
        <p class="eyebrow">WELCOME BACK</p>
        <h2>Sign in</h2>
        <p class="form-intro">Pick up where your next getaway left off.</p>
        <?php if ($error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endif; ?>
        <form method="post" class="stack-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Email address<input name="email" type="email" autocomplete="email" required value="<?= e($_POST['email'] ?? '') ?>"></label><label>Password<input name="password" type="password" autocomplete="current-password" required></label><button class="button button-dark button-wide" type="submit">Sign in <span aria-hidden="true">↗</span></button></form>
        <p class="form-foot">New to Tide & Timber? <a href="<?= e(app_url('register.php')) ?>">Create an account</a></p>
    </div>
</section>
<?php render_footer(); ?>