<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user_id = $_SESSION['user_id'] ?? 1;

// Auto-initialize soil_tests database table
try {
    $db = DB::getInstance();
    $db->execute("
        CREATE TABLE IF NOT EXISTS soil_tests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            ph DECIMAL(4,2) NOT NULL,
            nitrogen DECIMAL(6,2) NOT NULL,
            phosphorus DECIMAL(6,2) NOT NULL,
            potassium DECIMAL(6,2) NOT NULL,
            organic_carbon DECIMAL(4,2) NOT NULL,
            ec DECIMAL(4,2) DEFAULT 0.50,
            soil_texture VARCHAR(50) DEFAULT 'Loamy',
            target_crop VARCHAR(100) DEFAULT 'Wheat',
            health_score INT NOT NULL,
            report_data JSON,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");
} catch (Exception $e) {
    error_log("Soil Tests Table Init Error: " . $e->getMessage());
}

$action = $_REQUEST['action'] ?? 'analyze';

// ================================================================
// 1. GET SOIL TEST HISTORY
// ================================================================
if ($action === 'get_history') {
    try {
        $tests = $db->fetchAll("SELECT * FROM soil_tests WHERE user_id = ? ORDER BY id DESC LIMIT 10", [$user_id]);
        foreach ($tests as &$t) {
            if (isset($t['report_data']) && is_string($t['report_data'])) {
                $t['report_data'] = json_decode($t['report_data'], true);
            }
        }
        echo json_encode(['success' => true, 'history' => $tests]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// ================================================================
// 2. ANALYZE SOIL PARAMETERS & GENERATE FERTILIZER CARD
// ================================================================
$ph = floatval($_POST['ph'] ?? $_GET['ph'] ?? 6.5);
$n = floatval($_POST['nitrogen'] ?? $_GET['nitrogen'] ?? 140);
$p = floatval($_POST['phosphorus'] ?? $_GET['phosphorus'] ?? 45);
$k = floatval($_POST['potassium'] ?? $_GET['potassium'] ?? 180);
$oc = floatval($_POST['organic_carbon'] ?? $_GET['organic_carbon'] ?? 0.6);
$ec = floatval($_POST['ec'] ?? $_GET['ec'] ?? 0.65);
$texture = htmlspecialchars(trim($_POST['soil_texture'] ?? $_GET['soil_texture'] ?? 'Loamy'));
$crop = htmlspecialchars(trim($_POST['target_crop'] ?? $_GET['target_crop'] ?? 'Wheat'));

// --- Crop Baseline N-P-K Demands (kg/ha) ---
$crop_baselines = [
    'Wheat' => ['n' => 120, 'p' => 60, 'k' => 40, 'ph_min' => 6.0, 'ph_max' => 7.5],
    'Rice' => ['n' => 100, 'p' => 50, 'k' => 50, 'ph_min' => 5.5, 'ph_max' => 7.0],
    'Cotton' => ['n' => 150, 'p' => 75, 'k' => 75, 'ph_min' => 6.0, 'ph_max' => 8.0],
    'Soybean' => ['n' => 30, 'p' => 80, 'k' => 40, 'ph_min' => 6.0, 'ph_max' => 7.5],
    'Onion' => ['n' => 100, 'p' => 50, 'k' => 100, 'ph_min' => 6.0, 'ph_max' => 7.0],
    'Tomato' => ['n' => 120, 'p' => 80, 'k' => 100, 'ph_min' => 6.0, 'ph_max' => 6.8],
    'Potato' => ['n' => 180, 'p' => 100, 'k' => 150, 'ph_min' => 5.2, 'ph_max' => 6.5],
    'Maize' => ['n' => 120, 'p' => 60, 'k' => 50, 'ph_min' => 5.8, 'ph_max' => 7.2],
    'Sugarcane' => ['n' => 250, 'p' => 115, 'k' => 115, 'ph_min' => 6.0, 'ph_max' => 7.8]
];

$req = $crop_baselines[$crop] ?? ['n' => 120, 'p' => 60, 'k' => 40, 'ph_min' => 6.0, 'ph_max' => 7.5];

// --- pH Rating & Status ---
if ($ph < 5.5) {
    $ph_status = 'Strongly Acidic';
    $ph_color = 'red';
    $ph_score = 45;
} elseif ($ph < 6.2) {
    $ph_status = 'Slightly Acidic';
    $ph_color = 'yellow';
    $ph_score = 75;
} elseif ($ph <= 7.5) {
    $ph_status = 'Optimal Neutral';
    $ph_color = 'green';
    $ph_score = 98;
} elseif ($ph <= 8.2) {
    $ph_status = 'Slightly Alkaline';
    $ph_color = 'yellow';
    $ph_score = 70;
} else {
    $ph_status = 'Strongly Alkaline (Saline/Sodic)';
    $ph_color = 'red';
    $ph_score = 40;
}

// --- Nitrogen Rating (Low < 280 kg/ha, Med 280-560, High > 560) ---
$n_score = min(100, round(($n / 280) * 80));
if ($n < 200) { $n_status = 'Low'; $n_badge = 'red'; }
elseif ($n <= 350) { $n_status = 'Medium'; $n_badge = 'yellow'; }
else { $n_status = 'High'; $n_badge = 'green'; }

// --- Phosphorus Rating (Low < 10, Med 10-25, High > 25 kg/ha) ---
$p_score = min(100, round(($p / 25) * 80));
if ($p < 15) { $p_status = 'Low'; $p_badge = 'red'; }
elseif ($p <= 35) { $p_status = 'Medium'; $p_badge = 'yellow'; }
else { $p_status = 'High'; $p_badge = 'green'; }

// --- Potassium Rating (Low < 110, Med 110-280, High > 280 kg/ha) ---
$k_score = min(100, round(($k / 200) * 80));
if ($k < 140) { $k_status = 'Low'; $k_badge = 'red'; }
elseif ($k <= 250) { $k_status = 'Medium'; $k_badge = 'yellow'; }
else { $k_status = 'High'; $k_badge = 'green'; }

// --- Organic Carbon Rating (Low < 0.5%, Med 0.5-0.75%, High > 0.75%) ---
$oc_score = min(100, round(($oc / 0.75) * 85));
if ($oc < 0.5) { $oc_status = 'Low'; }
elseif ($oc <= 0.75) { $oc_status = 'Medium'; }
else { $oc_status = 'High'; }

// --- Calculate Overall Soil Health Score ---
$health_score = round(($ph_score * 0.25) + ($n_score * 0.20) + ($p_score * 0.20) + ($k_score * 0.20) + ($oc_score * 0.15));
$health_score = max(25, min(99, $health_score));

if ($health_score >= 80) { $grade = 'A (Excellent)'; $grade_status = 'Highly Fertile'; }
elseif ($health_score >= 65) { $grade = 'B+ (Good)'; $grade_status = 'Moderately Fertile'; }
elseif ($health_score >= 50) { $grade = 'C (Average)'; $grade_status = 'Requires Nutrient Management'; }
else { $grade = 'D (Poor)'; $grade_status = 'Severely Nutrient Deficient'; }

// --- Fertilizer Doses (DAP, Urea, MOP) Calculation ---
$def_n = max(0, $req['n'] - ($n * 0.3));
$def_p = max(0, $req['p'] - ($p * 0.4));
$def_k = max(0, $req['k'] - ($k * 0.5));

// DAP provides 18% N & 46% P2O5
$dap_kg_ha = round(($def_p / 46) * 100);
$n_from_dap = $dap_kg_ha * 0.18;

// Urea provides 46% N
$remaining_n = max(0, $def_n - $n_from_dap);
$urea_kg_ha = round(($remaining_n / 46) * 100);

// MOP provides 60% K2O
$mop_kg_ha = round(($def_k / 60) * 100);

// Convert to Per Acre (1 Ha = 2.471 Acres)
$dap_acre = round($dap_kg_ha / 2.471);
$urea_acre = round($urea_kg_ha / 2.471);
$mop_acre = round($mop_kg_ha / 2.471);

$fertilizers = [
    [
        'name' => 'Urea (46% N)',
        'status' => $n_status,
        'dose_acre' => $urea_acre . ' kg/acre',
        'dose_ha' => $urea_kg_ha . ' kg/ha',
        'timing' => 'Split in 3 doses: Basal, 30 days & 55 days post sowing',
        'method' => 'Side dressing / Broadcasting'
    ],
    [
        'name' => 'DAP (18:46:0)',
        'status' => $p_status,
        'dose_acre' => $dap_acre . ' kg/acre',
        'dose_ha' => $dap_kg_ha . ' kg/ha',
        'timing' => 'Full dose at sowing time',
        'method' => 'Soil placement near root zone'
    ],
    [
        'name' => 'MOP (Muriate of Potash - 60% K)',
        'status' => $k_status,
        'dose_acre' => $mop_acre . ' kg/acre',
        'dose_ha' => $mop_kg_ha . ' kg/ha',
        'timing' => 'Apply 50% basal and 50% at flowering stage',
        'method' => 'Soil application'
    ]
];

// --- Organic Soil Amendments ---
$amendments = [];
if ($oc < 0.5) {
    $amendments[] = "Apply 4 to 5 tons/acre of Well-Decomposed Farm Yard Manure (FYM) or Vermicompost before ploughing.";
}
if ($ph > 8.0) {
    $amendments[] = "Soil is Alkaline: Broadcast 500 kg/acre Gypsum (Calcium Sulfate) followed by leaching irrigation.";
} elseif ($ph < 5.8) {
    $amendments[] = "Soil is Acidic: Apply 200 kg/acre Agricultural Lime (Calcium Carbonate) 3 weeks before sowing.";
}
if ($p_status === 'Low') {
    $amendments[] = "Incorporate PSB (Phosphate Solubilizing Bacteria) bio-fertilizer @ 2 kg/acre mixed with FYM.";
}
if ($n_status === 'Low') {
    $amendments[] = "Use Azotobacter or Rhizobium seed treatment @ 250g per 10kg seeds.";
}

// --- Dos & Don'ts ---
$dos = [
    "Conduct soil testing every 2 to 3 years post-harvest.",
    "Adopt crop rotation with legume crops (Gram, Cowpea) to naturally fix atmospheric Nitrogen.",
    "Incorporate green manure crops like Sunhemp or Dhaincha before flowering stage."
];
$donts = [
    "Avoid applying excessive Urea in a single dose as it leads to Nitrogen leaching and root burn.",
    "Do not apply DAP along with Zinc Sulfate directly in the same mix to prevent insoluble Zinc Phosphate precipitate.",
    "Avoid flood irrigation on heavy clay soils without proper drainage."
];

// --- Radar Telemetry Data (out of 100) ---
$radar = [
    'n' => $n_score,
    'p' => $p_score,
    'k' => $k_score,
    'oc' => $oc_score,
    'ph' => $ph_score,
    'ec' => min(100, round(($ec / 1.5) * 80))
];

$report_payload = [
    'ph' => $ph,
    'ph_status' => $ph_status,
    'ph_color' => $ph_color,
    'nitrogen' => $n,
    'n_status' => $n_status,
    'n_badge' => $n_badge,
    'phosphorus' => $p,
    'p_status' => $p_status,
    'p_badge' => $p_badge,
    'potassium' => $k,
    'k_status' => $k_status,
    'k_badge' => $k_badge,
    'organic_carbon' => $oc,
    'oc_status' => $oc_status,
    'ec' => $ec,
    'soil_texture' => $texture,
    'target_crop' => $crop,
    'health_score' => $health_score,
    'grade' => $grade,
    'grade_status' => $grade_status,
    'fertilizers' => $fertilizers,
    'amendments' => $amendments,
    'dos' => $dos,
    'donts' => $donts,
    'radar' => $radar,
    'created_at' => date('Y-m-d H:i:s')
];

// Save report to MySQL DB
try {
    $db->execute(
        "INSERT INTO soil_tests (user_id, ph, nitrogen, phosphorus, potassium, organic_carbon, ec, soil_texture, target_crop, health_score, report_data) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [$user_id, $ph, $n, $p, $k, $oc, $ec, $texture, $crop, $health_score, json_encode($report_payload)]
    );
    $report_payload['test_id'] = $db->lastInsertId();
} catch (Exception $e) {
    error_log("Failed to insert soil test: " . $e->getMessage());
}

echo json_encode([
    'success' => true,
    'message' => 'Soil Health Analysis completed successfully!',
    'report' => $report_payload
]);
