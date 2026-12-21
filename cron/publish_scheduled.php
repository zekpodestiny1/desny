<?php
// Configure this job to run every minute in EthioDeploy's cron scheduler.
require dirname(__DIR__).'/includes/bootstrap.php';
require_once dirname(__DIR__).'/includes/ai.php';
require_once dirname(__DIR__).'/includes/annual_posts.php';
require_once dirname(__DIR__).'/includes/push.php';

// Creates the 2027 annual queue once; repeated runs do not duplicate records.
$created=desny_seed_annual_publications();
$now=(new DateTimeImmutable('now',new DateTimeZone('Africa/Lagos')))->format('Y-m-d H:i:s');
$due=db()->prepare("SELECT id,title,body FROM posts WHERE status='scheduled' AND scheduled_at IS NOT NULL AND scheduled_at<=? ORDER BY scheduled_at ASC");
$due->execute([$now]);$duePosts=$due->fetchAll();
$q=db()->prepare("UPDATE posts SET status='published', published_at=? WHERE status='scheduled' AND scheduled_at IS NOT NULL AND scheduled_at<=?");
$q->execute([$now,$now]);
$published=$q->rowCount();
$notified=0;
if($published>0){
    $count=count($duePosts);
    $title=$count===1?((string)($duePosts[0]['title']?:'A new DESNY publication')):'New publications on DESNY';
    $body=$count===1?mb_substr((string)$duePosts[0]['body'],0,135):$count.' new publications are now live on DESNY.';
    try{$notified=desny_push_notify(['title'=>$title,'body'=>$body,'url'=>'/index.php']);}catch(Throwable $e){error_log('DESNY publication notification failed: '.$e->getMessage());}
}
echo 'Annual posts added: '.$created.'; due posts published: '.$published.'; push notifications sent: '.$notified.PHP_EOL;
