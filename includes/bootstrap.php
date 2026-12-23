<?php
declare(strict_types=1);

/*
 * DESNY runtime configuration.
 * EthioDeploy injects MySQL credentials through DATABASE_URL.
 * A local config.php remains supported for non-EthioDeploy hosting.
 */
$configFile = dirname(__DIR__) . '/config.php';
$config = file_exists($configFile) ? require $configFile : [];
if (!is_array($config)) {
    http_response_code(500);
    exit('DESNY configuration must return a PHP array.');
}

$databaseUrl = getenv('DATABASE_URL');
if ($databaseUrl !== false && trim($databaseUrl) !== '') {
    $parts = parse_url($databaseUrl);
    if (!is_array($parts) || empty($parts['host']) || empty($parts['path'])) {
        http_response_code(500);
        exit('DESNY could not parse DATABASE_URL. Check the MySQL addon configuration.');
    }
    $config['db'] = [
        'host' => $parts['host'],
        'port' => (int)($parts['port'] ?? 3306),
        'name' => rawurldecode(ltrim($parts['path'], '/')),
        'user' => rawurldecode($parts['user'] ?? ''),
        'pass' => rawurldecode($parts['pass'] ?? ''),
        'charset' => 'utf8mb4',
    ];
}

if (empty($config['db']['host']) || empty($config['db']['name']) || !isset($config['db']['user'], $config['db']['pass'])) {
    http_response_code(503);
    exit('DESNY database is not configured. Add the MySQL addon so EthioDeploy provides DATABASE_URL.');
}

$config['app'] = array_merge([
    'name' => 'DESNY',
    'base_url' => getenv('APP_URL') ?: '',
    'timezone' => 'Africa/Lagos',
    'session_name' => 'DESNYSESSID',
], $config['app'] ?? []);
if (($url = getenv('APP_URL')) !== false && $url !== '') {
    $config['app']['base_url'] = $url;
}
if (empty($config['app']['base_url'])) {
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $config['app']['base_url'] = 'https://' . $host;
}
date_default_timezone_set($config['app']['timezone'] ?? 'Africa/Lagos');
session_name($config['app']['session_name'] ?? 'DESNYSESSID');
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

function db(): PDO {
    static $pdo = null;
    global $config;
    if ($pdo instanceof PDO) return $pdo;
    $d = $config['db'];
    $port = (int)($d['port'] ?? 3306);
    $dsn = 'mysql:host=' . $d['host'] . ';port=' . $port . ';dbname=' . $d['name'] . ';charset=' . ($d['charset'] ?? 'utf8mb4');
    $pdo = new PDO($dsn, $d['user'], $d['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    return $pdo;
}
function ensure_post_media_schema(): void {
    static $checked=false;if($checked)return;$checked=true;
    try {
        $exists=db()->query("SHOW TABLES LIKE 'posts'")->fetchColumn();
        if(!$exists)return;
        db()->query('SELECT image_url FROM posts LIMIT 0');
    } catch(Throwable $e) {
        try { db()->exec('ALTER TABLE posts ADD COLUMN image_url VARCHAR(500) NULL AFTER body'); }
        catch(Throwable $ignored) { error_log('DESNY media schema migration: '.$ignored->getMessage()); }
    }
}
ensure_post_media_schema();
function ensure_conversation_link_schema(): void {
    static $checked = false;
    if ($checked) return;
    $checked = true;
    try { db()->query('SELECT access_token FROM conversations LIMIT 0'); }
    catch (Throwable $e) {
        try { db()->exec('ALTER TABLE conversations ADD COLUMN access_token VARCHAR(64) NULL AFTER access_token_hash'); }
        catch (Throwable $ignored) { error_log('DESNY conversation link migration: '.$ignored->getMessage()); }
    }
}
ensure_conversation_link_schema();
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
function avatar_url(): string { static $embedded=null; if($embedded===null) $embedded=require __DIR__.'/profile_avatar.php'; return (string)$embedded; }
function verify_badge(): string { return '<span class="verified" title="Verified on DESNY" aria-label="Verified on DESNY"><svg viewBox="0 0 24 24" aria-hidden="true"><path class="verified-shape" d="M12 0.8 14.5 2.4 17.4 1.9 19.1 4.4 21.9 5.5 22.1 8.5 23.8 11 22.2 13.5 22.1 16.5 19.5 18.2 18.5 21 15.5 21.2 13 23 10.5 21.5 7.5 22 5.8 19.5 3 18.5 2.8 15.5 1 13 2.5 10.5 2 7.5 4.5 5.8 5.5 3 8.5 2.8Z" fill="#1d9bf0"/><path d="m6.7 12.2 3.4 3.2 7.2-7.1" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></span>'; }
function post_excerpt(string $text, int $length=180): string { $text=trim(strip_tags($text)); return mb_strlen($text)>$length ? mb_substr($text,0,$length).'…' : $text; }
