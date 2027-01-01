CREATE TABLE IF NOT EXISTS #__jtforum_favorites (user_id INTEGER NOT NULL, topic_id INTEGER NOT NULL, post_id INTEGER NOT NULL, saved_at BIGINT NOT NULL, PRIMARY KEY(user_id,topic_id,post_id));
