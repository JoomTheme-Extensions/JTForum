CREATE TABLE IF NOT EXISTS #__jtforum_profiles (
    user_id INTEGER NOT NULL PRIMARY KEY,
    bio TEXT NOT NULL,
    signature TEXT NOT NULL,
    avatar TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
