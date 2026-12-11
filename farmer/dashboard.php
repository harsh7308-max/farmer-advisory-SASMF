<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

// Auth Check — redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: " . APP_URL . "/auth/login.php");
    exit;
}

// Ensure district and state are set in session
if (!isset($_SESSION['district'])) {
    try {
        $db = DB::getInstance();
        $profile = $db->fetchOne("SELECT * FROM farmer_profiles WHERE user_id = ?", [$_SESSION['user_id']]);
        $_SESSION['district'] = !empty($profile['district']) ? $profile['district'] : 'Pune';
        $_SESSION['state'] = !empty($profile['state']) ? $profile['state'] : 'Maharashtra';
    } catch (Exception $e) {
        $_SESSION['district'] = 'Pune';
        $_SESSION['state'] = 'Maharashtra';
    }
}

// Fetch Live DB Metrics for User
$db_alerts_count = 2;
$db_soil_count = 1;
try {
    $db = DB::getInstance();
    $uid = $_SESSION['user_id'] ?? 1;
    $db_alerts_count = $db->fetchOne("SELECT COUNT(*) as cnt FROM price_alerts WHERE user_id = ?", [$uid])['cnt'] ?? 2;
    $db_soil_count = $db->fetchOne("SELECT COUNT(*) as cnt FROM soil_tests WHERE user_id = ?", [$uid])['cnt'] ?? 1;
} catch (Exception $e) {
    // Fallback defaults
}

$kpis = [
    'land' => '5.2',
    'crops' => 3,
    'alerts' => $db_alerts_count,
    'soil_tests' => $db_soil_count,
    'schemes' => 4
];

$recent_recommendations = [
    ['date' => date('Y-m-d', strtotime('-2 days')), 'crop' => 'Wheat (गेहूँ)', 'confidence' => '94%'],
    ['date' => date('Y-m-d', strtotime('-15 days')), 'crop' => 'Cotton (कपास)', 'confidence' => '89%'],
    ['date' => date('Y-m-d', strtotime('-45 days')), 'crop' => 'Soybean (सोयाबीन)', 'confidence' => '95%'],
    ['date' => date('Y-m-d', strtotime('-80 days')), 'crop' => 'Maize (मक्का)', 'confidence' => '88%']
];

$market_prices = [
    ['commodity' => 'Wheat', 'price' => 2180, 'trend' => 'up', 'change' => '+50'],
    ['commodity' => 'Cotton', 'price' => 5950, 'trend' => 'up', 'change' => '+110'],
    ['commodity' => 'Onion', 'price' => 1750, 'trend' => 'up', 'change' => '+90'],
    ['commodity' => 'Soybean', 'price' => 4500, 'trend' => 'up', 'change' => '+80']
];

$schemes = [
    ['name' => 'PM-KISAN Samman Nidhi', 'deadline' => 'Continuous', 'benefit' => '₹6,000 / year'],
    ['name' => 'Kisan Credit Card (KCC)', 'deadline' => '15 Days', 'benefit' => '₹1.6L Collateral-Free Loan'],
    ['name' => 'PM Fasal Bima Yojana', 'deadline' => '7 Days', 'benefit' => 'Comprehensive Crop Insurance']
];

function getGreeting() {
    $hour = date('H');
    if ($hour < 12) return 'Good Morning';
    if ($hour < 17) return 'Good Afternoon';
    return 'Good Evening';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmer Dashboard | Kisan Seva</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { --primary: #2D6A4F; --secondary: #F4A261; }
        body { background-color: #f3f4f6; }
        .sidebar { background-color: var(--primary); }
        .glass-card { background: white; border-radius: 1rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }

        /* Dropdown shared */
        .hdr-dropdown {
            position: absolute;
            top: calc(100% + 12px);
            right: 0;
            background: #fff;
            border-radius: 1rem;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15), 0 4px 16px rgba(0,0,0,0.08);
            border: 1px solid #f1f5f9;
            z-index: 9999;
            opacity: 0;
            transform: scale(0.95) translateY(-6px);
            pointer-events: none;
            transition: opacity 0.18s ease, transform 0.18s ease;
        }
        .hdr-dropdown.open {
            opacity: 1;
            transform: scale(1) translateY(0);
            pointer-events: all;
        }
        /* Notification dropdown */
        #notifDropdown { width: 360px; }
        /* Profile dropdown */
        #profileDropdown { width: 240px; }

        .notif-item {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            padding: 12px 16px;
            border-bottom: 1px solid #f8fafc;
            cursor: pointer;
            transition: background 0.15s;
        }
        .notif-item:hover { background: #f8fafc; }
        .notif-item.unread { background: #f0fdf4; }
        .notif-item.unread:hover { background: #dcfce7; }
        .notif-icon {
            width: 36px; height: 36px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.9rem;
            flex-shrink: 0;
        }
        .notif-dot {
            width: 8px; height: 8px;
            background: #22c55e;
            border-radius: 50%;
            flex-shrink: 0;
            margin-top: 6px;
        }
        .profile-menu-item {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 16px;
            font-size: 0.85rem;
            font-weight: 500;
            color: #374151;
            cursor: pointer;
            border-radius: 8px;
            margin: 0 6px;
            transition: background 0.15s;
        }
        .profile-menu-item:hover { background: #f3f4f6; }
        .profile-menu-item.danger { color: #ef4444; }
        .profile-menu-item.danger:hover { background: #fef2f2; }
    </style>
</head>
<body class="flex flex-col h-screen overflow-hidden text-gray-800 antialiased">
    <?php require_once __DIR__ . '/../includes/admin_role_switcher.php'; ?>
    <div class="flex flex-1 overflow-hidden">

    <!-- Sidebar Include (Inline for simplicity) -->
    <aside class="sidebar text-white w-64 hidden md:flex flex-col flex-shrink-0 h-full transition-all duration-300">
        <div class="p-6 text-2xl font-bold flex items-center gap-3 border-b border-green-700">
            <i class="fa-solid fa-leaf text-[#F4A261]"></i> किसान सेवा
        </div>
        <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">
            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 bg-white/20 rounded-lg font-medium"><i class="fa-solid fa-house w-5"></i> Dashboard</a>
            <a href="crop-advisory.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-seedling w-5"></i> Crop Advisory</a>
            <a href="pest-detection.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-bug-slash w-5"></i> Pest Detection</a>
            <a href="weather.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-cloud-sun-rain w-5"></i> Weather Alerts</a>
            <a href="market-prices.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-chart-line w-5"></i> Market Prices</a>
            <a href="soil-health.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-flask w-5"></i> Soil Health</a>
            <a href="schemes.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-landmark w-5"></i> Govt Schemes</a>
            <a href="forum.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-comments w-5"></i> Expert Forum</a>
        </nav>
        <div class="p-4 border-t border-green-700">
            <a href="../index.php" class="flex items-center gap-3 px-4 py-2 hover:bg-red-500/20 text-red-300 rounded-lg transition"><i class="fa-solid fa-sign-out-alt w-5"></i> Logout</a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col h-full overflow-hidden relative">
        
        <!-- Header -->
        <header class="bg-white shadow-sm z-10 py-4 px-6 flex justify-between items-center border-b border-gray-100">
            <div class="flex items-center gap-4">
                <button class="md:hidden text-gray-600 hover:text-[#2D6A4F]"><i class="fa-solid fa-bars text-xl"></i></button>
                <div>
                    <h1 class="text-xl font-bold text-gray-800"><?php echo getGreeting() . ', ' . htmlspecialchars($_SESSION['user_name'] ?? 'Farmer'); ?> 👋</h1>
                    <p class="text-xs text-gray-500 hidden sm:block"><?php echo date('l, d F Y'); ?> &bull; <?php echo htmlspecialchars($_SESSION['district'] ?? 'Pune'); ?>, <?php echo htmlspecialchars($_SESSION['state'] ?? 'Maharashtra'); ?></p>
                </div>
            </div>

            <!-- Header Right: Notifications + Profile -->
            <div class="flex items-center gap-3">

                <!-- 🔔 NOTIFICATION BELL BUTTON -->
                <div class="relative" id="notifWrapper">
                    <button id="notifBtn" onclick="toggleDropdown('notifDropdown', 'profileDropdown')" 
                            class="relative w-10 h-10 rounded-xl bg-gray-100 hover:bg-gray-200 flex items-center justify-center text-gray-600 hover:text-gray-800 transition active:scale-95">
                        <i class="fa-solid fa-bell text-lg" id="notifBellIcon"></i>
                        <span id="notifBadge" class="absolute -top-1 -right-1 bg-red-500 text-white text-[9px] font-black px-1.5 py-0.5 rounded-full border-2 border-white leading-none min-w-[18px] text-center">3</span>
                    </button>

                    <!-- Notification Dropdown Panel -->
                    <div id="notifDropdown" class="hdr-dropdown">
                        <!-- Dropdown Header -->
                        <div class="flex justify-between items-center px-4 py-3.5 border-b border-gray-100">
                            <div>
                                <h3 class="font-bold text-gray-900 text-sm">Notifications</h3>
                                <p class="text-xs text-gray-400" id="unreadCountText">3 unread alerts</p>
                            </div>
                            <button onclick="markAllRead()" class="text-xs text-[#2D6A4F] font-bold hover:underline">Mark all read</button>
                        </div>

                        <!-- Notification Items -->
                        <div id="notifList" class="max-h-80 overflow-y-auto">
                            <div class="notif-item unread" id="notif_1" onclick="markOneRead(1)">
                                <div class="notif-icon bg-amber-100 text-amber-600"><i class="fa-solid fa-cloud-rain"></i></div>
                                <div class="flex-1">
                                    <div class="font-semibold text-gray-900 text-xs">Heavy Rain Alert — <?= htmlspecialchars($_SESSION['district'] ?? 'Pune') ?></div>
                                    <div class="text-xs text-gray-500 mt-0.5 leading-snug">Postpone pesticide spraying. Heavy rain expected for next 48 hours. Secure harvested crops.</div>
                                    <div class="text-[10px] text-gray-400 mt-1.5 flex items-center gap-1"><i class="fa-regular fa-clock"></i> 10 minutes ago</div>
                                </div>
                                <div class="notif-dot"></div>
                            </div>
                            <div class="notif-item unread" id="notif_2" onclick="markOneRead(2)">
                                <div class="notif-icon bg-green-100 text-green-600"><i class="fa-solid fa-coins"></i></div>
                                <div class="flex-1">
                                    <div class="font-semibold text-gray-900 text-xs">PM-KISAN 18th Installment</div>
                                    <div class="text-xs text-gray-500 mt-0.5 leading-snug">₹2,000 DBT transfer will be processed in the next 3 business days. Ensure Aadhaar seeding is complete.</div>
                                    <div class="text-[10px] text-gray-400 mt-1.5 flex items-center gap-1"><i class="fa-regular fa-clock"></i> 1 hour ago</div>
                                </div>
                                <div class="notif-dot"></div>
                            </div>
                            <div class="notif-item unread" id="notif_3" onclick="markOneRead(3)">
                                <div class="notif-icon bg-purple-100 text-purple-600"><i class="fa-solid fa-user-graduate"></i></div>
                                <div class="flex-1">
                                    <div class="font-semibold text-gray-900 text-xs">Expert Reply on Your Forum Post</div>
                                    <div class="text-xs text-gray-500 mt-0.5 leading-snug">Dr. Anil Sharma replied to "Yellow spots on tomato" — Apply Mancozeb 75 WP spray at 2.5g/L...</div>
                                    <div class="text-[10px] text-gray-400 mt-1.5 flex items-center gap-1"><i class="fa-regular fa-clock"></i> 3 hours ago</div>
                                </div>
                                <div class="notif-dot"></div>
                            </div>
                            <div class="notif-item" id="notif_4">
                                <div class="notif-icon bg-blue-100 text-blue-600"><i class="fa-solid fa-chart-line"></i></div>
                                <div class="flex-1">
                                    <div class="font-semibold text-gray-900 text-xs">Onion Price Spike — Lasalgaon</div>
                                    <div class="text-xs text-gray-500 mt-0.5 leading-snug">Onion prices crossed your alert threshold of ₹2,100/q. Current rate: ₹2,240/q.</div>
                                    <div class="text-[10px] text-gray-400 mt-1.5 flex items-center gap-1"><i class="fa-regular fa-clock"></i> Yesterday, 6:30 PM</div>
                                </div>
                            </div>
                            <div class="notif-item" id="notif_5">
                                <div class="notif-icon bg-rose-100 text-rose-600"><i class="fa-solid fa-bug"></i></div>
                                <div class="flex-1">
                                    <div class="font-semibold text-gray-900 text-xs">Pest Alert: Bollworm Risk — Cotton</div>
                                    <div class="text-xs text-gray-500 mt-0.5 leading-snug">High bollworm pressure forecast in your district for the next week. Apply recommended IPM measures.</div>
                                    <div class="text-[10px] text-gray-400 mt-1.5 flex items-center gap-1"><i class="fa-regular fa-clock"></i> 2 days ago</div>
                                </div>
                            </div>
                        </div>

                        <!-- Dropdown Footer -->
                        <div class="p-3 border-t border-gray-100 flex gap-2">
                            <a href="#" class="flex-1 text-center text-xs font-bold text-[#2D6A4F] bg-green-50 hover:bg-green-100 py-2 rounded-lg transition">View All Notifications</a>
                            <button onclick="clearAllNotifications()" class="text-xs font-semibold text-gray-500 hover:text-red-500 bg-gray-100 hover:bg-red-50 px-3 py-2 rounded-lg transition">
                                <i class="fa-solid fa-trash text-[10px]"></i> Clear
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 👤 PROFILE AVATAR BUTTON -->
                <div class="relative" id="profileWrapper">
                    <button id="profileBtn" onclick="toggleDropdown('profileDropdown', 'notifDropdown')" 
                            class="flex items-center gap-2 bg-[#2D6A4F] text-white w-10 h-10 rounded-xl hover:bg-[#1b4332] active:scale-95 transition font-bold text-sm shadow-sm justify-center">
                        <?= strtoupper(substr($_SESSION['user_name'] ?? 'F', 0, 1)) . strtoupper(substr(explode(' ', $_SESSION['user_name'] ?? 'F P')[1] ?? 'P', 0, 1)) ?>
                    </button>

                    <!-- Profile Dropdown Panel -->
                    <div id="profileDropdown" class="hdr-dropdown">
                        <!-- Profile Header -->
                        <div class="p-4 border-b border-gray-100">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-xl bg-[#2D6A4F] text-white flex items-center justify-center font-bold text-lg shadow-sm shrink-0">
                                    <?= strtoupper(substr($_SESSION['user_name'] ?? 'F', 0, 1)) ?>
                                </div>
                                <div>
                                    <div class="font-bold text-gray-900 text-sm"><?= htmlspecialchars($_SESSION['user_name'] ?? 'Farmer') ?></div>
                                    <div class="text-xs text-gray-500"><?= htmlspecialchars($_SESSION['district'] ?? 'Pune') ?>, <?= htmlspecialchars($_SESSION['state'] ?? 'Maharashtra') ?></div>
                                    <?php
                                    $roleLabel = ['farmer' => '🌾 Farmer', 'expert' => '🎓 Agricultural Expert'];
                                    $role = $_SESSION['role'] ?? 'farmer';
                                    ?>
                                    <span class="text-[10px] bg-green-100 text-green-800 font-bold px-2 py-0.5 rounded-full mt-1 inline-block"><?= $roleLabel[$role] ?? '🌾 Farmer' ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Profile Menu Items -->
                        <div class="py-2">
                            <a href="profile.php" class="profile-menu-item">
                                <i class="fa-solid fa-user w-4 text-[#2D6A4F]"></i>
                                <span>My Profile</span>
                            </a>
                            <a href="dashboard.php" class="profile-menu-item">
                                <i class="fa-solid fa-tachometer-alt w-4 text-[#2D6A4F]"></i>
                                <span>Dashboard</span>
                            </a>
                            <a href="schemes.php" class="profile-menu-item">
                                <i class="fa-solid fa-landmark w-4 text-amber-500"></i>
                                <span>My Applications</span>
                            </a>
                            <a href="forum.php" class="profile-menu-item">
                                <i class="fa-solid fa-comments w-4 text-purple-500"></i>
                                <span>My Forum Posts</span>
                            </a>
                            <div class="border-t border-gray-100 my-1 mx-3"></div>
                            <a href="../auth/login.php" class="profile-menu-item danger" onclick="return confirm('Are you sure you want to logout?')">
                                <i class="fa-solid fa-right-from-bracket w-4"></i>
                                <span>Logout</span>
                            </a>
                        </div>
                    </div>
                </div>

            </div>
        </header>

        <!-- Content Scrollable -->
        <div class="flex-1 overflow-y-auto p-6 space-y-6">
            
            <!-- KPIs -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-6">
                <div class="glass-card p-5 border-l-4 border-[#2D6A4F] hover:-translate-y-1 transition duration-300">
                    <p class="text-sm text-gray-500 font-semibold uppercase tracking-wide">My Land</p>
                    <div class="mt-2 flex items-center justify-between">
                        <h3 class="text-3xl font-bold text-gray-800"><?php echo $kpis['land']; ?> <span class="text-lg font-normal text-gray-500">Acres</span></h3>
                        <div class="w-10 h-10 bg-green-100 text-green-700 rounded-full flex items-center justify-center"><i class="fa-solid fa-map"></i></div>
                    </div>
                </div>
                <div class="glass-card p-5 border-l-4 border-[#F4A261] hover:-translate-y-1 transition duration-300">
                    <p class="text-sm text-gray-500 font-semibold uppercase tracking-wide">Crops Grown</p>
                    <div class="mt-2 flex items-center justify-between">
                        <h3 class="text-3xl font-bold text-gray-800"><?php echo $kpis['crops']; ?></h3>
                        <div class="w-10 h-10 bg-orange-100 text-orange-700 rounded-full flex items-center justify-center"><i class="fa-solid fa-wheat-awn"></i></div>
                    </div>
                </div>
                <div class="glass-card p-5 border-l-4 border-red-500 hover:-translate-y-1 transition duration-300">
                    <p class="text-sm text-gray-500 font-semibold uppercase tracking-wide">Active Alerts</p>
                    <div class="mt-2 flex items-center justify-between">
                        <h3 class="text-3xl font-bold text-gray-800"><?php echo $kpis['alerts']; ?></h3>
                        <div class="w-10 h-10 bg-red-100 text-red-700 rounded-full flex items-center justify-center"><i class="fa-solid fa-triangle-exclamation"></i></div>
                    </div>
                </div>
                <div class="glass-card p-5 border-l-4 border-blue-500 hover:-translate-y-1 transition duration-300">
                    <p class="text-sm text-gray-500 font-semibold uppercase tracking-wide">Schemes Eligible</p>
                    <div class="mt-2 flex items-center justify-between">
                        <h3 class="text-3xl font-bold text-gray-800"><?php echo $kpis['schemes']; ?></h3>
                        <div class="w-10 h-10 bg-blue-100 text-blue-700 rounded-full flex items-center justify-center"><i class="fa-solid fa-file-signature"></i></div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Weather Widget -->
                <div class="lg:col-span-2 glass-card p-6 bg-gradient-to-br from-blue-400 to-blue-600 text-white relative overflow-hidden">
                    <i class="fa-solid fa-cloud-sun text-9xl absolute -right-4 -bottom-4 opacity-20"></i>
                    <div class="flex flex-wrap justify-between items-start gap-4 relative z-10">
                        <div>
                            <h3 class="font-bold text-lg opacity-90 flex items-center gap-2">
                                <i class="fa-solid fa-location-dot"></i>
                                <span id="dashWeatherLoc"><?php echo htmlspecialchars($_SESSION['district'] ?? 'Pune'); ?>, India</span>
                                <span id="dashWeatherLive" class="text-[10px] font-bold bg-white/20 px-2 py-0.5 rounded-full">Syncing...</span>
                            </h3>
                            <div class="mt-4 flex items-center gap-4">
                                <span id="dashWeatherTemp" class="text-6xl font-black">--&deg;</span>
                                <div>
                                    <p id="dashWeatherDesc" class="text-xl font-semibold">Loading weather...</p>
                                    <p id="dashWeatherMeta" class="text-sm opacity-90">Humidity: --% | Wind: -- km/h</p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-black/20 backdrop-blur px-4 py-2.5 rounded-lg border border-white/20 max-w-[230px]">
                            <p class="text-sm font-bold"><i class="fa-solid fa-triangle-exclamation text-yellow-300"></i> Advisory</p>
                            <p id="dashWeatherAlert" class="text-xs mt-1 leading-relaxed">Fetching live agro-meteorological advisory...</p>
                        </div>
                    </div>
                    
                    <!-- 5 Day Forecast -->
                    <div id="dashWeatherForecast" class="mt-6 grid grid-cols-5 gap-2 relative z-10">
                        <div class="bg-black/10 rounded-lg p-2 text-center border border-white/10"><p class="text-xs font-bold">Today</p><i class="fa-solid fa-cloud-sun my-2 text-lg"></i><p class="text-sm font-bold">--&deg;</p></div>
                        <div class="bg-black/10 rounded-lg p-2 text-center border border-white/10"><p class="text-xs font-bold">--</p><i class="fa-solid fa-sun my-2 text-lg"></i><p class="text-sm font-bold">--&deg;</p></div>
                        <div class="bg-black/10 rounded-lg p-2 text-center border border-white/10"><p class="text-xs font-bold">--</p><i class="fa-solid fa-sun my-2 text-lg"></i><p class="text-sm font-bold">--&deg;</p></div>
                        <div class="bg-black/10 rounded-lg p-2 text-center border border-white/10"><p class="text-xs font-bold">--</p><i class="fa-solid fa-cloud my-2 text-lg"></i><p class="text-sm font-bold">--&deg;</p></div>
                        <div class="bg-black/10 rounded-lg p-2 text-center border border-white/10"><p class="text-xs font-bold">--</p><i class="fa-solid fa-cloud-sun my-2 text-lg"></i><p class="text-sm font-bold">--&deg;</p></div>
                    </div>
                </div>

                <!-- Quick Action Grid -->
                <div class="glass-card p-6">
                    <h3 class="font-bold text-gray-700 mb-4 text-lg">Quick Actions</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <a href="crop-advisory.php" class="flex flex-col items-center justify-center p-4 bg-green-50 rounded-xl hover:bg-green-100 transition border border-green-100 shadow-sm">
                            <i class="fa-solid fa-seedling text-2xl text-[#2D6A4F] mb-2"></i>
                            <span class="text-sm font-semibold text-gray-700 text-center">New Advisory</span>
                        </a>
                        <a href="pest-detection.php" class="flex flex-col items-center justify-center p-4 bg-orange-50 rounded-xl hover:bg-orange-100 transition border border-orange-100 shadow-sm">
                            <i class="fa-solid fa-camera text-2xl text-[#F4A261] mb-2"></i>
                            <span class="text-sm font-semibold text-gray-700 text-center">Scan Pest</span>
                        </a>
                        <a href="soil-health.php" class="flex flex-col items-center justify-center p-4 bg-blue-50 rounded-xl hover:bg-blue-100 transition border border-blue-100 shadow-sm">
                            <i class="fa-solid fa-flask text-2xl text-blue-600 mb-2"></i>
                            <span class="text-sm font-semibold text-gray-700 text-center">Soil Test</span>
                        </a>
                        <a href="schemes.php" class="flex flex-col items-center justify-center p-4 bg-purple-50 rounded-xl hover:bg-purple-100 transition border border-purple-100 shadow-sm">
                            <i class="fa-solid fa-hand-holding-dollar text-2xl text-purple-600 mb-2"></i>
                            <span class="text-sm font-semibold text-gray-700 text-center">Apply Scheme</span>
                        </a>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Recent Recommendations -->
                <div class="lg:col-span-2 glass-card p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-bold text-gray-700 text-lg">Recent Crop Recommendations</h3>
                        <a href="crop-advisory.php" class="text-sm text-[#2D6A4F] font-semibold hover:underline">View All</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50 text-gray-500 text-sm">
                                    <th class="p-3 rounded-tl-lg">Date</th>
                                    <th class="p-3">Recommended Crop</th>
                                    <th class="p-3">Confidence</th>
                                    <th class="p-3 rounded-tr-lg">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recent_recommendations as $rec): ?>
                                <tr class="border-b border-gray-100 hover:bg-gray-50 transition">
                                    <td class="p-3 text-sm text-gray-600"><?php echo date('d M, Y', strtotime($rec['date'])); ?></td>
                                    <td class="p-3 font-semibold text-gray-800"><i class="fa-solid fa-leaf text-green-500 mr-2"></i><?php echo $rec['crop']; ?></td>
                                    <td class="p-3 text-sm">
                                        <div class="flex items-center gap-2">
                                            <div class="w-full bg-gray-200 rounded-full h-2 max-w-[80px]">
                                                <div class="bg-[#2D6A4F] h-2 rounded-full" style="width: <?php echo $rec['confidence']; ?>"></div>
                                            </div>
                                            <span class="text-gray-500 font-medium"><?php echo $rec['confidence']; ?></span>
                                        </div>
                                    </td>
                                    <td class="p-3"><button class="text-xs bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-1 rounded font-semibold transition">View Details</button></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Side Panels -->
                <div class="space-y-6">
                    <!-- Market Mini Ticker -->
                    <div class="glass-card p-6">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="font-bold text-gray-700 text-lg">Market Prices</h3>
                            <a href="market-prices.php" class="text-xs bg-[#F4A261] text-white px-2 py-1 rounded font-bold">Live</a>
                        </div>
                        <div class="space-y-3">
                            <?php foreach($market_prices as $mp): ?>
                            <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg border border-gray-100">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-white shadow-sm flex items-center justify-center text-xl">
                                        <?php echo $mp['commodity'] == 'Wheat' ? '🌾' : ($mp['commodity'] == 'Cotton' ? '☁️' : '🌿'); ?>
                                    </div>
                                    <span class="font-semibold text-gray-700"><?php echo $mp['commodity']; ?></span>
                                </div>
                                <div class="text-right">
                                    <p class="font-bold text-gray-800">₹<?php echo $mp['price']; ?>/q</p>
                                    <p class="text-xs <?php echo $mp['trend'] == 'up' ? 'text-green-500' : 'text-red-500'; ?> font-bold">
                                        <i class="fa-solid fa-arrow-<?php echo $mp['trend']; ?>"></i> <?php echo $mp['trend'] == 'up' ? '2.4%' : '1.1%'; ?>
                                    </p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Scheme Deadlines -->
                    <div class="glass-card p-6 border-t-4 border-blue-500">
                        <h3 class="font-bold text-gray-700 text-lg mb-4">Upcoming Scheme Deadlines</h3>
                        <div class="space-y-4">
                            <?php foreach($schemes as $sch): ?>
                            <div class="flex items-start gap-3">
                                <div class="mt-1 text-blue-500"><i class="fa-solid fa-clock"></i></div>
                                <div>
                                    <h4 class="font-semibold text-gray-800 text-sm"><?php echo $sch['name']; ?></h4>
                                    <p class="text-xs font-bold text-red-500 bg-red-50 inline-block px-2 py-0.5 rounded mt-1">Ends in <?php echo $sch['deadline']; ?></p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            
        </div>
    </main>

<script>
// ============================================================
// NOTIFICATION & PROFILE DROPDOWN — Interactive JS
// ============================================================

let unreadCount = 3;

// Toggle a dropdown and close the other
function toggleDropdown(openId, closeId) {
    const openEl  = document.getElementById(openId);
    const closeEl = document.getElementById(closeId);
    if (!openEl) return;

    const isOpen = openEl.classList.contains('open');

    // Close both first
    if (closeEl) closeEl.classList.remove('open');
    openEl.classList.toggle('open', !isOpen);
}

// Close all dropdowns when clicking outside
document.addEventListener('click', function(e) {
    ['notifWrapper', 'profileWrapper'].forEach(wrapperId => {
        const wrapper = document.getElementById(wrapperId);
        if (wrapper && !wrapper.contains(e.target)) {
            const dropdown = wrapper.querySelector('.hdr-dropdown');
            if (dropdown) dropdown.classList.remove('open');
        }
    });
});

// Escape key closes all dropdowns
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.hdr-dropdown').forEach(d => d.classList.remove('open'));
    }
});

// ── NOTIFICATION FUNCTIONS ──────────────────────────────────

function updateBadge() {
    const badge = document.getElementById('notifBadge');
    const countText = document.getElementById('unreadCountText');

    if (unreadCount <= 0) {
        badge.style.display = 'none';
        if (countText) countText.textContent = 'No unread notifications';
    } else {
        badge.style.display = '';
        badge.textContent = unreadCount;
        if (countText) countText.textContent = unreadCount + ' unread alert' + (unreadCount > 1 ? 's' : '');
    }
}

// Mark a single notification as read when clicked
function markOneRead(id) {
    const item = document.getElementById('notif_' + id);
    if (!item) return;

    if (item.classList.contains('unread')) {
        item.classList.remove('unread');
        // Remove the green dot
        const dot = item.querySelector('.notif-dot');
        if (dot) {
            dot.style.background = 'transparent';
        }
        unreadCount = Math.max(0, unreadCount - 1);
        updateBadge();
        showMiniToast('Notification marked as read');
    }
}

// Mark ALL as read
function markAllRead() {
    document.querySelectorAll('.notif-item.unread').forEach(item => {
        item.classList.remove('unread');
        const dot = item.querySelector('.notif-dot');
        if (dot) dot.style.background = 'transparent';
    });
    unreadCount = 0;
    updateBadge();
    showMiniToast('All notifications marked as read ✓');
}

// Clear all notifications from the list
function clearAllNotifications() {
    const list = document.getElementById('notifList');
    if (!list) return;

    list.style.opacity = '0';
    list.style.transition = 'opacity 0.3s ease';

    setTimeout(() => {
        list.innerHTML = `
            <div style="padding: 32px 16px; text-align: center; color: #9ca3af;">
                <i class="fa-regular fa-bell-slash" style="font-size: 2.5rem; margin-bottom: 12px; display: block; color: #d1d5db;"></i>
                <div style="font-size: 0.9rem; font-weight: 600; color: #6b7280; margin-bottom: 4px;">All caught up!</div>
                <div style="font-size: 0.78rem;">No notifications to display.</div>
            </div>`;
        list.style.opacity = '1';
    }, 300);

    unreadCount = 0;
    updateBadge();
}

// Tiny toast inside notification panel
function showMiniToast(msg) {
    const existing = document.getElementById('miniToast');
    if (existing) existing.remove();

    const toast = document.createElement('div');
    toast.id = 'miniToast';
    toast.style.cssText = `
        position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%);
        background: #2D6A4F; color: white; font-size: 12px; font-weight: 600;
        padding: 8px 18px; border-radius: 50px; z-index: 99999;
        box-shadow: 0 4px 20px rgba(45,106,79,0.35);
        animation: slideUp 0.3s ease forwards;`;
    toast.innerHTML = `<i class="fa-solid fa-circle-check" style="margin-right: 6px;"></i>${msg}`;
    document.body.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(-50%) translateY(6px)';
        toast.style.transition = 'all 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 2500);
}

// Load real live weather into dashboard widget
document.addEventListener('DOMContentLoaded', async () => {
    try {
        const res = await fetch('../api/weather.php');
        const data = await res.json();
        if (!data || !data.success || !data.weather) return;
        const w = data.weather;

        const locEl   = document.getElementById('dashWeatherLoc');
        const liveEl  = document.getElementById('dashWeatherLive');
        const tempEl  = document.getElementById('dashWeatherTemp');
        const descEl  = document.getElementById('dashWeatherDesc');
        const metaEl  = document.getElementById('dashWeatherMeta');
        const alertEl = document.getElementById('dashWeatherAlert');
        const fcEl    = document.getElementById('dashWeatherForecast');

        if (locEl)   locEl.textContent = `${data.district}, ${w.state || data.state || 'India'}`;
        if (liveEl)  liveEl.textContent = w.is_live ? '● Live' : 'Cached';
        if (tempEl)  tempEl.innerHTML = `${w.temp}&deg;`;
        if (descEl)  descEl.textContent = w.desc || 'Clear';
        if (metaEl)  metaEl.textContent = `Humidity: ${w.humidity}% | Wind: ${w.wind} km/h ${w.wind_dir || ''}`;
        if (alertEl) alertEl.textContent = w.alert || 'Favorable conditions for farming.';

        if (fcEl && Array.isArray(w.forecast)) {
            fcEl.innerHTML = w.forecast.slice(0, 5).map(f => `
                <div class="bg-black/10 rounded-lg p-2 text-center border border-white/10">
                    <p class="text-xs font-bold">${f.day}</p>
                    <i class="fa-solid ${f.icon || 'fa-cloud-sun'} my-2 text-lg"></i>
                    <p class="text-sm font-bold">${f.temp_h}&deg;</p>
                </div>
            `).join('');
        }
    } catch (err) {
        console.log('Dashboard live weather load error:', err);
    }
});
</script>

    </div>
</body>
</html>

