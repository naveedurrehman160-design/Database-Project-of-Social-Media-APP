# Subconscious Social - Database Documentation

## Overview

This directory contains the MySQL database schema and seed data for the Subconscious Social application.

## Database Structure

### Database Name: `subconscious_social`
- **Character Set:** UTF8MB4
- **Collation:** utf8mb4_unicode_ci
- **Engine:** InnoDB

## Tables

### Core Tables

#### 1. **users**
Stores user account information.

| Column | Type | Description |
|--------|------|-------------|
| user_id | INT (PK) | Unique user identifier |
| firstname | VARCHAR(50) | User's first name |
| lastname | VARCHAR(50) | User's last name |
| username | VARCHAR(30) | Unique username |
| email | VARCHAR(100) | Unique email address |
| password_hash | VARCHAR(255) | Hashed password |
| bio | TEXT | User biography |
| location | VARCHAR(100) | User location |
| avatar_url | VARCHAR(255) | Profile picture URL |
| cover_url | VARCHAR(255) | Cover photo URL |
| is_verified | BOOLEAN | Verification status |
| is_active | BOOLEAN | Account active status |
| created_at | TIMESTAMP | Account creation date |
| updated_at | TIMESTAMP | Last update timestamp |
| last_login | TIMESTAMP | Last login timestamp |

#### 2. **posts**
Stores user posts and updates.

| Column | Type | Description |
|--------|------|-------------|
| post_id | INT (PK) | Unique post identifier |
| user_id | INT (FK) | Post author |
| content | TEXT | Post content |
| image_url | VARCHAR(255) | Optional image URL |
| likes_count | INT | Number of likes |
| comments_count | INT | Number of comments |
| shares_count | INT | Number of shares |
| is_deleted | BOOLEAN | Soft delete flag |
| created_at | TIMESTAMP | Post creation date |
| updated_at | TIMESTAMP | Last update timestamp |

#### 3. **follows**
Manages follower/following relationships.

| Column | Type | Description |
|--------|------|-------------|
| follow_id | INT (PK) | Unique follow identifier |
| follower_id | INT (FK) | User who follows |
| following_id | INT (FK) | User being followed |
| created_at | TIMESTAMP | Follow date |

**Constraints:**
- Unique constraint on (follower_id, following_id)
- Check constraint prevents self-following

#### 4. **likes**
Tracks post likes.

| Column | Type | Description |
|--------|------|-------------|
| like_id | INT (PK) | Unique like identifier |
| user_id | INT (FK) | User who liked |
| post_id | INT (FK) | Liked post |
| created_at | TIMESTAMP | Like date |

#### 5. **comments**
Stores post comments.

| Column | Type | Description |
|--------|------|-------------|
| comment_id | INT (PK) | Unique comment identifier |
| post_id | INT (FK) | Parent post |
| user_id | INT (FK) | Comment author |
| content | TEXT | Comment content |
| is_deleted | BOOLEAN | Soft delete flag |
| created_at | TIMESTAMP | Comment creation date |
| updated_at | TIMESTAMP | Last update timestamp |

#### 6. **shares**
Tracks post shares/reposts.

| Column | Type | Description |
|--------|------|-------------|
| share_id | INT (PK) | Unique share identifier |
| user_id | INT (FK) | User who shared |
| post_id | INT (FK) | Shared post |
| share_comment | TEXT | Optional comment on share |
| created_at | TIMESTAMP | Share date |

#### 7. **notifications**
Manages user notifications.

| Column | Type | Description |
|--------|------|-------------|
| notification_id | INT (PK) | Unique notification identifier |
| user_id | INT (FK) | Recipient user |
| actor_id | INT (FK) | User who triggered notification |
| type | ENUM | Notification type (like, comment, follow, share, mention) |
| post_id | INT (FK) | Related post (nullable) |
| comment_id | INT (FK) | Related comment (nullable) |
| is_read | BOOLEAN | Read status |
| created_at | TIMESTAMP | Notification date |

#### 8. **hashtags**
Stores hashtag information.

| Column | Type | Description |
|--------|------|-------------|
| hashtag_id | INT (PK) | Unique hashtag identifier |
| tag | VARCHAR(50) | Hashtag text (unique) |
| usage_count | INT | Total usage count |
| created_at | TIMESTAMP | Creation date |

#### 9. **post_hashtags**
Links posts to hashtags (many-to-many).

| Column | Type | Description |
|--------|------|-------------|
| post_id | INT (FK) | Post identifier |
| hashtag_id | INT (FK) | Hashtag identifier |
| created_at | TIMESTAMP | Link creation date |

#### 10. **messages**
Direct messages between users.

| Column | Type | Description |
|--------|------|-------------|
| message_id | INT (PK) | Unique message identifier |
| sender_id | INT (FK) | Message sender |
| receiver_id | INT (FK) | Message receiver |
| content | TEXT | Message content |
| is_read | BOOLEAN | Read status |
| is_deleted_by_sender | BOOLEAN | Sender deletion flag |
| is_deleted_by_receiver | BOOLEAN | Receiver deletion flag |
| created_at | TIMESTAMP | Message date |

#### 11. **sessions**
Manages user session data.

| Column | Type | Description |
|--------|------|-------------|
| session_id | VARCHAR(128) (PK) | Session identifier |
| user_id | INT (FK) | User identifier |
| ip_address | VARCHAR(45) | Client IP address |
| user_agent | VARCHAR(255) | Client user agent |
| last_activity | TIMESTAMP | Last activity timestamp |
| created_at | TIMESTAMP | Session creation date |

## Views

### 1. **user_stats**
Provides aggregated statistics for each user.

**Columns:**
- user_id
- username
- firstname
- lastname
- posts_count
- followers_count
- following_count

**Usage:**
```sql
SELECT * FROM user_stats WHERE username = 'sarah_minds';
```

### 2. **trending_hashtags**
Shows the top 10 trending hashtags based on recent usage.

**Columns:**
- hashtag_id
- tag
- usage_count
- recent_posts_count (posts in last 7 days)

**Usage:**
```sql
SELECT * FROM trending_hashtags;
```

## Stored Procedures

### 1. **follow_user**
Safely creates a follow relationship and notification.

**Parameters:**
- `p_follower_id` (INT) - User who follows
- `p_following_id` (INT) - User being followed

**Usage:**
```sql
CALL follow_user(1, 2);
```

### 2. **unfollow_user**
Removes a follow relationship.

**Parameters:**
- `p_follower_id` (INT) - User who unfollows
- `p_following_id` (INT) - User being unfollowed

**Usage:**
```sql
CALL unfollow_user(1, 2);
```

### 3. **create_post**
Creates a new post.

**Parameters:**
- `p_user_id` (INT) - Post author
- `p_content` (TEXT) - Post content
- `p_image_url` (VARCHAR) - Optional image URL

**Usage:**
```sql
CALL create_post(1, 'Hello world!', NULL);
```

### 4. **like_post**
Likes a post and creates a notification.

**Parameters:**
- `p_user_id` (INT) - User who likes
- `p_post_id` (INT) - Post to like

**Usage:**
```sql
CALL like_post(1, 5);
```

### 5. **unlike_post**
Removes a like from a post.

**Parameters:**
- `p_user_id` (INT) - User who unlikes
- `p_post_id` (INT) - Post to unlike

**Usage:**
```sql
CALL unlike_post(1, 5);
```

## Triggers

### 1. **after_comment_insert**
Automatically increments comment count on post and creates notification.

### 2. **after_share_insert**
Automatically increments share count on post and creates notification.

## Installation & Setup

### Step 1: Install MySQL
Make sure you have MySQL 8.0 or higher installed.

### Step 2: Create Database & Tables

```bash
# Connect to MySQL
mysql -u root -p

# Run the schema script
source C:/DB LAB PROJECT/database/schema.sql

# Run the seed data script (optional)
source C:/DB LAB PROJECT/database/seed_data.sql
```

### Step 3: Verify Installation

```sql
USE subconscious_social;
SHOW TABLES;
SELECT * FROM user_stats;
```

## Demo User Credentials

After running the seed data, you can login with:

| Username | Email | Password |
|----------|-------|----------|
| sarah_minds | sarah@gmail.com | password123 |
| mike_thoughts | mike@gmail.com | password123 |
| emma_deep | emma@gmail.com | password123 |
| alex_neural | alex@gmail.com | password123 |

## Database Diagram

```
┌─────────────┐         ┌──────────────┐         ┌─────────────┐
│    users    │◄────────│    posts     │────────►│   likes     │
└─────────────┘         └──────────────┘         └─────────────┘
       ▲                       ▲                        │
       │                       │                        │
       │                       │                        │
┌─────────────┐         ┌──────────────┐               │
│   follows   │         │   comments   │               │
└─────────────┘         └──────────────┘               │
                               │                        │
                               ▼                        ▼
                        ┌──────────────┐         ┌─────────────┐
                        │notifications │         │   shares    │
                        └──────────────┘         └─────────────┘
```

## Performance Optimization

### Indexes Created
- Primary keys on all tables (auto-indexed)
- Foreign keys (auto-indexed)
- Composite indexes on frequently queried columns
- Unique indexes on username, email

### Query Optimization Tips
1. Use the `user_stats` view instead of joining manually
2. Always filter soft-deleted records: `WHERE is_deleted = FALSE`
3. Use LIMIT for pagination on large result sets
4. Index any columns used in WHERE, ORDER BY, or JOIN clauses

## Backup & Maintenance

### Create Backup
```bash
mysqldump -u root -p subconscious_social > backup_$(date +%Y%m%d).sql
```

### Restore Backup
```bash
mysql -u root -p subconscious_social < backup_20251217.sql
```

### Regular Maintenance
```sql
-- Analyze tables for optimization
ANALYZE TABLE users, posts, follows, likes, comments;

-- Check table health
CHECK TABLE users, posts;

-- Optimize tables
OPTIMIZE TABLE users, posts, follows;
```

## Security Considerations

1. **Password Hashing:** Use PHP's `password_hash()` with bcrypt
2. **SQL Injection:** Always use prepared statements in PHP
3. **User Permissions:** Create separate MySQL users with limited privileges
4. **Sensitive Data:** Never log passwords or sensitive information
5. **Backup Strategy:** Regular automated backups with encryption

## Next Steps

1. Create PHP backend API endpoints
2. Implement authentication middleware
3. Add rate limiting for API requests
4. Set up database connection pooling
5. Implement caching strategy (Redis/Memcached)

## Support

For issues or questions about the database schema, please check:
- MySQL Documentation: https://dev.mysql.com/doc/
- Project Repository: [Your repo link]

---

**Last Updated:** December 17, 2025  
**Database Version:** 1.0  
**MySQL Version:** 8.0+
