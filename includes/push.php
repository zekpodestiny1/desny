<?php
declare(strict_types=1);

function desny_b64url_encode(string $value): string { return rtrim(strtr(base64_encode($value), '+/', '-_'), '='); }
function desny_b64url_decode(string $value): string|false { return base64_decode(strtr($value, '-_', '+/').str_repeat('=', (4-strlen($value)%4)%4), true); }
function desny_push_allowed_host(string $host): bool {\n    $host=strtolower($host);return $host==='fcm.googleapis.com'||str_ends_with($host,'.push.services.mozilla.com')||str_ends_with($host,'.push.apple.com')||str_ends_with($host,'.notify.windows.com');\n}\nfunction desny_push_setting(string $key): string {
    $q=db()->prepare('SELECT setting_value FROM settings WHERE setting_key=? LIMIT 1');$q->execute([$key]);return (string)($q->fetchColumn()?:'');
}
function desny_push_save_setting(string $key,string $value): void {
    db()->prepare('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)')->execute([$key,$value]);
}
function desny_push_public_key(): string {
    db()->exec("CREATE TABLE IF NOT EXISTS push_subscriptions (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, endpoint_hash CHAR(64) NOT NULL UNIQUE, endpoint TEXT NOT NULL, p256dh VARCHAR(255) NOT NULL, auth_secret VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $public=desny_push_setting('push_vapid_public');
    if($public!=='')return $public;
    if(!function_exists('openssl_pkey_new'))return '';
    $key=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_EC,'curve_name'=>'prime256v1']);
    if(!$key||!openssl_pkey_export($key,$private))return '';
    $details=openssl_pkey_get_details($key);if(empty($details['ec']['x'])||empty($details['ec']['y']))return '';
    $raw="\x04".$details['ec']['x'].$details['ec']['y'];$public=desny_b64url_encode($raw);
    desny_push_save_setting('push_vapid_private',$private);desny_push_save_setting('push_vapid_public',$public);
    return $public;
}
function desny_hkdf_expand(string $prk,string $info,int $length): string {
    $out='';$last='';for($i=1;strlen($out)<$length;$i++){$last=hash_hmac('sha256',$last.$info.chr($i),$prk,true);$out.=$last;}return substr($out,0,$length);
}
function desny_der_signature_to_raw(string $der): string {
    $p=0;if(strlen($der)<8||ord($der[$p++])!==0x30)return '';$len=ord($der[$p++]);if($len&0x80){$n=$len&0x7f;$len=0;for($i=0;$i<$n;$i++)$len=($len<<8)|ord($der[$p++]);}
    if(ord($der[$p++])!==0x02)return '';$rl=ord($der[$p++]);$r=substr($der,$p,$rl);$p+=$rl;if(ord($der[$p++])!==0x02)return '';$sl=ord($der[$p++]);$s=substr($der,$p,$sl);
    $r=ltrim($r,"\0");$s=ltrim($s,"\0");return str_pad(substr($r,-32),32,"\0",STR_PAD_LEFT).str_pad(substr($s,-32),32,"\0",STR_PAD_LEFT);
}
function desny_push_send_one(array $sub,array $message): bool {
    $privatePem=desny_push_setting('push_vapid_private');$public=desny_push_setting('push_vapid_public');
    if($privatePem===''||$public===''||!function_exists('curl_init'))return false;
    $endpoint=(string)$sub['endpoint'];$parts=parse_url($endpoint);if(empty($parts['scheme'])||$parts['scheme']!=='https'||empty($parts['host'])||!desny_push_allowed_host($parts['host']))return false;
    $aud=$parts['scheme'].'://'.$parts['host'].(isset($parts['port'])?':'.$parts['port']:'');
    $uaRaw=desny_b64url_decode((string)$sub['p256dh']);$auth=desny_b64url_decode((string)$sub['auth_secret']);if($uaRaw===false||strlen($uaRaw)!==65||$auth===false)return false;
    $spki=hex2bin('3059301306072A8648CE3D020106082A8648CE3D030107034200').$uaRaw;
    $uaPem="-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($spki),64,"\n")."-----END PUBLIC KEY-----\n";
    $uaKey=openssl_pkey_get_public($uaPem);$serverKey=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_EC,'curve_name'=>'prime256v1']);
    if(!$uaKey||!$serverKey||!openssl_pkey_export($serverKey,$serverPrivate))return false;
    $serverDetails=openssl_pkey_get_details($serverKey);$serverRaw="\x04".$serverDetails['ec']['x'].$serverDetails['ec']['y'];
    $shared=openssl_pkey_derive($uaKey,$serverKey,32);if($shared===false)return false;
    $prkKey=hash_hmac('sha256',$shared,$auth,true);
    $ikm=desny_hkdf_expand($prkKey,"WebPush: info\0".$uaRaw.$serverRaw,32);
    $salt=random_bytes(16);$prk=hash_hmac('sha256',$ikm,$salt,true);
    $cek=desny_hkdf_expand($prk,"Content-Encoding: aes128gcm\0",16);
    $nonce=desny_hkdf_expand($prk,"Content-Encoding: nonce\0",12);
    $plain=json_encode(['title'=>$message['title']??'DESNY','body'=>$message['body']??'New publication is live.','url'=>$message['url']??'/index.php'],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)."\x02";
    $tag='';$cipher=openssl_encrypt($plain,'aes-128-gcm',$cek,OPENSSL_RAW_DATA,$nonce,$tag,'',16);if($cipher===false)return false;
    $body=$salt.pack('N',4096).chr(strlen($serverRaw)).$serverRaw.$cipher.$tag;
    $header=['typ'=>'JWT','alg'=>'ES256'];$claims=['aud'=>$aud,'exp'=>time()+43200,'sub'=>'https://desny.ethiodeploy.app'];
    $unsigned=desny_b64url_encode(json_encode($header)).'.'.desny_b64url_encode(json_encode($claims));
    $private=openssl_pkey_get_private($privatePem);if(!$private||!openssl_sign($unsigned,$der,$private,OPENSSL_ALGO_SHA256))return false;
    $signature=desny_der_signature_to_raw($der);if(strlen($signature)!==64)return false;
    $jwt=$unsigned.'.'.desny_b64url_encode($signature);
    $ch=curl_init($endpoint);curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>['Authorization: vapid t='.$jwt.', k='.$public,'Content-Type: application/octet-stream','Content-Encoding: aes128gcm','TTL: 86400'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>12]);
    curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
    if($status===404||$status===410){db()->prepare('DELETE FROM push_subscriptions WHERE endpoint_hash=?')->execute([hash('sha256',$endpoint)]);}
    return $status>=200&&$status<300;
}
function desny_push_notify(array $message): int {
    $subs=db()->query('SELECT endpoint_hash,endpoint,p256dh,auth_secret FROM push_subscriptions')->fetchAll();$sent=0;
    foreach($subs as $sub){try{if(desny_push_send_one($sub,$message))$sent++;}catch(Throwable $e){error_log('DESNY push delivery failed: '.$e->getMessage());}}
    return $sent;
}
