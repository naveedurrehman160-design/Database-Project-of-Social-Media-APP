<?php
require_once 'config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstname = trim($_POST['firstname'] ?? '');
    $lastname = trim($_POST['lastname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm-password'] ?? '';
    $bio = trim($_POST['bio'] ?? '');
    $location = trim($_POST['location'] ?? '');
    
    // Validation
    if (empty($firstname) || empty($lastname) || empty($username) || empty($email) || empty($password)) {
        $error = 'All required fields must be filled';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    } else {
        $db = getDB();
        
        try {
            // Check if username exists
            $stmt = $db->prepare("SELECT user_id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $error = 'Username already exists. Please choose another.';
            } else {
                // Check if email exists
                $stmt = $db->prepare("SELECT user_id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $error = 'Email already exists. Please use another email.';
                } else {
                    // Create user
                    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $db->prepare("
                        INSERT INTO users (firstname, lastname, username, email, password_hash, bio, location)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        sanitize($firstname),
                        sanitize($lastname),
                        sanitize($username),
                        sanitize($email),
                        $passwordHash,
                        sanitize($bio),
                        sanitize($location)
                    ]);
                    
                    $success = 'Registration successful! You can now login.';
                    // Clear form
                    $_POST = [];
                }
            }
        } catch (PDOException $e) {
            $error = 'Registration failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Subconscious Social</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="auth.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700&family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-branding">
            <div class="branding-content">
                <a href="login.php" style="text-decoration: none;"><h1 class="brand-logo">Subconscious Social</h1></a>
                <p class="brand-tagline">Join the community</p>
            </div>
        </div>

        <div class="auth-form-container">
            <div class="auth-form-wrapper">
                <div class="auth-header">
                    <h2 class="auth-title">Create Account</h2>
                    <p class="auth-subtitle">Sign up to get started</p>
                </div>

                <?php if ($error): ?>
                    <div style="background: #fee; color: #c33; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div style="background: #efe; color: #3c3; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>

                <form class="auth-form" method="POST" action="register.php">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="firstname" class="form-label">First Name</label>
                            <input type="text" id="firstname" name="firstname" class="form-input" placeholder="First name" required value="<?php echo htmlspecialchars($_POST['firstname'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="lastname" class="form-label">Last Name</label>
                            <input type="text" id="lastname" name="lastname" class="form-input" placeholder="Last name" required value="<?php echo htmlspecialchars($_POST['lastname'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" id="username" name="username" class="form-input" placeholder="Choose a username" required value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" class="form-input" placeholder="Enter your email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" id="password" name="password" class="form-input" placeholder="Create a password (min 8 characters)" required>
                    </div>

                    <div class="form-group">
                        <label for="confirm-password" class="form-label">Confirm Password</label>
                        <input type="password" id="confirm-password" name="confirm-password" class="form-input" placeholder="Confirm your password" required>
                    </div>

                    <div class="form-group">
                        <label for="bio" class="form-label">Bio (Optional)</label>
                        <textarea id="bio" name="bio" class="form-input" rows="3" placeholder="Tell us about yourself"><?php echo htmlspecialchars($_POST['bio'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="location" class="form-label">Location (Optional)</label>
                        <input type="text" id="location" name="location" class="form-input" placeholder="Your location" value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>">
                    </div>

                    <button type="submit" class="auth-btn primary">Create Account</button>
                </form>

                <div class="auth-footer">
                    <p>Already have an account? <a href="login.php" class="auth-link">Sign in</a></p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>