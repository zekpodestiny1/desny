<?php
require __DIR__.'/../includes/bootstrap.php';require_admin();require_once __DIR__.'/../includes/ai.php';
header('Content-Type: application/json; charset=utf-8');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(['error'=>'POST required']);exit;}
try{csrf_check();$messages=desny_ai_messages(trim((string)($_POST['topic']??'')),trim((string)($_POST['category']??'Personal Philosophy')));echo json_encode(['messages'=>$messages],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);}
catch(Throwable $e){http_response_code(500);echo json_encode(['error'=>'Could not prepare private context: '.$e->getMessage()]);}
