-- Reconcile RC1 and maintenance-repaired installations without replacing data.
CREATE TABLE IF NOT EXISTS #__jtforum_seen (user_id INTEGER NOT NULL, topic_id INTEGER NOT NULL, seen_at BIGINT NOT NULL, PRIMARY KEY(user_id,topic_id));
CREATE TABLE IF NOT EXISTS #__jtforum_members (user_id INTEGER NOT NULL PRIMARY KEY, muted_until BIGINT NOT NULL);
