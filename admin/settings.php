<?php
require __DIR__.'/../includes/bootstrap.php';
require_admin();
$adminTitle='Profile & settings';
$fields=['owner_name','owner_handle','tagline','bio','profile_location','avatar_url','banner_url','social_whatsapp','social_facebook','social_instagram','social_x','social_linkedin','social_tiktok','social_youtube','daily_auto_enabled'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();
 foreach(['avatar_file'=>'avatar_url','banner_file'=>'banner_url'] as $fileField=>$settingKey){
  if(!isset($_FILES[$fileField]) || $_FILES[$fileField]['error']===UPLOAD_ERR_NO_FILE) continue;
  $uploadError=(int)$_FILES[$fileField]['error'];
  if($uploadError!==UPLOAD_ERR_OK){
   $messages=[
    UPLOAD_ERR_INI_SIZE=>'The image exceeds the server upload_max_filesize limit.',
    UPLOAD_ERR_FORM_SIZE=>'The image exceeds the form upload limit.',
    UPLOAD_ERR_PARTIAL=>'The image upload was interrupted. Please try again.',
    UPLOAD_ERR_NO_TMP_DIR=>'The server has no temporary upload directory configured.',
    UPLOAD_ERR_CANT_WRITE=>'The server could not write the uploaded file to temporary storage.',
    UPLOAD_ERR_EXTENSION=>'A server extension stopped the image upload.'
   ];
   flash('error',$messages[$uploadError]??'The image upload failed (error '.$uploadError.').');
   redirect('settings.php');
  }
  if($_FILES[$fileField]['size']>4*1024*1024){flash('error','Images must be 4 MB or smaller.');redirect('settings.php');}
  $finfo=new finfo(FILEINFO_MIME_TYPE);
  $mime=$finfo->file($_FILES[$fileField]['tmp_name']);
  $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
  if(!isset($allowed[$mime])){flash('error','Use a JPG, PNG or WebP image.');redirect('settings.php');}
  $uploadDir=dirname(__DIR__).'/uploads';
  if(!is_dir($uploadDir) && !@mkdir($uploadDir,0755,true) && !is_dir($uploadDir)){
   error_log('DESNY upload: could not create upload directory: '.$uploadDir);
   flash('error','The server could not create the uploads directory. Check the deployment filesystem settings.');
   redirect('settings.php');
  }
  if(!is_writable($uploadDir)){
   error_log('DESNY upload: uploads directory is not writable: '.$uploadDir);
   flash('error','The uploads directory exists but is not writable by PHP. The hosting file owner/permissions need attention.');
   redirect('settings.php');
  }
  $filename=$fileField.'-'.bin2hex(random_bytes(12)).'.'.$allowed[$mime];
  $target=$uploadDir.'/'.$filename;
  if(!move_uploaded_file($_FILES[$fileField]['tmp_name'],$target)){
   $lastError=error_get_last();
   error_log('DESNY upload: move_uploaded_file failed for '.$target.'; '.($lastError['message']??'no PHP error detail'));
   flash('error','PHP accepted the image but could not move it into uploads/. Check the PHP-FPM file owner and deployment write access.');
   redirect('settings.php');
  }
  $_POST[$settingKey]=app_url('uploads/'.$filename);
 }
 $q=db()->prepare('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
 foreach($fields as $f){$v=trim($_POST[$f]??'');if($f==='daily_auto_enabled')$v=isset($_POST[$f])?'1':'0';$q->execute([$f,$v]);}
 flash('success','Your profile settings have been saved.');redirect('settings.php');
}
require __DIR__.'/_header.php';
?>
<form class="admin-panel settings-form" method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<div class="settings-section"><span class="eyebrow">YOUR IDENTITY</span><h2>Profile details</h2>
<div class="form-row"><label>Display name<input name="owner_name" value="<?=e(setting('owner_name','Zekpo Destiny'))?>"></label><label>Handle<input name="owner_handle" value="<?=e(setting('owner_handle','@desny101'))?>"></label></div>
<label>Professional tagline<input name="tagline" value="<?=e(setting('tagline','Filmmaker • Technology Entrepreneur'))?>"></label>
<label>Biography<textarea name="bio" rows="5"><?=e(setting('bio'))?></textarea></label>
<div class="form-row">
<label>Upload profile picture<input type="file" name="avatar_file" accept="image/jpeg,image/png,image/webp"><small class="muted">Current: <?=setting('avatar_url')?'<a target="_blank" href="'.e(setting('avatar_url')).'">View image</a>':'No image uploaded'?></small></label>
<label>Upload banner image<input type="file" name="banner_file" accept="image/jpeg,image/png,image/webp"><small class="muted">Current: <?=setting('banner_url')?'<a target="_blank" href="'.e(setting('banner_url')).'">View image</a>':'No image uploaded'?></small></label>
</div>
<label>Location<input name="profile_location" value="<?=e(setting('profile_location','Nigeria'))?>"></label>
<p class="tiny muted">JPG, PNG or WebP · maximum 4 MB per image. Uploading a new image replaces the active profile/banner reference.</p>
</div>
<div class="settings-section"><span class="eyebrow">CONNECT ELSEWHERE</span><h2>Social links</h2>
<?php foreach(['whatsapp'=>'WhatsApp link (use https://wa.me/...)','facebook'=>'Facebook profile URL','instagram'=>'Instagram profile URL','x'=>'X profile URL','linkedin'=>'LinkedIn profile URL','tiktok'=>'TikTok profile URL','youtube'=>'YouTube channel URL'] as $key=>$label):?>
<label><?=e($label)?><input name="social_<?=$key?>" value="<?=e(setting('social_'.$key))?>" placeholder="https://..."></label>
<?php endforeach?>
</div>
<div class="settings-section"><span class="eyebrow">AUTOMATION</span><h2>Daily AI publishing</h2>
<label class="toggle-line"><span><strong>Enable daily automatic draft</strong><small>DESNY cron will generate one draft each day for your approval.</small></span><input type="checkbox" name="daily_auto_enabled" value="1" <?=setting('daily_auto_enabled')==='1'?'checked':''?>></label>
<p class="tiny muted">Automatic generation requires a hosting cron job. It creates a draft, never publishes without your approval.</p>
</div>
<button class="btn primary">Save settings</button>
</form>
<?php require __DIR__.'/_footer.php';?>