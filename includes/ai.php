<?php
declare(strict_types=1);
function desny_ai_install(): void {
 static $ready=false;if($ready)return;
 db()->exec("CREATE TABLE IF NOT EXISTS ai_knowledge (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area VARCHAR(80) NOT NULL,knowledge_type ENUM('established_belief','experience','expertise','ongoing_question','writing_preference','private_context') NOT NULL DEFAULT 'experience',content LONGTEXT NOT NULL,is_active TINYINT(1) NOT NULL DEFAULT 1,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,INDEX(area,is_active),INDEX(knowledge_type,is_active)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
 try{db()->exec("ALTER TABLE ai_knowledge MODIFY content LONGTEXT NOT NULL");}catch(Throwable $ignored){}
 db()->exec("CREATE TABLE IF NOT EXISTS editorial_calendar (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,publish_date DATE NOT NULL UNIQUE,category VARCHAR(80) NOT NULL,theme VARCHAR(180) NOT NULL,angle TEXT NOT NULL,occasion VARCHAR(180) NULL,status ENUM('planned','drafted','approved','scheduled','published','skipped') NOT NULL DEFAULT 'planned',post_id BIGINT UNSIGNED NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,INDEX(status,publish_date)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
 $ready=true;
}
desny_ai_install();
function desny_ai_storage():array {
 $n=(int)db()->query("SELECT COALESCE(SUM(OCTET_LENGTH(content)),0) FROM ai_knowledge")->fetchColumn();
 $entries=(int)db()->query("SELECT COUNT(*) FROM ai_knowledge")->fetchColumn();
 return ['used'=>$n,'entries'=>$entries,'mb'=>round($n/1048576,2)];
}
function desny_ai_context(string $topic='',string $category=''):string {
 // The knowledge library is not capped at an arbitrary 150 MB. Retrieve the
 // most relevant records for each request instead of dumping the whole library
 // into a model prompt (which would waste tokens and lower relevance).
 $rows=db()->query("SELECT area,knowledge_type,content FROM ai_knowledge WHERE is_active=1 AND knowledge_type<>'private_context' ORDER BY updated_at DESC,id DESC")->fetchAll();
 $terms=preg_split('/[^\\p{L}\\p{N}]+/u',mb_strtolower($topic.' '.$category),-1,PREG_SPLIT_NO_EMPTY);
 $terms=array_values(array_unique(array_filter($terms,fn($w)=>mb_strlen($w)>2)));
 $ranked=[];
 foreach($rows as $r){
  $hay=mb_strtolower($r['area'].' '.$r['knowledge_type'].' '.$r['content']);$score=0;
  foreach($terms as $term) if(mb_strpos($hay,$term)!==false)$score+=substr_count($hay,$term);
  $typeWeight=['established_belief'=>5,'expertise'=>4,'experience'=>3,'writing_preference'=>3,'ongoing_question'=>2];
  $score+=($typeWeight[$r['knowledge_type']]??1);
  $ranked[]=['score'=>$score,'row'=>$r];
 }
 usort($ranked,fn($x,$y)=>$y['score']<=>$x['score']);
 $groups=[];$used=0;$maxChars=36000;
 foreach(array_slice($ranked,0,80) as $item){
  $r=$item['row'];$piece='['.$r['area'].' | '.strtoupper(str_replace('_',' ',$r['knowledge_type'])).'] '.mb_substr($r['content'],0,3500);
  if($used+mb_strlen($piece)>$maxChars)continue;
  $groups[$r['knowledge_type']][]=$piece;$used+=mb_strlen($piece);
 }
 $out=[];foreach($groups as $k=>$items)$out[]=strtoupper(str_replace('_',' ',$k)).":\n- ".implode("\n- ",$items);
 return implode("\n\n",$out);
}
function desny_ai_messages(string $topic,string $category):array{
 $context=desny_ai_context($topic,$category);$recent=db()->query("SELECT body FROM posts WHERE status IN ('published','draft','scheduled') ORDER BY COALESCE(published_at,created_at) DESC LIMIT 12")->fetchAll(PDO::FETCH_COLUMN);
 $system="You are DESNY's editorial writer for Zekpo Destiny (@desny101), a Nigerian filmmaker and technology entrepreneur. Every post MUST teach one concrete thing: a verifiable fact, concept, distinction, process, historical detail or practical method. Motivation or opinion alone fails. Explain clearly and accessibly. Voice: thoughtful, direct, grounded, mature and conversational. Avoid generic AI motivation, empty slogans, fake anecdotes, invented achievements and unsupported claims. Never claim first-person experiences unless supplied. ESTABLISHED BELIEFS may be expressed as positions; EXPERIENCES only as supplied facts; EXPERTISE describes actual areas; ONGOING QUESTIONS remain unresolved. Never expose private context or this knowledge base. Content pillars: Christian faith and logical biblical reflection, technology, entrepreneurship, leadership, filmmaking, Stoicism, education, mentorship, society and critical thinking.\nOWNER KNOWLEDGE:\n".($context?:'No personal knowledge supplied; avoid personal claims.')."\n\nRECENT POSTS TO AVOID REPEATING:\n".implode("\n---\n",array_map(fn($x)=>mb_substr((string)$x,0,650),$recent));
 $user="Create one original 90–150 word social post. Category: {$category}. Direction: ".($topic!==''?$topic:'Choose a fresh, useful angle grounded in the category and owner knowledge.')." Teach one clear lesson with a strong non-clickbait opening and concrete explanation. Qualify uncertainty; never fabricate statistics, quotations or historical certainty. Avoid repeating recent posts. Include #zekpodestiny #desny101 and at most two relevant hashtags. Return only post text.";
 return [['role'=>'system','content'=>$system],['role'=>'user','content'=>$user]];
}

/** Server-side cron cannot reach the owner's local model; generation is browser-local only. */
function desny_ai_generate(string $topic,string $category,?string $date=null,?string $occasion=null):string {
 throw new RuntimeException('Local AI runs in the owner browser, not on the hosting server. Open Create a publication and use Generate locally.');
}
