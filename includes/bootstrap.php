<?php
declare(strict_types=1);
$configFile = dirname(__DIR__) . '/config.php';
if (!file_exists($configFile)) {
    http_response_code(503);
    exit('DESNY is not configured yet. Copy config.example.php to config.php and complete the setup instructions in README.md.');
}
$config = require $configFile;
date_default_timezone_set($config['app']['timezone'] ?? 'Africa/Lagos');
session_name($config['app']['session_name'] ?? 'DESNYSESSID');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),'httponly'=>true,'samesite'=>'Lax']);
session_start();

function db(): PDO {
    static $pdo = null;
    global $config;
    if ($pdo instanceof PDO) return $pdo;
    $d = $config['db'];
    $dsn = 'mysql:host='.$d['host'].';dbname='.$d['name'].';charset='.($d['charset'] ?? 'utf8mb4');
    $pdo = new PDO($dsn, $d['user'], $d['pass'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
    return $pdo;
}
function e(?string $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function setting(string $key, string $default=''): string {
    static $cache = null;
    if ($cache === null) { $cache=[]; try { foreach(db()->query('SELECT setting_key, setting_value FROM settings') as $r) $cache[$r['setting_key']]=$r['setting_value']; } catch(Throwable $t) {} }
    return (string)($cache[$key] ?? $default);
}
function csrf_token(): string { if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_check(): void { if(!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(419); exit('Session expired. Refresh and try again.'); } }
function is_admin(): bool { return !empty($_SESSION['admin_id']); }
function require_admin(): void { if(!is_admin()){ header('Location: login.php'); exit; } }
function redirect(string $url): never { header('Location: '.$url); exit; }
function flash(string $type, string $message): void { $_SESSION['flash']=['type'=>$type,'message'=>$message]; }
function get_flash(): ?array { $f=$_SESSION['flash']??null; unset($_SESSION['flash']); return $f; }
function slugify(string $text): string { $text=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$text); $text=strtolower(preg_replace('/[^a-zA-Z0-9]+/','-', $text)); return trim($text,'-') ?: 'post'; }
function app_url(string $path=''): string { global $config; return rtrim($config['app']['base_url'],'/').'/'.ltrim($path,'/'); }
function generate_token(int $bytes=24): string { return bin2hex(random_bytes($bytes)); }
function rate_limit(string $key, int $limit=8, int $seconds=60): bool {
    $now=time(); $_SESSION['rates'][$key]=array_values(array_filter($_SESSION['rates'][$key]??[], fn($t)=>$t>$now-$seconds));
    if(count($_SESSION['rates'][$key]) >= $limit) return false;
    $_SESSION['rates'][$key][]=$now; return true;
}
function owner_name(): string { return setting('owner_name','Zekpo Destiny'); }
function owner_handle(): string { return setting('owner_handle','@desny101'); }
function avatar_url(): string { return setting('avatar_url',''); }
function verify_badge(): string { return '<span class="verified" title="Verified on DESNY" aria-label="Verified on DESNY">✓</span>'; }
function post_excerpt(string $text, int $length=180): string { $text=trim(strip_tags($text)); return mb_strlen($text)>$length ? mb_substr($text,0,$length).'…' : $text; }
