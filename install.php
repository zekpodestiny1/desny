<?php
require __DIR__.'/includes/bootstrap.php';
try { $count=(int)db()->query('SELECT COUNT(*) FROM admins')->fetchColumn(); }
catch(Throwable $t){ exit('Database tables are missing. Import schema.sql into your MySQL database first.'); }
if($count>0) exit('DESNY is already installed. Delete install.php from your server for security.');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check(); $username=trim($_POST['username']??''); $password=$_POST['password']??'';
 if(strlen($username)<3 || strlen($password)<12) $error='Use a username of at least 3 characters and a password of at least 12 characters.';
 else {
  db()->prepare('INSERT INTO admins(username,password_hash) VALUES(?,?)')->execute([$username,password_hash($password,PASSWORD_DEFAULT)]);
  $defaults=['owner_name'=>'Zekpo Destiny','owner_handle'=>'@desny101','tagline'=>'Filmmaker • Technology Entrepreneur','bio'=>'Faith, technology and filmmaking. Building ideas, telling stories and sharing what I learn.','profile_location'=>'Nigeria','social_whatsapp'=>'','social_facebook'=>'','social_instagram'=>'','social_x'=>'','social_linkedin'=>'','social_tiktok'=>'','social_youtube'=>'','avatar_url'=>'','banner_url'=>'','daily_auto_enabled'=>'0','daily_category_rotation'=>'Faith,Technology,Filmmaking,Entrepreneurship,Personal Philosophy,Education'];
  $q=db()->prepare('INSERT INTO settings(setting_key,setting_value) VALUES(?,?)'); foreach($defaults as $k=>$v)$q->execute([$k,$v]);
  flash('success','Administrator created. Sign in to finish configuring DESNY.'); redirect('admin/login.php');
 }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Install DESNY</title><link rel="stylesheet" href="assets/style.css"></head><body class="auth-page"><main class="auth-card"><div class="brand-mark">D<span>.</span></div><p class="eyebrow">FIRST-TIME SETUP</p><h1>Set up DESNY</h1><p class="muted">Create the private administrator account. Visitors do not need accounts.</p><?php if($error):?><div class="notice error"><?=e($error)?></div><?php endif?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Admin username<input name="username" required minlength="3" autocomplete="username"></label><label>Strong password<input type="password" name="password" required minlength="12" autocomplete="new-password"></label><button class="btn primary full">Create administrator</button></form><p class="tiny muted">After setup, remove install.php from your hosting account.</p></main></body></html>
