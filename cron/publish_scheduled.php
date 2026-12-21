<?php
// Run every 5 minutes from the hosting control panel's Cron Jobs.
require dirname(__DIR__).'/includes/bootstrap.php';
$q=db()->prepare("UPDATE posts SET status='published', published_at=NOW() WHERE status='scheduled' AND scheduled_at IS NOT NULL AND scheduled_at<=NOW()");$q->execute();echo 'Published scheduled posts: '.$q->rowCount().PHP_EOL;
