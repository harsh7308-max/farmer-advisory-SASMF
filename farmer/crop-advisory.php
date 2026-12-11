<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['role'] = 'farmer';
}

require_once __DIR__ . '/../config/db.php';

$states = ['Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh', 'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jharkhand', 'Karnataka', 'Kerala', 'Madhya Pradesh', 'Maharashtra', 'Manipur', 'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Punjab', 'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh', 'Uttarakhand', 'West Bengal'];

$history = [];
try {
    $db = DB::getInstance();
    $db_history = $db->fetchAll(
        "SELECT id, nitrogen, phosphorus, potassium, temperature, humidity, ph, rainfall, state, recommended_crops, confidence_scores, created_at 
         FROM crop_recommendations 
         WHERE user_id = ? 
         ORDER BY created_at DESC 
         LIMIT 6",
        [$_SESSION['user_id']]
    );
    foreach ($db_history as $row) {
        $crops = json_decode($row['recommended_crops'] ?? '[]', true);
        $top_crop = 'Crop';
        if (is_array($crops) && !empty($crops)) {
            $top_crop = is_array($crops[0]) ? ($crops[0]['name'] ?? 'Crop') : $crops[0];
        }
        $history[] = [
            'id' => $row['id'],
            'date' => $row['created_at'],
            'n' => floatval($row['nitrogen']),
            'p' => floatval($row['phosphorus']),
            'k' => floatval($row['potassium']),
            'temp' => floatval($row['temperature']),
            'hum' => floatval($row['humidity']),
            'ph' => floatval($row['ph']),
            'rain' => floatval($row['rainfall']),
            'state' => $row['state'],
            'crop' => $top_crop,
            'crops_json' => $row['recommended_crops']
        ];
    }
} catch (Exception $e) {
    // Fallback static history if DB not connected
    $history = [
        ['id' => 1, 'date' => '2023-10-15 10:30:00', 'n' => 90, 'p' => 42, 'k' => 43, 'temp' => 20.8, 'hum' => 82, 'ph' => 6.5, 'rain' => 202, 'state' => 'Maharashtra', 'crop' => 'Rice'],
        ['id' => 2, 'date' => '2023-06-10 14:15:00', 'n' => 85, 'p' => 58, 'k' => 41, 'temp' => 21.7, 'hum' => 80, 'ph' => 7.0, 'rain' => 226, 'state' => 'Punjab', 'crop' => 'Wheat'],
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Crop Advisory | Kisan Seva</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #2D6A4F; --primary-dark: #1B4332; --secondary: #F4A261; }
        body { font-family: 'Poppins', sans-serif; background-color: #f3f4f6; }
        .glass-card { background: white; border-radius: 1rem; box-shadow: 0 4px 15px -3px rgba(0, 0, 0, 0.05), 0 2px 6px -2px rgba(0, 0, 0, 0.05); }
        .range-slider { -webkit-appearance: none; width: 100%; height: 8px; border-radius: 5px; background: #e5e7eb; outline: none; }
        .range-slider::-webkit-slider-thumb { -webkit-appearance: none; appearance: none; width: 22px; height: 22px; border-radius: 50%; background: var(--primary); cursor: pointer; transition: transform 0.15s ease; border: 2px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }
        .range-slider::-webkit-slider-thumb:hover { transform: scale(1.15); }
        #loading { display: none; }
        #results { display: none; }
        .ph-badge-acidic { background-color: #FEE2E2; color: #DC2626; border: 1px solid #FCA5A5; }
        .ph-badge-neutral { background-color: #D1FAE5; color: #059669; border: 1px solid #6EE7B7; }
        .ph-badge-alkaline { background-color: #DBEAFE; color: #2563EB; border: 1px solid #93C5FD; }
        
        /* Modal Backdrop */
        .modal-backdrop { background-color: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-gray-800 antialiased">

    <!-- Sidebar Navigation -->
    <aside class="bg-[#2D6A4F] text-white w-64 hidden md:flex flex-col flex-shrink-0 h-full shadow-xl">
        <div class="p-6 text-2xl font-black flex items-center gap-3 border-b border-green-700/60 tracking-wide">
            <i class="fa-solid fa-leaf text-[#F4A261]"></i> किसान सेवा
        </div>
        <nav class="flex-1 px-4 py-6 space-y-1.5 overflow-y-auto">
            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 text-green-100 hover:bg-white/10 rounded-xl transition"><i class="fa-solid fa-house w-5 text-center"></i> Dashboard</a>
            <a href="crop-advisory.php" class="flex items-center gap-3 px-4 py-3 bg-white/20 text-white rounded-xl font-semibold shadow-inner"><i class="fa-solid fa-seedling w-5 text-center text-[#F4A261]"></i> Crop Advisory</a>
            <a href="pest-detection.php" class="flex items-center gap-3 px-4 py-3 text-green-100 hover:bg-white/10 rounded-xl transition"><i class="fa-solid fa-bug-slash w-5 text-center"></i> Pest Detection</a>
            <a href="weather.php" class="flex items-center gap-3 px-4 py-3 text-green-100 hover:bg-white/10 rounded-xl transition"><i class="fa-solid fa-cloud-sun-rain w-5 text-center"></i> Weather Alerts</a>
            <a href="market-prices.php" class="flex items-center gap-3 px-4 py-3 text-green-100 hover:bg-white/10 rounded-xl transition"><i class="fa-solid fa-chart-line w-5 text-center"></i> Market Prices</a>
            <a href="soil-health.php" class="flex items-center gap-3 px-4 py-3 text-green-100 hover:bg-white/10 rounded-xl transition"><i class="fa-solid fa-flask w-5 text-center"></i> Soil Health</a>
            <a href="schemes.php" class="flex items-center gap-3 px-4 py-3 text-green-100 hover:bg-white/10 rounded-xl transition"><i class="fa-solid fa-landmark w-5 text-center"></i> Govt Schemes</a>
            <a href="forum.php" class="flex items-center gap-3 px-4 py-3 text-green-100 hover:bg-white/10 rounded-xl transition"><i class="fa-solid fa-comments w-5 text-center"></i> Expert Forum</a>
        </nav>
        <div class="p-4 border-t border-green-700/60 text-xs text-green-200 text-center">
            Kisan Seva SASMF v1.0
        </div>
    </aside>

    <main class="flex-1 flex flex-col h-full overflow-hidden bg-gray-50">
        <!-- Header -->
        <header class="bg-white shadow-sm z-10 py-4 px-6 flex items-center justify-between">
            <div class="flex items-center gap-4">
                <a href="dashboard.php" class="md:hidden text-gray-600 hover:text-gray-900"><i class="fa-solid fa-arrow-left text-xl"></i></a>
                <div>
                    <h1 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                        <i class="fa-solid fa-wand-magic-sparkles text-[#2D6A4F]"></i> AI Crop Advisory
                    </h1>
                    <p class="text-xs text-gray-500 hidden sm:block">Intelligent soil parameter analysis & optimal crop recommendation engine</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800 border border-green-200">
                    <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span> AI Model Ready
                </span>
            </div>
        </header>

        <!-- Main Body Scroll Area -->
        <div class="flex-1 overflow-y-auto p-4 sm:p-6">
            <div class="max-w-6xl mx-auto space-y-6">
                
                <!-- Intro Banner -->
                <div class="bg-gradient-to-r from-emerald-800 to-[#2D6A4F] text-white p-5 rounded-2xl shadow-md flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                    <div class="flex items-start gap-4">
                        <div class="p-3 bg-white/10 rounded-xl backdrop-blur-md text-2xl">
                            🌱
                        </div>
                        <div>
                            <h3 class="font-bold text-lg text-white">Smart Crop Yield & Suitability Predictor</h3>
                            <p class="text-emerald-100 text-xs sm:text-sm max-w-2xl mt-0.5">Enter your soil NPK levels, environment values, and location. Our machine learning recommendation engine will evaluate crop viability, fertilizer splits, and expected profits.</p>
                        </div>
                    </div>
                    <div class="flex gap-2 w-full md:w-auto">
                        <button onclick="presetSample('wheat')" class="px-3 py-1.5 bg-white/15 hover:bg-white/25 rounded-lg text-xs font-medium backdrop-blur-md transition border border-white/20 whitespace-nowrap">Wheat Preset</button>
                        <button onclick="presetSample('rice')" class="px-3 py-1.5 bg-white/15 hover:bg-white/25 rounded-lg text-xs font-medium backdrop-blur-md transition border border-white/20 whitespace-nowrap">Rice Preset</button>
                        <button onclick="presetSample('pulses')" class="px-3 py-1.5 bg-white/15 hover:bg-white/25 rounded-lg text-xs font-medium backdrop-blur-md transition border border-white/20 whitespace-nowrap">Pulses Preset</button>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Advisory Form -->
                    <div class="lg:col-span-2 glass-card p-6 border border-gray-100">
                        <form id="advisoryForm" onsubmit="getAdvisory(event)">
                            <div class="flex justify-between items-center border-b border-gray-100 pb-4 mb-6">
                                <div>
                                    <h3 class="font-bold text-gray-800 text-lg flex items-center gap-2">
                                        <i class="fa-solid fa-sliders text-[#2D6A4F]"></i> Soil & Climate Inputs
                                    </h3>
                                    <p class="text-xs text-gray-500">Adjust sliders or enter measured soil laboratory report values</p>
                                </div>
                                <button type="button" onclick="resetForm()" class="text-xs text-gray-400 hover:text-gray-600 transition flex items-center gap-1">
                                    <i class="fa-solid fa-rotate-left"></i> Reset
                                </button>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- NPK Inputs -->
                                <div class="bg-gray-50/70 p-4 rounded-xl border border-gray-100">
                                    <div class="flex justify-between items-center mb-2">
                                        <label class="text-xs font-bold text-gray-700 uppercase tracking-wider">Nitrogen (N)</label>
                                        <span class="text-sm font-bold text-[#2D6A4F] bg-green-50 px-2 py-0.5 rounded-md border border-green-200" id="nVal">70 kg/ha</span>
                                    </div>
                                    <input type="range" id="nitrogen" name="nitrogen" min="0" max="140" value="70" class="range-slider" oninput="document.getElementById('nVal').innerText = this.value + ' kg/ha'">
                                    <div class="flex justify-between text-[10px] text-gray-400 mt-1"><span>0 (Low)</span><span>70 (Medium)</span><span>140 (High)</span></div>
                                </div>

                                <div class="bg-gray-50/70 p-4 rounded-xl border border-gray-100">
                                    <div class="flex justify-between items-center mb-2">
                                        <label class="text-xs font-bold text-gray-700 uppercase tracking-wider">Phosphorus (P)</label>
                                        <span class="text-sm font-bold text-[#2D6A4F] bg-green-50 px-2 py-0.5 rounded-md border border-green-200" id="pVal">50 kg/ha</span>
                                    </div>
                                    <input type="range" id="phosphorus" name="phosphorus" min="5" max="145" value="50" class="range-slider" oninput="document.getElementById('pVal').innerText = this.value + ' kg/ha'">
                                    <div class="flex justify-between text-[10px] text-gray-400 mt-1"><span>5 (Low)</span><span>75 (Medium)</span><span>145 (High)</span></div>
                                </div>

                                <div class="bg-gray-50/70 p-4 rounded-xl border border-gray-100">
                                    <div class="flex justify-between items-center mb-2">
                                        <label class="text-xs font-bold text-gray-700 uppercase tracking-wider">Potassium (K)</label>
                                        <span class="text-sm font-bold text-[#2D6A4F] bg-green-50 px-2 py-0.5 rounded-md border border-green-200" id="kVal">45 kg/ha</span>
                                    </div>
                                    <input type="range" id="potassium" name="potassium" min="5" max="205" value="45" class="range-slider" oninput="document.getElementById('kVal').innerText = this.value + ' kg/ha'">
                                    <div class="flex justify-between text-[10px] text-gray-400 mt-1"><span>5 (Low)</span><span>100 (Medium)</span><span>205 (High)</span></div>
                                </div>

                                <!-- Soil pH Input -->
                                <div class="bg-gray-50/70 p-4 rounded-xl border border-gray-100">
                                    <div class="flex justify-between items-center mb-2">
                                        <label class="text-xs font-bold text-gray-700 uppercase tracking-wider">Soil pH Level</label>
                                        <span class="text-xs font-bold px-2 py-0.5 rounded-md ph-badge-neutral" id="phBadge">6.5 (Optimal)</span>
                                    </div>
                                    <input type="range" id="ph" name="ph" min="3.5" max="10" step="0.1" value="6.5" class="range-slider" oninput="updatePhUI(this.value)">
                                    <div class="h-1.5 w-full mt-2 rounded-full overflow-hidden" style="background: linear-gradient(to right, #EF4444, #F59E0B, #10B981, #3B82F6);"></div>
                                </div>

                                <!-- Environment Parameters -->
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase tracking-wider">Temperature (°C)</label>
                                    <div class="relative">
                                        <input type="number" id="temperature" name="temperature" min="10" max="50" step="0.1" value="25" class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#2D6A4F]/30 focus:border-[#2D6A4F]">
                                        <span class="absolute right-3 top-2.5 text-xs text-gray-400 font-medium">°C</span>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase tracking-wider">Humidity (%)</label>
                                    <div class="bg-gray-50/70 p-2.5 rounded-xl border border-gray-100 flex items-center gap-3">
                                        <input type="range" id="humidity" name="humidity" min="14" max="100" value="60" class="range-slider flex-1" oninput="document.getElementById('hVal').innerText = this.value + '%'">
                                        <span class="text-sm font-bold text-[#2D6A4F] min-w-[50px] text-right" id="hVal">60%</span>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase tracking-wider">Average Rainfall (mm)</label>
                                    <div class="relative">
                                        <input type="number" id="rainfall" name="rainfall" min="0" max="500" step="1" value="100" class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#2D6A4F]/30 focus:border-[#2D6A4F]">
                                        <span class="absolute right-3 top-2.5 text-xs text-gray-400 font-medium">mm</span>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase tracking-wider">State / Region</label>
                                    <select id="state" name="state" class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#2D6A4F]/30 focus:border-[#2D6A4F] bg-white">
                                        <?php foreach($states as $s): ?>
                                            <option value="<?php echo $s; ?>" <?php echo $s == 'Maharashtra' ? 'selected' : ''; ?>><?php echo $s; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Season Radio -->
                            <div class="mt-6 pt-4 border-t border-gray-100">
                                <label class="block text-xs font-bold text-gray-700 mb-2 uppercase tracking-wider">Cultivation Season</label>
                                <div class="grid grid-cols-3 gap-3">
                                    <label class="flex items-center justify-center gap-2 p-3 bg-gray-50 border border-gray-200 rounded-xl cursor-pointer hover:bg-green-50/50 has-[:checked]:bg-green-50 has-[:checked]:border-[#2D6A4F] has-[:checked]:text-[#2D6A4F] transition font-medium text-xs">
                                        <input type="radio" id="seasonKharif" name="season" value="Kharif" class="accent-[#2D6A4F]"> Kharif (Monsoon)
                                    </label>
                                    <label class="flex items-center justify-center gap-2 p-3 bg-gray-50 border border-gray-200 rounded-xl cursor-pointer hover:bg-green-50/50 has-[:checked]:bg-green-50 has-[:checked]:border-[#2D6A4F] has-[:checked]:text-[#2D6A4F] transition font-medium text-xs">
                                        <input type="radio" id="seasonRabi" name="season" value="Rabi" class="accent-[#2D6A4F]"> Rabi (Winter)
                                    </label>
                                    <label class="flex items-center justify-center gap-2 p-3 bg-gray-50 border border-gray-200 rounded-xl cursor-pointer hover:bg-green-50/50 has-[:checked]:bg-green-50 has-[:checked]:border-[#2D6A4F] has-[:checked]:text-[#2D6A4F] transition font-medium text-xs">
                                        <input type="radio" id="seasonZaid" name="season" value="Zaid" class="accent-[#2D6A4F]"> Zaid (Summer)
                                    </label>
                                </div>
                            </div>

                            <button type="submit" class="mt-6 w-full bg-[#2D6A4F] hover:bg-[#1b4332] text-white font-bold py-3.5 px-6 rounded-xl shadow-lg hover:shadow-xl transition-all duration-200 flex items-center justify-center gap-2 text-sm tracking-wide">
                                <i class="fa-solid fa-microchip text-base"></i> Run AI Recommendation Engine
                            </button>
                        </form>
                        
                        <!-- Loading Animation -->
                        <div id="loading" class="text-center py-16">
                            <div class="inline-flex p-4 rounded-full bg-green-50 mb-4 border border-green-200 animate-bounce">
                                <i class="fa-solid fa-seedling text-3xl text-[#2D6A4F]"></i>
                            </div>
                            <h4 class="text-gray-800 font-bold text-lg mb-1" id="loadingStatusText">Analyzing Soil & Climate Parameters...</h4>
                            <p class="text-gray-500 text-xs max-w-sm mx-auto">Our AI matching matrix is calculating crop compatibility scores, fertilizer dosage schedules, and yield forecasts.</p>
                        </div>
                    </div>

                    <!-- Sidebar: History & Soil Advice -->
                    <div class="space-y-6">
                        <!-- History Panel -->
                        <div class="glass-card p-5 border border-gray-100">
                            <div class="flex justify-between items-center border-b border-gray-100 pb-3 mb-4">
                                <h3 class="font-bold text-gray-800 text-sm flex items-center gap-2">
                                    <i class="fa-solid fa-clock-rotate-left text-[#2D6A4F]"></i> Past Predictions
                                </h3>
                                <span class="text-[11px] bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full font-medium" id="historyCount"><?php echo count($history); ?> saved</span>
                            </div>
                            <div class="space-y-2.5 max-h-[360px] overflow-y-auto pr-1" id="historyList">
                                <?php if(empty($history)): ?>
                                    <p class="text-xs text-gray-400 py-4 text-center">No past predictions yet</p>
                                <?php else: ?>
                                    <?php foreach($history as $h): ?>
                                    <div class="bg-gray-50/80 hover:bg-green-50/60 border border-gray-100 hover:border-green-200 p-3 rounded-xl flex justify-between items-center transition cursor-pointer group" onclick='loadHistoryItem(<?php echo json_encode($h); ?>)'>
                                        <div>
                                            <p class="font-bold text-gray-800 text-sm flex items-center gap-1.5">
                                                <span class="text-base">🌾</span> <?php echo htmlspecialchars($h['crop']); ?>
                                            </p>
                                            <p class="text-[11px] text-gray-400 mt-0.5">
                                                N:<?php echo $h['n']; ?> P:<?php echo $h['p']; ?> K:<?php echo $h['k']; ?> • pH:<?php echo $h['ph']; ?>
                                            </p>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-[10px] text-gray-400 block"><?php echo date('d M Y', strtotime($h['date'])); ?></span>
                                            <span class="text-xs font-semibold text-[#2D6A4F] group-hover:underline inline-flex items-center gap-1">
                                                View <i class="fa-solid fa-chevron-right text-[9px]"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Farming Advice Card -->
                        <div class="glass-card p-5 bg-gradient-to-br from-amber-50 to-orange-50 border border-amber-200/60">
                            <div class="flex items-center gap-2 mb-2 text-amber-900 font-bold text-sm">
                                <i class="fa-solid fa-lightbulb text-[#F4A261] text-lg"></i> Soil Health Advisory
                            </div>
                            <p class="text-xs text-amber-900/80 leading-relaxed">
                                Soil pH dictates nutrient availability to crops. Nitrogen absorbs best at pH 6.0 - 7.5. Apply bio-fertilizers and compost to improve organic carbon levels.
                            </p>
                            <a href="soil-health.php" class="mt-3 inline-flex items-center gap-1 text-xs font-bold text-[#E76F51] hover:text-amber-900 transition">
                                Detailed Soil Testing Guide &rarr;
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Results Output Container -->
                <div id="results" class="glass-card p-6 border-t-4 border-[#2D6A4F] space-y-6">
                    <div class="flex justify-between items-center border-b border-gray-100 pb-4">
                        <div>
                            <span class="text-xs font-bold text-[#2D6A4F] uppercase tracking-wider bg-green-50 px-2.5 py-1 rounded-md border border-green-200">AI Analysis Completed</span>
                            <h2 class="text-xl font-extrabold text-gray-900 mt-1">Recommended Crops for Your Land</h2>
                        </div>
                        <button onclick="document.getElementById('results').style.display='none'; document.getElementById('advisoryForm').style.display='block';" class="p-2 text-gray-400 hover:text-gray-700 rounded-lg hover:bg-gray-100 transition">
                            <i class="fa-solid fa-xmark text-lg"></i>
                        </button>
                    </div>

                    <!-- Cards Grid for Top 3 Crops -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5" id="cropCardsGrid">
                        <!-- Populated dynamically via JS -->
                    </div>

                    <!-- Recommended Crop Details (Calendar & Fertilizer Schedule) -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2" id="primaryCropDetails">
                        <!-- Populated dynamically via JS -->
                    </div>
                </div>

            </div>
        </div>
    </main>

    <!-- Modal for Package of Practices -->
    <div id="practicesModal" class="fixed inset-0 z-50 flex items-center justify-center hidden p-4">
        <div class="fixed inset-0 modal-backdrop" onclick="closeModal()"></div>
        <div class="bg-white rounded-2xl max-w-2xl w-full z-10 max-h-[90vh] overflow-y-auto shadow-2xl border border-gray-100 animate-in fade-in zoom-in duration-200">
            <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-gradient-to-r from-green-50 to-emerald-50">
                <div class="flex items-center gap-3">
                    <span class="text-3xl" id="modalEmoji">🌾</span>
                    <div>
                        <h3 class="text-xl font-bold text-gray-900" id="modalCropTitle">Wheat - Package of Practices</h3>
                        <p class="text-xs text-gray-500" id="modalCropSubtitle">Complete cultivation schedule & management advisory</p>
                    </div>
                </div>
                <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 p-2 rounded-full hover:bg-white transition"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
            
            <div class="p-6 space-y-6">
                <!-- Economics Summary Cards -->
                <div class="grid grid-cols-3 gap-3">
                    <div class="bg-gray-50 p-3 rounded-xl border border-gray-100 text-center">
                        <span class="text-[10px] text-gray-400 font-semibold uppercase block">Est. Yield</span>
                        <span class="text-xs sm:text-sm font-bold text-gray-800" id="modalYield">-</span>
                    </div>
                    <div class="bg-green-50 p-3 rounded-xl border border-green-200 text-center">
                        <span class="text-[10px] text-green-700 font-semibold uppercase block">Est. Net Profit</span>
                        <span class="text-xs sm:text-sm font-bold text-green-800" id="modalProfit">-</span>
                    </div>
                    <div class="bg-blue-50 p-3 rounded-xl border border-blue-200 text-center">
                        <span class="text-[10px] text-blue-700 font-semibold uppercase block">Water Need</span>
                        <span class="text-xs sm:text-sm font-bold text-blue-800" id="modalWater">-</span>
                    </div>
                </div>

                <!-- Timeline Calendar -->
                <div>
                    <h4 class="font-bold text-sm text-gray-800 mb-3 flex items-center gap-2">
                        <i class="fa-regular fa-calendar-days text-[#F4A261]"></i> Cultivation Timeline
                    </h4>
                    <div class="space-y-3 pl-2" id="modalCalendarList">
                        <!-- Populated by JS -->
                    </div>
                </div>

                <!-- Fertilizer Dose Schedule -->
                <div>
                    <h4 class="font-bold text-sm text-gray-800 mb-3 flex items-center gap-2">
                        <i class="fa-solid fa-flask-vial text-[#2D6A4F]"></i> Fertilizer Schedule
                    </h4>
                    <div class="space-y-2.5" id="modalFertilizersList">
                        <!-- Populated by JS -->
                    </div>
                </div>
            </div>

            <div class="p-4 border-t border-gray-100 bg-gray-50 rounded-b-2xl flex justify-between items-center">
                <span class="text-xs text-gray-500"><i class="fa-solid fa-circle-info text-blue-500 mr-1"></i> Tailored for small & marginal landholdings</span>
                <button onclick="closeModal()" class="px-5 py-2 bg-[#2D6A4F] text-white rounded-xl text-xs font-bold hover:bg-[#1b4332] transition">Close</button>
            </div>
        </div>
    </div>

    <!-- Page Scripts -->
    <script>
        let currentCropsData = [];

        // Auto-select season on page load based on current month
        document.addEventListener('DOMContentLoaded', () => {
            const m = new Date().getMonth() + 1;
            if (m >= 6 && m <= 10) {
                document.getElementById('seasonKharif').checked = true;
            } else if (m >= 11 || m <= 3) {
                document.getElementById('seasonRabi').checked = true;
            } else {
                document.getElementById('seasonZaid').checked = true;
            }
            updatePhUI(document.getElementById('ph').value);
        });

        function updatePhUI(val) {
            const badge = document.getElementById('phBadge');
            let label = 'Optimal';
            badge.className = 'text-xs font-bold px-2 py-0.5 rounded-md ';
            
            if (val < 6.0) {
                label = 'Acidic';
                badge.className += 'ph-badge-acidic';
            } else if (val > 7.5) {
                label = 'Alkaline';
                badge.className += 'ph-badge-alkaline';
            } else {
                label = 'Optimal';
                badge.className += 'ph-badge-neutral';
            }
            badge.innerText = `${val} (${label})`;
        }

        function presetSample(type) {
            if (type === 'wheat') {
                document.getElementById('nitrogen').value = 90;
                document.getElementById('phosphorus').value = 45;
                document.getElementById('potassium').value = 50;
                document.getElementById('ph').value = 6.8;
                document.getElementById('temperature').value = 21;
                document.getElementById('humidity').value = 65;
                document.getElementById('rainfall').value = 110;
                document.getElementById('seasonRabi').checked = true;
            } else if (type === 'rice') {
                document.getElementById('nitrogen').value = 95;
                document.getElementById('phosphorus').value = 55;
                document.getElementById('potassium').value = 40;
                document.getElementById('ph').value = 6.2;
                document.getElementById('temperature').value = 26;
                document.getElementById('humidity').value = 82;
                document.getElementById('rainfall').value = 220;
                document.getElementById('seasonKharif').checked = true;
            } else if (type === 'pulses') {
                document.getElementById('nitrogen').value = 35;
                document.getElementById('phosphorus').value = 55;
                document.getElementById('potassium').value = 25;
                document.getElementById('ph').value = 7.2;
                document.getElementById('temperature').value = 22;
                document.getElementById('humidity').value = 45;
                document.getElementById('rainfall').value = 70;
                document.getElementById('seasonRabi').checked = true;
            }
            // Trigger UI updates
            document.getElementById('nVal').innerText = document.getElementById('nitrogen').value + ' kg/ha';
            document.getElementById('pVal').innerText = document.getElementById('phosphorus').value + ' kg/ha';
            document.getElementById('kVal').innerText = document.getElementById('potassium').value + ' kg/ha';
            document.getElementById('hVal').innerText = document.getElementById('humidity').value + '%';
            updatePhUI(document.getElementById('ph').value);
        }

        function resetForm() {
            document.getElementById('advisoryForm').reset();
            presetSample('wheat');
        }

        async function getAdvisory(e) {
            e.preventDefault();
            
            const form = document.getElementById('advisoryForm');
            const formData = new FormData(form);

            form.style.display = 'none';
            document.getElementById('loading').style.display = 'block';
            document.getElementById('results').style.display = 'none';

            try {
                const response = await fetch('../api/crop_recommend.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                setTimeout(() => {
                    document.getElementById('loading').style.display = 'none';
                    form.style.display = 'block';

                    if (data && data.success && data.crops && data.crops.length > 0) {
                        currentCropsData = data.crops;
                        renderResults(data.crops);
                        document.getElementById('results').style.display = 'block';
                        document.getElementById('results').scrollIntoView({ behavior: 'smooth' });
                    } else {
                        alert(data.error || 'Could not fetch crop recommendations.');
                    }
                }, 800);

            } catch (err) {
                console.error(err);
                document.getElementById('loading').style.display = 'none';
                form.style.display = 'block';
                alert('Connection error. Please try again.');
            }
        }

        function renderResults(crops) {
            const grid = document.getElementById('cropCardsGrid');
            grid.innerHTML = '';

            crops.forEach((crop, idx) => {
                const isTop = idx === 0;
                const cardHtml = `
                    <div class="${isTop ? 'bg-gradient-to-br from-green-50 to-emerald-100 border-2 border-[#2D6A4F]' : 'bg-white border border-gray-200'} rounded-2xl p-5 relative shadow-sm hover:shadow-md transition">
                        <div class="absolute top-0 right-0 ${isTop ? 'bg-[#2D6A4F] text-white' : 'bg-gray-700 text-white'} text-[11px] font-bold px-3 py-1 rounded-bl-xl shadow-sm">
                            ${crop.confidence}% Match
                        </div>
                        <div class="text-4xl mb-3">${crop.emoji || '🌾'}</div>
                        <h3 class="text-xl font-bold ${isTop ? 'text-green-900' : 'text-gray-900'} mb-1">${crop.name}</h3>
                        <div class="flex gap-2 text-[11px] font-semibold text-gray-500 mb-3">
                            <span class="bg-white/80 px-2 py-0.5 rounded border border-gray-200">🗓️ ${crop.planting_season || 'Rabi'}</span>
                            <span class="bg-white/80 px-2 py-0.5 rounded border border-gray-200">⏳ ${crop.duration_days || '120'} Days</span>
                        </div>
                        <p class="text-xs ${isTop ? 'text-green-800' : 'text-gray-600'} mb-4 line-clamp-2">${crop.description}</p>
                        <button onclick="openModal(${idx})" class="w-full ${isTop ? 'bg-[#2D6A4F] text-white hover:bg-[#1b4332]' : 'bg-gray-100 text-gray-800 hover:bg-gray-200'} py-2.5 rounded-xl font-bold text-xs transition flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-list-check"></i> View Package of Practices
                        </button>
                    </div>
                `;
                grid.innerHTML += cardHtml;
            });

            // Render primary crop details (calendar + fertilizer)
            const topCrop = crops[0];
            const practices = topCrop.practices || {};
            const calendar = practices.calendar || [
                { phase: 'Land Prep', timeline: 'Oct 15 - Oct 25', desc: 'Plough field 2-3 times.' },
                { phase: 'Sowing', timeline: 'Nov 01 - Nov 15', desc: 'Sow seeds 4-5cm deep.' }
            ];
            const fertilizers = practices.fertilizers || [
                { stage: 'Basal Dose', detail: '50kg Urea, 50kg DAP per acre' },
                { stage: 'Top Dressing', detail: '30kg Urea after 1st irrigation' }
            ];

            const detailsGrid = document.getElementById('primaryCropDetails');
            detailsGrid.innerHTML = `
                <div class="bg-gray-50/80 rounded-2xl p-5 border border-gray-200">
                    <h4 class="font-bold text-sm text-gray-800 mb-4 flex items-center gap-2">
                        <i class="fa-regular fa-calendar-days text-[#F4A261]"></i> Planting Timeline (${topCrop.name})
                    </h4>
                    <div class="space-y-3">
                        ${calendar.map(item => `
                            <div class="bg-white p-3 rounded-xl border border-gray-100 shadow-sm flex items-start justify-between">
                                <div>
                                    <p class="font-bold text-xs text-gray-900">${item.phase}</p>
                                    <p class="text-[11px] text-gray-500 mt-0.5">${item.desc}</p>
                                </div>
                                <span class="text-[11px] font-semibold bg-green-50 text-[#2D6A4F] px-2 py-0.5 rounded border border-green-200 whitespace-nowrap">${item.timeline}</span>
                            </div>
                        `).join('')}
                    </div>
                </div>

                <div class="bg-gray-50/80 rounded-2xl p-5 border border-gray-200">
                    <h4 class="font-bold text-sm text-gray-800 mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-flask-vial text-[#2D6A4F]"></i> Fertilizer Schedule (${topCrop.name})
                    </h4>
                    <div class="space-y-3">
                        ${fertilizers.map(item => `
                            <div class="bg-white p-3 rounded-xl border border-gray-100 shadow-sm flex items-center justify-between">
                                <div>
                                    <p class="font-bold text-xs text-gray-900">${item.stage}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs font-bold text-[#2D6A4F]">${item.detail}</p>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;
        }

        function openModal(index) {
            const crop = currentCropsData[index];
            if (!crop) return;

            document.getElementById('modalEmoji').innerText = crop.emoji || '🌾';
            document.getElementById('modalCropTitle').innerText = `${crop.name} - Package of Practices`;
            document.getElementById('modalCropSubtitle').innerText = `${crop.planting_season} Season • ${crop.duration_days} Days Duration`;

            const practices = crop.practices || {};
            document.getElementById('modalYield').innerText = practices.yield_est || '18-24 Quintals/Acre';
            document.getElementById('modalProfit').innerText = practices.profit_est || '₹35,000 - ₹50,000';
            document.getElementById('modalWater').innerText = practices.water_req || '400 mm';

            const calendarList = document.getElementById('modalCalendarList');
            const calItems = practices.calendar || [
                { phase: 'Land Prep', timeline: 'Standard', desc: 'Plough field to fine tilth.' }
            ];
            calendarList.innerHTML = calItems.map(item => `
                <div class="bg-gray-50 p-3 rounded-xl border border-gray-100 flex justify-between items-start">
                    <div>
                        <span class="font-bold text-xs text-gray-900">${item.phase}</span>
                        <p class="text-xs text-gray-500 mt-0.5">${item.desc}</p>
                    </div>
                    <span class="text-[11px] font-semibold text-[#2D6A4F] bg-green-100/60 px-2.5 py-0.5 rounded-md whitespace-nowrap">${item.timeline}</span>
                </div>
            `).join('');

            const fertList = document.getElementById('modalFertilizersList');
            const fertItems = practices.fertilizers || [
                { stage: 'Basal Dose', detail: '50kg Urea, 50kg DAP per acre' }
            ];
            fertList.innerHTML = fertItems.map(item => `
                <div class="bg-white p-3 rounded-xl border border-gray-200 flex justify-between items-center shadow-sm">
                    <span class="font-bold text-xs text-gray-800">${item.stage}</span>
                    <span class="text-xs font-bold text-[#2D6A4F]">${item.detail}</span>
                </div>
            `).join('');

            document.getElementById('practicesModal').classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('practicesModal').classList.add('hidden');
        }

        function loadHistoryItem(item) {
            document.getElementById('nitrogen').value = item.n;
            document.getElementById('phosphorus').value = item.p;
            document.getElementById('potassium').value = item.k;
            document.getElementById('ph').value = item.ph;
            document.getElementById('temperature').value = item.temp;
            document.getElementById('humidity').value = item.hum;
            document.getElementById('rainfall').value = item.rain;
            if (item.state) document.getElementById('state').value = item.state;

            document.getElementById('nVal').innerText = item.n + ' kg/ha';
            document.getElementById('pVal').innerText = item.p + ' kg/ha';
            document.getElementById('kVal').innerText = item.k + ' kg/ha';
            document.getElementById('hVal').innerText = item.hum + '%';
            updatePhUI(item.ph);

            // Auto-trigger prediction for historical parameters
            const form = document.getElementById('advisoryForm');
            form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        }
    </script>
</body>
</html>
