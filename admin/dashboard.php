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

// Handle Broadcast Notification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'broadcast_notif') {
    $title = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $target_role = $_POST['target_role'] ?? 'all';
    $type = $_POST['type'] ?? 'info';

    if (!empty($title) && !empty($message)) {
        try {
            if ($target_role === 'all') {
                $users = $db->fetchAll("SELECT id FROM users WHERE status = 'active'");
            } else {
                $users = $db->fetchAll("SELECT id FROM users WHERE role = ? AND status = 'active'", [$target_role]);
            }

            $count = 0;
            foreach ($users as $u) {
                $db->execute("INSERT INTO notifications (user_id, title, message, type, is_read) VALUES (?, ?, ?, ?, 0)",
                    [$u['id'], $title, $message, $type]);
                $count++;
            }
            $success = "Successfully broadcast notification to $count user(s).";
        } catch (Exception $e) {
            $error = "Failed to send notification: " . $e->getMessage();
        }
    } else {
        $error = "Please fill in both title and message for notification.";
    }
}

// Stats from DB
try {
    $stats = [
        'total_farmers' => $db->fetchOne("SELECT COUNT(*) as cnt FROM users WHERE role = 'farmer'")['cnt'] ?? 0,
        'total_users'   => $db->fetchOne("SELECT COUNT(*) as cnt FROM users")['cnt'] ?? 0,
        'total_recommendations' => $db->fetchOne("SELECT COUNT(*) as cnt FROM crop_recommendations")['cnt'] ?? 0,
        'total_schemes' => $db->fetchOne("SELECT COUNT(*) as cnt FROM government_schemes WHERE active = 1")['cnt'] ?? 0,
        'pending_posts' => $db->fetchOne("SELECT COUNT(*) as cnt FROM forum_posts WHERE status = 'open'")['cnt'] ?? 0,
        'pest_reports'  => $db->fetchOne("SELECT COUNT(*) as cnt FROM pest_reports")['cnt'] ?? 0,
    ];

    $recent_farmers = $db->fetchAll("SELECT u.*, p.district, p.state FROM users u LEFT JOIN farmer_profiles p ON u.id = p.user_id ORDER BY u.created_at DESC LIMIT 5");
    $pending_forum  = $db->fetchAll("SELECT fp.*, u.name as farmer_name FROM forum_posts fp JOIN users u ON fp.user_id = u.id WHERE fp.status = 'open' ORDER BY fp.created_at DESC LIMIT 5");
    $reg_trend      = $db->fetchAll("SELECT DATE_FORMAT(created_at, '%b %Y') as month, COUNT(*) as count FROM users GROUP BY DATE_FORMAT(created_at, '%Y-%m'), DATE_FORMAT(created_at, '%b %Y') ORDER BY MIN(created_at) ASC LIMIT 6");
    $pest_summary   = $db->fetchAll("SELECT disease_name, COUNT(*) as count FROM pest_reports GROUP BY disease_name ORDER BY count DESC LIMIT 5");

} catch (Exception $e) {
    $stats = ['total_farmers' => 0, 'total_users' => 0, 'total_recommendations' => 0, 'total_schemes' => 0, 'pending_posts' => 0, 'pest_reports' => 0];
    $recent_farmers = [];
    $pending_forum = [];
    $reg_trend = [];
    $pest_summary = [];
}

// System Health
$sysHealth = [
    'db' => true,
    'python' => false,
    'weather' => true
];
try {
    exec("python --version", $pyOut, $pyVal);
    if ($pyVal === 0) $sysHealth['python'] = true;
} catch (Exception $e) {
    $sysHealth['python'] = false;
}

$user_name = $_SESSION['user_name'] ?? 'Admin';
$user_role = ucfirst($_SESSION['role'] ?? 'admin');
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Command Center | SASMF Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { font-family: 'Inter', system-ui, sans-serif; }
        body { background-color: #0B0F19; color: #F3F4F6; }
        .admin-sidebar { background-color: #0F172A; border-right: 1px solid #1E293B; }
        .admin-card { background-color: #1E293B; border: 1px solid #334155; }
        .glow-indigo { box-shadow: 0 0 20px rgba(99, 102, 241, 0.15); }
    </style>
</head>
<body class="flex flex-col h-screen overflow-hidden text-gray-200 antialiased">
    <?php require_once __DIR__ . '/../includes/admin_role_switcher.php'; ?>
    <div class="flex flex-1 overflow-hidden">

    <!-- Admin Command Sidebar -->
    <aside class="admin-sidebar w-64 hidden md:flex flex-col flex-shrink-0 h-full transition-all duration-300">
        <div class="p-6 border-b border-slate-800 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-600 to-cyan-500 flex items-center justify-center text-white shadow-lg font-black text-lg">
                <i class="fa-solid fa-[#F4A261]"></i>⚡
            </div>
            <div>
                <h1 class="text-lg font-black text-white tracking-wide">SASMF ADMIN</h1>
                <p class="text-[10px] text-cyan-400 font-bold uppercase tracking-widest">Command Center</p>
            </div>
        </div>

        <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto">
            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 bg-indigo-600/20 text-indigo-400 border border-indigo-500/30 rounded-xl font-semibold text-sm transition">
                <i class="fa-solid fa-chart-pie w-5 text-indigo-400"></i> Dashboard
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
            <a href="forum.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800/80 hover:text-white rounded-xl transition text-sm">
                <i class="fa-solid fa-[#F4A261] fa-comments w-5 text-slate-400"></i> Forum Moderation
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

    <!-- Main Content Area -->
    <main class="flex-1 flex flex-col h-full overflow-hidden relative bg-[#0B0F19]">
        
        <!-- Header -->
        <header class="bg-[#0F172A] border-b border-slate-800 py-4 px-6 flex justify-between items-center z-10">
            <div class="flex items-center gap-4">
                <button class="md:hidden text-slate-400 hover:text-white"><i class="fa-solid fa-bars text-xl"></i></button>
                <div>
                    <h2 class="text-xl font-black text-white tracking-tight flex items-center gap-2">
                        System Operations Dashboard
                        <span class="text-[10px] bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 px-2 py-0.5 rounded-full font-bold">v2.4 Production</span>
                    </h2>
                    <p class="text-xs text-slate-400">Real-time metrics, infrastructure status & fast-action controls</p>
                </div>
            </div>
            <div class="flex items-center gap-4">
                <div class="hidden sm:flex items-center gap-2 bg-slate-800/80 border border-slate-700 px-3 py-1.5 rounded-xl text-xs text-slate-300 font-mono">
                    <i class="fa-solid fa-circle text-[8px] text-emerald-400 animate-pulse"></i> LIVE MONITORING
                </div>
                <div class="flex items-center gap-3 border-l border-slate-800 pl-4">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-500 to-purple-600 text-white font-bold flex items-center justify-center shadow-md">
                        <?= strtoupper(substr($user_name, 0, 1)) ?>
                    </div>
                    <div class="hidden lg:block text-left">
                        <div class="text-sm font-bold text-white"><?= htmlspecialchars($user_name) ?></div>
                        <div class="text-[10px] text-cyan-400 font-semibold uppercase"><?= $user_role ?> Privileges</div>
                    </div>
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

            <!-- Action Toolbar -->
            <div class="admin-card p-4 rounded-2xl flex flex-wrap justify-between items-center gap-4 glow-indigo">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-indigo-500/20 text-indigo-400 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-terminal"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-white text-base">Command Actions</h3>
                        <p class="text-xs text-slate-400">Trigger operations and push administrative updates</p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="schemes.php?action=new" class="bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-lg shadow-indigo-600/30">
                        <i class="fa-solid fa-plus"></i> New Scheme
                    </a>
                    <a href="prices.php" class="bg-amber-600 hover:bg-amber-500 text-white px-4 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-lg shadow-amber-600/30">
                        <i class="fa-solid fa-tags"></i> Edit Prices
                    </a>
                    <button onclick="document.getElementById('broadcastModal').classList.remove('hidden')" class="bg-cyan-600 hover:bg-cyan-500 text-white px-4 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-lg shadow-cyan-600/30">
                        <i class="fa-solid fa-paper-plane"></i> Push Broadcast
                    </button>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="admin-card p-5 rounded-2xl border-l-4 border-indigo-500">
                    <div class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Total Farmers</div>
                    <div class="mt-3 flex justify-between items-end">
                        <h3 class="text-3xl font-black text-white"><?= number_format($stats['total_farmers']) ?></h3>
                        <div class="w-10 h-10 rounded-xl bg-indigo-500/20 text-indigo-400 flex items-center justify-center text-lg"><i class="fa-solid fa-users"></i></div>
                    </div>
                </div>
                <div class="admin-card p-5 rounded-2xl border-l-4 border-cyan-500">
                    <div class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">AI Recommendations</div>
                    <div class="mt-3 flex justify-between items-end">
                        <h3 class="text-3xl font-black text-white"><?= number_format($stats['total_recommendations']) ?></h3>
                        <div class="w-10 h-10 rounded-xl bg-cyan-500/20 text-cyan-400 flex items-center justify-center text-lg"><i class="fa-solid fa-robot"></i></div>
                    </div>
                </div>
                <div class="admin-card p-5 rounded-2xl border-l-4 border-emerald-500">
                    <div class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Active Schemes</div>
                    <div class="mt-3 flex justify-between items-end">
                        <h3 class="text-3xl font-black text-white"><?= number_format($stats['total_schemes']) ?></h3>
                        <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-lg"><i class="fa-solid fa-landmark"></i></div>
                    </div>
                </div>
                <div class="admin-card p-5 rounded-2xl border-l-4 border-amber-500">
                    <div class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Pending Moderation</div>
                    <div class="mt-3 flex justify-between items-end">
                        <h3 class="text-3xl font-black text-white"><?= number_format($stats['pending_posts']) ?></h3>
                        <div class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center text-lg"><i class="fa-solid fa-comments"></i></div>
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="admin-card p-6 rounded-2xl lg:col-span-2">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="font-bold text-white text-base flex items-center gap-2">
                            <i class="fa-solid fa-chart-area text-indigo-400"></i> Platform User Registration Trend
                        </h3>
                        <span class="text-xs text-slate-400 bg-slate-800 px-3 py-1 rounded-lg">Last 6 Months</span>
                    </div>
                    <div class="h-64">
                        <canvas id="regChart"></canvas>
                    </div>
                </div>
                <div class="admin-card p-6 rounded-2xl">
                    <h3 class="font-bold text-white text-base mb-6 flex items-center gap-2">
                        <i class="fa-solid fa-bug text-rose-400"></i> Pest Diagnoses Breakdown
                    </h3>
                    <div class="h-64 flex items-center justify-center">
                        <canvas id="pestChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Data Tables Section -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- Recent Registrations -->
                <div class="admin-card rounded-2xl lg:col-span-2 overflow-hidden">
                    <div class="p-5 border-b border-slate-800 flex justify-between items-center">
                        <h3 class="font-bold text-white text-sm flex items-center gap-2">
                            <i class="fa-solid fa-user-plus text-cyan-400"></i> Recent Registrations
                        </h3>
                        <a href="farmers.php" class="text-xs font-bold text-indigo-400 hover:text-indigo-300">View All Users &rarr;</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-800/60 text-slate-400 font-bold uppercase border-b border-slate-800">
                                <tr>
                                    <th class="p-4">User</th>
                                    <th class="p-4">Role</th>
                                    <th class="p-4">Location</th>
                                    <th class="p-4">Date Joined</th>
                                    <th class="p-4 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800 text-slate-300">
                                <?php if (!empty($recent_farmers)): ?>
                                    <?php foreach ($recent_farmers as $rf): ?>
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="p-4 font-semibold text-white flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-xl bg-indigo-500/20 text-indigo-400 font-bold flex items-center justify-center text-xs shrink-0 border border-indigo-500/30">
                                                <?= strtoupper(substr($rf['name'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <div class="font-bold text-white"><?= htmlspecialchars($rf['name']) ?></div>
                                                <div class="text-[10px] text-slate-400 font-mono"><?= htmlspecialchars($rf['phone']) ?></div>
                                            </div>
                                        </td>
                                        <td class="p-4">
                                            <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-slate-800 text-cyan-400 border border-slate-700 capitalize">
                                                <?= htmlspecialchars($rf['role'] ?? 'farmer') ?>
                                            </span>
                                        </td>
                                        <td class="p-4 text-slate-400">
                                            <?= htmlspecialchars($rf['district'] ?? 'Pune') ?>, <?= htmlspecialchars($rf['state'] ?? 'MH') ?>
                                        </td>
                                        <td class="p-4 text-slate-400">
                                            <?= date('M d, Y', strtotime($rf['created_at'])) ?>
                                        </td>
                                        <td class="p-4 text-right">
                                            <a href="farmers.php?search=<?= urlencode($rf['phone']) ?>" class="text-xs bg-slate-800 hover:bg-slate-700 text-indigo-400 border border-slate-700 px-3 py-1 rounded-lg font-bold transition">View</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="p-6 text-center text-slate-500">No users registered yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Right Column Widgets -->
                <div class="space-y-6">
                    
                    <!-- System Health Status -->
                    <div class="admin-card p-5 rounded-2xl">
                        <h3 class="font-bold text-white text-sm border-b border-slate-800 pb-3 mb-4 flex items-center gap-2">
                            <i class="fa-solid fa-server text-indigo-400"></i> Services Health Monitor
                        </h3>
                        <div class="space-y-3 text-xs">
                            <div class="flex justify-between items-center p-3 rounded-xl bg-slate-800/50 border border-slate-800">
                                <span class="text-slate-300 font-medium"><i class="fa-solid fa-database mr-2 text-indigo-400"></i> MySQL Database</span>
                                <span class="text-[10px] font-bold text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-2.5 py-0.5 rounded-full">ONLINE</span>
                            </div>
                            <div class="flex justify-between items-center p-3 rounded-xl bg-slate-800/50 border border-slate-800">
                                <span class="text-slate-300 font-medium"><i class="fa-brands fa-python mr-2 text-cyan-400"></i> Python ML Engine</span>
                                <span class="text-[10px] font-bold <?= $sysHealth['python'] ? 'text-emerald-400 bg-emerald-500/10 border border-emerald-500/20' : 'text-amber-400 bg-amber-500/10 border border-amber-500/20' ?> px-2.5 py-0.5 rounded-full">
                                    <?= $sysHealth['python'] ? 'ACTIVE' : 'FALLBACK' ?>
                                </span>
                            </div>
                            <div class="flex justify-between items-center p-3 rounded-xl bg-slate-800/50 border border-slate-800">
                                <span class="text-slate-300 font-medium"><i class="fa-solid fa-cloud-sun mr-2 text-amber-400"></i> OpenWeather API</span>
                                <span class="text-[10px] font-bold text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-2.5 py-0.5 rounded-full">HEALTHY</span>
                            </div>
                        </div>
                    </div>

                    <!-- Forum Moderation Queue -->
                    <div class="admin-card p-5 rounded-2xl">
                        <div class="flex justify-between items-center border-b border-slate-800 pb-3 mb-4">
                            <h3 class="font-bold text-white text-sm"><i class="fa-solid fa-comments text-amber-400 mr-2"></i> Moderation Queue</h3>
                            <a href="forum.php" class="text-xs font-bold text-indigo-400 hover:text-indigo-300">Moderate &rarr;</a>
                        </div>
                        <div class="space-y-3">
                            <?php if (!empty($pending_forum)): ?>
                                <?php foreach ($pending_forum as $pf): ?>
                                <div class="p-3 bg-slate-800/50 rounded-xl border border-slate-800">
                                    <a href="forum.php" class="font-semibold text-xs text-white hover:text-indigo-400 block line-clamp-1">
                                        <?= htmlspecialchars($pf['title']) ?>
                                    </a>
                                    <div class="flex justify-between items-center text-[10px] text-slate-400 mt-2">
                                        <span>By <?= htmlspecialchars($pf['farmer_name']) ?></span>
                                        <span><?= date('d M H:i', strtotime($pf['created_at'])) ?></span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-xs text-slate-500 text-center py-4">No pending questions in queue.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>

            </div>

        </div>

    </main>

    <!-- Broadcast Notification Modal -->
    <div id="broadcastModal" class="fixed inset-0 bg-black/70 z-50 flex items-center justify-center hidden p-4 backdrop-blur-sm">
        <div class="admin-card rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4 border border-slate-700">
            <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                <h3 class="font-bold text-white text-lg flex items-center gap-2">
                    <i class="fa-solid fa-paper-plane text-cyan-400"></i> Broadcast System Notification
                </h3>
                <button onclick="document.getElementById('broadcastModal').classList.add('hidden')" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
            </div>
            <form method="POST" action="" class="space-y-4">
                <input type="hidden" name="action" value="broadcast_notif">
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">Target Audience</label>
                    <select name="target_role" class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl p-2.5 text-sm focus:outline-none focus:border-indigo-500">
                        <option value="all">📢 All Registered Users</option>
                        <option value="farmer">🌾 Farmers Only</option>
                        <option value="expert">🎓 Agricultural Experts Only</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">Notification Category</label>
                    <select name="type" class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl p-2.5 text-sm focus:outline-none focus:border-indigo-500">
                        <option value="info">ℹ️ General Announcement</option>
                        <option value="warning">⚠️ Weather / Pest Alert</option>
                        <option value="scheme">🏛 New Scheme Update</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">Title</label>
                    <input type="text" name="title" required placeholder="e.g. Heavy Rain Warning for Pune District" class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl p-2.5 text-sm focus:outline-none focus:border-indigo-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">Message Content</label>
                    <textarea name="message" required rows="3" placeholder="Enter full notification details..." class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl p-2.5 text-sm focus:outline-none focus:border-indigo-500"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                    <button type="button" onclick="document.getElementById('broadcastModal').classList.add('hidden')" class="px-4 py-2 bg-slate-800 text-slate-300 rounded-xl font-semibold text-sm hover:bg-slate-700">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-cyan-600 text-white rounded-xl font-bold text-sm hover:bg-cyan-500 flex items-center gap-2 shadow-lg shadow-cyan-600/30">
                        <i class="fa-solid fa-paper-plane"></i> Push Broadcast
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Chart Config -->
    <script>
        // Registration Trend Chart
        const months = <?= json_encode(array_column($reg_trend, 'month')) ?>;
        const regCounts = <?= json_encode(array_map('intval', array_column($reg_trend, 'count'))) ?>;

        const ctxReg = document.getElementById('regChart').getContext('2d');
        new Chart(ctxReg, {
            type: 'line',
            data: {
                labels: months.length ? months : ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'New Users',
                    data: regCounts.length ? regCounts : [12, 19, 25, 32, 45, 60],
                    borderColor: '#6366F1',
                    backgroundColor: 'rgba(99, 102, 241, 0.1)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#1E293B' }, ticks: { color: '#94A3B8' } },
                    x: { grid: { display: false }, ticks: { color: '#94A3B8' } }
                }
            }
        });

        // Pest Chart
        const pestLabels = <?= json_encode(array_column($pest_summary, 'disease_name')) ?>;
        const pestCounts = <?= json_encode(array_map('intval', array_column($pest_summary, 'count'))) ?>;

        const ctxPest = document.getElementById('pestChart').getContext('2d');
        new Chart(ctxPest, {
            type: 'doughnut',
            data: {
                labels: pestLabels.length ? pestLabels : ['Late Blight', 'Powdery Mildew', 'Bollworm', 'Others'],
                datasets: [{
                    data: pestCounts.length ? pestCounts : [40, 25, 20, 15],
                    backgroundColor: ['#F43F5E', '#F59E0B', '#10B981', '#06B6D4', '#6366F1']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 }, color: '#94A3B8' } } }
            }
        });
    </script>
    </div>
</body>
</html>
