-- ==========================================
-- Subconscious Social - Seed Data
-- PAKISTANI NAMES ONLY - ALL OLD DATA REMOVED
-- ==========================================

USE subconscious_social;

-- DELETE ALL OLD DATA FIRST (in correct order to avoid foreign key errors)
SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM post_hashtags;
DELETE FROM hashtags;
DELETE FROM comments;
DELETE FROM likes;
DELETE FROM shares;
DELETE FROM notifications;
DELETE FROM follows;
DELETE FROM posts;
DELETE FROM password_resets;
DELETE FROM users;

SET FOREIGN_KEY_CHECKS = 1;

-- Reset auto increment
ALTER TABLE users AUTO_INCREMENT = 1;
ALTER TABLE posts AUTO_INCREMENT = 1;
ALTER TABLE follows AUTO_INCREMENT = 1;
ALTER TABLE likes AUTO_INCREMENT = 1;
ALTER TABLE comments AUTO_INCREMENT = 1;
ALTER TABLE hashtags AUTO_INCREMENT = 1;

-- Insert Users with Pakistani Names
-- ALL PASSWORDS SET TO: ABC123
INSERT INTO users (firstname, lastname, username, email, password_hash, bio, location, avatar_url, cover_url, is_verified, profile_color, created_at) VALUES
('Atif', 'Ijaz', 'atif_ijaz', 'atif.ijaz@gmail.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'Software Engineer | Tech Enthusiast | Karachi', 'Karachi, Pakistan', 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=150&h=150&fit=crop', 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?w=1200&h=300&fit=crop', TRUE, '#6366f1', '2024-01-15 10:30:00'),

('Farhan', 'Saeed', 'farhan_saeed', 'farhan.saeed@gmail.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'Business Analyst | Cricket Lover | Lahore', 'Lahore, Pakistan', 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=150&h=150&fit=crop', 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?w=1200&h=300&fit=crop', TRUE, '#8b5cf6', '2024-02-10 14:20:00'),

('Hashir', 'Mustafa', 'hashir_mustafa', 'hashir.mustafa@gmail.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'Student | Future Engineer | Islamabad', 'Islamabad, Pakistan', 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=150&h=150&fit=crop', 'https://images.unsplash.com/photo-1518005020951-ecc8493664aa?w=1200&h=300&fit=crop', FALSE, '#ec4899', '2024-01-05 09:15:00'),

('Ayesha', 'Khan', 'ayesha_khan', 'ayesha.khan@gmail.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'Doctor | Health Advocate | Karachi', 'Karachi, Pakistan', 'https://i.pravatar.cc/120?u=ayesha_khan', 'https://picsum.photos/1200/300?random=4', TRUE, '#10b981', '2024-03-22 16:45:00'),

('Bilal', 'Ahmed', 'bilal_ahmed', 'bilal.ahmed@gmail.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'Teacher | Education Reformer | Lahore', 'Lahore, Pakistan', 'https://i.pravatar.cc/120?u=bilal_ahmed', 'https://picsum.photos/1200/300?random=5', FALSE, '#f59e0b', '2024-02-28 11:00:00'),

('Zainab', 'Ali', 'zainab_ali', 'zainab.ali@gmail.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'Designer | Creative Mind | Islamabad', 'Islamabad, Pakistan', 'https://i.pravatar.cc/120?u=zainab_ali', 'https://picsum.photos/1200/300?random=6', TRUE, '#8b5cf6', '2024-02-18 13:30:00'),

('Usman', 'Malik', 'usman_malik', 'usman.malik@gmail.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'Entrepreneur | Startup Founder | Karachi', 'Karachi, Pakistan', 'https://i.pravatar.cc/120?u=usman_malik', 'https://picsum.photos/1200/300?random=7', FALSE, '#3b82f6', '2024-04-10 08:20:00'),

('Sana', 'Hassan', 'sana_hassan', 'sana.hassan@gmail.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'Writer | Book Lover | Lahore', 'Lahore, Pakistan', 'https://i.pravatar.cc/120?u=sana_hassan', 'https://picsum.photos/1200/300?random=8', TRUE, '#ef4444', '2024-01-20 15:45:00'),

('admin', 'admin', 'admin', 'admin@gmail.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'System Administrator', 'Pakistan', 'https://i.pravatar.cc/120?u=admin', 'https://picsum.photos/1200/300?random=9', TRUE, '#1e293b', '2024-01-01 00:00:00');

-- Insert Follow Relationships
INSERT INTO follows (follower_id, following_id) VALUES
(1, 2), (1, 3), (1, 4),
(2, 1), (2, 3), (2, 5),
(3, 1), (3, 2), (3, 6),
(4, 1), (4, 5), (4, 7),
(5, 2), (5, 4), (5, 8),
(6, 3), (6, 7), (6, 8),
(7, 1), (7, 4), (7, 6),
(8, 2), (8, 5), (8, 7);

-- Insert Hashtags
INSERT INTO hashtags (tag, usage_count) VALUES
('Pakistan', 25),
('Karachi', 15),
('Lahore', 12),
('Islamabad', 8),
('Tech', 18),
('Cricket', 20),
('Education', 14),
('Health', 10),
('Business', 12),
('Design', 8),
('Startup', 9),
('Future', 11);

-- Insert Posts with Realistic Pakistani Content
INSERT INTO posts (user_id, content, created_at) VALUES
(1, 'I\'m tired. Long day at work but Pakistan is on the right direction! 🇵🇰 #Pakistan #Tech', '2024-12-17 21:30:00'),
(2, 'Pakistan on right direction! Proud to see progress in our country. #Pakistan #Future', '2024-12-17 15:20:00'),
(3, 'Cricket match was amazing today! Pakistan Zindabad! 🏏 #Cricket #Pakistan', '2024-12-15 18:45:00'),
(4, 'The startup ecosystem in Pakistan is booming! #Tech #Pakistan #Startup', '2024-12-18 10:00:00'),
(1, 'Just finished a great coding session. Technology in Pakistan is growing fast! #Tech #Pakistan', '2024-12-16 19:15:00'),
(5, 'Teaching computer science to kids is so rewarding. #Tech #Education #Pakistan', '2024-12-18 11:30:00'),
(6, 'New AI tools are changing the game. #Tech #Future', '2024-12-18 09:15:00'),
(2, 'What a performance by the team today! #Cricket #Pakistan', '2024-12-17 22:00:00'),
(7, 'Cricket is more than just a game for us. It is an emotion! #Cricket #Karachi', '2024-12-18 14:00:00'),
(8, 'Waiting for the next match with excitement. #Cricket #Lahore', '2024-12-18 15:00:00'),
(3, 'I\'m tired of exams but studying hard for a better future. Education is key! 📚 #Education #Future', '2024-12-17 09:45:00'),
(4, 'Education is the most powerful weapon which you can use to change the world. #Education #Pakistan', '2024-12-18 08:30:00'),
(5, 'Promoting literacy in remote areas of Pakistan. #Education #Health', '2024-12-18 12:00:00'),
(6, 'Design thinking is essential for modern business. #Design #Tech', '2024-12-17 12:15:00'),
(7, 'Colors of Pakistan in my new design project. #Design #Pakistan', '2024-12-18 13:30:00'),
(8, 'Minimalism is the soul of design. #Design #Future', '2024-12-18 16:00:00');

-- Link Posts to Hashtags
DELETE FROM post_hashtags;
INSERT INTO post_hashtags (post_id, hashtag_id) SELECT 1, hashtag_id FROM hashtags WHERE tag IN ('Pakistan', 'Tech');
INSERT INTO post_hashtags (post_id, hashtag_id) SELECT 2, hashtag_id FROM hashtags WHERE tag IN ('Pakistan', 'Future');
INSERT INTO post_hashtags (post_id, hashtag_id) SELECT 3, hashtag_id FROM hashtags WHERE tag IN ('Cricket', 'Pakistan');
INSERT INTO post_hashtags (post_id, hashtag_id) SELECT 4, hashtag_id FROM hashtags WHERE tag IN ('Tech', 'Pakistan', 'Startup');
INSERT INTO post_hashtags (post_id, hashtag_id) SELECT 5, hashtag_id FROM hashtags WHERE tag IN ('Tech', 'Pakistan');
INSERT INTO post_hashtags (post_id, hashtag_id) SELECT 6, hashtag_id FROM hashtags WHERE tag IN ('Tech', 'Education', 'Pakistan');
INSERT INTO post_hashtags (post_id, hashtag_id) SELECT 7, hashtag_id FROM hashtags WHERE tag IN ('Tech', 'Future');
INSERT INTO post_hashtags (post_id, hashtag_id) SELECT 8, hashtag_id FROM hashtags WHERE tag IN ('Cricket', 'Pakistan');
INSERT INTO post_hashtags (post_id, hashtag_id) SELECT 9, hashtag_id FROM hashtags WHERE tag IN ('Cricket', 'Karachi');
INSERT INTO post_hashtags (post_id, hashtag_id) SELECT 10, hashtag_id FROM hashtags WHERE tag IN ('Cricket', 'Lahore');
INSERT INTO post_hashtags (post_id, hashtag_id) SELECT 11, hashtag_id FROM hashtags WHERE tag IN ('Education', 'Future');
INSERT INTO post_hashtags (post_id, hashtag_id) SELECT 12, hashtag_id FROM hashtags WHERE tag IN ('Education', 'Pakistan');
INSERT INTO post_hashtags (post_id, hashtag_id) SELECT 13, hashtag_id FROM hashtags WHERE tag IN ('Education', 'Health');
INSERT INTO post_hashtags (post_id, hashtag_id) SELECT 14, hashtag_id FROM hashtags WHERE tag IN ('Design', 'Tech');
INSERT INTO post_hashtags (post_id, hashtag_id) SELECT 15, hashtag_id FROM hashtags WHERE tag IN ('Design', 'Pakistan');
INSERT INTO post_hashtags (post_id, hashtag_id) SELECT 16, hashtag_id FROM hashtags WHERE tag IN ('Design', 'Future');


-- Insert Likes
INSERT INTO likes (user_id, post_id) VALUES
(2, 1), (3, 1), (4, 1),
(1, 2), (3, 2),
(1, 3), (3, 3), (4, 3),
(1, 4), (3, 4),
(1, 5), (2, 5),
(1, 6), (2, 6),
(1, 7), (5, 7),
(1, 8),
(2, 9), (4, 9),
(2, 10),
(3, 11), (7, 11),
(3, 12),
(1, 13), (4, 13), (6, 13),
(1, 14),
(2, 15), (5, 15),
(2, 16);

-- Update likes count
UPDATE posts p 
SET likes_count = (SELECT COUNT(*) FROM likes l WHERE l.post_id = p.post_id);

-- Insert Comments
INSERT INTO comments (post_id, user_id, content, created_at) VALUES
(1, 2, 'Totally agree! Pakistan is moving forward! 🇵🇰', '2024-12-17 21:45:00'),
(1, 3, 'Rest well! You deserve it!', '2024-12-17 22:00:00'),
(3, 1, 'Yes! Proud to be Pakistani!', '2024-12-17 15:30:00'),
(4, 1, 'Great match! Pakistan played well!', '2024-12-15 19:00:00'),
(5, 2, 'Keep studying hard! Future is bright!', '2024-12-17 10:00:00'),
(7, 1, 'Thank you for your service! Healthcare workers are heroes!', '2024-12-17 20:30:00'),
(9, 4, 'Education is the key to success!', '2024-12-17 17:00:00'),
(13, 1, 'Best of luck with your startup!', '2024-12-17 12:00:00');

-- Update comments count
UPDATE posts p 
SET comments_count = (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.post_id AND c.is_deleted = FALSE);

SELECT 'Database seeded successfully with Pakistani data only!' AS status;
SELECT COUNT(*) as total_users FROM users;
SELECT COUNT(*) as total_posts FROM posts;
SELECT COUNT(*) as total_follows FROM follows;
SELECT COUNT(*) as total_likes FROM likes;
SELECT COUNT(*) as total_comments FROM comments;
SELECT COUNT(*) as total_hashtags FROM hashtags;