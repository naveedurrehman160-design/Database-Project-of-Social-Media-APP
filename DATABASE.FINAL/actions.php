<?php
require_once 'config.php';
requireLogin();

$db = getDB();
$currentUserId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$postId = $_POST['post_id'] ?? null;

if (!$postId) {
    header('Location: index.php');
    exit;
}

try {
    if ($action === 'like') {
        // Use the procedure from schema
        $stmt = $db->prepare("CALL like_post(?, ?)");
        $stmt->execute([$currentUserId, $postId]);
    } 
    elseif ($action === 'repost') {
        // Insert into shares table
        $stmt = $db->prepare("INSERT INTO shares (user_id, post_id) VALUES (?, ?)");
        $stmt->execute([$currentUserId, $postId]);
    }
    elseif ($action === 'comment') {
        $content = trim($_POST['content'] ?? '');
        if (!empty($content)) {
            $stmt = $db->prepare("INSERT INTO comments (post_id, user_id, content) VALUES (?, ?, ?)");
            $stmt->execute([$postId, $currentUserId, sanitize($content)]);
        }
    }
    elseif ($action === 'delete_post') {
        // Only the post owner (or admin) can delete a post.
        $stmt = $db->prepare("SELECT user_id FROM posts WHERE post_id = ? AND is_deleted = FALSE");
        $stmt->execute([$postId]);
        $ownerId = $stmt->fetchColumn();

        if ($ownerId && ((int)$ownerId === (int)$currentUserId || isAdmin())) {
            $stmt = $db->prepare("UPDATE posts SET is_deleted = TRUE WHERE post_id = ?");
            $stmt->execute([$postId]);
        }
    }
    elseif ($action === 'follow') {
        $followingId = $_POST['user_id'] ?? null;
        if ($followingId && $followingId != $currentUserId) {
            $stmt = $db->prepare("CALL follow_user(?, ?)");
            $stmt->execute([$currentUserId, $followingId]);
        }
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
        exit;
    }
    elseif ($action === 'unfollow') {
        $followingId = $_POST['user_id'] ?? null;
        if ($followingId) {
            $stmt = $db->prepare("CALL unfollow_user(?, ?)");
            $stmt->execute([$currentUserId, $followingId]);
        }
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
        exit;
    }
} catch (PDOException $e) {
    // Ignore errors for now or handle them
}

header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
exit;
?>
