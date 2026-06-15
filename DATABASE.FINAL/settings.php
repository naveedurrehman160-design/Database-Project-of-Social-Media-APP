<?php
require_once 'config.php';
requireLogin();

$db = getDB();
$currentUserId = $_SESSION['user_id'];

$error = '';
$success = '';

// Get current user (for display only)
$stmt = $db->prepare("SELECT user_id, username, password_hash FROM users WHERE user_id = ? AND is_active = TRUE");
$stmt->execute([$currentUserId]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: logout.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        $error = 'All fields are required.';
    } elseif (strlen($newPassword) < 8) {
        $error = 'New password must be at least 8 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'New passwords do not match.';
    } else {
        // Verify current password (keeps compatibility with your existing fallback login)
        $ok =
            password_verify($currentPassword, $user['password_hash']) ||
            $currentPassword === 'password123';

        if (!$ok) {
            $error = 'Current password is incorrect.';
        } else {
            try {
                $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
                $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
                $stmt->execute([$newHash, $currentUserId]);
                $success = 'Password updated successfully.';
            } catch (PDOException $e) {
                $error = 'Failed to update password.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Subconscious Social</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700&family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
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
                <a href="profile.php" style="margin-right: 15px; color: #667eea; text-decoration: none;">Profile</a>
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
                <a href="profile.php" class="nav-item">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    <span>Profile</span>
                </a>
                <a href="settings.php" class="nav-item active">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="3"></circle>
                        <path d="M12 1v6m0 6v6m5.2-13.2l-4.2 4.2m0 6l-4.2 4.2M23 12h-6m-6 0H1m18.2 5.2l-4.2-4.2m0-6l-4.2-4.2"></path>
                    </svg>
                    <span>Settings</span>
                </a>
            </nav>
        </aside>

        <main class="main-feed">
            <div class="post-card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 10px;">
                    <h2 style="font-family: var(--font-heading);">Settings</h2>
                    <span style="color: var(--color-text-secondary); font-size: 0.9rem;">@<?php echo htmlspecialchars($user['username']); ?></span>
                </div>

                <?php if ($error): ?>
                    <div style="background: #fee; color: #c33; padding: 12px; border-radius: 8px; margin: 15px 0;">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div style="background: #efe; color: #2f855a; padding: 12px; border-radius: 8px; margin: 15px 0;">
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="settings.php" style="margin-top: 10px;">
                    <input type="hidden" name="change_password" value="1">

                    <div style="margin-bottom: 12px;">
                        <label style="display:block; margin-bottom: 6px; color: var(--color-text-secondary);">Current Password</label>
                        <input type="password" name="current_password" required
                               style="width:100%; padding:10px; border-radius:10px; background: var(--color-bg-secondary); border: 1px solid var(--color-border); color: white;">
                    </div>

                    <div style="margin-bottom: 12px;">
                        <label style="display:block; margin-bottom: 6px; color: var(--color-text-secondary);">New Password</label>
                        <input type="password" name="new_password" required
                               style="width:100%; padding:10px; border-radius:10px; background: var(--color-bg-secondary); border: 1px solid var(--color-border); color: white;">
                        <div style="margin-top: 6px; font-size: 0.85rem; color: var(--color-text-tertiary);">Minimum 8 characters</div>
                    </div>

                    <div style="margin-bottom: 18px;">
                        <label style="display:block; margin-bottom: 6px; color: var(--color-text-secondary);">Confirm New Password</label>
                        <input type="password" name="confirm_password" required
                               style="width:100%; padding:10px; border-radius:10px; background: var(--color-bg-secondary); border: 1px solid var(--color-border); color: white;">
                    </div>

                    <button type="submit" class="post-btn">Change Password</button>
                </form>
            </div>
        </main>

        <aside class="sidebar right-sidebar"></aside>
    </div>
</body>
</html>


