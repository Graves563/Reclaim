<?php
/**
 * Shared helpers. Every page starts with:  require __DIR__ . '/includes/functions.php';
 */

require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/mailer.php';

date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Manila');

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

const CATEGORIES = [
    'Electronics'             => '📱',
    'IDs & Documents'         => '🪪',
    'Wallets & Bags'          => '👛',
    'Keys'                    => '🔑',
    'Clothing'                => '👕',
    'Accessories'             => '⌚',
    'Books & School Supplies' => '📚',
    'Umbrellas'               => '☂️',
    'Others'                  => '📦',
];

const LOCATIONS = [
    'Main Gate', 'Library', 'Canteen', 'Gymnasium', 'Covered Court', 'Parking Area',
    'IT Building', 'CBA Building', 'Admin Building', 'Chapel', 'Comfort Room', 'Classroom',
];

/* ---------------- Database helpers (prepared statements) ---------------- */

/** Run a query with ? placeholders and return all rows. */
function db_all(string $sql, array $params = []): array
{
    global $conn;
    return $conn->execute_query($sql, $params)->fetch_all(MYSQLI_ASSOC);
}

/** Return the first row or null. */
function db_one(string $sql, array $params = []): ?array
{
    global $conn;
    return $conn->execute_query($sql, $params)->fetch_assoc() ?: null;
}

/** Return a single value (e.g. COUNT(*)). */
function db_value(string $sql, array $params = [])
{
    $row = db_one($sql, $params);
    return $row ? array_values($row)[0] : null;
}

/** INSERT / UPDATE / DELETE. Returns number of affected rows. */
function db_exec(string $sql, array $params = []): int
{
    global $conn;
    $conn->execute_query($sql, $params);
    return $conn->affected_rows;
}

function db_last_id(): int
{
    global $conn;
    return (int) $conn->insert_id;
}

/* ---------------- Output, navigation, messages ---------------- */

/** Escape output (prevents XSS). Use for EVERYTHING printed from the database or user. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** Only allow redirects to our own pages like "item.php?id=3" (prevents open redirects). */
function safe_local_url(?string $url, string $default): string
{
    $url = ltrim((string) $url, '/');
    return preg_match('#^[a-z_]+\.php(\?[\w=&%.\-+]*)?$#i', $url) ? $url : $default;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = compact('message', 'type');
}

function get_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function app_url(string $path = ''): string
{
    return rtrim(getenv('APP_URL') ?: 'http://localhost:8080', '/') . '/' . ltrim($path, '/');
}

/* ---------------- CSRF protection ---------------- */

function csrf_field(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function verify_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Your form expired. Please go back, refresh the page and try again.');
    }
}

/* ---------------- Authentication ---------------- */

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = isset($_SESSION['user_id'])
            ? db_one('SELECT user_id, username, full_name, email, phone, role FROM users WHERE user_id = ?', [$_SESSION['user_id']])
            : null;
    }
    return $user;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function require_login(): void
{
    if (!current_user()) {
        flash('Please log in first.', 'warning');
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI']));
    }
    // Prevent the browser from showing protected pages after logout (back button)
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('Admins only.');
    }
}

function login_user(array $user): void
{
    session_regenerate_id(true);      // prevents session fixation
    $_SESSION['user_id'] = (int) $user['user_id'];
}

/* ---------------- Items ---------------- */

function category_icon(string $category): string
{
    return CATEGORIES[$category] ?? '📦';
}

function time_ago(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    if ($diff < 60)      return 'just now';
    if ($diff < 3600)    return floor($diff / 60) . ' min ago';
    if ($diff < 86400)   return floor($diff / 3600) . ' hr ago';
    if ($diff < 604800)  return floor($diff / 86400) . ' day' . (floor($diff / 86400) > 1 ? 's' : '') . ' ago';
    return date('M j, Y', strtotime($datetime));
}

function nice_date(string $date): string
{
    return date('M j, Y', strtotime($date));
}

/**
 * Save an uploaded photo safely.
 * Returns the new file name, null if no file was chosen, or throws with a message.
 */
function save_upload(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed. Try a smaller image (max 3 MB).');
    }
    if ($file['size'] > 3 * 1024 * 1024) {
        throw new RuntimeException('Image is too large. Maximum size is 3 MB.');
    }
    // Check the REAL file type (not just the extension)
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Only JPG, PNG, WEBP or GIF images are allowed.');
    }
    $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];   // random name, user can't choose the path
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../uploads/' . $name)) {
        throw new RuntimeException('Could not save the image on the server.');
    }
    return $name;
}

function delete_upload(?string $name): void
{
    if ($name && preg_match('/^[a-f0-9]{24}\.(jpg|png|webp|gif)$/', $name)) {
        @unlink(__DIR__ . '/../uploads/' . $name);
    }
}

/** Shared filter for "visible to the public" items */
const PUBLIC_ITEM_STATUSES = "('open','resolved')";
