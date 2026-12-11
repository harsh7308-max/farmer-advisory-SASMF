<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user_id = $_SESSION['user_id'] ?? 1;
$user_phone = $_SESSION['user_phone'] ?? '9876543210';

// Initialize price_alerts table if not exists
try {
    $db = DB::getInstance();
    $db->execute("
        CREATE TABLE IF NOT EXISTS price_alerts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            commodity VARCHAR(100) NOT NULL,
            mandi VARCHAR(100) NOT NULL,
            target_price DECIMAL(10,2) NOT NULL,
            condition_type ENUM('above', 'below') DEFAULT 'above',
            phone VARCHAR(20) NOT NULL,
            status ENUM('active', 'triggered', 'disabled') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");
} catch (Exception $e) {
    error_log("Price Alerts Table Init Error: " . $e->getMessage());
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_REQUEST['action'] ?? 'get_prices';

// ================================================================
// 1. GET ALL PRICE ALERTS FOR USER
// ================================================================
if ($action === 'get_alerts') {
    try {
        $alerts = $db->fetchAll("SELECT * FROM price_alerts WHERE user_id = ? ORDER BY id DESC", [$user_id]);
        echo json_encode(['success' => true, 'alerts' => $alerts]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// ================================================================
// 2. CREATE NEW PRICE ALERT
// ================================================================
if ($action === 'save_alert' && ($method === 'POST' || isset($_POST['commodity']))) {
    $commodity = htmlspecialchars(trim($_POST['commodity'] ?? $_GET['commodity'] ?? 'Wheat'));
    $mandi = htmlspecialchars(trim($_POST['mandi'] ?? $_GET['mandi'] ?? 'Local Mandi'));
    $target_price = floatval($_POST['target_price'] ?? $_GET['target_price'] ?? 2000);
    $condition_type = ($_POST['condition_type'] ?? $_GET['condition_type'] ?? 'above') === 'below' ? 'below' : 'above';
    $phone = htmlspecialchars(trim($_POST['phone'] ?? $user_phone));

    try {
        $db->execute(
            "INSERT INTO price_alerts (user_id, commodity, mandi, target_price, condition_type, phone, status) VALUES (?, ?, ?, ?, ?, ?, 'active')",
            [$user_id, $commodity, $mandi, $target_price, $condition_type, $phone]
        );
        $insert_id = $db->lastInsertId();

        echo json_encode([
            'success' => true,
            'message' => "Alert set for {$commodity} at ₹{$target_price}/q!",
            'alert' => [
                'id' => $insert_id,
                'commodity' => $commodity,
                'mandi' => $mandi,
                'target_price' => $target_price,
                'condition_type' => $condition_type,
                'phone' => $phone,
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s')
            ]
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// ================================================================
// 3. DELETE PRICE ALERT
// ================================================================
if ($action === 'delete_alert') {
    $alert_id = intval($_REQUEST['id'] ?? 0);
    try {
        $db->execute("DELETE FROM price_alerts WHERE id = ? AND user_id = ?", [$alert_id, $user_id]);
        echo json_encode(['success' => true, 'message' => 'Alert deleted successfully.']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// ================================================================
// 4. GET 7-DAY OR 30-DAY HISTORICAL PRICE TREND
// ================================================================
if ($action === 'get_trend') {
    $commodity = $_GET['commodity'] ?? 'Wheat';
    $days = intval($_GET['days'] ?? 7);

    $base_prices = [
        'Wheat' => 2125,
        'Rice (Paddy)' => 2050,
        'Cotton' => 5800,
        'Soybean' => 4500,
        'Onion' => 1850,
        'Tomato' => 2150,
        'Maize' => 1970,
        'Groundnut' => 5400,
        'Mustard' => 5450,
        'Potato' => 1450
    ];

    $base = $base_prices[$commodity] ?? 2000;
    $trend = [];
    $today = new DateTime();

    for ($i = $days - 1; $i >= 0; $i--) {
        $d = (clone $today)->modify("-{$i} days");
        $variation = sin($i * 0.7) * ($base * 0.03) + rand(-15, 20);
        $trend[] = [
            'date' => $d->format('Y-m-d'),
            'label' => $d->format('d M'),
            'price' => round($base - $variation)
        ];
    }

    echo json_encode([
        'success' => true,
        'commodity' => $commodity,
        'days' => $days,
        'current_price' => $base,
        'trend' => $trend
    ]);
    exit;
}

// ================================================================
// 5. GET MANDI PRICES (Multi-State APMC Rates)
// ================================================================
$state_filter = $_GET['state'] ?? 'All';
$commodity_filter = $_GET['commodity'] ?? 'All';

$all_commodities = [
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

$filtered = array_filter($all_commodities, function($c) use ($state_filter, $commodity_filter) {
    $match_state = ($state_filter === 'All' || strtolower($c['state']) === strtolower($state_filter));
    $match_comm = ($commodity_filter === 'All' || strpos(strtolower($c['name']), strtolower($commodity_filter)) !== false);
    return $match_state && $match_comm;
});

echo json_encode([
    'success' => true,
    'total' => count($filtered),
    'commodities' => array_values($filtered)
]);
