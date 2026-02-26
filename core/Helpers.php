<?php
/**
 * Helpers — توابع کمکی سراسری
 * آدرس‌ها بدون .htaccess: index.php?url=path
 */

// ── Database ──────────────────────────

function db(): \Components\Db\DB
{
    return \Components\Db\DB::connection();
}

// ── URL ──────────────────────────

function base_url(string $path = ''): string
{
    $script = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    return $script . '/' . ltrim($path, '/');
}

/**
 * تولید URL
 * url('login') → index.php?url=login
 * url('admin/dashboard') → index.php?url=admin/dashboard
 */
function url(string $path = ''): string
{
    $path = trim($path, '/');
    $script = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    if ($path === '') return $script . '/index.php';
    return $script . '/index.php?url=' . $path;
}

function asset(string $path): string
{
    $script = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    return $script . '/assets/' . ltrim($path, '/');
}

function current_url(): string
{
    return (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
}

// ── Redirect ──────────────────────────

function redirect(string $url): void
{
    Core\Response::redirect($url);
}

function back(string $fallback = ''): void
{
    $referer = $_SERVER['HTTP_REFERER'] ?? ($fallback ? url($fallback) : url(''));
    Core\Response::redirect($referer);
}

// ── Flash Messages ──────────────────────────

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// ── Old Input ──────────────────────────

function old(string $key, $default = '')
{
    return $_SESSION['old_input'][$key] ?? $default;
}

function set_old_input(): void
{
    $_SESSION['old_input'] = $_POST;
}

function clear_old_input(): void
{
    unset($_SESSION['old_input']);
}

// ── CSRF ──────────────────────────

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return hash_equals(csrf_token(), $token);
}

// ── Security ──────────────────────────

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function clean(?string $value): string
{
    return trim(strip_tags($value ?? ''));
}

// ── String ──────────────────────────

function slug(string $text): string
{
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[\s\-]+/', '-', $text);
    $text = preg_replace('/[^a-z0-9\-\x{0600}-\x{06FF}]/u', '', $text);
    return trim($text, '-') ?: 'item-' . time();
}

function slug_en(string $text): string
{
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[\s\-]+/', '-', $text);
    $text = preg_replace('/[^a-z0-9\-]/', '', $text);
    return trim($text, '-') ?: 'item-' . time();
}

function str_random(int $length = 16): string
{
    return bin2hex(random_bytes($length / 2));
}

function truncate(string $text, int $length = 100, string $suffix = '...'): string
{
    if (mb_strlen($text) <= $length) return $text;
    return mb_substr($text, 0, $length) . $suffix;
}

// ── Number & Price ──────────────────────────

function price_format($amount, string $currency = ''): string
{
    if (!$currency) {
        $config = require BASE_PATH . '/config/app.php';
        $currency = $config['currency'];
    }
    return number_format((int) $amount) . ' ' . $currency;
}

function to_persian_num(string $str): string
{
    return str_replace(['0','1','2','3','4','5','6','7','8','9'], ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], $str);
}

function to_english_num(string $str): string
{
    return str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], $str);
}

// ── Date (Jalali) ──────────────────────────

function jalali_date(string $format = 'Y/m/d', $timestamp = null): string
{
    $timestamp = $timestamp ?: time();
    if (is_string($timestamp)) $timestamp = strtotime($timestamp);

    $g_d = (int) date('j', $timestamp);
    $g_m = (int) date('n', $timestamp);
    $g_y = (int) date('Y', $timestamp);

    $g_days = [0,31,59,90,120,151,181,212,243,273,304,334];
    $gy2 = ($g_m > 2) ? ($g_y + 1) : $g_y;
    $days = 355666 + (365 * $g_y) + ((int)(($gy2+3)/4)) - ((int)(($gy2+99)/100)) + ((int)(($gy2+399)/400)) + $g_d + $g_days[$g_m-1];

    $jy = -1595 + (33 * (int)($days / 12053)); $days %= 12053;
    $jy += 4 * (int)($days / 1461); $days %= 1461;
    if ($days > 365) { $jy += (int)(($days-1)/365); $days = ($days-1)%365; }

    if ($days < 186) { $jm = 1+(int)($days/31); $jd = 1+($days%31); }
    else { $jm = 7+(int)(($days-186)/30); $jd = 1+(($days-186)%30); }

    $result = str_replace(['Y','m','d','H','i'], [$jy, str_pad($jm,2,'0',STR_PAD_LEFT), str_pad($jd,2,'0',STR_PAD_LEFT), date('H',$timestamp), date('i',$timestamp)], $format);
    return $result;
}

function time_ago(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'لحظاتی پیش';
    if ($diff < 3600) return (int)($diff/60) . ' دقیقه پیش';
    if ($diff < 86400) return (int)($diff/3600) . ' ساعت پیش';
    if ($diff < 604800) return (int)($diff/86400) . ' روز پیش';
    if ($diff < 2592000) return (int)($diff/604800) . ' هفته پیش';
    return jalali_date('Y/m/d', $datetime);
}

// ── Auth Shortcuts ──────────────────────────

function auth(): ?object { return Core\Auth::user(); }
function auth_id(): ?int { return Core\Auth::id(); }
function is_logged_in(): bool { return Core\Auth::check(); }

// ── Upload Shortcut ──────────────────────────

function uploader(): \Components\Upload\FileUploader
{
    static $instance = null;
    if ($instance === null) {
        $config = require BASE_PATH . '/components/upload/config.php';
        $instance = new \Components\Upload\FileUploader($config);
    }
    return $instance;
}

// ── Miscellaneous ──────────────────────────

function abort(int $code = 404, string $message = ''): void
{
    Core\Response::abort($code, $message);
}

function config(string $key, $default = null)
{
    static $config = null;
    if ($config === null) $config = require BASE_PATH . '/config/app.php';
    $keys = explode('.', $key);
    $value = $config;
    foreach ($keys as $k) { $value = $value[$k] ?? $default; if ($value === $default) break; }
    return $value;
}

function now(): string { return date('Y-m-d H:i:s'); }
function is_ajax(): bool { return Core\Response::isAjax(); }

function dd(...$vars): void
{
    echo '<pre dir="ltr" style="background:#1e1e2e;color:#cdd6f4;padding:20px;border-radius:8px;font-size:14px">';
    foreach ($vars as $var) { var_dump($var); echo "\n"; }
    echo '</pre>'; die();
}
