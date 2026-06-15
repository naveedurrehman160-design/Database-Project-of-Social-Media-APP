-- ============================================================
-- EXAM SUBMISSION (MYSQL ONLY) - Subconscious Social
-- ============================================================
-- NOTE:
-- - This file is intentionally **SQL only** (no PHP/HTML here).
-- - It contains the database schema + important DB concepts,
--   plus sample queries for viva/exam demonstration.
-- - Everything is MySQL 8.0+ compatible.
--
-- PROJECT (brief, in comments):
-- - A mini social network where users can register/login, create posts,
--   like/comment/share, follow other users, and manage profile details.
-- - PHP connects to MySQL using PDO prepared statements (SQL injection safe).
--
-- ============================================================
-- 1) CREATE DATABASE
-- ============================================================
DROP DATABASE IF EXISTS subconscious_social;
CREATE DATABASE subconscious_social
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE subconscious_social;

-- ============================================================
-- 2) TABLES (WITH CONSTRAINTS)
-- ============================================================

-- ------------------------------------------------------------
-- users: stores user account/profile information
-- ------------------------------------------------------------
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    firstname VARCHAR(50) NOT NULL,
    lastname VARCHAR(50) NOT NULL,
    username VARCHAR(30) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    bio TEXT,
    location VARCHAR(100),
    avatar_url VARCHAR(255) DEFAULT 'https://i.pravatar.cc/120?u=default',
    cover_url VARCHAR(255) DEFAULT 'https://picsum.photos/1200/300?random=cover',
    is_verified BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    profile_color VARCHAR(10) DEFAULT '#6366f1',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- posts: stores posts; uses SOFT DELETE via is_deleted
-- ------------------------------------------------------------
CREATE TABLE posts (
    post_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    content TEXT NOT NULL,
    image_url VARCHAR(255),
    likes_count INT DEFAULT 0,
    comments_count INT DEFAULT 0,
    shares_count INT DEFAULT 0,
    is_deleted BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at),
    INDEX idx_is_deleted (is_deleted)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- follows: follower/following relationship (many-to-many)
-- ------------------------------------------------------------
CREATE TABLE follows (
    follow_id INT AUTO_INCREMENT PRIMARY KEY,
    follower_id INT NOT NULL,
    following_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (follower_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (following_id) REFERENCES users(user_id) ON DELETE CASCADE,
    UNIQUE KEY unique_follow (follower_id, following_id),
    INDEX idx_follower_id (follower_id),
    INDEX idx_following_id (following_id),
    CONSTRAINT check_self_follow CHECK (follower_id != following_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- likes: who liked which post
-- ------------------------------------------------------------
CREATE TABLE likes (
    like_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    post_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(post_id) ON DELETE CASCADE,
    UNIQUE KEY unique_like (user_id, post_id),
    INDEX idx_user_id (user_id),
    INDEX idx_post_id (post_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- comments: comments on posts (soft delete supported)
-- ------------------------------------------------------------
CREATE TABLE comments (
    comment_id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    content TEXT NOT NULL,
    is_deleted BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(post_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_post_id (post_id),
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- shares: reposts/shares of posts
-- ------------------------------------------------------------
CREATE TABLE shares (
    share_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    post_id INT NOT NULL,
    share_comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(post_id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_post_id (post_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- notifications: activity notifications
-- ------------------------------------------------------------
CREATE TABLE notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    actor_id INT NOT NULL,
    type ENUM('like', 'comment', 'follow', 'share', 'mention') NOT NULL,
    post_id INT NULL,
    comment_id INT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (actor_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(post_id) ON DELETE CASCADE,
    FOREIGN KEY (comment_id) REFERENCES comments(comment_id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- hashtags + post_hashtags: normalization (many-to-many)
-- ------------------------------------------------------------
CREATE TABLE hashtags (
    hashtag_id INT AUTO_INCREMENT PRIMARY KEY,
    tag VARCHAR(50) NOT NULL UNIQUE,
    usage_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tag (tag),
    INDEX idx_usage_count (usage_count)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE post_hashtags (
    post_id INT NOT NULL,
    hashtag_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (post_id, hashtag_id),
    FOREIGN KEY (post_id) REFERENCES posts(post_id) ON DELETE CASCADE,
    FOREIGN KEY (hashtag_id) REFERENCES hashtags(hashtag_id) ON DELETE CASCADE,
    INDEX idx_post_id (post_id),
    INDEX idx_hashtag_id (hashtag_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- messages: direct messages
-- ------------------------------------------------------------
CREATE TABLE messages (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    content TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    is_deleted_by_sender BOOLEAN DEFAULT FALSE,
    is_deleted_by_receiver BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_sender_id (sender_id),
    INDEX idx_receiver_id (receiver_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- sessions: session table (optional, for tracking)
-- ------------------------------------------------------------
CREATE TABLE sessions (
    session_id VARCHAR(128) PRIMARY KEY,
    user_id INT NOT NULL,
    ip_address VARCHAR(45),
    user_agent VARCHAR(255),
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_last_activity (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- password_resets: forgot password (token-based)
-- ------------------------------------------------------------
CREATE TABLE password_resets (
    reset_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    UNIQUE KEY unique_token_hash (token_hash),
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at),
    INDEX idx_used_at (used_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3) VIEWS (READ-ONLY DERIVED DATA)
-- ============================================================

-- user_stats: aggregated counts per user
CREATE VIEW user_stats AS
SELECT
    u.user_id,
    u.username,
    u.firstname,
    u.lastname,
    COUNT(DISTINCT p.post_id) AS posts_count,
    COUNT(DISTINCT f1.follow_id) AS followers_count,
    COUNT(DISTINCT f2.follow_id) AS following_count
FROM users u
LEFT JOIN posts p ON u.user_id = p.user_id AND p.is_deleted = FALSE
LEFT JOIN follows f1 ON u.user_id = f1.following_id
LEFT JOIN follows f2 ON u.user_id = f2.follower_id
GROUP BY u.user_id, u.username, u.firstname, u.lastname;

-- trending_hashtags: posts in last 7 days (example)
CREATE VIEW trending_hashtags AS
SELECT
    h.hashtag_id,
    h.tag,
    h.usage_count,
    COUNT(DISTINCT ph.post_id) AS recent_posts_count
FROM hashtags h
LEFT JOIN post_hashtags ph ON h.hashtag_id = ph.hashtag_id
LEFT JOIN posts p ON ph.post_id = p.post_id
    AND p.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    AND p.is_deleted = FALSE
GROUP BY h.hashtag_id, h.tag, h.usage_count
ORDER BY recent_posts_count DESC, h.usage_count DESC
LIMIT 10;

-- ============================================================
-- 4) STORED PROCEDURES (TRANSACTIONS)
-- ============================================================
DELIMITER $$

CREATE PROCEDURE follow_user(IN p_follower_id INT, IN p_following_id INT)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error creating follow relationship';
    END;

    START TRANSACTION;

    INSERT INTO follows (follower_id, following_id)
    VALUES (p_follower_id, p_following_id)
    ON DUPLICATE KEY UPDATE created_at = created_at;

    INSERT INTO notifications (user_id, actor_id, type)
    VALUES (p_following_id, p_follower_id, 'follow');

    COMMIT;
END$$

CREATE PROCEDURE unfollow_user(IN p_follower_id INT, IN p_following_id INT)
BEGIN
    DELETE FROM follows
    WHERE follower_id = p_follower_id AND following_id = p_following_id;
END$$

CREATE PROCEDURE like_post(IN p_user_id INT, IN p_post_id INT)
BEGIN
    DECLARE v_post_owner_id INT;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error liking post';
    END;

    START TRANSACTION;

    SELECT user_id INTO v_post_owner_id FROM posts WHERE post_id = p_post_id;

    INSERT INTO likes (user_id, post_id)
    VALUES (p_user_id, p_post_id)
    ON DUPLICATE KEY UPDATE created_at = created_at;

    UPDATE posts SET likes_count = likes_count + 1 WHERE post_id = p_post_id;

    IF v_post_owner_id != p_user_id THEN
        INSERT INTO notifications (user_id, actor_id, type, post_id)
        VALUES (v_post_owner_id, p_user_id, 'like', p_post_id);
    END IF;

    COMMIT;
END$$

DELIMITER ;

-- ============================================================
-- 5) TRIGGERS
-- ============================================================
DELIMITER $$
CREATE TRIGGER after_comment_insert
AFTER INSERT ON comments
FOR EACH ROW
BEGIN
    UPDATE posts
    SET comments_count = comments_count + 1
    WHERE post_id = NEW.post_id;

    INSERT INTO notifications (user_id, actor_id, type, post_id, comment_id)
    SELECT p.user_id, NEW.user_id, 'comment', NEW.post_id, NEW.comment_id
    FROM posts p
    WHERE p.post_id = NEW.post_id AND p.user_id != NEW.user_id;
END$$
DELIMITER ;

DELIMITER $$
CREATE TRIGGER after_share_insert
AFTER INSERT ON shares
FOR EACH ROW
BEGIN
    UPDATE posts
    SET shares_count = shares_count + 1
    WHERE post_id = NEW.post_id;

    INSERT INTO notifications (user_id, actor_id, type, post_id)
    SELECT p.user_id, NEW.user_id, 'share', NEW.post_id
    FROM posts p
    WHERE p.post_id = NEW.post_id AND p.user_id != NEW.user_id;
END$$
DELIMITER ;

-- ============================================================
-- 6) INDEXES (PERFORMANCE)
-- ============================================================
CREATE INDEX idx_posts_user_created ON posts(user_id, created_at DESC);
CREATE INDEX idx_follows_follower_created ON follows(follower_id, created_at DESC);
CREATE INDEX idx_follows_following_created ON follows(following_id, created_at DESC);
CREATE INDEX idx_likes_post_created ON likes(post_id, created_at DESC);
CREATE INDEX idx_comments_post_created ON comments(post_id, created_at DESC);

-- ============================================================
-- 7) EXAM / VIVA SAMPLE QUERIES (JOINS, GROUP BY, UNION)
-- ============================================================

-- INNER JOIN example: posts + author
-- SELECT p.post_id, u.username, p.content, p.created_at
-- FROM posts p
-- JOIN users u ON u.user_id = p.user_id
-- WHERE p.is_deleted = FALSE
-- ORDER BY p.created_at DESC;

-- LEFT JOIN + GROUP BY example: all users with post counts
-- SELECT u.username, COUNT(p.post_id) AS posts_count
-- FROM users u
-- LEFT JOIN posts p ON p.user_id = u.user_id AND p.is_deleted = FALSE
-- GROUP BY u.user_id, u.username
-- ORDER BY posts_count DESC;

-- SELF JOIN example: follower -> following usernames
-- SELECT follower.username AS follower, following.username AS following
-- FROM follows f
-- JOIN users follower ON follower.user_id = f.follower_id
-- JOIN users following ON following.user_id = f.following_id;

-- UNION ALL example: unify searchable labels
-- SELECT username AS label, 'user' AS type FROM users
-- UNION ALL
-- SELECT CONCAT('#', tag) AS label, 'hashtag' AS type FROM hashtags;

-- ============================================================
-- END OF EXAM SUBMISSION FILE
-- ============================================================


