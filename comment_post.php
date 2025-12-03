<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);
$post_id = intval($data['post_id'] ?? 0);
$comment = trim($data['comment'] ?? '');

if (!$post_id || !$comment) {
    echo json_encode(['success' => false, 'error' => 'Missing post ID or comment']);
    exit;
}

// Optional: CSRF token check
if (!isset($data['csrf_token']) || $data['csrf_token'] !== $_SESSION['csrf_token']) {
    echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
    exit;
}

try {
    // Check if post exists
    $stmt = $pdo->prepare("SELECT id FROM posts WHERE id=?");
    $stmt->execute([$post_id]);
    $post = $stmt->fetch();
    if (!$post) {
        echo json_encode(['success' => false, 'error' => 'Post not found']);
        exit;
    }

    // Insert comment
    $stmt = $pdo->prepare("INSERT INTO post_comments (post_id, user_id, comment) VALUES (?, ?, ?)");
    $stmt->execute([$post_id, $user_id, $comment]);

    // Update post comment count
    $stmt = $pdo->prepare("UPDATE posts SET comments_count = comments_count + 1 WHERE id=?");
    $stmt->execute([$post_id]);

    // Get updated comment count securely
    $stmt = $pdo->prepare("SELECT comments_count FROM posts WHERE id=?");
    $stmt->execute([$post_id]);
    $comments_count = $stmt->fetchColumn();

    echo json_encode(['success' => true, 'comments_count' => $comments_count]);
} catch (Exception $e) {
    // Log server-side instead of sending raw error
    error_log("Create comment error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Server error']);
}
