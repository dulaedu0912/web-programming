<?php
require __DIR__ . '/config.php';
require __DIR__ . '/includes/layout.php';
if (current_user()) { header('Location: ' . app_url()); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $contact = trim((string) ($_POST['contact_number'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if (strlen($name) < 2 || strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190 || !preg_match('/^[0-9+() .-]{7,20}$/', $contact) || strlen($contact) > 30 || strlen($password) < 8 || strlen($password) > 72) {
        $error = 'Enter a name, valid email and phone number, and a password of at least 8 characters.';
    } else {
        try {
            $stmt = db()->prepare("INSERT INTO users (name, email, contact_number, password, role) VALUES (?, ?, ?, ?, 'guest')");
            $stmt->execute([$name, $email, $contact, password_hash($password, PASSWORD_BCRYPT, ['cost' => 12])]);
            $_SESSION['user'] = ['user_id' => (int) db()->lastInsertId(), 'name' => $name, 'email' => $email, 'role' => 'guest'];
            session_regenerate_id(true);
            header('Location: ' . app_url('rooms.php'));
            exit;
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $error = 'An account already exists for that email address.';
            } else {
                throw $exception;
            }
        }
    }
}
render_header('Create your account');
?>
<section class="auth-shell"><div class="auth-art auth-art-register"><p class="eyebrow">YOUR SOUTH COAST STORY STARTS HERE</p><h1>Stay for<br>the feeling.</h1><p>Make yourself at home. Mirissa is waiting.</p></div><div class="auth-form-wrap">
  <p class="eyebrow">A LITTLE HELLO</p><h2>Create account</h2><p class="form-intro">Join us to request a stay and keep your bookings in one place.</p>
  <?php if ($error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endif; ?>
  <form method="post" class="stack-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Full name<input name="name" autocomplete="name" required minlength="2" maxlength="120" value="<?= e($_POST['name'] ?? '') ?>"></label><label>Email address<input name="email" type="email" autocomplete="email" required maxlength="190" value="<?= e($_POST['email'] ?? '') ?>"></label><label>Contact number<input name="contact_number" type="tel" autocomplete="tel" required maxlength="30" pattern="[0-9+() .-]{7,20}" value="<?= e($_POST['contact_number'] ?? '') ?>"></label><label>Password<input name="password" type="password" autocomplete="new-password" required minlength="8" maxlength="72"><small>Use 8–72 characters.</small></label><button class="button button-dark button-wide" type="submit">Create account <span aria-hidden="true">↗</span></button></form>
  <p class="form-foot">Already have an account? <a href="<?= e(app_url('login.php')) ?>">Sign in</a></p>
</div></section>
<?php render_footer(); ?>
