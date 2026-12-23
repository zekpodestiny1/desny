CREATE TABLE IF NOT EXISTS admins (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(80) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS settings (
 setting_key VARCHAR(100) PRIMARY KEY,
 setting_value TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS posts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(180) NULL,
 body TEXT NOT NULL,
 image_url VARCHAR(500) NULL,
 category VARCHAR(60) DEFAULT 'Personal Philosophy',
 hashtags VARCHAR(500) NULL,
 status ENUM('draft','published','scheduled') DEFAULT 'draft',
 scheduled_at DATETIME NULL,
 published_at DATETIME NULL,
 slug VARCHAR(220) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX(status,published_at), INDEX(slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS comments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 post_id BIGINT UNSIGNED NOT NULL,
 display_name VARCHAR(100) NOT NULL,
 body TEXT NOT NULL,
 status ENUM('pending','approved','hidden') DEFAULT 'approved',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX(post_id,status), CONSTRAINT fk_comments_post FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS likes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 post_id BIGINT UNSIGNED NOT NULL,
 visitor_hash CHAR(64) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY unique_post_like(post_id,visitor_hash),
 CONSTRAINT fk_likes_post FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS conversations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 visitor_name VARCHAR(100) NOT NULL,
 access_token_hash CHAR(64) NOT NULL UNIQUE,
 access_token VARCHAR(64) NULL,
 status ENUM('open','archived','closed') DEFAULT 'open',
 last_message_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX(last_message_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS messages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 conversation_id BIGINT UNSIGNED NOT NULL,
 sender ENUM('visitor','owner') NOT NULL,
 body TEXT NOT NULL,
 seen_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX(conversation_id,id), CONSTRAINT fk_messages_conversation FOREIGN KEY(conversation_id) REFERENCES conversations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- DESNY 2.0: private AI knowledge and editorial calendar
CREATE TABLE IF NOT EXISTS ai_knowledge (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 area VARCHAR(80) NOT NULL,
 knowledge_type ENUM('established_belief','experience','expertise','ongoing_question','writing_preference','private_context') NOT NULL DEFAULT 'experience',
 content LONGTEXT NOT NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX(area,is_active), INDEX(knowledge_type,is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS editorial_calendar (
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
 INDEX(status,publish_date),
 CONSTRAINT fk_calendar_post FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
