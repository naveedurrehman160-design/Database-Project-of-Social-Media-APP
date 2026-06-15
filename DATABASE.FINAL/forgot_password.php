<?php
require_once 'config.php';

// If already logged in, send to home.
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';
$resetLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');

    if ($identifier === '') {
        $error = 'Please enter your email or username.';
    } else {
        $db = getDB();

        try {
            // Find user by email OR username
            $stmt = $db->prepare("
                SELECT user_id
                FROM users
                WHERE is_active = TRUE
                  AND (email = ? OR username = ?)
                LIMIT 1
            ");
            $stmt->execute([$identifier, $identifier]);
            $userId = $stmt->fetchColumn();

            // Always show a success-ish message to keep it simple and avoid user enumeration.
            $success = 'If the account exists, a reset link has been generated.';

            if ($userId) {
                // Create a token (shown on screen; no email sending in this simple project)
                $token = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);

                // Clean up old tokens for this user (optional hygiene)
                $stmt = $db->prepare("DELETE FROM password_resets WHERE user_id = ?");
                $stmt->execute([(int)$userId]);

                // Insert reset row (30 minutes expiry)
                $stmt = $db->prepare("
                    INSERT INTO password_resets (user_id, token_hash, expires_at)
                    VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))
                ");
                $stmt->execute([(int)$userId, $tokenHash]);

                $resetLink = 'reset_password.php?token=' . urlencode($token);
            }
        } catch (Exception $e) {
            $error = 'Request failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Subconscious Social</title>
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
                <p class="brand-tagline">Reset your password</p>
            </div>
        </div>

        <div class="auth-form-container">
            <div class="auth-form-wrapper">
                <div class="auth-header">
                    <h2 class="auth-title">Forgot Password</h2>
                    <p class="auth-subtitle">Enter your email or username to get a reset link</p>
                </div>

                <?php if ($error): ?>
                    <div style="background:#fee;color:#c33;padding:12px;border-radius:8px;margin-bottom:20px;">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div style="background:#efe;color:#2f855a;padding:12px;border-radius:8px;margin-bottom:20px;">
                        <?php echo htmlspecialchars($success); ?>
                        <?php if ($resetLink): ?>
                            <div style="margin-top:10px;">
                                <div style="font-size:0.9rem; color:#14532d; margin-bottom:6px;">Reset link (shown here because we are not sending emails):</div>
                                <a class="auth-link" href="<?php echo htmlspecialchars($resetLink); ?>"><?php echo htmlspecialchars($resetLink); ?></a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <form class="auth-form" method="POST" action="forgot_password.php">
                    <div class="form-group">
                        <label for="identifier" class="form-label">Email or Username</label>
                        <div class="input-wrapper">
                            <input type="text" id="identifier" name="identifier" class="form-input"
                                   placeholder="Enter email or username" required
                                   value="<?php echo htmlspecialchars($_POST['identifier'] ?? ''); ?>">
                        </div>
                    </div>

                    <button type="submit" class="auth-btn primary">Generate Reset Link</button>
                </form>

                <div class="auth-footer">
                    <p>
                        Remembered your password?
                        <a href="login.php" class="auth-link">Sign in</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>


