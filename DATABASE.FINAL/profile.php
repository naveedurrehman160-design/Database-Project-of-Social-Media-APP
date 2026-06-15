<?php
require_once 'config.php';
requireLogin();

$db = getDB();
$currentUserId = $_SESSION['user_id'];

// Get profile user ID (default to current user)
$profileUserId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : $currentUserId;
$isOwnProfile = ($profileUserId == $currentUserId);

// Get profile user
$stmt = $db->prepare("
    SELECT u.*,
           (SELECT COUNT(*) FROM posts WHERE user_id = u.user_id AND is_deleted = FALSE) as posts_count,
           (SELECT COUNT(*) FROM follows WHERE following_id = u.user_id) as followers_count,
           (SELECT COUNT(*) FROM follows WHERE follower_id = u.user_id) as following_count
    FROM users u
    WHERE u.user_id = ? AND u.is_active = TRUE
");
$stmt->execute([$profileUserId]);
$profileUser = $stmt->fetch();

if (!$profileUser) {
    header('Location: index.php');
    exit;
}

// Check if following
$stmt = $db->prepare("SELECT COUNT(*) FROM follows WHERE follower_id = ? AND following_id = ?");
$stmt->execute([$currentUserId, $profileUserId]);
$isFollowing = $stmt->fetchColumn() > 0;

// Handle follow/unfollow
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['follow_action']) && !$isOwnProfile) {
    if ($_POST['follow_action'] === 'follow') {
        $stmt = $db->prepare("INSERT INTO follows (follower_id, following_id) VALUES (?, ?)");
        $stmt->execute([$currentUserId, $profileUserId]);
    } else {
        $stmt = $db->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?");
        $stmt->execute([$currentUserId, $profileUserId]);
    }
    header('Location: profile.php?user_id=' . $profileUserId);
    exit;
}

// Get user's posts
$stmt = $db->prepare("
    SELECT p.*, u.username, u.firstname, u.lastname, u.avatar_url
    FROM posts p
    INNER JOIN users u ON p.user_id = u.user_id
    WHERE p.user_id = ? AND p.is_deleted = FALSE
    ORDER BY p.created_at DESC
");
$stmt->execute([$profileUserId]);
$userPosts = $stmt->fetchAll();

// Get followers
$stmt = $db->prepare("
    SELECT u.user_id, u.username, u.firstname, u.lastname, u.avatar_url
    FROM users u
    INNER JOIN follows f ON u.user_id = f.follower_id
    WHERE f.following_id = ?
    ORDER BY f.created_at DESC
    LIMIT 20
");
$stmt->execute([$profileUserId]);
$followers = $stmt->fetchAll();

// Get following
$stmt = $db->prepare("
    SELECT u.user_id, u.username, u.firstname, u.lastname, u.avatar_url
    FROM users u
    INNER JOIN follows f ON u.user_id = f.following_id
    WHERE f.follower_id = ?
    ORDER BY f.created_at DESC
    LIMIT 20
");
$stmt->execute([$profileUserId]);
$following = $stmt->fetchAll();

function timeAgo($datetime) {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return $diff . 's';
    if ($diff < 3600) return floor($diff / 60) . 'm';
    if ($diff < 86400) return floor($diff / 3600) . 'h';
    if ($diff < 604800) return floor($diff / 86400) . 'd';
    return date('M d', strtotime($datetime));
}

$joinDate = date('F Y', strtotime($profileUser['created_at']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - <?php echo htmlspecialchars($profileUser['firstname']); ?> - Subconscious Social</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="profile.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700&family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --color-primary: <?php echo $profileUser['profile_color'] ?? '#6366f1'; ?>;
            --color-primary-light: <?php echo $profileUser['profile_color'] ?? '#6366f1'; ?>aa;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-left">
                <a href="index.php" style="text-decoration: none; color: inherit;">
                    <h1 class="logo">Subconscious Social</h1>
                </a>
            </div>
            <div class="nav-right">
                <a href="index.php" style="margin-right: 15px; color: #667eea; text-decoration: none;">Home</a>
                <a href="logout.php" style="margin-right: 15px; color: #667eea; text-decoration: none;">Logout</a>
            </div>
        </div>
    </nav>

    <div class="main-container">
        <aside class="sidebar left-sidebar">
            <nav class="sidebar-nav">
                <a href="index.php" class="nav-item">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                    <span>Home</span>
                </a>
                <a href="profile.php" class="nav-item active">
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

        <main class="profile-content">
            <div class="profile-header">
                <div class="profile-cover">
                    <?php if ($isOwnProfile): ?>
                        <form id="cover-upload-form" method="POST" action="update_profile.php" enctype="multipart/form-data" style="margin: 0;">
                            <textarea name="bio" style="display:none;"><?php echo htmlspecialchars($profileUser['bio'] ?? ''); ?></textarea>
                            <input type="hidden" name="location" value="<?php echo htmlspecialchars($profileUser['location'] ?? ''); ?>">
                            <input type="hidden" name="profile_color" value="<?php echo htmlspecialchars($profileUser['profile_color'] ?? '#6366f1'); ?>">
                            <input type="file" id="cover-upload-input" name="cover" accept="image/*" style="display:none;">
                            <img src="<?php echo htmlspecialchars($profileUser['cover_url']); ?>" alt="Cover" class="cover-image" id="cover-click-target" style="cursor:pointer;">
                        </form>
                    <?php else: ?>
                        <img src="<?php echo htmlspecialchars($profileUser['cover_url']); ?>" alt="Cover" class="cover-image">
                    <?php endif; ?>
                </div>
                <div class="profile-info-section">
                    <div class="profile-avatar-wrapper">
                        <?php if ($isOwnProfile): ?>
                            <form id="avatar-upload-form" method="POST" action="update_profile.php" enctype="multipart/form-data" style="margin: 0;">
                                <textarea name="bio" style="display:none;"><?php echo htmlspecialchars($profileUser['bio'] ?? ''); ?></textarea>
                                <input type="hidden" name="location" value="<?php echo htmlspecialchars($profileUser['location'] ?? ''); ?>">
                                <input type="hidden" name="profile_color" value="<?php echo htmlspecialchars($profileUser['profile_color'] ?? '#6366f1'); ?>">
                                <input type="file" id="avatar-upload-input" name="avatar" accept="image/*" style="display:none;">
                                <img src="<?php echo htmlspecialchars($profileUser['avatar_url']); ?>" alt="Profile" class="profile-main-avatar" id="avatar-click-target" style="cursor:pointer;">
                            </form>
                        <?php else: ?>
                            <img src="<?php echo htmlspecialchars($profileUser['avatar_url']); ?>" alt="Profile" class="profile-main-avatar">
                        <?php endif; ?>
                    </div>
                    <div class="profile-actions">
                        <?php if ($isOwnProfile): ?>
                            <button type="button" class="edit-profile-btn" onclick="document.getElementById('edit-modal').style.display='flex'">Edit Profile</button>
                        <?php elseif (!$isOwnProfile): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="follow_action" value="<?php echo $isFollowing ? 'unfollow' : 'follow'; ?>">
                                <button type="submit" class="edit-profile-btn" style="background: <?php echo $isFollowing ? 'var(--color-primary)' : 'transparent'; ?>; color: <?php echo $isFollowing ? '#fff' : 'var(--color-primary)'; ?>;">
                                    <?php echo $isFollowing ? 'Following' : 'Follow'; ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Edit Profile Modal -->
                <?php if ($isOwnProfile): ?>
                <div id="edit-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 2000; justify-content: center; align-items: center;">
                    <div style="background: var(--color-surface); padding: 30px; border-radius: 20px; width: 100%; max-width: 500px; box-shadow: var(--shadow-lg);">
                        <h2 style="margin-bottom: 20px; color: var(--color-text-primary);">Edit Profile</h2>
                        <form method="POST" action="update_profile.php" enctype="multipart/form-data">
                            <div style="margin-bottom: 15px;">
                                <label style="display: block; margin-bottom: 5px; color: var(--color-text-secondary);">Bio</label>
                                <textarea name="bio" class="form-input" style="width: 100%; height: 80px; padding: 10px; border-radius: 10px; background: var(--color-bg-secondary); border: 1px solid var(--color-border); color: white;"><?php echo htmlspecialchars($profileUser['bio']); ?></textarea>
                            </div>
                            <div style="margin-bottom: 15px;">
                                <label style="display: block; margin-bottom: 5px; color: var(--color-text-secondary);">Location</label>
                                <input type="text" name="location" value="<?php echo htmlspecialchars($profileUser['location']); ?>" style="width: 100%; padding: 10px; border-radius: 10px; background: var(--color-bg-secondary); border: 1px solid var(--color-border); color: white;">
                            </div>
                            <div style="margin-bottom: 15px;">
                                <label style="display: block; margin-bottom: 5px; color: var(--color-text-secondary);">Profile Picture</label>
                                <input type="file" name="avatar" accept="image/*" style="width: 100%; color: white;">
                            </div>
                            <div style="margin-bottom: 15px;">
                                <label style="display: block; margin-bottom: 5px; color: var(--color-text-secondary);">Cover Photo</label>
                                <input type="file" name="cover" accept="image/*" style="width: 100%; color: white;">
                            </div>
                            <div style="margin-bottom: 15px;">
                                <label style="display: block; margin-bottom: 5px; color: var(--color-text-secondary);">Profile Color (Accent)</label>
                                <input type="color" name="profile_color" value="<?php echo isset($profileUser['profile_color']) ? $profileUser['profile_color'] : '#6366f1'; ?>" style="width: 100%; height: 40px; border: none; border-radius: 10px; cursor: pointer;">
                            </div>
                            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                                <button type="button" class="edit-profile-btn" onclick="document.getElementById('edit-modal').style.display='none'">Cancel</button>
                                <button type="submit" class="post-btn">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endif; ?>
                <div class="profile-details">
                    <h1 class="profile-name"><?php echo htmlspecialchars($profileUser['firstname'] . ' ' . $profileUser['lastname']); ?></h1>
                    <p class="profile-username">@<?php echo htmlspecialchars($profileUser['username']); ?></p>
                    <?php if ($profileUser['bio']): ?>
                        <p class="profile-bio"><?php echo nl2br(htmlspecialchars($profileUser['bio'])); ?></p>
                    <?php endif; ?>
                    <div class="profile-meta">
                        <?php if ($profileUser['location']): ?>
                            <span class="meta-item">📍 <?php echo htmlspecialchars($profileUser['location']); ?></span>
                        <?php endif; ?>
                        <span class="meta-item">📅 Joined <?php echo $joinDate; ?></span>
                    </div>
                    <div class="profile-stats">
                        <a href="#posts" class="stat-item">
                            <span class="stat-value"><?php echo $profileUser['posts_count']; ?></span>
                            <span class="stat-label">Posts</span>
                        </a>
                        <a href="#followers" class="stat-item">
                            <span class="stat-value"><?php echo number_format($profileUser['followers_count']); ?></span>
                            <span class="stat-label">Followers</span>
                        </a>
                        <a href="#following" class="stat-item">
                            <span class="stat-value"><?php echo number_format($profileUser['following_count']); ?></span>
                            <span class="stat-label">Following</span>
                        </a>
                    </div>
                </div>
            </div>

            <div class="profile-tabs">
                <a href="#posts" class="tab-item active">Posts</a>
                <a href="#followers" class="tab-item">Followers</a>
                <a href="#following" class="tab-item">Following</a>
            </div>

            <div id="posts" class="tab-content active">
                <?php if (empty($userPosts)): ?>
                    <div style="text-align: center; padding: 40px; color: #666;">
                        <p>No posts yet.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($userPosts as $post): ?>
                        <article class="post-card">
                            <div class="post-header">
                                <img src="<?php echo htmlspecialchars($post['avatar_url']); ?>" alt="<?php echo htmlspecialchars($post['firstname']); ?>" class="post-avatar">
                                <div class="post-user-info">
                                    <h3 class="post-username"><?php echo htmlspecialchars($post['firstname'] . ' ' . $post['lastname']); ?></h3>
                                    <p class="post-handle">@<?php echo htmlspecialchars($post['username']); ?> · <?php echo timeAgo($post['created_at']); ?></p>
                                </div>
                                <?php if ($isOwnProfile || isAdmin()): ?>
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
                                    <div class="post-image" style="margin-top: 10px; border-radius: 12px; overflow: hidden;">
                                        <img src="<?php echo htmlspecialchars($post['image_url']); ?>" alt="Post image" style="width: 100%; height: auto;">
                                    </div>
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

                            <!-- Comment Section -->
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
                                $stmt_c = $db->prepare("SELECT c.*, u.firstname, u.lastname, u.avatar_url FROM comments c JOIN users u ON c.user_id = u.user_id WHERE c.post_id = ? AND c.is_deleted = FALSE ORDER BY c.created_at ASC");
                                $stmt_c->execute([$post['post_id']]);
                                $comments = $stmt_c->fetchAll();
                                foreach ($comments as $comment):
                                ?>
                                    <div class="comment" style="display: flex; gap: 10px; margin-bottom: 10px;">
                                        <img src="<?php echo htmlspecialchars($comment['avatar_url']); ?>" alt="" style="width: 32px; height: 32px; border-radius: 50%;">
                                        <div style="background: var(--color-bg-secondary); padding: 8px 12px; border-radius: 12px; flex: 1;">
                                            <p style="font-weight: 600; font-size: 0.85rem; color: var(--color-primary-light);"><?php echo htmlspecialchars($comment['firstname']); ?></p>
                                            <p style="font-size: 0.85rem;"><?php echo htmlspecialchars($comment['content']); ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div id="followers" class="tab-content">
                <div class="user-list">
                    <?php if (empty($followers)): ?>
                        <p style="text-align: center; padding: 40px; color: #666;">No followers yet.</p>
                    <?php else: ?>
                        <?php foreach ($followers as $follower): ?>
                            <div class="user-card">
                                <a href="profile.php?user_id=<?php echo $follower['user_id']; ?>">
                                    <img src="<?php echo htmlspecialchars($follower['avatar_url']); ?>" alt="<?php echo htmlspecialchars($follower['firstname']); ?>" class="user-avatar">
                                </a>
                                <div class="user-info">
                                    <a href="profile.php?user_id=<?php echo $follower['user_id']; ?>" style="text-decoration: none; color: inherit;">
                                        <h3 class="user-name"><?php echo htmlspecialchars($follower['firstname'] . ' ' . $follower['lastname']); ?></h3>
                                    </a>
                                    <p class="user-handle">@<?php echo htmlspecialchars($follower['username']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div id="following" class="tab-content">
                <div class="user-list">
                    <?php if (empty($following)): ?>
                        <p style="text-align: center; padding: 40px; color: #666;">Not following anyone yet.</p>
                    <?php else: ?>
                        <?php foreach ($following as $followed): ?>
                            <div class="user-card">
                                <a href="profile.php?user_id=<?php echo $followed['user_id']; ?>">
                                    <img src="<?php echo htmlspecialchars($followed['avatar_url']); ?>" alt="<?php echo htmlspecialchars($followed['firstname']); ?>" class="user-avatar">
                                </a>
                                <div class="user-info">
                                    <a href="profile.php?user_id=<?php echo $followed['user_id']; ?>" style="text-decoration: none; color: inherit;">
                                        <h3 class="user-name"><?php echo htmlspecialchars($followed['firstname'] . ' ' . $followed['lastname']); ?></h3>
                                    </a>
                                    <p class="user-handle">@<?php echo htmlspecialchars($followed['username']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    <script>
    function toggleComments(postId) {
        const section = document.getElementById('comments-' + postId);
        section.style.display = section.style.display === 'none' ? 'block' : 'none';
    }

    document.querySelectorAll('.tab-item').forEach(tab => {
        tab.addEventListener('click', (e) => {
            e.preventDefault();
            const targetId = tab.getAttribute('href').substring(1);
            
            // Update tabs
            document.querySelectorAll('.tab-item').forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            
            // Update content
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            document.getElementById(targetId).classList.add('active');
        });
    });

    <?php if ($isOwnProfile): ?>
    // Click-to-change avatar/cover (simple upload)
    const avatarTarget = document.getElementById('avatar-click-target');
    const avatarInput = document.getElementById('avatar-upload-input');
    const avatarForm = document.getElementById('avatar-upload-form');

    if (avatarTarget && avatarInput && avatarForm) {
        avatarTarget.addEventListener('click', () => avatarInput.click());
        avatarInput.addEventListener('change', () => {
            if (avatarInput.files && avatarInput.files.length > 0) avatarForm.submit();
        });
    }

    const coverTarget = document.getElementById('cover-click-target');
    const coverInput = document.getElementById('cover-upload-input');
    const coverForm = document.getElementById('cover-upload-form');

    if (coverTarget && coverInput && coverForm) {
        coverTarget.addEventListener('click', () => coverInput.click());
        coverInput.addEventListener('change', () => {
            if (coverInput.files && coverInput.files.length > 0) coverForm.submit();
        });
    }
    <?php endif; ?>
    </script>
</body>
</html>