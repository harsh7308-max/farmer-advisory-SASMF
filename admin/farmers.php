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

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=users_export_' . date('Y-m-d') . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Name', 'Phone', 'Email', 'Role', 'Status', 'State', 'District', 'Land (Acres)', 'Primary Crops', 'Joined Date']);

    $usersExport = $db->fetchAll("SELECT u.id, u.name, u.phone, u.email, u.role, u.status, u.created_at, fp.state, fp.district, fp.land_size_acres, fp.primary_crops FROM users u LEFT JOIN farmer_profiles fp ON u.id = fp.user_id ORDER BY u.id DESC");
    foreach ($usersExport as $row) {
        fputcsv($output, [
            $row['id'],
            $row['name'],
            $row['phone'],
            $row['email'],
            $row['role'],
            $row['status'],
            $row['state'] ?? 'N/A',
            $row['district'] ?? 'N/A',
            $row['land_size_acres'] ?? 'N/A',
            $row['primary_crops'] ?? 'N/A',
            $row['created_at']
        ]);
    }
    exit;
}

// Handle Status & Role Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $target_id = (int)($_POST['user_id'] ?? 0);
    
    if ($_POST['action'] === 'update_status') {
        $new_status = $_POST['status'] ?? 'active';
        if ($target_id === $_SESSION['user_id'] && $new_status !== 'active') {
            $error = "You cannot deactivate or ban your own logged-in account.";
        } else {
            try {
                $db->execute("UPDATE users SET status = ? WHERE id = ?", [$new_status, $target_id]);
                $success = "User status updated to " . ucfirst($new_status) . ".";
            } catch (Exception $e) {
                $error = "Failed to update status: " . $e->getMessage();
            }
        }
    }

    if ($_POST['action'] === 'update_role') {
        $new_role = $_POST['role'] ?? 'farmer';
        try {
            $db->execute("UPDATE users SET role = ? WHERE id = ?", [$new_role, $target_id]);
            $success = "User role updated to " . ucfirst($new_role) . ".";
        } catch (Exception $e) {
            $error = "Failed to update role: " . $e->getMessage();
        }
    }

    if ($_POST['action'] === 'delete_user') {
        if ($target_id === $_SESSION['user_id']) {
            $error = "You cannot delete your own account.";
        } else {
            try {
                $db->execute("DELETE FROM users WHERE id = ?", [$target_id]);
                $success = "User deleted successfully.";
            } catch (Exception $e) {
                $error = "Failed to delete user: " . $e->getMessage();
            }
        }
    }
}

// Filters & Search
$search        = trim($_GET['search'] ?? '');
$filter_state  = trim($_GET['state'] ?? '');
$filter_role   = trim($_GET['role'] ?? '');
$filter_status = trim($_GET['status'] ?? '');

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(u.name LIKE ? OR u.phone LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if (!empty($filter_state)) {
    $where[] = "fp.state = ?";
    $params[] = $filter_state;
}
if (!empty($filter_role)) {
    $where[] = "u.role = ?";
    $params[] = $filter_role;
}
if (!empty($filter_status)) {
    $where[] = "u.status = ?";
    $params[] = $filter_status;
}

$whereClause = implode(" AND ", $where);

try {
    $farmers = $db->fetchAll("SELECT u.*, fp.state, fp.district, fp.village, fp.land_size_acres, fp.soil_type, fp.irrigation_type, fp.primary_crops FROM users u LEFT JOIN farmer_profiles fp ON u.id = fp.user_id WHERE $whereClause ORDER BY u.id DESC", $params);
    $total_count  = count($farmers);
    $active_count = $db->fetchOne("SELECT COUNT(*) as c FROM users WHERE status = 'active'")['c'] ?? 0;
    $farmer_count = $db->fetchOne("SELECT COUNT(*) as c FROM users WHERE role = 'farmer'")['c'] ?? 0;
} catch (Exception $e) {
    $farmers = [];
    $total_count = 0;
    $active_count = 0;
    $farmer_count = 0;
}

$user_name = $_SESSION['user_name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User & Farmer Management | Admin SASMF</title>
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
                <p class="text-[10px] text-cyan-400 font-bold uppercase tracking-widest">User Operations</p>
            </div>
        </div>

        <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto">
            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800/80 hover:text-white rounded-xl transition text-sm">
                <i class="fa-solid fa-chart-pie w-5 text-slate-400"></i> Dashboard
            </a>
            <a href="farmers.php" class="flex items-center gap-3 px-4 py-3 bg-indigo-600/20 text-indigo-400 border border-indigo-500/30 rounded-xl font-semibold text-sm transition">
                <i class="fa-solid fa-users-gear w-5 text-indigo-400"></i> User Management
            </a>
            <a href="schemes.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800/80 hover:text-white rounded-xl transition text-sm">
                <i class="fa-solid fa-landmark w-5 text-slate-400"></i> Govt Schemes
            </a>
            <a href="prices.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800/80 hover:text-white rounded-xl transition text-sm">
                <i class="fa-solid fa-chart-line w-5 text-slate-400"></i> Market Prices
            </a>
            <a href="forum.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800/80 hover:text-white rounded-xl transition text-sm">
                <i class="fa-solid fa-comments w-5 text-slate-400"></i> Forum Moderation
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
                    <h2 class="text-xl font-black text-white tracking-tight">User & Farmer Directory</h2>
                    <p class="text-xs text-slate-400">Manage user credentials, status, role assignments & farm metadata</p>
                </div>
            </div>
            <a href="farmers.php?export=csv" class="bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-lg shadow-indigo-600/30">
                <i class="fa-solid fa-file-csv text-sm"></i> Export CSV Dataset
            </a>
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

            <!-- Stats Strip -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="admin-card p-4 rounded-xl border-l-4 border-indigo-500 flex justify-between items-center">
                    <div>
                        <div class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Total Accounts</div>
                        <div class="text-2xl font-black text-white mt-1"><?= $total_count ?></div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-indigo-500/20 text-indigo-400 flex items-center justify-center text-lg"><i class="fa-solid fa-users"></i></div>
                </div>
                <div class="admin-card p-4 rounded-xl border-l-4 border-cyan-500 flex justify-between items-center">
                    <div>
                        <div class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Registered Farmers</div>
                        <div class="text-2xl font-black text-white mt-1"><?= $farmer_count ?></div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-cyan-500/20 text-cyan-400 flex items-center justify-center text-lg"><i class="fa-solid fa-tractor"></i></div>
                </div>
                <div class="admin-card p-4 rounded-xl border-l-4 border-emerald-500 flex justify-between items-center">
                    <div>
                        <div class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Active Status</div>
                        <div class="text-2xl font-black text-white mt-1"><?= $active_count ?></div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-lg"><i class="fa-solid fa-user-check"></i></div>
                </div>
            </div>

            <!-- Filter Controls -->
            <form method="GET" action="farmers.php" class="admin-card p-4 rounded-2xl flex flex-wrap gap-3 items-center justify-between">
                <div class="flex flex-wrap gap-3 items-center flex-1">
                    <div class="relative flex-1 min-w-[220px]">
                        <i class="fa-solid fa-search absolute left-3.5 top-3 text-slate-500 text-xs"></i>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search name, phone or email..." class="w-full bg-slate-900 border border-slate-700 text-white pl-9 pr-3 py-2 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
                    </div>
                    <select name="role" class="bg-slate-900 border border-slate-700 text-white rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-indigo-500">
                        <option value="">All Roles</option>
                        <option value="farmer" <?= $filter_role === 'farmer' ? 'selected' : '' ?>>🚜 Farmer</option>
                        <option value="expert" <?= $filter_role === 'expert' ? 'selected' : '' ?>>🎓 Agricultural Expert</option>
                        <option value="admin" <?= $filter_role === 'admin' ? 'selected' : '' ?>>⚙️ Admin</option>
                    </select>
                    <select name="status" class="bg-slate-900 border border-slate-700 text-white rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-indigo-500">
                        <option value="">All Statuses</option>
                        <option value="active" <?= $filter_status === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $filter_status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        <option value="banned" <?= $filter_status === 'banned' ? 'selected' : '' ?>>Banned</option>
                    </select>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2 rounded-xl text-xs font-bold transition">Filter</button>
                    <?php if (!empty($search) || !empty($filter_role) || !empty($filter_status)): ?>
                    <a href="farmers.php" class="text-xs text-slate-400 hover:text-rose-400 font-semibold underline">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- User Directory Table -->
            <div class="admin-card rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-800/60 text-slate-400 font-bold uppercase border-b border-slate-800">
                            <tr>
                                <th class="p-4">User Identity</th>
                                <th class="p-4">Assigned Role</th>
                                <th class="p-4">Contact</th>
                                <th class="p-4">Location & Land</th>
                                <th class="p-4">Status</th>
                                <th class="p-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800 text-slate-300">
                            <?php if (!empty($farmers)): ?>
                                <?php foreach ($farmers as $f): ?>
                                <tr class="hover:bg-slate-800/40 transition">
                                    <td class="p-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-xl bg-indigo-500/20 text-indigo-400 font-bold flex items-center justify-center text-xs shrink-0 border border-indigo-500/30">
                                                <?= strtoupper(substr($f['name'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <div class="font-bold text-white"><?= htmlspecialchars($f['name']) ?></div>
                                                <div class="text-[10px] text-slate-400 font-mono">ID: #<?= $f['id'] ?> &bull; Joined <?= date('M d, Y', strtotime($f['created_at'])) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <form method="POST" action="" class="inline-block">
                                            <input type="hidden" name="action" value="update_role">
                                            <input type="hidden" name="user_id" value="<?= $f['id'] ?>">
                                            <select name="role" onchange="this.form.submit()" class="text-xs font-bold px-2.5 py-1 rounded-lg border border-slate-700 bg-slate-900 text-cyan-400 focus:outline-none">
                                                <option value="farmer" <?= $f['role'] === 'farmer' ? 'selected' : '' ?>>🚜 Farmer</option>
                                                <option value="expert" <?= $f['role'] === 'expert' ? 'selected' : '' ?>>🎓 Expert</option>
                                                <option value="admin" <?= $f['role'] === 'admin' ? 'selected' : '' ?>>⚙️ Admin</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td class="p-4 text-slate-300">
                                        <div class="font-bold font-mono"><i class="fa-solid fa-phone text-slate-500 mr-1"></i><?= htmlspecialchars($f['phone']) ?></div>
                                        <?php if (!empty($f['email'])): ?>
                                        <div class="text-slate-400 text-[11px] mt-0.5"><i class="fa-solid fa-envelope text-slate-500 mr-1"></i><?= htmlspecialchars($f['email']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4">
                                        <div class="font-bold text-white"><?= htmlspecialchars($f['district'] ?? 'Pune') ?>, <?= htmlspecialchars($f['state'] ?? 'MH') ?></div>
                                        <div class="text-[11px] text-slate-400 mt-0.5">
                                            <?= !empty($f['land_size_acres']) ? $f['land_size_acres'] . ' Acres' : 'No land logged' ?>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <form method="POST" action="" class="inline-block">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="user_id" value="<?= $f['id'] ?>">
                                            <select name="status" onchange="this.form.submit()" class="text-xs font-bold px-2 py-1 rounded-lg border border-slate-700 <?= $f['status'] === 'active' ? 'bg-emerald-500/10 text-emerald-400' : ($f['status'] === 'banned' ? 'bg-rose-500/10 text-rose-400' : 'bg-slate-800 text-slate-400') ?> focus:outline-none">
                                                <option value="active" <?= $f['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                                <option value="inactive" <?= $f['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                                <option value="banned" <?= $f['status'] === 'banned' ? 'selected' : '' ?>>Banned</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td class="p-4 text-right space-x-2">
                                        <button onclick="viewUserModal(<?= htmlspecialchars(json_encode($f)) ?>)" class="text-xs bg-slate-800 hover:bg-slate-700 text-cyan-400 border border-slate-700 px-3 py-1 rounded-lg font-bold transition">
                                            <i class="fa-solid fa-eye"></i> Profile
                                        </button>
                                        <?php if ($f['id'] !== $_SESSION['user_id']): ?>
                                        <form method="POST" action="" class="inline-block" onsubmit="return confirm('Delete user account <?= htmlspecialchars($f['name']) ?>?')">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?= $f['id'] ?>">
                                            <button type="submit" class="text-xs bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/20 px-2.5 py-1 rounded-lg font-bold transition">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="p-8 text-center text-slate-500">No users found matching query.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

    </main>

    <!-- User View Modal -->
    <div id="userModal" class="fixed inset-0 bg-black/70 z-50 flex items-center justify-center hidden p-4 backdrop-blur-sm">
        <div class="admin-card rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4 border border-slate-700">
            <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                <h3 class="font-bold text-white text-base flex items-center gap-2">
                    <i class="fa-solid fa-id-card text-indigo-400"></i> Farmer Profile Deep Inspection
                </h3>
                <button onclick="document.getElementById('userModal').classList.add('hidden')" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
            </div>
            <div id="userModalBody" class="space-y-3 text-xs"></div>
            <div class="flex justify-end border-t border-slate-800 pt-3">
                <button onclick="document.getElementById('userModal').classList.add('hidden')" class="px-4 py-2 bg-slate-800 text-slate-300 rounded-xl font-semibold text-xs hover:bg-slate-700">Close</button>
            </div>
        </div>
    </div>

    <script>
        function viewUserModal(user) {
            const body = document.getElementById('userModalBody');
            body.innerHTML = `
                <div class="flex items-center gap-3 p-3 bg-slate-900/80 rounded-xl border border-slate-800">
                    <div class="w-12 h-12 rounded-xl bg-indigo-600 text-white font-bold flex items-center justify-center text-lg">
                        ${user.name.charAt(0).toUpperCase()}
                    </div>
                    <div>
                        <div class="font-bold text-sm text-white">${user.name}</div>
                        <div class="text-[11px] text-slate-400">Account Registered: ${user.created_at}</div>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <div class="p-2.5 bg-slate-900/60 rounded-lg border border-slate-800"><span class="text-slate-500 block">Phone</span><strong class="text-white font-mono">${user.phone}</strong></div>
                    <div class="p-2.5 bg-slate-900/60 rounded-lg border border-slate-800"><span class="text-slate-500 block">Email</span><strong class="text-white">${user.email || 'N/A'}</strong></div>
                    <div class="p-2.5 bg-slate-900/60 rounded-lg border border-slate-800"><span class="text-slate-500 block">Role</span><strong class="text-cyan-400 capitalize">${user.role}</strong></div>
                    <div class="p-2.5 bg-slate-900/60 rounded-lg border border-slate-800"><span class="text-slate-500 block">Status</span><strong class="text-emerald-400 capitalize">${user.status}</strong></div>
                    <div class="p-2.5 bg-slate-900/60 rounded-lg border border-slate-800"><span class="text-slate-500 block">State</span><strong class="text-white">${user.state || 'N/A'}</strong></div>
                    <div class="p-2.5 bg-slate-900/60 rounded-lg border border-slate-800"><span class="text-slate-500 block">District</span><strong class="text-white">${user.district || 'N/A'}</strong></div>
                    <div class="p-2.5 bg-slate-900/60 rounded-lg border border-slate-800"><span class="text-slate-500 block">Village</span><strong class="text-white">${user.village || 'N/A'}</strong></div>
                    <div class="p-2.5 bg-slate-900/60 rounded-lg border border-slate-800"><span class="text-slate-500 block">Land Size</span><strong class="text-white">${user.land_size_acres ? user.land_size_acres + ' Acres' : 'N/A'}</strong></div>
                    <div class="p-2.5 bg-slate-900/60 rounded-lg border border-slate-800 col-span-2"><span class="text-slate-500 block">Soil & Irrigation</span><strong class="text-white">${user.soil_type || 'N/A'} &bull; ${user.irrigation_type || 'N/A'}</strong></div>
                    <div class="p-2.5 bg-slate-900/60 rounded-lg border border-slate-800 col-span-2"><span class="text-slate-500 block">Primary Crops</span><strong class="text-amber-400">${user.primary_crops || 'N/A'}</strong></div>
                </div>
            `;
            document.getElementById('userModal').classList.remove('hidden');
        }
    </script>
</body>
</html>
