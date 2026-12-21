<?php
declare(strict_types=1);

/** DESNY's private editorial reference library and annual planning tables. */
function desny_knowledge_install(): void {
    static $ready=false;if($ready)return;
    db()->exec("CREATE TABLE IF NOT EXISTS ai_knowledge (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area VARCHAR(80) NOT NULL,knowledge_type ENUM('established_belief','experience','expertise','ongoing_question','writing_preference','private_context') NOT NULL DEFAULT 'experience',content LONGTEXT NOT NULL,is_active TINYINT(1) NOT NULL DEFAULT 1,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,INDEX(area,is_active),INDEX(knowledge_type,is_active)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    try{db()->exec("ALTER TABLE ai_knowledge MODIFY content LONGTEXT NOT NULL");}catch(Throwable $ignored){}
    db()->exec("CREATE TABLE IF NOT EXISTS editorial_calendar (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,publish_date DATE NOT NULL UNIQUE,category VARCHAR(80) NOT NULL,theme VARCHAR(180) NOT NULL,angle TEXT NOT NULL,occasion VARCHAR(180) NULL,status ENUM('planned','drafted','approved','scheduled','published','skipped') NOT NULL DEFAULT 'planned',post_id BIGINT UNSIGNED NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,INDEX(status,publish_date)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $ready=true;
}
desny_knowledge_install();
function desny_knowledge_storage(): array {
    $bytes=(int)db()->query("SELECT COALESCE(SUM(OCTET_LENGTH(content)),0) FROM ai_knowledge")->fetchColumn();
    $entries=(int)db()->query("SELECT COUNT(*) FROM ai_knowledge")->fetchColumn();
    return ['used'=>$bytes,'entries'=>$entries,'mb'=>round($bytes/1048576,2)];
}
