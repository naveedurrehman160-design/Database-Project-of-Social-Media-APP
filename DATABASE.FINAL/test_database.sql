-- ==========================================
-- Database Test & Verification Script
-- Run this to test your database installation
-- ==========================================

-- Show current database version
SELECT VERSION() as 'MySQL Version';

-- Check if database exists
SELECT SCHEMA_NAME 
FROM INFORMATION_SCHEMA.SCHEMATA 
WHERE SCHEMA_NAME = 'subconscious_social';

-- Use the database
USE subconscious_social;

-- Show all tables
SHOW TABLES;

-- Count records in each table
SELECT 'users' as table_name, COUNT(*) as record_count FROM users
UNION ALL
SELECT 'posts', COUNT(*) FROM posts
UNION ALL
SELECT 'follows', COUNT(*) FROM follows
UNION ALL
SELECT 'likes', COUNT(*) FROM likes
UNION ALL
SELECT 'comments', COUNT(*) FROM comments
UNION ALL
SELECT 'hashtags', COUNT(*) FROM hashtags
UNION ALL
SELECT 'post_hashtags', COUNT(*) FROM post_hashtags
UNION ALL
SELECT 'password_resets', COUNT(*) FROM password_resets
UNION ALL
SELECT 'notifications', COUNT(*) FROM notifications
UNION ALL
SELECT 'shares', COUNT(*) FROM shares
UNION ALL
SELECT 'messages', COUNT(*) FROM messages
UNION ALL
SELECT 'sessions', COUNT(*) FROM sessions;

-- Test user_stats view
SELECT 'Testing user_stats view...' as test;
SELECT * FROM user_stats LIMIT 5;

-- Test trending_hashtags view
SELECT 'Testing trending_hashtags view...' as test;
SELECT * FROM trending_hashtags LIMIT 5;

-- Test a sample join query (get user posts)
SELECT 'Testing join query...' as test;
SELECT 
    u.username,
    u.firstname,
    u.lastname,
    COUNT(p.post_id) as total_posts
FROM users u
LEFT JOIN posts p ON u.user_id = p.user_id AND p.is_deleted = FALSE
GROUP BY u.user_id, u.username, u.firstname, u.lastname
ORDER BY total_posts DESC
LIMIT 5;

-- Test follow relationships
SELECT 'Testing follow relationships...' as test;
SELECT 
    u1.username as follower,
    u2.username as following
FROM follows f
JOIN users u1 ON f.follower_id = u1.user_id
JOIN users u2 ON f.following_id = u2.user_id
LIMIT 5;

-- Test stored procedure: Get a user's followers count
SELECT 'Testing data integrity...' as test;
SELECT 
    u.username,
    (SELECT COUNT(*) FROM follows WHERE following_id = u.user_id) as followers,
    (SELECT COUNT(*) FROM follows WHERE follower_id = u.user_id) as following,
    (SELECT COUNT(*) FROM posts WHERE user_id = u.user_id AND is_deleted = FALSE) as posts
FROM users u
WHERE u.username = 'sarah_minds';

-- Verify foreign key constraints
SELECT 'Checking foreign key constraints...' as test;
SELECT 
    TABLE_NAME,
    CONSTRAINT_NAME,
    REFERENCED_TABLE_NAME
FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'subconscious_social'
    AND REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY TABLE_NAME;

-- Verify indexes
SELECT 'Checking indexes...' as test;
SELECT 
    TABLE_NAME,
    INDEX_NAME,
    GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) as columns
FROM INFORMATION_SCHEMA.STATISTICS
WHERE TABLE_SCHEMA = 'subconscious_social'
GROUP BY TABLE_NAME, INDEX_NAME
ORDER BY TABLE_NAME, INDEX_NAME;

-- Show database size
SELECT 'Database size information...' as test;
SELECT 
    table_name AS 'Table',
    ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'Size (MB)'
FROM information_schema.TABLES
WHERE table_schema = 'subconscious_social'
ORDER BY (data_length + index_length) DESC;

-- Final success message
SELECT '✅ All tests completed successfully!' as 'Test Status';
