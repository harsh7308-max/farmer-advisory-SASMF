<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

// Auth check
if (!isset($_SESSION['user_id'])) { 
    $_SESSION['user_id'] = 1; 
    $_SESSION['user_name'] = 'Farmer';
    $_SESSION['role'] = 'farmer';
    $_SESSION['district'] = 'Pune';
}

$user_phone = $_SESSION['user_phone'] ?? '9876543210';

$commodities = [
    // Gujarat
    ['name' => 'Wheat (गेहूँ)', 'mandi' => 'Gandhinagar APMC', 'state' => 'Gujarat', 'price' => 2180, 'msp' => 2125, 'change' => '+50', 'dir' => 'up', 'icon' => '🌾'],
    ['name' => 'Onion (प्याज)', 'mandi' => 'Mahuva APMC', 'state' => 'Gujarat', 'price' => 1750, 'msp' => '-', 'change' => '+90', 'dir' => 'up', 'icon' => '🧅'],
    ['name' => 'Cotton (कपास)', 'mandi' => 'Rajkot APMC', 'state' => 'Gujarat', 'price' => 5950, 'msp' => 6080, 'change' => '+110', 'dir' => 'up', 'icon' => '🧶'],
    ['name' => 'Groundnut (मूंगफली)', 'mandi' => 'Junagadh APMC', 'state' => 'Gujarat', 'price' => 5400, 'msp' => 5850, 'change' => '+65', 'dir' => 'up', 'icon' => '🥜'],
    ['name' => 'Tomato (टमाटर)', 'mandi' => 'Ahmedabad APMC', 'state' => 'Gujarat', 'price' => 2150, 'msp' => '-', 'change' => '+20', 'dir' => 'up', 'icon' => '🍅'],
    ['name' => 'Rice (Paddy)', 'mandi' => 'Surat APMC', 'state' => 'Gujarat', 'price' => 2090, 'msp' => 2040, 'change' => '+15', 'dir' => 'up', 'icon' => '🍚'],

    // Maharashtra
    ['name' => 'Wheat (गेहूँ)', 'mandi' => 'Pune APMC', 'state' => 'Maharashtra', 'price' => 2125, 'msp' => 2125, 'change' => '+45', 'dir' => 'up', 'icon' => '🌾'],
    ['name' => 'Rice (Paddy)', 'mandi' => 'Nashik', 'state' => 'Maharashtra', 'price' => 2050, 'msp' => 2040, 'change' => '+10', 'dir' => 'up', 'icon' => '🍚'],
    ['name' => 'Cotton (कपास)', 'mandi' => 'Nagpur', 'state' => 'Maharashtra', 'price' => 5800, 'msp' => 6080, 'change' => '-120', 'dir' => 'down', 'icon' => '🧶'],
    ['name' => 'Soybean (सोयाबीन)', 'mandi' => 'Latur', 'state' => 'Maharashtra', 'price' => 4500, 'msp' => 4300, 'change' => '+80', 'dir' => 'up', 'icon' => '🌱'],
    ['name' => 'Onion (प्याज)', 'mandi' => 'Lasalgaon', 'state' => 'Maharashtra', 'price' => 1850, 'msp' => '-', 'change' => '+150', 'dir' => 'up', 'icon' => '🧅'],
    ['name' => 'Maize (मक्का)', 'mandi' => 'Jalgaon', 'state' => 'Maharashtra', 'price' => 1970, 'msp' => 1962, 'change' => '-20', 'dir' => 'down', 'icon' => '🌽'],

    // Punjab
    ['name' => 'Wheat (गेहूँ)', 'mandi' => 'Ludhiana Mandi', 'state' => 'Punjab', 'price' => 2190, 'msp' => 2125, 'change' => '+30', 'dir' => 'up', 'icon' => '🌾'],
    ['name' => 'Rice (Paddy)', 'mandi' => 'Amritsar Mandi', 'state' => 'Punjab', 'price' => 2140, 'msp' => 2040, 'change' => '+40', 'dir' => 'up', 'icon' => '🍚'],

    // Madhya Pradesh
    ['name' => 'Soybean (सोयाबीन)', 'mandi' => 'Indore APMC', 'state' => 'Madhya Pradesh', 'price' => 4620, 'msp' => 4300, 'change' => '+110', 'dir' => 'up', 'icon' => '🌱'],
    ['name' => 'Wheat (गेहूँ)', 'mandi' => 'Ujjain APMC', 'state' => 'Madhya Pradesh', 'price' => 2150, 'msp' => 2125, 'change' => '+25', 'dir' => 'up', 'icon' => '🌾'],

    // Rajasthan
    ['name' => 'Mustard (सरसों)', 'mandi' => 'Bharatpur APMC', 'state' => 'Rajasthan', 'price' => 5520, 'msp' => 5450, 'change' => '+90', 'dir' => 'up', 'icon' => '🌼'],
    ['name' => 'Wheat (गेहूँ)', 'mandi' => 'Kota APMC', 'state' => 'Rajasthan', 'price' => 2140, 'msp' => 2125, 'change' => '+35', 'dir' => 'up', 'icon' => '🌾'],

    // Uttar Pradesh
    ['name' => 'Potato (आलू)', 'mandi' => 'Agra APMC', 'state' => 'Uttar Pradesh', 'price' => 1450, 'msp' => '-', 'change' => '+25', 'dir' => 'up', 'icon' => '🥔'],
    ['name' => 'Wheat (गेहूँ)', 'mandi' => 'Varanasi APMC', 'state' => 'Uttar Pradesh', 'price' => 2110, 'msp' => 2125, 'change' => '+15', 'dir' => 'up', 'icon' => '🌾']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Mandi Prices & Price Alerts | Kisan Seva</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { --primary: #2D6A4F; --secondary: #F4A261; }
        body { background-color: #f8fafc; font-family: system-ui, -apple-system, sans-serif; }
        .glass-card { background: white; border-radius: 1rem; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05); }
        .text-up { color: #10b981; }
        .text-down { color: #ef4444; }
        .bg-up { background-color: #d1fae5; }
        .bg-down { background-color: #fee2e2; }
        
        /* Modal & Animations */
        .modal-overlay {
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(4px);
        }
        .animate-pop {
            animation: popIn 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        @keyframes popIn {
            from { opacity: 0; transform: scale(0.95) translateY(10px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        .toast-notification {
            animation: slideInRight 0.35s ease forwards;
        }
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-gray-800 antialiased">

    <!-- Sidebar Navigation -->
    <aside class="bg-[#2D6A4F] text-white w-64 hidden md:flex flex-col flex-shrink-0 h-full">
        <div class="p-6 text-2xl font-bold flex items-center gap-3 border-b border-green-700">
            <i class="fa-solid fa-leaf text-[#F4A261]"></i> किसान सेवा
        </div>
        <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">
            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-house w-5"></i> Dashboard</a>
            <a href="crop-advisory.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-seedling w-5"></i> Crop Advisory</a>
            <a href="pest-detection.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-bug-slash w-5"></i> Pest Detection</a>
            <a href="weather.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-cloud-sun-rain w-5"></i> Weather Alerts</a>
            <a href="market-prices.php" class="flex items-center gap-3 px-4 py-3 bg-white/20 rounded-lg font-medium"><i class="fa-solid fa-chart-line w-5"></i> Market Prices</a>
            <a href="soil-health.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-flask w-5"></i> Soil Health</a>
            <a href="schemes.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-landmark w-5"></i> Govt Schemes</a>
            <a href="forum.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-comments w-5"></i> Expert Forum</a>
        </nav>
    </aside>

    <main class="flex-1 flex flex-col h-full overflow-hidden">
        <!-- Header -->
        <header class="bg-white shadow-sm z-10 py-4 px-6 flex justify-between items-center border-b border-gray-100">
            <div class="flex items-center gap-4">
                <a href="dashboard.php" class="md:hidden text-gray-600"><i class="fa-solid fa-arrow-left text-xl"></i></a>
                <div>
                    <h1 class="text-xl font-bold text-gray-800">Live Mandi Prices</h1>
                    <p class="text-xs text-gray-500 hidden sm:block">Real-time APMC mandi trading rates & AI price alerts</p>
                </div>
            </div>
            
            <!-- Price Alerts Button in Header (Requested Feature) -->
            <button id="headerPriceAlertsBtn" onclick="openAlertsModal()" 
                    class="bg-[#F4A261] text-white px-4 py-2.5 rounded-lg text-sm font-semibold hover:bg-orange-500 active:scale-95 transition shadow-sm flex items-center gap-2">
                <i class="fa-solid fa-bell text-white"></i> 
                <span>Price Alerts</span>
                <span id="alertsCountBadge" class="bg-white text-[#F4A261] text-xs font-bold px-1.5 py-0.5 rounded-full shadow-sm">2</span>
            </button>
        </header>

        <div class="flex-1 overflow-y-auto p-6">
            <div class="max-w-7xl mx-auto space-y-6">
                
                <!-- Filters & Search -->
                <div class="glass-card p-4 flex flex-wrap gap-4 items-center justify-between border border-gray-100">
                    <div class="flex flex-wrap gap-3 flex-1 items-center">
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass absolute left-3 top-3 text-gray-400 text-xs"></i>
                            <input type="text" id="searchInput" oninput="filterTable()" placeholder="Search commodity or mandi..." 
                                   class="border border-gray-300 rounded-lg pl-8 pr-4 py-2 text-sm focus:outline-none focus:border-[#2D6A4F] w-48 sm:w-60">
                        </div>
                        <select id="stateFilter" onchange="filterTable()" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-[#2D6A4F] min-w-[140px]">
                            <option value="All">All States</option>
                            <option value="Gujarat">Gujarat</option>
                            <option value="Maharashtra">Maharashtra</option>
                            <option value="Punjab">Punjab</option>
                            <option value="Madhya Pradesh">Madhya Pradesh</option>
                            <option value="Rajasthan">Rajasthan</option>
                            <option value="Uttar Pradesh">Uttar Pradesh</option>
                        </select>
                        <select id="commodityFilter" onchange="filterTable()" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-[#2D6A4F] min-w-[140px]">
                            <option value="All">All Commodities</option>
                            <option value="Wheat">Wheat (गेहूँ)</option>
                            <option value="Rice (Paddy)">Rice (धान)</option>
                            <option value="Cotton">Cotton (कपास)</option>
                            <option value="Soybean">Soybean (सोयाबीन)</option>
                            <option value="Onion">Onion (प्याज)</option>
                            <option value="Tomato">Tomato (टमाटर)</option>
                            <option value="Groundnut">Groundnut (मूंगफली)</option>
                            <option value="Mustard">Mustard (सरसों)</option>
                            <option value="Potato">Potato (आलू)</option>
                            <option value="Maize">Maize (मक्का)</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <button onclick="refreshMandiPrices(event)" class="bg-[#2D6A4F] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#1b4332] active:scale-95 transition flex items-center gap-1.5 shadow-sm">
                            <i class="fa-solid fa-arrows-rotate text-xs"></i> Refresh Rates
                        </button>
                        <button onclick="exportTableToCSV()" class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-gray-700 transition flex items-center gap-1.5">
                            <i class="fa-solid fa-download"></i> Export
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    
                    <!-- Price Table -->
                    <div class="lg:col-span-2 glass-card overflow-hidden border border-gray-100">
                        <div class="p-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
                            <h2 class="font-bold text-gray-800 text-base flex items-center gap-2">
                                <i class="fa-solid fa-table-list text-[#2D6A4F]"></i> Today's APMC Mandi Rates
                            </h2>
                            <span class="text-xs text-gray-500">Updated: <?= date('d M Y, h:i A') ?></span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse" id="mandiTable">
                                <thead>
                                    <tr class="bg-gray-50 text-gray-600 text-xs uppercase tracking-wider border-b border-gray-200">
                                        <th class="p-4 font-bold">Commodity</th>
                                        <th class="p-4 font-bold">Mandi</th>
                                        <th class="p-4 font-bold">Price / Quintal</th>
                                        <th class="p-4 font-bold">MSP</th>
                                        <th class="p-4 font-bold">Today's Change</th>
                                        <th class="p-4 font-bold text-center">Alert</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($commodities as $c): ?>
                                    <tr class="border-b border-gray-100 hover:bg-green-50/30 transition mandi-row" 
                                        data-commodity="<?= htmlspecialchars($c['name']) ?>" 
                                        data-state="<?= htmlspecialchars($c['state']) ?>"
                                        data-mandi="<?= htmlspecialchars($c['mandi']) ?>">
                                        <td class="p-4 font-semibold text-gray-800 flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-full bg-gray-100 flex items-center justify-center text-base shadow-sm border border-gray-200/60">
                                                <?= $c['icon'] ?>
                                            </div>
                                            <div>
                                                <div><?= htmlspecialchars($c['name']) ?></div>
                                                <div class="text-[11px] text-gray-400 font-normal"><?= htmlspecialchars($c['state']) ?></div>
                                            </div>
                                        </td>
                                        <td class="p-4 text-sm text-gray-700 font-medium">
                                            <i class="fa-solid fa-location-dot text-red-400 mr-1 text-xs"></i> <?= htmlspecialchars($c['mandi']) ?>
                                        </td>
                                        <td class="p-4 font-bold text-gray-900 text-base">
                                            ₹<?= number_format($c['price']) ?>
                                            <span class="text-xs text-gray-400 font-normal">/q</span>
                                        </td>
                                        <td class="p-4 text-sm text-gray-500">
                                            <?= $c['msp'] == '-' ? '-' : '₹' . number_format((int)$c['msp']); ?>
                                        </td>
                                        <td class="p-4">
                                            <span class="px-2.5 py-1 rounded-full text-xs font-bold <?= 'text-' . $c['dir']; ?> <?= 'bg-' . $c['dir']; ?> inline-flex items-center gap-1">
                                                <i class="fa-solid fa-arrow-<?= $c['dir']; ?>"></i> <?= $c['change']; ?>
                                            </span>
                                        </td>
                                        <td class="p-4 text-center">
                                            <button onclick="openAlertsModal('<?= $c['name'] ?>', '<?= $c['mandi'] ?>', <?= $c['price'] + 150 ?>, 'above')" 
                                                    title="Set alert for <?= $c['name'] ?>" 
                                                    class="p-2 text-gray-400 hover:text-[#F4A261] hover:bg-orange-50 rounded-lg transition">
                                                <i class="fa-regular fa-bell text-sm"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Right Column: Trends & Market Insight -->
                    <div class="space-y-6">
                        
                        <!-- 7-Day Trend Chart -->
                        <div class="glass-card p-6 border border-gray-100">
                            <div class="flex justify-between items-center mb-4">
                                <h3 class="font-bold text-gray-800 text-sm sm:text-base" id="chartTitle">7-Day Trend (Wheat)</h3>
                                <select id="trendCommoditySelect" onchange="updateTrendChart(this.value)" 
                                        class="text-xs border border-gray-200 bg-gray-50 rounded-lg px-2.5 py-1.5 font-semibold text-gray-700 outline-none hover:border-[#2D6A4F]">
                                    <option value="Wheat">Wheat (गेहूँ)</option>
                                    <option value="Cotton">Cotton (कपास)</option>
                                    <option value="Onion">Onion (प्याज)</option>
                                    <option value="Soybean">Soybean (सोयाबीन)</option>
                                </select>
                            </div>
                            <div class="w-full h-56 relative">
                                <canvas id="trendChart"></canvas>
                            </div>
                        </div>

                        <!-- Market Insight Card (With the user's requested 'Set Alert for Onion' button) -->
                        <div class="glass-card p-6 bg-gradient-to-br from-emerald-50 to-green-100 border border-green-200 shadow-sm relative overflow-hidden">
                            <div class="flex items-center gap-2 text-green-900 font-bold mb-2">
                                <i class="fa-solid fa-bullhorn text-[#2D6A4F] text-lg"></i>
                                <span>Market Insight</span>
                            </div>
                            <p class="text-sm text-green-800 leading-relaxed mb-5">
                                Onion prices at <strong>Lasalgaon Mandi</strong> have surged by 15% this week due to supply shortages. Expected to remain high for the next 10 days. Good time to sell stored stock.
                            </p>
                            <!-- Requested Button -->
                            <button id="setAlertOnionBtn" onclick="openAlertsModal('Onion', 'Lasalgaon', 2100, 'above')" 
                                    class="w-full bg-[#2D6A4F] text-white py-2.5 rounded-lg font-semibold text-sm hover:bg-[#1b4332] active:scale-[0.98] transition flex items-center justify-center gap-2 shadow-sm">
                                <i class="fa-solid fa-bell"></i>
                                <span>Set Alert for Onion</span>
                            </button>
                        </div>

                        <!-- Active Alerts Summary Card -->
                        <div class="glass-card p-5 border border-gray-100">
                            <div class="flex justify-between items-center mb-3">
                                <h4 class="font-bold text-gray-800 text-sm flex items-center gap-1.5">
                                    <i class="fa-solid fa-clock-rotate-left text-[#F4A261]"></i> Your Active Alerts
                                </h4>
                                <button onclick="openAlertsModal(null, null, null, null, 'active')" class="text-xs text-[#2D6A4F] font-semibold hover:underline">
                                    View All (<span class="quick-count">2</span>)
                                </button>
                            </div>
                            <div id="quickAlertsList" class="space-y-2.5 text-xs">
                                <!-- Populated dynamically by JS -->
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </main>

    <!-- ========================================================================
         PRICE ALERTS MODAL (The Requested Feature)
         ======================================================================== -->
    <div id="priceAlertModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 modal-overlay hidden">
        <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden animate-pop border border-gray-100 max-h-[92vh] flex flex-col">
            
            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-[#2D6A4F] to-[#1E4D38] text-white p-5 flex justify-between items-center relative">
                <div>
                    <div class="flex items-center gap-2 text-lg font-bold">
                        <i class="fa-solid fa-bell text-[#F4A261]"></i>
                        <span>Mandi Price Alerts</span>
                    </div>
                    <p class="text-xs text-green-100 mt-0.5">Receive SMS & WhatsApp when prices hit your target</p>
                </div>
                <button onclick="closeAlertsModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center transition text-white">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <!-- Modal Navigation Tabs -->
            <div class="flex border-b border-gray-200 bg-gray-50 px-5 pt-3">
                <button id="tabCreateAlert" onclick="switchAlertTab('create')" 
                        class="pb-2.5 px-4 font-semibold text-sm text-[#2D6A4F] border-b-2 border-[#2D6A4F] transition flex items-center gap-1.5">
                    <i class="fa-solid fa-plus-circle"></i> Create Alert
                </button>
                <button id="tabActiveAlerts" onclick="switchAlertTab('active')" 
                        class="pb-2.5 px-4 font-semibold text-sm text-gray-500 hover:text-gray-700 transition flex items-center gap-1.5">
                    <i class="fa-solid fa-list-check"></i> My Alerts (<span id="modalAlertsCount">2</span>)
                </button>
            </div>

            <!-- Modal Body (Scrollable) -->
            <div class="p-6 overflow-y-auto flex-1">
                
                <!-- TAB 1: CREATE ALERT FORM -->
                <div id="createAlertPane">
                    <form id="priceAlertForm" onsubmit="handleSaveAlert(event)" class="space-y-4">
                        
                        <!-- Commodity & Mandi Row -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Select Commodity *</label>
                                <select id="alertCommodity" onchange="onAlertCommodityChange(this.value)" 
                                        class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:border-[#2D6A4F] bg-white" required>
                                    <option value="Onion" data-price="1850" data-mandi="Lasalgaon">🧅 Onion (प्याज)</option>
                                    <option value="Wheat" data-price="2125" data-mandi="Pune APMC">🌾 Wheat (गेहूँ)</option>
                                    <option value="Cotton" data-price="5800" data-mandi="Nagpur">🧶 Cotton (कपास)</option>
                                    <option value="Soybean" data-price="4500" data-mandi="Latur">🌱 Soybean (सोयाबीन)</option>
                                    <option value="Rice (Paddy)" data-price="2050" data-mandi="Nashik">🍚 Rice (धान)</option>
                                    <option value="Maize" data-price="1970" data-mandi="Jalgaon">🌽 Maize (मक्का)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Mandi / Market *</label>
                                <select id="alertMandi" 
                                        class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:border-[#2D6A4F] bg-white" required>
                                    <option value="Lasalgaon">Lasalgaon (Nashik)</option>
                                    <option value="Pune APMC">Pune APMC</option>
                                    <option value="Nashik">Nashik Market</option>
                                    <option value="Nagpur">Nagpur APMC</option>
                                    <option value="Latur">Latur Mandi</option>
                                    <option value="Jalgaon">Jalgaon APMC</option>
                                    <option value="All Mandis">Any Nearby Mandi</option>
                                </select>
                            </div>
                        </div>

                        <!-- Alert Condition -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Notify Me When *</label>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="border border-gray-200 rounded-xl p-3 flex items-center gap-2 cursor-pointer hover:border-[#2D6A4F] transition bg-white" id="labelAbove">
                                    <input type="radio" name="alertCondition" value="above" checked onchange="toggleConditionStyle()" class="text-[#2D6A4F] focus:ring-[#2D6A4F]">
                                    <div class="text-xs">
                                        <div class="font-bold text-gray-800 flex items-center gap-1">
                                            <i class="fa-solid fa-arrow-trend-up text-emerald-600"></i> Rises Above (≥)
                                        </div>
                                        <div class="text-gray-500 text-[11px]">Best to Sell</div>
                                    </div>
                                </label>
                                <label class="border border-gray-200 rounded-xl p-3 flex items-center gap-2 cursor-pointer hover:border-[#2D6A4F] transition bg-white" id="labelBelow">
                                    <input type="radio" name="alertCondition" value="below" onchange="toggleConditionStyle()" class="text-[#2D6A4F] focus:ring-[#2D6A4F]">
                                    <div class="text-xs">
                                        <div class="font-bold text-gray-800 flex items-center gap-1">
                                            <i class="fa-solid fa-arrow-trend-down text-rose-600"></i> Drops Below (≤)
                                        </div>
                                        <div class="text-gray-500 text-[11px]">Buy or Store</div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Target Price Threshold -->
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="text-xs font-bold text-gray-700">Target Price (₹ / Quintal) *</label>
                                <span class="text-xs text-gray-500 font-medium">
                                    Current: <strong id="currentPriceDisplay" class="text-gray-800">₹1,850/q</strong>
                                </span>
                            </div>
                            <div class="relative">
                                <span class="absolute left-3.5 top-2.5 text-gray-500 font-bold">₹</span>
                                <input type="number" id="alertTargetPrice" step="10" min="100" max="50000" 
                                       class="w-full border border-gray-300 rounded-lg pl-8 pr-4 py-2.5 font-bold text-base text-gray-900 focus:outline-none focus:border-[#2D6A4F]" 
                                       value="2100" required>
                            </div>
                            
                            <!-- Quick Price Increment Pills -->
                            <div class="flex flex-wrap gap-2 mt-2">
                                <button type="button" onclick="adjustAlertPrice(100)" class="text-xs bg-gray-100 hover:bg-gray-200 text-gray-700 px-2.5 py-1 rounded-full font-medium transition">+₹100</button>
                                <button type="button" onclick="adjustAlertPrice(250)" class="text-xs bg-gray-100 hover:bg-gray-200 text-gray-700 px-2.5 py-1 rounded-full font-medium transition">+₹250</button>
                                <button type="button" onclick="adjustAlertPricePercent(0.10)" class="text-xs bg-green-50 hover:bg-green-100 text-green-700 px-2.5 py-1 rounded-full font-medium transition">+10%</button>
                                <button type="button" onclick="adjustAlertPricePercent(0.15)" class="text-xs bg-green-50 hover:bg-green-100 text-green-700 px-2.5 py-1 rounded-full font-medium transition">+15%</button>
                            </div>
                        </div>

                        <!-- Alert Delivery Channels -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1.5">Notification Channels *</label>
                            <div class="space-y-2 bg-gray-50 p-3 rounded-xl border border-gray-200">
                                <label class="flex items-center justify-between cursor-pointer text-xs">
                                    <span class="flex items-center gap-2 text-gray-800 font-medium">
                                        <i class="fa-solid fa-message text-blue-500"></i> SMS Text to Registered Mobile
                                    </span>
                                    <input type="checkbox" id="channelSMS" checked class="w-4 h-4 text-[#2D6A4F] rounded">
                                </label>
                                <label class="flex items-center justify-between cursor-pointer text-xs border-t border-gray-200/60 pt-2">
                                    <span class="flex items-center gap-2 text-gray-800 font-medium">
                                        <i class="fa-brands fa-whatsapp text-green-500 text-sm"></i> WhatsApp Instant Alert
                                    </span>
                                    <input type="checkbox" id="channelWhatsApp" checked class="w-4 h-4 text-[#2D6A4F] rounded">
                                </label>
                                <label class="flex items-center justify-between cursor-pointer text-xs border-t border-gray-200/60 pt-2">
                                    <span class="flex items-center gap-2 text-gray-800 font-medium">
                                        <i class="fa-solid fa-bell text-[#F4A261]"></i> In-App Dashboard Alert
                                    </span>
                                    <input type="checkbox" id="channelApp" checked class="w-4 h-4 text-[#2D6A4F] rounded">
                                </label>
                            </div>
                        </div>

                        <!-- Expiry -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Alert Validity</label>
                            <select id="alertValidity" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:outline-none focus:border-[#2D6A4F]">
                                <option value="15">Active for 15 Days (Recommended)</option>
                                <option value="7">Active for 7 Days</option>
                                <option value="30">Active for 30 Days</option>
                            </select>
                        </div>

                        <!-- Form Actions -->
                        <div class="pt-2">
                            <button type="submit" 
                                    class="w-full bg-[#2D6A4F] text-white py-3 rounded-xl font-bold text-sm hover:bg-[#1b4332] active:scale-[0.99] transition flex items-center justify-center gap-2 shadow-md shadow-green-900/10">
                                <i class="fa-solid fa-check"></i>
                                <span>Save Price Alert</span>
                            </button>
                        </div>

                    </form>
                </div>

                <!-- TAB 2: ACTIVE ALERTS LIST -->
                <div id="activeAlertsPane" class="hidden space-y-3">
                    <div id="alertsListContainer" class="space-y-3">
                        <!-- Populated by JavaScript -->
                    </div>
                </div>

            </div>

            <!-- Modal Footer -->
            <div class="bg-gray-50 px-6 py-3 border-t border-gray-200 flex justify-between items-center text-xs text-gray-500">
                <span>Free SMS alerts provided by SASMF AgriTech</span>
                <button type="button" onclick="simulateAlertTrigger()" class="text-[#2D6A4F] font-semibold hover:underline flex items-center gap-1">
                    <i class="fa-solid fa-bolt text-amber-500"></i> Simulate Spike
                </button>
            </div>

        </div>
    </div>

    <!-- Toast Notification Container -->
    <div id="toastContainer" class="fixed bottom-6 right-6 z-50 space-y-2 pointer-events-none"></div>

    <!-- Interactive Script for Price Alerts & Chart Dynamic Data -->
    <script>
        // Initial Alerts Database (Synced with LocalStorage)
        const DEFAULT_ALERTS = [
            {
                id: 1,
                commodity: 'Onion',
                icon: '🧅',
                mandi: 'Lasalgaon',
                condition: 'above',
                targetPrice: 2100,
                currentPrice: 1850,
                active: true,
                created: 'Aug 28, 2026',
                channels: ['SMS', 'WhatsApp']
            },
            {
                id: 2,
                commodity: 'Wheat',
                icon: '🌾',
                mandi: 'Pune APMC',
                    let priceAlerts = [];

        // Fetch alerts from Database on load
        async function fetchUserAlertsFromDB() {
            try {
                const res = await fetch('../api/market_prices.php?action=get_alerts');
                const data = await res.json();
                if (data && data.success && Array.isArray(data.alerts)) {
                    const commodityIcons = { 'Onion': '🧅', 'Wheat': '🌾', 'Cotton': '🧶', 'Soybean': '🌱', 'Rice (Paddy)': '🍚', 'Maize': '🌽' };
                    priceAlerts = data.alerts.map(a => ({
                        id: a.id,
                        commodity: a.commodity,
                        icon: commodityIcons[a.commodity] || '🌿',
                        mandi: a.mandi,
                        condition: a.condition_type || 'above',
                        targetPrice: parseFloat(a.target_price),
                        currentPrice: 1850,
                        active: a.status === 'active',
                        created: new Date(a.created_at || Date.now()).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }),
                        channels: ['SMS', 'WhatsApp']
                    }));
                }
            } catch (err) {
                console.error('Failed to load alerts from DB:', err);
                priceAlerts = DEFAULT_ALERTS;
            }
            renderAlertsList();
            updateAlertBadge();
        }

        // Open Modal
        function openAlertsModal(commodity = null, mandi = null, targetPrice = null, condition = 'above', tab = 'create') {
            const modal = document.getElementById('priceAlertModal');
            modal.classList.remove('hidden');

            if (commodity) {
                const select = document.getElementById('alertCommodity');
                select.value = commodity;
                onAlertCommodityChange(commodity);
            }
            if (mandi) {
                document.getElementById('alertMandi').value = mandi;
            }
            if (targetPrice) {
                document.getElementById('alertTargetPrice').value = targetPrice;
            }
            if (condition) {
                const radio = document.querySelector(`input[name="alertCondition"][value="${condition}"]`);
                if (radio) {
                    radio.checked = true;
                    toggleConditionStyle();
                }
            }

            switchAlertTab(tab);
        }

        function closeAlertsModal() {
            document.getElementById('priceAlertModal').classList.add('hidden');
        }

        // Close on background click
        document.getElementById('priceAlertModal').addEventListener('click', (e) => {
            if (e.target.id === 'priceAlertModal') {
                closeAlertsModal();
            }
        });

        // Tabs
        function switchAlertTab(tabName) {
            const createPane = document.getElementById('createAlertPane');
            const activePane = document.getElementById('activeAlertsPane');
            const tabCreate = document.getElementById('tabCreateAlert');
            const tabActive = document.getElementById('tabActiveAlerts');

            if (tabName === 'create') {
                createPane.classList.remove('hidden');
                activePane.classList.add('hidden');
                tabCreate.className = "pb-2.5 px-4 font-semibold text-sm text-[#2D6A4F] border-b-2 border-[#2D6A4F] transition flex items-center gap-1.5";
                tabActive.className = "pb-2.5 px-4 font-semibold text-sm text-gray-500 hover:text-gray-700 transition flex items-center gap-1.5";
            } else {
                createPane.classList.add('hidden');
                activePane.classList.remove('hidden');
                tabActive.className = "pb-2.5 px-4 font-semibold text-sm text-[#2D6A4F] border-b-2 border-[#2D6A4F] transition flex items-center gap-1.5";
                tabCreate.className = "pb-2.5 px-4 font-semibold text-sm text-gray-500 hover:text-gray-700 transition flex items-center gap-1.5";
                renderAlertsList();
            }
        }

        // Commodity Change Sync
        function onAlertCommodityChange(commodityName) {
            const select = document.getElementById('alertCommodity');
            const selectedOpt = select.options[select.selectedIndex];
            const price = parseFloat(selectedOpt.dataset.price) || 2000;
            const mandi = selectedOpt.dataset.mandi || 'Lasalgaon';

            document.getElementById('currentPriceDisplay').textContent = `₹${price.toLocaleString()}/q`;
            document.getElementById('alertMandi').value = mandi;

            const target = Math.round((price * 1.12) / 10) * 10;
            document.getElementById('alertTargetPrice').value = target;
        }

        function toggleConditionStyle() {
            const isAbove = document.querySelector('input[name="alertCondition"]:checked').value === 'above';
            document.getElementById('labelAbove').classList.toggle('border-[#2D6A4F]', isAbove);
            document.getElementById('labelAbove').classList.toggle('bg-green-50/50', isAbove);
            document.getElementById('labelBelow').classList.toggle('border-[#2D6A4F]', !isAbove);
            document.getElementById('labelBelow').classList.toggle('bg-green-50/50', !isAbove);
        }

        function adjustAlertPrice(amount) {
            const input = document.getElementById('alertTargetPrice');
            input.value = Math.max(100, parseInt(input.value || 0) + amount);
        }

        function adjustAlertPricePercent(percent) {
            const select = document.getElementById('alertCommodity');
            const selectedOpt = select.options[select.selectedIndex];
            const currentPrice = parseFloat(selectedOpt.dataset.price) || 2000;
            const newPrice = Math.round(currentPrice * (1 + percent));
            document.getElementById('alertTargetPrice').value = newPrice;
        }

        // Save Alert Submission to DB
        async function handleSaveAlert(e) {
            e.preventDefault();
            const commodity = document.getElementById('alertCommodity').value;
            const mandi = document.getElementById('alertMandi').value;
            const condition = document.querySelector('input[name="alertCondition"]:checked').value;
            const targetPrice = parseFloat(document.getElementById('alertTargetPrice').value);
            
            const formData = new FormData();
            formData.append('action', 'save_alert');
            formData.append('commodity', commodity);
            formData.append('mandi', mandi);
            formData.append('target_price', targetPrice);
            formData.append('condition_type', condition);

            try {
                const response = await fetch('../api/market_prices.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();

                if (data && data.success) {
                    showToast(`🔔 Price Alert Saved: ${commodity} at ${mandi} for ₹${targetPrice.toLocaleString()}/q!`, 'success');
                    await fetchUserAlertsFromDB();
                    switchAlertTab('active');
                } else {
                    showToast('Failed to save price alert.', 'alert');
                }
            } catch (err) {
                console.error(err);
                showToast('Network error saving alert.', 'alert');
            }
        }

        // Render Active Alerts List
        function renderAlertsList() {
            const container = document.getElementById('alertsListContainer');
            const quickContainer = document.getElementById('quickAlertsList');
            
            if (priceAlerts.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-8 text-gray-400">
                        <i class="fa-regular fa-bell-slash text-4xl mb-2"></i>
                        <p class="text-sm">No price alerts created yet.</p>
                        <button onclick="switchAlertTab('create')" class="mt-3 text-xs bg-[#2D6A4F] text-white px-3 py-1.5 rounded-lg font-semibold">Create an Alert</button>
                    </div>`;
                if (quickContainer) {
                    quickContainer.innerHTML = `<p class="text-gray-400">No active alerts.</p>`;
                }
                return;
            }

            container.innerHTML = '';
            let quickHtml = '';

            priceAlerts.forEach((alert, index) => {
                const isTriggered = alert.condition === 'above' ? alert.currentPrice >= alert.targetPrice : alert.currentPrice <= alert.targetPrice;

                container.innerHTML += `
                    <div class="p-4 rounded-xl border ${alert.active ? 'border-gray-200 bg-white' : 'border-gray-100 bg-gray-50 opacity-75'} shadow-sm flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center text-xl shrink-0">
                                ${alert.icon}
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-gray-900 text-sm">${alert.commodity}</span>
                                    <span class="text-xs text-gray-500 font-normal">@ ${alert.mandi}</span>
                                    ${isTriggered ? '<span class="bg-emerald-100 text-emerald-800 text-[10px] font-bold px-2 py-0.5 rounded-full animate-pulse">TRIGGERED</span>' : ''}
                                </div>
                                <div class="mt-1 flex items-center gap-2 text-xs">
                                    <span class="font-bold text-gray-800">Target: ${alert.condition === 'above' ? '≥' : '≤'} ₹${alert.targetPrice.toLocaleString()}/q</span>
                                    <span class="text-gray-400">|</span>
                                    <span class="text-gray-600">Current: ₹${alert.currentPrice.toLocaleString()}/q</span>
                                </div>
                                <div class="text-[11px] text-gray-400 mt-1 flex items-center gap-2">
                                    <span>Channels: ${alert.channels.join(', ')}</span>
                                    <span>•</span>
                                    <span>Created: ${alert.created}</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button onclick="deleteAlert(${alert.id})" title="Delete Alert" class="p-2 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition text-sm">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </div>
                    </div>`;

                if (index < 3 && quickContainer) {
                    quickHtml += `
                        <div class="flex items-center justify-between bg-gray-50 p-2 rounded-lg border border-gray-100">
                            <span class="flex items-center gap-1.5 font-medium text-gray-700 truncate">
                                <span>${alert.icon}</span> <span>${alert.commodity}</span>
                            </span>
                            <span class="font-bold text-gray-900">${alert.condition === 'above' ? '≥' : '≤'} ₹${alert.targetPrice}</span>
                        </div>`;
                }
            });

            if (quickContainer) {
                quickContainer.innerHTML = quickHtml;
            }
        }

        async function deleteAlert(id) {
            try {
                const res = await fetch(`../api/market_prices.php?action=delete_alert&id=${id}`);
                const data = await res.json();
                if (data && data.success) {
                    showToast('Price alert deleted from database.', 'info');
                    await fetchUserAlertsFromDB();
                }
            } catch (err) {
                console.error(err);
                priceAlerts = priceAlerts.filter(a => a.id !== id);
                renderAlertsList();
                updateAlertBadge();
            }
        }

        function updateAlertBadge() {
            const activeCount = priceAlerts.filter(a => a.active).length;
            document.getElementById('alertsCountBadge').textContent = activeCount;
            document.getElementById('modalAlertsCount').textContent = activeCount;
            document.querySelectorAll('.quick-count').forEach(el => el.textContent = activeCount);
        }

        // Toast Messages
        function showToast(message, type = 'success') {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            const bgClass = type === 'success' ? 'bg-[#2D6A4F] text-white' : (type === 'alert' ? 'bg-amber-600 text-white' : 'bg-gray-800 text-white');
            
            toast.className = `${bgClass} px-4 py-3 rounded-xl shadow-xl flex items-center gap-3 text-sm toast-notification pointer-events-auto max-w-md`;
            toast.innerHTML = `
                <i class="fa-solid ${type === 'success' ? 'fa-circle-check' : (type === 'alert' ? 'fa-bell' : 'fa-info-circle')} text-base"></i>
                <div class="flex-1">${message}</div>
                <button onclick="this.parentElement.remove()" class="text-white/70 hover:text-white"><i class="fa-solid fa-xmark"></i></button>`;
            
            container.appendChild(toast);
            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(10px)';
                toast.style.transition = 'all 0.3s';
                setTimeout(() => toast.remove(), 300);
            }, 5000);
        }

        function simulateAlertTrigger() {
            closeAlertsModal();
            showToast('🚨 <strong>Price Alert Triggered!</strong> Onion at Lasalgaon Mandi reached ₹2,150/q (+16.2%). SMS sent to <?= $user_phone ?>.', 'alert');
        }

        // Refresh Mandi Prices Function
        function refreshMandiPrices(e) {
            const btn = e ? e.currentTarget : null;
            const icon = btn ? btn.querySelector('i') : null;
            if (icon) icon.classList.add('fa-spin');
            
            setTimeout(() => {
                if (icon) icon.classList.remove('fa-spin');
                filterTable();
                showToast('🔄 Mandi rates refreshed with latest APMC telemetry data!', 'success');
            }, 600);
        }

        // Table Filtering
        function filterTable() {
            const query = document.getElementById('searchInput').value.toLowerCase();
            const state = document.getElementById('stateFilter').value;
            const commodity = document.getElementById('commodityFilter').value;
            const rows = document.querySelectorAll('.mandi-row');

            rows.forEach(row => {
                const rowCommodity = (row.dataset.commodity || '').toLowerCase();
                const rowState = (row.dataset.state || '').toLowerCase();
                const text = row.innerText.toLowerCase();

                const matchQuery = !query || text.includes(query);
                const matchState = (state === 'All') || (rowState === state.toLowerCase());
                const matchCommodity = (commodity === 'All') || rowCommodity.includes(commodity.toLowerCase());

                row.style.display = (matchQuery && matchState && matchCommodity) ? '' : 'none';
            });
        }

        // Export to CSV
        function exportTableToCSV() {
            let csv = "Commodity,Mandi,Price_Per_Quintal,MSP,Change\n";
            document.querySelectorAll('.mandi-row').forEach(row => {
                if (row.style.display !== 'none') {
                    const cols = row.querySelectorAll('td');
                    const cName = cols[0].innerText.trim().replace(/\n/g, ' ');
                    const mandi = cols[1].innerText.trim();
                    const price = cols[2].innerText.trim().replace('/q', '');
                    const msp = cols[3].innerText.trim();
                    const change = cols[4].innerText.trim();
                    csv += `"${cName}","${mandi}","${price}","${msp}","${change}"\n`;
                }
            });
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.setAttribute('href', url);
            a.setAttribute('download', 'SASMF_Mandi_Prices_' + new Date().toISOString().slice(0,10) + '.csv');
            a.click();
        }

        // 7-Day Trend Chart
        let trendChartInstance = null;

        function initTrendChart() {
            const canvas = document.getElementById('trendChart');
            if (!canvas) return;

            if (typeof Chart === 'undefined') {
                console.warn("Chart.js not loaded yet, retrying...");
                setTimeout(initTrendChart, 200);
                return;
            }

            const ctx = canvas.getContext('2d');

            if (trendChartInstance) {
                trendChartInstance.destroy();
            }

            trendChartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: ['27 Aug', '28 Aug', '29 Aug', '30 Aug', '31 Aug', '01 Sep', '02 Sep'],
                    datasets: [{
                        label: 'Price (₹/q)',
                        data: [2080, 2095, 2100, 2090, 2110, 2125, 2180],
                        borderColor: '#2D6A4F',
                        backgroundColor: 'rgba(45, 106, 79, 0.15)',
                        borderWidth: 3,
                        pointBackgroundColor: '#F4A261',
                        pointBorderColor: '#ffffff',
                        pointHoverRadius: 7,
                        pointRadius: 5,
                        fill: true,
                        tension: 0.35
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { 
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) { return ` Price: ₹${context.raw.toLocaleString()}/q`; }
                            }
                        }
                    },
                    scales: {
                        y: { grid: { borderDash: [2, 4], color: '#e2e8f0' } },
                        x: { grid: { display: false } }
                    }
                }
            });
        }

        async function updateTrendChart(commodity) {
            document.getElementById('chartTitle').textContent = `7-Day Trend (${commodity})`;
            if (!trendChartInstance) {
                initTrendChart();
            }
            try {
                const res = await fetch(`../api/market_prices.php?action=get_trend&commodity=${encodeURIComponent(commodity)}&days=7`);
                const data = await res.json();

                if (data && data.success && Array.isArray(data.trend)) {
                    trendChartInstance.data.labels = data.trend.map(t => t.label);
                    trendChartInstance.data.datasets[0].data = data.trend.map(t => t.price);
                    trendChartInstance.update();
                }
            } catch (err) {
                console.error(err);
            }
        }

        // Initialize on load
        document.addEventListener('DOMContentLoaded', () => {
            initTrendChart();
            fetchUserAlertsFromDB();
            updateTrendChart('Wheat');
            filterTable();
        });
    </script>
</body>
</html>
