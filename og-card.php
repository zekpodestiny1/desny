<?php
require __DIR__.'/includes/bootstrap.php';
$id=(int)($_GET['id']??0);
$q=db()->prepare("SELECT title,body,category,hashtags FROM posts WHERE id=? AND status='published' AND (published_at IS NULL OR published_at<=NOW())");
$q->execute([$id]);$p=$q->fetch();
if(!$p){http_response_code(404);exit('Post not found');}
$title=trim((string)$p['title'])?:'A note from '.owner_name();
$body=trim(preg_replace('/\\s+/u',' ',strip_tags((string)$p['body'])));
if(mb_strlen($body)>340)$body=mb_substr($body,0,337).'…';
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=1200, initial-scale=1"><style>
*{box-sizing:border-box}html,body{margin:0;width:1200px;height:630px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;background:#101827;color:#182334}
body{padding:38px 54px;background:linear-gradient(135deg,#101827,#1b3150)}
.card{height:554px;background:#fff;border-radius:28px;padding:42px 54px;box-shadow:0 22px 60px #0004;position:relative}
.brand{font-size:18px;letter-spacing:3px;font-weight:800;color:#1d9bf0;margin-bottom:30px}
.meta{font-size:16px;color:#66758a;text-transform:uppercase;letter-spacing:2px;font-weight:700;margin-bottom:18px}
h1{font-size:42px;line-height:1.14;margin:0 0 24px;color:#172338;max-height:100px;overflow:hidden}
.body{font-size:23px;line-height:1.5;color:#536174;max-height:205px;overflow:hidden;white-space:normal}
.tags{font-size:17px;color:#168bd5;margin-top:15px}
.footer{position:absolute;left:54px;right:54px;bottom:28px;border-top:1px solid #e6edf4;padding-top:17px;display:flex;justify-content:space-between;font-size:17px;color:#1d8fd8;font-weight:700}
.badge{background:#eaf5ff;padding:9px 15px;border-radius:20px}
</style></head><body><main class="card"><div class="brand">DESNY&nbsp; / &nbsp;ZEKPO DESTINY</div><div class="meta"><?=e((string)$p['category'])?></div><h1><?=e($title)?></h1><div class="body"><?=e($body)?></div><?php if(trim((string)$p['hashtags'])!==''):?><div class="tags"><?=e((string)$p['hashtags'])?></div><?php endif?><div class="footer"><span>@desny101</span><span class="badge">Read & join the conversation&nbsp; ↗</span></div></main></body></html>