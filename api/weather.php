<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method. Only GET is allowed.']);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

// ── Helper: HTTP GET via cURL with safe timeout ─────────────────
function weatherHttpGet(string $url, int $timeout = 6): ?array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT      => 'KisanSeva-SASMF/1.0',
    ]);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (!$res || $code >= 400) {
        return null;
    }
    $decoded = json_decode($res, true);
    return is_array($decoded) ? $decoded : null;
}

// ── Helper: Map WMO weather code to description, FA icon & color ─
function mapWmoCode(int $code, int $isDay = 1): array {
    return match (true) {
        $code === 0                  => [$isDay ? 'Clear Sky' : 'Clear Night', $isDay ? 'fa-sun' : 'fa-moon', 'yellow'],
        $code === 1                  => ['Mainly Clear', $isDay ? 'fa-sun' : 'fa-moon', 'yellow'],
        $code === 2                  => ['Partly Cloudy', 'fa-cloud-sun', 'yellow'],
        $code === 3                  => ['Overcast', 'fa-cloud', 'gray'],
        in_array($code, [45, 48])    => ['Foggy', 'fa-smog', 'gray'],
        in_array($code, [51, 53, 55])=> ['Light Drizzle', 'fa-cloud-rain', 'blue'],
        in_array($code, [56, 57])    => ['Freezing Drizzle', 'fa-cloud-rain', 'blue'],
        in_array($code, [61, 80])    => ['Light Rain', 'fa-cloud-rain', 'blue'],
        in_array($code, [63, 81])    => ['Moderate Rain', 'fa-cloud-rain', 'blue'],
        in_array($code, [65, 82])    => ['Heavy Rain', 'fa-cloud-showers-heavy', 'blue'],
        in_array($code, [66, 67])    => ['Freezing Rain', 'fa-cloud-showers-heavy', 'blue'],
        in_array($code, [71, 73, 75, 77, 85, 86]) => ['Snow / Hail', 'fa-snowflake', 'blue'],
        in_array($code, [95, 96, 99])=> ['Thunderstorm', 'fa-cloud-bolt', 'indigo'],
        default                      => ['Partly Cloudy', 'fa-cloud-sun', 'yellow'],
    };
}

// ── Helper: Compass direction from wind degrees ──────────────────
function degreesToCompass(?float $deg): string {
    if ($deg === null) return 'NW';
    $dirs = ['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'];
    return $dirs[(int)round($deg / 45) % 8];
}

// ── Helper: Build agricultural advisory & crop suitability ───────
function buildAgroAdvisory(string $place, float $temp, int $hum, float $wind, int $rainProbToday, int $rainProbTomorrow, array $userCrops = []): array {
    $alertMsg  = "Favorable weather conditions in {$place} ({$temp}°C, {$hum}% humidity). Ideal for regular field work and scheduled irrigation.";
    $alertType = 'success';

    if ($rainProbToday >= 65 || $rainProbTomorrow >= 65) {
        $peakProb = max($rainProbToday, $rainProbTomorrow);
        $when     = ($rainProbToday >= 65) ? 'Today' : 'Tomorrow';
        $alertMsg  = "Rain Alert ({$peakProb}% chance {$when}) — Postpone pesticide/fertilizer spraying for 24–48 hours and ensure proper field drainage.";
        $alertType = 'danger';
    } elseif ($temp >= 38) {
        $alertMsg  = "Extreme Heat Advisory ({$temp}°C) — Irrigate crops early morning or evening to prevent heat stress and evaporation loss.";
        $alertType = 'danger';
    } elseif ($temp <= 10) {
        $alertMsg  = "Cold / Frost Advisory ({$temp}°C) — Provide light evening irrigation and mulching to protect sensitive seedlings from frost injury.";
        $alertType = 'warning';
    } elseif ($hum >= 80) {
        $alertMsg  = "High Humidity Alert ({$hum}%) — Elevated fungal & blight risk. Inspect lower leaves and avoid over-irrigation.";
        $alertType = 'warning';
    } elseif ($wind >= 28) {
        $alertMsg  = "High Wind Advisory ({$wind} km/h) — Avoid foliar spraying to prevent drift; support tall crops like banana or sugarcane.";
        $alertType = 'warning';
    }

    $cropList = [];
    if (!empty($userCrops)) {
        foreach (array_slice($userCrops, 0, 3) as $cName) {
            $cName = trim($cName);
            if ($cName === '') continue;
            if ($rainProbToday >= 65 || $rainProbTomorrow >= 65) {
                $cropList[] = ['crop' => $cName, 'status' => 'Caution', 'note' => 'Hold spraying & check water drainage before rain.'];
            } elseif ($hum >= 80) {
                $cropList[] = ['crop' => $cName, 'status' => 'Warning', 'note' => "Humidity at {$hum}% raises fungal disease risk. Monitor leaves closely."];
            } elseif ($temp >= 38) {
                $cropList[] = ['crop' => $cName, 'status' => 'Warning', 'note' => "High heat ({$temp}°C). Schedule drip/light irrigation in evening."];
            } else {
                $cropList[] = ['crop' => $cName, 'status' => 'Optimal', 'note' => "Current temp ({$temp}°C) & humidity ({$hum}%) are favorable for growth."];
            }
        }
    }

    if (empty($cropList)) {
        if ($rainProbToday >= 60 || $rainProbTomorrow >= 60) {
            $cropList = [
                ['crop' => 'Paddy / Sugarcane', 'status' => 'Optimal', 'note' => 'Incoming rainfall supports moisture demand. Clear bunds for excess runoff.'],
                ['crop' => 'Tomato / Vegetables', 'status' => 'Warning', 'note' => 'Wet foliage increases blight risk. Hold spraying until dry spell.'],
            ];
        } elseif ($temp >= 36) {
            $cropList = [
                ['crop' => 'Cotton / Millets', 'status' => 'Good', 'note' => 'Warm-season crops tolerate heat well; maintain soil moisture.'],
                ['crop' => 'Leafy Vegetables', 'status' => 'Warning', 'note' => "Heat stress risk at {$temp}°C. Irrigate early morning or use shade net."],
            ];
        } elseif ($temp <= 18) {
            $cropList = [
                ['crop' => 'Wheat / Mustard', 'status' => 'Optimal', 'note' => "Cool weather ({$temp}°C) is ideal for Rabi grain filling & pod development."],
                ['crop' => 'Onion / Potato', 'status' => 'Good', 'note' => $hum >= 75 ? 'Watch for morning dew/blight; ensure good air flow.' : 'Favorable cool, dry conditions for bulb/tuber growth.'],
            ];
        } else {
            $cropList = [
                ['crop' => 'Wheat / Maize', 'status' => 'Optimal', 'note' => "Balanced temperature ({$temp}°C) and humidity ({$hum}%) support healthy growth."],
                ['crop' => 'Vegetables / Pulses', 'status' => 'Good', 'note' => 'Suitable conditions for field intercultural operations and spraying.'],
            ];
        }
    }

    return [$alertMsg, $alertType, $cropList];
}

// ── State name -> primary representative city for geocoding ──────
$stateCapitalMap = [
    'andhra pradesh'    => 'Vijayawada',
    'arunachal pradesh' => 'Itanagar',
    'assam'             => 'Guwahati',
    'bihar'             => 'Patna',
    'chhattisgarh'      => 'Raipur',
    'delhi'             => 'New Delhi',
    'goa'               => 'Panaji',
    'gujarat'           => 'Gandhinagar',
    'haryana'           => 'Karnal',
    'himachal pradesh'  => 'Shimla',
    'jharkhand'         => 'Ranchi',
    'karnataka'         => 'Bengaluru',
    'kerala'            => 'Kochi',
    'madhya pradesh'    => 'Bhopal',
    'maharashtra'       => 'Pune',
    'manipur'           => 'Imphal',
    'meghalaya'         => 'Shillong',
    'mizoram'           => 'Aizawl',
    'nagaland'          => 'Kohima',
    'odisha'            => 'Bhubaneswar',
    'punjab'            => 'Ludhiana',
    'rajasthan'         => 'Jaipur',
    'sikkim'            => 'Gangtok',
    'tamil nadu'        => 'Coimbatore',
    'telangana'         => 'Hyderabad',
    'tripura'           => 'Agartala',
    'uttar pradesh'     => 'Lucknow',
    'uttarakhand'       => 'Dehradun',
    'west bengal'       => 'Kolkata',
];

// ── Inputs ───────────────────────────────────────────────────────
$lat = (isset($_GET['lat']) && $_GET['lat'] !== '') ? floatval($_GET['lat']) : null;
$lon = (isset($_GET['lon']) && $_GET['lon'] !== '') ? floatval($_GET['lon']) : null;

$rawDistrict = isset($_GET['district']) && trim($_GET['district']) !== '' ? trim($_GET['district']) : null;
$rawState    = isset($_GET['state']) && trim($_GET['state']) !== '' ? trim($_GET['state']) : null;

$district = $rawDistrict ? htmlspecialchars(strip_tags($rawDistrict)) : null;
$state    = $rawState ? htmlspecialchars(strip_tags($rawState)) : null;

// Load logged-in farmer's crops & saved district if available
$userCrops = [];
$sessionDistrict = !empty($_SESSION['district']) ? trim($_SESSION['district']) : null;
$sessionState    = !empty($_SESSION['state']) ? trim($_SESSION['state']) : null;

if (!empty($_SESSION['user_id'])) {
    try {
        $db = DB::getInstance();
        $prof = $db->fetchOne("SELECT district, state, primary_crops FROM farmer_profiles WHERE user_id = ?", [$_SESSION['user_id']]);
        if ($prof) {
            if (!$sessionDistrict && !empty($prof['district'])) $sessionDistrict = trim($prof['district']);
            if (!$sessionState && !empty($prof['state']))       $sessionState    = trim($prof['state']);
            if (!empty($prof['primary_crops'])) {
                $userCrops = array_filter(array_map('trim', explode(',', $prof['primary_crops'])));
            }
        }
    } catch (Exception $e) {}
}

// Auto-resolve location when no explicit query/GPS is supplied
if ($district === null && $lat === null && $lon === null) {
    if ($sessionDistrict) {
        $district = $sessionDistrict;
        $state    = $sessionState ?: $state;
    } else {
        $ip_data = weatherHttpGet("http://ip-api.com/json/", 3);
        if ($ip_data && ($ip_data['status'] ?? '') === 'success') {
            $district = $ip_data['city'] ?? 'Pune';
            $state    = $ip_data['regionName'] ?? 'Maharashtra';
            $lat      = isset($ip_data['lat']) ? floatval($ip_data['lat']) : null;
            $lon      = isset($ip_data['lon']) ? floatval($ip_data['lon']) : null;
        }
    }
    if (!$district && $lat === null) {
        $district = 'Pune';
        $state    = 'Maharashtra';
    }
}

$wdata = null;
$wkey  = $district ?: 'Current Location';

// ================================================================
// 1. LIVE OPEN-METEO GEOCODING + WEATHER FORECAST (FREE, REAL-TIME)
// ================================================================
$searchQuery = $district;
$searchedStateOnly = false;
if ($searchQuery && isset($stateCapitalMap[strtolower($searchQuery)])) {
    $searchedStateOnly = true;
    $state       = ucwords(strtolower($searchQuery));
    $searchQuery = $stateCapitalMap[strtolower($searchQuery)];
}

if ($lat === null || $lon === null) {
    $geoUrl = "https://geocoding-api.open-meteo.com/v1/search?name=" . urlencode($searchQuery ?: 'Pune') . "&count=5&countryCode=IN&format=json";
    $geoRes = weatherHttpGet($geoUrl, 5);
    if (empty($geoRes['results'])) {
        // Fallback without countryCode restriction
        $geoRes = weatherHttpGet("https://geocoding-api.open-meteo.com/v1/search?name=" . urlencode($searchQuery ?: 'Pune') . "&count=5&format=json", 5);
    }

    if (!empty($geoRes['results'])) {
        $chosen = $geoRes['results'][0];
        if ($state) {
            foreach ($geoRes['results'] as $cand) {
                if (stripos($cand['admin1'] ?? '', $state) !== false) {
                    $chosen = $cand;
                    break;
                }
            }
        }
        $lat   = floatval($chosen['latitude']);
        $lon   = floatval($chosen['longitude']);
        $wkey  = $searchedStateOnly ? ($chosen['name'] . " ({$state})") : ($chosen['name'] ?? $wkey);
        $state = $chosen['admin1'] ?? ($state ?: 'India');
    }
} elseif (!$district) {
    // Reverse geocode lat/lon via Nominatim-free Open-Meteo or BigDataCloud if GPS used
    $rev = weatherHttpGet("https://api.bigdatacloud.net/data/reverse-geocode-client?latitude={$lat}&longitude={$lon}&localityLanguage=en", 4);
    if ($rev) {
        $wkey  = $rev['city'] ?: ($rev['locality'] ?: 'My GPS Location');
        $state = $rev['principalSubdivision'] ?: ($state ?: 'India');
    } else {
        $wkey = 'My GPS Location';
    }
}

if ($lat !== null && $lon !== null) {
    $omUrl = "https://api.open-meteo.com/v1/forecast"
           . "?latitude={$lat}&longitude={$lon}"
           . "&current=temperature_2m,relative_humidity_2m,apparent_temperature,is_day,weather_code,wind_speed_10m,wind_direction_10m,visibility,uv_index"
           . "&daily=weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,precipitation_probability_max,uv_index_max"
           . "&past_days=6&forecast_days=7&timezone=Asia%2FKolkata";

    $om = weatherHttpGet($omUrl, 6);
    if ($om && isset($om['current']) && isset($om['daily']['time'])) {
        $cur   = $om['current'];
        $daily = $om['daily'];

        $temp  = (int)round($cur['temperature_2m']);
        $feels = (int)round($cur['apparent_temperature'] ?? $temp);
        $hum   = (int)round($cur['relative_humidity_2m'] ?? 60);
        $wind  = round($cur['wind_speed_10m'] ?? 10, 1);
        $wdir  = degreesToCompass(isset($cur['wind_direction_10m']) ? floatval($cur['wind_direction_10m']) : null);
        $vis   = isset($cur['visibility']) ? round($cur['visibility'] / 1000, 1) : 10;
        $isDay = (int)($cur['is_day'] ?? 1);
        $wcode = (int)($cur['weather_code'] ?? 0);

        [$desc] = mapWmoCode($wcode, $isDay);

        // Today sits at index 6 (after 6 past days: 0..5)
        $todayIdx = 6;
        $todayMaxUv = isset($daily['uv_index_max'][$todayIdx]) ? (int)round($daily['uv_index_max'][$todayIdx]) : 6;
        $curUv      = isset($cur['uv_index']) ? (int)round($cur['uv_index']) : $todayMaxUv;
        $uvDisplay  = $isDay ? max($curUv, 1) : $todayMaxUv;

        // Past 7 days rainfall (indices 0..6)
        $rain7       = [];
        $rain7Labels = [];
        for ($i = 0; $i <= 6; $i++) {
            $rain7[]       = round(floatval($daily['precipitation_sum'][$i] ?? 0), 1);
            $ts            = strtotime($daily['time'][$i] ?? 'today');
            $rain7Labels[] = ($i === 6) ? 'Today' : date('D', $ts);
        }

        // Next 7 days forecast (indices 6..12)
        $forecast = [];
        $totalDays = count($daily['time']);
        for ($i = $todayIdx; $i < min($todayIdx + 7, $totalDays); $i++) {
            $dCode = (int)($daily['weather_code'][$i] ?? 0);
            [$dDesc, $dIcon, $dColor] = mapWmoCode($dCode, 1);
            $ts = strtotime($daily['time'][$i]);
            $forecast[] = [
                'day'    => ($i === $todayIdx) ? 'Today' : date('D', $ts),
                'date'   => date('d M', $ts),
                'icon'   => $dIcon,
                'color'  => $dColor,
                'desc'   => $dDesc,
                'temp_h' => (int)round($daily['temperature_2m_max'][$i] ?? $temp + 2),
                'temp_l' => (int)round($daily['temperature_2m_min'][$i] ?? $temp - 5),
                'rain'   => (int)round($daily['precipitation_probability_max'][$i] ?? 0),
            ];
        }

        $rainProbToday    = $forecast[0]['rain'] ?? 0;
        $rainProbTomorrow = $forecast[1]['rain'] ?? 0;
        [$alertMsg, $alertType, $crops] = buildAgroAdvisory($wkey, $temp, $hum, $wind, $rainProbToday, $rainProbTomorrow, $userCrops);

        $wdata = [
            'state'        => $state ?: 'India',
            'lat'          => $lat,
            'lon'          => $lon,
            'temp'         => $temp,
            'feels'        => $feels,
            'desc'         => $desc,
            'humidity'     => $hum,
            'wind'         => $wind,
            'wind_dir'     => $wdir,
            'visibility'   => $vis,
            'uv'           => $uvDisplay,
            'uv_label'     => $isDay ? 'Current UV' : "Today's Peak UV",
            'alert'        => $alertMsg,
            'alert_type'   => $alertType,
            'forecast'     => $forecast,
            'rain7'        => $rain7,
            'rain7_labels' => $rain7Labels,
            'crops'        => $crops,
            'source'       => 'Open-Meteo Live',
            'observed_at'  => $cur['time'] ?? date('c'),
            'is_live'      => true,
        ];
    }
}

// ================================================================
// 2. OPTIONAL OPENWEATHERMAP FALLBACK (If API key is configured)
// ================================================================
if (!$wdata && defined('OPENWEATHER_API_KEY') && !in_array(trim(OPENWEATHER_API_KEY), ['', 'your_api_key_here', '5d86349e0b91d4114d964d809e790cdf'], true)) {
    $apiKey = trim(OPENWEATHER_API_KEY);
    $url = ($lat !== null && $lon !== null)
        ? "https://api.openweathermap.org/data/2.5/weather?lat={$lat}&lon={$lon}&units=metric&appid={$apiKey}"
        : "https://api.openweathermap.org/data/2.5/weather?q=" . urlencode(($district ?: 'Pune') . ',IN') . "&units=metric&appid={$apiKey}";

    $ow_data = weatherHttpGet($url, 5);
    if ($ow_data && isset($ow_data['cod']) && (int)$ow_data['cod'] === 200) {
        $wkey  = $ow_data['name'] ?? $wkey;
        $temp  = (int)round($ow_data['main']['temp']);
        $feels = (int)round($ow_data['main']['feels_like']);
        $hum   = (int)$ow_data['main']['humidity'];
        $wind  = round(($ow_data['wind']['speed'] ?? 0) * 3.6, 1);
        $wdir  = degreesToCompass(isset($ow_data['wind']['deg']) ? floatval($ow_data['wind']['deg']) : null);
        $desc  = ucfirst($ow_data['weather'][0]['description'] ?? 'Clear');
        [$alertMsg, $alertType, $crops] = buildAgroAdvisory($wkey, $temp, $hum, $wind, 10, 10, $userCrops);

        $wdata = [
            'state'        => $state ?: 'India',
            'temp'         => $temp,
            'feels'        => $feels,
            'desc'         => $desc,
            'humidity'     => $hum,
            'wind'         => $wind,
            'wind_dir'     => $wdir,
            'visibility'   => round(($ow_data['visibility'] ?? 10000) / 1000, 1),
            'uv'           => 6,
            'alert'        => $alertMsg,
            'alert_type'   => $alertType,
            'forecast'     => [
                ['day' => 'Today', 'icon' => 'fa-cloud-sun', 'color' => 'yellow', 'temp_h' => $temp + 2, 'temp_l' => $temp - 5, 'rain' => 10],
                ['day' => date('D', strtotime('+1 day')), 'icon' => 'fa-sun', 'color' => 'yellow', 'temp_h' => $temp + 3, 'temp_l' => $temp - 4, 'rain' => 0],
                ['day' => date('D', strtotime('+2 days')), 'icon' => 'fa-cloud-sun', 'color' => 'yellow', 'temp_h' => $temp + 1, 'temp_l' => $temp - 5, 'rain' => 15],
                ['day' => date('D', strtotime('+3 days')), 'icon' => 'fa-cloud', 'color' => 'gray', 'temp_h' => $temp, 'temp_l' => $temp - 6, 'rain' => 20],
                ['day' => date('D', strtotime('+4 days')), 'icon' => 'fa-sun', 'color' => 'yellow', 'temp_h' => $temp + 2, 'temp_l' => $temp - 4, 'rain' => 5],
                ['day' => date('D', strtotime('+5 days')), 'icon' => 'fa-sun', 'color' => 'yellow', 'temp_h' => $temp + 3, 'temp_l' => $temp - 4, 'rain' => 0],
                ['day' => date('D', strtotime('+6 days')), 'icon' => 'fa-cloud-sun', 'color' => 'yellow', 'temp_h' => $temp + 2, 'temp_l' => $temp - 5, 'rain' => 10],
            ],
            'rain7'        => [0, 0, 0, 0, 0, 0, 0],
            'rain7_labels' => array_map(fn($d) => $d === 0 ? 'Today' : date('D', strtotime("-{$d} days")), range(6, 0, -1)),
            'crops'        => $crops,
            'source'       => 'OpenWeatherMap Live',
            'observed_at'  => date('c'),
            'is_live'      => true,
        ];
    }
}

// ================================================================
// 3. OFFLINE AGRO-METEOROLOGICAL FALLBACK (Only when offline)
// ================================================================
if (!$wdata) {
    $weather_database = [
        'Gandhinagar'=> ['lat'=>23.21,'lon'=>72.63,'state'=>'Gujarat','temp'=>24,'feels'=>24,'desc'=>'Clear Sky','humidity'=>48,'wind'=>10,'wind_dir'=>'NW','visibility'=>10,'uv'=>6,'alert'=>'Favorable weather for field operations in Gandhinagar & North Gujarat. Maintain irrigation schedule.','alert_type'=>'success','forecast'=>[['day'=>'Today','icon'=>'fa-sun','color'=>'yellow','temp_h'=>29,'temp_l'=>16,'rain'=>0],['day'=>date('D',strtotime('+1 day')),'icon'=>'fa-sun','color'=>'yellow','temp_h'=>30,'temp_l'=>16,'rain'=>0],['day'=>date('D',strtotime('+2 days')),'icon'=>'fa-cloud-sun','color'=>'yellow','temp_h'=>29,'temp_l'=>15,'rain'=>5],['day'=>date('D',strtotime('+3 days')),'icon'=>'fa-sun','color'=>'yellow','temp_h'=>28,'temp_l'=>15,'rain'=>0],['day'=>date('D',strtotime('+4 days')),'icon'=>'fa-sun','color'=>'yellow','temp_h'=>29,'temp_l'=>16,'rain'=>0],['day'=>date('D',strtotime('+5 days')),'icon'=>'fa-sun','color'=>'yellow','temp_h'=>30,'temp_l'=>17,'rain'=>0],['day'=>date('D',strtotime('+6 days')),'icon'=>'fa-cloud-sun','color'=>'yellow','temp_h'=>29,'temp_l'=>16,'rain'=>5]],'rain7'=>[0,0,0,0,0,0,0],'crops'=>[['crop'=>'Wheat','status'=>'Optimal','note'=>'Cool dry conditions favorable for Rabi vegetative growth.'],['crop'=>'Cotton','status'=>'Good','note'=>'Dry weather ideal for boll picking.']]],
        'Pune'       => ['lat'=>18.52,'lon'=>73.85,'state'=>'Maharashtra','temp'=>22,'feels'=>23,'desc'=>'Clear Sky','humidity'=>68,'wind'=>8,'wind_dir'=>'W','visibility'=>10,'uv'=>6,'alert'=>'Clear and pleasant weather in Pune. Ideal for field operations and morning irrigation.','alert_type'=>'success','forecast'=>[['day'=>'Today','icon'=>'fa-sun','color'=>'yellow','temp_h'=>29,'temp_l'=>16,'rain'=>0],['day'=>date('D',strtotime('+1 day')),'icon'=>'fa-sun','color'=>'yellow','temp_h'=>30,'temp_l'=>16,'rain'=>0],['day'=>date('D',strtotime('+2 days')),'icon'=>'fa-cloud-sun','color'=>'yellow','temp_h'=>29,'temp_l'=>17,'rain'=>5],['day'=>date('D',strtotime('+3 days')),'icon'=>'fa-cloud-sun','color'=>'yellow','temp_h'=>28,'temp_l'=>16,'rain'=>10],['day'=>date('D',strtotime('+4 days')),'icon'=>'fa-sun','color'=>'yellow','temp_h'=>30,'temp_l'=>16,'rain'=>0],['day'=>date('D',strtotime('+5 days')),'icon'=>'fa-sun','color'=>'yellow','temp_h'=>31,'temp_l'=>17,'rain'=>0],['day'=>date('D',strtotime('+6 days')),'icon'=>'fa-sun','color'=>'yellow','temp_h'=>30,'temp_l'=>16,'rain'=>0]],'rain7'=>[0,0,0,0,0,0,0],'crops'=>[['crop'=>'Sugarcane','status'=>'Optimal','note'=>'Good growth phase. Maintain 10-day irrigation cycle.'],['crop'=>'Wheat','status'=>'Optimal','note'=>'Cool nights ideal for tillering & crop health.']]],
    ];

    $lookupKey = $district ?: 'Pune';
    if (isset($weather_database[ucfirst(strtolower($lookupKey))])) {
        $wkey  = ucfirst(strtolower($lookupKey));
        $wdata = $weather_database[$wkey];
    } else {
        $wkey  = ucwords(strtolower($lookupKey));
        $wdata = $weather_database['Pune'];
        $wdata['state'] = $state ?: 'India';
    }
    $wdata['rain7_labels'] = array_map(fn($d) => $d === 0 ? 'Today' : date('D', strtotime("-{$d} days")), range(6, 0, -1));
    $wdata['source']  = 'Offline Fallback';
    $wdata['is_live'] = false;
}

// Save to DB cache
try {
    $db = DB::getInstance();
    $existing = $db->fetchOne("SELECT id FROM weather_alerts WHERE district = ?", [$wkey]);
    $payloadWeather  = json_encode(['temp' => $wdata['temp'], 'feels' => $wdata['feels'], 'humidity' => $wdata['humidity'], 'wind' => $wdata['wind'], 'uv' => $wdata['uv']]);
    $payloadForecast = json_encode($wdata['forecast']);
    $payloadAlerts   = json_encode(['alert' => $wdata['alert'], 'type' => $wdata['alert_type']]);

    if ($existing) {
        $db->execute(
            "UPDATE weather_alerts SET state = ?, weather_data = ?, forecast_data = ?, alerts = ?, updated_at = NOW() WHERE id = ?",
            [$wdata['state'] ?? $state, $payloadWeather, $payloadForecast, $payloadAlerts, $existing['id']]
        );
    } else {
        $db->execute(
            "INSERT INTO weather_alerts (state, district, weather_data, forecast_data, alerts) VALUES (?, ?, ?, ?, ?)",
            [$wdata['state'] ?? $state, $wkey, $payloadWeather, $payloadForecast, $payloadAlerts]
        );
    }
} catch (Exception $e) {
    error_log("Failed to cache weather alert: " . $e->getMessage());
}

echo json_encode([
    'success'  => true,
    'district' => $wkey,
    'state'    => $wdata['state'] ?? ($state ?: 'India'),
    'weather'  => $wdata,
]);
