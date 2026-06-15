<?php
require_once 'config.php';
requireLogin();

$db = getDB();
$currentUserId = $_SESSION['user_id'];
$message = '';

// Handle post creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_post'])) {
    $content = trim($_POST['content'] ?? '');
    $image_url = null;
    
    // Handle Image Upload
    if (isset($_FILES['post_image']) && $_FILES['post_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $file_ext = pathinfo($_FILES['post_image']['name'], PATHINFO_EXTENSION);
        $file_name = uniqid('post_') . '.' . $file_ext;
        $target_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['post_image']['tmp_name'], $target_path)) {
            $image_url = $target_path;
        }
    }
    
    if (empty($content) && !$image_url) {
        $message = 'Post content cannot be empty';
    } else {
        try {
            $stmt = $db->prepare("INSERT INTO posts (user_id, content, image_url) VALUES (?, ?, ?)");
            $stmt->execute([$currentUserId, sanitize($content), $image_url]);
            
            // Extract hashtags
            preg_match_all('/#(\w+)/', $content, $matches);
            $hashtags = array_unique(array_map('strtolower', $matches[1]));
            
            $postId = $db->lastInsertId();
            foreach ($hashtags as $tag) {
                if (preg_match('/^[a-zA-Z0-9]{1,50}$/', $tag)) {
                    // Get or create hashtag
                    $stmt = $db->prepare("INSERT INTO hashtags (tag, usage_count) VALUES (?, 1) ON DUPLICATE KEY UPDATE usage_count = usage_count + 1");
                    $stmt->execute([$tag]);
                    
                    $stmt = $db->prepare("SELECT hashtag_id FROM hashtags WHERE tag = ?");
                    $stmt->execute([$tag]);
                    $hashtagId = $stmt->fetchColumn();
                    
                    if ($hashtagId) {
                        $stmt = $db->prepare("INSERT IGNORE INTO post_hashtags (post_id, hashtag_id) VALUES (?, ?)");
                        $stmt->execute([$postId, $hashtagId]);
                    }
                }
            }
            
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            $message = 'Failed to create post';
        }
    }
}

// Get current user
$stmt = $db->prepare("SELECT user_id, username, firstname, lastname, avatar_url FROM users WHERE user_id = ?");
$stmt->execute([$currentUserId]);
$currentUser = $stmt->fetch();

// Get posts for feed
$tagFilter = $_GET['tag'] ?? null;
$searchTerm = $_GET['search'] ?? null;

if ($tagFilter) {
    $stmt = $db->prepare("
        SELECT p.*, u.username, u.firstname, u.lastname, u.avatar_url
        FROM posts p
        INNER JOIN users u ON p.user_id = u.user_id
        INNER JOIN post_hashtags ph ON p.post_id = ph.post_id
        INNER JOIN hashtags h ON ph.hashtag_id = h.hashtag_id
        WHERE p.is_deleted = FALSE AND h.tag = ?
        ORDER BY p.created_at DESC
        LIMIT 20
    ");
    $stmt->execute([$tagFilter]);
} elseif ($searchTerm) {
    $stmt = $db->prepare("
        SELECT p.*, u.username, u.firstname, u.lastname, u.avatar_url
        FROM posts p
        INNER JOIN users u ON p.user_id = u.user_id
        WHERE p.is_deleted = FALSE AND (p.content LIKE ? OR u.username LIKE ? OR u.firstname LIKE ? OR u.lastname LIKE ?)
        ORDER BY p.created_at DESC
        LIMIT 20
    ");
    $searchWildcard = "%$searchTerm%";
    $stmt->execute([$searchWildcard, $searchWildcard, $searchWildcard, $searchWildcard]);
} else {
    $stmt = $db->prepare("
        SELECT p.*, u.username, u.firstname, u.lastname, u.avatar_url
        FROM posts p
        INNER JOIN users u ON p.user_id = u.user_id
        WHERE p.is_deleted = FALSE
        ORDER BY p.created_at DESC
        LIMIT 20
    ");
    $stmt->execute();
}
$posts = $stmt->fetchAll();

// Get hashtags for posts
foreach ($posts as &$post) {
    $stmt = $db->prepare("
        SELECT h.tag FROM hashtags h
        INNER JOIN post_hashtags ph ON h.hashtag_id = ph.hashtag_id
        WHERE ph.post_id = ?
    ");
    $stmt->execute([$post['post_id']]);
    $post['hashtags'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Get trending hashtags
$stmt = $db->prepare("SELECT tag, usage_count FROM hashtags ORDER BY usage_count DESC LIMIT 5");
$stmt->execute();
$trendingHashtags = $stmt->fetchAll();

// Get suggested users
$stmt = $db->prepare("
    SELECT u.user_id, u.username, u.firstname, u.lastname, u.avatar_url
    FROM users u
    WHERE u.user_id != ? AND u.is_active = TRUE
    AND u.user_id NOT IN (SELECT following_id FROM follows WHERE follower_id = ?)
    ORDER BY RAND()
    LIMIT 3
");
$stmt->execute([$currentUserId, $currentUserId]);
$suggestedUsers = $stmt->fetchAll();

function timeAgo($datetime) {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return $diff . 's';
    if ($diff < 3600) return floor($diff / 60) . 'm';
    if ($diff < 86400) return floor($diff / 3600) . 'h';
    if ($diff < 604800) return floor($diff / 86400) . 'd';
    return date('M d', strtotime($datetime));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subconscious Social</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700&family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-left">
                <h1 class="logo">Subconscious Social</h1>
            </div>
            <div class="nav-center">
                <form action="index.php" method="GET" class="search-bar">
                    <input type="text" name="search" placeholder="Search topics, people..." class="search-input" value="<?php echo htmlspecialchars($searchTerm ?? ''); ?>">
                </form>
            </div>
            <div class="nav-right">
                <a href="profile.php" style="text-decoration: none;">
                    <img src="<?php echo htmlspecialchars($currentUser['avatar_url']); ?>" alt="Profile" class="profile-avatar">
                </a>
                <a href="logout.php" style="margin-left: 15px; color: #667eea; text-decoration: none;">Logout</a>
                <?php if (isAdmin()): ?>
                    <a href="admin.php" style="margin-left: 15px; color: #667eea; text-decoration: none;">Admin</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="main-container">
        <aside class="sidebar left-sidebar">
            <nav class="sidebar-nav">
                <a href="index.php" class="nav-item active">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                    <span>Home</span>
                </a>
                <a href="profile.php" class="nav-item">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    <span>Profile</span>
                </a>
                <a href="settings.php" class="nav-item">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="3"></circle>
                        <path d="M12 1v6m0 6v6m5.2-13.2l-4.2 4.2m0 6l-4.2 4.2M23 12h-6m-6 0H1m18.2 5.2l-4.2-4.2m0-6l-4.2-4.2"></path>
                    </svg>
                    <span>Settings</span>
                </a>
            </nav>
        </aside>

        <main class="main-feed">
            <?php if ($message): ?>
                <div style="background: #fee; color: #c33; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="compose-box">
                <img src="<?php echo htmlspecialchars($currentUser['avatar_url']); ?>" alt="Avatar" class="compose-avatar">
                <div class="compose-content">
                    <form method="POST" action="index.php" enctype="multipart/form-data">
                        <input type="hidden" name="create_post" value="1">
                        <textarea name="content" placeholder="What's on your mind?" class="compose-textarea" required></textarea>
                        <div class="compose-actions">
                            <div class="compose-tools">
                                <label class="tool-btn" style="cursor: pointer;">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                        <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                        <polyline points="21 15 16 10 5 21"></polyline>
                                    </svg>
                                    <input type="file" name="post_image" accept="image/*" style="display: none;">
                                </label>
                            </div>
                            <button type="submit" class="post-btn">Post</button>
                        </div>
                    </form>
                </div>
            </div>

            <?php if (empty($posts)): ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <p>No posts yet. Be the first to post!</p>
                </div>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <article class="post-card">
                        <div class="post-header">
                            <a href="profile.php?user_id=<?php echo $post['user_id']; ?>">
                                <img src="<?php echo htmlspecialchars($post['avatar_url']); ?>" alt="<?php echo htmlspecialchars($post['firstname']); ?>" class="post-avatar">
                            </a>
                            <div class="post-user-info">
                                <a href="profile.php?user_id=<?php echo $post['user_id']; ?>" style="text-decoration: none; color: inherit;">
                                    <h3 class="post-username"><?php echo htmlspecialchars($post['firstname'] . ' ' . $post['lastname']); ?></h3>
                                </a>
                                <p class="post-handle">@<?php echo htmlspecialchars($post['username']); ?> · <?php echo timeAgo($post['created_at']); ?></p>
                            </div>
                            <?php if ((int)$post['user_id'] === (int)$currentUserId || isAdmin()): ?>
                                <form method="POST" action="actions.php" style="display: inline;">
                                    <input type="hidden" name="action" value="delete_post">
                                    <input type="hidden" name="post_id" value="<?php echo $post['post_id']; ?>">
                                    <button type="submit" class="action-btn" style="color:#ef4444;" onclick="return confirm('Delete this post?')">🗑️ Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <div class="post-content">
                            <p><?php echo nl2br(htmlspecialchars($post['content'])); ?></p>
                            <?php if (!empty($post['image_url'])): ?>
                                <div class="post-image" style="margin: 10px 0; border-radius: 12px; overflow: hidden; border: 1px solid var(--color-border);">
                                    <img src="<?php echo htmlspecialchars($post['image_url']); ?>" alt="Post image" style="width: 100%; height: auto; display: block;">
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($post['hashtags'])): ?>
                                <p class="post-hashtags">
                                    <?php foreach ($post['hashtags'] as $tag): ?>
                                        <a href="index.php?tag=<?php echo urlencode($tag); ?>" style="color: var(--color-primary-light); margin-right: 5px;">#<?php echo htmlspecialchars($tag); ?></a>
                                    <?php endforeach; ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="post-actions">
                            <form method="POST" action="actions.php" style="display: inline;">
                                <input type="hidden" name="action" value="like">
                                <input type="hidden" name="post_id" value="<?php echo $post['post_id']; ?>">
                                <button type="submit" class="action-btn">❤️ <?php echo $post['likes_count']; ?></button>
                            </form>
                            
                            <button type="button" class="action-btn" onclick="toggleComments(<?php echo $post['post_id']; ?>)">💬 <?php echo $post['comments_count']; ?></button>
                            
                            <form method="POST" action="actions.php" style="display: inline;">
                                <input type="hidden" name="action" value="repost">
                                <input type="hidden" name="post_id" value="<?php echo $post['post_id']; ?>">
                                <button type="submit" class="action-btn">🔄 <?php echo $post['shares_count']; ?></button>
                            </form>
                        </div>
                        
                        <!-- Comment Section (Hidden by default) -->
                        <div id="comments-<?php echo $post['post_id']; ?>" class="comment-section" style="display: none; padding-top: 15px; border-top: 1px solid var(--color-border); margin-top: 15px;">
                            <form method="POST" action="actions.php" style="margin-bottom: 15px;">
                                <input type="hidden" name="action" value="comment">
                                <input type="hidden" name="post_id" value="<?php echo $post['post_id']; ?>">
                                <div style="display: flex; gap: 10px;">
                                    <input type="text" name="content" placeholder="Write a comment..." class="form-input" style="flex: 1; padding: 8px; border-radius: 20px; background: var(--color-bg-secondary); border: 1px solid var(--color-border); color: white;" required>
                                    <button type="submit" class="post-btn" style="padding: 5px 15px;">Reply</button>
                                </div>
                            </form>
                            
                            <?php
                            $stmt_comments = $db->prepare("
                                SELECT c.*, u.firstname, u.lastname, u.avatar_url 
                                FROM comments c 
                                JOIN users u ON c.user_id = u.user_id 
                                WHERE c.post_id = ? AND c.is_deleted = FALSE 
                                ORDER BY c.created_at ASC
                            ");
                            $stmt_comments->execute([$post['post_id']]);
                            $comments = $stmt_comments->fetchAll();
                            foreach ($comments as $comment):
                            ?>
                                <div class="comment" style="display: flex; gap: 10px; margin-bottom: 10px;">
                                    <img src="<?php echo htmlspecialchars($comment['avatar_url']); ?>" alt="" style="width: 32px; height: 32px; border-radius: 50%;">
                                    <div style="background: var(--color-bg-secondary); padding: 8px 12px; border-radius: 12px; flex: 1;">
                                        <p style="font-weight: 600; font-size: 0.9rem; margin-bottom: 2px; color: var(--color-primary-light);">
                                            <?php echo htmlspecialchars($comment['firstname'] . ' ' . $comment['lastname']); ?>
                                        </p>
                                        <p style="font-size: 0.9rem;"><?php echo htmlspecialchars($comment['content']); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>

        <aside class="sidebar right-sidebar">
            <div class="trending-section">
                <h2 class="section-title">Trending Topics</h2>
                <div class="trending-list">
                    <?php foreach ($trendingHashtags as $hashtag): ?>
                        <a href="index.php?tag=<?php echo urlencode($hashtag['tag']); ?>" class="trending-item" style="text-decoration: none; display: block;">
                            <h3 class="trending-topic">#<?php echo htmlspecialchars($hashtag['tag']); ?></h3>
                            <p class="trending-count"><?php echo number_format($hashtag['usage_count']); ?> posts</p>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="suggestions-section">
                <h2 class="section-title">Suggested For You</h2>
                <div class="suggestion-list">
                    <?php foreach ($suggestedUsers as $user): ?>
                        <div class="suggestion-item">
                            <a href="profile.php?user_id=<?php echo $user['user_id']; ?>">
                                <img src="<?php echo htmlspecialchars($user['avatar_url']); ?>" alt="<?php echo htmlspecialchars($user['firstname']); ?>" class="suggestion-avatar">
                            </a>
                            <div class="suggestion-info">
                                <a href="profile.php?user_id=<?php echo $user['user_id']; ?>" style="text-decoration: none; color: inherit;">
                                    <h3 class="suggestion-name"><?php echo htmlspecialchars($user['firstname'] . ' ' . $user['lastname']); ?></h3>
                                </a>
                                <p class="suggestion-handle">@<?php echo htmlspecialchars($user['username']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </aside>
    </div>
    <script>
    function toggleComments(postId) {
        const section = document.getElementById('comments-' + postId);
        if (section.style.display === 'none') {
            section.style.display = 'block';
        } else {
            section.style.display = 'none';
        }
    }
    </script>
</body>
</html>

