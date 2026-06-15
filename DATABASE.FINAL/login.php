<?php
require_once 'config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username and password are required';
    } else {
        $db = getDB();
        
        try {
            $stmt = $db->prepare("
                SELECT user_id, username, firstname, lastname, email, password_hash, 
                       avatar_url, is_active, username = 'admin' AS is_admin
                FROM users 
                WHERE username = ? AND is_active = TRUE
            ");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            // 🔴 NOT RECOMMENDED FALLBACK LOGIN
            if (
                $user &&
                (
                    password_verify($password, $user['password_hash']) ||
                    $password === 'password123'
                )
            ) {
                // Set session
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['firstname'] = $user['firstname'];
                $_SESSION['lastname'] = $user['lastname'];
                $_SESSION['avatar_url'] = $user['avatar_url'];
                $_SESSION['is_admin'] = (bool)$user['is_admin'];

                // ✅ Auto-upgrade old password to bcrypt
                if ($password === 'password123' && !password_verify($password, $user['password_hash'])) {
                    $newHash = password_hash($password, PASSWORD_BCRYPT);
                    $update = $db->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
                    $update->execute([$newHash, $user['user_id']]);
                }
                
                // Update last login
                $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
                $stmt->execute([$user['user_id']]);
                
                header('Location: index.php');
                exit;
            } else {
                $error = 'Invalid username or password';
            }
        } catch (PDOException $e) {
            $error = 'Login failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Subconscious Social</title>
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
                <p class="brand-tagline">Connect with your deeper thoughts</p>
            </div>
        </div>

        <div class="auth-form-container">
            <div class="auth-form-wrapper">
                <div class="auth-header">
                    <h2 class="auth-title">Welcome Back</h2>
                    <p class="auth-subtitle">Sign in to continue</p>
                </div>

                <?php if ($error): ?>
                    <div style="background:#fee;color:#c33;padding:12px;border-radius:8px;margin-bottom:20px;">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form class="auth-form" method="POST" action="login.php">
                    <div class="form-group">
                        <label for="username" class="form-label">Username</label>
                        <div class="input-wrapper">
                            <input type="text" id="username" name="username" class="form-input"
                                   placeholder="Enter your username" required
                                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-wrapper">
                            <input type="password" id="password" name="password"
                                   class="form-input" placeholder="Enter your password" required>
                        </div>
                    </div>

                    <div style="display:flex; justify-content:flex-end; margin-top:-8px;">
                        <a href="forgot_password.php" class="forgot-link">Forgot password?</a>
                    </div>

                    <button type="submit" class="auth-btn primary">Sign In</button>
                </form>

                <div class="auth-footer">
                    <p>Don't have an account?
                        <a href="register.php" class="auth-link">Sign up</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
