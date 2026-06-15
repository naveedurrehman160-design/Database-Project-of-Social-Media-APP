<?php
require_once 'config.php';
requireAdmin();

$db = getDB();

// Handle user deletion
if (isset($_GET['delete_user'])) {
    $userId = (int)$_GET['delete_user'];
    if ($userId != $_SESSION['user_id']) {
        $stmt = $db->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->execute([$userId]);
    }
    header('Location: admin.php');
    exit;
}

// Get all users
$stmt = $db->query("SELECT user_id, username, email, firstname, lastname, is_active, created_at FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();

// Get stats
$stats = [
    'users' => $db->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'posts' => $db->query("SELECT COUNT(*) FROM posts")->fetchColumn(),
    'comments' => $db->query("SELECT COUNT(*) FROM comments")->fetchColumn(),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Subconscious Social</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .admin-container { padding: 40px; max-width: 1200px; margin: 0 auto; }
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 40px; }
        .stat-card { background: var(--color-bg-secondary); padding: 20px; border-radius: 15px; text-align: center; border: 1px solid var(--color-border); }
        .stat-number { font-size: 2rem; font-weight: 700; color: var(--color-primary); }
        .user-table { width: 100%; border-collapse: collapse; background: var(--color-bg-secondary); border-radius: 15px; overflow: hidden; border: 1px solid var(--color-border); }
        .user-table th, .user-table td { padding: 15px; text-align: left; border-bottom: 1px solid var(--color-border); color: white; }
        .user-table th { background: rgba(255,255,255,0.05); color: var(--color-text-secondary); }
        .delete-link { color: #ef4444; text-decoration: none; font-weight: 600; }
        .delete-link:hover { text-decoration: underline; }
    </style>
</head>
<body style="background: var(--color-bg-primary); color: white;">
    <div class="admin-container">
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px;">
            <h1>Admin Dashboard</h1>
            <a href="index.php" class="post-btn" style="text-decoration: none;">Back to Site</a>
        </header>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['users']; ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['posts']; ?></div>
                <div class="stat-label">Total Posts</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['comments']; ?></div>
                <div class="stat-label">Total Comments</div>
            </div>
        </div>

        <h2 style="margin-bottom: 20px;">Manage Users</h2>
        <table class="user-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Joined</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                <tr>
                    <td><?php echo $user['user_id']; ?></td>
                    <td><?php echo htmlspecialchars($user['firstname'] . ' ' . $user['lastname']); ?></td>
                    <td>@<?php echo htmlspecialchars($user['username']); ?></td>
                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                    <td>
                        <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                            <a href="admin.php?delete_user=<?php echo $user['user_id']; ?>" class="delete-link" onclick="return confirm('Are you sure you want to delete this user?')">Delete</a>
                        <?php else: ?>
                            <span style="color: #64748b;">(You)</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>