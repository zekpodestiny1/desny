<?php
// Configure this job to run every minute in EthioDeploy's cron scheduler.
require dirname(__DIR__).'/includes/bootstrap.php';
require_once dirname(__DIR__).'/includes/ai.php';
require_once dirname(__DIR__).'/includes/annual_posts.php';

// Creates the 365 scheduled publications once; repeat runs do not duplicate them.
$created=desny_seed_annual_publications();

// Use Lagos local time explicitly so a post is released at 00:00 WAT.
$now=(new DateTimeImmutable('now',new DateTimeZone('Africa/Lagos')))->format('Y-m-d H:i:s');
$q=db()->prepare("UPDATE posts SET status='published', published_at=? WHERE status='scheduled' AND scheduled_at IS NOT NULL AND scheduled_at<=?");
$q->execute([$now,$now]);
echo 'Annual posts added: '.$created.'; due posts published: '.$q->rowCount().PHP_EOL;
