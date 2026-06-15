-- ==========================================
-- Subconscious Social Database Schema
-- Database Management System: MySQL 8.0+
-- ==========================================

-- Create Database
DROP DATABASE IF EXISTS subconscious_social;
CREATE DATABASE subconscious_social CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE subconscious_social;

-- ==========================================
-- Table: users
-- Stores user account information
-- ==========================================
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

-- ==========================================
-- Table: posts
-- Stores user posts/updates
-- ==========================================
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

-- ==========================================
-- Table: follows
-- Stores follower/following relationships
-- ==========================================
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
    
    -- Prevent users from following themselves
    CONSTRAINT check_self_follow CHECK (follower_id != following_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- Table: likes
-- Stores post likes
-- ==========================================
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

-- ==========================================
-- Table: comments
-- Stores post comments
-- ==========================================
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

-- ==========================================
-- Table: shares
-- Stores post shares/reposts
-- ==========================================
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

-- ==========================================
-- Table: notifications
-- Stores user notifications
-- ==========================================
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

-- ==========================================
-- Table: hashtags
-- Stores hashtags
-- ==========================================
CREATE TABLE hashtags (
    hashtag_id INT AUTO_INCREMENT PRIMARY KEY,
    tag VARCHAR(50) NOT NULL UNIQUE,
    usage_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_tag (tag),
    INDEX idx_usage_count (usage_count)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- Table: post_hashtags
-- Maps posts to hashtags (many-to-many)
-- ==========================================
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

-- ==========================================
-- Table: messages
-- Stores direct messages between users
-- ==========================================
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

-- ==========================================
-- Table: sessions
-- Stores user session data for authentication
-- ==========================================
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

-- ==========================================
-- Table: password_resets
-- Stores password reset tokens (simple "forgot password" flow)
-- NOTE: In a real app you'd email the token link; this project shows it on-screen.
-- ==========================================
CREATE TABLE password_resets (
    reset_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL, -- SHA-256 hash of the raw token (never store raw tokens)
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    UNIQUE KEY unique_token_hash (token_hash),
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at),
    INDEX idx_used_at (used_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- Views for Common Queries
-- ==========================================

-- View: user_stats
-- Provides follower/following/post counts for each user
CREATE VIEW user_stats AS
SELECT 
    u.user_id,
    u.username,
    u.firstname,
    u.lastname,
    COUNT(DISTINCT p.post_id) as posts_count,
    COUNT(DISTINCT f1.follow_id) as followers_count,
    COUNT(DISTINCT f2.follow_id) as following_count
FROM users u
LEFT JOIN posts p ON u.user_id = p.user_id AND p.is_deleted = FALSE
LEFT JOIN follows f1 ON u.user_id = f1.following_id
LEFT JOIN follows f2 ON u.user_id = f2.follower_id
GROUP BY u.user_id, u.username, u.firstname, u.lastname;

-- View: trending_hashtags
-- Shows trending hashtags
CREATE VIEW trending_hashtags AS
SELECT 
    h.hashtag_id,
    h.tag,
    h.usage_count,
    COUNT(DISTINCT ph.post_id) as recent_posts_count
FROM hashtags h
LEFT JOIN post_hashtags ph ON h.hashtag_id = ph.hashtag_id
LEFT JOIN posts p ON ph.post_id = p.post_id 
    AND p.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    AND p.is_deleted = FALSE
GROUP BY h.hashtag_id, h.tag, h.usage_count
ORDER BY recent_posts_count DESC, h.usage_count DESC
LIMIT 10;

-- ==========================================
-- Stored Procedures
-- ==========================================

DELIMITER $$

-- Procedure: follow_user
-- Safely creates a follow relationship
CREATE PROCEDURE follow_user(
    IN p_follower_id INT,
    IN p_following_id INT
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error creating follow relationship';
    END;
    
    START TRANSACTION;
    
    -- Insert follow relationship
    INSERT INTO follows (follower_id, following_id)
    VALUES (p_follower_id, p_following_id)
    ON DUPLICATE KEY UPDATE created_at = created_at;
    
    -- Create notification
    INSERT INTO notifications (user_id, actor_id, type)
    VALUES (p_following_id, p_follower_id, 'follow');
    
    COMMIT;
END$$

-- Procedure: unfollow_user
-- Safely removes a follow relationship
CREATE PROCEDURE unfollow_user(
    IN p_follower_id INT,
    IN p_following_id INT
)
BEGIN
    DELETE FROM follows 
    WHERE follower_id = p_follower_id 
    AND following_id = p_following_id;
END$$

-- Procedure: create_post
-- Creates a new post and extracts hashtags
CREATE PROCEDURE create_post(
    IN p_user_id INT,
    IN p_content TEXT,
    IN p_image_url VARCHAR(255)
)
BEGIN
    DECLARE v_post_id INT;
    
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error creating post';
    END;
    
    START TRANSACTION;
    
    -- Insert post
    INSERT INTO posts (user_id, content, image_url)
    VALUES (p_user_id, p_content, p_image_url);
    
    SET v_post_id = LAST_INSERT_ID();
    
    -- Extract and link hashtags (would need additional logic)
    -- This is a placeholder - actual hashtag extraction would be done in PHP
    
    COMMIT;
    
    SELECT v_post_id as post_id;
END$$

-- Procedure: like_post
-- Likes a post and creates notification
CREATE PROCEDURE like_post(
    IN p_user_id INT,
    IN p_post_id INT
)
BEGIN
    DECLARE v_post_owner_id INT;
    
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error liking post';
    END;
    
    START TRANSACTION;
    
    -- Get post owner
    SELECT user_id INTO v_post_owner_id FROM posts WHERE post_id = p_post_id;
    
    -- Insert like
    INSERT INTO likes (user_id, post_id)
    VALUES (p_user_id, p_post_id)
    ON DUPLICATE KEY UPDATE created_at = created_at;
    
    -- Update likes count
    UPDATE posts SET likes_count = likes_count + 1 WHERE post_id = p_post_id;
    
    -- Create notification (only if not liking own post)
    IF v_post_owner_id != p_user_id THEN
        INSERT INTO notifications (user_id, actor_id, type, post_id)
        VALUES (v_post_owner_id, p_user_id, 'like', p_post_id);
    END IF;
    
    COMMIT;
END$$

-- Procedure: unlike_post
-- Removes a like from a post
CREATE PROCEDURE unlike_post(
    IN p_user_id INT,
    IN p_post_id INT
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error unliking post';
    END;
    
    START TRANSACTION;
    
    -- Delete like
    DELETE FROM likes WHERE user_id = p_user_id AND post_id = p_post_id;
    
    -- Update likes count
    UPDATE posts SET likes_count = GREATEST(0, likes_count - 1) WHERE post_id = p_post_id;
    
    COMMIT;
END$$

DELIMITER ;

-- ==========================================
-- Triggers
-- ==========================================

-- Trigger: after_comment_insert
-- Updates comment count on post
DELIMITER $$
CREATE TRIGGER after_comment_insert
AFTER INSERT ON comments
FOR EACH ROW
BEGIN
    UPDATE posts 
    SET comments_count = comments_count + 1 
    WHERE post_id = NEW.post_id;
    
    -- Create notification for post owner
    INSERT INTO notifications (user_id, actor_id, type, post_id, comment_id)
    SELECT p.user_id, NEW.user_id, 'comment', NEW.post_id, NEW.comment_id
    FROM posts p
    WHERE p.post_id = NEW.post_id AND p.user_id != NEW.user_id;
END$$
DELIMITER ;

-- Trigger: after_share_insert
-- Updates share count on post
DELIMITER $$
CREATE TRIGGER after_share_insert
AFTER INSERT ON shares
FOR EACH ROW
BEGIN
    UPDATE posts 
    SET shares_count = shares_count + 1 
    WHERE post_id = NEW.post_id;
    
    -- Create notification for post owner
    INSERT INTO notifications (user_id, actor_id, type, post_id)
    SELECT p.user_id, NEW.user_id, 'share', NEW.post_id
    FROM posts p
    WHERE p.post_id = NEW.post_id AND p.user_id != NEW.user_id;
END$$
DELIMITER ;

-- ==========================================
-- Indexes for Performance
-- ==========================================

-- Additional composite indexes for common queries
CREATE INDEX idx_posts_user_created ON posts(user_id, created_at DESC);
CREATE INDEX idx_follows_follower_created ON follows(follower_id, created_at DESC);
CREATE INDEX idx_follows_following_created ON follows(following_id, created_at DESC);
CREATE INDEX idx_likes_post_created ON likes(post_id, created_at DESC);
CREATE INDEX idx_comments_post_created ON comments(post_id, created_at DESC);

-- ==========================================
-- Database Schema Complete
-- ==========================================

/* =====================================================================
   EDUCATIONAL NOTES (COMMENTS ONLY)
   ---------------------------------------------------------------------
   This section is intentionally long and heavily commented for DB-Lab
   documentation. It does NOT create/modify objects beyond the schema
   above (everything below is commented examples + explanations).

   =====================================================
   1) KEYS & CONSTRAINTS (Integrity)
   =====================================================
   - PRIMARY KEY (PK):
     * Uniquely identifies each row.
     * In this schema: users.user_id, posts.post_id, comments.comment_id, etc.

   - FOREIGN KEY (FK):
     * Enforces relationships between tables.
     * Example: posts.user_id REFERENCES users.user_id
     * This prevents posts pointing to non-existent users.

   - UNIQUE constraint:
     * Prevents duplicate values.
     * Example: users.username UNIQUE, users.email UNIQUE
     * Example: follows unique_follow (follower_id, following_id) prevents duplicates.

   - CHECK constraint:
     * Validates a logical rule at the DB level.
     * Example: follows.check_self_follow ensures follower_id != following_id
     * NOTE: MySQL 8.0+ supports CHECK constraints.

   - NOT NULL constraint:
     * Forces a value to exist.
     * Example: users.firstname, users.password_hash are NOT NULL.

   - DEFAULT values:
     * Provides automatic fallback values.
     * Example: users.avatar_url, users.cover_url default to placeholder URLs.

   - ON DELETE CASCADE:
     * If a parent row is deleted, child rows are automatically deleted.
     * Example: deleting a user deletes their posts/likes/comments/etc.

   =====================================================
   2) NORMALIZATION (1NF, 2NF, 3NF) - Why this schema is "clean"
   =====================================================
   - 1NF (First Normal Form):
     * Each column holds atomic (indivisible) values.
     * No repeating groups in a single row.
     * Example: hashtags are NOT stored as "post.hashtags = 'a,b,c'"
       Instead we use a separate table hashtags + bridge table post_hashtags.

   - 2NF (Second Normal Form):
     * Must be in 1NF AND every non-key attribute depends on the whole key.
     * For composite keys, attributes should not depend on only part of the key.
     * Example: post_hashtags has composite PK (post_id, hashtag_id)
       and it stores only relationship data (created_at), not post/user details.

   - 3NF (Third Normal Form):
     * Must be in 2NF AND no transitive dependencies (non-key columns depending on non-key columns).
     * Example: user stats are not stored redundantly in users table; instead we compute via VIEW user_stats.

   =====================================================
   3) JOINS (How tables connect)
   =====================================================
   -- INNER JOIN: returns matching rows only
   -- Example: show posts with author name
   -- SELECT p.post_id, p.content, u.username
   -- FROM posts p
   -- INNER JOIN users u ON p.user_id = u.user_id
   -- WHERE p.is_deleted = FALSE;

   -- LEFT JOIN: returns all rows from left table + matching rows from right table
   -- Example: show all users and their post count (including 0)
   -- SELECT u.username, COUNT(p.post_id) AS posts_count
   -- FROM users u
   -- LEFT JOIN posts p ON u.user_id = p.user_id AND p.is_deleted = FALSE
   -- GROUP BY u.user_id, u.username;

   -- SELF JOIN: joining a table to itself
   -- Example: follower/following usernames (follows joins users twice)
   -- SELECT follower.username AS follower, following.username AS following
   -- FROM follows f
   -- JOIN users follower ON f.follower_id = follower.user_id
   -- JOIN users following ON f.following_id = following.user_id;

   =====================================================
   4) UNION vs UNION ALL (Combining result sets)
   =====================================================
   -- UNION removes duplicates; UNION ALL keeps duplicates (faster)
   -- Example: combine usernames and hashtag tags into one list
   -- SELECT username AS item, 'user' AS item_type FROM users
   -- UNION
   -- SELECT tag AS item, 'hashtag' AS item_type FROM hashtags;

   =====================================================
   5) SOFT DELETE (Why posts.is_deleted exists)
   =====================================================
   - Instead of deleting a post row, we set is_deleted = TRUE.
   - Benefits:
     * keeps audit/history possibility
     * avoids breaking foreign key references in related tables
   - Queries must always filter:
     * WHERE is_deleted = FALSE

   =====================================================
   6) INDEXES (Speed)
   =====================================================
   - Indexes improve reads (SELECT) but may slow writes (INSERT/UPDATE).
   - Common indexing rules:
     * Index columns used in WHERE, JOIN, ORDER BY, GROUP BY.
   - Example:
     * posts(user_id, created_at) helps "user profile posts ordered by newest".

   =====================================================
   7) TRANSACTIONS (Consistency)
   =====================================================
   - Used when multiple related changes must succeed together.
   - In this schema: procedures like follow_user and like_post use START TRANSACTION ... COMMIT.

   =====================================================
   8) AGGREGATION (COUNT/SUM) + GROUP BY
   =====================================================
   -- Example: number of likes per post
   -- SELECT post_id, COUNT(*) AS likes
   -- FROM likes
   -- GROUP BY post_id;

   =====================================================
   9) EXAMPLE QUERIES FOR DB LAB WRITEUP (Commented)
   =====================================================
   -- Q1) List the latest 10 posts with author name:
   -- SELECT p.post_id, u.username, p.content, p.created_at
   -- FROM posts p
   -- JOIN users u ON u.user_id = p.user_id
   -- WHERE p.is_deleted = FALSE
   -- ORDER BY p.created_at DESC
   -- LIMIT 10;

   -- Q2) Find top 5 trending hashtags (already in a view too):
   -- SELECT tag, usage_count
   -- FROM hashtags
   -- ORDER BY usage_count DESC
   -- LIMIT 5;

   -- Q3) Users who have never posted (LEFT JOIN + NULL check):
   -- SELECT u.user_id, u.username
   -- FROM users u
   -- LEFT JOIN posts p ON p.user_id = u.user_id AND p.is_deleted = FALSE
   -- WHERE p.post_id IS NULL;

   -- Q4) Show followers list for a user:
   -- SELECT u1.username AS follower
   -- FROM follows f
   -- JOIN users u1 ON u1.user_id = f.follower_id
   -- WHERE f.following_id = 1;

   -- Q5) UNION example: show "entities" in a search dropdown:
   -- SELECT username AS label, 'user' AS type FROM users
   -- UNION ALL
   -- SELECT CONCAT('#', tag) AS label, 'hashtag' AS type FROM hashtags;

   =====================================================================
*/
