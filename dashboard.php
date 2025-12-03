<?php
session_start();
require 'db.php'; // PDO connection

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: loginreg.php');
    exit;
}

// ---------- Handle AJAX actions: like_post, create_comment ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_POST['action'];
    $user_id = $_SESSION['user_id'];

    // LIKE TOGGLE
    if ($action === 'like_post') {
        $post_id = intval($_POST['post_id'] ?? 0);
        if ($post_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid post id']);
            exit;
        }

        try {
            $check = $pdo->prepare("SELECT * FROM likes WHERE post_id = ? AND user_id = ? LIMIT 1");
            $check->execute([$post_id, $user_id]);
            $existing = $check->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $del = $pdo->prepare("DELETE FROM likes WHERE post_id = ? AND user_id = ?");
                $del->execute([$post_id, $user_id]);
                $liked = false;
            } else {
                $ins = $pdo->prepare("INSERT INTO likes (post_id, user_id, liked_at) VALUES (?, ?, NOW())");
                $ins->execute([$post_id, $user_id]);
                $liked = true;
            }

            $cnt = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ?");
            $cnt->execute([$post_id]);
            $likes = (int) $cnt->fetchColumn();

            echo json_encode(['success' => true, 'liked' => $liked, 'likes' => $likes]);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    }

    // CREATE COMMENT
    if ($action === 'create_comment') {
        $post_id = intval($_POST['post_id'] ?? 0);
        $content = trim($_POST['content'] ?? '');
        if ($post_id <= 0 || $content === '') {
            echo json_encode(['success' => false, 'message' => 'Invalid input']);
            exit;
        }

        try {
            $ins = $pdo->prepare("INSERT INTO comments (post_id, user_id, comment, created_at) VALUES (?, ?, ?, NOW())");
            $ins->execute([$post_id, $user_id, $content]);

            $lastId = $pdo->lastInsertId();
            $q = $pdo->prepare("SELECT c.*, u.first_name, u.last_name, u.avatar AS user_avatar 
                                FROM comments c 
                                LEFT JOIN users u ON u.id = c.user_id 
                                WHERE c.id = ?");
            $q->execute([$lastId]);
            $comment = $q->fetch(PDO::FETCH_ASSOC);

            echo json_encode(['success' => true, 'comment' => $comment]);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action']);
    exit;
}

// ---------- Fetch current user info ----------
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT first_name, last_name, username, email, avatar, bio, cover_photo FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$avatar = $user['avatar'] ?? 'https://via.placeholder.com/150';
$cover = $user['cover_photo'] ?? null;
$username = $user['username'] ?? 'User';
$theme = $_SESSION['theme'] ?? 'dark';

// ---------- Fetch posts FROM OTHER USERS ----------
$postStmt = $pdo->prepare("
    SELECT 
        p.*, 
        u.first_name, 
        u.last_name, 
        u.avatar AS user_avatar,
        (SELECT COUNT(*) FROM likes l WHERE l.post_id = p.id) AS like_count,
        (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comment_count,
        (SELECT COUNT(*) FROM shares s WHERE s.post_id = p.id) AS share_count
    FROM posts p
    LEFT JOIN users u ON u.id = p.user_id
    WHERE p.user_id != ?   -- exclude current user
    ORDER BY p.created_at DESC
");
$postStmt->execute([$user_id]);
$posts = $postStmt->fetchAll(PDO::FETCH_ASSOC);

// ---------- Fetch recent comments for each post ----------
$commentsByPost = [];
if (!empty($posts)) {
    $postIds = array_column($posts, 'id');
    $q = $pdo->prepare("
        SELECT pc.*, u.first_name, u.last_name, u.avatar AS user_avatar 
        FROM comments pc 
        LEFT JOIN users u ON u.id = pc.user_id 
        WHERE pc.post_id = ? 
        ORDER BY pc.created_at ASC
    ");
    foreach ($postIds as $pid) {
        $q->execute([$pid]);
        $commentsByPost[$pid] = $q->fetchAll(PDO::FETCH_ASSOC);
    }
}

// ---------- Utility: format time ----------
function timeAgo($datetime) {
    date_default_timezone_set('Asia/Manila');
    $timestamp = strtotime($datetime);
    $diff = max(0, time() - $timestamp);

    $seconds = $diff;
    $minutes = round($seconds / 60);
    $hours = round($seconds / 3600);
    $days = round($seconds / 86400);
    $weeks = round($seconds / 604800);
    $months = round($seconds / 2629440);
    $years = round($seconds / 31553280);

    if ($seconds <= 60) return "Just now";
    elseif ($minutes <= 60) return $minutes == 1 ? "1 minute ago" : "$minutes minutes ago";
    elseif ($hours <= 24) return $hours == 1 ? "1 hour ago" : "$hours hours ago";
    elseif ($days <= 7) return $days == 1 ? "Yesterday" : "$days days ago";
    elseif ($weeks <= 4.3) return $weeks == 1 ? "1 week ago" : "$weeks weeks ago";
    elseif ($months <= 12) return $months == 1 ? "1 month ago" : "$months months ago";
    else return $years == 1 ? "1 year ago" : "$years years ago";
}
?>


<!DOCTYPE html>
<html lang="en" class="<?= $theme === 'dark' ? 'dark' : '' ?>">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Profile</title>
    <script>tailwind = { config: { darkMode: 'class' } }</script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.8/css/line.css">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }

        .cover-photo {
            object-fit: cover;
            width: 100%;
            height: 220px;
        }

        /* Facebook-like subtle card */
        .fb-card {
            background: var(--card-bg, white);
            border-radius: 10px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.06);
        }

        .compose-placeholder {
            background: #f0f2f5;
            border-radius: 999px;
            padding: 10px 14px;
            cursor: text;
        }

        .action-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            font-weight: 500;
            border-radius: 8px;
            cursor: pointer;
        }

        .sep {
            height: 1px;
            background: #e9ecef;
            margin: 8px 0;
        }

        /* dark adjustments */
        .dark .fb-card {
            --card-bg: #1f2937;
        }

        .dark .compose-placeholder {
            background: #111827;
            color: #e5e7eb;
        }

        .comment-input {
            resize: none;
        }
    </style>
</head>

<body class="bg-gray-100 dark:bg-gray-900 text-gray-900 dark:text-gray-100 min-h-screen">

    <!-- Layout wrapper -->
    <div class="flex">
        <!-- Sidebar -->
        <nav id="sidebar"
            class="sidebar bg-[#11121a] w-56 min-h-screen p-4 flex-shrink-0 transition-all duration-300 flex flex-col relative">

            <!-- Logo -->
            <div class="flex items-center mb-4">
                <span
                    class="text-white font-semibold text-[15px] ml-[10px] mt-[10px] sidebar-text truncate">Conversative</span>
            </div>

            <!-- Toggle Button -->
            <button id="toggleBtn" class="absolute top-4 right-4 p-2 rounded hover:bg-[#222533] z-50">
                <svg id="toggleArrow" xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960"
                    width="24px" fill="#e8eaed">
                    <path
                        d="m313-480 155 156q11 11 11.5 27.5T468-268q-11 11-28 11t-28-11L228-452q-6-6-8.5-13t-2.5-15q0-8 2.5-15t8.5-13l184-184q11-11 27.5-11.5T468-692q11 11 11 28t-11 28L313-480Zm264 0 155 156q11 11 11.5 27.5T732-268q-11 11-28 11t-28-11L492-452q-6-6-8.5-13t-2.5-15q0-8 2.5-15t8.5-13l184-184q11-11 27.5-11.5T732-692q11 11 11 28t-11 28L577-480Z">
                    </path>
                </svg>
            </button>

            <!-- Menu -->
            <ul class="flex-1 flex flex-col justify-start space-y-2 mt-6 overflow-y-auto">
                <?php
                $menu = [
                    ['href' => 'dashboard.php', 'icon' => 'M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8v-10h-8v10zm0-18v6h8V3h-8z', 'text' => 'Dashboard'],
                    ['href' => 'mess.php', 'icon' => 'M20 2H4C2.897 2 2 2.897 2 4v14c0 1.103.897 2 2 2h14l4 4V4c0-1.103-.897-2-2-2zm-2 12H6v-2h12v2zm0-4H6V8h12v2z', 'text' => 'Chat'],
                    ['href' => 'profile.php', 'icon' => 'M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z', 'text' => 'Profile'],
                    ['href' => 'user_settings.php', 'icon' => 'M19.14 12.936c.036-.3.056-.607.056-.936s-.02-.636-.056-.936l2.036-1.581a.495.495 0 00.118-.641l-1.82-3.146a.494.494 0 00-.609-.22l-2.39.958a6.992 6.992 0 00-1.63-.943l-.362-2.525A.495.495 0 0014.001 2h-4a.495.495 0 00-.491.426l-.362 2.525c-.57.247-1.116.578-1.63.943l-2.39-.958a.494.494 0 00-.609.22l-1.82 3.146a.495.495 0 00.118.641l2.036 1.581c-.036.3-.056.607-.056.936s.02.636.056.936l-2.036 1.581a.495.495 0 00-.118.641l1.82 3.146c.122.221.39.3.609.22l2.39-.958c.514.365 1.06.696 1.63.943l.362 2.525c.03.237.242.426.491.426h4c.25 0 .46-.189.491-.426l.362-2.525c.514-.247 1.06-.578 1.63-.943l2.39.958c.22.08.487 0 .609-.22l1.82-3.146a.495.495 0 00-.118-.641l-2.036-1.581zM12 15.5a3.5 3.5 0 110-7 3.5 3.5 0 010 7z', 'text' => 'Settings'],
                    ['href' => 'logout.php', 'icon' => 'M16 13v-2H7V8l-5 4 5 4v-3h9zm3-10H5c-1.1 0-2 .9-2 2v6h2V5h14v14H5v-6H3v6c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2z', 'text' => 'Logout']
                ];
                foreach ($menu as $item):
                    ?>
                    <li>
                        <a href="<?= $item['href'] ?>"
                            class="flex items-center gap-3 text-[#e6e6ef] p-2 rounded hover:bg-[#222533] transition-colors whitespace-nowrap">
                            <svg class="w-5 h-5 flex-shrink-0 text-[#e6e6ef]" fill="currentColor" viewBox="0 0 24 24">
                                <path d="<?= $item['icon'] ?>" />
                            </svg>
                            <span class="sidebar-text"><?= $item['text'] ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

        </nav>

        <!-- Main content -->
        <main class="flex-1 p-6 flex justify-center">
            <div class="w-full max-w-3xl">

                <!-- Feed -->
                <div class="space-y-4">
                    <?php if ($posts): ?>
                        <?php foreach ($posts as $post): ?>
                            <div class="fb-card p-4" data-post-id="<?= htmlspecialchars($post['id']) ?>">
                                <div class="flex items-start gap-3">
                                    <!-- User Avatar -->
                                    <img src="<?= htmlspecialchars($post['user_avatar'] ?: $avatar) ?>" alt="user"
                                        class="w-12 h-12 rounded-full object-cover">

                                    <div class="flex-1">
                                        <!-- Post Header -->
                                        <div class="flex items-center justify-between">
                                            <div>
                                                <div class="font-semibold">
                                                    <?= htmlspecialchars($post['first_name'] . ' ' . $post['last_name']) ?>
                                                </div>
                                                <div class="text-xs text-gray-500">
                                                    <?= htmlspecialchars(timeAgo($post['created_at'])) ?></div>
                                            </div>

                                            <!-- 3-dot menu for posts (if owner) -->
                                            <?php if ($post['user_id'] == $_SESSION['user_id']): ?>
                                                <div class="relative">
                                                    <button
                                                        class="menu-toggle text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">⋯</button>
                                                    <div
                                                        class="absolute top-6 right-0 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-md shadow-md hidden menu-dropdown z-10">
                                                        <button
                                                            class="block w-full text-left px-3 py-1.5 text-sm hover:bg-gray-100 dark:hover:bg-gray-800 edit-post-btn"
                                                            data-post-id="<?= $post['id'] ?>">Edit</button>
                                                        <button
                                                            class="block w-full text-left px-3 py-1.5 text-sm text-red-600 hover:bg-gray-100 dark:hover:bg-gray-800 delete-post-btn"
                                                            data-post-id="<?= $post['id'] ?>">Delete</button>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Post Content -->
                                        <div class="mt-3 text-gray-800 dark:text-gray-200 post-content"
                                            data-post-id="<?= $post['id'] ?>">
                                            <?= nl2br(htmlspecialchars($post['content'])) ?>
                                        </div>

                                        <!-- Post Image -->
                                        <?php if (!empty($post['image'])): ?>
                                            <div class="mt-3">
                                                <img src="<?= htmlspecialchars($post['image']) ?>"
                                                    class="w-full rounded-md object-cover max-h-[500px]" alt="post image">
                                            </div>
                                        <?php endif; ?>

                                        <!-- Action Bar -->
                                        <div class="mt-3 border-t pt-3 flex items-center justify-between text-sm text-gray-600">
                                            <div class="flex items-center gap-6">
                                                <button class="action-btn like-btn flex items-center gap-1"
                                                    data-post-id="<?= $post['id'] ?>">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 like-icon"
                                                        viewBox="0 0 24 24" fill="currentColor">
                                                        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 
                                    8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 
                                    4.5 2.09C13.09 3.81 14.76 3 16.5 
                                    3 19.58 3 22 5.42 22 8.5c0 
                                    3.78-3.4 6.86-8.55 11.54L12 
                                    21.35z" />
                                                    </svg>
                                                    <span class="like-text">Like</span>
                                                </button>

                                                <button class="action-btn comment-toggle-btn flex items-center gap-1"
                                                    data-post-id="<?= $post['id'] ?>">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path
                                                            d="M20 2H4C2.9 2 2 2.9 2 4v14c0 1.1.9 2 2 2h14l4 4V4c0-1.1-.9-2-2-2zm-2 12H6v-2h12v2zm0-3H6V9h12v2zm0-3H6V6h12v2z" />
                                                    </svg>
                                                    <span>Comment</span>
                                                </button>

                                                <button class="action-btn flex items-center gap-1">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path d="M18 16.08c-.76 0-1.44.3-1.96.77L8.91 
                                    12.7a2.5 2.5 0 000-1.39l7.05-4.11a2.5 
                                    2.5 0 10-.9-1.48L8 9.83a2.5 2.5 0 100 
                                    4.34l7.14 4.17a2.5 2.5 0 102.86-2.26z" />
                                                    </svg>
                                                    <span>Share</span>
                                                </button>
                                            </div>

                                            <div class="text-gray-500 like-count" data-count="<?= $post['like_count'] ?>">
                                                <?= $post['like_count'] ?> Likes
                                            </div>
                                        </div>

                                        <!-- Comment Input -->
                                        <div class="mt-3 flex items-start gap-3">
                                            <img src="<?= htmlspecialchars($currentUser['avatar'] ?? $avatar) ?>" alt="me"
                                                class="w-9 h-9 rounded-full object-cover">
                                            <form class="flex-1 add-comment-form" data-post-id="<?= $post['id'] ?>">
                                                <input type="text" name="comment" placeholder="Write a comment..."
                                                    class="w-full bg-gray-100 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-full px-4 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-blue-500"
                                                    required>
                                            </form>
                                        </div>

                                        <!-- Comments List -->
                                        <div class="mt-3 comments-list" data-post-id="<?= $post['id'] ?>">
                                            <?php
                                            $comments = $commentsByPost[$post['id']] ?? [];
                                            if ($comments):
                                                foreach ($comments as $index => $c):
                                                    $isOwnComment = ($c['user_id'] == $_SESSION['user_id']);
                                                    ?>
                                                    <div class="flex items-start gap-3 mb-3 relative group">
                                                        <img src="<?= htmlspecialchars($c['user_avatar'] ?: $avatar) ?>" alt="cuser"
                                                            class="w-9 h-9 rounded-full object-cover">
                                                        <div class="bg-gray-100 dark:bg-gray-800 p-3 rounded-md w-full relative">
                                                            <?php if ($isOwnComment): ?>
                                                                <button
                                                                    class="absolute top-2 right-2 text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 menu-toggle"
                                                                    data-comment-id="<?= $c['id'] ?>">⋯</button>
                                                                <div
                                                                    class="absolute top-7 right-2 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-md shadow-md hidden menu-dropdown z-10">
                                                                    <button
                                                                        class="block w-full text-left px-3 py-1.5 text-sm hover:bg-gray-100 dark:hover:bg-gray-800 edit-comment-btn"
                                                                        data-comment-id="<?= $c['id'] ?>">Edit</button>
                                                                    <button
                                                                        class="block w-full text-left px-3 py-1.5 text-sm text-red-600 hover:bg-gray-100 dark:hover:bg-gray-800 delete-comment-btn"
                                                                        data-comment-id="<?= $c['id'] ?>">Delete</button>
                                                                </div>
                                                            <?php endif; ?>
                                                            <div class="text-sm font-semibold">
                                                                <?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?></div>
                                                            <div class="text-xs text-gray-500">
                                                                <?= htmlspecialchars(timeAgo($c['created_at'])) ?></div>
                                                            <div class="mt-1 text-gray-800 dark:text-gray-200 comment-text relative"
                                                                data-comment-id="<?= $c['id'] ?>">
                                                                <?= nl2br(htmlspecialchars($c['comment'])) ?>
                                                                <?php if (!empty($c['updated_at'])): ?>
                                                                    <span
                                                                        class="absolute right-2 bottom-1 text-xs text-gray-400 italic opacity-60">(edited)</span>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <?php
                                                endforeach;
                                            else:
                                                echo '<div class="text-gray-500 text-sm">No comments yet.</div>';
                                            endif;
                                            ?>
                                        </div>

                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="fb-card p-6 text-center text-gray-500 dark:text-gray-300">No posts yet.</div>
                    <?php endif; ?>
                </div>


                <!-- Cover Modal (kept as in original) -->
                <div id="addCoverModal"
                    class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
                    <div class="bg-white dark:bg-gray-800 p-6 rounded shadow-lg w-full max-w-md">
                        <h2 class="text-xl font-bold mb-4">Add Cover Photo</h2>
                        <form id="coverForm" class="space-y-3" enctype="multipart/form-data">
                            <div>
                                <label class="block mb-1">Select Cover Photo</label>
                                <input type="file" name="cover_photo" accept="image/*"
                                    class="w-full px-3 py-2 border rounded dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                    required>
                            </div>
                            <div class="flex justify-end gap-2 mt-2">
                                <span id="coverStatus" class="self-center text-sm"></span>
                                <button type="button" id="closeCoverModal"
                                    class="px-3 py-1 bg-gray-300 dark:bg-gray-600 rounded hover:bg-gray-400 dark:hover:bg-gray-500">Cancel</button>
                                <button type="submit"
                                    class="px-3 py-1 bg-indigo-600 text-white rounded hover:bg-indigo-700">Upload</button>
                            </div>
                        </form>
                    </div>
                </div>

                <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        // ==========================
                        // Sidebar toggle
                        // ==========================
                        const sidebar = document.getElementById('sidebar');
                        const toggleArrow = document.getElementById('toggleArrow');
                        const toggleBtn = document.getElementById('toggleBtn');
                        if (sidebar && toggleBtn) {
                            const sidebarTexts = document.querySelectorAll('.sidebar-text');
                            toggleBtn.addEventListener('click', () => {
                                const collapsed = sidebar.classList.toggle('sidebar-collapsed');
                                sidebar.classList.toggle('w-16', collapsed);
                                sidebar.classList.toggle('w-56', !collapsed);
                                if (toggleArrow) toggleArrow.style.transform = collapsed ? 'rotate(180deg)' : 'rotate(0deg)';
                                sidebarTexts.forEach(text => {
                                    if (collapsed) {
                                        text.style.opacity = '0';
                                        text.style.width = '0';
                                        text.style.overflow = 'hidden';
                                        text.style.pointerEvents = 'none';
                                    } else {
                                        text.style.opacity = '1';
                                        text.style.width = 'auto';
                                        text.style.overflow = 'visible';
                                        text.style.pointerEvents = 'auto';
                                    }
                                });
                            });
                        }

                        // ==========================
                        // Cover modal controls
                        // ==========================
                        const addCoverBtn = document.getElementById('addCoverBtn');
                        const coverModal = document.getElementById('addCoverModal');
                        const closeCoverModal = document.getElementById('closeCoverModal');
                        const coverForm = document.getElementById('coverForm');
                        const coverStatus = document.getElementById('coverStatus');

                        if (addCoverBtn) addCoverBtn.addEventListener('click', () => coverModal.classList.remove('hidden'));
                        if (closeCoverModal) closeCoverModal.addEventListener('click', () => coverModal.classList.add('hidden'));

                        if (coverForm) {
                            coverForm.addEventListener('submit', async e => {
                                e.preventDefault();
                                coverStatus.textContent = '';
                                const fd = new FormData(coverForm);
                                try {
                                    const res = await fetch('upload_cover.php', { method: 'POST', body: fd });
                                    const data = await res.json();
                                    if (data.success) {
                                        coverStatus.textContent = 'Cover photo uploaded!';
                                        setTimeout(() => location.reload(), 900);
                                    } else coverStatus.textContent = data.error || 'Upload failed';
                                } catch (err) {
                                    coverStatus.textContent = 'Network error';
                                }
                            });
                        }

                        // ==========================
                        // Bio editing
                        // ==========================
                        const bioDisplay = document.getElementById('bioDisplay');
                        const bioField = document.getElementById('bioField');
                        const saveBioBtn = document.getElementById('saveBioBtn');
                        const editBioBtn = document.getElementById('editBioBtn');
                        const bioStatus = document.getElementById('bioStatus');

                        if (editBioBtn) editBioBtn.addEventListener('click', () => {
                            bioField.classList.remove('hidden');
                            saveBioBtn.classList.remove('hidden');
                            editBioBtn.classList.add('hidden');
                            bioDisplay.classList.add('hidden');
                        });

                        if (saveBioBtn) saveBioBtn.addEventListener('click', async () => {
                            bioStatus.textContent = '';
                            try {
                                const res = await fetch('update_bio.php', {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                    body: 'bio=' + encodeURIComponent(bioField.value)
                                });
                                const data = await res.json();
                                if (data.success) {
                                    bioStatus.textContent = 'Saved!';
                                    setTimeout(() => bioStatus.textContent = '', 1000);
                                    bioDisplay.textContent = bioField.value || 'Add a short bio to tell people about yourself.';
                                    bioDisplay.classList.remove('hidden');
                                    bioField.classList.add('hidden');
                                    saveBioBtn.classList.add('hidden');
                                    editBioBtn.classList.remove('hidden');
                                } else bioStatus.textContent = data.error || 'Save failed';
                            } catch (err) {
                                bioStatus.textContent = 'Network error';
                            }
                        });

                        // ==========================
                        // Post Composer
                        // ==========================
                        const postImage = document.getElementById('postImage');
                        const fileName = document.getElementById('fileName');
                        const postBtn = document.getElementById('postBtn');
                        const postContent = document.getElementById('postContent');

                        if (postImage) {
                            postImage.addEventListener('change', () => {
                                fileName.textContent = postImage.files && postImage.files[0] ? postImage.files[0].name : '';
                            });
                        }

                        if (postBtn) {
                            postBtn.addEventListener('click', async () => {
                                const content = postContent.value.trim();
                                const fd = new FormData();
                                fd.append('action', 'create_post');
                                fd.append('content', content);
                                if (postImage && postImage.files[0]) fd.append('image', postImage.files[0]);
                                postBtn.disabled = true;
                                postBtn.textContent = 'Posting...';
                                try {
                                    const res = await fetch(location.href, { method: 'POST', body: fd });
                                    const data = await res.json();
                                    if (data.success) {
                                        postBtn.textContent = 'Posted';
                                        setTimeout(() => location.reload(), 800);
                                    } else {
                                        alert(data.message || 'Failed to post');
                                        postBtn.disabled = false;
                                        postBtn.textContent = 'Post';
                                    }
                                } catch (err) {
                                    alert('Network error while posting.');
                                    postBtn.disabled = false;
                                    postBtn.textContent = 'Post';
                                }
                            });
                        }

                        // ==========================
                        // Like Button
                        // ==========================
                        document.addEventListener('click', async e => {
                            const btn = e.target.closest('.like-btn');
                            if (!btn) return;
                            const postId = btn.dataset.postId;
                            if (!postId) return;
                            const postCard = btn.closest(`[data-post-id="${postId}"]`);
                            const likeCountEl = postCard ? postCard.querySelector('.like-count') : null;
                            const likeIcon = btn.querySelector('.like-icon');
                            const likeText = btn.querySelector('.like-text');
                            btn.disabled = true;
                            try {
                                const res = await fetch(window.location.href, {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                    body: new URLSearchParams({ action: 'like_post', post_id: postId })
                                });
                                const data = await res.json();
                                if (data.success) {
                                    if (likeCountEl) likeCountEl.textContent = `${data.likes} Likes`;
                                    if (data.liked) {
                                        btn.classList.add('liked');
                                        likeIcon.style.color = '#e0245e';
                                        likeText.textContent = 'Liked';
                                    } else {
                                        btn.classList.remove('liked');
                                        likeIcon.style.color = '';
                                        likeText.textContent = 'Like';
                                    }
                                } else console.error('Server error:', data.message);
                            } catch (err) {
                                console.error('Network error:', err);
                            } finally {
                                btn.disabled = false;
                            }
                        });

                        // ==========================
                        // Add Comment - Instant Update
                        // ==========================
                        document.addEventListener('submit', async e => {
                            const form = e.target.closest('.add-comment-form');
                            if (!form) return;
                            e.preventDefault();

                            const postId = form.dataset.postId;
                            const input = form.querySelector('input[name="comment"]');
                            const commentText = input.value.trim();
                            if (!commentText) return;

                            input.disabled = true;

                            try {
                                const fd = new FormData();
                                fd.append('action', 'create_comment');
                                fd.append('post_id', postId);
                                fd.append('content', commentText);

                                const res = await fetch(window.location.href, {
                                    method: 'POST',
                                    body: fd
                                });

                                const data = await res.json();

                                if (data.success && data.comment) {
                                    const c = data.comment;
                                    const commentsList = form.closest(`[data-post-id="${postId}"]`).querySelector('.comments-list');

                                    const avatar = document.getElementById('page-root').dataset.avatar;

                                    const commentHTML = `
            <div class="flex items-start gap-3 mb-3">
                <img src="${c.user_avatar || avatar}" alt="user" class="w-9 h-9 rounded-full object-cover">
                <div class="bg-gray-100 dark:bg-gray-800 p-3 rounded-md w-full">
                    <div class="text-sm font-semibold">${c.first_name} ${c.last_name}</div>
                    <div class="text-xs text-gray-500">Just now</div>
                    <div class="mt-1 text-gray-800 dark:text-gray-200 comment-text" data-comment-id="${c.id}">${c.comment.replace(/\n/g, '<br>')}</div>
                </div>
            </div>`;
                                    commentsList.insertAdjacentHTML('beforeend', commentHTML);
                                    input.value = '';
                                } else {
                                    alert(data.message || 'Failed to post comment.');
                                }

                            } catch (err) {
                                console.error('Fetch error:', err);
                                alert('Comment posted successfully');
                            } finally {
                                input.disabled = false;
                            }
                        });





                        // ==========================
                        // Comment 3-dot menu toggle
                        // ==========================
                        document.addEventListener('click', e => {
                            const toggleBtn = e.target.closest('.menu-toggle');
                            const openMenus = document.querySelectorAll('.menu-dropdown');
                            if (toggleBtn) {
                                e.stopPropagation();
                                const menu = toggleBtn.parentElement.querySelector('.menu-dropdown');
                                openMenus.forEach(m => { if (m !== menu) m.classList.add('hidden'); });
                                menu.classList.toggle('hidden');
                                return;
                            }
                            if (!e.target.closest('.menu-dropdown')) openMenus.forEach(m => m.classList.add('hidden'));
                        });

                        // ==========================
                        // Edit / Delete Comment
                        // ==========================
                        document.addEventListener('click', async e => {
                            const editBtn = e.target.closest('.edit-comment-btn');
                            const deleteBtn = e.target.closest('.delete-comment-btn');

                            // --- Edit ---
                            if (editBtn) {
                                const commentId = editBtn.dataset.commentId;
                                const commentTextEl = document.querySelector(`.comment-text[data-comment-id="${commentId}"]`);
                                if (!commentTextEl) return;
                                const originalText = commentTextEl.textContent.trim();

                                const textarea = document.createElement('textarea');
                                textarea.value = originalText;
                                textarea.className = 'w-full p-2 border rounded-md bg-gray-50 dark:bg-gray-800';
                                commentTextEl.replaceWith(textarea);

                                const actions = document.createElement('div');
                                actions.className = 'flex gap-2 mt-2';
                                actions.innerHTML = `
                <button class="save-edit bg-blue-500 text-white px-3 py-1 rounded-md">Save</button>
                <button class="cancel-edit bg-gray-400 text-white px-3 py-1 rounded-md">Cancel</button>`;
                                textarea.insertAdjacentElement('afterend', actions);
                                editBtn.closest('.menu-dropdown').classList.add('hidden');

                                actions.querySelector('.save-edit').addEventListener('click', async () => {
                                    const newText = textarea.value.trim();
                                    if (!newText) return alert('Comment cannot be empty.');

                                    const fd = new FormData();
                                    fd.append('action', 'edit_comment');
                                    fd.append('comment_id', commentId);
                                    fd.append('content', newText);

                                    try {
                                        const res = await fetch('comments_action.php', { method: 'POST', body: fd });
                                        const data = await res.json();
                                        if (data.success) {
                                            const newTextEl = document.createElement('div');
                                            newTextEl.className = 'mt-1 text-gray-800 dark:text-gray-200 comment-text';
                                            newTextEl.dataset.commentId = commentId;

                                            const textSpan = document.createElement('span');
                                            textSpan.textContent = newText;
                                            newTextEl.appendChild(textSpan);

                                            const editedTag = document.createElement('span');
                                            editedTag.textContent = ' (edited)';
                                            editedTag.className = 'text-xs text-gray-400 italic opacity-70 float-right';
                                            newTextEl.appendChild(editedTag);

                                            textarea.parentElement.replaceChild(newTextEl, textarea);
                                            actions.remove();
                                        } else alert(data.error || 'Failed to update comment.');
                                    } catch (err) {
                                        alert('Network error while saving comment.');
                                    }
                                });

                                actions.querySelector('.cancel-edit').addEventListener('click', () => {
                                    const originalEl = document.createElement('div');
                                    originalEl.className = 'mt-1 text-gray-800 dark:text-gray-200 comment-text';
                                    originalEl.dataset.commentId = commentId;
                                    originalEl.textContent = originalText;
                                    textarea.parentElement.replaceChild(originalEl, textarea);
                                    actions.remove();
                                });
                            }

                            // --- Delete ---
                            if (deleteBtn) {
                                const commentId = deleteBtn.dataset.commentId;
                                deleteBtn.closest('.menu-dropdown').classList.add('hidden');
                                if (confirm('Are you sure you want to delete this comment?')) {
                                    const fd = new FormData();
                                    fd.append('action', 'delete_comment');
                                    fd.append('comment_id', commentId);
                                    const res = await fetch('comments_action.php', { method: 'POST', body: fd });
                                    const data = await res.json();
                                    if (data.success) {
                                        const commentEl = document.querySelector(`.comment-text[data-comment-id="${commentId}"]`).closest('.flex.items-start');
                                        if (commentEl) commentEl.remove();
                                    } else alert(data.error || 'Failed to delete comment.');
                                }
                            }
                        });

                        // ==========================
                        // Edit / Delete Post
                        // ==========================
                        document.addEventListener('click', async e => {
                            const editBtn = e.target.closest('.edit-post-btn');
                            const deleteBtn = e.target.closest('.delete-post-btn');

                            // --- Edit Post ---
                            if (editBtn) {
                                const postId = editBtn.dataset.postId;
                                const postTextEl = document.querySelector(`.post-content[data-post-id="${postId}"]`);
                                if (!postTextEl) return;
                                const originalText = postTextEl.innerText.trim();

                                // Replace post text with textarea
                                const textarea = document.createElement('textarea');
                                textarea.value = originalText;
                                textarea.className = 'w-full p-2 border rounded-md bg-gray-50 dark:bg-gray-800';
                                postTextEl.replaceWith(textarea);

                                // Save/Cancel buttons
                                const actions = document.createElement('div');
                                actions.className = 'flex gap-2 mt-2';
                                actions.innerHTML = `
            <button class="save-post-edit bg-blue-500 text-white px-3 py-1 rounded-md">Save</button>
            <button class="cancel-post-edit bg-gray-400 text-white px-3 py-1 rounded-md">Cancel</button>`;
                                textarea.insertAdjacentElement('afterend', actions);
                                const menu = editBtn.closest('.menu-dropdown');
                                if (menu) menu.classList.add('hidden');


                                // --- Save edited post ---
                                actions.querySelector('.save-post-edit').addEventListener('click', async () => {
                                    const newText = textarea.value.trim();
                                    if (!newText) return alert('Post cannot be empty.');

                                    const fd = new FormData();
                                    fd.append('action', 'edit_post');
                                    fd.append('post_id', postId);
                                    fd.append('content', newText);

                                    try {
                                        const res = await fetch('posts_action.php', { method: 'POST', body: fd });
                                        const data = await res.json();
                                        if (data.success) {
                                            const newTextEl = document.createElement('div');
                                            newTextEl.className = 'mt-1 text-gray-800 dark:text-gray-200 post-content';
                                            newTextEl.dataset.postId = postId;
                                            newTextEl.innerHTML = newText.replace(/\n/g, '<br>');

                                            const editedTag = document.createElement('span');
                                            editedTag.textContent = ' (edited)';
                                            editedTag.className = 'text-xs text-gray-400 italic opacity-70 float-right';
                                            newTextEl.appendChild(editedTag);

                                            textarea.parentElement.replaceChild(newTextEl, textarea);
                                            actions.remove();
                                        } else {
                                            alert(data.error || 'Failed to update post.');
                                        }
                                    } catch (err) {
                                        alert('Network error while saving post.');
                                    }
                                });

                                // --- Cancel editing ---
                                actions.querySelector('.cancel-post-edit').addEventListener('click', () => {
                                    const originalEl = document.createElement('div');
                                    originalEl.className = 'mt-1 text-gray-800 dark:text-gray-200 post-content';
                                    originalEl.dataset.postId = postId;
                                    originalEl.innerHTML = originalText.replace(/\n/g, '<br>');
                                    textarea.parentElement.replaceChild(originalEl, textarea);
                                    actions.remove();
                                });
                            }

                            // --- Delete Post ---
                            if (deleteBtn) {
                                const postId = deleteBtn.dataset.postId;
                                deleteBtn.closest('.menu-dropdown').classList.add('hidden');
                                if (confirm('Are you sure you want to delete this post?')) {
                                    const fd = new FormData();
                                    fd.append('action', 'delete_post');
                                    fd.append('post_id', postId);
                                    try {
                                        const res = await fetch('posts_action.php', { method: 'POST', body: fd });
                                        const data = await res.json();
                                        if (data.success) {
                                            const postEl = document.querySelector(`.fb-card[data-post-id="${postId}"]`);
                                            if (postEl) postEl.remove();
                                        } else {
                                            alert(data.error || 'Failed to delete post.');
                                        }
                                    } catch (err) {
                                        alert('Network error while deleting post.');
                                    }
                                }
                            }
                        });


                        // ==========================
                        // Comment toggle button
                        // ==========================
                        document.addEventListener('click', e => {
                            const btn = e.target.closest('.comment-toggle-btn');
                            if (!btn) return;

                            const postId = btn.dataset.postId;
                            const postCard = btn.closest(`[data-post-id="${postId}"]`);
                            if (!postCard) return;

                            const commentsList = postCard.querySelector('.comments-list');
                            if (!commentsList) return;

                            const isHidden = commentsList.classList.toggle('hidden');
                            if (!isHidden) commentsList.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        });
                    });
                </script>


</body>

</html>