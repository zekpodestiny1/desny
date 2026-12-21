<?php
require __DIR__.'/../includes/bootstrap.php';
require_admin();

$adminTitle = 'Profile & settings';
$fields = [
    'owner_name', 'owner_handle', 'tagline', 'bio', 'profile_location',
    'avatar_url', 'banner_url', 'social_whatsapp', 'social_facebook',
    'social_instagram', 'social_x', 'social_linkedin', 'social_tiktok',
    'social_youtube', 'daily_auto_enabled'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $uploadLabels = [
        'avatar_file' => 'Profile picture',
        'banner_file' => 'Banner image',
    ];

    foreach ($uploadLabels as $fileField => $label) {
        if (!isset($_FILES[$fileField]) || $_FILES[$fileField]['error'] === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        $upload = $_FILES[$fileField];
        if ($upload['error'] !== UPLOAD_ERR_OK) {
            $messages = [
                UPLOAD_ERR_INI_SIZE => 'The image exceeds the server upload limit.',
                UPLOAD_ERR_FORM_SIZE => 'The image exceeds the form upload limit.',
                UPLOAD_ERR_PARTIAL => 'The image upload was interrupted. Please try again.',
                UPLOAD_ERR_NO_TMP_DIR => 'The server upload temporary directory is missing.',
                UPLOAD_ERR_CANT_WRITE => 'The server could not write the uploaded image.',
                UPLOAD_ERR_EXTENSION => 'A server extension stopped the image upload.',
            ];
            $message = $messages[$upload['error']] ?? 'The image could not be uploaded.';
            error_log('DESNY upload error for '.$fileField.': PHP upload code '.$upload['error']);
            flash('error', $label.': '.$message);
            redirect('settings.php');
        }

        if ($upload['size'] > 25 * 1024 * 1024) {
            flash('error', $label.' must be 25 MB or smaller.');
            redirect('settings.php');
        }

        if (!is_uploaded_file($upload['tmp_name'])) {
            error_log('DESNY upload rejected: temporary file is not a valid HTTP upload.');
            flash('error', $label.' could not be verified as a valid upload.');
            redirect('settings.php');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($upload['tmp_name']);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if (!isset($allowed[$mime]) || @getimagesize($upload['tmp_name']) === false) {
            flash('error', 'Use a valid JPG, PNG or WebP image.');
            redirect('settings.php');
        }

        $uploadDir = dirname(__DIR__).'/uploads';
        if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            error_log('DESNY upload directory could not be created.');
            flash('error', 'The server could not create the uploads folder. Hosting support must check the application directory permissions.');
            redirect('settings.php');
        }

        if (!is_writable($uploadDir)) {
            error_log('DESNY upload directory is not writable by PHP: '.$uploadDir);
            flash('error', 'The uploads folder exists but PHP cannot write to it. EthioDeploy must correct the folder ownership or write permissions.');
            redirect('settings.php');
        }

        $filename = $fileField.'-'.bin2hex(random_bytes(12)).'.'.$allowed[$mime];
        $target = $uploadDir.'/'.$filename;

        if (!move_uploaded_file($upload['tmp_name'], $target)) {
            error_log('DESNY move_uploaded_file failed for '.$fileField.'; check PHP-FPM ownership, filesystem mount and available disk space.');
            flash('error', 'The server received the image but could not save it. Check PHP-FPM folder ownership, filesystem permissions and available storage.');
            redirect('settings.php');
        }

        $_POST[$fileField === 'avatar_file' ? 'avatar_url' : 'banner_url'] = app_url('uploads/'.$filename);
    }

    $query = db()->prepare('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
    foreach ($fields as $field) {
        $value = trim($_POST[$field] ?? '');
        if ($field === 'daily_auto_enabled') {
            $value = isset($_POST[$field]) ? '1' : '0';
        }
        $query->execute([$field, $value]);
    }

    flash('success', 'Your profile settings have been saved.');
    redirect('settings.php');
}

require __DIR__.'/_header.php';
?>
<form class="admin-panel settings-form" method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
    <div class="settings-section">
        <span class="eyebrow">YOUR IDENTITY</span>
        <h2>Profile details</h2>
        <div class="form-row">
            <label>Display name<input name="owner_name" value="<?=e(setting('owner_name','Zekpo Destiny'))?>"></label>
            <label>Handle<input name="owner_handle" value="<?=e(setting('owner_handle','@desny101'))?>"></label>
        </div>
        <label>Professional tagline<input name="tagline" value="<?=e(setting('tagline','Filmmaker • Technology Entrepreneur'))?>"></label>
        <label>Biography<textarea name="bio" rows="5"><?=e(setting('bio'))?></textarea></label>
        <div class="form-row">
            <label>Upload profile picture<input type="file" name="avatar_file" accept="image/jpeg,image/png,image/webp"><small class="muted">Current: <?=setting('avatar_url')?'<a target="_blank" rel="noopener" href="'.e(setting('avatar_url')).'">View image</a>':'No image uploaded'?></small></label>
            <label>Upload banner image<input type="file" name="banner_file" accept="image/jpeg,image/png,image/webp"><small class="muted">Current: <?=setting('banner_url')?'<a target="_blank" rel="noopener" href="'.e(setting('banner_url')).'">View image</a>':'No image uploaded'?></small></label>
        </div>
        <label>Location<input name="profile_location" value="<?=e(setting('profile_location','Nigeria'))?>"></label>
        <p class="tiny muted">JPG, PNG or WebP · maximum 25 MB per image. Upload limits also depend on your hosting PHP configuration. EthioDeploy's application filesystem may be temporary; use persistent object storage before relying on uploaded images across redeploys.</p>
    </div>
    <div class="settings-section">
        <span class="eyebrow">CONNECT ELSEWHERE</span>
        <h2>Social links</h2>
        <?php foreach(['whatsapp'=>'WhatsApp link (use https://wa.me/...)','facebook'=>'Facebook profile URL','instagram'=>'Instagram profile URL','x'=>'X profile URL','linkedin'=>'LinkedIn profile URL','tiktok'=>'TikTok profile URL','youtube'=>'YouTube channel URL'] as $key=>$label): ?>
            <label><?=e($label)?><input name="social_<?=$key?>" value="<?=e(setting('social_'.$key))?>" placeholder="https://..."></label>
        <?php endforeach; ?>
    </div>
    <div class="settings-section">
        <span class="eyebrow">AUTOMATION</span>
        <h2>Scheduled publishing</h2>
        <label class="toggle-line">
            <span><strong>Enable daily publishing queue</strong><small>DESNY releases prewritten calendar publications on their scheduled dates.</small></span>
            <input type="checkbox" name="daily_auto_enabled" value="1" <?=setting('daily_auto_enabled')==='1'?'checked':''?>>
        </label>
        <p class="tiny muted">Scheduled releases require the DESNY publishing task to run on your host. The annual calendar is prewritten; no Ollama installation or AI API is needed.</p>
    </div>
    <button class="btn primary">Save settings</button>
</form>
<?php require __DIR__.'/_footer.php'; ?>
