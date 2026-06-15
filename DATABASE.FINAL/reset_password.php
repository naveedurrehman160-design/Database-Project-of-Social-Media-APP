<?php
require_once 'config.php';

// If already logged in, send to home.
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$token = $_GET['token'] ?? '';
$error = '';
$success = '';
$valid = false;
$username = '';

if ($token !== '') {
    $db = getDB();
    try {
        $tokenHash = hash('sha256', $token);
        $stmt = $db->prepare("
            SELECT pr.reset_id, pr.user_id, u.username
            FROM password_resets pr
            INNER JOIN users u ON pr.user_id = u.user_id
            WHERE pr.token_hash = ?
              AND pr.used_at IS NULL
              AND pr.expires_at > NOW()
            ORDER BY pr.created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$tokenHash]);
        $row = $stmt->fetch();
        if ($row) {
            $valid = true;
            $username = $row['username'];
        } else {
            $error = 'Invalid or expired reset link.';
        }
    } catch (Exception $e) {
        $error = 'Unable to verify reset link.';
    }
} else {
    $error = 'Missing reset token.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid) {
    $newPassword = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (strlen($newPassword) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($newPassword !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $db = getDB();
            $tokenHash = hash('sha256', $token);

            // Re-check row (prevents using stale/expired token)
            $stmt = $db->prepare("
                SELECT reset_id, user_id
                FROM password_resets
                WHERE token_hash = ?
                  AND used_at IS NULL
                  AND expires_at > NOW()
                LIMIT 1
            ");
            $stmt->execute([$tokenHash]);
            $reset = $stmt->fetch();

            if (!$reset) {
                $valid = false;
                $error = 'Invalid or expired reset link.';
            } else {
                $hash = password_hash($newPassword, PASSWORD_BCRYPT);

                $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
                $stmt->execute([$hash, (int)$reset['user_id']]);

                $stmt = $db->prepare("UPDATE password_resets SET used_at = NOW() WHERE reset_id = ?");
                $stmt->execute([(int)$reset['reset_id']]);

                $success = 'Password updated successfully. You can now sign in.';
                $valid = false;
            }
        } catch (Exception $e) {
            $error = 'Failed to reset password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Subconscious Social</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="auth.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700&family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-branding">
            <div class="branding-content">
                <a href="login.php" style="text-decoration: none;">
                    <h1 class="brand-logo">Subconscious Social</h1>
                </a>
                <p class="brand-tagline">Choose a new password</p>
            </div>
        </div>

        <div class="auth-form-container">
            <div class="auth-form-wrapper">
                <div class="auth-header">
                    <h2 class="auth-title">Reset Password</h2>
                    <?php if ($username): ?>
                        <p class="auth-subtitle">Resetting password for @<?php echo htmlspecialchars($username); ?></p>
                    <?php else: ?>
                        <p class="auth-subtitle">Enter your new password below</p>
                    <?php endif; ?>
                </div>

                <?php if ($error): ?>
                    <div style="background:#fee;color:#c33;padding:12px;border-radius:8px;margin-bottom:20px;">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div style="background:#efe;color:#2f855a;padding:12px;border-radius:8px;margin-bottom:20px;">
                        <?php echo htmlspecialchars($success); ?>
                        <div style="margin-top:10px;">
                            <a href="login.php" class="auth-link">Go to login</a>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($valid): ?>
                    <form class="auth-form" method="POST" action="reset_password.php?token=<?php echo urlencode($token); ?>">
                        <div class="form-group">
                            <label for="new_password" class="form-label">New Password</label>
                            <div class="input-wrapper">
                                <input type="password" id="new_password" name="new_password" class="form-input" placeholder="New password (min 8 chars)" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password" class="form-label">Confirm Password</label>
                            <div class="input-wrapper">
                                <input type="password" id="confirm_password" name="confirm_password" class="form-input" placeholder="Confirm new password" required>
                            </div>
                        </div>

                        <button type="submit" class="auth-btn primary">Update Password</button>
                    </form>
                <?php else: ?>
                    <div class="auth-footer" style="margin-top: 0;">
                        <p>
                            <a href="forgot_password.php" class="auth-link">Generate a new reset link</a>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>


