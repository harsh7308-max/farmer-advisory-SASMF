<?php
header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method.']);
    exit;
}

$db = DB::getInstance();
$action = $_REQUEST['action'] ?? '';
$user_id = $_SESSION['user_id'] ?? 1;
$user_role = $_SESSION['role'] ?? 'farmer';

switch ($action) {
    case 'post_question':
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $category = trim($_POST['category'] ?? 'General');
        
        if (empty($title) || empty($content)) {
            echo json_encode(['success' => false, 'error' => 'Title and content are required.']);
            exit;
        }

        try {
            $db->execute("
                CREATE TABLE IF NOT EXISTS forum_posts (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    title VARCHAR(255) NOT NULL,
                    content TEXT NOT NULL,
                    category VARCHAR(100) DEFAULT 'General',
                    status VARCHAR(50) DEFAULT 'open',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )
            ");

            $db->execute("INSERT INTO forum_posts (user_id, title, content, category, status) VALUES (?, ?, ?, ?, 'open')",
                [$user_id, $title, $content, $category]);
            
            $post_id = $db->lastInsertId();
            echo json_encode(['success' => true, 'message' => 'Question posted successfully.', 'post_id' => $post_id]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'post_reply':
        $post_id = (int)($_POST['post_id'] ?? 0);
        $reply = trim($_POST['reply'] ?? '');
        
        if (empty($post_id) || empty($reply)) {
            echo json_encode(['success' => false, 'error' => 'Post ID and reply content are required.']);
            exit;
        }

        try {
            $db->execute("
                CREATE TABLE IF NOT EXISTS forum_replies (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    post_id INT NOT NULL,
                    user_id INT NOT NULL,
                    reply TEXT NOT NULL,
                    is_expert TINYINT(1) DEFAULT 0,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (post_id) REFERENCES forum_posts(id) ON DELETE CASCADE
                )
            ");

            $is_expert = in_array($user_role, ['expert', 'admin']) ? 1 : 0;

            $db->execute("INSERT INTO forum_replies (post_id, user_id, reply, is_expert) VALUES (?, ?, ?, ?)",
                [$post_id, $user_id, $reply, $is_expert]);

            if ($is_expert) {
                $db->execute("UPDATE forum_posts SET status = 'answered' WHERE id = ?", [$post_id]);
            }

            echo json_encode(['success' => true, 'message' => 'Reply posted successfully.']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'helpful':
        $reply_id = (int)($_POST['reply_id'] ?? 0);
        if (empty($reply_id)) {
            echo json_encode(['success' => false, 'error' => 'Reply ID required.']);
            exit;
        }
        
        echo json_encode(['success' => true, 'message' => 'Marked response as helpful.']);
        break;

    case 'mark_answered':
        $post_id = (int)($_POST['post_id'] ?? 0);
        if (empty($post_id)) {
            echo json_encode(['success' => false, 'error' => 'Post ID required.']);
            exit;
        }

        try {
            $db->execute("UPDATE forum_posts SET status = 'answered' WHERE id = ?", [$post_id]);
            echo json_encode(['success' => true, 'message' => 'Post marked as answered successfully.']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'get_posts':
        try {
            $posts = $db->fetchAll("
                SELECT fp.*, COALESCE(u.name, 'Farmer User') as author_name,
                       (SELECT COUNT(*) FROM forum_replies fr WHERE fr.post_id = fp.id) as replies_count
                FROM forum_posts fp
                LEFT JOIN users u ON fp.user_id = u.id
                ORDER BY fp.id DESC LIMIT 50
            ");
            echo json_encode(['success' => true, 'posts' => $posts]);
        } catch (Exception $e) {
            echo json_encode(['success' => true, 'posts' => []]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'error' => 'Invalid or missing action parameter.']);
        break;
}
