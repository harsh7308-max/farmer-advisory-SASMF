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

// Auto-initialize market_prices table if not exists
try {
    $db->execute("
        CREATE TABLE IF NOT EXISTS market_prices (
            id INT AUTO_INCREMENT PRIMARY KEY,
            commodity VARCHAR(100) NOT NULL,
            state VARCHAR(100) NOT NULL,
            district VARCHAR(100),
            mandi_name VARCHAR(100) NOT NULL,
            price_per_quintal DECIMAL(10,2) NOT NULL,
            unit VARCHAR(20) DEFAULT 'quintal',
            date DATE NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
} catch (Exception $e) {
    error_log("market_prices init error: " . $e->getMessage());
}

// Handle CRUD operations & CSV Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'add_price' || $action === 'edit_price') {
        $commodity = trim($_POST['commodity'] ?? '');
        $state     = trim($_POST['state'] ?? '');
        $district  = trim($_POST['district'] ?? '');
        $mandi     = trim($_POST['mandi_name'] ?? '');
        $price     = (float)($_POST['price_per_quintal'] ?? 0);
        $unit      = trim($_POST['unit'] ?? 'quintal');
        $date      = !empty($_POST['date']) ? $_POST['date'] : date('Y-m-d');

        if (!empty($commodity) && !empty($state) && !empty($mandi) && $price > 0) {
            try {
                if ($action === 'add_price') {
                    $db->execute("INSERT INTO market_prices (commodity, state, district, mandi_name, price_per_quintal, unit, date) VALUES (?, ?, ?, ?, ?, ?, ?)",
                        [$commodity, $state, $district, $mandi, $price, $unit, $date]);
                    $success = "Market price for '$commodity' in $mandi added.";
                } else {
                    $id = (int)$_POST['price_id'];
                    $db->execute("UPDATE market_prices SET commodity=?, state=?, district=?, mandi_name=?, price_per_quintal=?, unit=?, date=? WHERE id=?",
                        [$commodity, $state, $district, $mandi, $price, $unit, $date, $id]);
                    $success = "Market price updated successfully.";
                }
            } catch (Exception $e) {
                $error = "Database error: " . $e->getMessage();
            }
        } else {
            $error = "Please fill in all required fields (commodity, state, mandi, valid price).";
        }
    }

    if ($action === 'delete_price') {
        $id = (int)$_POST['price_id'];
        try {
            $db->execute("DELETE FROM market_prices WHERE id = ?", [$id]);
            $success = "Price record deleted.";
        } catch (Exception $e) {
            $error = "Failed to delete price record.";
        }
    }

    // CSV Bulk Upload
    if ($action === 'upload_csv' && isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === 0) {
        $file = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($file, 'r');
        if ($handle !== false) {
            fgetcsv($handle); // Skip header
            $inserted = 0;

            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) >= 5) {
                    $commodity = trim($row[0]);
                    $state     = trim($row[1]);
                    $district  = trim($row[2] ?? '');
                    $mandi     = trim($row[3]);
                    $price     = (float)($row[4]);
                    $unit      = trim($row[5] ?? 'quintal');
                    $date      = !empty($row[6]) ? trim($row[6]) : date('Y-m-d');

                    if (!empty($commodity) && !empty($state) && !empty($mandi) && $price > 0) {
                        $db->execute("INSERT INTO market_prices (commodity, state, district, mandi_name, price_per_quintal, unit, date) VALUES (?, ?, ?, ?, ?, ?, ?)",
                            [$commodity, $state, $district, $mandi, $price, $unit, $date]);
                        $inserted++;
                    }
                }
            }
            fclose($handle);
            $success = "Successfully imported $inserted market price record(s) from CSV.";
        } else {
            $error = "Could not read CSV file.";
        }
    }
}

// Search & Filter
$search       = trim($_GET['search'] ?? '');
$filter_state = trim($_GET['state'] ?? '');
$filter_comm  = trim($_GET['commodity'] ?? '');

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(commodity LIKE ? OR mandi_name LIKE ? OR district LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if (!empty($filter_state)) {
    $where[] = "state = ?";
    $params[] = $filter_state;
}
if (!empty($filter_comm)) {
    $where[] = "commodity = ?";
    $params[] = $filter_comm;
}

$whereClause = implode(" AND ", $where);

try {
    $prices = $db->fetchAll("SELECT * FROM market_prices WHERE $whereClause ORDER BY date DESC, id DESC LIMIT 100", $params);
    $commodities = $db->fetchAll("SELECT DISTINCT commodity FROM market_prices ORDER BY commodity ASC");
    $states = $db->fetchAll("SELECT DISTINCT state FROM market_prices ORDER BY state ASC");
} catch (Exception $e) {
    $prices = [];
    $commodities = [];
    $states = [];
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mandi Prices Admin | SASMF Portal</title>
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
                <p class="text-[10px] text-cyan-400 font-bold uppercase tracking-widest">Market Control</p>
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
            <a href="prices.php" class="flex items-center gap-3 px-4 py-3 bg-indigo-600/20 text-indigo-400 border border-indigo-500/30 rounded-xl font-semibold text-sm transition">
                <i class="fa-solid fa-chart-line w-5 text-indigo-400"></i> Market Prices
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
                    <h2 class="text-xl font-black text-white tracking-tight">Mandi Commodity Price Registry</h2>
                    <p class="text-xs text-slate-400">Update daily agricultural rates & bulk import CSV datasets</p>
                </div>
            </div>
            <div class="flex gap-2">
                <button onclick="document.getElementById('csvModal').classList.remove('hidden')" class="bg-cyan-600 hover:bg-cyan-500 text-white px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-lg shadow-cyan-600/30">
                    <i class="fa-solid fa-file-arrow-up"></i> Bulk Import CSV
                </button>
                <button onclick="openPriceModal()" class="bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-lg shadow-indigo-600/30">
                    <i class="fa-solid fa-plus"></i> Add Price Entry
                </button>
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

            <!-- Filter Bar -->
            <form method="GET" action="prices.php" class="admin-card p-4 rounded-2xl flex flex-wrap gap-3 items-center justify-between">
                <div class="flex flex-wrap gap-3 items-center flex-1">
                    <div class="relative flex-1 min-w-[220px]">
                        <i class="fa-solid fa-search absolute left-3.5 top-3 text-slate-500 text-xs"></i>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search commodity, mandi or district..." class="w-full bg-slate-900 border border-slate-700 text-white pl-9 pr-3 py-2 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
                    </div>
                    <select name="commodity" class="bg-slate-900 border border-slate-700 text-white rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-indigo-500">
                        <option value="">All Commodities</option>
                        <?php foreach ($commodities as $c): ?>
                        <option value="<?= htmlspecialchars($c['commodity']) ?>" <?= $filter_comm === $c['commodity'] ? 'selected' : '' ?>><?= htmlspecialchars($c['commodity']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="state" class="bg-slate-900 border border-slate-700 text-white rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-indigo-500">
                        <option value="">All States</option>
                        <?php foreach ($states as $st): ?>
                        <option value="<?= htmlspecialchars($st['state']) ?>" <?= $filter_state === $st['state'] ? 'selected' : '' ?>><?= htmlspecialchars($st['state']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2 rounded-xl text-xs font-bold transition">Filter</button>
                    <?php if (!empty($search) || !empty($filter_comm) || !empty($filter_state)): ?>
                    <a href="prices.php" class="text-xs text-slate-400 hover:text-rose-400 font-semibold underline">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- Table -->
            <div class="admin-card rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-800/60 text-slate-400 font-bold uppercase border-b border-slate-800">
                            <tr>
                                <th class="p-4">Commodity</th>
                                <th class="p-4">Mandi & Location</th>
                                <th class="p-4">Rate / Unit</th>
                                <th class="p-4">Date Reported</th>
                                <th class="p-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800 text-slate-300">
                            <?php if (!empty($prices)): ?>
                                <?php foreach ($prices as $p): ?>
                                <tr class="hover:bg-slate-800/40 transition">
                                    <td class="p-4 font-bold text-white text-sm">
                                        <span class="inline-flex items-center gap-2">
                                            <i class="fa-solid fa-wheat-awn text-amber-400"></i>
                                            <?= htmlspecialchars($p['commodity']) ?>
                                        </span>
                                    </td>
                                    <td class="p-4 text-xs">
                                        <div class="font-bold text-white"><?= htmlspecialchars($p['mandi_name']) ?></div>
                                        <div class="text-slate-400 mt-0.5"><?= htmlspecialchars($p['district']) ?>, <?= htmlspecialchars($p['state']) ?></div>
                                    </td>
                                    <td class="p-4">
                                        <span class="font-black text-emerald-400 text-base font-mono">₹<?= number_format($p['price_per_quintal'], 2) ?></span>
                                        <span class="text-slate-500 font-normal"> / <?= htmlspecialchars($p['unit'] ?? 'quintal') ?></span>
                                    </td>
                                    <td class="p-4 text-slate-400 font-mono">
                                        <?= date('M d, Y', strtotime($p['date'])) ?>
                                    </td>
                                    <td class="p-4 text-right space-x-2">
                                        <button onclick="openPriceModal(<?= htmlspecialchars(json_encode($p)) ?>)" class="text-xs bg-slate-800 hover:bg-slate-700 text-cyan-400 border border-slate-700 px-3 py-1 rounded-lg font-bold transition">
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </button>
                                        <form method="POST" action="" class="inline-block" onsubmit="return confirm('Delete price record for <?= htmlspecialchars($p['commodity']) ?>?')">
                                            <input type="hidden" name="action" value="delete_price">
                                            <input type="hidden" name="price_id" value="<?= $p['id'] ?>">
                                            <button type="submit" class="text-xs bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/20 px-2.5 py-1 rounded-lg font-bold transition">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="p-8 text-center text-slate-500">No market prices found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

    </main>

    <!-- Price Add/Edit Modal -->
    <div id="priceModal" class="fixed inset-0 bg-black/70 z-50 flex items-center justify-center hidden p-4 backdrop-blur-sm">
        <div class="admin-card rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4 border border-slate-700">
            <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                <h3 id="modalHeading" class="font-bold text-white text-base flex items-center gap-2">
                    <i class="fa-solid fa-tag text-indigo-400"></i> Add Market Price Record
                </h3>
                <button onclick="document.getElementById('priceModal').classList.add('hidden')" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
            </div>
            <form method="POST" action="" id="priceForm" class="space-y-4 text-xs">
                <input type="hidden" name="action" id="formAction" value="add_price">
                <input type="hidden" name="price_id" id="priceId" value="">

                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="block font-bold text-slate-300 mb-1">Commodity Name *</label>
                        <input type="text" name="commodity" id="inpCommodity" required placeholder="e.g. Wheat, Cotton, Soybean" class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl p-2.5 text-xs focus:outline-none focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">State *</label>
                        <input type="text" name="state" id="inpState" required placeholder="e.g. Maharashtra" class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl p-2.5 text-xs focus:outline-none focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">District</label>
                        <input type="text" name="district" id="inpDistrict" placeholder="e.g. Pune" class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl p-2.5 text-xs focus:outline-none focus:border-indigo-500">
                    </div>
                    <div class="col-span-2">
                        <label class="block font-bold text-slate-300 mb-1">Mandi Name *</label>
                        <input type="text" name="mandi_name" id="inpMandi" required placeholder="e.g. Lasalgaon Mandi" class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl p-2.5 text-xs focus:outline-none focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">Price (₹) *</label>
                        <input type="number" step="0.01" name="price_per_quintal" id="inpPrice" required placeholder="2200.00" class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl p-2.5 text-xs focus:outline-none focus:border-indigo-500 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">Unit</label>
                        <input type="text" name="unit" id="inpUnit" value="quintal" placeholder="quintal" class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl p-2.5 text-xs focus:outline-none focus:border-indigo-500">
                    </div>
                    <div class="col-span-2">
                        <label class="block font-bold text-slate-300 mb-1">Date Reported</label>
                        <input type="date" name="date" id="inpDate" value="<?= date('Y-m-d') ?>" class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl p-2.5 text-xs focus:outline-none focus:border-indigo-500 font-mono">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                    <button type="button" onclick="document.getElementById('priceModal').classList.add('hidden')" class="px-4 py-2 bg-slate-800 text-slate-300 rounded-xl font-semibold text-xs hover:bg-slate-700">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 text-white rounded-xl font-bold text-xs hover:bg-indigo-500 flex items-center gap-2 shadow-lg shadow-indigo-600/30">
                        <i class="fa-solid fa-save"></i> Save Price Entry
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- CSV Bulk Upload Modal -->
    <div id="csvModal" class="fixed inset-0 bg-black/70 z-50 flex items-center justify-center hidden p-4 backdrop-blur-sm">
        <div class="admin-card rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4 border border-slate-700">
            <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                <h3 class="font-bold text-white text-base flex items-center gap-2">
                    <i class="fa-solid fa-file-csv text-cyan-400"></i> Bulk Import CSV Mandi Rates
                </h3>
                <button onclick="document.getElementById('csvModal').classList.add('hidden')" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data" class="space-y-4 text-xs">
                <input type="hidden" name="action" value="upload_csv">
                <div class="p-5 bg-slate-900/80 border border-dashed border-slate-700 rounded-xl text-center">
                    <i class="fa-solid fa-cloud-arrow-up text-3xl text-cyan-400 mb-2"></i>
                    <p class="text-slate-300 mb-2 font-medium">Select a CSV dataset to import.</p>
                    <input type="file" name="csv_file" accept=".csv" required class="text-slate-400 block w-full text-xs">
                </div>
                <div class="text-[11px] text-slate-400 bg-slate-900 p-3 rounded-xl border border-slate-800">
                    <strong class="text-cyan-400">Expected Header Format:</strong><br>
                    <code class="text-slate-300 font-mono">Commodity, State, District, Mandi_Name, Price, Unit, Date</code>
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                    <button type="button" onclick="document.getElementById('csvModal').classList.add('hidden')" class="px-4 py-2 bg-slate-800 text-slate-300 rounded-xl font-semibold text-xs hover:bg-slate-700">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-cyan-600 text-white rounded-xl font-bold text-xs hover:bg-cyan-500 flex items-center gap-2 shadow-lg shadow-cyan-600/30">
                        <i class="fa-solid fa-upload"></i> Import CSV
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openPriceModal(price = null) {
            if (price) {
                document.getElementById('modalHeading').innerHTML = '<i class="fa-solid fa-pen text-indigo-400"></i> Edit Market Price';
                document.getElementById('formAction').value = 'edit_price';
                document.getElementById('priceId').value = price.id;
                document.getElementById('inpCommodity').value = price.commodity || '';
                document.getElementById('inpState').value = price.state || '';
                document.getElementById('inpDistrict').value = price.district || '';
                document.getElementById('inpMandi').value = price.mandi_name || '';
                document.getElementById('inpPrice').value = price.price_per_quintal || '';
                document.getElementById('inpUnit').value = price.unit || 'quintal';
                document.getElementById('inpDate').value = price.date || '';
            } else {
                document.getElementById('modalHeading').innerHTML = '<i class="fa-solid fa-tag text-indigo-400"></i> Add Market Price Record';
                document.getElementById('formAction').value = 'add_price';
                document.getElementById('priceId').value = '';
                document.getElementById('priceForm').reset();
            }
            document.getElementById('priceModal').classList.remove('hidden');
        }
    </script>
</body>
</html>
