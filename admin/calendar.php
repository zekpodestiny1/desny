<?php
require __DIR__.'/../includes/bootstrap.php';require_admin();require_once __DIR__.'/../includes/knowledge.php';
$adminTitle='Editorial calendar';
function desny_calendar_seed(): void {
 $themes=[
 ['Technology','How the internet moves information','Explain packets, routing, DNS, HTTP, encryption, caching, CDNs'],
 ['Programming','How computers execute instructions','Explain compilers, interpreters, memory, variables, data types, algorithms'],
 ['Artificial Intelligence','What AI systems actually learn','Explain tokens, training data, parameters, embeddings, hallucinations, inference'],
 ['Cyber and digital safety','How everyday digital security works','Explain password managers, MFA, phishing, HTTPS, backups, permissions'],
 ['Business','How businesses create and capture value','Explain unit economics, cash flow, margins, customer discovery, positioning, retention'],
 ['Entrepreneurship','How to test an idea before building','Explain problem interviews, prototypes, MVPs, validation, distribution, iteration'],
 ['Leadership','How teams coordinate under uncertainty','Explain delegation, incentives, feedback loops, decision rights, accountability'],
 ['Filmmaking','How visual storytelling communicates','Explain blocking, continuity, coverage, focal length, depth of field, sound bridges'],
 ['Storytelling','Why stories hold attention','Explain conflict, stakes, subtext, character goals, setup/payoff, point of view'],
 ['Education','How learning becomes durable','Explain retrieval practice, spaced repetition, interleaving, feedback, cognitive load'],
 ['Critical thinking','How to reason without fooling yourself','Explain falsifiability, base rates, correlation, steelmanning, cognitive bias, evidence quality'],
 ['Stoic philosophy','What classical Stoicism teaches','Explain dichotomy of control, virtue, impressions, assent, negative visualisation, cosmopolitanism'],
 ['Christian thought','How to read biblical texts carefully','Explain genre, context, parallel passages, translation, canon, historical setting'],
 ['History and society','How institutions shape societies','Explain incentives, institutions, urbanisation, trade, state capacity, social contracts'],
 ['Communication','How people misunderstand each other','Explain framing, active listening, ambiguity, nonverbal cues, persuasion, negotiation'],
 ['Personal finance','How money decisions compound','Explain inflation, compound interest, opportunity cost, diversification, liquidity, risk'],
 ['Science literacy','How scientific knowledge is built','Explain hypotheses, controls, peer review, replication, measurement, uncertainty'],
 ['Media literacy','How information spreads online','Explain algorithms, recommendation systems, source verification, deepfakes, context collapse, virality'],
 ['Product design','How useful interfaces reduce friction','Explain affordances, feedback, hierarchy, accessibility, progressive disclosure, usability testing'],
 ['Photography','How cameras turn light into images','Explain exposure triangle, shutter, aperture, ISO, white balance, dynamic range'],
 ['Audio production','How sound shapes an experience','Explain frequency, sampling, compression, noise floor, room treatment, microphone polar patterns'],
 ['Data literacy','How to interpret numbers responsibly','Explain distributions, median, averages, sampling bias, correlation, visualisation'],
 ['Law and citizenship','How democratic systems are accountable','Explain separation of powers, due process, local government, public records, civic participation'],
 ['Human behaviour','How habits and attention work','Explain cues, rewards, working memory, attention residue, motivation, environment design'],
 ['Innovation','How technologies spread through society','Explain diffusion, network effects, standards, switching costs, open source, platform ecosystems'],
 ['Web development','How a website request is served','Explain browser rendering, DOM, CSS cascade, APIs, sessions, databases'],
 ['Databases','How reliable data storage works','Explain keys, indexes, normalisation, transactions, constraints, backups'],
 ['Project management','How complex work stays on track','Explain scope, dependencies, milestones, risk registers, estimation, retrospectives'],
 ['Film business','How independent films reach audiences','Explain rights, budgets, festivals, distribution windows, marketing, revenue waterfalls'],
 ['Ethics','How to evaluate difficult choices','Explain consequences, duties, virtues, consent, conflicts of interest, moral luck'],
 ['World religions','How religious traditions developed','Explain textual traditions, ritual, interpretation, reform, oral history, comparative method'],
 ['Public speaking','How to make an argument clear','Explain thesis, evidence, signposting, pacing, audience analysis, rebuttal'],
 ['Work and careers','How professional skills become valuable','Explain portfolios, signalling, apprenticeships, transferable skills, negotiation, reputation'],
 ['Energy and environment','How modern energy systems work','Explain grids, baseload, storage, efficiency, renewables, lifecycle emissions'],
 ['Health literacy','How to assess health information','Explain absolute risk, clinical trials, placebo, screening, confounding, guidelines'],
 ['Geography','How place influences opportunity','Explain climate, resources, transport corridors, population density, borders, urban planning'],
 ['Economics','How markets coordinate choices','Explain supply, demand, elasticity, externalities, public goods, price signals'],
 ['Mathematics','Why mathematical thinking is useful','Explain probability, logarithms, functions, ratios, exponential growth, statistics'],
 ['Design history','How design movements shaped modern life','Explain Bauhaus, modernism, typography, industrial design, minimalism, user-centred design'],
 ['Leadership history','What historical decisions reveal about leadership','Explain logistics, coalition building, legitimacy, succession, institutions, strategic patience'],
 ['Language','How language shapes meaning','Explain etymology, semantics, pragmatics, metaphor, translation, language change'],
 ['Open technology','Why open standards matter','Explain interoperability, APIs, protocols, licensing, portability, community governance'],
 ['Privacy','What happens to personal data online','Explain metadata, cookies, trackers, data minimisation, encryption, consent'],
 ['Entrepreneurial finance','How early ventures manage scarce resources','Explain runway, burn rate, bootstrapping, working capital, pricing, customer acquisition cost'],
 ['Creative process','How creators develop original work','Explain constraints, research, drafts, iteration, collaboration, creative briefs'],
 ['Religion and history','How historical context changes interpretation','Explain ancient audiences, geography, calendars, political context, manuscript evidence, archaeology'],
 ['Learning technology','How digital tools support education','Explain CBT systems, learning analytics, adaptive learning, accessibility, assessment validity, feedback'],
 ['Mobile technology','How smartphones manage resources','Explain processors, RAM, storage, sensors, battery chemistry, mobile networks'],
 ['Networks','How connected systems communicate','Explain IP addresses, ports, TCP, latency, bandwidth, packet loss'],
 ['Security engineering','How secure systems are designed','Explain least privilege, threat modelling, patching, logging, secure defaults, incident response'],
 ['Social psychology','How groups influence decisions','Explain conformity, social proof, groupthink, norms, identity, bystander effect'],
 ['Global affairs','How countries cooperate and compete','Explain diplomacy, treaties, sanctions, trade blocs, soft power, international institutions'],
 ['Career development','How to build proof of competence','Explain deliberate practice, feedback, project evidence, mentorship, specialisation, lifelong learning']
 ];
 $lenses=['Define the core concept in plain language','Correct a common misconception with evidence','Show a practical example from everyday life','Explain the history or origin of the idea','Compare two related concepts people confuse','Give a simple experiment or exercise to understand it','Explain when the concept is useful and where its limits are'];
 $dates=new DatePeriod(new DateTimeImmutable('2027-01-01'),new DateInterval('P1D'),new DateTimeImmutable('2028-01-01'));
 $insert=db()->prepare("INSERT IGNORE INTO editorial_calendar(publish_date,category,theme,angle,occasion,status) VALUES(?,?,?,?,?,'planned')");
 $i=0;foreach($dates as $date){$week=intdiv($i,7);$theme=$themes[$week%count($themes)];$lens=$lenses[$i%7];$occasion=null;$md=$date->format('m-d');
  $oc=['01-01'=>'New Year: explain the history and cultural meaning of the Gregorian calendar','02-14'=>'Valentine period: teach the history of the observance and how traditions changed','03-08'=>'International Women’s Day: explain the history of the day and its original purpose','03-22'=>'World Water Day: teach a practical water science or access concept','04-22'=>'Earth Day: explain a measurable environmental concept','05-01'=>'International Workers’ Day: explain the history of labour rights','06-05'=>'World Environment Day: teach an evidence-based environmental concept','06-16'=>'Day of the African Child: explain a relevant education or child-rights concept','09-08'=>'International Literacy Day: teach how literacy affects opportunity','10-05'=>'World Teachers’ Day: explain a learning-science insight','10-24'=>'United Nations Day: explain how international institutions work','11-20'=>'World Children’s Day: explain a child-development or rights concept','12-10'=>'Human Rights Day: explain a principle in the Universal Declaration'];
  if(isset($oc[$md]))$occasion=$oc[$md];$special=['02-08'=>'Ramadan is expected around this period; exact start depends on local lunar sighting. Teach a relevant concept about the lunar calendar, fasting or community traditions with respect.','03-10'=>'Eid al-Fitr is expected around this period; date is provisional and depends on local lunar sighting. Teach a relevant historical or cultural detail, not a generic greeting.','03-28'=>'Western Easter Sunday: explain a relevant historical, textual or cultural fact and distinguish biblical text from later tradition.','05-17'=>'Eid al-Adha is expected around this period; date is provisional and depends on local lunar sighting. Explain a relevant historical or ethical concept.','12-25'=>'Christmas: explain a historical, textual or cultural fact with appropriate nuance; avoid presenting disputed origins as certain.'];if(isset($special[$md]))$occasion=$special[$md];
  $insert->execute([$date->format('Y-m-d'),$theme[0],$theme[1],$lens.' — '.$theme[2],$occasion]);$i++;
 }
}
desny_calendar_seed();
require_once __DIR__.'/../includes/editorial_seed.php';
desny_seed_conversation_knowledge();
desny_seed_december_learning();
if($_SERVER['REQUEST_METHOD']==='POST'){csrf_check();$id=(int)($_POST['calendar_id']??0);$q=db()->prepare("SELECT * FROM editorial_calendar WHERE id=?");$q->execute([$id]);$day=$q->fetch();if($day){try{$body=desny_ai_generate($day['angle'].' Topic: '.$day['theme'].'. This post must teach a concrete, accurate thing the reader likely did not know. Explain it simply and make the learning memorable.',$day['category'],$day['publish_date'],$day['occasion']);$title=$day['theme'];$slug='learn-'.str_replace('-','',$day['publish_date']).'-'.bin2hex(random_bytes(3));db()->beginTransaction();db()->prepare("INSERT INTO posts(title,body,category,hashtags,status,slug) VALUES(?,?,?,?,'draft',?)")->execute([$title,$body,$day['category'],'#zekpodestiny #desny101',$slug]);$pid=(int)db()->lastInsertId();db()->prepare("UPDATE editorial_calendar SET status='drafted',post_id=? WHERE id=?")->execute([$pid,$id]);db()->commit();flash('success','Learning post generated as a draft for '.$day['publish_date'].'.');}catch(Throwable $t){if(db()->inTransaction())db()->rollBack();flash('error','Generation failed: '.$t->getMessage());}}redirect('calendar.php');}
$from=$_GET['from']??date('Y-m-d');$q=db()->prepare("SELECT * FROM editorial_calendar WHERE publish_date BETWEEN ? AND DATE_ADD(?,INTERVAL 30 DAY) ORDER BY publish_date");$q->execute([$from,$from]);$days=$q->fetchAll();
require __DIR__.'/_header.php';
?>
<section class="admin-panel"><span class="eyebrow">EVERY DAY, SOMETHING NEW TO LEARN</span><h2>Editorial calendar · 2027</h2><p class="muted">365 distinct daily learning angles. Every post must teach a concrete idea, fact, method or useful distinction—not merely offer motivation or an opinion. Generate each as a draft, review it, then approve or schedule it.</p><form method="get" class="form-row"><label>Starting date<input type="date" name="from" value="<?=e($from)?>"></label><button class="btn secondary">View dates</button></form></section>
<section class="admin-panel"><div class="panel-heading"><h2>Daily learning plan</h2><span class="muted">Showing <?=count($days)?> days</span></div>
<?php foreach($days as $day):?><article class="moderation-item"><div><strong><?=e(date('D, M j, Y',strtotime($day['publish_date'])))?> · <?=e($day['theme'])?></strong><small><?=e($day['category'])?> · <?=e($day['status'])?><?= $day['occasion']?' · '.e($day['occasion']):''?></small><p><?=e($day['angle'])?></p><?php if($day['post_id']):?><a href="posts.php">Open generated drafts</a><?php endif?></div><div class="moderation-actions"><?php if(!$day['post_id']):?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="calendar_id" value="<?=(int)$day['id']?>"><button class="btn primary">Generate learning post</button></form><?php else:?><span class="badge">Draft created</span><?php endif?></div></article><?php endforeach?></section>
<?php require __DIR__.'/_footer.php';?>
