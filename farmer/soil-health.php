<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

// Auth check
if (!isset($_SESSION['user_id'])) { 
    $_SESSION['user_id'] = 1; 
    $_SESSION['user_name'] = 'Farmer';
    $_SESSION['role'] = 'farmer';
}

$user_name = $_SESSION['user_name'] ?? 'Farmer';
$user_phone = $_SESSION['user_phone'] ?? '9876543210';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Soil Health Card & Fertilizer Advisor | Kisan Seva</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { --primary: #2D6A4F; --secondary: #F4A261; }
        body { background-color: #f8fafc; font-family: system-ui, -apple-system, sans-serif; }
        .glass-card { background: white; border-radius: 1rem; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05); }
        
        .range-slider {
            -webkit-appearance: none;
            width: 100%;
            height: 8px;
            border-radius: 6px;
            background: #e2e8f0;
            outline: none;
        }
        .range-slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #2D6A4F;
            border: 3px solid #ffffff;
            box-shadow: 0 2px 6px rgba(0,0,0,0.2);
            cursor: pointer;
            transition: transform 0.15s;
        }
        .range-slider::-webkit-slider-thumb:hover {
            transform: scale(1.15);
        }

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
        
        @media print {
            body * { visibility: hidden; }
            #printableSoilCard, #printableSoilCard * { visibility: visible; }
            #printableSoilCard { position: absolute; left: 0; top: 0; width: 100%; }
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
            <a href="soil-health.php" class="flex items-center gap-3 px-4 py-3 bg-white/20 rounded-lg font-medium"><i class="fa-solid fa-flask w-5"></i> Soil Health</a>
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
                    <h1 class="text-xl font-bold text-gray-800">Soil Health & Fertilizer Advisor</h1>
                    <p class="text-xs text-gray-500 hidden sm:block">Soil Health Card scheme standards with AI nutrient balancing</p>
                </div>
            </div>
            
            <div class="flex items-center gap-2">
                <button onclick="openHistoryModal()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-3.5 py-2 rounded-lg text-xs font-semibold transition flex items-center gap-1.5">
                    <i class="fa-solid fa-clock-rotate-left"></i> History
                </button>
                <button onclick="printSoilCard()" class="bg-[#F4A261] hover:bg-orange-500 text-white px-4 py-2 rounded-lg text-xs font-bold transition flex items-center gap-1.5 shadow-sm">
                    <i class="fa-solid fa-print"></i> Print Soil Card
                </button>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-6">
            <div class="max-w-7xl mx-auto space-y-6">

                <!-- Quick Soil Preset Buttons -->
                <div class="glass-card p-4 flex flex-wrap gap-2.5 items-center justify-between border border-gray-100 bg-white">
                    <span class="text-xs font-bold text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fa-solid fa-wand-magic-sparkles text-[#2D6A4F]"></i> Quick Test Presets:
                    </span>
                    <div class="flex flex-wrap gap-2">
                        <button onclick="loadPreset('ideal')" class="text-xs bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-semibold px-3 py-1.5 rounded-lg border border-emerald-200 transition">
                            🌾 Ideal Loamy Soil (Wheat)
                        </button>
                        <button onclick="loadPreset('acidic')" class="text-xs bg-red-50 hover:bg-red-100 text-red-800 font-semibold px-3 py-1.5 rounded-lg border border-red-200 transition">
                            🍋 Acidic Red Soil (pH 5.2)
                        </button>
                        <button onclick="loadPreset('alkaline')" class="text-xs bg-amber-50 hover:bg-amber-100 text-amber-800 font-semibold px-3 py-1.5 rounded-lg border border-amber-200 transition">
                            🧂 Alkaline Saline Soil (pH 8.4)
                        </button>
                        <button onclick="loadPreset('black')" class="text-xs bg-gray-100 hover:bg-gray-200 text-gray-800 font-semibold px-3 py-1.5 rounded-lg border border-gray-300 transition">
                            🧶 Fertile Black Cotton Soil
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    
                    <!-- Parameter Form Column (5 Cols) -->
                    <div class="lg:col-span-5 space-y-6">
                        <div class="glass-card p-6 border border-gray-100">
                            <div class="flex justify-between items-center border-b border-gray-100 pb-3 mb-5">
                                <h3 class="font-bold text-gray-900 text-base flex items-center gap-2">
                                    <i class="fa-solid fa-vial-circle-check text-[#2D6A4F]"></i> Soil Sample Parameters
                                </h3>
                                <span class="text-[11px] text-gray-400">1 Ha / 2.47 Acre Basis</span>
                            </div>

                            <form id="soilForm" onsubmit="analyzeSoil(event)" class="space-y-4">
                                <!-- Target Crop -->
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Target Crop for Cultivation</label>
                                    <select id="targetCrop" class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#2D6A4F]/20 focus:border-[#2D6A4F]">
                                        <option value="Wheat" selected>Wheat (गेहूँ)</option>
                                        <option value="Rice">Rice (धान)</option>
                                        <option value="Cotton">Cotton (कपास)</option>
                                        <option value="Soybean">Soybean (सोयाबीन)</option>
                                        <option value="Onion">Onion (प्याज)</option>
                                        <option value="Tomato">Tomato (टमाटर)</option>
                                        <option value="Potato">Potato (आलू)</option>
                                        <option value="Maize">Maize (मक्का)</option>
                                        <option value="Sugarcane">Sugarcane (गन्ना)</option>
                                    </select>
                                </div>

                                <!-- Soil pH Slider -->
                                <div>
                                    <div class="flex justify-between items-center mb-1">
                                        <label class="text-xs font-bold text-gray-700">Soil pH Level</label>
                                        <div class="flex items-center gap-1.5">
                                            <span id="phVal" class="text-sm font-black text-[#2D6A4F]">6.5</span>
                                            <span id="phStatusBadge" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">Optimal Neutral</span>
                                        </div>
                                    </div>
                                    <input type="range" id="ph" min="3.0" max="10.0" step="0.1" value="6.5" class="range-slider" oninput="updatePhUI(this.value)">
                                    <div class="flex justify-between text-[10px] text-gray-400 mt-1">
                                        <span>3.0 (Acidic)</span>
                                        <span>7.0 (Neutral)</span>
                                        <span>10.0 (Alkaline)</span>
                                    </div>
                                </div>

                                <!-- N-P-K Inputs -->
                                <div class="grid grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 mb-1">
                                            Nitrogen (N)
                                            <span class="text-[10px] text-gray-400 font-normal block">kg/ha</span>
                                        </label>
                                        <input type="number" id="nitrogen" value="140" min="10" max="800" class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm font-bold text-gray-800 focus:outline-none focus:border-[#2D6A4F]">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 mb-1">
                                            Phosphorus (P)
                                            <span class="text-[10px] text-gray-400 font-normal block">kg/ha</span>
                                        </label>
                                        <input type="number" id="phosphorus" value="20" min="5" max="300" class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm font-bold text-gray-800 focus:outline-none focus:border-[#2D6A4F]">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 mb-1">
                                            Potassium (K)
                                            <span class="text-[10px] text-gray-400 font-normal block">kg/ha</span>
                                        </label>
                                        <input type="number" id="potassium" value="180" min="10" max="800" class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm font-bold text-gray-800 focus:outline-none focus:border-[#2D6A4F]">
                                    </div>
                                </div>

                                <!-- OC & EC Inputs -->
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 mb-1">Organic Carbon (%)</label>
                                        <input type="number" id="organic_carbon" step="0.05" value="0.55" min="0.1" max="3.0" class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm font-bold text-gray-800 focus:outline-none focus:border-[#2D6A4F]">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 mb-1">EC Salinity (dS/m)</label>
                                        <input type="number" id="ec" step="0.05" value="0.60" min="0.1" max="5.0" class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm font-bold text-gray-800 focus:outline-none focus:border-[#2D6A4F]">
                                    </div>
                                </div>

                                <!-- Soil Texture Selection -->
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Soil Texture Type</label>
                                    <div class="grid grid-cols-3 gap-2 text-xs">
                                        <label class="flex items-center gap-1.5 p-2 rounded-lg border border-gray-200 cursor-pointer hover:bg-gray-50">
                                            <input type="radio" name="texture" value="Loamy" checked class="text-[#2D6A4F]"> Loamy
                                        </label>
                                        <label class="flex items-center gap-1.5 p-2 rounded-lg border border-gray-200 cursor-pointer hover:bg-gray-50">
                                            <input type="radio" name="texture" value="Clay" class="text-[#2D6A4F]"> Clay
                                        </label>
                                        <label class="flex items-center gap-1.5 p-2 rounded-lg border border-gray-200 cursor-pointer hover:bg-gray-50">
                                            <input type="radio" name="texture" value="Sandy" class="text-[#2D6A4F]"> Sandy
                                        </label>
                                    </div>
                                </div>

                                <button type="submit" class="w-full bg-[#2D6A4F] hover:bg-[#1b4332] text-white py-3 rounded-xl font-bold text-sm shadow-md transition-all flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-microscope text-sm"></i>
                                    <span>Analyze Soil & Calculate Fertilizer</span>
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Analysis Output Column (7 Cols) -->
                    <div class="lg:col-span-7 space-y-6">
                        
                        <!-- Soil Health Score Card -->
                        <div class="glass-card p-6 bg-gradient-to-r from-emerald-800 to-green-900 text-white relative overflow-hidden flex items-center justify-between shadow-lg">
                            <div class="space-y-1.5 z-10">
                                <span class="text-xs font-bold uppercase tracking-wider text-emerald-200">Overall Fertility Index</span>
                                <h2 class="text-2xl font-black" id="scoreGrade">B+ (Good)</h2>
                                <p class="text-xs text-emerald-100" id="scoreStatus">Moderately Fertile — Suitable for Wheat Cultivation</p>
                            </div>
                            <div class="z-10 relative w-24 h-24 rounded-full border-4 border-emerald-400 bg-white/10 backdrop-blur-md flex flex-col items-center justify-center shadow-inner">
                                <span class="text-3xl font-black text-white" id="scoreNum">69</span>
                                <span class="text-[9px] font-bold text-emerald-200">OUT OF 100</span>
                            </div>
                        </div>

                        <!-- Radar Chart & Summary Cards -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            
                            <!-- Radar Diagram -->
                            <div class="glass-card p-5 border border-gray-100">
                                <h4 class="font-bold text-gray-800 text-xs uppercase tracking-wider mb-3 flex items-center justify-between">
                                    <span>Nutrient Radar Profile</span>
                                    <i class="fa-solid fa-chart-pie text-[#2D6A4F]"></i>
                                </h4>
                                <div class="w-full h-52 relative">
                                    <canvas id="soilRadar"></canvas>
                                </div>
                            </div>

                            <!-- Key Nutrient Indicators -->
                            <div class="glass-card p-5 border border-gray-100 flex flex-col justify-between">
                                <h4 class="font-bold text-gray-800 text-xs uppercase tracking-wider mb-3">Parameter Ratings</h4>
                                <div class="space-y-2.5 text-xs">
                                    <div class="flex justify-between items-center bg-gray-50 p-2 rounded-lg">
                                        <span class="font-semibold text-gray-700">Nitrogen (N):</span>
                                        <span id="badgeN" class="font-bold px-2 py-0.5 rounded bg-red-100 text-red-800">Low (140 kg/ha)</span>
                                    </div>
                                    <div class="flex justify-between items-center bg-gray-50 p-2 rounded-lg">
                                        <span class="font-semibold text-gray-700">Phosphorus (P):</span>
                                        <span id="badgeP" class="font-bold px-2 py-0.5 rounded bg-amber-100 text-amber-800">Medium (20 kg/ha)</span>
                                    </div>
                                    <div class="flex justify-between items-center bg-gray-50 p-2 rounded-lg">
                                        <span class="font-semibold text-gray-700">Potassium (K):</span>
                                        <span id="badgeK" class="font-bold px-2 py-0.5 rounded bg-amber-100 text-amber-800">Medium (180 kg/ha)</span>
                                    </div>
                                    <div class="flex justify-between items-center bg-gray-50 p-2 rounded-lg">
                                        <span class="font-semibold text-gray-700">Organic Carbon:</span>
                                        <span id="badgeOC" class="font-bold px-2 py-0.5 rounded bg-amber-100 text-amber-800">0.55% (Medium)</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Fertilizer Recommendation Table -->
                        <div class="glass-card overflow-hidden border border-gray-100">
                            <div class="p-4 bg-gray-50/70 border-b border-gray-100 flex justify-between items-center">
                                <h3 class="font-bold text-gray-900 text-sm flex items-center gap-2">
                                    <i class="fa-solid fa-calculator text-[#2D6A4F]"></i> Recommended Fertilizer Doses
                                </h3>
                                <span class="text-xs text-gray-500 font-semibold" id="tableCropTag">Target Crop: Wheat</span>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse text-xs">
                                    <thead>
                                        <tr class="bg-gray-100 text-gray-700 font-bold uppercase tracking-wider border-b border-gray-200">
                                            <th class="p-3">Fertilizer</th>
                                            <th class="p-3">Dose / Acre</th>
                                            <th class="p-3">Dose / Hectare</th>
                                            <th class="p-3">Application Timing</th>
                                        </tr>
                                    </thead>
                                    <tbody id="fertilizerTableBody">
                                        <tr class="border-b border-gray-100">
                                            <td class="p-3 font-bold text-gray-800">Urea (46% N)</td>
                                            <td class="p-3 font-bold text-emerald-800 bg-emerald-50/50">51 kg/acre</td>
                                            <td class="p-3 font-medium text-gray-600">125 kg/ha</td>
                                            <td class="p-3 text-gray-500">Split in 3 doses: Basal, 30 & 55 days</td>
                                        </tr>
                                        <tr class="border-b border-gray-100">
                                            <td class="p-3 font-bold text-gray-800">DAP (18:46:0)</td>
                                            <td class="p-3 font-bold text-emerald-800 bg-emerald-50/50">46 kg/acre</td>
                                            <td class="p-3 font-medium text-gray-600">113 kg/ha</td>
                                            <td class="p-3 text-gray-500">Full dose at sowing time</td>
                                        </tr>
                                        <tr>
                                            <td class="p-3 font-bold text-gray-800">MOP (Muriate of Potash)</td>
                                            <td class="p-3 font-bold text-emerald-800 bg-emerald-50/50">0 kg/acre</td>
                                            <td class="p-3 font-medium text-gray-600">0 kg/ha</td>
                                            <td class="p-3 text-gray-500">Apply 50% basal and 50% flowering</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Organic Soil Amendments & Recommendations -->
                        <div class="glass-card p-5 border border-amber-200 bg-amber-50/40 space-y-3">
                            <h4 class="font-bold text-amber-900 text-sm flex items-center gap-2">
                                <i class="fa-solid fa-seedling text-amber-600"></i> Organic Amendments & Biofertilizers
                            </h4>
                            <ul id="amendmentsList" class="space-y-1.5 text-xs text-amber-950 font-medium">
                                <li class="flex items-start gap-2">
                                    <i class="fa-solid fa-circle-check text-amber-600 text-xs mt-0.5"></i>
                                    <span>Use Azotobacter or Rhizobium seed treatment @ 250g per 10kg seeds.</span>
                                </li>
                            </ul>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </main>

    <!-- Soil Test History Modal -->
    <div id="historyModal" class="fixed inset-0 z-50 flex items-center justify-center modal-overlay hidden">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl mx-4 overflow-hidden border border-gray-100 animate-pop">
            <div class="bg-[#2D6A4F] text-white p-5 flex justify-between items-center">
                <h3 class="font-bold text-base flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left"></i> Soil Test History Reports
                </h3>
                <button onclick="closeHistoryModal()" class="text-white/80 hover:text-white"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <div class="p-6 max-h-[70vh] overflow-y-auto space-y-3" id="historyListContainer">
                <p class="text-center text-gray-400 text-sm py-8">Loading history...</p>
            </div>
        </div>
    </div>

    <!-- Official Printable Soil Health Card Modal -->
    <div id="printModal" class="fixed inset-0 z-50 flex items-center justify-center modal-overlay hidden">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl mx-4 overflow-hidden border border-gray-200 animate-pop max-h-[90vh] flex flex-col">
            <div class="bg-emerald-900 text-white p-4 flex justify-between items-center">
                <h3 class="font-bold text-sm flex items-center gap-2">
                    <i class="fa-solid fa-file-invoice text-emerald-400"></i> Official Soil Health Card (Ministry Standard)
                </h3>
                <div class="flex items-center gap-2">
                    <button onclick="window.print()" class="bg-emerald-500 hover:bg-emerald-600 text-white px-3 py-1 rounded text-xs font-bold"><i class="fa-solid fa-print"></i> Print</button>
                    <button onclick="closePrintModal()" class="text-white/80 hover:text-white"><i class="fa-solid fa-xmark text-lg"></i></button>
                </div>
            </div>
            <div class="p-6 overflow-y-auto" id="printableSoilCard">
                <div class="border-4 border-emerald-800 p-6 rounded-xl bg-white space-y-6">
                    <div class="text-center border-b-2 border-emerald-800 pb-4">
                        <div class="text-emerald-900 font-extrabold text-lg uppercase tracking-wider">KISAN SEVA AGRICULTURAL ADVISORY PORTAL</div>
                        <div class="text-xs text-gray-600 font-bold">SOIL HEALTH CARD REPORT / मृदा स्वास्थ्य कार्ड</div>
                        <div class="text-[10px] text-gray-400 mt-1">Issued Date: <?= date('d M Y') ?> | Report ID: SHC-<?= rand(100000, 999999) ?></div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 text-xs font-semibold border-b border-gray-200 pb-4">
                        <div>Farmer Name: <span class="font-bold text-gray-900"><?= htmlspecialchars($user_name) ?></span></div>
                        <div>Contact Phone: <span class="font-bold text-gray-900"><?= htmlspecialchars($user_phone) ?></span></div>
                        <div>Target Crop: <span class="font-bold text-emerald-800" id="printCrop">Wheat</span></div>
                        <div>Soil Texture: <span class="font-bold text-gray-900" id="printTexture">Loamy</span></div>
                    </div>

                    <div>
                        <h4 class="font-bold text-xs text-emerald-900 uppercase tracking-wider mb-2">Soil Test Parameters</h4>
                        <table class="w-full text-xs text-left border border-gray-300">
                            <tr class="bg-emerald-50 text-emerald-900 font-bold border-b border-gray-300">
                                <th class="p-2 border-r">Parameter</th>
                                <th class="p-2 border-r">Test Value</th>
                                <th class="p-2">Fertility Rating</th>
                            </tr>
                            <tr class="border-b border-gray-200"><td class="p-2 border-r font-medium">Soil pH Level</td><td class="p-2 border-r font-bold" id="pValPH">6.5</td><td class="p-2 font-bold text-emerald-800" id="pStatPH">Optimal Neutral</td></tr>
                            <tr class="border-b border-gray-200"><td class="p-2 border-r font-medium">Available Nitrogen (N)</td><td class="p-2 border-r font-bold" id="pValN">140 kg/ha</td><td class="p-2 font-bold text-red-600" id="pStatN">Low</td></tr>
                            <tr class="border-b border-gray-200"><td class="p-2 border-r font-medium">Available Phosphorus (P)</td><td class="p-2 border-r font-bold" id="pValP">20 kg/ha</td><td class="p-2 font-bold text-amber-600" id="pStatP">Medium</td></tr>
                            <tr class="border-b border-gray-200"><td class="p-2 border-r font-medium">Available Potassium (K)</td><td class="p-2 border-r font-bold" id="pValK">180 kg/ha</td><td class="p-2 font-bold text-amber-600" id="pStatK">Medium</td></tr>
                            <tr class="border-b border-gray-200"><td class="p-2 border-r font-medium">Organic Carbon (OC)</td><td class="p-2 border-r font-bold" id="pValOC">0.55 %</td><td class="p-2 font-bold text-amber-600" id="pStatOC">Medium</td></tr>
                        </table>
                    </div>

                    <div>
                        <h4 class="font-bold text-xs text-emerald-900 uppercase tracking-wider mb-2">Recommended Fertilizer Application</h4>
                        <table class="w-full text-xs text-left border border-gray-300">
                            <tr class="bg-gray-100 font-bold border-b border-gray-300">
                                <th class="p-2 border-r">Fertilizer</th>
                                <th class="p-2 border-r">Dose / Acre</th>
                                <th class="p-2">Dose / Hectare</th>
                            </tr>
                            <tr class="border-b border-gray-200"><td class="p-2 border-r font-bold">Urea (46% N)</td><td class="p-2 border-r font-bold text-emerald-800" id="pUreaAcre">51 kg/acre</td><td class="p-2" id="pUreaHa">125 kg/ha</td></tr>
                            <tr class="border-b border-gray-200"><td class="p-2 border-r font-bold">DAP (18:46:0)</td><td class="p-2 border-r font-bold text-emerald-800" id="pDapAcre">46 kg/acre</td><td class="p-2" id="pDapHa">113 kg/ha</td></tr>
                            <tr><td class="p-2 border-r font-bold">MOP (Potash)</td><td class="p-2 border-r font-bold text-emerald-800" id="pMopAcre">0 kg/acre</td><td class="p-2" id="pMopHa">0 kg/ha</td></tr>
                        </table>
                    </div>

                    <div class="flex justify-between items-end pt-4 border-t border-gray-200 text-[10px] text-gray-500">
                        <div>
                            <div>Computer Generated Report</div>
                            <div>Verified by Kisan Seva AI Agronomist Engine</div>
                        </div>
                        <div class="text-right">
                            <div class="w-20 border-b border-gray-400 mb-1"></div>
                            <div class="font-bold text-gray-700">Authorized Officer Stamp</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Script Block -->
    <script>
        let radarChartInstance = null;
        let lastReportData = null;

        // Initialize Radar Chart
        function initRadarChart(dataArray = [40, 64, 72, 62, 98, 32]) {
            const canvas = document.getElementById('soilRadar');
            if (!canvas) return;
            const ctx = canvas.getContext('2d');

            if (radarChartInstance) {
                radarChartInstance.destroy();
            }

            radarChartInstance = new Chart(ctx, {
                type: 'radar',
                data: {
                    labels: ['Nitrogen', 'Phosphorus', 'Potassium', 'Organic C', 'pH Score', 'EC Salinity'],
                    datasets: [{
                        label: 'Soil Rating (%)',
                        data: dataArray,
                        backgroundColor: 'rgba(45, 106, 79, 0.25)',
                        borderColor: '#2D6A4F',
                        borderWidth: 2.5,
                        pointBackgroundColor: '#F4A261',
                        pointBorderColor: '#ffffff',
                        pointHoverRadius: 6,
                        pointRadius: 4.5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        r: {
                            angleLines: { color: 'rgba(0,0,0,0.08)' },
                            grid: { color: 'rgba(0,0,0,0.08)' },
                            pointLabels: { font: { size: 10, weight: 'bold' }, color: '#374151' },
                            ticks: { display: false, max: 100 }
                        }
                    },
                    plugins: { legend: { display: false } }
                }
            });
        }

        // Live pH Slider UI update
        function updatePhUI(val) {
            document.getElementById('phVal').textContent = val;
            const badge = document.getElementById('phStatusBadge');
            const v = parseFloat(val);

            if (v < 5.5) {
                badge.textContent = 'Strongly Acidic';
                badge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-red-100 text-red-800';
            } else if (v < 6.2) {
                badge.textContent = 'Slightly Acidic';
                badge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800';
            } else if (v <= 7.5) {
                badge.textContent = 'Optimal Neutral';
                badge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800';
            } else if (v <= 8.2) {
                badge.textContent = 'Slightly Alkaline';
                badge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800';
            } else {
                badge.textContent = 'Strongly Alkaline';
                badge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-red-100 text-red-800';
            }
        }

        // Load Preset Soil Configurations
        function loadPreset(type) {
            if (type === 'ideal') {
                document.getElementById('ph').value = 6.5;
                document.getElementById('nitrogen').value = 240;
                document.getElementById('phosphorus').value = 45;
                document.getElementById('potassium').value = 210;
                document.getElementById('organic_carbon').value = 0.65;
                document.getElementById('ec').value = 0.50;
                document.getElementById('targetCrop').value = 'Wheat';
            } else if (type === 'acidic') {
                document.getElementById('ph').value = 5.2;
                document.getElementById('nitrogen').value = 110;
                document.getElementById('phosphorus').value = 15;
                document.getElementById('potassium').value = 130;
                document.getElementById('organic_carbon').value = 0.35;
                document.getElementById('ec').value = 0.30;
                document.getElementById('targetCrop').value = 'Potato';
            } else if (type === 'alkaline') {
                document.getElementById('ph').value = 8.4;
                document.getElementById('nitrogen').value = 190;
                document.getElementById('phosphorus').value = 28;
                document.getElementById('potassium').value = 290;
                document.getElementById('organic_carbon').value = 0.40;
                document.getElementById('ec').value = 1.80;
                document.getElementById('targetCrop').value = 'Cotton';
            } else if (type === 'black') {
                document.getElementById('ph').value = 7.2;
                document.getElementById('nitrogen').value = 320;
                document.getElementById('phosphorus').value = 55;
                document.getElementById('potassium').value = 310;
                document.getElementById('organic_carbon').value = 0.85;
                document.getElementById('ec').value = 0.45;
                document.getElementById('targetCrop').value = 'Sugarcane';
            }
            updatePhUI(document.getElementById('ph').value);
            document.getElementById('soilForm').dispatchEvent(new Event('submit'));
        }

        // Perform Soil Analysis AJAX call
        async function analyzeSoil(e) {
            if (e) e.preventDefault();

            const ph = document.getElementById('ph').value;
            const n = document.getElementById('nitrogen').value;
            const p = document.getElementById('phosphorus').value;
            const k = document.getElementById('potassium').value;
            const oc = document.getElementById('organic_carbon').value;
            const ec = document.getElementById('ec').value;
            const crop = document.getElementById('targetCrop').value;
            const texture = document.querySelector('input[name="texture"]:checked').value;

            const formData = new FormData();
            formData.append('ph', ph);
            formData.append('nitrogen', n);
            formData.append('phosphorus', p);
            formData.append('potassium', k);
            formData.append('organic_carbon', oc);
            formData.append('ec', ec);
            formData.append('target_crop', crop);
            formData.append('soil_texture', texture);

            try {
                const response = await fetch('../api/soil_advisor.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();

                if (data && data.success && data.report) {
                    renderSoilReport(data.report);
                }
            } catch (err) {
                console.error(err);
            }
        }

        // Render Soil Report UI
        function renderSoilReport(report) {
            lastReportData = report;

            document.getElementById('scoreNum').textContent = report.health_score;
            document.getElementById('scoreGrade').textContent = report.grade;
            document.getElementById('scoreStatus').textContent = `${report.grade_status} — Suitable for ${report.target_crop}`;

            // Badges
            document.getElementById('badgeN').textContent = `${report.n_status} (${report.nitrogen} kg/ha)`;
            document.getElementById('badgeN').className = `font-bold px-2 py-0.5 rounded bg-${report.n_badge}-100 text-${report.n_badge}-800`;

            document.getElementById('badgeP').textContent = `${report.p_status} (${report.phosphorus} kg/ha)`;
            document.getElementById('badgeP').className = `font-bold px-2 py-0.5 rounded bg-${report.p_badge}-100 text-${report.p_badge}-800`;

            document.getElementById('badgeK').textContent = `${report.k_status} (${report.potassium} kg/ha)`;
            document.getElementById('badgeK').className = `font-bold px-2 py-0.5 rounded bg-${report.k_badge}-100 text-${report.k_badge}-800`;

            document.getElementById('badgeOC').textContent = `${report.organic_carbon}% (${report.oc_status})`;

            // Table
            document.getElementById('tableCropTag').textContent = `Target Crop: ${report.target_crop}`;
            const tbody = document.getElementById('fertilizerTableBody');
            tbody.innerHTML = report.fertilizers.map(f => `
                <tr class="border-b border-gray-100">
                    <td class="p-3 font-bold text-gray-800">${f.name}</td>
                    <td class="p-3 font-bold text-emerald-800 bg-emerald-50/50">${f.dose_acre}</td>
                    <td class="p-3 font-medium text-gray-600">${f.dose_ha}</td>
                    <td class="p-3 text-gray-500">${f.timing}</td>
                </tr>
            `).join('');

            // Amendments
            const amendUl = document.getElementById('amendmentsList');
            if (report.amendments && report.amendments.length > 0) {
                amendUl.innerHTML = report.amendments.map(a => `
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-amber-600 text-xs mt-0.5"></i>
                        <span>${a}</span>
                    </li>
                `).join('');
            } else {
                amendUl.innerHTML = `<li class="text-xs text-gray-500">No special soil amendment required. Maintain organic matter.</li>`;
            }

            // Radar
            if (report.radar) {
                initRadarChart([report.radar.n, report.radar.p, report.radar.k, report.radar.oc, report.radar.ph, report.radar.ec]);
            }

            // Sync Printable Modal fields
            document.getElementById('printCrop').textContent = report.target_crop;
            document.getElementById('printTexture').textContent = report.soil_texture;
            document.getElementById('pValPH').textContent = report.ph;
            document.getElementById('pStatPH').textContent = report.ph_status;

            document.getElementById('pValN').textContent = `${report.nitrogen} kg/ha`;
            document.getElementById('pStatN').textContent = report.n_status;

            document.getElementById('pValP').textContent = `${report.phosphorus} kg/ha`;
            document.getElementById('pStatP').textContent = report.p_status;

            document.getElementById('pValK').textContent = `${report.potassium} kg/ha`;
            document.getElementById('pStatK').textContent = report.k_status;

            document.getElementById('pValOC').textContent = `${report.organic_carbon} %`;
            document.getElementById('pStatOC').textContent = report.oc_status;

            if (report.fertilizers.length >= 3) {
                document.getElementById('pUreaAcre').textContent = report.fertilizers[0].dose_acre;
                document.getElementById('pUreaHa').textContent = report.fertilizers[0].dose_ha;

                document.getElementById('pDapAcre').textContent = report.fertilizers[1].dose_acre;
                document.getElementById('pDapHa').textContent = report.fertilizers[1].dose_ha;

                document.getElementById('pMopAcre').textContent = report.fertilizers[2].dose_acre;
                document.getElementById('pMopHa').textContent = report.fertilizers[2].dose_ha;
            }
        }

        // Print Soil Card Trigger
        function printSoilCard() {
            document.getElementById('printModal').classList.remove('hidden');
        }
        function closePrintModal() {
            document.getElementById('printModal').classList.add('hidden');
        }

        // History Modal Triggers
        async function openHistoryModal() {
            document.getElementById('historyModal').classList.remove('hidden');
            const container = document.getElementById('historyListContainer');
            container.innerHTML = `<p class="text-center text-gray-400 text-sm py-8"><i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading history...</p>`;

            try {
                const res = await fetch('../api/soil_advisor.php?action=get_history');
                const data = await res.json();

                if (data && data.success && Array.isArray(data.history)) {
                    if (data.history.length === 0) {
                        container.innerHTML = `<p class="text-center text-gray-400 text-sm py-8">No previous soil tests recorded.</p>`;
                        return;
                    }

                    container.innerHTML = data.history.map(t => {
                        const r = t.report_data || {};
                        return `
                            <div class="p-4 rounded-xl border border-gray-200 bg-white shadow-sm flex items-center justify-between hover:border-[#2D6A4F] transition">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-gray-900 text-sm">${t.target_crop || 'Crop'}</span>
                                        <span class="text-xs text-gray-500 font-medium">(${t.soil_texture} Soil)</span>
                                    </div>
                                    <div class="text-xs text-gray-600">
                                        pH: <strong>${t.ph}</strong> | N: <strong>${t.nitrogen}</strong> | P: <strong>${t.phosphorus}</strong> | K: <strong>${t.potassium}</strong>
                                    </div>
                                    <div class="text-[10px] text-gray-400">${t.created_at}</div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="bg-emerald-100 text-emerald-800 font-extrabold text-sm px-3 py-1 rounded-full">
                                        Score: ${t.health_score}
                                    </span>
                                </div>
                            </div>`;
                    }).join('');
                }
            } catch (err) {
                console.error(err);
            }
        }

        function closeHistoryModal() {
            document.getElementById('historyModal').classList.add('hidden');
        }

        // DOM Loaded
        document.addEventListener('DOMContentLoaded', () => {
            initRadarChart();
            analyzeSoil();
        });
    </script>
</body>
</html>
