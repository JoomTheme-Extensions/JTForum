CREATE TABLE IF NOT EXISTS `#__jtforum_topics` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `catid` int NOT NULL,
    `user_id` int unsigned NOT NULL,
    `title` varchar(180) NOT NULL,
    `alias` varchar(191) NULL,
    `body` text NOT NULL,
    `support_details` text NULL,
    `body_format` tinyint NOT NULL DEFAULT 0,
    `created` datetime NOT NULL,
    `state` tinyint NOT NULL DEFAULT 1,
    `locked` tinyint NOT NULL DEFAULT 0,
    `pinned` tinyint NOT NULL DEFAULT 0,
    `accepted_post_id` int unsigned NOT NULL DEFAULT 0,
    `view_count` bigint NOT NULL DEFAULT 0,
    KEY `idx_jtf_topics_author` (`user_id`, `state`, `created`, `id`),
    PRIMARY KEY (`id`),
    UNIQUE KEY `#__jtforum_topic_alias` (`catid`, `alias`),
    KEY `idx_category_state_id` (`catid`, `state`, `id`),
    FOREIGN KEY (catid) REFERENCES #__categories (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__jtforum_posts` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `topic_id` int unsigned NOT NULL,
    `user_id` int unsigned NOT NULL,
    `body` text NOT NULL,
    `body_format` tinyint NOT NULL DEFAULT 0,
    `created` datetime NOT NULL,
    `state` tinyint NOT NULL DEFAULT 1,
    KEY `idx_jtf_posts_author` (`user_id`, `state`, `created`, `id`),
    PRIMARY KEY (`id`),
    KEY `idx_topic_state_id` (`topic_id`, `state`, `id`),
    FOREIGN KEY (`topic_id`) REFERENCES `#__jtforum_topics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__jtforum_likes` (
    `topic_id` int unsigned NOT NULL,
    `post_id` int unsigned NOT NULL DEFAULT 0,
    `user_id` int unsigned NOT NULL,
    PRIMARY KEY (`topic_id`, `post_id`, `user_id`),
    KEY `idx_user_id` (`user_id`),
    FOREIGN KEY (`topic_id`) REFERENCES `#__jtforum_topics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__jtforum_subscriptions` (
    `user_id` int unsigned NOT NULL,
    `target_type` varchar(8) NOT NULL,
    `target_id` int unsigned NOT NULL,
    `notify` tinyint NOT NULL DEFAULT 0,
    PRIMARY KEY (`user_id`, `target_type`, `target_id`),
    KEY `idx_jtforum_notify` (`target_type`, `target_id`, `notify`, `user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__jtforum_reports` (
    `topic_id` int unsigned NOT NULL,
    `post_id` int unsigned NOT NULL DEFAULT 0,
    `user_id` int unsigned NOT NULL,
    `reason` varchar(16) NOT NULL,
    `created` datetime NOT NULL,
    `state` tinyint NOT NULL DEFAULT 0,
    PRIMARY KEY (`topic_id`, `post_id`, `user_id`),
    FOREIGN KEY (`topic_id`) REFERENCES `#__jtforum_topics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__jtforum_topic_tags` (
    `topic_id` int unsigned NOT NULL,
    `tag_id` int unsigned NOT NULL,
    PRIMARY KEY (`topic_id`, `tag_id`),
    KEY `idx_tag_id` (`tag_id`),
    FOREIGN KEY (`topic_id`) REFERENCES `#__jtforum_topics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__jtforum_attachments` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `topic_id` int unsigned NOT NULL,
    `post_id` int unsigned NOT NULL DEFAULT 0,
    `name` varchar(180) NOT NULL,
    `mime` varchar(64) NOT NULL,
    `size_bytes` int unsigned NOT NULL,
    `digest` varchar(64) NOT NULL,
    `storage_key` varchar(64) NOT NULL DEFAULT '',
    `payload` mediumtext NOT NULL,
    `created` datetime NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_message` (`topic_id`, `post_id`),
    FOREIGN KEY (`topic_id`) REFERENCES `#__jtforum_topics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS #__jtforum_audit (
    id int unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
    topic_id int unsigned NOT NULL,
    target_id int unsigned NOT NULL,
    user_id int unsigned NOT NULL,
    operation varchar(32) NOT NULL,
    created datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS #__jtforum_queue (
    id int unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
    topic_id int unsigned NOT NULL,
    post_id int unsigned NOT NULL,
    user_id int unsigned NOT NULL,
    attempts integer NOT NULL DEFAULT 0,
    next_try datetime NOT NULL,
    KEY idx_jtforum_due (next_try, id),
    UNIQUE (topic_id, post_id, user_id),
    FOREIGN KEY (topic_id) REFERENCES #__jtforum_topics (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS #__jtforum_cleanup (
    storage_key varchar(64) PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS #__jtforum_limits (
    user_id int unsigned PRIMARY KEY,
    window_start bigint NOT NULL,
    actions integer NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO #__jtforum_limits (user_id, window_start, actions) SELECT 0, 0, 0 WHERE NOT EXISTS (SELECT 1 FROM #__jtforum_limits WHERE user_id = 0);
INSERT INTO #__mail_templates (template_id, extension, language, subject, body, htmlbody, attachments, params)
SELECT 'com_jtforum.notification', 'com_jtforum', '', 'COM_JTFORUM_MAIL_SUBJECT', 'COM_JTFORUM_MAIL_BODY', '', '', '{"tags":[]}'
WHERE NOT EXISTS (SELECT 1 FROM #__mail_templates WHERE template_id = 'com_jtforum.notification' AND language = '');
INSERT INTO #__content_types (type_title, type_alias, `table`, rules, field_mappings, router, content_history_options)
SELECT 'JT Forum', 'com_jtforum.forum', '{}', '', '{"common":{"core_content_item_id":"id","core_title":"title","core_state":"state"}}', '', ''
WHERE NOT EXISTS (SELECT 1 FROM #__content_types WHERE type_alias = 'com_jtforum.forum');

CREATE TABLE IF NOT EXISTS #__jtforum_profiles (
    user_id INTEGER NOT NULL PRIMARY KEY,
    bio TEXT NOT NULL,
    signature TEXT NOT NULL,
    avatar TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS #__jtforum_seen (user_id INTEGER NOT NULL, topic_id INTEGER NOT NULL, seen_at BIGINT NOT NULL, PRIMARY KEY(user_id,topic_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS #__jtforum_members (user_id INTEGER NOT NULL PRIMARY KEY, muted_until BIGINT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS #__jtforum_prefs (user_id INTEGER PRIMARY KEY, visible SMALLINT NOT NULL DEFAULT 0, accept_pm SMALLINT NOT NULL DEFAULT 1, bell SMALLINT NOT NULL DEFAULT 1) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS #__jtforum_blocks (user_id INTEGER NOT NULL, peer INTEGER NOT NULL, PRIMARY KEY(user_id,peer)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS #__jtforum_messages (id BIGINT AUTO_INCREMENT PRIMARY KEY, user_id INTEGER NOT NULL, peer INTEGER NOT NULL, body TEXT NOT NULL, sent_at BIGINT NOT NULL, opened SMALLINT NOT NULL DEFAULT 0, KEY idx_jtf_inbox (peer,opened,id), KEY idx_jtf_outbox (user_id,sent_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS #__jtforum_signals (user_id INTEGER NOT NULL, actor INTEGER NOT NULL, topic_id INTEGER NOT NULL, post_id INTEGER NOT NULL, kind VARCHAR(12) NOT NULL, sent_at BIGINT NOT NULL, PRIMARY KEY(user_id,topic_id,post_id,kind,actor), KEY idx_jtf_alerts (user_id,sent_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS #__jtforum_favorites (user_id INTEGER NOT NULL, topic_id INTEGER NOT NULL, post_id INTEGER NOT NULL, saved_at BIGINT NOT NULL, PRIMARY KEY(user_id,topic_id,post_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
