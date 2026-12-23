<?php
require __DIR__.'/includes/bootstrap.php';
$id=(int)($_GET['id']??0);
$q=db()->prepare("SELECT id,title,body,category,hashtags,image_url FROM posts WHERE id=? AND status='published' AND (published_at IS NULL OR published_at<=NOW())");
$q->execute([$id]);$p=$q->fetch();
if(!$p){http_response_code(404);exit;}
header('Cache-Control: public, max-age=3600');
header('Content-Type: image/png');
if(!function_exists('imagecreatetruecolor')){http_response_code(503);exit;}
$w=1200;$h=630;$im=imagecreatetruecolor($w,$h);
$navy=imagecolorallocate($im,16,24,39);$blue=imagecolorallocate($im,29,155,240);$white=imagecolorallocate($im,255,255,255);$muted=imagecolorallocate($im,191,203,219);$panel=imagecolorallocate($im,255,255,255);
imagefill($im,0,0,$navy);
for($i=0;$i<630;$i+=3){$c=imagecolorallocate($im,16+(int)($i/90),24+(int)($i/110),39+(int)($i/75));imageline($im,0,$i,1200,$i,$c);}
imagefilledrectangle($im,0,0,14,$h,$blue);
imagefilledrectangle($im,70,55,1130,575,$panel);
$ink=imagecolorallocate($im,24,35,52);$gray=imagecolorallocate($im,93,108,126);$pale=imagecolorallocate($im,233,241,249);
$fontCandidates=['/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf','/usr/share/fonts/truetype/liberation2/LiberationSans-Regular.ttf','/usr/share/fonts/truetype/freefont/FreeSans.ttf'];
$boldCandidates=['/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf','/usr/share/fonts/truetype/liberation2/LiberationSans-Bold.ttf','/usr/share/fonts/truetype/freefont/FreeSansBold.ttf'];
$font=null;$bold=null;foreach($fontCandidates as $f)if(is_file($f)){$font=$f;break;}foreach($boldCandidates as $f)if(is_file($f)){$bold=$f;break;}
$draw=function($text,$size,$x,$y,$color,$isBold=false)use($im,$font,$bold){$f=$isBold&&$bold?$bold:$font;if($f){imagettftext($im,$size,0,$x,$y,$color,$f,$text);}else{imagestring($im,5,$x,(int)($y-18),$text,$color);}};
$draw('DESNY  /  A NOTE FROM '.strtoupper(owner_name()),18,112,112,$blue,true);
$draw(strtoupper((string)$p['category']),14,112,160,$gray,true);
$title=trim((string)$p['title'])?:'A thought worth sharing';
$wrap=function($text,$maxChars){$words=preg_split('/\\s+/',trim($text));$lines=[];$line='';foreach($words as $word){$candidate=$line===''?$word:$line.' '.$word;if(mb_strlen($candidate)>$maxChars&&$line!==''){$lines[]=$line;$line=$word;}else{$line=$candidate;}}if($line!=='')$lines[]=$line;return $lines;};
$fontSize=36;$max=48;$titleLines=$wrap($title,$max);if(count($titleLines)>2){$titleLines=array_slice($titleLines,0,2);$titleLines[1]=mb_substr($titleLines[1],0,44).'…';}
$y=225;foreach($titleLines as $line){$draw($line,$fontSize,112,$y,$ink,true);$y+=52;}
$body=trim(preg_replace('/\\s+/u',' ',strip_tags((string)$p['body'])));$body=mb_substr($body,0,310);if(mb_strlen(trim((string)$p['body']))>310)$body.='…';
$bodyLines=$wrap($body,88);$bodyLines=array_slice($bodyLines,0,4);$y+=18;foreach($bodyLines as $line){$draw($line,19,112,$y,$gray,false);$y+=34;}
imagefilledrectangle($im,112,495,1088,496,$pale);
$draw(owner_handle().'   •   DESNY',16,112,535,$blue,true);
$draw('Read the full post at desny.ethiodeploy.app',13,112,562,$gray,false);
imagepng($im);imagedestroy($im);
