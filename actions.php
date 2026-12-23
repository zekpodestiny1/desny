<?php
require __DIR__.'/includes/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){redirect('index.php');}csrf_check();$action=$_POST['action']??'';
if($action==='start_conversation'){
 if(!empty($_POST['company'])) redirect('message.php');
 if(!rate_limit('start_chat',4,3600)){flash('error','Please wait before starting another conversation.');redirect('message.php');}
 $name=trim(strip_tags($_POST['visitor_name']??''));if($name===''){$name='Guest';}$name=mb_substr($name,0,100);$token=generate_token();
 $q=db()->prepare('INSERT INTO conversations(visitor_name,access_token_hash,access_token) VALUES(?,?,?)');$q->execute([$name,hash('sha256',$token),$token]);redirect('message.php?c='.$token);
}
if($action==='send_message'){
 $token=preg_replace('/[^a-f0-9]/','',$_POST['token']??'');$body=trim($_POST['body']??'');if($body===''||mb_strlen($body)>2000){flash('error','Please enter a message under 2,000 characters.');redirect('message.php?c='.$token);}
 if(!rate_limit('chat_'.$token,12,60)){flash('error',"You're sending messages too quickly. Please pause briefly.");redirect('message.php?c='.$token);}
 $q=db()->prepare("SELECT id FROM conversations WHERE access_token_hash=? AND status='open'");$q->execute([hash('sha256',$token)]);$c=$q->fetch();if(!$c){flash('error','Conversation not found.');redirect('message.php');}
 db()->prepare("INSERT INTO messages(conversation_id,sender,body) VALUES(?,'visitor',?)")->execute([$c['id'],$body]);db()->prepare('UPDATE conversations SET last_message_at=NOW() WHERE id=?')->execute([$c['id']]);redirect('message.php?c='.$token.'#chat-history');
}
if($action==='like'){
 $id=(int)($_POST['post_id']??0);$valid=db()->prepare("SELECT id FROM posts WHERE id=? AND status='published'");$valid->execute([$id]);if(!$valid->fetchColumn()){http_response_code(404);exit('Post not found');}
 if(empty($_COOKIE['desny_visitor'])){$v=generate_token(16);setcookie('desny_visitor',$v,['expires'=>time()+31536000,'path'=>'/','secure'=>(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off'),'httponly'=>true,'samesite'=>'Lax']);}else{$v=$_COOKIE['desny_visitor'];}
 $hash=hash('sha256',$v);$q=db()->prepare('SELECT id FROM likes WHERE post_id=? AND visitor_hash=?');$q->execute([$id,$hash]);$alreadyLiked=(bool)$q->fetchColumn();if($alreadyLiked){db()->prepare('DELETE FROM likes WHERE post_id=? AND visitor_hash=?')->execute([$id,$hash]);$liked=false;}else{db()->prepare('INSERT IGNORE INTO likes(post_id,visitor_hash) VALUES(?,?)')->execute([$id,$hash]);$liked=true;}
 $count=db()->prepare('SELECT COUNT(*) FROM likes WHERE post_id=?');$count->execute([$id]);
 if(($_SERVER['HTTP_X_REQUESTED_WITH']??'')==='XMLHttpRequest'||str_contains($_SERVER['HTTP_ACCEPT']??'','application/json')){header('Content-Type: application/json');echo json_encode(['ok'=>true,'liked'=>$liked,'count'=>(int)$count->fetchColumn()]);exit;}
 redirect('post.php?id='.$id);
}
if($action==='comment'){
 $id=(int)($_POST['post_id']??0);$name=mb_substr(trim(strip_tags($_POST['display_name']??'')),0,100);$body=trim($_POST['body']??'');if(!empty($_POST['website']))redirect('post.php?id='.$id);
 if(!rate_limit('comment',5,300)){flash('error','Please wait before commenting again.');redirect('post.php?id='.$id.'#comments');}
 if($body!==''&&mb_strlen($body)<=1200){$valid=db()->prepare("SELECT id FROM posts WHERE id=? AND status='published'");$valid->execute([$id]);if($valid->fetchColumn()){db()->prepare("INSERT INTO comments(post_id,display_name,body,status) VALUES(?,?,?,'approved')")->execute([$id,$name,$body]);flash('success','Your comment is now live.');}else flash('error','That publication is no longer available.');}else flash('error','Please enter a comment under 1,200 characters.');redirect('post.php?id='.$id.'#comments');
}
redirect('index.php');