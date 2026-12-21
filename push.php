<?php
require __DIR__.'/includes/bootstrap.php';require_once __DIR__.'/includes/push.php';
header('Content-Type: application/json; charset=utf-8');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(['ok'=>false]);exit;}
csrf_check();$payload=json_decode($_POST['subscription']??'',true);
$endpointHost=parse_url((string)($payload['endpoint']??''),PHP_URL_HOST);if(!rate_limit('push_subscribe',5,3600)||!is_array($payload)||empty($payload['endpoint'])||strlen($payload['endpoint'])>2048||empty($payload['keys']['p256dh'])||empty($payload['keys']['auth'])||!is_string($endpointHost)||!desny_push_allowed_host($endpointHost)||!str_starts_with($payload['endpoint'],'https://')){http_response_code(422);echo json_encode(['ok'=>false,'error'=>'Invalid push subscription']);exit;}
desny_push_public_key();
$endpoint=$payload['endpoint'];db()->prepare('INSERT INTO push_subscriptions(endpoint_hash,endpoint,p256dh,auth_secret) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE endpoint=VALUES(endpoint),p256dh=VALUES(p256dh),auth_secret=VALUES(auth_secret)')->execute([hash('sha256',$endpoint),$endpoint,$payload['keys']['p256dh'],$payload['keys']['auth']]);
echo json_encode(['ok'=>true]);
