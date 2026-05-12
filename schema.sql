-- splunkr baseline schema
-- Designed for MySQL 8+

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(30) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_admin TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(64) NOT NULL PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO site_settings (setting_key, setting_value)
VALUES ('public_signup_enabled', '0')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP;

CREATE TABLE IF NOT EXISTS invite_codes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code CHAR(16) NOT NULL,
    created_by INT UNSIGNED NOT NULL,
    redeemed_by INT UNSIGNED DEFAULT NULL,
    redeemed_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_invite_codes_code (code),
    KEY idx_invite_codes_created_by_created_at (created_by, created_at),
    KEY idx_invite_codes_redeemed_by (redeemed_by),
    CONSTRAINT fk_invite_codes_created_by FOREIGN KEY (created_by)
        REFERENCES users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_invite_codes_redeemed_by FOREIGN KEY (redeemed_by)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS banned_users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    reason VARCHAR(255) NOT NULL DEFAULT '',
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_banned_users_user (user_id),
    KEY idx_banned_users_created (created_at),
    CONSTRAINT fk_banned_users_user FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_banned_users_admin FOREIGN KEY (created_by)
        REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS banned_ips (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL,
    reason VARCHAR(255) NOT NULL DEFAULT '',
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_banned_ips_ip (ip_address),
    KEY idx_banned_ips_created (created_at),
    CONSTRAINT fk_banned_ips_admin FOREIGN KEY (created_by)
        REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS banned_domains (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    domain VARCHAR(253) NOT NULL,
    reason VARCHAR(255) NOT NULL DEFAULT '',
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_banned_domains_domain (domain),
    KEY idx_banned_domains_created (created_at),
    CONSTRAINT fk_banned_domains_admin FOREIGN KEY (created_by)
        REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bot_rules (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pattern VARCHAR(255) NOT NULL,
    allowed TINYINT(1) NOT NULL DEFAULT 1,
    reason VARCHAR(255) NOT NULL DEFAULT '',
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_bot_rules_pattern (pattern),
    KEY idx_bot_rules_allowed (allowed),
    CONSTRAINT fk_bot_rules_admin FOREIGN KEY (created_by)
        REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS wordfilter_rules (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    phrase VARCHAR(255) NOT NULL,
    enabled TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_wordfilter_phrase (phrase),
    KEY idx_wordfilter_enabled_phrase (enabled, phrase)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS suspicious_rules (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    phrase VARCHAR(255) NOT NULL,
    enabled TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_suspicious_phrase (phrase),
    KEY idx_suspicious_enabled_phrase (enabled, phrase)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS moderation_queue (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    queue_type ENUM('mod','suspicious') NOT NULL DEFAULT 'mod',
    status ENUM('pending','dismissed','acted') NOT NULL DEFAULT 'pending',
    item_type ENUM('submission','comment','submission_attempt','comment_attempt','vote_attempt','save_attempt') NOT NULL,
    item_id INT UNSIGNED DEFAULT NULL,
    user_id INT UNSIGNED DEFAULT NULL,
    username VARCHAR(30) DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent VARCHAR(255) DEFAULT NULL,
    reason_code VARCHAR(100) NOT NULL,
    reason_text VARCHAR(255) NOT NULL,
    content_excerpt TEXT,
    meta_json JSON DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,
    reviewed_by INT UNSIGNED DEFAULT NULL,
    CONSTRAINT fk_modqueue_reviewed_by FOREIGN KEY (reviewed_by)
        REFERENCES users(id)
        ON DELETE SET NULL,
    KEY idx_modqueue_queue_status_created (queue_type, status, created_at),
    KEY idx_modqueue_item (item_type, item_id),
    KEY idx_modqueue_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mod_actions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    action_type ENUM('ban_user','unban_user','ban_ip','unban_ip','ban_domain','unban_domain') NOT NULL,
    target_type ENUM('user','ip','domain') NOT NULL,
    target_user_id INT UNSIGNED DEFAULT NULL,
    target_username VARCHAR(30) DEFAULT NULL,
    target_ip VARCHAR(45) DEFAULT NULL,
    target_domain VARCHAR(253) DEFAULT NULL,
    reason VARCHAR(255) NOT NULL DEFAULT '',
    source ENUM('admin_page','queue_quick_action','system') NOT NULL DEFAULT 'admin_page',
    source_ref VARCHAR(100) DEFAULT NULL,
    moderator_id INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mod_actions_target_user FOREIGN KEY (target_user_id)
        REFERENCES users(id)
        ON DELETE SET NULL,
    CONSTRAINT fk_mod_actions_moderator FOREIGN KEY (moderator_id)
        REFERENCES users(id)
        ON DELETE SET NULL,
    KEY idx_mod_actions_created (created_at),
    KEY idx_mod_actions_type_created (action_type, created_at),
    KEY idx_mod_actions_target_user (target_user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS submissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    url VARCHAR(2048) NOT NULL,
    thumbnail_url VARCHAR(255) DEFAULT NULL,
    category VARCHAR(50) NOT NULL,
    votes INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    submitted_by INT UNSIGNED NOT NULL,
    CONSTRAINT fk_submissions_user FOREIGN KEY (submitted_by)
        REFERENCES users(id)
        ON DELETE CASCADE,
    KEY idx_submissions_category_votes (category, votes),
    KEY idx_submissions_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS comments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    submission_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_comments_submission FOREIGN KEY (submission_id)
        REFERENCES submissions(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_comments_user FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,
    KEY idx_comments_submission_created (submission_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS votes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    submission_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_votes_submission FOREIGN KEY (submission_id)
        REFERENCES submissions(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_votes_user FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,
    UNIQUE KEY uq_votes_submission_user (submission_id, user_id),
    KEY idx_votes_user_created (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saved_stories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    submission_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_saved_user FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_saved_submission FOREIGN KEY (submission_id)
        REFERENCES submissions(id)
        ON DELETE CASCADE,
    UNIQUE KEY uq_saved_user_submission (user_id, submission_id),
    KEY idx_saved_user_created (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
