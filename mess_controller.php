<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

$userId = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

switch ($action) {
    // 📨 FETCH MESSAGES (private or public)
    case 'fetch':
        $targetId = isset($_GET['target_id']) ? (int)$_GET['target_id'] : null;

        if ($targetId) {
            // Fetch private conversation (both directions)
            $stmt = $pdo->prepare("
                SELECT 
                    m.id, 
                    m.sender_id, 
                    m.receiver_id, 
                    m.message, 
                    m.timestamp,
                    u.username, 
                    u.avatar
                FROM messages m
                JOIN users u ON m.sender_id = u.id
                WHERE 
                    (m.sender_id = :me AND m.receiver_id = :them)
                    OR 
                    (m.sender_id = :them AND m.receiver_id = :me)
                ORDER BY m.id ASC
            ");
            $stmt->execute(['me' => $userId, 'them' => $targetId]);
        } else {
            // Fetch public chat (receiver_id IS NULL)
            $stmt = $pdo->prepare("
                SELECT 
                    m.id, 
                    m.sender_id, 
                    m.message, 
                    m.timestamp,
                    u.username, 
                    u.avatar
                FROM messages m
                JOIN users u ON m.sender_id = u.id
                WHERE m.receiver_id IS NULL
                ORDER BY m.id ASC
            ");
            $stmt->execute();
        }

        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($messages as &$msg) {
            if (empty($msg['avatar'])) {
                $msg['avatar'] = 'https://via.placeholder.com/40';
            }
            // ✨ SANITIZE OUTPUT
            $msg['username'] = htmlspecialchars($msg['username'], ENT_QUOTES, 'UTF-8');
            $msg['message'] = htmlspecialchars($msg['message'], ENT_QUOTES, 'UTF-8');
        }

        echo json_encode($messages);
        break;

    // 📝 SEND MESSAGE
    case 'send':
        $message = trim($_POST['message'] ?? '');
        $receiverId = !empty($_POST['target_id']) ? (int)$_POST['target_id'] : null;

        if ($message === '') {
            echo json_encode(['status' => 'empty']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmt->execute([$userId, $receiverId, $message]);
        echo json_encode(['status' => 'success']);
        break;

    // 👥 FETCH USERS
    case 'users':
        $stmt = $pdo->prepare("SELECT id, username, avatar FROM users WHERE id != ?");
        $stmt->execute([$userId]);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($users as &$user) {
            if (empty($user['avatar'])) {
                $user['avatar'] = 'https://via.placeholder.com/40';
            }
            // ✨ SANITIZE OUTPUT
            $user['username'] = htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8');
        }

        echo json_encode($users);
        break;

    // 🚫 INVALID ACTION
    default:
        echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
        break;
}
?>
