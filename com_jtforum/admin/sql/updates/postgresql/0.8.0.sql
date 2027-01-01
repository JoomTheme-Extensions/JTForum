CREATE TABLE IF NOT EXISTS #__jtforum_audit (
    id serial PRIMARY KEY,
    topic_id integer NOT NULL,
    target_id integer NOT NULL,
    user_id integer NOT NULL,
    operation varchar(32) NOT NULL,
    created timestamp without time zone NOT NULL
);

CREATE TABLE IF NOT EXISTS #__jtforum_queue (
    id serial PRIMARY KEY,
    topic_id integer NOT NULL,
    post_id integer NOT NULL,
    user_id integer NOT NULL,
    attempts integer NOT NULL DEFAULT 0,
    next_try timestamp without time zone NOT NULL,
    UNIQUE (topic_id, post_id, user_id),
    FOREIGN KEY (topic_id) REFERENCES #__jtforum_topics (id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS #__jtforum_cleanup (
    storage_key varchar(64) PRIMARY KEY
);

CREATE TABLE IF NOT EXISTS #__jtforum_limits (
    user_id integer PRIMARY KEY,
    window_start bigint NOT NULL,
    actions integer NOT NULL
);
INSERT INTO #__jtforum_limits (user_id, window_start, actions) VALUES (0, 0, 0) ON CONFLICT (user_id) DO NOTHING;
