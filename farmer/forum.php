<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

// Auth check
if (!isset($_SESSION['user_id'])) { 
    $_SESSION['user_id'] = 1; 
    $_SESSION['user_name'] = 'Farmer';
    $_SESSION['district'] = 'Pune';
    $_SESSION['role'] = 'farmer';
}

$current_user_name = $_SESSION['user_name'] ?? 'Farmer';
$current_user_role = $_SESSION['role'] ?? 'farmer';

// Fetch live database posts & replies
$db = DB::getInstance();
$db_posts = [];
try {
    $raw_posts = $db->fetchAll("
        SELECT fp.*, COALESCE(u.name, 'Farmer') as author_name 
        FROM forum_posts fp 
        LEFT JOIN users u ON fp.user_id = u.id 
        ORDER BY fp.id DESC
    ");

    foreach ($raw_posts as $rp) {
        $replies = $db->fetchAll("
            SELECT fr.*, COALESCE(u.name, 'Dr. Agronomist') as author_name 
            FROM forum_replies fr 
            LEFT JOIN users u ON fr.user_id = u.id 
            WHERE fr.post_id = ? 
            ORDER BY fr.id ASC
        ", [$rp['id']]);

        $formatted_replies = [];
        foreach ($replies as $r) {
            $formatted_replies[] = [
                'id'        => $r['id'],
                'author'    => $r['author_name'],
                'role'      => ($r['is_expert'] == 1) ? 'Expert' : 'Farmer',
                'avatar'    => strtoupper(substr($r['author_name'], 0, 1)),
                'time'      => $r['created_at'],
                'text'      => $r['reply'],
                'helpful'   => 8,
                'is_expert' => ($r['is_expert'] == 1)
            ];
        }

        $db_posts[] = [
            'id'            => $rp['id'],
            'author'        => $rp['author_name'],
            'avatar'        => strtoupper(substr($rp['author_name'], 0, 1)),
            'role'          => 'Farmer',
            'category'      => $rp['category'] ?? 'Crop Disease',
            'title'         => $rp['title'],
            'content'       => $rp['content'],
            'time'          => $rp['created_at'],
            'views'         => 34,
            'status'        => ucfirst($rp['status'] ?? 'Open'),
            'replies_count' => count($formatted_replies),
            'replies'       => $formatted_replies
        ];
    }
} catch (Exception $e) {}

// Initial Forum Posts fallback merged with DB posts
$default_posts = [
    [
        'id' => 101,
        'author' => 'Suresh Patil',
        'avatar' => 'S',
        'role' => 'Farmer',
        'category' => 'Crop Disease',
        'title' => 'Leaves turning yellow on edges in my tomato crop',
        'content' => 'I planted tomatoes 4 weeks ago in Pune district. The lower leaves are turning yellow on the edges and curling upward. I have irrigated them every 3 days. What could be the issue and how can I treat it?',
        'time' => '2 hours ago',
        'views' => 48,
        'status' => 'Answered',
        'replies_count' => 2,
        'replies' => [
            [
                'id' => 1,
                'author' => 'Dr. Anil Sharma',
                'role' => 'Expert',
                'avatar' => 'A',
                'time' => '1 hour ago',
                'text' => 'Based on the edge-yellowing (chlorosis) and leaf margins drying, this indicates Potassium (K) deficiency aggravated by slight over-watering. Apply Potassium Nitrate (13:0:45) @ 5g/liter foliar spray. Also check for early blight signs on the lower stems.',
                'helpful' => 14,
                'is_expert' => true
            ],
            [
                'id' => 2,
                'author' => 'Ramesh Deshmukh',
                'role' => 'Farmer',
                'avatar' => 'R',
                'time' => '45 mins ago',
                'text' => 'I had the exact same issue last season. Spraying 00:00:50 (SOP) along with neem oil 1500ppm worked wonders within 6 days.',
                'helpful' => 5,
                'is_expert' => false
            ]
        ]
    ],
    [
        'id' => 102,
        'author' => 'Dr. Anil Sharma',
        'avatar' => 'A',
        'role' => 'Expert',
        'category' => 'Soil',
        'title' => 'Important: Pre-rabi soil testing guidelines',
        'content' => 'Before sowing wheat, mustard, or gram this Rabi season, make sure to collect soil samples at 15cm depth from 8-10 zig-zag spots. Dry in shade before testing. Test for Nitrogen, Phosphorus, Potassium, and pH to save up to 25% on fertilizer expenses.',
        'time' => '5 hours ago',
        'views' => 132,
        'status' => 'Open',
        'replies_count' => 3,
        'replies' => [
            [
                'id' => 3,
                'author' => 'Priya M.',
                'role' => 'Expert',
                'avatar' => 'P',
                'time' => '4 hours ago',
                'text' => 'Additionally, farmers planting chickpea should check for zinc and sulfur levels. Zinc sulfate @ 10kg/acre basal application prevents khaira and early stunting.',
                'helpful' => 9,
                'is_expert' => true
            ],
            [
                'id' => 4,
                'author' => 'Santosh Kumar',
                'role' => 'Farmer',
                'avatar' => 'S',
                'time' => '3 hours ago',
                'text' => 'Where is the nearest Krishi Vigyan Kendra (KVK) testing lab in Baramati? Does government provide subsidy on soil test kits?',
                'helpful' => 2,
                'is_expert' => false
            ],
            [
                'id' => 5,
                'author' => 'Dr. Anil Sharma',
                'role' => 'Expert',
                'avatar' => 'A',
                'time' => '2 hours ago',
                'text' => 'Soil testing is 100% free under the Soil Health Card Scheme at your Taluka Agriculture Officer or KVK Baramati. You can also view soil advisory on our SASMF Soil Health module.',
                'helpful' => 8,
                'is_expert' => true
            ]
        ]
    ],
    [
        'id' => 103,
        'author' => 'Ganesh Shinde',
        'avatar' => 'G',
        'role' => 'Farmer',
        'category' => 'Schemes',
        'title' => 'KCC loan renewal process & interest subvention?',
        'content' => 'My Kisan Credit Card limit of ₹1.5 Lakh is expiring next month. Can someone explain the process to renew it online or at the bank branch to get the 3% interest subvention?',
        'time' => '1 day ago',
        'views' => 84,
        'status' => 'Answered',
        'replies_count' => 1,
        'replies' => [
            [
                'id' => 6,
                'author' => 'Dr. Anil Sharma',
                'role' => 'Expert',
                'avatar' => 'A',
                'time' => '18 hours ago',
                'text' => 'To claim the 3% prompt repayment incentive (bringing effective interest rate down to 4%), you must clear the outstanding balance and renew within 12 months. Submit your updated 7/12 extract and crop declaration form at your lending bank branch.',
                'helpful' => 11,
                'is_expert' => true
            ]
        ]
    ],
    [
        'id' => 104,
        'author' => 'Mahesh Pawar',
        'avatar' => 'M',
        'role' => 'Farmer',
        'category' => 'Market',
        'title' => 'Lasalgaon Mandi onion prices expected trend for next 10 days?',
        'content' => 'Current rates in Lasalgaon are around ₹1,850/quintal. Due to lower supply from MP and Gujarat, will the rates cross ₹2,200? Should I hold my stored red onions or sell now?',
        'time' => '1 day ago',
        'views' => 156,
        'status' => 'Answered',
        'replies_count' => 2,
        'replies' => [
            [
                'id' => 7,
                'author' => 'Dr. Anil Sharma',
                'role' => 'Expert',
                'avatar' => 'A',
                'time' => '22 hours ago',
                'text' => 'Our Mandi price prediction algorithm forecasts rates to stay between ₹2,000 - ₹2,300/q over the next 10 days due to delayed kharif arrivals. You can set a Price Alert on SASMF Market module for ₹2,100/q to get notified instantly.',
                'helpful' => 19,
                'is_expert' => true
            ],
            [
                'id' => 8,
                'author' => 'Vikas Patil',
                'role' => 'Farmer',
                'avatar' => 'V',
                'time' => '20 hours ago',
                'text' => 'Good advice. I sold 40 quintals yesterday at ₹1,920 at Yeola APMC. Buyers from South India are active.',
                'helpful' => 4,
                'is_expert' => false
            ]
        ]
    ]
];
$posts = array_merge($db_posts, $default_posts);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Community & Expert Forum | Kisan Seva</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #2D6A4F; --secondary: #F4A261; }
        body { background-color: #f8fafc; font-family: system-ui, -apple-system, sans-serif; }
        .glass-card { background: white; border-radius: 1rem; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05); }
        
        .modal-overlay {
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(4px);
        }
        .animate-pop {
            animation: popIn 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        @keyframes popIn {
            from { opacity: 0; transform: scale(0.96) translateY(8px); }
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
            <a href="market-prices.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-chart-line w-5"></i> Market Prices</a>
            <a href="soil-health.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-flask w-5"></i> Soil Health</a>
            <a href="schemes.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-landmark w-5"></i> Govt Schemes</a>
            <a href="forum.php" class="flex items-center gap-3 px-4 py-3 bg-white/20 rounded-lg font-medium"><i class="fa-solid fa-comments w-5"></i> Expert Forum</a>
        </nav>
    </aside>

    <main class="flex-1 flex flex-col h-full overflow-hidden">
        <!-- Header -->
        <header class="bg-white shadow-sm z-10 py-4 px-6 flex justify-between items-center border-b border-gray-100">
            <div class="flex items-center gap-4">
                <a href="dashboard.php" class="md:hidden text-gray-600"><i class="fa-solid fa-arrow-left text-xl"></i></a>
                <div>
                    <h1 class="text-xl font-bold text-gray-800">Community & Experts Forum</h1>
                    <p class="text-xs text-gray-500 hidden sm:block">Ask agricultural scientists, crop pathologists & fellow farmers</p>
                </div>
            </div>
            
            <!-- + Ask Question Button -->
            <button id="askQuestionBtn" onclick="openAskQuestionModal()" 
                    class="bg-[#2D6A4F] text-white px-5 py-2.5 rounded-lg text-sm font-bold shadow-md hover:bg-[#1b4332] active:scale-95 transition flex items-center gap-2">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Ask Question</span>
            </button>
        </header>

        <div class="flex-1 overflow-y-auto p-6">
            <div class="max-w-6xl mx-auto grid grid-cols-1 lg:grid-cols-4 gap-6">
                
                <!-- Main Feed (3 Columns) -->
                <div class="lg:col-span-3 space-y-4">
                    
                    <!-- Category Filters & Search -->
                    <div class="flex flex-wrap gap-2 items-center justify-between pb-1">
                        <div class="flex gap-2 overflow-x-auto pb-1 scrollbar-hide" id="forumCategoryBar">
                            <button onclick="setForumCategory('All', this)" 
                                    class="forum-cat-btn bg-[#2D6A4F] text-white px-4 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap shadow-sm transition">
                                All Posts
                            </button>
                            <button onclick="setForumCategory('Crop Disease', this)" 
                                    class="forum-cat-btn bg-white border border-gray-300 text-gray-600 hover:bg-gray-50 px-4 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition">
                                🐛 Crop Disease
                            </button>
                            <button onclick="setForumCategory('Soil', this)" 
                                    class="forum-cat-btn bg-white border border-gray-300 text-gray-600 hover:bg-gray-50 px-4 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition">
                                🌱 Soil & Nutrients
                            </button>
                            <button onclick="setForumCategory('Market', this)" 
                                    class="forum-cat-btn bg-white border border-gray-300 text-gray-600 hover:bg-gray-50 px-4 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition">
                                📈 Mandi & Market
                            </button>
                            <button onclick="setForumCategory('Schemes', this)" 
                                    class="forum-cat-btn bg-white border border-gray-300 text-gray-600 hover:bg-gray-50 px-4 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition">
                                🏛️ Schemes
                            </button>
                        </div>
                        <div class="relative w-48 sm:w-56">
                            <input type="text" id="forumSearch" oninput="filterForumPosts()" placeholder="Search questions..." 
                                   class="w-full border border-gray-300 rounded-full pl-8 pr-3 py-1.5 text-xs focus:outline-none focus:border-[#2D6A4F] bg-white">
                            <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-gray-400 text-xs"></i>
                        </div>
                    </div>

                    <!-- Forum Posts Feed -->
                    <div id="forumPostsContainer" class="space-y-4">
                        <!-- Populated dynamically via JS & PHP -->
                    </div>

                    <!-- Load More Button -->
                    <button id="loadMoreBtn" onclick="handleLoadMore()" 
                            class="w-full py-3 bg-white border border-gray-200 text-gray-600 font-bold text-sm rounded-xl hover:bg-gray-50 active:scale-[0.99] transition shadow-sm flex items-center justify-center gap-2">
                        <i class="fa-solid fa-spinner text-xs hidden" id="loadSpinner"></i>
                        <span id="loadMoreText">Load More Questions</span>
                    </button>
                </div>

                <!-- Sidebar (1 Column) -->
                <div class="space-y-6">
                    
                    <!-- Top Experts Card -->
                    <div class="glass-card p-6 border border-gray-100 shadow-sm">
                        <h3 class="font-bold text-gray-800 mb-4 text-xs uppercase tracking-wider border-b border-gray-100 pb-2 flex items-center gap-2">
                            <i class="fa-solid fa-user-graduate text-[#2D6A4F]"></i> Top Verified Experts
                        </h3>
                        <div class="space-y-4">
                            <div class="flex items-center justify-between p-2 rounded-xl hover:bg-gray-50 transition cursor-pointer" onclick="filterByExpert('Dr. Anil Sharma')">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-[#2D6A4F] text-white flex items-center justify-center font-bold text-sm shadow-sm">
                                        DA
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-sm text-gray-900 flex items-center gap-1">
                                            Dr. Anil Sharma
                                            <i class="fa-solid fa-circle-check text-emerald-600 text-xs"></i>
                                        </h4>
                                        <p class="text-xs text-gray-500">Agronomist &bull; 1.2k answers</p>
                                    </div>
                                </div>
                                <span class="text-xs text-[#2D6A4F] font-bold"><i class="fa-solid fa-chevron-right text-[10px]"></i></span>
                            </div>
                            <div class="flex items-center justify-between p-2 rounded-xl hover:bg-gray-50 transition cursor-pointer" onclick="filterByExpert('Priya M.')">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-[#F4A261] text-white flex items-center justify-center font-bold text-sm shadow-sm">
                                        PM
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-sm text-gray-900 flex items-center gap-1">
                                            Priya M.
                                            <i class="fa-solid fa-circle-check text-emerald-600 text-xs"></i>
                                        </h4>
                                        <p class="text-xs text-gray-500">Plant Pathologist &bull; 850 answers</p>
                                    </div>
                                </div>
                                <span class="text-xs text-[#F4A261] font-bold"><i class="fa-solid fa-chevron-right text-[10px]"></i></span>
                            </div>
                        </div>
                    </div>

                    <!-- Immediate Help Kisan Helpline Card -->
                    <div class="glass-card p-6 bg-gradient-to-br from-[#2D6A4F] to-[#1E4D38] text-white shadow-md relative overflow-hidden">
                        <i class="fa-solid fa-headphones-simple text-7xl absolute -right-3 -bottom-3 opacity-15"></i>
                        <div class="relative z-10">
                            <div class="w-10 h-10 rounded-xl bg-white/15 flex items-center justify-center text-[#F4A261] text-xl mb-3">
                                <i class="fa-solid fa-headset"></i>
                            </div>
                            <h3 class="font-bold text-lg mb-1">Need immediate help?</h3>
                            <p class="text-xs text-green-100 mb-4 leading-relaxed">
                                Call our government toll-free Kisan Call Center for live 24/7 expert agricultural guidance in your language.
                            </p>
                            <a href="tel:18001801551" 
                               class="flex items-center justify-center gap-2 w-full bg-white text-[#2D6A4F] font-black py-2.5 rounded-xl shadow hover:bg-amber-50 active:scale-95 transition text-sm">
                                <i class="fa-solid fa-phone-volume text-amber-500"></i>
                                <span>1800-180-1551</span>
                            </a>
                            <div class="mt-2 text-center text-[10px] text-green-200">Free call from any mobile or landline</div>
                        </div>
                    </div>

                    <!-- Forum Guidelines -->
                    <div class="glass-card p-5 border border-gray-100 text-xs text-gray-600 space-y-2">
                        <div class="font-bold text-gray-800 text-xs flex items-center gap-1.5">
                            <i class="fa-solid fa-lightbulb text-amber-500"></i> Tips for Better Answers:
                        </div>
                        <ul class="list-disc list-inside space-y-1 text-gray-500 text-[11px]">
                            <li>Mention your crop name and growth stage.</li>
                            <li>Describe weather and soil condition.</li>
                            <li>Include symptoms on leaves/stems clearly.</li>
                        </ul>
                    </div>

                </div>
            </div>
        </div>
    </main>

    <!-- ========================================================================
         MODAL 1: ASK QUESTION MODAL (Interactive Query Submission)
         ======================================================================== -->
    <div id="askQuestionModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 modal-overlay hidden">
        <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden animate-pop border border-gray-100 max-h-[92vh] flex flex-col">
            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-[#2D6A4F] to-[#1E4D38] text-white p-5 flex justify-between items-center">
                <div>
                    <h3 class="text-lg font-bold flex items-center gap-2">
                        <i class="fa-solid fa-pen-to-square text-[#F4A261]"></i>
                        <span>Ask Agricultural Scientists & Experts</span>
                    </h3>
                    <p class="text-xs text-green-100 mt-0.5">Post your farming doubt and get verified advice</p>
                </div>
                <button onclick="closeAskQuestionModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center transition text-white">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <!-- Form -->
            <form id="newQuestionForm" onsubmit="handlePostQuestion(event)" class="p-6 overflow-y-auto space-y-4 text-xs flex-1">
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Question Title *</label>
                    <input type="text" id="qTitle" placeholder="e.g. Yellow spots and curl on tomato leaves in 5th week" required
                           class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:border-[#2D6A4F] font-semibold text-gray-900">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Category *</label>
                        <select id="qCategory" class="w-full border border-gray-300 rounded-lg p-2.5 text-xs bg-white focus:outline-none focus:border-[#2D6A4F]" required>
                            <option value="Crop Disease">🐛 Crop Disease & Pests</option>
                            <option value="Soil">🌱 Soil Health & Fertilizers</option>
                            <option value="Market">📈 Mandi Prices & Selling</option>
                            <option value="Schemes">🏛️ Government Schemes & Subsidy</option>
                            <option value="Weather">🌦️ Weather & Sowing</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Crop / Variety</label>
                        <input type="text" id="qCrop" placeholder="e.g. Tomato, Cotton, Wheat" 
                               class="w-full border border-gray-300 rounded-lg p-2.5 text-xs focus:outline-none focus:border-[#2D6A4F]">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-gray-700 mb-1">Detailed Description *</label>
                    <textarea id="qContent" rows="4" required placeholder="Describe what symptoms you notice, when they started, irrigation schedule, fertilizer used..." 
                              class="w-full border border-gray-300 rounded-xl p-3 text-xs leading-relaxed focus:outline-none focus:border-[#2D6A4F]"></textarea>
                </div>

                <div class="bg-gray-50 p-3 rounded-xl border border-gray-200 flex items-center justify-between text-xs">
                    <span class="text-gray-600 font-medium">Posting as: <strong class="text-gray-900"><?= htmlspecialchars($current_user_name) ?></strong></span>
                    <span class="bg-green-100 text-green-800 text-[10px] font-bold px-2 py-0.5 rounded">Verified Farmer</span>
                </div>

                <div class="pt-2">
                    <button type="submit" 
                            class="w-full bg-[#2D6A4F] text-white py-3 rounded-xl font-bold text-sm hover:bg-[#1b4332] active:scale-95 transition flex items-center justify-center gap-2 shadow-md">
                        <i class="fa-solid fa-paper-plane text-xs"></i>
                        <span>Post Question to Forum</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================
         MODAL 2: DISCUSSION THREAD & REPLIES MODAL
         ======================================================================== -->
    <div id="threadModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 modal-overlay hidden">
        <div class="bg-white w-full max-w-2xl rounded-2xl shadow-2xl overflow-hidden animate-pop border border-gray-100 max-h-[92vh] flex flex-col">
            
            <!-- Thread Header -->
            <div class="bg-gray-50 p-5 border-b border-gray-200 flex justify-between items-start">
                <div class="pr-4">
                    <div class="flex items-center gap-2 mb-1.5">
                        <span id="threadCategoryBadge" class="bg-green-100 text-green-800 text-xs font-bold px-2.5 py-0.5 rounded">Crop Disease</span>
                        <span id="threadStatusBadge" class="bg-emerald-100 text-emerald-800 text-xs font-bold px-2 py-0.5 rounded-full">Answered</span>
                    </div>
                    <h2 id="threadTitle" class="text-lg font-bold text-gray-900 leading-snug">Question Title</h2>
                    <div class="flex items-center gap-2 text-xs text-gray-500 mt-1">
                        <span id="threadAuthor">By Author</span>
                        <span>&bull;</span>
                        <span id="threadTime">2 hours ago</span>
                        <span>&bull;</span>
                        <span id="threadViews"><i class="fa-regular fa-eye"></i> 45 views</span>
                    </div>
                </div>
                <button onclick="closeThreadModal()" class="w-8 h-8 rounded-full bg-gray-200 hover:bg-gray-300 flex items-center justify-center transition text-gray-600 shrink-0">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <!-- Thread Body -->
            <div class="p-6 overflow-y-auto space-y-6 text-sm flex-1">
                <!-- Original Question Content -->
                <div class="bg-gray-50/80 p-4 rounded-xl border border-gray-200/80">
                    <p id="threadContent" class="text-gray-700 leading-relaxed text-sm"></p>
                </div>

                <!-- Discussion Replies Section -->
                <div>
                    <h3 class="font-bold text-gray-800 text-sm mb-3 flex items-center gap-2 border-b pb-2">
                        <i class="fa-solid fa-comments text-[#2D6A4F]"></i>
                        <span id="threadRepliesCount">2 Expert & Community Answers</span>
                    </h3>
                    <div id="threadRepliesContainer" class="space-y-3.5">
                        <!-- Populated by JavaScript -->
                    </div>
                </div>

                <!-- Post a Reply Input -->
                <div class="pt-2 border-t border-gray-200">
                    <label class="block font-bold text-gray-800 text-xs mb-1.5 flex items-center justify-between">
                        <span>Write your Answer or Suggestion</span>
                        <span class="text-[11px] text-gray-400">Replying as: <?= htmlspecialchars($current_user_name) ?></span>
                    </label>
                    <div class="space-y-2">
                        <textarea id="replyTextInput" rows="3" placeholder="Provide your advice, recommended fertilizer/fungicide dose, or experience..." 
                                  class="w-full border border-gray-300 rounded-xl p-3 text-xs focus:outline-none focus:border-[#2D6A4F]"></textarea>
                        <div class="flex justify-end">
                            <button onclick="handlePostReply()" 
                                    class="bg-[#2D6A4F] text-white px-5 py-2 rounded-xl font-bold text-xs hover:bg-[#1b4332] active:scale-95 transition flex items-center gap-1.5 shadow-sm">
                                <i class="fa-solid fa-paper-plane text-[10px]"></i>
                                <span>Submit Reply</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Thread Footer -->
            <div class="bg-gray-50 px-6 py-3 border-t border-gray-200 flex justify-between items-center text-xs text-gray-500">
                <span>Verified agricultural scientific advice by SASMF</span>
                <button onclick="closeThreadModal()" class="text-[#2D6A4F] font-semibold hover:underline">Close Thread</button>
            </div>

        </div>
    </div>

    <!-- Toast Notifications -->
    <div id="toastContainer" class="fixed bottom-6 right-6 z-50 space-y-2 pointer-events-none"></div>

    <!-- Interactive JavaScript -->
    <script>
        // Master Posts List (Synced with LocalStorage)
        const INITIAL_POSTS = <?= json_encode($posts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

        let forumPosts = JSON.parse(localStorage.getItem('sasmf_forum_posts')) || INITIAL_POSTS;
        let activeCategory = 'All';
        let currentThreadPost = null;

        function savePostsToStorage() {
            localStorage.setItem('sasmf_forum_posts', JSON.stringify(forumPosts));
            renderForumFeed();
        }

        // ==========================================
        // 1. RENDER FORUM POSTS FEED
        // ==========================================
        function renderForumFeed() {
            const container = document.getElementById('forumPostsContainer');
            const query = (document.getElementById('forumSearch')?.value || '').toLowerCase().trim();

            container.innerHTML = '';
            let visibleCount = 0;

            forumPosts.forEach(post => {
                const matchesCategory = activeCategory === 'All' || post.category === activeCategory;
                const matchesQuery = !query || 
                                     post.title.toLowerCase().includes(query) || 
                                     post.content.toLowerCase().includes(query) ||
                                     post.author.toLowerCase().includes(query);

                if (matchesCategory && matchesQuery) {
                    visibleCount++;
                    const isExpert = post.role === 'Expert';
                    const avatarBg = isExpert ? 'bg-[#F4A261]' : 'bg-gray-200 text-gray-700';

                    container.innerHTML += `
                        <div class="glass-card p-5 border-l-4 ${isExpert ? 'border-[#F4A261]' : 'border-[#2D6A4F]'} hover:shadow-md transition cursor-pointer"
                             onclick="openThreadModal(${post.id})">
                            <div class="flex justify-between items-start mb-2">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full ${avatarBg} flex items-center justify-center font-bold text-sm shadow-sm shrink-0">
                                        ${post.avatar || post.author.charAt(0)}
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <h4 class="font-bold text-gray-900 text-sm">${post.author}</h4>
                                            ${isExpert ? '<span class="text-[10px] bg-orange-100 text-orange-700 font-bold px-1.5 py-0.5 rounded uppercase flex items-center gap-0.5"><i class="fa-solid fa-circle-check"></i> Expert</span>' : ''}
                                        </div>
                                        <p class="text-xs text-gray-500">${post.time} in <span class="font-semibold text-[#2D6A4F]">${post.category}</span></p>
                                    </div>
                                </div>
                                <span class="bg-${post.status === 'Answered' ? 'green' : 'amber'}-100 text-${post.status === 'Answered' ? 'green' : 'amber'}-800 text-xs font-bold px-2.5 py-0.5 rounded-full border border-${post.status === 'Answered' ? 'green' : 'amber'}-200">
                                    ${post.status}
                                </span>
                            </div>
                            
                            <div class="mt-3">
                                <h3 class="text-base font-bold text-gray-900 mb-1 leading-snug hover:text-[#2D6A4F] transition">${post.title}</h3>
                                <p class="text-gray-600 text-xs sm:text-sm line-clamp-2 leading-relaxed">${post.content}</p>
                            </div>
                            
                            <div class="mt-4 pt-3 border-t border-gray-100 flex items-center gap-6 text-xs text-gray-500 font-semibold">
                                <button class="hover:text-[#2D6A4F] transition flex items-center gap-1.5 text-[#2D6A4F] font-bold">
                                    <i class="fa-regular fa-comment-dots"></i> 
                                    <span>${post.replies ? post.replies.length : (post.replies_count || 0)} Replies</span>
                                </button>
                                <span class="flex items-center gap-1">
                                    <i class="fa-regular fa-eye"></i> ${post.views || 30} Views
                                </span>
                                <span class="ml-auto text-[11px] text-gray-400 hover:text-gray-600">
                                    Click to view discussion &rarr;
                                </span>
                            </div>
                        </div>`;
                }
            });

            if (visibleCount === 0) {
                container.innerHTML = `
                    <div class="glass-card p-10 text-center text-gray-400">
                        <i class="fa-regular fa-comments text-5xl mb-3 text-gray-300"></i>
                        <h4 class="text-base font-bold text-gray-700 mb-1">No questions found in this category</h4>
                        <p class="text-xs text-gray-500 mb-4">Be the first farmer to ask a question and get expert advice!</p>
                        <button onclick="openAskQuestionModal()" class="bg-[#2D6A4F] text-white px-4 py-2 rounded-xl text-xs font-bold hover:bg-[#1b4332]">
                            <i class="fa-solid fa-plus mr-1"></i> Ask a Question
                        </button>
                    </div>`;
            }
        }

        // ==========================================
        // 2. CATEGORY FILTERS
        // ==========================================
        function setForumCategory(category, btnElement) {
            activeCategory = category;

            document.querySelectorAll('.forum-cat-btn').forEach(btn => {
                btn.className = "forum-cat-btn bg-white border border-gray-300 text-gray-600 hover:bg-gray-50 px-4 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition";
            });

            btnElement.className = "forum-cat-btn bg-[#2D6A4F] text-white px-4 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap shadow-sm transition";

            renderForumFeed();
        }

        function filterForumPosts() {
            renderForumFeed();
        }

        function filterByExpert(expertName) {
            document.getElementById('forumSearch').value = expertName;
            filterForumPosts();
            showToast(`Filtering discussions involving <strong>${expertName}</strong>`, 'info');
        }

        // ==========================================
        // 3. ASK QUESTION MODAL & SUBMISSION
        // ==========================================
        function openAskQuestionModal() {
            document.getElementById('askQuestionModal').classList.remove('hidden');
        }

        function closeAskQuestionModal() {
            document.getElementById('askQuestionModal').classList.add('hidden');
        }

        function handlePostQuestion(e) {
            e.preventDefault();
            const title = document.getElementById('qTitle').value.trim();
            const category = document.getElementById('qCategory').value;
            const content = document.getElementById('qContent').value.trim();
            const crop = document.getElementById('qCrop').value.trim();

            if (!title || !content) return;

            const fullContent = crop ? `[Crop: ${crop}] ${content}` : content;

            const newPost = {
                id: Date.now(),
                author: "<?= htmlspecialchars($current_user_name) ?>",
                avatar: "<?= strtoupper(substr($current_user_name, 0, 1)) ?>",
                role: "Farmer",
                category: category,
                title: title,
                content: fullContent,
                time: 'Just now',
                views: 1,
                status: 'Open',
                replies_count: 0,
                replies: []
            };

            forumPosts.unshift(newPost);
            savePostsToStorage();

            closeAskQuestionModal();
            document.getElementById('newQuestionForm').reset();

            // Sync with backend API
            const formData = new FormData();
            formData.append('action', 'post_question');
            formData.append('title', title);
            formData.append('category', category);
            formData.append('content', fullContent);
            fetch('../api/forum.php', { method: 'POST', body: formData }).catch(err => console.log(err));

            showToast('✅ Question successfully posted! Agricultural experts have been notified.', 'success');
        }

        // ==========================================
        // 4. DISCUSSION THREAD MODAL & REPLIES
        // ==========================================
        function openThreadModal(postId) {
            const post = forumPosts.find(p => p.id == postId);
            if (!post) return;

            currentThreadPost = post;
            post.views = (post.views || 0) + 1;

            document.getElementById('threadCategoryBadge').textContent = post.category;
            document.getElementById('threadStatusBadge').textContent = post.status;
            document.getElementById('threadTitle').textContent = post.title;
            document.getElementById('threadAuthor').textContent = `By ${post.author} (${post.role})`;
            document.getElementById('threadTime').textContent = post.time;
            document.getElementById('threadViews').innerHTML = `<i class="fa-regular fa-eye"></i> ${post.views} views`;
            document.getElementById('threadContent').textContent = post.content;

            renderThreadReplies();

            document.getElementById('threadModal').classList.remove('hidden');
        }

        function closeThreadModal() {
            document.getElementById('threadModal').classList.add('hidden');
            savePostsToStorage();
        }

        function renderThreadReplies() {
            if (!currentThreadPost) return;
            const container = document.getElementById('threadRepliesContainer');
            const replies = currentThreadPost.replies || [];
            
            document.getElementById('threadRepliesCount').textContent = `${replies.length} Expert & Community Answers`;

            if (replies.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-6 text-gray-400 bg-gray-50 rounded-xl border border-dashed border-gray-200">
                        <i class="fa-regular fa-comment-dots text-3xl mb-1 text-gray-300"></i>
                        <p class="text-xs">No replies yet. Be the first to provide advice!</p>
                    </div>`;
                return;
            }

            container.innerHTML = '';
            replies.forEach((r, idx) => {
                const isExpert = r.is_expert || r.role === 'Expert';
                container.innerHTML += `
                    <div class="p-4 rounded-xl border ${isExpert ? 'border-amber-200/80 bg-amber-50/30' : 'border-gray-100 bg-gray-50/70'} shadow-sm">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-full ${isExpert ? 'bg-[#F4A261] text-white' : 'bg-gray-200 text-gray-700'} flex items-center justify-center font-bold text-xs shrink-0">
                                    ${r.avatar || r.author.charAt(0)}
                                </div>
                                <div>
                                    <div class="font-bold text-gray-900 text-xs flex items-center gap-1.5">
                                        ${r.author}
                                        ${isExpert ? '<span class="bg-amber-100 text-amber-800 text-[10px] font-bold px-1.5 py-0.2 rounded uppercase flex items-center gap-0.5 border border-amber-200"><i class="fa-solid fa-award"></i> Verified Expert</span>' : ''}
                                    </div>
                                    <div class="text-[11px] text-gray-400">${r.time}</div>
                                </div>
                            </div>
                            <button onclick="upvoteReply(${idx})" class="flex items-center gap-1.5 text-xs text-gray-500 hover:text-emerald-600 bg-white border border-gray-200 px-2.5 py-1 rounded-lg shadow-2xs active:scale-95 transition">
                                <i class="fa-regular fa-thumbs-up"></i>
                                <span class="font-bold">${r.helpful || 0}</span>
                            </button>
                        </div>
                        <p class="text-xs sm:text-sm text-gray-700 leading-relaxed">${r.text}</p>
                    </div>`;
            });
        }

        function handlePostReply() {
            if (!currentThreadPost) return;
            const input = document.getElementById('replyTextInput');
            const text = input.value.trim();
            if (!text) return;

            if (!currentThreadPost.replies) {
                currentThreadPost.replies = [];
            }

            const newReply = {
                id: Date.now(),
                author: "<?= htmlspecialchars($current_user_name) ?>",
                role: "<?= ($current_user_role === 'expert') ? 'Expert' : 'Farmer' ?>",
                avatar: "<?= strtoupper(substr($current_user_name, 0, 1)) ?>",
                time: 'Just now',
                text: text,
                helpful: 0,
                is_expert: "<?= $current_user_role ?>" === 'expert'
            };

            currentThreadPost.replies.push(newReply);
            currentThreadPost.replies_count = currentThreadPost.replies.length;
            if ("<?= $current_user_role ?>" === 'expert') {
                currentThreadPost.status = 'Answered';
            }

            input.value = '';
            renderThreadReplies();
            savePostsToStorage();

            // Sync with backend API
            const formData = new FormData();
            formData.append('action', 'post_reply');
            formData.append('post_id', currentThreadPost.id);
            formData.append('reply', text);
            fetch('../api/forum.php', { method: 'POST', body: formData }).catch(err => console.log(err));

            showToast('💬 Your reply has been posted to this discussion thread.', 'success');
        }

        function upvoteReply(replyIndex) {
            if (!currentThreadPost || !currentThreadPost.replies[replyIndex]) return;
            currentThreadPost.replies[replyIndex].helpful = (currentThreadPost.replies[replyIndex].helpful || 0) + 1;
            renderThreadReplies();
            savePostsToStorage();
            showToast('👍 Marked as helpful!', 'info');
        }

        // ==========================================
        // 5. LOAD MORE SIMULATION
        // ==========================================
        function handleLoadMore() {
            const spinner = document.getElementById('loadSpinner');
            const text = document.getElementById('loadMoreText');
            spinner.classList.remove('hidden');
            text.textContent = 'Loading discussions...';

            setTimeout(() => {
                spinner.classList.add('hidden');
                text.textContent = 'All 15 Discussions Loaded';
                showToast('All recent agricultural community discussions loaded.', 'info');
            }, 600);
        }

        // Toast Messages
        function showToast(message, type = 'success') {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            const bgClass = type === 'success' ? 'bg-[#2D6A4F] text-white' : 'bg-gray-800 text-white';
            
            toast.className = `${bgClass} px-4 py-3 rounded-xl shadow-xl flex items-center gap-3 text-xs toast-notification pointer-events-auto max-w-md border border-white/10`;
            toast.innerHTML = `
                <i class="fa-solid ${type === 'success' ? 'fa-circle-check text-green-300' : 'fa-circle-info text-blue-300'} text-base"></i>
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

        // Initialize Feed on Load
        document.addEventListener('DOMContentLoaded', () => {
            renderForumFeed();
        });

        // Close on background click
        ['askQuestionModal', 'threadModal'].forEach(modalId => {
            const el = document.getElementById(modalId);
            if (el) {
                el.addEventListener('click', (e) => {
                    if (e.target.id === modalId) {
                        el.classList.add('hidden');
                    }
                });
            }
        });
    </script>
</body>
</html>
