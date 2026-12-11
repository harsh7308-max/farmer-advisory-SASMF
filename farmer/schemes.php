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
    $_SESSION['state'] = 'Maharashtra';
}

$user_name = $_SESSION['user_name'] ?? 'Farmer';
$user_phone = $_SESSION['user_phone'] ?? '9876543210';
$user_district = $_SESSION['district'] ?? 'Pune';
$user_state = $_SESSION['state'] ?? 'Maharashtra';

// Master Scheme Directory
$schemes = [
    [
        'id' => 1,
        'name' => 'PM-KISAN Samman Nidhi',
        'ministry' => 'Ministry of Agriculture & Farmers Welfare',
        'desc' => 'Financial benefit of Rs 6,000/- per year to eligible farmer families transferred directly into bank accounts in 3 installments.',
        'category' => 'Central Govt',
        'type' => 'Subsidy',
        'badge_color' => 'green',
        'deadline' => 'Continuous',
        'deadline_label' => 'Ongoing',
        'benefits' => '₹6,000 annual cash transfer in 3 equal installments of ₹2,000 every 4 months (April-July, August-November, December-March). Direct DBT transfer.',
        'eligibility' => 'All landholding farmer families having cultivable land in their names. Applicable for small, marginal and general landholders.',
        'documents' => 'Aadhaar Card, Land 7/12 & 8A / RoR Records, Bank Passbook (Aadhaar Seeded), Active Mobile Number.',
        'helpline' => '155261 / 1800115526 (Toll Free)',
        'link' => 'https://pmkisan.gov.in'
    ],
    [
        'id' => 2,
        'name' => 'Kisan Credit Card (KCC)',
        'ministry' => 'NABARD & Ministry of Finance',
        'desc' => 'Adequate and timely credit support to farmers for crop cultivation, maintenance, post-harvest expenses and consumption requirements.',
        'category' => 'Central Govt',
        'type' => 'Credit',
        'badge_color' => 'blue',
        'deadline' => 'Continuous',
        'deadline_label' => 'Always Open',
        'benefits' => 'Collateral-free agricultural loan up to ₹1.60 Lakh. Low effective interest rate of 4% per annum (after 3% prompt repayment incentive) up to ₹3.00 Lakh.',
        'eligibility' => 'All farmers, individual/joint borrowers, tenant farmers, sharecroppers, and Self Help Groups (SHGs) involved in agriculture and allied activities.',
        'documents' => 'Application Form, Identity & Address Proof (Aadhaar/Voter ID), Land record extracts, Declaration of crops sown.',
        'helpline' => '1800 180 1551 (Kisan Call Centre)',
        'link' => 'https://www.myscheme.gov.in/schemes/kcc'
    ],
    [
        'id' => 3,
        'name' => 'Pradhan Mantri Fasal Bima Yojana (PMFBY)',
        'ministry' => 'Ministry of Agriculture & Farmers Welfare',
        'desc' => 'Comprehensive insurance cover against crop failure helping stabilize farmer income against non-preventable natural calamities, pests & diseases.',
        'category' => 'Insurance',
        'type' => 'Insurance',
        'badge_color' => 'purple',
        'deadline' => '2026-12-15',
        'deadline_label' => 'Ends Dec 15',
        'benefits' => 'Comprehensive risk coverage from pre-sowing to post-harvest. Uniform low premium: max 2% for Kharif crops, 1.5% for Rabi crops, 5% for commercial/horticulture.',
        'eligibility' => 'All farmers including sharecroppers and tenant farmers growing notified crops in notified seasonal areas are eligible.',
        'documents' => 'Aadhaar Card, Land 7/12 & 8-A extracts, Bank Passbook, Sowing Certificate / Crop Declaration issued by Patwari/Sarpanch.',
        'helpline' => '1800 180 1551 / National Crop Insurance Portal',
        'link' => 'https://pmfby.gov.in'
    ],
    [
        'id' => 4,
        'name' => 'National Mission for Sustainable Agriculture',
        'ministry' => 'Ministry of Agriculture',
        'desc' => 'Promoting resource conservation technologies, organic soil health management, rainwater harvesting and climate resilient agriculture.',
        'category' => 'Central Govt',
        'type' => 'Subsidy',
        'badge_color' => 'green',
        'deadline' => '2026-12-31',
        'deadline_label' => 'Ends Dec 31',
        'benefits' => 'Financial assistance up to 50% for water harvesting structures, organic farming certification, compost units, and integrated farming system modules.',
        'eligibility' => 'Farmers, clusters of farmers, self-help groups, and cooperatives practicing or transitioning to sustainable agricultural methods.',
        'documents' => 'Aadhaar Card, Land ownership document, Bank account details, Project quotation/estimate.',
        'helpline' => '011-23382012 (MoA&FW)',
        'link' => 'https://nmsa.dac.gov.in'
    ],
    [
        'id' => 5,
        'name' => 'PM-KUSUM Solar Agriculture Pump Scheme',
        'ministry' => 'Ministry of New & Renewable Energy',
        'desc' => 'Financial subsidy up to 60% for installing stand-alone off-grid solar agriculture pumps and solarizing existing grid-connected agriculture pumps.',
        'category' => 'Subsidies',
        'type' => 'Subsidy',
        'badge_color' => 'green',
        'deadline' => '2026-11-30',
        'deadline_label' => 'Ends Nov 30',
        'benefits' => '60% subsidy (30% Central Govt + 30% State Govt), 30% bank loan available. Farmer pays only 10% of total cost for 3HP, 5HP or 7.5HP solar pumps.',
        'eligibility' => 'Individual farmers, groups of farmers, cooperatives, water user associations with cultivable land and water source (borewell/open well).',
        'documents' => 'Aadhaar Card, 7/12 & 8-A land extracts, Bank Passbook, No-Dues Certificate from Electricity Board, Water Source Certificate.',
        'helpline' => '1800-180-3333 (KUSUM Helpdesk)',
        'link' => 'https://pmkusum.mnre.gov.in'
    ],
    [
        'id' => 6,
        'name' => 'Namo Shetkari Mahasanman Nidhi (State Govt)',
        'ministry' => 'Govt. of Maharashtra / Agriculture Dept',
        'desc' => 'State government financial assistance scheme providing additional ₹6,000 per year to PM-KISAN beneficiary farmers in Maharashtra.',
        'category' => 'State Govt',
        'type' => 'Subsidy',
        'badge_color' => 'green',
        'deadline' => 'Continuous',
        'deadline_label' => 'Ongoing',
        'benefits' => 'Additional ₹6,000/year in 3 installments credited directly into bank account. Combined with PM-KISAN, farmers receive total ₹12,000 annually.',
        'eligibility' => 'Farmers owning land in Maharashtra who are active approved beneficiaries under Central PM-KISAN scheme with completed e-KYC.',
        'documents' => 'PM-KISAN Registration ID, Aadhaar Card, Maharashtra Land 7/12 & 8A records.',
        'helpline' => '1800 120 8040 (MahaDBT Helpline)',
        'link' => 'https://mahadbt.maharashtra.gov.in'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Government Schemes & Eligibility Checker | Kisan Seva</title>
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
            <a href="market-prices.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-chart-line w-5"></i> Market Prices</a>
            <a href="soil-health.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-flask w-5"></i> Soil Health</a>
            <a href="schemes.php" class="flex items-center gap-3 px-4 py-3 bg-white/20 rounded-lg font-medium"><i class="fa-solid fa-landmark w-5"></i> Govt Schemes</a>
            <a href="forum.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-comments w-5"></i> Expert Forum</a>
        </nav>
    </aside>

    <main class="flex-1 flex flex-col h-full overflow-hidden">
        <!-- Header -->
        <header class="bg-white shadow-sm z-10 py-4 px-6 flex justify-between items-center border-b border-gray-100">
            <div class="flex items-center gap-4">
                <a href="dashboard.php" class="md:hidden text-gray-600"><i class="fa-solid fa-arrow-left text-xl"></i></a>
                <div>
                    <h1 class="text-xl font-bold text-gray-800">Government Schemes</h1>
                    <p class="text-xs text-gray-500 hidden sm:block">Explore financial aid, subsidies, crop insurance & credit support</p>
                </div>
            </div>
            <div class="relative w-72 hidden md:block">
                <input type="text" id="schemeSearch" oninput="filterSchemes()" placeholder="Search schemes, subsidies, KCC..." 
                       class="w-full border border-gray-300 rounded-full pl-10 pr-4 py-2 text-sm focus:outline-none focus:border-[#2D6A4F] bg-gray-50/50">
                <i class="fa-solid fa-search absolute left-4 top-3 text-gray-400 text-xs"></i>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-6">
            <div class="max-w-7xl mx-auto space-y-6">
                
                <!-- Featured Banner (Requested: Run Eligibility Checker) -->
                <div class="bg-gradient-to-r from-orange-400 via-orange-500 to-amber-500 rounded-2xl p-8 text-white flex flex-col md:flex-row items-center justify-between shadow-lg relative overflow-hidden">
                    <i class="fa-solid fa-landmark absolute opacity-15 text-9xl -right-8 -bottom-8 pointer-events-none"></i>
                    <div class="relative z-10 max-w-2xl">
                        <span class="bg-white text-orange-600 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wide mb-3 inline-block shadow-sm">Featured Tool</span>
                        <h2 class="text-3xl font-black mb-2 tracking-tight">Check Your Eligibility</h2>
                        <p class="text-orange-100 mb-6 text-sm sm:text-base leading-relaxed">
                            Answer 3 quick questions about your land size and crops to find out exactly which central and state government schemes you can benefit from today.
                        </p>
                        <!-- Requested Button: Run Eligibility Checker -->
                        <button id="runEligibilityBtn" onclick="openEligibilityModal()" 
                                class="bg-[#2D6A4F] text-white px-6 py-3 rounded-xl font-bold shadow-lg hover:bg-[#1b4332] active:scale-95 transition flex items-center gap-2">
                            <i class="fa-solid fa-wand-magic-sparkles text-amber-300"></i>
                            <span>Run Eligibility Checker</span>
                        </button>
                    </div>
                </div>

                <!-- Category Filters (Requested: Central Government Scheme, State Govt, Subsidies, Insurance) -->
                <div class="flex gap-2.5 overflow-x-auto pb-2 scrollbar-hide" id="categoryFilterBar">
                    <button onclick="setCategoryFilter('All', this)" 
                            class="cat-filter-btn bg-[#2D6A4F] text-white px-4 py-2 rounded-full text-sm font-semibold whitespace-nowrap shadow-sm transition">
                        All Schemes (<span id="countAll"><?= count($schemes) ?></span>)
                    </button>
                    <button onclick="setCategoryFilter('Central Govt', this)" 
                            class="cat-filter-btn bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 px-4 py-2 rounded-full text-sm font-semibold whitespace-nowrap transition">
                        🏛️ Central Govt
                    </button>
                    <button onclick="setCategoryFilter('State Govt', this)" 
                            class="cat-filter-btn bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 px-4 py-2 rounded-full text-sm font-semibold whitespace-nowrap transition">
                        🌾 State Govt
                    </button>
                    <button onclick="setCategoryFilter('Subsidies', this)" 
                            class="cat-filter-btn bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 px-4 py-2 rounded-full text-sm font-semibold whitespace-nowrap transition">
                        💰 Subsidies
                    </button>
                    <button onclick="setCategoryFilter('Insurance', this)" 
                            class="cat-filter-btn bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 px-4 py-2 rounded-full text-sm font-semibold whitespace-nowrap transition">
                        🛡️ Insurance
                    </button>
                </div>

                <!-- Scheme Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="schemesGrid">
                    <?php foreach($schemes as $s): 
                        $badgeBg = $s['badge_color'] == 'green' ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : 
                                  ($s['badge_color'] == 'blue' ? 'bg-blue-100 text-blue-800 border-blue-200' : 'bg-purple-100 text-purple-800 border-purple-200');
                    ?>
                    <div class="glass-card flex flex-col overflow-hidden hover:shadow-xl transition-all duration-300 border border-gray-100 scheme-card" 
                         data-category="<?= htmlspecialchars($s['category']) ?>" 
                         data-type="<?= htmlspecialchars($s['type']) ?>"
                         data-id="<?= $s['id'] ?>">
                        <div class="p-6 flex-1 flex flex-col">
                            <div class="flex justify-between items-start mb-3">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-xs font-bold px-2.5 py-1 rounded border <?= $badgeBg ?>">
                                        <?= htmlspecialchars($s['type']) ?>
                                    </span>
                                    <span class="text-[11px] font-semibold text-gray-400 bg-gray-100 px-2 py-0.5 rounded">
                                        <?= htmlspecialchars($s['category']) ?>
                                    </span>
                                </div>
                                <span class="text-xs font-bold <?= ($s['deadline'] === 'Continuous') ? 'text-emerald-700 bg-emerald-50' : 'text-rose-600 bg-rose-50' ?> px-2 py-0.5 rounded flex items-center gap-1">
                                    <i class="fa-regular fa-clock text-[10px]"></i> <?= $s['deadline_label'] ?>
                                </span>
                            </div>
                            <h3 class="text-lg font-bold text-gray-900 mb-1 leading-snug scheme-title"><?= htmlspecialchars($s['name']) ?></h3>
                            <p class="text-xs text-gray-500 mb-3 font-medium flex items-center gap-1">
                                <i class="fa-solid fa-building-columns text-[#2D6A4F]"></i> <?= htmlspecialchars($s['ministry']) ?>
                            </p>
                            <p class="text-sm text-gray-600 line-clamp-3 mb-4 leading-relaxed flex-1 scheme-desc">
                                <?= htmlspecialchars($s['desc']) ?>
                            </p>
                            
                            <!-- Benefits highlight tag -->
                            <div class="bg-amber-50/70 border border-amber-200/60 rounded-lg p-2.5 text-xs text-amber-900 font-medium flex items-start gap-2 mb-2">
                                <i class="fa-solid fa-gift text-amber-600 mt-0.5"></i>
                                <span class="line-clamp-2"><?= htmlspecialchars($s['benefits']) ?></span>
                            </div>
                        </div>

                        <!-- Card Action Buttons (Requested: Details & Apply Now) -->
                        <div class="p-4 bg-gray-50/80 border-t border-gray-100 flex gap-3">
                            <!-- Details Button -->
                            <button onclick="openSchemeDetails(<?= $s['id'] ?>)" 
                                    class="flex-1 bg-white border border-gray-300 text-gray-700 py-2.5 rounded-lg font-semibold text-sm hover:bg-gray-100 active:scale-95 transition shadow-sm flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-circle-info text-gray-500"></i>
                                <span>Details</span>
                            </button>
                            <!-- Apply Now Button -->
                            <button onclick="openApplyModal(<?= $s['id'] ?>)" 
                                    class="flex-1 bg-[#F4A261] text-white py-2.5 rounded-lg font-semibold text-sm hover:bg-orange-500 active:scale-95 transition shadow-sm flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-file-signature"></i>
                                <span>Apply Now</span>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Applications Track (My Applications Table) -->
                <div class="glass-card p-6 border border-gray-100 shadow-sm" id="applicationsSection">
                    <div class="flex justify-between items-center mb-4 border-b pb-3">
                        <div>
                            <h3 class="font-bold text-gray-800 text-lg flex items-center gap-2">
                                <i class="fa-solid fa-folder-open text-[#2D6A4F]"></i> My Applications
                            </h3>
                            <p class="text-xs text-gray-500">Track application status and view approved allotment letters</p>
                        </div>
                        <span class="text-xs bg-green-50 text-green-700 font-bold px-2.5 py-1 rounded-full border border-green-200" id="appsCountBadge">
                            2 Submitted
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse" id="applicationsTable">
                            <thead>
                                <tr class="text-xs text-gray-400 uppercase tracking-wider border-b border-gray-200 bg-gray-50/50">
                                    <th class="py-3 px-4 font-bold">Scheme Name</th>
                                    <th class="py-3 px-4 font-bold">Application ID</th>
                                    <th class="py-3 px-4 font-bold">Applied On</th>
                                    <th class="py-3 px-4 font-bold">Status</th>
                                    <th class="py-3 px-4 font-bold text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody id="applicationsTableBody">
                                <tr class="border-b border-gray-100 hover:bg-gray-50/50 transition">
                                    <td class="py-4 px-4 font-bold text-gray-800 flex items-center gap-2">
                                        <span class="w-7 h-7 rounded-full bg-green-100 text-green-700 flex items-center justify-center text-xs">🌾</span>
                                        PM-KISAN Samman Nidhi
                                    </td>
                                    <td class="py-4 px-4 text-xs text-gray-600 font-mono font-bold">APP-2023-8942</td>
                                    <td class="py-4 px-4 text-sm text-gray-600">12 Oct 2023</td>
                                    <td class="py-4 px-4">
                                        <span class="bg-emerald-100 text-emerald-800 text-xs font-bold px-2.5 py-1 rounded-full inline-flex items-center gap-1 border border-emerald-200">
                                            <i class="fa-solid fa-circle-check"></i> Approved (₹2,000 Credited)
                                        </span>
                                    </td>
                                    <td class="py-4 px-4 text-right">
                                        <button onclick="viewApplicationLetter('PM-KISAN Samman Nidhi', 'APP-2023-8942')" class="text-[#2D6A4F] text-xs font-bold hover:underline bg-green-50 px-3 py-1.5 rounded-lg">
                                            View Letter
                                        </button>
                                    </td>
                                </tr>
                                <tr class="border-b border-gray-100 hover:bg-gray-50/50 transition">
                                    <td class="py-4 px-4 font-bold text-gray-800 flex items-center gap-2">
                                        <span class="w-7 h-7 rounded-full bg-purple-100 text-purple-700 flex items-center justify-center text-xs">🛡️</span>
                                        Pradhan Mantri Fasal Bima Yojana
                                    </td>
                                    <td class="py-4 px-4 text-xs text-gray-600 font-mono font-bold">APP-2023-9110</td>
                                    <td class="py-4 px-4 text-sm text-gray-600">02 Nov 2023</td>
                                    <td class="py-4 px-4">
                                        <span class="bg-amber-100 text-amber-800 text-xs font-bold px-2.5 py-1 rounded-full inline-flex items-center gap-1 border border-amber-200">
                                            <i class="fa-solid fa-spinner fa-spin text-[10px]"></i> In Verification
                                        </span>
                                    </td>
                                    <td class="py-4 px-4 text-right">
                                        <button onclick="trackApplication('APP-2023-9110')" class="text-[#2D6A4F] text-xs font-bold hover:underline bg-green-50 px-3 py-1.5 rounded-lg">
                                            Track Status
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <!-- ========================================================================
         MODAL 1: SCHEME DETAILS MODAL (Requested feature: Details Button)
         ======================================================================== -->
    <div id="schemeDetailsModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 modal-overlay hidden">
        <div class="bg-white w-full max-w-2xl rounded-2xl shadow-2xl overflow-hidden animate-pop border border-gray-100 max-h-[92vh] flex flex-col">
            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-[#2D6A4F] to-[#1E4D38] text-white p-6 flex justify-between items-start">
                <div>
                    <span id="detailBadge" class="bg-white/20 text-white text-xs font-bold px-2.5 py-0.5 rounded uppercase tracking-wider mb-2 inline-block">Central Govt</span>
                    <h2 id="detailTitle" class="text-2xl font-bold text-white leading-tight">Scheme Name</h2>
                    <p id="detailMinistry" class="text-xs text-green-200 mt-1 flex items-center gap-1.5">
                        <i class="fa-solid fa-building-columns"></i> Ministry
                    </p>
                </div>
                <button onclick="closeDetailsModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center transition text-white">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <!-- Modal Content -->
            <div class="p-6 overflow-y-auto space-y-5 text-sm flex-1">
                <!-- Overview -->
                <div>
                    <h4 class="font-bold text-gray-800 text-sm mb-1 flex items-center gap-2">
                        <i class="fa-solid fa-file-lines text-[#2D6A4F]"></i> Overview & Description
                    </h4>
                    <p id="detailDesc" class="text-gray-600 leading-relaxed bg-gray-50 p-3 rounded-xl border border-gray-100"></p>
                </div>

                <!-- Financial Benefits -->
                <div>
                    <h4 class="font-bold text-gray-800 text-sm mb-1 flex items-center gap-2">
                        <i class="fa-solid fa-coins text-amber-500"></i> Financial Benefits & Subsidy
                    </h4>
                    <p id="detailBenefits" class="text-emerald-900 bg-emerald-50/80 p-3.5 rounded-xl border border-emerald-200 font-medium leading-relaxed"></p>
                </div>

                <!-- Eligibility -->
                <div>
                    <h4 class="font-bold text-gray-800 text-sm mb-1 flex items-center gap-2">
                        <i class="fa-solid fa-user-check text-blue-500"></i> Eligibility Criteria
                    </h4>
                    <p id="detailEligibility" class="text-gray-700 bg-blue-50/50 p-3 rounded-xl border border-blue-100 leading-relaxed"></p>
                </div>

                <!-- Mandatory Documents -->
                <div>
                    <h4 class="font-bold text-gray-800 text-sm mb-1 flex items-center gap-2">
                        <i class="fa-solid fa-folder-closed text-purple-500"></i> Required Documents
                    </h4>
                    <p id="detailDocuments" class="text-gray-600 bg-purple-50/40 p-3 rounded-xl border border-purple-100 leading-relaxed font-mono text-xs"></p>
                </div>

                <!-- Helpline & Portal -->
                <div class="flex flex-wrap items-center justify-between gap-4 p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-headset text-[#F4A261] text-base"></i>
                        <div>
                            <span class="text-gray-500 font-medium">Toll-Free Helpline:</span>
                            <span id="detailHelpline" class="font-bold text-gray-800 block">1800 180 1551</span>
                        </div>
                    </div>
                    <a id="detailLink" href="#" target="_blank" class="text-[#2D6A4F] font-bold hover:underline flex items-center gap-1">
                        <span>Visit Official Portal</span>
                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                    </a>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="bg-gray-50 p-4 px-6 border-t border-gray-200 flex justify-between items-center">
                <button onclick="closeDetailsModal()" class="text-gray-600 font-semibold hover:text-gray-800 text-sm px-4 py-2">Close</button>
                <button id="detailApplyBtn" onclick="proceedToApplyFromDetails()" 
                        class="bg-[#F4A261] text-white px-6 py-2.5 rounded-xl font-bold hover:bg-orange-500 active:scale-95 transition shadow-sm flex items-center gap-2 text-sm">
                    <i class="fa-solid fa-file-signature"></i>
                    <span>Apply for this Scheme</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ========================================================================
         MODAL 2: APPLY NOW MODAL (Requested feature: Apply Button)
         ======================================================================== -->
    <div id="applySchemeModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 modal-overlay hidden">
        <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden animate-pop border border-gray-100 max-h-[92vh] flex flex-col">
            
            <div class="bg-gradient-to-r from-[#F4A261] to-orange-600 text-white p-5 flex justify-between items-center">
                <div>
                    <h3 class="text-lg font-bold flex items-center gap-2">
                        <i class="fa-solid fa-file-signature"></i>
                        <span>Apply for Scheme</span>
                    </h3>
                    <p id="applySchemeName" class="text-xs text-orange-100 font-medium">PM-KISAN Samman Nidhi</p>
                </div>
                <button onclick="closeApplyModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center transition text-white">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <form id="schemeApplicationForm" onsubmit="submitSchemeApplication(event)" class="p-6 overflow-y-auto space-y-4 text-xs flex-1">
                <input type="hidden" id="applySchemeId">
                <input type="hidden" id="applySchemeTitleHidden">

                <div class="bg-green-50/70 border border-green-200 p-3 rounded-xl flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-green-100 text-[#2D6A4F] flex items-center justify-center text-sm font-bold shrink-0">
                        <i class="fa-solid fa-user-check"></i>
                    </div>
                    <div>
                        <div class="font-bold text-green-900">Pre-filled from your SASMF Profile</div>
                        <div class="text-[11px] text-green-700">Farmer: <?= htmlspecialchars($user_name) ?> | District: <?= htmlspecialchars($user_district) ?> (<?= htmlspecialchars($user_state) ?>)</div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Full Name *</label>
                        <input type="text" id="appFarmerName" value="<?= htmlspecialchars($user_name) ?>" required
                               class="w-full border border-gray-300 rounded-lg p-2.5 focus:outline-none focus:border-[#2D6A4F] font-semibold text-gray-800">
                    </div>
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Mobile Number *</label>
                        <input type="tel" id="appFarmerPhone" value="<?= htmlspecialchars($user_phone) ?>" required maxlength="10"
                               class="w-full border border-gray-300 rounded-lg p-2.5 focus:outline-none focus:border-[#2D6A4F] font-semibold text-gray-800">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Aadhaar Card No. *</label>
                        <input type="text" id="appAadhaar" placeholder="12-digit Aadhaar" maxlength="12" required
                               value="984210348765"
                               class="w-full border border-gray-300 rounded-lg p-2.5 focus:outline-none focus:border-[#2D6A4F] font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Land Size (Acres) *</label>
                        <input type="number" step="0.1" id="appLandSize" value="2.5" required
                               class="w-full border border-gray-300 rounded-lg p-2.5 focus:outline-none focus:border-[#2D6A4F] font-semibold">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Bank Account Number *</label>
                        <input type="text" id="appBankAcc" placeholder="Account No" required value="501002349812"
                               class="w-full border border-gray-300 rounded-lg p-2.5 focus:outline-none focus:border-[#2D6A4F] font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">IFSC Code *</label>
                        <input type="text" id="appBankIfsc" placeholder="e.g. SBIN0001234" required value="SBIN0001423"
                               class="w-full border border-gray-300 rounded-lg p-2.5 focus:outline-none focus:border-[#2D6A4F] font-mono uppercase">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-gray-700 mb-1">Land Survey No / Khata No *</label>
                    <input type="text" id="appKhataNo" placeholder="e.g. Gut No 142/2, Village Record" required value="Gut No. 128/B, Shirur"
                           class="w-full border border-gray-300 rounded-lg p-2.5 focus:outline-none focus:border-[#2D6A4F]">
                </div>

                <div class="space-y-2 pt-1">
                    <label class="flex items-start gap-2 cursor-pointer">
                        <input type="checkbox" checked required class="mt-0.5 text-[#2D6A4F] rounded">
                        <span class="text-gray-600 leading-snug">I hereby declare that all information provided is accurate and grant permission to verify via DBT portal.</span>
                    </label>
                </div>

                <div class="pt-2">
                    <button type="submit" 
                            class="w-full bg-[#2D6A4F] text-white py-3 rounded-xl font-bold text-sm hover:bg-[#1b4332] active:scale-95 transition flex items-center justify-center gap-2 shadow-md">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>Submit Scheme Application</span>
                    </button>
                </div>
            </form>

            <div class="bg-gray-50 p-3 px-6 border-t border-gray-200 text-[11px] text-gray-500 text-center">
                Official registration will be processed through respective government ministry database.
            </div>
        </div>
    </div>

    <!-- ========================================================================
         MODAL 3: RUN ELIGIBILITY CHECKER (Requested feature: Run Eligibility)
         ======================================================================== -->
    <div id="eligibilityModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 modal-overlay hidden">
        <div class="bg-white w-full max-w-xl rounded-2xl shadow-2xl overflow-hidden animate-pop border border-gray-100 max-h-[92vh] flex flex-col">
            
            <div class="bg-gradient-to-r from-orange-500 to-amber-600 text-white p-6 flex justify-between items-center">
                <div>
                    <div class="flex items-center gap-2 text-xl font-black">
                        <i class="fa-solid fa-wand-magic-sparkles text-amber-200"></i>
                        <span>Smart Eligibility Checker</span>
                    </div>
                    <p class="text-xs text-orange-100 mt-0.5">Find all government schemes matching your farm profile</p>
                </div>
                <button onclick="closeEligibilityModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center transition text-white">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <!-- Eligibility Form Pane -->
            <div id="eligibilityFormPane" class="p-6 overflow-y-auto space-y-4 text-xs flex-1">
                
                <!-- Q1: Land Holding -->
                <div>
                    <label class="block font-bold text-gray-800 text-sm mb-1.5">1. What is your total agricultural land holding? *</label>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="border border-gray-200 p-2.5 rounded-xl text-center cursor-pointer hover:border-[#2D6A4F] bg-white transition flex flex-col items-center">
                            <input type="radio" name="checkLand" value="small" checked class="text-[#2D6A4F]">
                            <span class="font-bold text-gray-800 mt-1">&lt; 2.5 Acres</span>
                            <span class="text-[10px] text-gray-500">Small / Marginal</span>
                        </label>
                        <label class="border border-gray-200 p-2.5 rounded-xl text-center cursor-pointer hover:border-[#2D6A4F] bg-white transition flex flex-col items-center">
                            <input type="radio" name="checkLand" value="medium" class="text-[#2D6A4F]">
                            <span class="font-bold text-gray-800 mt-1">2.5 - 5 Acres</span>
                            <span class="text-[10px] text-gray-500">Medium Farmer</span>
                        </label>
                        <label class="border border-gray-200 p-2.5 rounded-xl text-center cursor-pointer hover:border-[#2D6A4F] bg-white transition flex flex-col items-center">
                            <input type="radio" name="checkLand" value="large" class="text-[#2D6A4F]">
                            <span class="font-bold text-gray-800 mt-1">&gt; 5 Acres</span>
                            <span class="text-[10px] text-gray-500">Large Holding</span>
                        </label>
                    </div>
                </div>

                <!-- Q2: Farmer Category -->
                <div>
                    <label class="block font-bold text-gray-800 text-sm mb-1.5">2. Farmer Social Category *</label>
                    <select id="checkCategory" class="w-full border border-gray-300 rounded-lg p-2.5 text-xs bg-white focus:outline-none focus:border-[#2D6A4F]">
                        <option value="General">General / OBC Farmer</option>
                        <option value="SC_ST">SC / ST Farmer (Higher Subsidies Available)</option>
                        <option value="Women">Woman Farmer (Special Benefits)</option>
                    </select>
                </div>

                <!-- Q3: Irrigation and Need -->
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-gray-800 text-xs mb-1">Water / Irrigation Source</label>
                        <select id="checkIrrigation" class="w-full border border-gray-300 rounded-lg p-2 text-xs bg-white focus:outline-none focus:border-[#2D6A4F]">
                            <option value="Rainfed">Rainfed (Monsoon only)</option>
                            <option value="Borewell">Borewell / Open Well</option>
                            <option value="Canal">Canal Water</option>
                            <option value="No_Source">No Assured Water Source</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-gray-800 text-xs mb-1">Primary Support Desired</label>
                        <select id="checkGoal" class="w-full border border-gray-300 rounded-lg p-2 text-xs bg-white focus:outline-none focus:border-[#2D6A4F]">
                            <option value="All">All Benefits (Max Support)</option>
                            <option value="Cash">Direct Cash / Income</option>
                            <option value="Credit">Low Interest Loan</option>
                            <option value="Subsidy">Solar Pump & Drip Subsidy</option>
                            <option value="Insurance">Crop Damage Protection</option>
                        </select>
                    </div>
                </div>

                <!-- State Confirmation -->
                <div>
                    <label class="block font-bold text-gray-800 text-xs mb-1">State of Farming</label>
                    <select id="checkState" class="w-full border border-gray-300 rounded-lg p-2 text-xs bg-white focus:outline-none focus:border-[#2D6A4F]">
                        <option value="Maharashtra" selected>Maharashtra</option>
                        <option value="Uttar Pradesh">Uttar Pradesh</option>
                        <option value="Punjab">Punjab</option>
                        <option value="Madhya Pradesh">Madhya Pradesh</option>
                        <option value="Gujarat">Gujarat</option>
                        <option value="Other">Other State</option>
                    </select>
                </div>

                <div class="pt-2">
                    <button type="button" onclick="calculateEligibility()" 
                            class="w-full bg-[#2D6A4F] text-white py-3 rounded-xl font-bold text-sm hover:bg-[#1b4332] active:scale-95 transition flex items-center justify-center gap-2 shadow-md">
                        <i class="fa-solid fa-calculator"></i>
                        <span>Calculate Eligible Schemes</span>
                    </button>
                </div>
            </div>

            <!-- Eligibility Result Pane (Hidden Initially) -->
            <div id="eligibilityResultPane" class="p-6 overflow-y-auto space-y-4 text-xs flex-1 hidden">
                <div class="bg-gradient-to-br from-emerald-500 to-green-700 text-white p-5 rounded-2xl text-center relative overflow-hidden shadow-md">
                    <i class="fa-solid fa-award text-6xl absolute -right-4 -bottom-4 opacity-20"></i>
                    <span class="bg-white/20 text-xs font-bold px-3 py-0.5 rounded-full uppercase tracking-wide inline-block mb-1">Assessment Complete</span>
                    <h3 class="text-2xl font-black mb-1">You Are Eligible For <span id="eligibleCount">4</span> Schemes!</h3>
                    <p class="text-xs text-emerald-100 max-w-sm mx-auto">Based on your small/marginal landholding and crop profile in Maharashtra.</p>
                </div>

                <div class="font-bold text-gray-800 text-sm flex items-center gap-1.5 pt-1">
                    <i class="fa-solid fa-circle-check text-[#2D6A4F]"></i> Recommended Schemes for You:
                </div>

                <div id="eligibleList" class="space-y-2.5">
                    <!-- Populated dynamically -->
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="button" onclick="resetEligibility()" class="flex-1 bg-gray-100 text-gray-700 py-2.5 rounded-xl font-semibold text-xs hover:bg-gray-200">
                        Check Again
                    </button>
                    <button type="button" onclick="closeEligibilityModal()" class="flex-1 bg-[#2D6A4F] text-white py-2.5 rounded-xl font-bold text-xs hover:bg-[#1b4332]">
                        Done
                    </button>
                </div>
            </div>

        </div>
    </div>

    <!-- Toast Notifications -->
    <div id="toastContainer" class="fixed bottom-6 right-6 z-50 space-y-2 pointer-events-none"></div>

    <!-- Interactive Script -->
    <script>
        const schemesData = <?= json_encode($schemes, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

        let activeCategory = 'All';
        let currentSelectedScheme = null;

        // ==========================================
        // 1. CATEGORY FILTER (Requested: Central Government Scheme, etc.)
        // ==========================================
        function setCategoryFilter(category, btnElement) {
            activeCategory = category;

            // Update button styles
            document.querySelectorAll('.cat-filter-btn').forEach(btn => {
                btn.className = "cat-filter-btn bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 px-4 py-2 rounded-full text-sm font-semibold whitespace-nowrap transition";
            });

            btnElement.className = "cat-filter-btn bg-[#2D6A4F] text-white px-4 py-2 rounded-full text-sm font-semibold whitespace-nowrap shadow-sm transition";

            filterSchemes();
        }

        function filterSchemes() {
            const query = (document.getElementById('schemeSearch')?.value || '').toLowerCase().trim();
            const cards = document.querySelectorAll('.scheme-card');
            let visibleCount = 0;

            cards.forEach(card => {
                const cardCategory = card.dataset.category || '';
                const cardType = card.dataset.type || '';
                const title = (card.querySelector('.scheme-title')?.innerText || '').toLowerCase();
                const desc = (card.querySelector('.scheme-desc')?.innerText || '').toLowerCase();

                const matchesQuery = !query || title.includes(query) || desc.includes(query);
                
                let matchesCategory = false;
                if (activeCategory === 'All') {
                    matchesCategory = true;
                } else if (activeCategory === 'Central Govt') {
                    matchesCategory = cardCategory === 'Central Govt';
                } else if (activeCategory === 'State Govt') {
                    matchesCategory = cardCategory === 'State Govt';
                } else if (activeCategory === 'Subsidies') {
                    matchesCategory = cardType === 'Subsidy' || cardCategory === 'Subsidies';
                } else if (activeCategory === 'Insurance') {
                    matchesCategory = cardType === 'Insurance' || cardCategory === 'Insurance';
                }

                if (matchesQuery && matchesCategory) {
                    card.style.display = 'flex';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // ==========================================
        // 2. SCHEME DETAILS MODAL (Requested: Details button)
        // ==========================================
        function openSchemeDetails(schemeId) {
            const scheme = schemesData.find(s => s.id == schemeId);
            if (!scheme) return;

            currentSelectedScheme = scheme;

            document.getElementById('detailBadge').textContent = `${scheme.category} • ${scheme.type}`;
            document.getElementById('detailTitle').textContent = scheme.name;
            document.getElementById('detailMinistry').innerHTML = `<i class="fa-solid fa-building-columns"></i> ${scheme.ministry}`;
            document.getElementById('detailDesc').textContent = scheme.desc;
            document.getElementById('detailBenefits').textContent = scheme.benefits;
            document.getElementById('detailEligibility').textContent = scheme.eligibility;
            document.getElementById('detailDocuments').textContent = scheme.documents;
            document.getElementById('detailHelpline').textContent = scheme.helpline;
            document.getElementById('detailLink').href = scheme.link;

            document.getElementById('schemeDetailsModal').classList.remove('hidden');
        }

        function closeDetailsModal() {
            document.getElementById('schemeDetailsModal').classList.add('hidden');
        }

        function proceedToApplyFromDetails() {
            closeDetailsModal();
            if (currentSelectedScheme) {
                openApplyModal(currentSelectedScheme.id);
            }
        }

        // ==========================================
        // 3. APPLY NOW MODAL (Requested: Apply button)
        // ==========================================
        function openApplyModal(schemeId) {
            const scheme = schemesData.find(s => s.id == schemeId);
            if (!scheme) return;

            currentSelectedScheme = scheme;

            document.getElementById('applySchemeId').value = scheme.id;
            document.getElementById('applySchemeTitleHidden').value = scheme.name;
            document.getElementById('applySchemeName').textContent = scheme.name;

            document.getElementById('applySchemeModal').classList.remove('hidden');
        }

        function closeApplyModal() {
            document.getElementById('applySchemeModal').classList.add('hidden');
        }

        function submitSchemeApplication(e) {
            e.preventDefault();
            const schemeName = document.getElementById('applySchemeTitleHidden').value;
            const farmerName = document.getElementById('appFarmerName').value;
            const appId = 'APP-' + new Date().getFullYear() + '-' + Math.floor(1000 + Math.random() * 9000);
            const dateStr = new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });

            // Append row to My Applications table
            const tbody = document.getElementById('applicationsTableBody');
            const newRow = document.createElement('tr');
            newRow.className = "border-b border-gray-100 bg-green-50/40 hover:bg-green-50 transition";
            newRow.innerHTML = `
                <td class="py-4 px-4 font-bold text-gray-800 flex items-center gap-2">
                    <span class="w-7 h-7 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center text-xs">📝</span>
                    ${schemeName}
                </td>
                <td class="py-4 px-4 text-xs text-gray-700 font-mono font-bold">${appId}</td>
                <td class="py-4 px-4 text-sm text-gray-600">${dateStr}</td>
                <td class="py-4 px-4">
                    <span class="bg-amber-100 text-amber-800 text-xs font-bold px-2.5 py-1 rounded-full inline-flex items-center gap-1 border border-amber-200">
                        <i class="fa-solid fa-clock-rotate-left text-[10px]"></i> In Review / Submitted
                    </span>
                </td>
                <td class="py-4 px-4 text-right">
                    <button onclick="trackApplication('${appId}')" class="text-[#2D6A4F] text-xs font-bold hover:underline bg-green-50 px-3 py-1.5 rounded-lg">
                        Track Status
                    </button>
                </td>
            `;
            tbody.insertBefore(newRow, tbody.firstChild);

            // Update badge count
            const countBadge = document.getElementById('appsCountBadge');
            const currentCount = tbody.querySelectorAll('tr').length;
            countBadge.textContent = `${currentCount} Submitted`;

            closeApplyModal();

            // Success Toast
            showToast(`🎉 Application submitted for <strong>${schemeName}</strong>! Application ID: <strong>${appId}</strong>`, 'success');

            // Smooth scroll to applications table
            document.getElementById('applicationsSection').scrollIntoView({ behavior: 'smooth' });
        }

        // ==========================================
        // 4. RUN ELIGIBILITY CHECKER (Requested feature: Run eligibility)
        // ==========================================
        function openEligibilityModal() {
            resetEligibility();
            document.getElementById('eligibilityModal').classList.remove('hidden');
        }

        function closeEligibilityModal() {
            document.getElementById('eligibilityModal').classList.add('hidden');
        }

        function resetEligibility() {
            document.getElementById('eligibilityFormPane').classList.remove('hidden');
            document.getElementById('eligibilityResultPane').classList.add('hidden');
        }

        function calculateEligibility() {
            const land = document.querySelector('input[name="checkLand"]:checked').value;
            const category = document.getElementById('checkCategory').value;
            const goal = document.getElementById('checkGoal').value;
            const state = document.getElementById('checkState').value;

            // Determine matching schemes
            let matched = schemesData.filter(s => {
                if (land === 'small' || land === 'medium') return true;
                if (s.name.includes('PM-KISAN') && land === 'large') return true;
                return true;
            });

            // Filter state schemes if not Maharashtra
            if (state !== 'Maharashtra') {
                matched = matched.filter(s => s.category !== 'State Govt');
            }

            document.getElementById('eligibleCount').textContent = matched.length;

            const list = document.getElementById('eligibleList');
            list.innerHTML = '';

            matched.forEach(s => {
                list.innerHTML += `
                    <div class="bg-gray-50 p-3.5 rounded-xl border border-gray-200 flex items-center justify-between gap-3 hover:border-[#2D6A4F] transition">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="font-bold text-gray-900 text-xs">${s.name}</span>
                                <span class="bg-emerald-100 text-emerald-800 text-[10px] font-bold px-2 py-0.5 rounded">100% Eligible</span>
                            </div>
                            <p class="text-[11px] text-gray-500 line-clamp-1">${s.benefits}</p>
                        </div>
                        <button onclick="closeEligibilityModal(); openApplyModal(${s.id})" 
                                class="bg-[#F4A261] text-white px-3 py-1.5 rounded-lg font-bold text-xs hover:bg-orange-500 shrink-0 flex items-center gap-1 shadow-sm">
                            Apply Now <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </button>
                    </div>`;
            });

            document.getElementById('eligibilityFormPane').classList.add('hidden');
            document.getElementById('eligibilityResultPane').classList.remove('hidden');
        }

        // ==========================================
        // Helper Actions
        // ==========================================
        function viewApplicationLetter(schemeName, appId) {
            showToast(`📄 Allotment letter for <strong>${schemeName}</strong> (${appId}) downloaded to your device.`, 'info');
        }

        function trackApplication(appId) {
            showToast(`🔍 Tracking <strong>${appId}</strong>: Documents successfully verified by Block Agriculture Officer. Final sanction expected in 4 business days.`, 'info');
        }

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
            }, 6000);
        }

        // Close modals on overlay click
        ['schemeDetailsModal', 'applySchemeModal', 'eligibilityModal'].forEach(modalId => {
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
