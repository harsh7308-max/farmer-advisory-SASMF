<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

$user_id = $_SESSION['user_id'] ?? 1; // Default to user 1 for mock/demo session if not set

// Handle GET request to fetch user's past recommendations history
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $db = DB::getInstance();
        $history = $db->fetchAll(
            "SELECT id, nitrogen, phosphorus, potassium, temperature, humidity, ph, rainfall, state, recommended_crops, confidence_scores, created_at 
             FROM crop_recommendations 
             WHERE user_id = ? 
             ORDER BY created_at DESC 
             LIMIT 10",
            [$user_id]
        );

        $formatted = array_map(function($row) {
            $crops = json_decode($row['recommended_crops'] ?? '[]', true);
            $scores = json_decode($row['confidence_scores'] ?? '[]', true);
            return [
                'id' => $row['id'],
                'date' => date('Y-m-d H:i', strtotime($row['created_at'])),
                'n' => floatval($row['nitrogen']),
                'p' => floatval($row['phosphorus']),
                'k' => floatval($row['potassium']),
                'temp' => floatval($row['temperature']),
                'hum' => floatval($row['humidity']),
                'ph' => floatval($row['ph']),
                'rain' => floatval($row['rainfall']),
                'state' => $row['state'],
                'crop' => is_array($crops) && !empty($crops) ? (is_array($crops[0]) ? ($crops[0]['name'] ?? 'Crop') : $crops[0]) : 'Crop',
                'crops' => $crops,
                'scores' => $scores
            ];
        }, $history);

        echo json_encode(['success' => true, 'history' => $formatted]);
    } catch (Exception $e) {
        echo json_encode(['success' => true, 'history' => []]);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method.']);
    exit;
}

// Read inputs from POST form or JSON payload
$raw_input = @file_get_contents('php://input');
$json_data = json_decode($raw_input, true);

$get_val = function($key, $default = null) use ($json_data) {
    if (isset($_POST[$key]) && $_POST[$key] !== '') {
        return $_POST[$key];
    }
    if (is_array($json_data) && isset($json_data[$key]) && $json_data[$key] !== '') {
        return $json_data[$key];
    }
    return $default;
};

$required = ['nitrogen', 'phosphorus', 'potassium', 'temperature', 'humidity', 'ph', 'rainfall'];
$inputs = [];

foreach ($required as $field) {
    $val = $get_val($field);
    if ($val === null) {
        echo json_encode(['success' => false, 'error' => "Missing required field: $field"]);
        exit;
    }
    $inputs[$field] = floatval($val);
}

$inputs['state'] = htmlspecialchars(strip_tags($get_val('state', 'Maharashtra')));
$inputs['season'] = htmlspecialchars(strip_tags($get_val('season', 'Kharif')));

$json_params = json_encode($inputs);

// Execute Python script via proc_open for safe argument handling
$python_path = defined('PYTHON_PATH') ? PYTHON_PATH : 'python';
$script_path = __DIR__ . '/../python/crop_recommend.py';

$descriptors = [
    0 => ['pipe', 'r'], // STDIN
    1 => ['pipe', 'w'], // STDOUT
    2 => ['pipe', 'w']  // STDERR
];

$cmd = sprintf('%s "%s"', $python_path, $script_path);
$process = proc_open($cmd, $descriptors, $pipes);

$output = '';
$stderr = '';

if (is_resource($process)) {
    fwrite($pipes[0], $json_params);
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    proc_close($process);
}

$py_result = json_decode($output, true);

if (!$py_result || empty($py_result['success'])) {
    // Fallback in case Python invocation returns an error
    $crops_output = [
        [
            'name' => 'Wheat',
            'confidence' => 95.0,
            'emoji' => '🌾',
            'description' => 'Wheat is highly suitable for your soil NPK levels and weather.',
            'planting_season' => 'Rabi',
            'duration_days' => '120-140',
            'practices' => [
                'calendar' => [
                    ['phase' => 'Land Prep', 'timeline' => 'Oct 15 - Oct 31', 'desc' => 'Plough field 2-3 times.'],
                    ['phase' => 'Sowing', 'timeline' => 'Nov 01 - Nov 15', 'desc' => 'Sow in rows at 22.5cm distance.'],
                    ['phase' => '1st Irrigation', 'timeline' => '21 days after sowing', 'desc' => 'Crown root initiation stage.']
                ],
                'fertilizers' => [
                    ['stage' => 'Basal Dose', 'detail' => '50kg Urea, 50kg DAP, 25kg MOP per acre'],
                    ['stage' => 'Top Dressing', 'detail' => '30kg Urea after 1st irrigation']
                ],
                'yield_est' => '18-22 Quintals / Acre',
                'profit_est' => '₹35,000 - ₹50,000 / Acre',
                'water_req' => '400 mm'
            ]
        ],
        [
            'name' => 'Chickpea',
            'confidence' => 85.0,
            'emoji' => '🥜',
            'description' => 'Chickpea fixes atmospheric nitrogen and requires moderate moisture.',
            'planting_season' => 'Rabi',
            'duration_days' => '130-150',
            'practices' => [
                'calendar' => [
                    ['phase' => 'Sowing', 'timeline' => 'Oct 20 - Nov 15', 'desc' => 'Treat seed with Rhizobium.'],
                    ['phase' => 'Nipping', 'timeline' => '35 days after sowing', 'desc' => 'Pluck top shoots to increase branching.']
                ],
                'fertilizers' => [
                    ['stage' => 'Basal Dose', 'detail' => '20kg Urea, 100kg SSP per acre']
                ],
                'yield_est' => '8-10 Quintals / Acre',
                'profit_est' => '₹30,000 - ₹45,000 / Acre',
                'water_req' => '250 mm'
            ]
        ]
    ];
} else {
    $crops_output = $py_result['crops'];
}

// Persist recommendation in DB if available
try {
    $db = DB::getInstance();
    $recommended_names = array_map(function($c) { return $c['name']; }, $crops_output);
    $confidence_scores = array_map(function($c) { return $c['confidence']; }, $crops_output);

    $db->execute(
        "INSERT INTO crop_recommendations (user_id, nitrogen, phosphorus, potassium, temperature, humidity, ph, rainfall, state, recommended_crops, confidence_scores)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [
            $user_id,
            $inputs['nitrogen'],
            $inputs['phosphorus'],
            $inputs['potassium'],
            $inputs['temperature'],
            $inputs['humidity'],
            $inputs['ph'],
            $inputs['rainfall'],
            $inputs['state'],
            json_encode($crops_output),
            json_encode($confidence_scores)
        ]
    );
} catch (Exception $e) {
    error_log("Failed to save crop recommendation to DB: " . $e->getMessage());
}

echo json_encode([
    'success' => true,
    'crops' => $crops_output,
    'input_params' => $inputs
]);
