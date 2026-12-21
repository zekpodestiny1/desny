<?php
require __DIR__.'/../includes/bootstrap.php';
require_admin();
require_once __DIR__.'/../includes/ai.php';
$adminTitle='AI knowledge base';
$areas=['Faith & biblical reasoning','Technology & programming','Entrepreneurship & leadership','Filmmaking & storytelling','Stoicism & personal philosophy','Education & mentorship','Society & critical thinking','Writing voice & preferences','Personal experience'];
$types=['established_belief'=>'Established belief','experience'=>'Personal experience','expertise'=>'Experience / expertise','ongoing_question'=>'Ongoing question','writing_preference'=>'Writing preference','private_context'=>'Private context (never publish)'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();$action=$_POST['action']??'';
 if($action==='add'){
  $area=trim($_POST['area']??'');$type=$_POST['knowledge_type']??'experience';$content=trim($_POST['content']??'');
  if(!in_array($type,array_keys($types),true)||$area===''||$content===''){flash('error','Choose a knowledge area and type, then enter the knowledge.');redirect('knowledge.php');}
  db()->prepare('INSERT INTO ai_knowledge(area,knowledge_type,content) VALUES(?,?,?)')->execute([$area,$type,$content]);flash('success','Knowledge entry saved privately.');
 }elseif($action==='toggle'){
  $id=(int)($_POST['id']??0);db()->prepare('UPDATE ai_knowledge SET is_active=IF(is_active=1,0,1) WHERE id=?')->execute([$id]);flash('success','Knowledge entry status updated.');
 }elseif($action==='delete'){
  $id=(int)($_POST['id']??0);db()->prepare('DELETE FROM ai_knowledge WHERE id=?')->execute([$id]);flash('success','Knowledge entry deleted.');
 }
 redirect('knowledge.php');
}
$entries=db()->query('SELECT * FROM ai_knowledge ORDER BY is_active DESC, updated_at DESC')->fetchAll();
require __DIR__.'/_header.php';
?>
<section class="admin-panel">
 <span class="eyebrow">PRIVATE EDITORIAL CONTEXT</span><h2>Teach DESNY how you think.</h2>
 <p class="muted">These entries are private and are supplied to the AI when generating drafts. They are not published automatically. Keep beliefs, experiences and unresolved questions clearly separated.</p>
 <form method="post" class="settings-section"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="add">
  <div class="form-row"><label>Knowledge area<select name="area"><?php foreach($areas as $area):?><option><?=e($area)?></option><?php endforeach?></select></label><label>What kind of knowledge?<select name="knowledge_type"><?php foreach($types as $key=>$label):?><option value="<?=e($key)?>"><?=e($label)?></option><?php endforeach?></select></label></div>
  <label>Write the thought, fact or context<textarea name="content" rows="5" maxlength="6000" required placeholder="Be specific. Example: A position you have reached through biblical reasoning, an experience you have actually had, or a question you are still examining."></textarea></label>
  <button class="btn primary">Save to private knowledge base</button>
 </form>
</section>
<section class="admin-panel"><div class="panel-heading"><div><span class="eyebrow">YOUR KNOWLEDGE</span><h2><?=count($entries)?> entries</h2></div></div>
<?php if(!$entries):?><p class="muted">The knowledge base is empty. Add your first perspective above. The AI will avoid claiming personal beliefs or experiences until you provide them.</p><?php else:foreach($entries as $entry):?><article class="moderation-item"><div><strong><?=e($entry['area'])?> · <?=e($types[$entry['knowledge_type']]??$entry['knowledge_type'])?></strong><small><?= $entry['is_active']?'Active in AI context':'Paused' ?> · Updated <?=e(date('M j, Y',strtotime($entry['updated_at'])))?></small><p><?=nl2br(e($entry['content']))?></p></div><div class="moderation-actions"><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=(int)$entry['id']?>"><button class="btn secondary" name="action" value="toggle"><?=$entry['is_active']?'Pause':'Activate'?></button><button class="btn ghost" name="action" value="delete" onclick="return confirm('Delete this knowledge entry?')">Delete</button></form></div></article><?php endforeach;endif?>
</section>
<?php require __DIR__.'/_footer.php';?>
