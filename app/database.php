<?php
declare(strict_types=1);

try {
    if (!is_file(DB_CONFIG_FILE)) { error_log('Ryu database configuration file is missing.'); ryuServiceError(503); }
    $dbConfig = require DB_CONFIG_FILE;
    if (!is_array($dbConfig) || empty($dbConfig['host']) || empty($dbConfig['database']) || empty($dbConfig['username']) || !array_key_exists('password', $dbConfig)) {
        error_log('Ryu database configuration is incomplete.'); ryuServiceError(503);
    }
    $dsn = 'mysql:host='.$dbConfig['host'].';port='.(int)($dbConfig['port'] ?? 3306).';dbname='.$dbConfig['database'].';charset=utf8mb4';
    $db = new PDO($dsn, (string)$dbConfig['username'], (string)$dbConfig['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
    ]);
    $db->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
    $db->exec("SET time_zone = '+00:00'");

    
    
    try {
        $currentSchemaVersion = (int)$db->query("SELECT meta_value FROM app_meta WHERE meta_key='schema_version' LIMIT 1")->fetchColumn();
    } catch (PDOException $missingMetaTable) {
        $db->exec("CREATE TABLE IF NOT EXISTS app_meta (meta_key VARCHAR(100) NOT NULL PRIMARY KEY, meta_value TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $currentSchemaVersion = 0;
    }
    if ($currentSchemaVersion < 5) {
    $schema = [
      "CREATE TABLE IF NOT EXISTS users (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, username VARCHAR(32) NOT NULL, password_hash VARCHAR(255) NOT NULL, display_name VARCHAR(100) NOT NULL, bio VARCHAR(2000) NOT NULL DEFAULT '', avatar VARCHAR(80) DEFAULT NULL, cover VARCHAR(80) DEFAULT NULL, role VARCHAR(20) NOT NULL DEFAULT 'user', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, theme VARCHAR(20) NOT NULL DEFAULT 'light', font VARCHAR(30) NOT NULL DEFAULT 'system', verified TINYINT(1) NOT NULL DEFAULT 0, banned TINYINT(1) NOT NULL DEFAULT 0, private_account TINYINT(1) NOT NULL DEFAULT 0, language VARCHAR(8) NOT NULL DEFAULT '', UNIQUE KEY uq_users_username(username), KEY idx_users_created(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
      "CREATE TABLE IF NOT EXISTS app_meta (meta_key VARCHAR(100) NOT NULL PRIMARY KEY, meta_value TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
      "CREATE TABLE IF NOT EXISTS posts (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, body TEXT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, edited_at DATETIME DEFAULT NULL, KEY idx_posts_user(user_id,id), CONSTRAINT fk_posts_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
      "CREATE TABLE IF NOT EXISTS comments (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, post_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL, parent_id BIGINT UNSIGNED DEFAULT NULL, body TEXT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY idx_comments_post(post_id,id), KEY idx_comments_parent(parent_id), CONSTRAINT fk_comments_post FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE CASCADE, CONSTRAINT fk_comments_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
      "CREATE TABLE IF NOT EXISTS likes (user_id BIGINT UNSIGNED NOT NULL, post_id BIGINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(user_id,post_id), KEY idx_likes_post(post_id), CONSTRAINT fk_likes_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, CONSTRAINT fk_likes_post FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
      "CREATE TABLE IF NOT EXISTS saved_posts (user_id BIGINT UNSIGNED NOT NULL, post_id BIGINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(user_id,post_id), KEY idx_saved_posts_user(user_id,created_at), CONSTRAINT fk_saved_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, CONSTRAINT fk_saved_post FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
      "CREATE TABLE IF NOT EXISTS post_views (post_id BIGINT UNSIGNED NOT NULL, viewer_key VARCHAR(80) NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(post_id,viewer_key), KEY idx_post_views_viewer(viewer_key), CONSTRAINT fk_views_post FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
      "CREATE TABLE IF NOT EXISTS follows (follower_id BIGINT UNSIGNED NOT NULL, followed_id BIGINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(follower_id,followed_id), KEY idx_follows_t(followed_id), CONSTRAINT fk_follows_follower FOREIGN KEY(follower_id) REFERENCES users(id) ON DELETE CASCADE, CONSTRAINT fk_follows_followed FOREIGN KEY(followed_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
      "CREATE TABLE IF NOT EXISTS notifications (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, actor_id BIGINT UNSIGNED NOT NULL, type VARCHAR(24) NOT NULL, post_id BIGINT UNSIGNED DEFAULT NULL, comment_id BIGINT UNSIGNED DEFAULT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, is_read TINYINT(1) NOT NULL DEFAULT 0, KEY idx_notifications_user(user_id,id), KEY idx_notifications_unread(user_id,is_read,id), KEY idx_notifications_actor(actor_id,id), CONSTRAINT fk_notifications_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, CONSTRAINT fk_notifications_actor FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
      "CREATE TABLE IF NOT EXISTS remember_tokens (selector CHAR(24) NOT NULL PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, token_hash CHAR(64) NOT NULL, expires_at DATETIME NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, last_used_at DATETIME DEFAULT NULL, KEY idx_remember_user(user_id), KEY idx_remember_expiry(expires_at), CONSTRAINT fk_remember_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
      "CREATE TABLE IF NOT EXISTS rate_limits (identity_hash CHAR(64) NOT NULL, window_seconds INT UNSIGNED NOT NULL, bucket_start BIGINT UNSIGNED NOT NULL, hits INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY(identity_hash,window_seconds,bucket_start), KEY idx_rate_limits_bucket(bucket_start)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
      "CREATE TABLE IF NOT EXISTS messages (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, sender_id BIGINT UNSIGNED NOT NULL, recipient_id BIGINT UNSIGNED NOT NULL, body MEDIUMTEXT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, read_at DATETIME DEFAULT NULL, hidden_for_sender TINYINT(1) NOT NULL DEFAULT 0, hidden_for_recipient TINYINT(1) NOT NULL DEFAULT 0, KEY idx_msg(sender_id,recipient_id,id), CONSTRAINT fk_messages_sender FOREIGN KEY(sender_id) REFERENCES users(id) ON DELETE CASCADE, CONSTRAINT fk_messages_recipient FOREIGN KEY(recipient_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
      "CREATE TABLE IF NOT EXISTS follow_requests (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, requester_id BIGINT UNSIGNED NOT NULL, target_id BIGINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_follow_request(requester_id,target_id), KEY idx_follow_requests_target(target_id,created_at), CONSTRAINT fk_requests_requester FOREIGN KEY(requester_id) REFERENCES users(id) ON DELETE CASCADE, CONSTRAINT fk_requests_target FOREIGN KEY(target_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
      "CREATE TABLE IF NOT EXISTS blocks (blocker_id BIGINT UNSIGNED NOT NULL, blocked_id BIGINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(blocker_id,blocked_id), KEY idx_blocks_blocked(blocked_id), CONSTRAINT fk_blocks_blocker FOREIGN KEY(blocker_id) REFERENCES users(id) ON DELETE CASCADE, CONSTRAINT fk_blocks_blocked FOREIGN KEY(blocked_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    ];
    foreach ($schema as $ddl) $db->exec($ddl);
    $columnExists = static function(string $table, string $column) use ($db): bool {
        $q=$db->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1');
        $q->execute([$table,$column]); return (bool)$q->fetchColumn();
    };
    $addColumn = static function(string $table,string $column,string $definition) use ($db,$columnExists): void {
        if (!$columnExists($table,$column)) $db->exec('ALTER TABLE `'.$table.'` ADD COLUMN `'.$column.'` '.$definition);
    };
    $addColumn('users','cover','VARCHAR(80) DEFAULT NULL');
    $addColumn('users','theme',"VARCHAR(20) NOT NULL DEFAULT 'light'");
    $addColumn('users','font',"VARCHAR(30) NOT NULL DEFAULT 'system'");
    $addColumn('users','verified','TINYINT(1) NOT NULL DEFAULT 0');
    $addColumn('users','banned','TINYINT(1) NOT NULL DEFAULT 0');
    $addColumn('users','private_account','TINYINT(1) NOT NULL DEFAULT 0');
    $addColumn('users','language',"VARCHAR(8) NOT NULL DEFAULT ''");
    $addColumn('posts','edited_at','DATETIME DEFAULT NULL');
    $addColumn('comments','parent_id','BIGINT UNSIGNED DEFAULT NULL');
    $indexExists = static function(string $table, string $index) use ($db): bool {
        $q=$db->prepare('SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=? LIMIT 1');
        $q->execute([$table,$index]); return (bool)$q->fetchColumn();
    };
    if (!$indexExists('comments','idx_comments_parent')) $db->exec('ALTER TABLE comments ADD INDEX idx_comments_parent(parent_id)');
    if (!$indexExists('comments','idx_comments_post')) $db->exec('ALTER TABLE comments ADD INDEX idx_comments_post(post_id,id)');
    $addColumn('messages','hidden_for_sender','TINYINT(1) NOT NULL DEFAULT 0');
    $addColumn('messages','hidden_for_recipient','TINYINT(1) NOT NULL DEFAULT 0');
    $db->exec("INSERT IGNORE INTO app_meta(meta_key,meta_value) VALUES('initial_admin_created',IF((SELECT COUNT(*) FROM users)>0,'1','0'))");
    $db->exec("DELETE FROM post_views WHERE viewer_key LIKE 'guest:%'");
    $db->exec("INSERT INTO app_meta(meta_key,meta_value) VALUES('schema_version','5') ON DUPLICATE KEY UPDATE meta_value=VALUES(meta_value)");
    }
    if ($currentSchemaVersion < 6) {
        $db->exec("CREATE TABLE IF NOT EXISTS admin_audit_logs (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, actor_id BIGINT UNSIGNED NOT NULL, target_id BIGINT UNSIGNED DEFAULT NULL, action VARCHAR(64) NOT NULL, details VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY idx_admin_audit_created(created_at,id), KEY idx_admin_audit_target(target_id,id), KEY idx_admin_audit_actor(actor_id,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("INSERT INTO app_meta(meta_key,meta_value) VALUES('schema_version','6') ON DUPLICATE KEY UPDATE meta_value=VALUES(meta_value)");
    }
    if ($currentSchemaVersion < 7) {
        $db->exec("CREATE TABLE IF NOT EXISTS post_drafts (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, body TEXT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, KEY idx_post_drafts_user_updated(user_id,updated_at,id), CONSTRAINT fk_post_drafts_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("INSERT INTO app_meta(meta_key,meta_value) VALUES('schema_version','7') ON DUPLICATE KEY UPDATE meta_value=VALUES(meta_value)");
    }
    if ($currentSchemaVersion < 8) {
        $hasColumn = static function(string $table, string $column) use ($db): bool {
            $q = $db->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1');
            $q->execute([$table,$column]); return (bool)$q->fetchColumn();
        };
        if (!$hasColumn('users','profile_accent')) $db->exec("ALTER TABLE users ADD COLUMN profile_accent CHAR(7) NOT NULL DEFAULT '#2196F3'");
        if (!$hasColumn('users','profile_style')) $db->exec("ALTER TABLE users ADD COLUMN profile_style VARCHAR(12) NOT NULL DEFAULT 'classic'");
        $db->exec("CREATE TABLE IF NOT EXISTS user_status (user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY, body VARCHAR(120) NOT NULL, expires_at DATETIME NOT NULL, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, KEY idx_user_status_expiry(expires_at), CONSTRAINT fk_user_status_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("CREATE TABLE IF NOT EXISTS polls (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, post_id BIGINT UNSIGNED NOT NULL UNIQUE, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY idx_polls_post(post_id), CONSTRAINT fk_polls_post FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("CREATE TABLE IF NOT EXISTS poll_options (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, poll_id BIGINT UNSIGNED NOT NULL, label VARCHAR(100) NOT NULL, position TINYINT UNSIGNED NOT NULL, UNIQUE KEY uq_poll_option_position(poll_id,position), KEY idx_poll_options_poll(poll_id,id), CONSTRAINT fk_poll_options_poll FOREIGN KEY(poll_id) REFERENCES polls(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("CREATE TABLE IF NOT EXISTS poll_votes (poll_id BIGINT UNSIGNED NOT NULL, option_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(poll_id,user_id), KEY idx_poll_votes_option(option_id), KEY idx_poll_votes_user(user_id), CONSTRAINT fk_poll_votes_poll FOREIGN KEY(poll_id) REFERENCES polls(id) ON DELETE CASCADE, CONSTRAINT fk_poll_votes_option FOREIGN KEY(option_id) REFERENCES poll_options(id) ON DELETE CASCADE, CONSTRAINT fk_poll_votes_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("CREATE TABLE IF NOT EXISTS ryux_series (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, title VARCHAR(120) NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY idx_ryux_series_user(user_id,id), CONSTRAINT fk_ryux_series_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("CREATE TABLE IF NOT EXISTS ryux_series_items (series_id BIGINT UNSIGNED NOT NULL, post_id BIGINT UNSIGNED NOT NULL UNIQUE, position TINYINT UNSIGNED NOT NULL, PRIMARY KEY(series_id,position), KEY idx_ryux_series_item_post(post_id), CONSTRAINT fk_ryux_series_items_series FOREIGN KEY(series_id) REFERENCES ryux_series(id) ON DELETE CASCADE, CONSTRAINT fk_ryux_series_items_post FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("CREATE TABLE IF NOT EXISTS user_activity (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, activity_type VARCHAR(24) NOT NULL, target_id BIGINT UNSIGNED DEFAULT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY idx_user_activity_user(user_id,id), KEY idx_user_activity_target(activity_type,target_id), CONSTRAINT fk_user_activity_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("INSERT INTO app_meta(meta_key,meta_value) VALUES('schema_version','8') ON DUPLICATE KEY UPDATE meta_value=VALUES(meta_value)");
    }
    if ($currentSchemaVersion < 9) {
        $db->exec("CREATE TABLE IF NOT EXISTS account_links (account_id BIGINT UNSIGNED NOT NULL PRIMARY KEY, linked_account_id BIGINT UNSIGNED NOT NULL UNIQUE, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, CONSTRAINT fk_account_links_account FOREIGN KEY(account_id) REFERENCES users(id) ON DELETE CASCADE, CONSTRAINT fk_account_links_target FOREIGN KEY(linked_account_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("INSERT INTO app_meta(meta_key,meta_value) VALUES('schema_version','9') ON DUPLICATE KEY UPDATE meta_value=VALUES(meta_value)");
    }
    if ($currentSchemaVersion < 10) {
        
        
        $db->exec("INSERT INTO app_meta(meta_key,meta_value) VALUES('schema_version','10') ON DUPLICATE KEY UPDATE meta_value=VALUES(meta_value)");
    }
    if ($currentSchemaVersion < 11) {
        
        
        $db->exec("CREATE TABLE IF NOT EXISTS account_links_v2 (user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY, linked_user_id BIGINT UNSIGNED NOT NULL UNIQUE, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, CONSTRAINT fk_account_links_v2_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, CONSTRAINT fk_account_links_v2_linked FOREIGN KEY(linked_user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $legacyPairs = $db->query('SELECT account_id,linked_account_id FROM account_links WHERE account_id<>linked_account_id ORDER BY account_id,linked_account_id')->fetchAll(PDO::FETCH_ASSOC);
        $occupancy = $db->prepare('SELECT user_id FROM account_links_v2 WHERE user_id IN (?,?) OR linked_user_id IN (?,?) LIMIT 1 FOR UPDATE');
        $insertPair = $db->prepare('INSERT INTO account_links_v2(user_id,linked_user_id) VALUES(?,?)');
        foreach ($legacyPairs as $legacyPair) {
            $a = (int)$legacyPair['account_id']; $b = (int)$legacyPair['linked_account_id'];
            if ($a < 1 || $b < 1 || $a === $b) continue;
            try {
                $db->beginTransaction();
                $occupancy->execute([$a,$b,$a,$b]);
                if (!$occupancy->fetchColumn()) {
                    $insertPair->execute([$a,$b]);
                    $insertPair->execute([$b,$a]);
                }
                $db->commit();
            } catch (Throwable $pairMigrationError) {
                if ($db->inTransaction()) $db->rollBack();
                error_log('Ryu account pair migration skipped a conflicting legacy pair: '.$pairMigrationError->getMessage());
            }
        }
        $db->exec("INSERT INTO app_meta(meta_key,meta_value) VALUES('schema_version','11') ON DUPLICATE KEY UPDATE meta_value=VALUES(meta_value)");
    }
    if ($currentSchemaVersion < 12) {
        $hasSystemAccount = $db->prepare("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='system_account' LIMIT 1");
        $hasSystemAccount->execute();
        if (!$hasSystemAccount->fetchColumn()) {
            $db->exec("ALTER TABLE users ADD COLUMN system_account TINYINT(1) NOT NULL DEFAULT 0 AFTER verified");
        }
        $db->exec("INSERT INTO app_meta(meta_key,meta_value) VALUES('schema_version','12') ON DUPLICATE KEY UPDATE meta_value=VALUES(meta_value)");
    }
    if ($currentSchemaVersion < 13) {
        $hasColumn13 = static function(string $table, string $column) use ($db): bool {
            $q = $db->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1');
            $q->execute([$table,$column]); return (bool)$q->fetchColumn();
        };
        $hasIndex13 = static function(string $table, string $index) use ($db): bool {
            $q = $db->prepare('SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=? LIMIT 1');
            $q->execute([$table,$index]); return (bool)$q->fetchColumn();
        };
        if (!$hasColumn13('messages','encryption_version')) $db->exec('ALTER TABLE messages ADD COLUMN encryption_version TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER body');
        if (!$hasColumn13('messages','reply_to_id')) $db->exec('ALTER TABLE messages ADD COLUMN reply_to_id BIGINT UNSIGNED DEFAULT NULL AFTER encryption_version');
        if (!$hasIndex13('messages','idx_messages_reply')) $db->exec('ALTER TABLE messages ADD INDEX idx_messages_reply(reply_to_id)');
        if (!$hasIndex13('messages','idx_messages_recipient_id')) $db->exec('ALTER TABLE messages ADD INDEX idx_messages_recipient_id(recipient_id,id,read_at)');
        $db->exec("CREATE TABLE IF NOT EXISTS message_chat_keys (user_low BIGINT UNSIGNED NOT NULL, user_high BIGINT UNSIGNED NOT NULL, wrapped_key VARBINARY(160) NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, rotated_at DATETIME DEFAULT NULL, PRIMARY KEY(user_low,user_high), CONSTRAINT fk_chat_key_low FOREIGN KEY(user_low) REFERENCES users(id) ON DELETE CASCADE, CONSTRAINT fk_chat_key_high FOREIGN KEY(user_high) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("INSERT INTO app_meta(meta_key,meta_value) VALUES('schema_version','13') ON DUPLICATE KEY UPDATE meta_value=VALUES(meta_value)");
    }
    if ($currentSchemaVersion < 14) {
        $db->exec("CREATE TABLE IF NOT EXISTS user_reports (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, reporter_id BIGINT UNSIGNED NOT NULL, target_user_id BIGINT UNSIGNED NOT NULL, reason VARCHAR(24) NOT NULL, details VARCHAR(500) DEFAULT NULL, status VARCHAR(16) NOT NULL DEFAULT 'pending', reviewed_by BIGINT UNSIGNED DEFAULT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, reviewed_at DATETIME DEFAULT NULL, KEY idx_user_reports_queue(status,created_at,id), KEY idx_user_reports_target(target_user_id,status,id), KEY idx_user_reports_reporter(reporter_id,created_at), KEY idx_user_reports_duplicate(reporter_id,target_user_id,status), CONSTRAINT fk_user_reports_reporter FOREIGN KEY(reporter_id) REFERENCES users(id) ON DELETE CASCADE, CONSTRAINT fk_user_reports_target FOREIGN KEY(target_user_id) REFERENCES users(id) ON DELETE CASCADE, CONSTRAINT fk_user_reports_reviewer FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        
        $db->exec("UPDATE users SET private_account=0 WHERE role='admin' AND private_account<>0");
        $db->exec("INSERT IGNORE INTO follows(follower_id,followed_id) SELECT fr.requester_id,fr.target_id FROM follow_requests fr JOIN users target ON target.id=fr.target_id JOIN users requester ON requester.id=fr.requester_id WHERE target.role='admin' AND requester.banned=0 AND NOT EXISTS (SELECT 1 FROM blocks b WHERE (b.blocker_id=fr.requester_id AND b.blocked_id=fr.target_id) OR (b.blocker_id=fr.target_id AND b.blocked_id=fr.requester_id))");
        $db->exec("DELETE n FROM notifications n JOIN users target ON target.id=n.user_id WHERE target.role='admin' AND n.type='follow_request'");
        $db->exec("DELETE fr FROM follow_requests fr JOIN users target ON target.id=fr.target_id WHERE target.role='admin'");
        $db->exec("INSERT INTO app_meta(meta_key,meta_value) VALUES('schema_version','14') ON DUPLICATE KEY UPDATE meta_value=VALUES(meta_value)");
    }
    if ($currentSchemaVersion < 15) {
        $hasPushEnabled = $db->prepare("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='push_enabled' LIMIT 1");
        $hasPushEnabled->execute();
        if (!$hasPushEnabled->fetchColumn()) $db->exec("ALTER TABLE users ADD COLUMN push_enabled TINYINT(1) NOT NULL DEFAULT 1 AFTER language");
        $db->exec("CREATE TABLE IF NOT EXISTS push_subscriptions (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, endpoint_hash CHAR(64) NOT NULL, endpoint TEXT NOT NULL, p256dh VARCHAR(128) NOT NULL, auth VARCHAR(64) NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, UNIQUE KEY uq_push_endpoint(endpoint_hash), KEY idx_push_subscriptions_user(user_id,updated_at,id), CONSTRAINT fk_push_subscriptions_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("CREATE TABLE IF NOT EXISTS push_notification_mutes (user_id BIGINT UNSIGNED NOT NULL, muted_user_id BIGINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(user_id,muted_user_id), KEY idx_push_mutes_target(muted_user_id), CONSTRAINT fk_push_mutes_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, CONSTRAINT fk_push_mutes_muted FOREIGN KEY(muted_user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("CREATE TABLE IF NOT EXISTS push_delivery_queue (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, notification_id BIGINT UNSIGNED NOT NULL, subscription_id BIGINT UNSIGNED NOT NULL, attempts TINYINT UNSIGNED NOT NULL DEFAULT 0, available_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, locked_until DATETIME DEFAULT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_push_delivery(notification_id,subscription_id), KEY idx_push_delivery_ready(available_at,locked_until,id), CONSTRAINT fk_push_delivery_notification FOREIGN KEY(notification_id) REFERENCES notifications(id) ON DELETE CASCADE, CONSTRAINT fk_push_delivery_subscription FOREIGN KEY(subscription_id) REFERENCES push_subscriptions(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("INSERT INTO app_meta(meta_key,meta_value) VALUES('schema_version','15') ON DUPLICATE KEY UPDATE meta_value=VALUES(meta_value)");
    }
    if ($currentSchemaVersion < 16) {
        $hasColumn16 = static function(string $table, string $column) use ($db): bool {
            $q=$db->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1');
            $q->execute([$table,$column]); return (bool)$q->fetchColumn();
        };
        if (!$hasColumn16('polls','quiz_mode')) $db->exec('ALTER TABLE polls ADD COLUMN quiz_mode TINYINT(1) NOT NULL DEFAULT 0 AFTER post_id');
        if (!$hasColumn16('polls','correct_option_id')) $db->exec('ALTER TABLE polls ADD COLUMN correct_option_id BIGINT UNSIGNED DEFAULT NULL AFTER quiz_mode');
        $db->exec("CREATE TABLE IF NOT EXISTS comment_likes (comment_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(comment_id,user_id), KEY idx_comment_likes_user(user_id,comment_id), CONSTRAINT fk_comment_likes_comment FOREIGN KEY(comment_id) REFERENCES comments(id) ON DELETE CASCADE, CONSTRAINT fk_comment_likes_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("INSERT INTO app_meta(meta_key,meta_value) VALUES('schema_version','16') ON DUPLICATE KEY UPDATE meta_value=VALUES(meta_value)");
    }
} catch (Throwable $e) {
    error_log('DB init: '.$e->getMessage());
    ryuServiceError(503);
}

