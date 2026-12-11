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

// Auto-initialize government_schemes table if not exists
try {
    $db->execute("
        CREATE TABLE IF NOT EXISTS government_schemes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            ministry VARCHAR(255),
            category VARCHAR(100) DEFAULT 'Central Govt',
            deadline DATE,
            application_link VARCHAR(255),
            description TEXT,
            eligibility TEXT,
            benefits TEXT,
            active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
} catch (Exception $e) {
    error_log("government_schemes init error: " . $e->getMessage());
}

// Handle Scheme Add / Edit / Toggle / Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'add_scheme' || $action === 'edit_scheme') {
        $title       = trim($_POST['title'] ?? '');
        $ministry    = trim($_POST['ministry'] ?? '');
        $category    = trim($_POST['category'] ?? '');
        $deadline    = !empty($_POST['deadline']) ? $_POST['deadline'] : null;
        $app_link    = trim($_POST['application_link'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $eligibility = trim($_POST['eligibility'] ?? '');
        $benefits    = trim($_POST['benefits'] ?? '');

        if (!empty($title)) {
            try {
                if ($action === 'add_scheme') {
                    $db->execute("INSERT INTO government_schemes (title, ministry, category, deadline, application_link, description, eligibility, benefits, active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)",
                        [$title, $ministry, $category, $deadline, $app_link, $description, $eligibility, $benefits]);
                    $success = "Scheme '$title' added successfully.";
                } else {
                    $id = (int)$_POST['scheme_id'];
                    $db->execute("UPDATE government_schemes SET title=?, ministry=?, category=?, deadline=?, application_link=?, description=?, eligibility=?, benefits=? WHERE id=?",
                        [$title, $ministry, $category, $deadline, $app_link, $description, $eligibility, $benefits, $id]);
                    $success = "Scheme '$title' updated successfully.";
                }
            } catch (Exception $e) {
                $error = "Database error: " . $e->getMessage();
            }
        } else {
            $error = "Scheme title is required.";
        }
    }

    if ($action === 'toggle_status') {
        $id = (int)$_POST['scheme_id'];
        try {
            $curr = $db->fetchOne("SELECT active FROM government_schemes WHERE id = ?", [$id]);
            $newActive = $curr['active'] ? 0 : 1;
            $db->execute("UPDATE government_schemes SET active = ? WHERE id = ?", [$newActive, $id]);
            $success = "Scheme status updated.";
        } catch (Exception $e) {
            $error = "Failed to update status.";
        }
    }

    if ($action === 'delete_scheme') {
        $id = (int)$_POST['scheme_id'];
        try {
            $db->execute("DELETE FROM government_schemes WHERE id = ?", [$id]);
            $success = "Scheme deleted successfully.";
        } catch (Exception $e) {
            $error = "Failed to delete scheme.";
        }
    }
}

// Search & Filter
$search   = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(title LIKE ? OR ministry LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if (!empty($category)) {
    $where[] = "category = ?";
    $params[] = $category;
}

$whereClause = implode(" AND ", $where);

try {
    $schemes = $db->fetchAll("SELECT * FROM government_schemes WHERE $whereClause ORDER BY id DESC", $params);
    $categories = $db->fetchAll("SELECT DISTINCT category FROM government_schemes WHERE category IS NOT NULL AND category != ''");
} catch (Exception $e) {
    $schemes = [];
    $categories = [];
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Government Schemes Admin | SASMF Portal</title>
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
                <p class="text-[10px] text-cyan-400 font-bold uppercase tracking-widest">Schemes Manager</p>
            </div>
        </div>

        <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto">
            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800/80 hover:text-white rounded-xl transition text-sm">
                <i class="fa-solid fa-chart-pie w-5 text-slate-400"></i> Dashboard
            </a>
            <a href="farmers.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800/80 hover:text-white rounded-xl transition text-sm">
                <i class="fa-solid fa-users-gear w-5 text-slate-400"></i> User Management
            </a>
            <a href="schemes.php" class="flex items-center gap-3 px-4 py-3 bg-indigo-600/20 text-indigo-400 border border-indigo-500/30 rounded-xl font-semibold text-sm transition">
                <i class="fa-solid fa-landmark w-5 text-indigo-400"></i> Govt Schemes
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
                    <h2 class="text-xl font-black text-white tracking-tight">Government Subsidies & Schemes</h2>
                    <p class="text-xs text-slate-400">Manage agricultural welfare programs, eligibility rules & portal links</p>
                </div>
            </div>
            <button onclick="openSchemeModal()" class="bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-lg shadow-indigo-600/30">
                <i class="fa-solid fa-plus"></i> Add New Scheme
            </button>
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
            <form method="GET" action="schemes.php" class="admin-card p-4 rounded-2xl flex flex-wrap gap-3 items-center justify-between">
                <div class="flex flex-wrap gap-3 items-center flex-1">
                    <div class="relative flex-1 min-w-[220px]">
                        <i class="fa-solid fa-search absolute left-3.5 top-3 text-slate-500 text-xs"></i>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search scheme title or ministry..." class="w-full bg-slate-900 border border-slate-700 text-white pl-9 pr-3 py-2 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
                    </div>
                    <select name="category" class="bg-slate-900 border border-slate-700 text-white rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-indigo-500">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat['category']) ?>" <?= $category === $cat['category'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['category']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2 rounded-xl text-xs font-bold transition">Filter</button>
                    <?php if (!empty($search) || !empty($category)): ?>
                    <a href="schemes.php" class="text-xs text-slate-400 hover:text-rose-400 font-semibold underline">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- Table -->
            <div class="admin-card rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-800/60 text-slate-400 font-bold uppercase border-b border-slate-800">
                            <tr>
                                <th class="p-4">Scheme Details</th>
                                <th class="p-4">Category & Ministry</th>
                                <th class="p-4">Deadline</th>
                                <th class="p-4">Status</th>
                                <th class="p-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800 text-slate-300">
                            <?php if (!empty($schemes)): ?>
                                <?php foreach ($schemes as $s): ?>
                                <tr class="hover:bg-slate-800/40 transition">
                                    <td class="p-4 max-w-md">
                                        <div class="font-bold text-white text-sm mb-1"><?= htmlspecialchars($s['title']) ?></div>
                                        <div class="text-xs text-slate-400 line-clamp-2"><?= htmlspecialchars($s['description'] ?? 'No description provided') ?></div>
                                        <?php if (!empty($s['application_link'])): ?>
                                        <a href="<?= htmlspecialchars($s['application_link']) ?>" target="_blank" class="text-[11px] text-cyan-400 hover:underline mt-1.5 inline-flex items-center gap-1">
                                            <i class="fa-solid fa-external-link text-[9px]"></i> Portal Link
                                        </a>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 text-xs">
                                        <span class="font-semibold text-purple-300 bg-purple-500/10 border border-purple-500/20 px-2.5 py-0.5 rounded-full inline-block mb-1">
                                            <?= htmlspecialchars($s['category'] ?? 'Financial') ?>
                                        </span>
                                        <div class="text-slate-400"><?= htmlspecialchars($s['ministry'] ?? 'Ministry of Agriculture') ?></div>
                                    </td>
                                    <td class="p-4 text-slate-400 font-mono">
                                        <?= !empty($s['deadline']) ? date('M d, Y', strtotime($s['deadline'])) : 'Ongoing' ?>
                                    </td>
                                    <td class="p-4">
                                        <form method="POST" action="" class="inline-block">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="scheme_id" value="<?= $s['id'] ?>">
                                            <button type="submit" class="text-xs font-bold px-3 py-1 rounded-full cursor-pointer <?= $s['active'] ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-slate-800 text-slate-400 border border-slate-700' ?>">
                                                ● <?= $s['active'] ? 'Active' : 'Inactive' ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="p-4 text-right space-x-2">
                                        <button onclick="openSchemeModal(<?= htmlspecialchars(json_encode($s)) ?>)" class="text-xs bg-slate-800 hover:bg-slate-700 text-cyan-400 border border-slate-700 px-3 py-1 rounded-lg font-bold transition">
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </button>
                                        <form method="POST" action="" class="inline-block" onsubmit="return confirm('Delete scheme <?= htmlspecialchars($s['title']) ?>?')">
                                            <input type="hidden" name="action" value="delete_scheme">
                                            <input type="hidden" name="scheme_id" value="<?= $s['id'] ?>">
                                            <button type="submit" class="text-xs bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/20 px-2.5 py-1 rounded-lg font-bold transition">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="p-8 text-center text-slate-500">No schemes found matching search.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

    </main>

    <!-- Scheme Add/Edit Modal -->
    <div id="schemeModal" class="fixed inset-0 bg-black/70 z-50 flex items-center justify-center hidden p-4 backdrop-blur-sm">
        <div class="admin-card rounded-2xl max-w-2xl w-full p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto border border-slate-700">
            <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                <h3 id="modalHeading" class="font-bold text-white text-base flex items-center gap-2">
                    <i class="fa-solid fa-landmark text-indigo-400"></i> Add Government Scheme
                </h3>
                <button onclick="document.getElementById('schemeModal').classList.add('hidden')" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
            </div>
            <form method="POST" action="" id="schemeForm" class="space-y-4 text-xs">
                <input type="hidden" name="action" id="formAction" value="add_scheme">
                <input type="hidden" name="scheme_id" id="schemeId" value="">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-300 mb-1">Scheme Title *</label>
                        <input type="text" name="title" id="inpTitle" required placeholder="e.g. PM Kisan Samman Nidhi" class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl p-2.5 text-xs focus:outline-none focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">Ministry / Department</label>
                        <input type="text" name="ministry" id="inpMinistry" placeholder="e.g. Ministry of Agriculture" class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl p-2.5 text-xs focus:outline-none focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">Category</label>
                        <input type="text" name="category" id="inpCategory" placeholder="e.g. Financial Aid, Credit, Insurance" class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl p-2.5 text-xs focus:outline-none focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">Application Deadline</label>
                        <input type="date" name="deadline" id="inpDeadline" class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl p-2.5 text-xs focus:outline-none focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">Official Portal URL</label>
                        <input type="url" name="application_link" id="inpLink" placeholder="https://pmkisan.gov.in" class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl p-2.5 text-xs focus:outline-none focus:border-indigo-500">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-300 mb-1">Overview Description</label>
                        <textarea name="description" id="inpDescription" rows="3" placeholder="Brief summary of the scheme..." class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl p-2.5 text-xs focus:outline-none focus:border-indigo-500"></textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-300 mb-1">Eligibility Criteria</label>
                        <textarea name="eligibility" id="inpEligibility" rows="2" placeholder="e.g. Small & marginal farmers..." class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl p-2.5 text-xs focus:outline-none focus:border-indigo-500"></textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-300 mb-1">Key Benefits</label>
                        <textarea name="benefits" id="inpBenefits" rows="2" placeholder="e.g. ₹6000 per year direct bank transfer..." class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl p-2.5 text-xs focus:outline-none focus:border-indigo-500"></textarea>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                    <button type="button" onclick="document.getElementById('schemeModal').classList.add('hidden')" class="px-4 py-2 bg-slate-800 text-slate-300 rounded-xl font-semibold text-xs hover:bg-slate-700">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 text-white rounded-xl font-bold text-xs hover:bg-indigo-500 flex items-center gap-2 shadow-lg shadow-indigo-600/30">
                        <i class="fa-solid fa-save"></i> Save Scheme
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openSchemeModal(scheme = null) {
            if (scheme) {
                document.getElementById('modalHeading').innerHTML = '<i class="fa-solid fa-pen text-indigo-400"></i> Edit Scheme';
                document.getElementById('formAction').value = 'edit_scheme';
                document.getElementById('schemeId').value = scheme.id;
                document.getElementById('inpTitle').value = scheme.title || '';
                document.getElementById('inpMinistry').value = scheme.ministry || '';
                document.getElementById('inpCategory').value = scheme.category || '';
                document.getElementById('inpDeadline').value = scheme.deadline || '';
                document.getElementById('inpLink').value = scheme.application_link || '';
                document.getElementById('inpDescription').value = scheme.description || '';
                document.getElementById('inpEligibility').value = scheme.eligibility || '';
                document.getElementById('inpBenefits').value = scheme.benefits || '';
            } else {
                document.getElementById('modalHeading').innerHTML = '<i class="fa-solid fa-landmark text-indigo-400"></i> Add Government Scheme';
                document.getElementById('formAction').value = 'add_scheme';
                document.getElementById('schemeId').value = '';
                document.getElementById('schemeForm').reset();
            }
            document.getElementById('schemeModal').classList.remove('hidden');
        }
    </script>
</body>
</html>
