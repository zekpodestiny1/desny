<?php
// Configure this job to run every minute in EthioDeploy's cron scheduler.
require dirname(__DIR__).'/includes/bootstrap.php';
require_once dirname(__DIR__).'/includes/ai.php';
require_once dirname(__DIR__).'/includes/annual_posts.php';
$created=desny_seed_annual_publications();
require_once dirname(__DIR__).'/includes/annual_posts.php';

// Ensure the editorial calendar contains 2027 dates before creating the queue.
// The annual posts file includes its own safe calendar fallback if a date is absent.
$created=desny_seed_annual_publications();
$q=db()->prepare("UPDATE posts SET status='published', published_at=NOW() WHERE status='scheduled' AND scheduled_at IS NOT NULL AND scheduled_at<=NOW()");
$q->execute();
echo 'Annual posts added: '.$created.'; due posts published: '.$q->rowCount().PHP_EOL;
