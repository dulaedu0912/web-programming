<?php
declare(strict_types=1);

$secureCookie = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params([
    'httponly' => true,
    'secure' => $secureCookie,
    'samesite' => 'Lax',
]);
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; script-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
if ($secureCookie) {
    header('Strict-Transport-Security: max-age=31536000');
}

set_exception_handler(static function (Throwable $exception): void {
    error_log($exception->getMessage());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
    }
    exit('Something went wrong while processing your request. Please try again later.');
});

const APP_NAME = 'Tide & Timber';

function app_url(string $path = ''): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/'));
    $base = dirname($script);
    if ($base === '/' || $base === '.') {
        $base = '';
    }
    return $base . '/' . ltrim($path, '/');
}

function room_image_options(): array
{
    return [
        'assets/images/rooms/palm-room.jpg' => 'The Palm Room',
        'assets/images/rooms/tide-suite.jpg' => 'The Tide Suite',
        'assets/images/rooms/timber-house.jpg' => 'The Timber House',
        'assets/images/rooms/dune-bungalow.jpg' => 'The Dune Bungalow',
        'assets/images/rooms/seabreeze-loft.jpg' => 'The Seabreeze Loft',
        'assets/images/rooms/coral-garden-villa.jpg' => 'The Coral Garden Villa',
    ];
}

function room_image_path(?string $image): string
{
    $image = trim($image ?? '');
    $options = room_image_options();
    if (isset($options[$image])) {
        return $image;
    }

    $legacyImages = [
        'photo-1611892440504-42a792e24d32' => 'assets/images/rooms/palm-room.jpg',
        'photo-1618221195710-dd6b41faaea6' => 'assets/images/rooms/tide-suite.jpg',
        'photo-1600210492486-724fe5c67fb0' => 'assets/images/rooms/timber-house.jpg',
        'photo-1590490360182-c33d57733427' => 'assets/images/rooms/dune-bungalow.jpg',
        'photo-1616486338812-3dadae4b4ace' => 'assets/images/rooms/seabreeze-loft.jpg',
        'photo-1600607687939-ce8a6c25118c' => 'assets/images/rooms/coral-garden-villa.jpg',
    ];
    $imageName = basename((string) parse_url($image, PHP_URL_PATH));
    foreach ($legacyImages as $photoId => $localPath) {
        if (strpos($imageName, $photoId) === 0) {
            return $localPath;
        }
    }

    error_log('Unrecognized room image; using the local default room photo.');
    return 'assets/images/rooms/palm-room.jpg';
}

function room_image_url(?string $image): string
{
    return app_url(room_image_path($image));
}

function db(): PDO
{
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $name = getenv('DB_NAME') ?: 'tide_timber';
    $user = getenv('DB_USER') ?: 'root';
    $password = getenv('DB_PASSWORD') ?: '';
    $pdo = new PDO(
        "mysql:host={$host};dbname={$name};charset=utf8mb4",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    return $pdo;
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Your session expired. Please go back, refresh the page, and try again.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!current_user()) {
        flash('error', 'Please sign in to continue.');
        header('Location: ' . app_url('login.php'));
        exit;
    }
}

function require_admin(): void
{
    require_login();
    if (current_user()['role'] !== 'admin') {
        http_response_code(403);
        exit('You do not have permission to view this page.');
    }
}

function valid_dates(string $checkIn, string $checkOut): bool
{
    $start = DateTimeImmutable::createFromFormat('!Y-m-d', $checkIn);
    $end = DateTimeImmutable::createFromFormat('!Y-m-d', $checkOut);
    $today = new DateTimeImmutable('today');
    return $start !== false && $end !== false
        && $start->format('Y-m-d') === $checkIn
        && $end->format('Y-m-d') === $checkOut
        && $start >= $today
        && $end > $start;
}

function nights_between(string $checkIn, string $checkOut): int
{
    return (int) (new DateTimeImmutable($checkIn))->diff(new DateTimeImmutable($checkOut))->days;
}

function money(float|int|string $amount): string
{
    return 'LKR ' . number_format((float) $amount, 0);
}
