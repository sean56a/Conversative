<?php
session_start();
require 'db.php'; // PDO connection

header("Content-Type: application/json");

// --- Check if user is logged in ---
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];

// --- Use $_POST since JS sends FormData ---
$action  = $_POST['action'] ?? '';
$post_id = (int) ($_POST['post_id'] ?? 0); // cast to int for safety
$content = trim($_POST['content'] ?? '');

if (!$post_id || !in_array($action, ['like', 'share', 'comment'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

try {
    // --- LIKE ---
    if ($action === 'like') {
        $stmt = $pdo->prepare("SELECT 1 FROM post_likes WHERE post_id=? AND user_id=?");
        $stmt->execute([$post_id, $user_id]);
        $alreadyLiked = $stmt->fetchColumn();

        if ($alreadyLiked) {
            // Unlike
            $stmt = $pdo->prepare("DELETE FROM post_likes WHERE post_id=? AND user_id=?");
            $stmt->execute([$post_id, $user_id]);

            $stmt = $pdo->prepare("UPDATE posts SET likes_count = GREATEST(likes_count - 1, 0) WHERE id=?");
            $stmt->execute([$post_id]);

            $countStmt = $pdo->prepare("SELECT likes_count FROM posts WHERE id=?");
            $countStmt->execute([$post_id]);
            $count = (int) $countStmt->fetchColumn();

            echo json_encode(['success' => true, 'liked' => false, 'likes_count' => $count]);
            exit;
        } else {
            // Like
            $stmt = $pdo->prepare("INSERT INTO post_likes (post_id, user_id, liked_at) VALUES (?, ?, NOW())");
            $stmt->execute([$post_id, $user_id]);

            $stmt = $pdo->prepare("UPDATE posts SET likes_count = likes_count + 1 WHERE id=?");
            $stmt->execute([$post_id]);

            $countStmt = $pdo->prepare("SELECT likes_count FROM posts WHERE id=?");
            $countStmt->execute([$post_id]);
            $count = (int) $countStmt->fetchColumn();

            echo json_encode(['success' => true, 'liked' => true, 'likes_count' => $count]);
            exit;
        }
    }

    // --- SHARE ---
    if ($action === 'share') {
        $stmt = $pdo->prepare("SELECT 1 FROM post_shares WHERE post_id=? AND user_id=?");
        $stmt->execute([$post_id, $user_id]);
        if ($stmt->fetchColumn()) {
            echo json_encode(['success' => false, 'error' => 'You already shared this post']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO post_shares (post_id, user_id, shared_at) VALUES (?, ?, NOW())");
        $stmt->execute([$post_id, $user_id]);

        $stmt = $pdo->prepare("UPDATE posts SET shares_count = shares_count + 1 WHERE id=?");
        $stmt->execute([$post_id]);

        $countStmt = $pdo->prepare("SELECT shares_count FROM posts WHERE id=?");
        $countStmt->execute([$post_id]);
        $count = (int) $countStmt->fetchColumn();

        echo json_encode(['success' => true, 'shares_count' => $count]);
        exit;
    }

    // --- COMMENT ---
    if ($action === 'comment') {
        if (!$content) {
            echo json_encode(['success' => false, 'error' => 'Comment cannot be empty']);
            exit;
        }

        if (strlen($content) > 1000) {
            echo json_encode(['success' => false, 'error' => 'Comment too long']);
            exit;
        }

        // Insert comment
        $stmt = $pdo->prepare("INSERT INTO comments (post_id, user_id, comment, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$post_id, $user_id, $content]);
        $comment_id = $pdo->lastInsertId();

        // Update count
        $countStmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM comments WHERE post_id = ?");
        $countStmt->execute([$post_id]);
        $comments_count = (int) $countStmt->fetch(PDO::FETCH_ASSOC)['cnt'];

        // Return the new comment
        $stmt = $pdo->prepare("
            SELECT c.comment, c.created_at, u.first_name, u.last_name, u.avatar AS user_avatar
            FROM comments c
            JOIN users u ON c.user_id = u.id
            WHERE c.id = ?
        ");
        $stmt->execute([$comment_id]);
        $comment = $stmt->fetch(PDO::FETCH_ASSOC);

        // Note: escape $comment['comment'] on output to prevent XSS
        echo json_encode(['success' => true, 'comment' => $comment, 'comments_count' => $comments_count]);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Unknown error']);
} catch (PDOException $e) {
    // For production, consider logging $e->getMessage() instead of returning it
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
