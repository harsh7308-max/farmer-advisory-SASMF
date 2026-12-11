<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/config.php';

if (!isset($_SESSION['user_id'])) { 
    $_SESSION['user_id'] = 1; 
    $_SESSION['user_name'] = 'Farmer';
    $_SESSION['role'] = 'farmer';
    $_SESSION['district'] = 'Pune';
    $_SESSION['state'] = 'Maharashtra';
}

$default_location = trim($_SESSION['district'] ?? 'Pune');

$weather_database = [
    'Pune'       => ['state'=>'Maharashtra','temp'=>31,'feels'=>34,'desc'=>'Partly Cloudy','humidity'=>68,'wind'=>14,'wind_dir'=>'SE','visibility'=>8,'uv'=>6,'alert'=>'Heavy Rain Expected Tomorrow — Postpone spraying for 48 hours. Clear field drainage.','alert_type'=>'danger','forecast'=>[['day'=>'Today','icon'=>'fa-cloud-sun','color'=>'yellow','temp_h'=>31,'temp_l'=>22,'rain'=>5],['day'=>'Tue','icon'=>'fa-cloud-rain','color'=>'blue','temp_h'=>28,'temp_l'=>21,'rain'=>60],['day'=>'Wed','icon'=>'fa-cloud-showers-heavy','color'=>'blue','temp_h'=>26,'temp_l'=>20,'rain'=>90],['day'=>'Thu','icon'=>'fa-cloud','color'=>'gray','temp_h'=>29,'temp_l'=>22,'rain'=>20],['day'=>'Fri','icon'=>'fa-sun','color'=>'yellow','temp_h'=>32,'temp_l'=>23,'rain'=>0],['day'=>'Sat','icon'=>'fa-sun','color'=>'yellow','temp_h'=>33,'temp_l'=>24,'rain'=>0],['day'=>'Sun','icon'=>'fa-cloud-sun','color'=>'yellow','temp_h'=>31,'temp_l'=>23,'rain'=>10]],'rain7'=>[0,12,45,5,0,0,0],'crops'=>[['crop'=>'Sugarcane','status'=>'Optimal','note'=>'Good growth phase. Maintain 10-day irrigation cycle.'],['crop'=>'Tomato','status'=>'Warning','note'=>'High humidity increases late blight risk. Apply preventive spray.']]],
    'Nashik'     => ['state'=>'Maharashtra','temp'=>29,'feels'=>31,'desc'=>'Mostly Sunny','humidity'=>55,'wind'=>18,'wind_dir'=>'NW','visibility'=>10,'uv'=>8,'alert'=>'Good weather for grape harvesting today. Low humidity favorable for drying.','alert_type'=>'success','forecast'=>[['day'=>'Today','icon'=>'fa-sun','color'=>'yellow','temp_h'=>29,'temp_l'=>19,'rain'=>0],['day'=>'Tue','icon'=>'fa-sun','color'=>'yellow','temp_h'=>30,'temp_l'=>20,'rain'=>0],['day'=>'Wed','icon'=>'fa-cloud-sun','color'=>'yellow','temp_h'=>28,'temp_l'=>18,'rain'=>10],['day'=>'Thu','icon'=>'fa-cloud-sun','color'=>'yellow','temp_h'=>27,'temp_l'=>18,'rain'=>15],['day'=>'Fri','icon'=>'fa-cloud','color'=>'gray','temp_h'=>26,'temp_l'=>17,'rain'=>20],['day'=>'Sat','icon'=>'fa-sun','color'=>'yellow','temp_h'=>30,'temp_l'=>20,'rain'=>0],['day'=>'Sun','icon'=>'fa-sun','color'=>'yellow','temp_h'=>31,'temp_l'=>20,'rain'=>0]],'rain7'=>[0,0,5,0,0,2,0],'crops'=>[['crop'=>'Grapes','status'=>'Optimal','note'=>'Low humidity ideal for bunch coloring & harvesting.'],['crop'=>'Onion','status'=>'Caution','note'=>'Monitor for purple blotch if humidity rises.']]],
    'Nagpur'     => ['state'=>'Maharashtra','temp'=>34,'feels'=>38,'desc'=>'Hot & Hazy','humidity'=>42,'wind'=>9,'wind_dir'=>'SW','visibility'=>6,'uv'=>10,'alert'=>'Extreme Heat Advisory — Avoid working in fields between 11AM–3PM. Water cotton crops tonight.','alert_type'=>'danger','forecast'=>[['day'=>'Today','icon'=>'fa-sun','color'=>'yellow','temp_h'=>34,'temp_l'=>25,'rain'=>0],['day'=>'Tue','icon'=>'fa-sun','color'=>'yellow','temp_h'=>36,'temp_l'=>26,'rain'=>0],['day'=>'Wed','icon'=>'fa-cloud-sun','color'=>'yellow','temp_h'=>35,'temp_l'=>25,'rain'=>5],['day'=>'Thu','icon'=>'fa-cloud','color'=>'gray','temp_h'=>33,'temp_l'=>24,'rain'=>20],['day'=>'Fri','icon'=>'fa-cloud-rain','color'=>'blue','temp_h'=>30,'temp_l'=>22,'rain'=>55],['day'=>'Sat','icon'=>'fa-cloud-sun','color'=>'yellow','temp_h'=>31,'temp_l'=>22,'rain'=>15],['day'=>'Sun','icon'=>'fa-sun','color'=>'yellow','temp_h'=>33,'temp_l'=>24,'rain'=>0]],'rain7'=>[0,0,0,2,0,0,0],'crops'=>[['crop'=>'Cotton','status'=>'Warning','note'=>'Heat stress. Water tonight. Monitor bollworm.'],['crop'=>'Orange','status'=>'Optimal','note'=>'Thriving under sunshine. Ensure drip line cleaning.']]],
    'Ludhiana'   => ['state'=>'Punjab','temp'=>24,'feels'=>25,'desc'=>'Foggy Morning','humidity'=>80,'wind'=>7,'wind_dir'=>'N','visibility'=>3,'uv'=>3,'alert'=>'Dense fog alert. Delay tractor operations until 10AM. Wheat at booting stage — monitor for yellow rust.','alert_type'=>'danger','forecast'=>[['day'=>'Today','icon'=>'fa-cloud','color'=>'gray','temp_h'=>24,'temp_l'=>12,'rain'=>5],['day'=>'Tue','icon'=>'fa-cloud','color'=>'gray','temp_h'=>25,'temp_l'=>13,'rain'=>10],['day'=>'Wed','icon'=>'fa-sun','color'=>'yellow','temp_h'=>27,'temp_l'=>14,'rain'=>0],['day'=>'Thu','icon'=>'fa-sun','color'=>'yellow','temp_h'=>28,'temp_l'=>15,'rain'=>0],['day'=>'Fri','icon'=>'fa-cloud-sun','color'=>'yellow','temp_h'=>26,'temp_l'=>14,'rain'=>5],['day'=>'Sat','icon'=>'fa-cloud','color'=>'gray','temp_h'=>24,'temp_l'=>13,'rain'=>15],['day'=>'Sun','icon'=>'fa-sun','color'=>'yellow','temp_h'=>27,'temp_l'=>14,'rain'=>0]],'rain7'=>[5,0,0,3,0,0,8],'crops'=>[['crop'=>'Wheat','status'=>'Caution','note'=>'Monitor for yellow rust. Fog may delay field work.'],['crop'=>'Mustard','status'=>'Optimal','note'=>'Flowering stage — cool temps are favorable.']]],
    'Varanasi'   => ['state'=>'Uttar Pradesh','temp'=>30,'feels'=>33,'desc'=>'Partly Sunny','humidity'=>58,'wind'=>10,'wind_dir'=>'E','visibility'=>8,'uv'=>7,'alert'=>'Rabi season sowing conditions favorable. Apply pre-sowing irrigation to wheat fields this weekend.','alert_type'=>'success','forecast'=>[['day'=>'Today','icon'=>'fa-cloud-sun','color'=>'yellow','temp_h'=>30,'temp_l'=>20,'rain'=>5],['day'=>'Tue','icon'=>'fa-sun','color'=>'yellow','temp_h'=>31,'temp_l'=>21,'rain'=>0],['day'=>'Wed','icon'=>'fa-sun','color'=>'yellow','temp_h'=>32,'temp_l'=>21,'rain'=>0],['day'=>'Thu','icon'=>'fa-cloud-sun','color'=>'yellow','temp_h'=>30,'temp_l'=>20,'rain'=>10],['day'=>'Fri','icon'=>'fa-cloud','color'=>'gray','temp_h'=>28,'temp_l'=>19,'rain'=>25],['day'=>'Sat','icon'=>'fa-cloud-rain','color'=>'blue','temp_h'=>26,'temp_l'=>18,'rain'=>50],['day'=>'Sun','icon'=>'fa-sun','color'=>'yellow','temp_h'=>30,'temp_l'=>20,'rain'=>0]],'rain7'=>[0,0,0,5,2,0,0],'crops'=>[['crop'=>'Wheat','status'=>'Optimal','note'=>'Favorable conditions for land prep & sowing.'],['crop'=>'Potato','status'=>'Optimal','note'=>'Germination phase looks healthy.']]],
    'Bhopal'     => ['state'=>'Madhya Pradesh','temp'=>29,'feels'=>32,'desc'=>'Mostly Sunny','humidity'=>54,'wind'=>15,'wind_dir'=>'NE','visibility'=>10,'uv'=>8,'alert'=>'Ideal conditions for soybean harvesting. Low humidity reduces risk of aflatoxin. Harvest in next 3 days.','alert_type'=>'success','forecast'=>[['day'=>'Today','icon'=>'fa-sun','color'=>'yellow','temp_h'=>29,'temp_l'=>19,'rain'=>0],['day'=>'Tue','icon'=>'fa-sun','color'=>'yellow','temp_h'=>30,'temp_l'=>20,'rain'=>0],['day'=>'Wed','icon'=>'fa-cloud-sun','color'=>'yellow','temp_h'=>28,'temp_l'=>19,'rain'=>10],['day'=>'Thu','icon'=>'fa-cloud','color'=>'gray','temp_h'=>27,'temp_l'=>18,'rain'=>25],['day'=>'Fri','icon'=>'fa-cloud-rain','color'=>'blue','temp_h'=>25,'temp_l'=>17,'rain'=>60],['day'=>'Sat','icon'=>'fa-cloud-rain','color'=>'blue','temp_h'=>24,'temp_l'=>17,'rain'=>70],['day'=>'Sun','icon'=>'fa-cloud-sun','color'=>'yellow','temp_h'=>27,'temp_l'=>18,'rain'=>15]],'rain7'=>[0,0,0,0,5,0,0],'crops'=>[['crop'=>'Soybean','status'=>'Optimal','note'=>'Harvest window open. Low seed moisture.'],['crop'=>'Gram','status'=>'Optimal','note'=>'Good soil moisture for early sowing.']]],
    'Hyderabad'  => ['state'=>'Telangana','temp'=>33,'feels'=>36,'desc'=>'Clear Sky','humidity'=>45,'wind'=>12,'wind_dir'=>'SW','visibility'=>11,'uv'=>9,'alert'=>'Dry and warm week ahead. Ideal for chilli drying. Apply drip irrigation to cotton. Aphid watch.','alert_type'=>'info','forecast'=>[['day'=>'Today','icon'=>'fa-sun','color'=>'yellow','temp_h'=>33,'temp_l'=>23,'rain'=>0],['day'=>'Tue','icon'=>'fa-sun','color'=>'yellow','temp_h'=>34,'temp_l'=>24,'rain'=>0],['day'=>'Wed','icon'=>'fa-sun','color'=>'yellow','temp_h'=>35,'temp_l'=>24,'rain'=>0],['day'=>'Thu','icon'=>'fa-cloud-sun','color'=>'yellow','temp_h'=>33,'temp_l'=>23,'rain'=>5],['day'=>'Fri','icon'=>'fa-cloud','color'=>'gray','temp_h'=>31,'temp_l'=>22,'rain'=>20],['day'=>'Sat','icon'=>'fa-cloud-sun','color'=>'yellow','temp_h'=>32,'temp_l'=>22,'rain'=>10],['day'=>'Sun','icon'=>'fa-sun','color'=>'yellow','temp_h'=>33,'temp_l'=>23,'rain'=>0]],'rain7'=>[0,0,0,0,0,0,0],'crops'=>[['crop'=>'Chilli','status'=>'Optimal','note'=>'Sun drying conditions excellent.'],['crop'=>'Cotton','status'=>'Caution','note'=>'Maintain drip schedule against warm winds.']]],
    'Patna'      => ['state'=>'Bihar','temp'=>28,'feels'=>30,'desc'=>'Humid & Sunny','humidity'=>72,'wind'=>9,'wind_dir'=>'NE','visibility'=>8,'uv'=>6,'alert'=>'Good soil moisture after recent rains. Favorable for paddy harvesting and maize sowing.','alert_type'=>'success','forecast'=>[['day'=>'Today','icon'=>'fa-sun','color'=>'yellow','temp_h'=>28,'temp_l'=>20,'rain'=>0],['day'=>'Tue','icon'=>'fa-cloud-sun','color'=>'yellow','temp_h'=>29,'temp_l'=>21,'rain'=>10],['day'=>'Wed','icon'=>'fa-sun','color'=>'yellow','temp_h'=>30,'temp_l'=>22,'rain'=>0],['day'=>'Thu','icon'=>'fa-cloud-rain','color'=>'blue','temp_h'=>26,'temp_l'=>19,'rain'=>40],['day'=>'Fri','icon'=>'fa-cloud-sun','color'=>'yellow','temp_h'=>27,'temp_l'=>19,'rain'=>15],['day'=>'Sat','icon'=>'fa-sun','color'=>'yellow','temp_h'=>29,'temp_l'=>20,'rain'=>0],['day'=>'Sun','icon'=>'fa-sun','color'=>'yellow','temp_h'=>30,'temp_l'=>21,'rain'=>0]],'rain7'=>[10,0,0,15,0,0,0],'crops'=>[['crop'=>'Rice','status'=>'Optimal','note'=>'Grain maturity completed. Begin threshing.'],['crop'=>'Maize','status'=>'Good','note'=>'Ideal conditions for land preparation.']]]
];

$display_location = isset($weather_database[$default_location]) ? $default_location : 'Pune';
$default_weather = $weather_database[$display_location];
$all_cities = array_keys($weather_database);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hyper-Local Weather Alerts | Kisan Seva</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #2D6A4F; --secondary: #F4A261; }
        body { font-family: 'Poppins', sans-serif; background-color: #f8fafc; }
        .glass-card { background: white; border-radius: 1rem; box-shadow: 0 4px 15px -3px rgba(0, 0, 0, 0.05); }
        .weather-hero { background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 60%, #3b82f6 100%); }
        .animate-pop { animation: popIn 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        @keyframes popIn {
            from { opacity: 0; transform: scale(0.97) translateY(6px); }
            to   { opacity: 1; transform: scale(1) translateY(0); }
        }
        #locationSuggestions { border: 1px solid #e5e7eb; }
        #locationSuggestions li:hover { background: #f0fdf4; color: #2D6A4F; }
        #locationSuggestions li { cursor: pointer; padding: 8px 14px; font-size: 13px; border-bottom: 1px solid #f3f4f6; }
        input:focus { outline: none; }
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
            <a href="crop-advisory.php" class="flex items-center gap-3 px-4 py-3 text-green-100 hover:bg-white/10 rounded-xl transition"><i class="fa-solid fa-seedling w-5 text-center"></i> Crop Advisory</a>
            <a href="pest-detection.php" class="flex items-center gap-3 px-4 py-3 text-green-100 hover:bg-white/10 rounded-xl transition"><i class="fa-solid fa-bug-slash w-5 text-center"></i> Pest Detection</a>
            <a href="weather.php" class="flex items-center gap-3 px-4 py-3 bg-white/20 text-white rounded-xl font-semibold shadow-inner"><i class="fa-solid fa-cloud-sun-rain w-5 text-center text-[#F4A261]"></i> Weather Alerts</a>
            <a href="market-prices.php" class="flex items-center gap-3 px-4 py-3 text-green-100 hover:bg-white/10 rounded-xl transition"><i class="fa-solid fa-chart-line w-5 text-center"></i> Market Prices</a>
            <a href="soil-health.php" class="flex items-center gap-3 px-4 py-3 text-green-100 hover:bg-white/10 rounded-xl transition"><i class="fa-solid fa-flask w-5 text-center"></i> Soil Health</a>
            <a href="schemes.php" class="flex items-center gap-3 px-4 py-3 text-green-100 hover:bg-white/10 rounded-xl transition"><i class="fa-solid fa-landmark w-5 text-center"></i> Govt Schemes</a>
            <a href="forum.php" class="flex items-center gap-3 px-4 py-3 text-green-100 hover:bg-white/10 rounded-xl transition"><i class="fa-solid fa-comments w-5 text-center"></i> Expert Forum</a>
        </nav>
    </aside>

    <main class="flex-1 flex flex-col h-full overflow-hidden">
        <!-- Header with Search & GPS Permission Button -->
        <header class="bg-white shadow-sm z-20 py-4 px-6 flex justify-between items-center border-b border-gray-100">
            <div class="flex items-center gap-4">
                <a href="dashboard.php" class="md:hidden text-gray-600"><i class="fa-solid fa-arrow-left text-xl"></i></a>
                <div>
                    <h1 class="text-xl font-bold text-gray-800 flex items-center gap-2">
                        <i class="fa-solid fa-cloud-sun-rain text-[#2D6A4F]"></i> Hyper-Local Weather
                    </h1>
                    <p class="text-xs text-gray-500 hidden sm:block">Real-time agro-meteorological telemetry &amp; crop advisory alerts</p>
                </div>
            </div>
            <span id="liveSourceBadge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                <span class="w-2 h-2 rounded-full bg-blue-500 animate-pulse"></span> Syncing Live Weather...
            </span>
        </header>

        <!-- Body Scroll Area -->
        <div class="flex-1 overflow-y-auto p-4 sm:p-6">
            <div class="max-w-6xl mx-auto space-y-6">
                
                <!-- Interactive City Weather Search Input Card -->
                <div class="glass-card p-5 border border-gray-100 shadow-sm bg-white rounded-2xl">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div>
                            <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                                <i class="fa-solid fa-cloud-sun text-[#2D6A4F]"></i> Check Weather by City
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">Enter any city name to view real-time temperature, humidity, wind, and today's forecast</p>
                        </div>
                        
                        <div class="flex items-center gap-2.5 w-full md:w-auto">
                            <div class="relative flex-1 md:w-72" id="citySearchWrapper">
                                <i class="fa-solid fa-location-dot text-[#2D6A4F] absolute left-3.5 top-3 text-sm"></i>
                                <input 
                                    type="text" 
                                    id="cityInput" 
                                    placeholder="Type state or city name..." 
                                    value="<?= htmlspecialchars($display_location) ?>"
                                    autocomplete="off"
                                    oninput="handleStateCityInput(this.value)"
                                    onkeydown="handleCityKeyDown(event)"
                                    class="w-full pl-9 pr-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#2D6A4F]/20 focus:border-[#2D6A4F] transition"
                                >
                                <ul id="citySuggestions" class="absolute top-full mt-1.5 left-0 right-0 bg-white rounded-xl shadow-2xl z-50 hidden max-h-60 overflow-y-auto text-sm border border-gray-200 divide-y divide-gray-100"></ul>
                            </div>
                            <button 
                                id="getWeatherBtn"
                                onclick="fetchCityWeather()" 
                                class="bg-[#2D6A4F] hover:bg-[#1b4332] text-white px-5 py-2.5 rounded-xl font-bold text-sm shadow-md transition-all flex items-center gap-2 whitespace-nowrap">
                                <i class="fa-solid fa-cloud-sun text-sm" id="btnIcon"></i>
                                <span id="btnText">Get Weather</span>
                            </button>
                            <button
                                id="gpsBtn"
                                onclick="fetchGpsWeather()"
                                title="Use my current GPS location"
                                class="bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 px-3.5 py-2.5 rounded-xl font-bold text-sm transition-all flex items-center gap-1.5 whitespace-nowrap">
                                <i class="fa-solid fa-location-crosshairs text-sm" id="gpsIcon"></i>
                                <span class="hidden sm:inline">My GPS</span>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Popular City Quick Selector -->
                    <div class="flex items-center gap-2 mt-4 pt-3 border-t border-gray-100 text-xs overflow-x-auto">
                        <span class="text-gray-400 font-medium shrink-0">Popular Cities:</span>
                        <button onclick="quickCity('Ahmedabad')" class="px-2.5 py-1 bg-gray-100 hover:bg-green-100 hover:text-green-800 text-gray-700 rounded-lg font-medium transition shrink-0">Ahmedabad</button>
                        <button onclick="quickCity('Pune')" class="px-2.5 py-1 bg-gray-100 hover:bg-green-100 hover:text-green-800 text-gray-700 rounded-lg font-medium transition shrink-0">Pune</button>
                        <button onclick="quickCity('Nashik')" class="px-2.5 py-1 bg-gray-100 hover:bg-green-100 hover:text-green-800 text-gray-700 rounded-lg font-medium transition shrink-0">Nashik</button>
                        <button onclick="quickCity('Nagpur')" class="px-2.5 py-1 bg-gray-100 hover:bg-green-100 hover:text-green-800 text-gray-700 rounded-lg font-medium transition shrink-0">Nagpur</button>
                        <button onclick="quickCity('Delhi')" class="px-2.5 py-1 bg-gray-100 hover:bg-green-100 hover:text-green-800 text-gray-700 rounded-lg font-medium transition shrink-0">Delhi</button>
                        <button onclick="quickCity('Ludhiana')" class="px-2.5 py-1 bg-gray-100 hover:bg-green-100 hover:text-green-800 text-gray-700 rounded-lg font-medium transition shrink-0">Ludhiana</button>
                        <button onclick="quickCity('Varanasi')" class="px-2.5 py-1 bg-gray-100 hover:bg-green-100 hover:text-green-800 text-gray-700 rounded-lg font-medium transition shrink-0">Varanasi</button>
                    </div>
                </div>

                <!-- Hero Weather Card -->
                <div class="weather-hero rounded-2xl p-6 md:p-8 text-white shadow-xl relative overflow-hidden animate-pop" id="weatherHero">
                    <i class="fa-solid fa-sun text-yellow-300 opacity-15 text-[220px] absolute -right-10 -top-16" style="animation: spin 45s linear infinite;"></i>
                    <style>@keyframes spin { from{transform:rotate(0)} to{transform:rotate(360deg)} }</style>
                    
                    <div class="relative z-10 flex flex-col md:flex-row justify-between items-start gap-6">
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <i class="fa-solid fa-location-dot text-blue-200"></i>
                                <h2 id="heroLocation" class="text-2xl font-bold"><?= htmlspecialchars($display_location) ?>, India</h2>
                            </div>
                            <p id="heroTime" class="text-blue-200 text-xs sm:text-sm">As of <?= date('h:i A') ?></p>
                            
                            <div class="flex items-center gap-5 mt-4">
                                <span id="heroTemp" class="text-6xl md:text-8xl font-black"><?= $default_weather['temp'] ?>°</span>
                                <div class="text-base font-semibold border-l-2 border-blue-400 pl-4 space-y-0.5">
                                    <p id="heroDesc" class="text-lg"><?= htmlspecialchars($default_weather['desc']) ?></p>
                                    <p id="heroFeels" class="text-blue-200 text-xs sm:text-sm">Feels like <?= $default_weather['feels'] ?>°C</p>
                                    <p id="heroHL" class="text-blue-200 text-xs">H: <?= $default_weather['forecast'][0]['temp_h'] ?>° &nbsp; L: <?= $default_weather['forecast'][0]['temp_l'] ?>°</p>
                                </div>
                            </div>
                        </div>

                        <!-- Stats Grid -->
                        <div class="bg-white/10 backdrop-blur-md rounded-2xl p-5 border border-white/20 w-full md:w-auto min-w-[260px]">
                            <div class="grid grid-cols-2 gap-y-4 gap-x-8">
                                <div>
                                    <p class="text-blue-200 text-xs font-semibold mb-1 flex items-center gap-1.5"><i class="fa-solid fa-droplet w-4"></i> Humidity</p>
                                    <p id="statHumidity" class="text-xl font-bold"><?= $default_weather['humidity'] ?>%</p>
                                </div>
                                <div>
                                    <p class="text-blue-200 text-xs font-semibold mb-1 flex items-center gap-1.5"><i class="fa-solid fa-wind w-4"></i> Wind</p>
                                    <p id="statWind" class="text-xl font-bold"><?= $default_weather['wind'] ?> km/h <?= $default_weather['wind_dir'] ?></p>
                                </div>
                                <div>
                                    <p class="text-blue-200 text-xs font-semibold mb-1 flex items-center gap-1.5"><i class="fa-solid fa-eye w-4"></i> Visibility</p>
                                    <p id="statVisibility" class="text-xl font-bold"><?= $default_weather['visibility'] ?> km</p>
                                </div>
                                <div>
                                    <p class="text-blue-200 text-xs font-semibold mb-1 flex items-center gap-1.5"><i class="fa-solid fa-sun w-4"></i> UV Index</p>
                                    <p id="statUV" class="text-xl font-bold"><?= $default_weather['uv'] ?> <?= $default_weather['uv'] >= 8 ? '(Very High)' : ($default_weather['uv'] >= 6 ? '(High)' : '(Moderate)') ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Farming Advisory Alert -->
                <?php 
                $alertBg = ['danger' => 'red', 'warning' => 'amber', 'success' => 'green', 'info' => 'blue'];
                $ab = $alertBg[$default_weather['alert_type']] ?? 'red';
                ?>
                <div id="farmingAlert" class="bg-<?= $ab ?>-50 border-l-4 border-<?= $ab ?>-500 rounded-r-2xl p-5 flex gap-4 shadow-sm items-start">
                    <div class="w-11 h-11 bg-<?= $ab ?>-100 rounded-xl flex items-center justify-center text-<?= $ab ?>-600 text-xl shrink-0 mt-0.5" id="alertIconBox">
                        <i class="fa-solid fa-<?= ($default_weather['alert_type'] === 'success') ? 'circle-check' : 'triangle-exclamation' ?>"></i>
                    </div>
                    <div>
                        <h3 id="alertTitle" class="font-bold text-<?= $ab ?>-900 text-base">Farming Advisory for <?= htmlspecialchars($display_location) ?></h3>
                        <p id="alertBody" class="text-<?= $ab ?>-800 mt-1 text-xs sm:text-sm leading-relaxed"><?= htmlspecialchars($default_weather['alert']) ?></p>
                    </div>
                </div>

                <!-- 7-Day Forecast + Crop Status + Chart -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    
                    <!-- 7-Day Forecast List -->
                    <div class="lg:col-span-2 glass-card p-6 border border-gray-100">
                        <h3 class="font-bold text-gray-800 text-base mb-4 flex items-center gap-2">
                            <i class="fa-solid fa-calendar-week text-[#2D6A4F]"></i> 7-Day Forecast
                        </h3>
                        <div class="space-y-3" id="forecastList">
                            <?php foreach($default_weather['forecast'] as $f): 
                                $color = $f['color'] ?? 'gray';
                            ?>
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl hover:bg-blue-50/40 transition">
                                <div class="w-20 font-bold text-gray-700 text-xs sm:text-sm"><?= $f['day'] ?></div>
                                <div class="w-10 text-center text-lg text-<?= $color ?>-500">
                                    <i class="fa-solid <?= $f['icon'] ?>"></i>
                                </div>
                                <div class="w-20 text-center text-xs font-bold text-blue-600 flex items-center justify-center gap-1">
                                    <i class="fa-solid fa-droplet text-[10px]"></i> <?= $f['rain'] ?>%
                                </div>
                                <div class="flex items-center gap-3 font-semibold text-xs sm:text-sm">
                                    <span class="text-gray-900 w-8 text-right"><?= $f['temp_h'] ?>°</span>
                                    <div class="w-20 h-2 bg-gray-200 rounded-full overflow-hidden hidden sm:block">
                                        <div class="h-full bg-gradient-to-r from-blue-400 to-orange-400 rounded-full" style="width:<?= min(100, max(20, ($f['temp_h']-15)*5)) ?>%"></div>
                                    </div>
                                    <span class="text-gray-400 w-8"><?= $f['temp_l'] ?>°</span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Right Column: Crop Status + Rainfall Chart -->
                    <div class="space-y-5">
                        <!-- Crop Weather Status Card -->
                        <div class="glass-card p-5 border border-gray-100">
                            <h3 class="font-bold text-gray-800 mb-3 border-b border-gray-100 pb-2 text-xs uppercase tracking-wider flex items-center gap-2">
                                <i class="fa-solid fa-seedling text-[#2D6A4F]"></i> Crop Weather Suitability
                            </h3>
                            <div class="space-y-3.5" id="cropStatusList">
                                <?php
                                $crops = $default_weather['crops'] ?? [
                                    ['crop'=>'Sugarcane','status'=>'Optimal','note'=>'Good growth phase. Maintain 10-day irrigation cycle.'],
                                    ['crop'=>'Tomato','status'=>'Warning','note'=>'High humidity increases late blight risk. Apply spray.']
                                ];
                                foreach ($crops as $item):
                                    $status = $item['status'];
                                    $sc = ($status === 'Optimal' || $status === 'Good') ? 'green' : ($status === 'Warning' ? 'red' : 'amber');
                                ?>
                                <div class="pb-2.5 border-b border-gray-50 last:border-0 last:pb-0">
                                    <div class="flex justify-between font-semibold text-xs mb-0.5">
                                        <span class="text-gray-900 font-bold"><?= htmlspecialchars($item['crop']) ?></span>
                                        <span class="text-<?= $sc ?>-700 text-[10px] font-bold bg-<?= $sc ?>-50 border border-<?= $sc ?>-200 px-2 py-0.5 rounded-md"><?= $status ?></span>
                                    </div>
                                    <p class="text-[11px] text-gray-500 leading-relaxed"><?= htmlspecialchars($item['note']) ?></p>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Rainfall Chart -->
                        <div class="glass-card p-5 border border-gray-100">
                            <h3 class="font-bold text-gray-800 mb-3 text-xs uppercase tracking-wider flex items-center gap-2">
                                <i class="fa-solid fa-chart-bar text-blue-500"></i> Rainfall — Past 7 Days (mm)
                            </h3>
                            <canvas id="rainChart" height="170"></canvas>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <script>
        const ALL_CITIES = <?= json_encode($all_cities, JSON_HEX_TAG) ?>;
        let rainChartInstance = null;

        function initRainChart(data, labels) {
            const ctx = document.getElementById('rainChart').getContext('2d');
            if (rainChartInstance) rainChartInstance.destroy();
            rainChartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: (labels && labels.length) ? labels : ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                    datasets: [{
                        label: 'Rainfall (mm)',
                        data: data || [0,0,0,0,0,0,0],
                        backgroundColor: 'rgba(59, 130, 246, 0.65)',
                        borderRadius: 6,
                        hoverBackgroundColor: 'rgba(29, 78, 216, 0.85)'
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, grid: { color: '#f3f4f6' }, ticks: { font: { size: 10 } } },
                        x: { grid: { display: false }, ticks: { font: { size: 10 } } }
                    }
                }
            });
        }

        initRainChart(<?= json_encode($default_weather['rain7']) ?>);

        // Auto-detect user's saved district / live weather on page load
        window.addEventListener('DOMContentLoaded', () => {
            autoFetchUserLocationWeather();
        });

        async function autoFetchUserLocationWeather() {
            try {
                const response = await fetch('../api/weather.php');
                const data = await response.json();
                if (data && data.success && data.weather) {
                    document.getElementById('cityInput').value = data.district;
                    updateWeatherUI(data.district, data.weather);
                }
            } catch (err) {
                console.log('Auto location fetch fallback:', err);
            }
        }

        function fetchGpsWeather() {
            if (!navigator.geolocation) {
                alert('Geolocation is not supported by your browser.');
                return;
            }
            const gpsIcon = document.getElementById('gpsIcon');
            gpsIcon.className = 'fa-solid fa-spinner fa-spin text-sm';
            navigator.geolocation.getCurrentPosition(async (pos) => {
                try {
                    const { latitude, longitude } = pos.coords;
                    const response = await fetch(`../api/weather.php?lat=${latitude}&lon=${longitude}`);
                    const data = await response.json();
                    gpsIcon.className = 'fa-solid fa-location-crosshairs text-sm';
                    if (data && data.success && data.weather) {
                        document.getElementById('cityInput').value = data.district;
                        updateWeatherUI(data.district, data.weather);
                    }
                } catch (err) {
                    gpsIcon.className = 'fa-solid fa-location-crosshairs text-sm';
                    alert('Could not fetch GPS weather. Please try searching by city.');
                }
            }, () => {
                gpsIcon.className = 'fa-solid fa-location-crosshairs text-sm';
                alert('Location permission denied. Please search your city or district manually.');
            }, { timeout: 8000 });
        }

        async function fetchCityWeather() {
            const input = document.getElementById('cityInput').value.trim();
            if (!input) return;

            const btn = document.getElementById('getWeatherBtn');
            const icon = document.getElementById('btnIcon');
            const txt = document.getElementById('btnText');

            icon.className = 'fa-solid fa-spinner fa-spin text-sm';
            txt.textContent = 'Loading...';
            btn.disabled = true;

            try {
                const response = await fetch(`../api/weather.php?district=${encodeURIComponent(input)}`);
                const data = await response.json();

                icon.className = 'fa-solid fa-cloud-sun text-sm';
                txt.textContent = 'Get Weather';
                btn.disabled = false;

                if (data && data.success && data.weather) {
                    updateWeatherUI(data.district, data.weather);
                } else {
                    alert(`Could not retrieve weather data for "${input}".`);
                }
            } catch (err) {
                console.error(err);
                icon.className = 'fa-solid fa-cloud-sun text-sm';
                txt.textContent = 'Get Weather';
                btn.disabled = false;
                alert('Connection error. Please try again.');
            }
        }

        function quickCity(city) {
            document.getElementById('cityInput').value = city;
            document.getElementById('citySuggestions').classList.add('hidden');
            fetchCityWeather();
        }

        // =========================================================
        // Indian States & Major Cities Dataset for Autocomplete
        // Triggered upon typing the 1st character
        // =========================================================
        const ALL_STATES_AND_CITIES = [
            // Indian States & UTs
            { name: 'Andhra Pradesh', type: 'State', sub: 'India' },
            { name: 'Arunachal Pradesh', type: 'State', sub: 'India' },
            { name: 'Assam', type: 'State', sub: 'India' },
            { name: 'Bihar', type: 'State', sub: 'India' },
            { name: 'Chhattisgarh', type: 'State', sub: 'India' },
            { name: 'Delhi', type: 'Union Territory', sub: 'India' },
            { name: 'Goa', type: 'State', sub: 'India' },
            { name: 'Gujarat', type: 'State', sub: 'India' },
            { name: 'Haryana', type: 'State', sub: 'India' },
            { name: 'Himachal Pradesh', type: 'State', sub: 'India' },
            { name: 'Jharkhand', type: 'State', sub: 'India' },
            { name: 'Karnataka', type: 'State', sub: 'India' },
            { name: 'Kerala', type: 'State', sub: 'India' },
            { name: 'Madhya Pradesh', type: 'State', sub: 'India' },
            { name: 'Maharashtra', type: 'State', sub: 'India' },
            { name: 'Manipur', type: 'State', sub: 'India' },
            { name: 'Meghalaya', type: 'State', sub: 'India' },
            { name: 'Mizoram', type: 'State', sub: 'India' },
            { name: 'Nagaland', type: 'State', sub: 'India' },
            { name: 'Odisha', type: 'State', sub: 'India' },
            { name: 'Punjab', type: 'State', sub: 'India' },
            { name: 'Rajasthan', type: 'State', sub: 'India' },
            { name: 'Sikkim', type: 'State', sub: 'India' },
            { name: 'Tamil Nadu', type: 'State', sub: 'India' },
            { name: 'Telangana', type: 'State', sub: 'India' },
            { name: 'Tripura', type: 'State', sub: 'India' },
            { name: 'Uttar Pradesh', type: 'State', sub: 'India' },
            { name: 'Uttarakhand', type: 'State', sub: 'India' },
            { name: 'West Bengal', type: 'State', sub: 'India' },

            // Key Cities & Agricultural Districts
            { name: 'Ahmedabad', type: 'City', sub: 'Gujarat' },
            { name: 'Amravati', type: 'City', sub: 'Maharashtra' },
            { name: 'Aurangabad', type: 'City', sub: 'Maharashtra' },
            { name: 'Bengaluru', type: 'City', sub: 'Karnataka' },
            { name: 'Bhopal', type: 'City', sub: 'Madhya Pradesh' },
            { name: 'Chandigarh', type: 'City', sub: 'Punjab / Haryana' },
            { name: 'Chennai', type: 'City', sub: 'Tamil Nadu' },
            { name: 'Coimbatore', type: 'City', sub: 'Tamil Nadu' },
            { name: 'Dehradun', type: 'City', sub: 'Uttarakhand' },
            { name: 'Dispur', type: 'City', sub: 'Assam' },
            { name: 'Gandhinagar', type: 'City', sub: 'Gujarat' },
            { name: 'Hyderabad', type: 'City', sub: 'Telangana' },
            { name: 'Indore', type: 'City', sub: 'Madhya Pradesh' },
            { name: 'Jaipur', type: 'City', sub: 'Rajasthan' },
            { name: 'Jodhpur', type: 'City', sub: 'Rajasthan' },
            { name: 'Kolhapur', type: 'City', sub: 'Maharashtra' },
            { name: 'Kolkata', type: 'City', sub: 'West Bengal' },
            { name: 'Lucknow', type: 'City', sub: 'Uttar Pradesh' },
            { name: 'Ludhiana', type: 'City', sub: 'Punjab' },
            { name: 'Madurai', type: 'City', sub: 'Tamil Nadu' },
            { name: 'Mumbai', type: 'City', sub: 'Maharashtra' },
            { name: 'Nagpur', type: 'City', sub: 'Maharashtra' },
            { name: 'Nashik', type: 'City', sub: 'Maharashtra' },
            { name: 'Patna', type: 'City', sub: 'Bihar' },
            { name: 'Pune', type: 'City', sub: 'Maharashtra' },
            { name: 'Rajkot', type: 'City', sub: 'Gujarat' },
            { name: 'Ranchi', type: 'City', sub: 'Jharkhand' },
            { name: 'Solapur', type: 'City', sub: 'Maharashtra' },
            { name: 'Surat', type: 'City', sub: 'Gujarat' },
            { name: 'Thane', type: 'City', sub: 'Maharashtra' },
            { name: 'Vadodara', type: 'City', sub: 'Gujarat' },
            { name: 'Varanasi', type: 'City', sub: 'Uttar Pradesh' },
            { name: 'Vijayawada', type: 'City', sub: 'Andhra Pradesh' },
            { name: 'Visakhapatnam', type: 'City', sub: 'Andhra Pradesh' }
        ];

        let selectedCityIndex = -1;

        function handleStateCityInput(query) {
            const list = document.getElementById('citySuggestions');
            const trimmed = query.trim();

            if (trimmed.length < 1) {
                list.classList.add('hidden');
                list.innerHTML = '';
                selectedCityIndex = -1;
                return;
            }

            const qLower = trimmed.toLowerCase();
            const matches = ALL_STATES_AND_CITIES.filter(item => 
                item.name.toLowerCase().startsWith(qLower) || item.name.toLowerCase().includes(qLower)
            );

            if (matches.length === 0) {
                list.classList.add('hidden');
                list.innerHTML = '';
                selectedCityIndex = -1;
                return;
            }

            list.innerHTML = matches.map((item, idx) => {
                const isState = item.type === 'State' || item.type === 'Union Territory';
                const iconClass = isState ? 'fa-map-location-dot text-emerald-600' : 'fa-location-dot text-[#2D6A4F]';
                const badgeBg = isState ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-blue-50 text-blue-700 border-blue-200';
                
                return `
                    <li id="city_sug_${idx}" 
                        onclick="selectStateCity('${item.name}')" 
                        class="px-3.5 py-2.5 hover:bg-emerald-50 cursor-pointer flex items-center justify-between transition-colors">
                        <div class="flex items-center gap-2.5">
                            <i class="fa-solid ${iconClass} text-sm"></i>
                            <span class="font-bold text-gray-800">${item.name}</span>
                        </div>
                        <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full border ${badgeBg}">${item.type}</span>
                    </li>
                `;
            }).join('');

            list.classList.remove('hidden');
            selectedCityIndex = -1;
        }

        function selectStateCity(val) {
            document.getElementById('cityInput').value = val;
            document.getElementById('citySuggestions').classList.add('hidden');
            fetchCityWeather();
        }

        function handleCityKeyDown(e) {
            const list = document.getElementById('citySuggestions');
            const items = list.querySelectorAll('li');

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (items.length === 0) return;
                selectedCityIndex = Math.min(selectedCityIndex + 1, items.length - 1);
                items.forEach((el, i) => {
                    if (i === selectedCityIndex) {
                        el.classList.add('bg-emerald-100');
                        el.scrollIntoView({ block: 'nearest' });
                    } else {
                        el.classList.remove('bg-emerald-100');
                    }
                });
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (items.length === 0) return;
                selectedCityIndex = Math.max(selectedCityIndex - 1, -1);
                items.forEach((el, i) => {
                    if (i === selectedCityIndex) {
                        el.classList.add('bg-emerald-100');
                        el.scrollIntoView({ block: 'nearest' });
                    } else {
                        el.classList.remove('bg-emerald-100');
                    }
                });
            } else if (e.key === 'Enter') {
                if (selectedCityIndex >= 0 && items[selectedCityIndex]) {
                    e.preventDefault();
                    items[selectedCityIndex].click();
                } else {
                    document.getElementById('citySuggestions').classList.add('hidden');
                    fetchCityWeather();
                }
            } else if (e.key === 'Escape') {
                list.classList.add('hidden');
            }
        }

        // Close suggestions dropdown when clicking outside
        document.addEventListener('click', function(e) {
            const wrapper = document.getElementById('citySearchWrapper');
            const list = document.getElementById('citySuggestions');
            if (wrapper && list && !wrapper.contains(e.target)) {
                list.classList.add('hidden');
            }
        });

        function updateWeatherUI(city, w) {
            const now = new Date().toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit', hour12: true });
            const forecast = w.forecast || [];

            const badge = document.getElementById('liveSourceBadge');
            if (badge) {
                if (w.is_live) {
                    badge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200';
                    badge.innerHTML = `<span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Live &bull; ${w.source || 'Open-Meteo'}`;
                } else {
                    badge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200';
                    badge.innerHTML = `<span class="w-2 h-2 rounded-full bg-amber-500"></span> ${w.source || 'Cached Estimate'}`;
                }
            }

            document.getElementById('heroLocation').textContent = city + ', ' + (w.state || 'India');
            document.getElementById('heroTime').textContent = 'As of ' + now + (w.is_live ? ' (Live Telemetry)' : '');
            document.getElementById('heroTemp').textContent = w.temp + '°';
            document.getElementById('heroDesc').textContent = w.desc;
            document.getElementById('heroFeels').textContent = 'Feels like ' + w.feels + '°C';
            if (forecast[0]) {
                document.getElementById('heroHL').innerHTML = 'H: ' + forecast[0].temp_h + '°&nbsp;&nbsp;L: ' + forecast[0].temp_l + '°';
            }

            document.getElementById('statHumidity').textContent = w.humidity + '%';
            document.getElementById('statWind').textContent = w.wind + ' km/h ' + (w.wind_dir || '');
            document.getElementById('statVisibility').textContent = (w.visibility || 10) + ' km';
            const uv = w.uv ?? 6;
            const uvLabel = uv >= 8 ? '(Very High)' : uv >= 6 ? '(High)' : uv >= 3 ? '(Moderate)' : '(Low)';
            document.getElementById('statUV').textContent = uv + ' ' + uvLabel;

            // Alert Box
            const alertBgMap = { danger: 'red', warning: 'amber', success: 'green', info: 'blue' };
            const ab = alertBgMap[w.alert_type] || 'blue';
            const alertEl = document.getElementById('farmingAlert');
            alertEl.className = `bg-${ab}-50 border-l-4 border-${ab}-500 rounded-r-2xl p-5 flex gap-4 shadow-sm items-start`;
            document.getElementById('alertIconBox').className = `w-11 h-11 bg-${ab}-100 rounded-xl flex items-center justify-center text-${ab}-600 text-xl shrink-0 mt-0.5`;
            document.getElementById('alertIconBox').innerHTML = `<i class="fa-solid fa-${w.alert_type === 'success' ? 'circle-check' : 'triangle-exclamation'}"></i>`;
            document.getElementById('alertTitle').className = `font-bold text-${ab}-900 text-base`;
            document.getElementById('alertTitle').textContent = 'Farming Advisory for ' + city;
            document.getElementById('alertBody').className = `text-${ab}-800 mt-1 text-xs sm:text-sm leading-relaxed`;
            document.getElementById('alertBody').textContent = w.alert || 'No active weather warnings.';

            // 7-day forecast
            const forecastList = document.getElementById('forecastList');
            forecastList.innerHTML = '';
            forecast.forEach(f => {
                const c = f.color || 'gray';
                const barWidth = Math.min(100, Math.max(20, (f.temp_h - 15) * 5));
                forecastList.innerHTML += `
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl hover:bg-blue-50/40 transition">
                        <div class="w-24 font-bold text-gray-700 text-xs sm:text-sm">${f.day}${f.date ? ` <span class="text-[10px] font-normal text-gray-400">${f.date}</span>` : ''}</div>
                        <div class="w-10 text-center text-lg text-${c}-500"><i class="fa-solid ${f.icon}"></i></div>
                        <div class="w-20 text-center text-xs font-bold text-blue-600 flex items-center justify-center gap-1">
                            <i class="fa-solid fa-droplet text-[10px]"></i> ${f.rain}%
                        </div>
                        <div class="flex items-center gap-3 font-semibold text-xs sm:text-sm">
                            <span class="text-gray-900 w-8 text-right">${f.temp_h}°</span>
                            <div class="w-20 h-2 bg-gray-200 rounded-full overflow-hidden hidden sm:block">
                                <div class="h-full bg-gradient-to-r from-blue-400 to-orange-400 rounded-full" style="width:${barWidth}%"></div>
                            </div>
                            <span class="text-gray-400 w-8">${f.temp_l}°</span>
                        </div>
                    </div>`;
            });

            // Crop Status List
            const cropList = document.getElementById('cropStatusList');
            const crops = w.crops || [
                { crop: 'Wheat', status: 'Optimal', note: 'Temperature favorable for growth.' }
            ];
            cropList.innerHTML = crops.map(item => {
                const status = item.status;
                const sc = (status === 'Optimal' || status === 'Good') ? 'green' : (status === 'Warning' ? 'red' : 'amber');
                return `
                    <div class="pb-2.5 border-b border-gray-50 last:border-0 last:pb-0">
                        <div class="flex justify-between font-semibold text-xs mb-0.5">
                            <span class="text-gray-900 font-bold">${item.crop}</span>
                            <span class="text-${sc}-700 text-[10px] font-bold bg-${sc}-50 border border-${sc}-200 px-2 py-0.5 rounded-md">${status}</span>
                        </div>
                        <p class="text-[11px] text-gray-500 leading-relaxed">${item.note}</p>
                    </div>`;
            }).join('');

            // Rain Chart
            initRainChart(w.rain7 || [0,0,0,0,0,0,0], w.rain7_labels);
        }
    </script>
</body>
</html>
