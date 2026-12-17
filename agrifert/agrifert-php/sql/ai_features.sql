-- ----------------------------------------------------------------------
-- Agrifert 2.0 — AI feature schema (ADDITIVE ONLY)
--
-- Run through setup.php (automatic) or import manually:
--   mysql -u root -p agrifert < sql/ai_features.sql
--
-- Nothing here drops, renames or rewrites an existing table. The only
-- change to an existing table is one new column on `users` (role), which
-- defaults to 'customer' for every existing row.
-- ----------------------------------------------------------------------

-- Chatbot conversation log. Rows belong either to a signed-in user
-- (user_id) or to an anonymous PHP session (session_id).
CREATE TABLE IF NOT EXISTS ai_chat_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED DEFAULT NULL,
  session_id VARCHAR(64) NOT NULL DEFAULT '',
  role VARCHAR(10) NOT NULL,
  lang VARCHAR(2) NOT NULL DEFAULT 'en',
  provider VARCHAR(32) NOT NULL DEFAULT 'local',
  message TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id),
  KEY idx_chat_user (user_id, id),
  KEY idx_chat_session (session_id, id),
  CONSTRAINT fk_chat_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Thumbs up / down and comments on either AI feature.
CREATE TABLE IF NOT EXISTS ai_feedback (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED DEFAULT NULL,
  session_id VARCHAR(64) NOT NULL DEFAULT '',
  feature_type VARCHAR(20) NOT NULL,
  related_id BIGINT UNSIGNED DEFAULT NULL,
  rating TINYINT NOT NULL DEFAULT 0,
  feedback TEXT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id),
  KEY idx_fb_user (user_id),
  KEY idx_fb_feature (feature_type, created_at),
  CONSTRAINT fk_fb_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Role column for the admin area. Existing rows become 'customer'.
-- MariaDB 10.4+ / MySQL 8.0.19+ support IF NOT EXISTS here.
ALTER TABLE users ADD COLUMN IF NOT EXISTS role VARCHAR(20) NOT NULL DEFAULT 'customer';
