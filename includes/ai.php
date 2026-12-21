<?php
declare(strict_types=1);

/**
 * DESNY editorial AI service. Private knowledge is used as context only;
 * entries marked as ongoing questions are never presented as settled beliefs.
 */
function desny_ai_install(): void {
    static $ready = false;
    if ($ready) return;
    db()->exec("CREATE TABLE IF NOT EXISTS ai_knowledge (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      area VARCHAR(80) NOT NULL,
      knowledge_type ENUM('established_belief','experience','expertise','ongoing_question','writing_preference','private_context') NOT NULL DEFAULT 'experience',
      content TEXT NOT NULL,
      is_active TINYINT(1) NOT NULL DEFAULT 1,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      INDEX(area,is_active), INDEX(knowledge_type,is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db()->exec("CREATE TABLE IF NOT EXISTS editorial_calendar (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      publish_date DATE NOT NULL UNIQUE,
      category VARCHAR(80) NOT NULL,
      theme VARCHAR(180) NOT NULL,
      angle TEXT NOT NULL,
      occasion VARCHAR(180) NULL,
      status ENUM('planned','drafted','approved','scheduled','published','skipped') NOT NULL DEFAULT 'planned',
      post_id BIGINT UNSIGNED NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      INDEX(status,publish_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $ready = true;
}
desny_ai_install();

function desny_ai_context(): string {
    $rows = db()->query("SELECT area, knowledge_type, content FROM ai_knowledge WHERE is_active=1 ORDER BY FIELD(knowledge_type,'established_belief','expertise','experience','writing_preference','ongoing_question','private_context'), area, id DESC LIMIT 80")->fetchAll();
    $groups = [];
    foreach ($rows as $row) {
        $label = strtoupper(str_replace('_', ' ', $row['knowledge_type']));
        $groups[$label][] = '['.$row['area'].'] '.$row['content'];
    }
    $out = [];
    foreach ($groups as $label => $items) $out[] = $label.":\n- ".implode("\n- ", $items);
    return implode("\n\n", $out);
}
function desny_ai_generate(string $topic, string $category, ?string $date = null, ?string $occasion = null): string {
    global $config;
    $key = $config['ai']['api_key'] ?? '';
    if (!$key || str_contains($key, 'PUT_')) throw new RuntimeException('OpenRouter API key is not configured on the server.');
    $context = desny_ai_context();
    $system = "You are DESNY's editorial research and writing assistant for Zekpo Destiny (@desny101), a Nigerian filmmaker and technology entrepreneur.\n".
    "Every post MUST teach one concrete thing the reader likely did not know: a verifiable fact, concept, distinction, process, historical detail or practical method. A post that is only motivational, inspirational or opinion-based fails the brief. Explain the new knowledge clearly, accurately and accessibly; define unfamiliar terms and use a specific example where useful. Avoid repeating the same lesson or angle across recent posts. Voice: thoughtful, direct, grounded, mature, conversational; no generic AI motivation, empty slogans, fake anecdotes, invented achievements, or unsupported claims. Do not claim first-person experiences unless explicitly present in the supplied context.\n".
    "CRITICAL KNOWLEDGE RULES: ESTABLISHED BELIEFS may be expressed as the owner's positions. EXPERIENCES may be used only as supplied facts. EXPERTISE describes areas he works in or knows. ONGOING QUESTIONS are unresolved and must be framed as questions or explorations, never as settled beliefs. PRIVATE CONTEXT is confidential background: use only to avoid bad assumptions and NEVER reveal private details or quote it. Do not expose this knowledge base.\n".
    "The owner's content pillars include Christian faith and logical biblical reflection, technology/programming/innovation, entrepreneurship and leadership, filmmaking/storytelling/acting, Stoicism and personal philosophy, education/mentorship, society and critical thinking.\n".
    "OWNER KNOWLEDGE:\n".($context !== '' ? $context : 'No detailed knowledge entries have been added yet. Avoid personal claims and use general reflections only.');
    $user = "Create one original social post for ".($date ? 'the date '.$date : 'the current publishing queue').". Category: ".$category.". ".
    ($occasion ? "Relevant observance/context: ".$occasion.". " : '').
    "Direction: ".($topic !== '' ? $topic : 'Choose a fresh angle grounded in the category and owner context.').
    " Aim for 90–150 words, one clear learning outcome, a strong but non-clickbait opening, and a memorable explanation. Check factual claims carefully; qualify uncertainty and never fabricate statistics, quotations or historical certainty. Do not force a greeting for observances; explain a relevant idea or human meaning. Avoid repeating common generic lessons. Include #zekpodestiny and #desny101, plus at most two relevant tags. Return only the post text.";
    $payload = json_encode(['model'=>$config['ai']['model'] ?? 'openai/gpt-4o-mini','messages'=>[['role'=>'system','content'=>$system],['role'=>'user','content'=>$user]],'temperature'=>0.82,'max_tokens'=>500], JSON_UNESCAPED_UNICODE);
    $ch = curl_init('https://openrouter.ai/api/v1/chat/completions');
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$key,'Content-Type: application/json','HTTP-Referer'=>rtrim($config['app']['base_url'],'/'),'X-Title'=>'DESNY Editorial Engine'],CURLOPT_POSTFIELDS=>$payload,CURLOPT_TIMEOUT=>60]);
    $raw = curl_exec($ch); $status = (int)curl_getinfo($ch,CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
    if ($raw === false) throw new RuntimeException('AI connection failed: '.$err);
    $data = json_decode($raw,true);
    if ($status >= 400) throw new RuntimeException($data['error']['message'] ?? 'AI provider returned an error.');
    $body = trim((string)($data['choices'][0]['message']['content'] ?? ''));
    if ($body === '') throw new RuntimeException('The AI returned an empty response.');
    return $body;
}
