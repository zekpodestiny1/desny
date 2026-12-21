<?php
require dirname(__DIR__).'/includes/bootstrap.php';
require_once dirname(__DIR__).'/includes/ai.php';
if(setting('daily_auto_enabled')!=='1') exit("Daily automation disabled\n");
$today=date('Y-m-d');
$q=db()->prepare("SELECT id FROM posts WHERE DATE(created_at)=? AND category<>'System' LIMIT 1");$q->execute([$today]);if($q->fetch())exit("A post or draft already exists today\n");
$categories=['Faith','Technology','Filmmaking','Entrepreneurship','Personal Philosophy','Education & Mentorship','Life Observations'];
$category=$categories[((int)date('z'))%count($categories)];
try {
 $body=desny_ai_generate('Choose a fresh angle. Avoid repeating recent published posts or drafts. Keep the idea specific and rooted in the owner knowledge supplied.',$category,$today);
 $slug='daily-'.date('Ymd').'-'.bin2hex(random_bytes(3));
 db()->prepare("INSERT INTO posts(body,category,hashtags,status,slug) VALUES(?,?,?,'draft',?)")->execute([$body,$category,'#zekpodestiny #desny101',$slug]);
 echo "Knowledge-aware daily draft created: ".$category."\n";
} catch(Throwable $e) { error_log('DESNY daily AI generation: '.$e->getMessage()); exit("AI generation failed; check server error log.\n"); }
