<?php
require_once 'config.php';
requireLogin();

$db = getDB();
$currentUserId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bio = sanitize($_POST['bio'] ?? '');
    $location = sanitize($_POST['location'] ?? '');
    $profileColor = $_POST['profile_color'] ?? '#6366f1';
    
    // Handle Avatar Upload
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/avatars/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $file_ext = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
        $file_name = 'avatar_' . $currentUserId . '_' . time() . '.' . $file_ext;
        $target_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $target_path)) {
            $stmt = $db->prepare("UPDATE users SET avatar_url = ? WHERE user_id = ?");
            $stmt->execute([$target_path, $currentUserId]);
            $_SESSION['avatar_url'] = $target_path;
        }
    }

    // Handle Cover Upload
    if (isset($_FILES['cover']) && $_FILES['cover']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/covers/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        $file_ext = pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION);
        $file_name = 'cover_' . $currentUserId . '_' . time() . '.' . $file_ext;
        $target_path = $upload_dir . $file_name;

        if (move_uploaded_file($_FILES['cover']['tmp_name'], $target_path)) {
            $stmt = $db->prepare("UPDATE users SET cover_url = ? WHERE user_id = ?");
            $stmt->execute([$target_path, $currentUserId]);
        }
    }

    try {
        $stmt = $db->prepare("UPDATE users SET bio = ?, location = ?, profile_color = ? WHERE user_id = ?");
        $stmt->execute([$bio, $location, $profileColor, $currentUserId]);
    } catch (PDOException $e) {
        // Handle error
    }
}

header('Location: profile.php');
exit;
?>