<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

// Auth check — strictly require admin superuser
requireRole(['admin']);

$db = DB::getInstance();
$success = '';
$error = '';

// Handle Moderation & Official Reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'post_reply') {
        $post_id = (int)$_POST['post_id'];
        $reply   = trim($_POST['reply'] ?? '');

        if (!empty($reply)) {
            try {
                $db->execute("INSERT INTO forum_replies (post_id, user_id, reply, is_expert_answer, helpful_count) VALUES (?, ?, ?, 1, 0)",
                    [$post_id, $_SESSION['user_id'], $reply]);
                $db->execute("UPDATE forum_posts SET status = 'answered' WHERE id = ?", [$post_id]);
                $success = "Official expert response posted successfully!";
            } catch (Exception $e) {
                $error = "Failed to post reply: " . $e->getMessage();
            }
        } else {
            $error = "Reply content cannot be empty.";
        }
    }

    if ($action === 'update_status') {
        $post_id    = (int)$_POST['post_id'];
        $new_status = $_POST['status'] ?? 'open';
        try {
            $db->execute("UPDATE forum_posts SET status = ? WHERE id = ?", [$new_status, $post_id]);
            $success = "Question status updated to " . ucfirst($new_status) . ".";
        } catch (Exception $e) {
            $error = "Failed to update status.";
        }
    }

    if ($action === 'delete_post') {
        $post_id = (int)$_POST['post_id'];
        try {
            $db->execute("DELETE FROM forum_posts WHERE id = ?", [$post_id]);
            $success = "Forum question deleted.";
        } catch (Exception $e) {
            $error = "Failed to delete question.";
        }
    }
}

// Search & Filter
$search      = trim($_GET['search'] ?? '');
$filter_cat  = trim($_GET['category'] ?? '');
$filter_stat = trim($_GET['status'] ?? '');

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(fp.title LIKE ? OR fp.question LIKE ? OR u.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if (!empty($filter_cat)) {
    $where[] = "fp.category = ?";
    $params[] = $filter_cat;
}
if (!empty($filter_stat)) {
    $where[] = "fp.status = ?";
    $params[] = $filter_stat;
}

$whereClause = implode(" AND ", $where);

try {
    $posts = $db->fetchAll("SELECT fp.*, u.name as farmer_name, u.role as farmer_role, 
        (SELECT COUNT(*) FROM forum_replies WHERE post_id = fp.id) as reply_count 
        FROM forum_posts fp JOIN users u ON fp.user_id = u.id 
        WHERE $whereClause ORDER BY fp.id DESC", $params);
    $categories = $db->fetchAll("SELECT DISTINCT category FROM forum_posts WHERE category IS NOT NULL AND category != ''");
} catch (Exception $e) {
    $posts = [];
    $categories = [];
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forum Moderation | Admin SASMF</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', system-ui, sans-serif; }
        body { background-color: #0B0F19; color: #F3F4F6; }
        .admin-sidebar { background-color: #0F172A; border-right: 1px solid #1E293B; }
        .admin-card { background-color: #1E293B; border: 1px solid #334155; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-gray-200 antialiased">

    <!-- Admin Sidebar -->
    <aside class="admin-sidebar w-64 hidden md:flex flex-col flex-shrink-0 h-full transition-all duration-300">
        <div class="p-6 border-b border-slate-800 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-600 to-cyan-500 flex items-center justify-center text-white shadow-lg font-black text-lg">
                ⚡
            </div>
            <div>
                <h1 class="text-lg font-black text-white tracking-wide">SASMF ADMIN</h1>
                <p class="text-[10px] text-cyan-400 font-bold uppercase tracking-widest">Forum Moderation</p>
            </div>
        </div>

        <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto">
            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800/80 hover:text-white rounded-xl transition text-sm">
                <i class="fa-solid fa-chart-pie w-5 text-slate-400"></i> Dashboard
            </a>
            <a href="farmers.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800/80 hover:text-white rounded-xl transition text-sm">
                <i class="fa-solid fa-users-gear w-5 text-slate-400"></i> User Management
            </a>
            <a href="schemes.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800/80 hover:text-white rounded-xl transition text-sm">
                <i class="fa-solid fa-landmark w-5 text-slate-400"></i> Govt Schemes
            </a>
            <a href="prices.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800/80 hover:text-white rounded-xl transition text-sm">
                <i class="fa-solid fa-chart-line w-5 text-slate-400"></i> Market Prices
            </a>
            <a href="forum.php" class="flex items-center gap-3 px-4 py-3 bg-indigo-600/20 text-indigo-400 border border-indigo-500/30 rounded-xl font-semibold text-sm transition">
                <i class="fa-solid fa-comments w-5 text-indigo-400"></i> Forum Moderation
            </a>
            <div class="pt-4 border-t border-slate-800 my-2"></div>
            <a href="../farmer/dashboard.php" class="flex items-center gap-3 px-4 py-3 text-emerald-400 hover:bg-emerald-500/10 rounded-xl transition text-sm font-semibold">
                <i class="fa-solid fa-tractor w-5"></i> Switch to Farmer App
            </a>
        </nav>

        <div class="p-4 border-t border-slate-800">
            <a href="../auth/login.php" class="flex items-center gap-3 px-4 py-2.5 bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/20 rounded-xl transition text-sm font-semibold">
                <i class="fa-solid fa-right-from-bracket w-5"></i> Exit Admin
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col h-full overflow-hidden relative bg-[#0B0F19]">
        
        <!-- Header -->
        <header class="bg-[#0F172A] border-b border-slate-800 py-4 px-6 flex justify-between items-center z-10">
            <div class="flex items-center gap-4">
                <button class="md:hidden text-slate-400 hover:text-white"><i class="fa-solid fa-bars text-xl"></i></button>
                <div>
                    <h2 class="text-xl font-black text-white tracking-tight">Expert Forum & Query Moderation</h2>
                    <p class="text-xs text-slate-400">Answer farmer queries, moderate community questions & post verified solutions</p>
                </div>
            </div>
        </header>

        <!-- Content Body -->
        <div class="flex-1 overflow-y-auto p-6 space-y-6">
            
            <?php if ($success): ?>
            <div class="p-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 rounded-xl flex justify-between items-center text-sm font-medium">
                <span><i class="fa-solid fa-circle-check mr-2"></i><?= htmlspecialchars($success) ?></span>
                <button onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-white font-bold">&times;</button>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="p-4 bg-rose-500/10 border border-rose-500/30 text-rose-400 rounded-xl flex justify-between items-center text-sm font-medium">
                <span><i class="fa-solid fa-triangle-exclamation mr-2"></i><?= htmlspecialchars($error) ?></span>
                <button onclick="this.parentElement.remove()" class="text-rose-400 hover:text-white font-bold">&times;</button>
            </div>
            <?php endif; ?>

            <!-- Filter Controls -->
            <form method="GET" action="forum.php" class="admin-card p-4 rounded-2xl flex flex-wrap gap-3 items-center justify-between">
                <div class="flex flex-wrap gap-3 items-center flex-1">
                    <div class="relative flex-1 min-w-[220px]">
                        <i class="fa-solid fa-search absolute left-3.5 top-3 text-slate-500 text-xs"></i>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search question title, body or farmer..." class="w-full bg-slate-900 border border-slate-700 text-white pl-9 pr-3 py-2 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
                    </div>
                    <select name="category" class="bg-slate-900 border border-slate-700 text-white rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-indigo-500">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $c): ?>
                        <option value="<?= htmlspecialchars($c['category']) ?>" <?= $filter_cat === $c['category'] ? 'selected' : '' ?>><?= htmlspecialchars($c['category']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="status" class="bg-slate-900 border border-slate-700 text-white rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-indigo-500">
                        <option value="">All Statuses</option>
                        <option value="open" <?= $filter_stat === 'open' ? 'selected' : '' ?>>Open (Unanswered)</option>
                        <option value="answered" <?= $filter_stat === 'answered' ? 'selected' : '' ?>>Answered</option>
                        <option value="closed" <?= $filter_stat === 'closed' ? 'selected' : '' ?>>Closed</option>
                    </select>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2 rounded-xl text-xs font-bold transition">Filter</button>
                    <?php if (!empty($search) || !empty($filter_cat) || !empty($filter_stat)): ?>
                    <a href="forum.php" class="text-xs text-slate-400 hover:text-rose-400 font-semibold underline">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- Questions Table -->
            <div class="admin-card rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-800/60 text-slate-400 font-bold uppercase border-b border-slate-800">
                            <tr>
                                <th class="p-4">Question & Farmer Details</th>
                                <th class="p-4">Category</th>
                                <th class="p-4">Status & Replies</th>
                                <th class="p-4">Date Posted</th>
                                <th class="p-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800 text-slate-300">
                            <?php if (!empty($posts)): ?>
                                <?php foreach ($posts as $p): ?>
                                <tr class="hover:bg-slate-800/40 transition">
                                    <td class="p-4 max-w-lg">
                                        <div class="font-bold text-white text-sm mb-1"><?= htmlspecialchars($p['title']) ?></div>
                                        <div class="text-xs text-slate-400 line-clamp-2 mb-1.5"><?= htmlspecialchars($p['question']) ?></div>
                                        <div class="text-[11px] text-slate-500 font-medium">
                                            By <span class="font-bold text-slate-300"><?= htmlspecialchars($p['farmer_name']) ?></span>
                                        </div>
                                    </td>
                                    <td class="p-4 text-xs">
                                        <span class="font-semibold text-cyan-400 bg-cyan-500/10 border border-cyan-500/20 px-2.5 py-0.5 rounded-full inline-block">
                                            <?= htmlspecialchars($p['category'] ?? 'General') ?>
                                        </span>
                                    </td>
                                    <td class="p-4">
                                        <form method="POST" action="" class="inline-block mb-1">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="post_id" value="<?= $p['id'] ?>">
                                            <select name="status" onchange="this.form.submit()" class="text-xs font-bold px-2 py-0.5 rounded-lg border border-slate-700 <?= $p['status'] === 'answered' ? 'bg-emerald-500/10 text-emerald-400' : ($p['status'] === 'open' ? 'bg-amber-500/10 text-amber-400' : 'bg-slate-800 text-slate-400') ?> focus:outline-none">
                                                <option value="open" <?= $p['status'] === 'open' ? 'selected' : '' ?>>Open</option>
                                                <option value="answered" <?= $p['status'] === 'answered' ? 'selected' : '' ?>>Answered</option>
                                                <option value="closed" <?= $p['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
                                            </select>
                                        </form>
                                        <div class="text-[11px] text-slate-500"><i class="fa-solid fa-comments text-slate-500 mr-1"></i><?= $p['reply_count'] ?> replies</div>
                                    </td>
                                    <td class="p-4 text-slate-400 font-mono">
                                        <?= date('M d, Y', strtotime($p['created_at'])) ?>
                                    </td>
                                    <td class="p-4 text-right space-x-2">
                                        <button onclick="openReplyModal(<?= htmlspecialchars(json_encode($p)) ?>)" class="text-xs bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 hover:bg-emerald-500/20 px-3 py-1 rounded-lg font-bold transition">
                                            <i class="fa-solid fa-reply"></i> Official Answer
                                        </button>
                                        <form method="POST" action="" class="inline-block" onsubmit="return confirm('Delete question: <?= htmlspecialchars($p['title']) ?>?')">
                                            <input type="hidden" name="action" value="delete_post">
                                            <input type="hidden" name="post_id" value="<?= $p['id'] ?>">
                                            <button type="submit" class="text-xs bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/20 px-2.5 py-1 rounded-lg font-bold transition">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="p-8 text-center text-slate-500">No forum questions found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

    </main>

    <!-- Official Reply Modal -->
    <div id="replyModal" class="fixed inset-0 bg-black/70 z-50 flex items-center justify-center hidden p-4 backdrop-blur-sm">
        <div class="admin-card rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4 border border-slate-700">
            <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                <h3 class="font-bold text-white text-base flex items-center gap-2">
                    <i class="fa-solid fa-user-graduate text-indigo-400"></i> Post Official Verified Response
                </h3>
                <button onclick="document.getElementById('replyModal').classList.add('hidden')" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
            </div>
            
            <div id="postSummary" class="p-3 bg-slate-900/80 border border-slate-800 rounded-xl text-xs space-y-1">
                <!-- Injected via JS -->
            </div>

            <form method="POST" action="" class="space-y-4 text-xs">
                <input type="hidden" name="action" value="post_reply">
                <input type="hidden" name="post_id" id="replyPostId" value="">

                <div>
                    <label class="block font-bold text-slate-300 mb-1">Official Expert Advisory / Answer *</label>
                    <textarea name="reply" required rows="5" placeholder="Type verified agricultural advice or solution..." class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl p-2.5 text-xs focus:outline-none focus:border-indigo-500"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                    <button type="button" onclick="document.getElementById('replyModal').classList.add('hidden')" class="px-4 py-2 bg-slate-800 text-slate-300 rounded-xl font-semibold text-xs hover:bg-slate-700">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-emerald-600 text-white rounded-xl font-bold text-xs hover:bg-emerald-500 flex items-center gap-2 shadow-lg shadow-emerald-600/30">
                        <i class="fa-solid fa-paper-plane"></i> Submit Answer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openReplyModal(post) {
            document.getElementById('replyPostId').value = post.id;
            document.getElementById('postSummary').innerHTML = `
                <div class="font-bold text-white text-xs">${post.title}</div>
                <div class="text-slate-400 italic">"${post.question}"</div>
                <div class="text-slate-500 font-semibold mt-1">Asked by: ${post.farmer_name} &bull; Category: ${post.category}</div>
            `;
            document.getElementById('replyModal').classList.remove('hidden');
        }
    </script>
</body>
</html>
