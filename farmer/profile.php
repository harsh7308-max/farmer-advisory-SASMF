<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . APP_URL . "/auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success = '';
$error   = '';

// ── Load all data ────────────────────────────────────────────
$user = null;
$profile = null;
$crop_recs = [];
$pest_reps = [];
$soil_reps = [];
$forum_posts = [];
$stats = ['crop_recs' => 0, 'pest_reps' => 0, 'soil_reps' => 0, 'forum_posts' => 0];

try {
    $db      = DB::getInstance();
    $user    = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$user_id]);
    $profile = $db->fetchOne("SELECT * FROM farmer_profiles WHERE user_id = ?", [$user_id]);
} catch (Exception $e) {
    error_log("Profile load error: " . $e->getMessage());
}

if (!$user) {
    $user = ['name' => $_SESSION['user_name'] ?? 'Farmer', 'email' => '', 'phone' => '', 'role' => $_SESSION['role'] ?? 'farmer', 'created_at' => date('Y-m-d'), 'status' => 'active'];
}
if (!$profile) {
    $profile = ['land_size_acres' => '', 'state' => $_SESSION['state'] ?? 'Maharashtra', 'district' => $_SESSION['district'] ?? 'Pune', 'village' => '', 'soil_type' => '', 'irrigation_type' => '', 'primary_crops' => '', 'aadhaar' => ''];
}

// Activity queries wrapped individually so one missing table never breaks the page
if (isset($db)) {
    try {
        $crop_recs = $db->fetchAll("SELECT * FROM crop_recommendations WHERE user_id = ? ORDER BY created_at DESC LIMIT 5", [$user_id]);
        $stats['crop_recs'] = (int)($db->fetchOne("SELECT COUNT(*) AS c FROM crop_recommendations WHERE user_id=?", [$user_id])['c'] ?? 0);
    } catch (Exception $e) {}

    try {
        $pest_reps = $db->fetchAll("SELECT * FROM pest_reports WHERE user_id = ? ORDER BY created_at DESC LIMIT 5", [$user_id]);
        $stats['pest_reps'] = (int)($db->fetchOne("SELECT COUNT(*) AS c FROM pest_reports WHERE user_id=?", [$user_id])['c'] ?? 0);
    } catch (Exception $e) {}

    // Support both soil_tests (from api/soil_advisor.php) and soil_reports (from schema.sql)
    try {
        $soil_tests = $db->fetchAll("SELECT id, ph, nitrogen, phosphorus, potassium, organic_carbon AS organic_matter, soil_texture AS texture, health_score, target_crop, created_at FROM soil_tests WHERE user_id = ? ORDER BY created_at DESC LIMIT 3", [$user_id]);
        $soil_reps = array_merge($soil_reps, $soil_tests);
        $stats['soil_reps'] += (int)($db->fetchOne("SELECT COUNT(*) AS c FROM soil_tests WHERE user_id=?", [$user_id])['c'] ?? 0);
    } catch (Exception $e) {}

    try {
        $soil_legacy = $db->fetchAll("SELECT id, ph, nitrogen, phosphorus, potassium, organic_matter, texture, health_score, created_at FROM soil_reports WHERE user_id = ? ORDER BY created_at DESC LIMIT 3", [$user_id]);
        $soil_reps = array_merge($soil_reps, $soil_legacy);
        $stats['soil_reps'] += (int)($db->fetchOne("SELECT COUNT(*) AS c FROM soil_reports WHERE user_id=?", [$user_id])['c'] ?? 0);
    } catch (Exception $e) {}

    if (count($soil_reps) > 3) {
        usort($soil_reps, fn($a, $b) => strtotime($b['created_at'] ?? '1970-01-01') <=> strtotime($a['created_at'] ?? '1970-01-01'));
        $soil_reps = array_slice($soil_reps, 0, 3);
    }

    try {
        $forum_posts = $db->fetchAll("SELECT fp.*, (SELECT COUNT(*) FROM forum_replies WHERE post_id = fp.id) AS reply_count FROM forum_posts fp WHERE fp.user_id = ? ORDER BY fp.created_at DESC LIMIT 5", [$user_id]);
        $stats['forum_posts'] = (int)($db->fetchOne("SELECT COUNT(*) AS c FROM forum_posts WHERE user_id=?", [$user_id])['c'] ?? 0);
    } catch (Exception $e) {}
}

// ── Handle POST (Edit + Password) ─────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'update_profile') {
        $name      = trim($_POST['name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $phone     = preg_replace('/^\+?91[\s\-]?/', '', trim($_POST['phone'] ?? ''));
        $phone     = preg_replace('/[\s\-]+/', '', $phone);
        $state     = trim($_POST['state'] ?? '');
        $district  = trim($_POST['district'] ?? '');
        $village   = trim($_POST['village'] ?? '');
        $land_size = (isset($_POST['land_size']) && $_POST['land_size'] !== '') ? (float)$_POST['land_size'] : null;
        $soil_type = trim($_POST['soil_type'] ?? '');
        $irr_type  = trim($_POST['irrigation_type'] ?? '');
        $crops     = trim($_POST['primary_crops'] ?? '');

        if (empty($name) || empty($phone)) {
            $error = 'Name and phone number are required.';
        } elseif (!preg_match('/^[6-9]\d{9}$/', $phone)) {
            $error = 'Enter a valid 10-digit Indian mobile number.';
        } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid email address.';
        } else {
            try {
                if (!isset($db)) {
                    $db = DB::getInstance();
                }
                $db->execute("UPDATE users SET name=?, email=?, phone=? WHERE id=?",
                             [$name, ($email ?: null), $phone, $user_id]);
                $existing = $db->fetchOne("SELECT id FROM farmer_profiles WHERE user_id=?", [$user_id]);
                if ($existing) {
                    $db->execute("UPDATE farmer_profiles SET state=?, district=?, village=?, land_size_acres=?, soil_type=?, irrigation_type=?, primary_crops=? WHERE user_id=?",
                                 [$state, $district, $village, $land_size, $soil_type, $irr_type, $crops, $user_id]);
                } else {
                    $db->execute("INSERT INTO farmer_profiles (user_id,state,district,village,land_size_acres,soil_type,irrigation_type,primary_crops) VALUES (?,?,?,?,?,?,?,?)",
                                 [$user_id,$state,$district,$village,$land_size,$soil_type,$irr_type,$crops]);
                }
                $_SESSION['user_name'] = $name;
                $_SESSION['state']     = $state;
                $_SESSION['district']  = $district;
                $user    = $db->fetchOne("SELECT * FROM users WHERE id=?", [$user_id]) ?: $user;
                $profile = $db->fetchOne("SELECT * FROM farmer_profiles WHERE user_id=?", [$user_id]) ?: $profile;
                $success = 'Profile updated successfully!';
            } catch (PDOException $e) {
                if ($e->getCode() == '23000') {
                    $error = 'That mobile number or email address is already registered to another account.';
                } else {
                    $error = 'Update failed. Please try again.';
                }
            } catch (Exception $e) {
                $error = 'Update failed. Please try again.';
            }
        }
    }

    if ($_POST['action'] === 'change_password') {
        $cur  = $_POST['current_password'] ?? '';
        $new  = $_POST['new_password'] ?? '';
        $conf = $_POST['confirm_password'] ?? '';
        if (empty($cur) || empty($new) || empty($conf)) {
            $error = 'All password fields are required.';
        } elseif (strlen($new) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($new !== $conf) {
            $error = 'New passwords do not match.';
        } else {
            try {
                if (!isset($db)) {
                    $db = DB::getInstance();
                }
                $userData = $db->fetchOne("SELECT password_hash FROM users WHERE id=?", [$user_id]);
                if ($userData && !empty($userData['password_hash']) && password_verify($cur, $userData['password_hash'])) {
                    $db->execute("UPDATE users SET password_hash=? WHERE id=?", [password_hash($new, PASSWORD_DEFAULT), $user_id]);
                    $success = 'Password changed successfully!';
                } else {
                    $error = 'Current password is incorrect.';
                }
            } catch (Exception $e) {
                $error = 'Failed to change password.';
            }
        }
    }
}

// ── Derived values ─────────────────────────────────────────
$name      = $user['name'] ?? $_SESSION['user_name'] ?? 'Farmer';
$email     = $user['email'] ?? '';
$phone     = $user['phone'] ?? '';
$role      = $user['role'] ?? $_SESSION['role'] ?? 'farmer';
$joined    = isset($user['created_at']) ? date('d M Y', strtotime($user['created_at'])) : date('d M Y');
$status    = $user['status'] ?? 'active';
$initials  = strtoupper(implode('', array_map(fn($w) => substr($w, 0, 1), array_filter(explode(' ', $name)))));
$initials  = substr($initials, 0, 2) ?: 'FM';
$state     = $profile['state'] ?? $_SESSION['state'] ?? '';
$district  = $profile['district'] ?? $_SESSION['district'] ?? '';
$village   = $profile['village'] ?? '';
$land_size = $profile['land_size_acres'] ?? '';
$soil_type = $profile['soil_type'] ?? '';
$irr_type  = $profile['irrigation_type'] ?? '';
$crops     = $profile['primary_crops'] ?? '';
$crop_arr  = !empty($crops) ? array_map('trim', explode(',', $crops)) : [];

$roleConfig = [
    'farmer'     => ['label' => 'Farmer',             'icon' => 'fa-tractor',      'color' => 'emerald'],
    'expert'     => ['label' => 'Agricultural Expert','icon' => 'fa-user-graduate','color' => 'blue'],
    'admin'      => ['label' => 'Administrator',      'icon' => 'fa-shield-halved','color' => 'red'],
];
$rc = $roleConfig[$role] ?? $roleConfig['farmer'];

// Profile completion score
$completionFields = [
    'name'      => !empty($name),
    'phone'     => !empty($phone),
    'email'     => !empty($email),
    'state'     => !empty($state),
    'district'  => !empty($district),
    'village'   => !empty($village),
    'land_size' => !empty($land_size),
    'soil_type' => !empty($soil_type),
    'irr_type'  => !empty($irr_type),
    'crops'     => !empty($crops),
];
$completionPct = (int)round(array_sum($completionFields) / count($completionFields) * 100);

// Active tab from URL or POST context
$allowedTabs = ['overview', 'activity', 'edit', 'security'];
$activeTab = $_GET['tab'] ?? 'overview';
if (isset($_POST['action'])) {
    if ($_POST['action'] === 'change_password') {
        $activeTab = 'security';
    } elseif ($_POST['action'] === 'update_profile' && $error) {
        $activeTab = 'edit';
    } elseif ($_POST['action'] === 'update_profile' && $success) {
        $activeTab = 'overview';
    }
}
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'overview';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Kisan Seva – SASMF</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', system-ui, sans-serif; }
        body { background: #f0f4f8; }
        .glass-card { background: white; border-radius: 1rem; box-shadow: 0 2px 12px rgba(0,0,0,0.06); }
        .avatar-ring { background: linear-gradient(135deg,#2D6A4F,#52b788,#F4A261); padding:3px; border-radius:9999px; display:inline-block; }
        .avatar-inner { background:#1B4332; border-radius:9999px; width:100%; height:100%; display:flex; align-items:center; justify-content:center; font-size:2rem; font-weight:900; color:#fff; letter-spacing:-1px; }
        .tab-btn { transition:all .2s; border-bottom:2px solid transparent; }
        .tab-btn.active { color:#2D6A4F; border-bottom-color:#2D6A4F; font-weight:700; }
        .tab-pane { display:none; animation:fadeUp .25s ease; }
        .tab-pane.active { display:block; }
        @keyframes fadeUp { from{opacity:0;transform:translateY(6px)} to{opacity:1;transform:translateY(0)} }
        .form-ctrl { width:100%; border:1.5px solid #e5e7eb; border-radius:10px; padding:9px 13px; font-size:.875rem; color:#111; background:#fff; transition:border-color .2s,box-shadow .2s; outline:none; }
        .form-ctrl:focus { border-color:#2D6A4F; box-shadow:0 0 0 3px rgba(45,106,79,.1); }
        .form-ctrl:disabled { background:#f9fafb; color:#6b7280; }
        .info-row { display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-bottom:1px solid #f3f4f6; font-size:.875rem; }
        .info-row:last-child { border-bottom:none; }
        .info-label { color:#6b7280; display:flex; align-items:center; gap:8px; }
        .info-value { font-weight:700; color:#111827; text-align:right; }
        .progress-bar-fill { height:100%; border-radius:999px; transition:width .8s ease; }
        .activity-dot { width:10px; height:10px; border-radius:50%; shrink-0; flex-shrink:0; margin-top:5px; }
        .crop-tag { display:inline-flex; align-items:center; gap:5px; background:#fff8ed; border:1px solid #fed7aa; color:#92400e; font-size:.72rem; font-weight:700; padding:4px 10px; border-radius:999px; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-gray-800 antialiased">

<!-- ── SIDEBAR ─────────────────────────────────────────── -->
<aside class="bg-[#2D6A4F] text-white w-64 hidden md:flex flex-col flex-shrink-0 h-full">
    <div class="p-6 text-2xl font-bold flex items-center gap-3 border-b border-green-700">
        <i class="fa-solid fa-leaf text-[#F4A261]"></i> किसान सेवा
    </div>
    <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto">
        <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-xl transition text-sm"><i class="fa-solid fa-house w-5"></i> Dashboard</a>
        <a href="crop-advisory.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-xl transition text-sm"><i class="fa-solid fa-seedling w-5"></i> Crop Advisory</a>
        <a href="pest-detection.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-xl transition text-sm"><i class="fa-solid fa-bug-slash w-5"></i> Pest Detection</a>
        <a href="weather.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-xl transition text-sm"><i class="fa-solid fa-cloud-sun-rain w-5"></i> Weather Alerts</a>
        <a href="market-prices.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-xl transition text-sm"><i class="fa-solid fa-chart-line w-5"></i> Market Prices</a>
        <a href="soil-health.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-xl transition text-sm"><i class="fa-solid fa-flask w-5"></i> Soil Health</a>
        <a href="schemes.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-xl transition text-sm"><i class="fa-solid fa-landmark w-5"></i> Govt Schemes</a>
        <a href="forum.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-xl transition text-sm"><i class="fa-solid fa-comments w-5"></i> Expert Forum</a>
    </nav>
    <div class="p-4 border-t border-green-700">
        <a href="../auth/logout.php" class="flex items-center gap-3 px-4 py-2 hover:bg-red-500/20 text-red-300 rounded-xl transition text-sm">
            <i class="fa-solid fa-sign-out-alt w-5"></i> Logout
        </a>
    </div>
</aside>

<!-- ── MAIN ────────────────────────────────────────────── -->
<main class="flex-1 flex flex-col h-full overflow-hidden">
    <header class="bg-white shadow-sm z-10 py-4 px-6 flex items-center gap-4 border-b border-gray-100">
        <a href="dashboard.php" class="w-9 h-9 rounded-xl bg-gray-100 hover:bg-gray-200 flex items-center justify-center text-gray-600 transition shrink-0">
            <i class="fa-solid fa-arrow-left text-sm"></i>
        </a>
        <div>
            <h1 class="text-xl font-bold text-gray-800">My Profile</h1>
            <p class="text-xs text-gray-500">Manage your account, farm details, activity & security</p>
        </div>
    </header>

    <div class="flex-1 overflow-y-auto p-5">
        <div class="max-w-6xl mx-auto space-y-5">

            <!-- Alert Banner -->
            <?php if ($success): ?>
            <div class="flex items-center gap-3 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm font-medium">
                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                <?= htmlspecialchars($success) ?>
                <button onclick="this.parentElement.remove()" class="ml-auto text-emerald-600"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <?php endif; ?>
            <?php if ($error): ?>
            <div class="flex items-center gap-3 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl text-sm font-medium">
                <i class="fa-solid fa-triangle-exclamation text-red-500"></i>
                <?= htmlspecialchars($error) ?>
                <button onclick="this.parentElement.remove()" class="ml-auto text-red-500"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <?php endif; ?>

            <!-- ══ PROFILE HERO ══════════════════════════════════ -->
            <div class="glass-card border border-gray-100 overflow-visible">

                <!-- Banner (thin decorative strip) -->
                <div class="h-20 relative bg-gray-100 border-b border-gray-200 rounded-t-2xl">
                    <div class="absolute top-3 right-4 bg-white border border-gray-200 rounded-xl px-3 py-1.5 text-gray-700 text-xs font-bold flex items-center gap-2 shadow-sm">
                        <div class="w-16 h-1.5 bg-gray-200 rounded-full overflow-hidden">
                            <div class="h-full bg-[#2D6A4F] rounded-full" style="width:<?= $completionPct ?>%"></div>
                        </div>
                        <?= $completionPct ?>% Complete
                    </div>
                </div>

                <!-- Avatar + Identity row — sits fully below banner, no overlap clipping -->
                <div class="px-6 pt-4 pb-5">
                    <div class="flex flex-col sm:flex-row items-start gap-5">

                        <!-- Avatar (pulled up to overlap banner bottom) -->
                        <div class="shrink-0 -mt-14">
                            <div style="background:linear-gradient(135deg,#2D6A4F,#52b788,#F4A261);padding:3px;border-radius:9999px;display:inline-block;box-shadow:0 6px 24px rgba(0,0,0,0.15);">
                                <div style="background:#1B4332;border-radius:9999px;width:88px;height:88px;display:flex;align-items:center;justify-content:center;font-size:1.9rem;font-weight:900;color:#fff;letter-spacing:-1px;">
                                    <?= htmlspecialchars($initials) ?>
                                </div>
                            </div>
                        </div>

                        <!-- Identity: full name + badges -->
                        <div class="flex-1 min-w-0 pt-1">
                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                <h2 class="text-2xl font-black text-gray-900 tracking-tight leading-tight break-words"><?= htmlspecialchars($name) ?></h2>
                                <?php if($status === 'active'): ?>
                                <span class="bg-green-100 text-green-800 text-[10px] font-bold px-2 py-0.5 rounded-full inline-flex items-center gap-1 shrink-0">
                                    <i class="fa-solid fa-circle text-[7px]"></i> Active
                                </span>
                                <?php endif; ?>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <span class="bg-<?= $rc['color'] ?>-100 text-<?= $rc['color'] ?>-800 text-xs font-bold px-2.5 py-1 rounded-full inline-flex items-center gap-1.5">
                                    <i class="fa-solid <?= $rc['icon'] ?> text-[10px]"></i> <?= $rc['label'] ?>
                                </span>
                                <?php if (!empty($district)): ?>
                                <span class="bg-gray-100 text-gray-700 text-xs font-semibold px-2.5 py-1 rounded-full inline-flex items-center gap-1.5">
                                    <i class="fa-solid fa-location-dot text-[#2D6A4F] text-[10px]"></i>
                                    <?= htmlspecialchars($district) ?><?= !empty($state) ? ', '.htmlspecialchars($state) : '' ?>
                                </span>
                                <?php endif; ?>
                                <span class="bg-blue-50 text-blue-700 text-xs font-semibold px-2.5 py-1 rounded-full inline-flex items-center gap-1.5">
                                    <i class="fa-regular fa-calendar text-[10px]"></i> Member since <?= $joined ?>
                                </span>
                                <?php if(!empty($phone)): ?>
                                <span class="bg-gray-50 text-gray-600 text-xs font-semibold px-2.5 py-1 rounded-full inline-flex items-center gap-1.5">
                                    <i class="fa-solid fa-phone text-[10px]"></i> <?= htmlspecialchars($phone) ?>
                                </span>
                                <?php endif; ?>
                                <?php if(!empty($email)): ?>
                                <span class="bg-gray-50 text-gray-600 text-xs font-semibold px-2.5 py-1 rounded-full inline-flex items-center gap-1.5">
                                    <i class="fa-solid fa-envelope text-[10px]"></i> <?= htmlspecialchars($email) ?>
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Edit Button (right-aligned) -->
                        <div class="shrink-0 sm:self-start sm:mt-1">
                            <button type="button" onclick="switchTab('edit'); document.getElementById('profileTabsCard')?.scrollIntoView({behavior:'smooth', block:'start'});" class="bg-[#2D6A4F] text-white px-4 py-2 rounded-xl text-sm font-bold hover:bg-[#1B4332] active:scale-95 transition flex items-center gap-1.5 shadow-sm whitespace-nowrap">
                                <i class="fa-solid fa-pen-to-square text-xs"></i> Edit Profile
                            </button>
                        </div>
                    </div>

                    <!-- Profile Completion Bar (below identity) -->
                    <?php if ($completionPct < 100): ?>
                    <div class="mt-4 bg-gray-50 rounded-xl p-4 border border-gray-100">
                        <div class="flex justify-between items-center mb-2 text-xs font-semibold">
                            <span class="text-gray-700 flex items-center gap-1.5"><i class="fa-solid fa-chart-pie text-[#2D6A4F]"></i> Profile Completion</span>
                            <span class="text-[#2D6A4F]"><?= $completionPct ?>%</span>
                        </div>
                        <div class="h-2 bg-gray-200 rounded-full overflow-hidden">
                            <div class="h-full bg-gradient-to-r from-[#2D6A4F] to-[#52b788] rounded-full transition-all" style="width:<?= $completionPct ?>%"></div>
                        </div>
                        <div class="flex flex-wrap gap-1.5 mt-2">
                            <?php foreach ($completionFields as $field => $done): ?>
                            <?php if (!$done): ?>
                            <button type="button" onclick="switchTab('edit')" class="text-[10px] bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-700 px-2.5 py-0.5 rounded-full font-medium transition cursor-pointer">
                                + Add <?= ucfirst(str_replace('_', ' ', $field)) ?>
                            </button>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ══ STATS STRIP ═══════════════════════════════════ -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <?php
                $statCards = [
                    ['val' => !empty($land_size) ? number_format($land_size, 1) : '—', 'label' => 'Acres of Land',    'icon' => 'fa-map',       'bg' => 'bg-emerald-100', 'color' => 'text-emerald-700'],
                    ['val' => $stats['crop_recs'],   'label' => 'Crop Advisories', 'icon' => 'fa-seedling',  'bg' => 'bg-blue-100',    'color' => 'text-blue-700'],
                    ['val' => $stats['pest_reps'],   'label' => 'Pest Reports',    'icon' => 'fa-bug',       'bg' => 'bg-rose-100',    'color' => 'text-rose-700'],
                    ['val' => !empty($crop_arr) ? count($crop_arr) : $stats['soil_reps'], 'label' => !empty($crop_arr) ? 'Primary Crops' : 'Soil Reports', 'icon' => !empty($crop_arr) ? 'fa-wheat-awn' : 'fa-flask', 'bg' => 'bg-amber-100', 'color' => 'text-amber-700'],
                ];
                foreach ($statCards as $s): ?>
                <div class="glass-card p-4 flex items-center gap-3 border border-gray-100 hover:-translate-y-0.5 transition-transform">
                    <div class="w-11 h-11 rounded-xl <?= $s['bg'] ?> <?= $s['color'] ?> flex items-center justify-center text-base shrink-0">
                        <i class="fa-solid <?= $s['icon'] ?>"></i>
                    </div>
                    <div>
                        <div class="text-2xl font-black text-gray-900 leading-tight"><?= $s['val'] ?></div>
                        <div class="text-[11px] text-gray-500 font-medium mt-0.5"><?= $s['label'] ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- ══ TABS ══════════════════════════════════════════ -->
            <div id="profileTabsCard" class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="flex border-b border-gray-100 px-2 overflow-x-auto">
                    <?php
                    $tabs = [
                        ['id' => 'overview',  'icon' => 'fa-id-card',       'label' => 'Overview'],
                        ['id' => 'activity',  'icon' => 'fa-clock-rotate-left','label' => 'Activity'],
                        ['id' => 'edit',      'icon' => 'fa-pen-to-square', 'label' => 'Edit Info'],
                        ['id' => 'security',  'icon' => 'fa-lock',          'label' => 'Security'],
                    ];
                    foreach ($tabs as $t): ?>
                    <button id="tab_<?= $t['id'] ?>" onclick="switchTab('<?= $t['id'] ?>')"
                            class="tab-btn <?= ($activeTab === $t['id']) ? 'active' : '' ?> whitespace-nowrap flex items-center gap-1.5 px-5 py-3.5 text-sm font-semibold text-gray-500 hover:text-[#2D6A4F] transition">
                        <i class="fa-solid <?= $t['icon'] ?> text-xs"></i> <?= $t['label'] ?>
                    </button>
                    <?php endforeach; ?>
                </div>

                <div class="p-5">

                    <!-- ╔════════════════════════════════════╗
                         ║  TAB: OVERVIEW                     ║
                         ╚════════════════════════════════════╝ -->
                    <div id="pane_overview" class="tab-pane <?= ($activeTab === 'overview') ? 'active' : '' ?>">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                            <!-- Personal Info -->
                            <div class="space-y-0">
                                <h3 class="font-bold text-gray-800 mb-3 flex items-center gap-2 text-sm">
                                    <span class="w-7 h-7 bg-emerald-100 text-emerald-700 rounded-lg flex items-center justify-center text-xs">
                                        <i class="fa-solid fa-user"></i>
                                    </span>
                                    Personal Information
                                </h3>
                                <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                                    <div class="info-row">
                                        <span class="info-label"><i class="fa-solid fa-signature text-gray-400 w-4"></i> Full Name</span>
                                        <span class="info-value"><?= htmlspecialchars($name) ?></span>
                                    </div>
                                    <div class="info-row">
                                        <span class="info-label"><i class="fa-solid fa-phone text-gray-400 w-4"></i> Mobile</span>
                                        <span class="info-value"><?= !empty($phone) ? htmlspecialchars($phone) : '<em class="text-gray-400 font-normal text-xs">Not set</em>' ?></span>
                                    </div>
                                    <div class="info-row">
                                        <span class="info-label"><i class="fa-solid fa-envelope text-gray-400 w-4"></i> Email</span>
                                        <span class="info-value text-sm"><?= !empty($email) ? htmlspecialchars($email) : '<em class="text-gray-400 font-normal text-xs">Not set</em>' ?></span>
                                    </div>
                                    <div class="info-row">
                                        <span class="info-label"><i class="fa-solid fa-user-tag text-gray-400 w-4"></i> Role</span>
                                        <span class="bg-<?= $rc['color'] ?>-100 text-<?= $rc['color'] ?>-800 text-xs font-bold px-2.5 py-1 rounded-full inline-flex items-center gap-1.5">
                                            <i class="fa-solid <?= $rc['icon'] ?> text-[10px]"></i> <?= $rc['label'] ?>
                                        </span>
                                    </div>
                                    <div class="info-row">
                                        <span class="info-label"><i class="fa-solid fa-circle-dot text-gray-400 w-4"></i> Account Status</span>
                                        <span class="bg-green-100 text-green-800 text-xs font-bold px-2.5 py-1 rounded-full inline-flex items-center gap-1.5">
                                            <i class="fa-solid fa-circle text-[7px]"></i> Active
                                        </span>
                                    </div>
                                    <div class="info-row">
                                        <span class="info-label"><i class="fa-regular fa-calendar text-gray-400 w-4"></i> Member Since</span>
                                        <span class="info-value"><?= $joined ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Farm Details -->
                            <div>
                                <h3 class="font-bold text-gray-800 mb-3 flex items-center gap-2 text-sm">
                                    <span class="w-7 h-7 bg-amber-100 text-amber-700 rounded-lg flex items-center justify-center text-xs">
                                        <i class="fa-solid fa-tractor"></i>
                                    </span>
                                    Farm Details
                                </h3>
                                <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                                    <div class="info-row">
                                        <span class="info-label"><i class="fa-solid fa-map text-gray-400 w-4"></i> State</span>
                                        <span class="info-value"><?= !empty($state) ? htmlspecialchars($state) : '<em class="text-gray-400 font-normal text-xs">Not set</em>' ?></span>
                                    </div>
                                    <div class="info-row">
                                        <span class="info-label"><i class="fa-solid fa-location-dot text-gray-400 w-4"></i> District</span>
                                        <span class="info-value"><?= !empty($district) ? htmlspecialchars($district) : '<em class="text-gray-400 font-normal text-xs">Not set</em>' ?></span>
                                    </div>
                                    <div class="info-row">
                                        <span class="info-label"><i class="fa-solid fa-house text-gray-400 w-4"></i> Village</span>
                                        <span class="info-value"><?= !empty($village) ? htmlspecialchars($village) : '<em class="text-gray-400 font-normal text-xs">Not set</em>' ?></span>
                                    </div>
                                    <div class="info-row">
                                        <span class="info-label"><i class="fa-solid fa-ruler-combined text-gray-400 w-4"></i> Land Size</span>
                                        <span class="info-value"><?= !empty($land_size) ? number_format($land_size, 2).' Acres' : '<em class="text-gray-400 font-normal text-xs">Not set</em>' ?></span>
                                    </div>
                                    <div class="info-row">
                                        <span class="info-label"><i class="fa-solid fa-layer-group text-gray-400 w-4"></i> Soil Type</span>
                                        <span class="info-value"><?= !empty($soil_type) ? htmlspecialchars($soil_type) : '<em class="text-gray-400 font-normal text-xs">Not set</em>' ?></span>
                                    </div>
                                    <div class="info-row">
                                        <span class="info-label"><i class="fa-solid fa-droplet text-gray-400 w-4"></i> Irrigation</span>
                                        <span class="info-value"><?= !empty($irr_type) ? htmlspecialchars($irr_type) : '<em class="text-gray-400 font-normal text-xs">Not set</em>' ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Primary Crops -->
                            <?php if (!empty($crop_arr)): ?>
                            <div class="md:col-span-2">
                                <h3 class="font-bold text-gray-800 mb-3 flex items-center gap-2 text-sm">
                                    <span class="w-7 h-7 bg-amber-100 text-amber-700 rounded-lg flex items-center justify-center text-xs">
                                        <i class="fa-solid fa-wheat-awn"></i>
                                    </span>
                                    Primary Crops
                                </h3>
                                <div class="bg-gray-50 rounded-xl p-4 border border-gray-100 flex flex-wrap gap-2">
                                    <?php foreach($crop_arr as $c): ?>
                                    <div class="crop-tag"><i class="fa-solid fa-seedling text-amber-500 text-[9px]"></i><?= htmlspecialchars($c) ?></div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- ╔════════════════════════════════════╗
                         ║  TAB: ACTIVITY                     ║
                         ╚════════════════════════════════════╝ -->
                    <div id="pane_activity" class="tab-pane <?= ($activeTab === 'activity') ? 'active' : '' ?>">
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

                            <!-- Recent Crop Advisories -->
                            <div>
                                <h3 class="font-bold text-gray-800 mb-3 flex items-center justify-between text-sm">
                                    <span class="flex items-center gap-2">
                                        <span class="w-7 h-7 bg-blue-100 text-blue-700 rounded-lg flex items-center justify-center text-xs"><i class="fa-solid fa-seedling"></i></span>
                                        Crop Advisories
                                    </span>
                                    <a href="crop-advisory.php" class="text-xs text-[#2D6A4F] font-bold hover:underline flex items-center gap-1">Get Advisory <i class="fa-solid fa-arrow-right text-[9px]"></i></a>
                                </h3>
                                <?php if (!empty($crop_recs)): ?>
                                <div class="space-y-2">
                                    <?php foreach($crop_recs as $cr):
                                        $recCrops = json_decode($cr['recommended_crops'] ?? '[]', true);
                                        $firstCrop = (is_array($recCrops) && !empty($recCrops)) ? reset($recCrops) : 'Unknown';
                                        $topCrop = is_array($firstCrop) ? (string)($firstCrop['name'] ?? $firstCrop['crop'] ?? 'Crop') : (string)$firstCrop;
                                        $topConf = is_array($firstCrop) && isset($firstCrop['confidence']) ? $firstCrop['confidence'] : null;
                                    ?>
                                    <div class="flex items-center gap-3 bg-gray-50 rounded-xl p-3 border border-gray-100">
                                        <div class="w-9 h-9 bg-blue-100 text-blue-700 rounded-lg flex items-center justify-center text-xs shrink-0">
                                            <i class="fa-solid fa-seedling"></i>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="font-bold text-gray-900 text-sm flex items-center gap-2">
                                                <span class="truncate"><?= htmlspecialchars($topCrop) ?></span>
                                                <?php if ($topConf !== null): ?>
                                                <span class="text-[10px] bg-blue-100 text-blue-700 font-bold px-2 py-0.5 rounded-full shrink-0"><?= htmlspecialchars((string)$topConf) ?>%</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-xs text-gray-500 mt-0.5">
                                                N:<?= htmlspecialchars((string)($cr['nitrogen'] ?? '-')) ?> &bull; P:<?= htmlspecialchars((string)($cr['phosphorus'] ?? '-')) ?> &bull; K:<?= htmlspecialchars((string)($cr['potassium'] ?? '-')) ?>
                                            </div>
                                        </div>
                                        <div class="text-[10px] text-gray-400 shrink-0"><?= !empty($cr['created_at']) ? date('d M', strtotime($cr['created_at'])) : '' ?></div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php else: ?>
                                <div class="bg-gray-50 rounded-xl p-6 border border-dashed border-gray-200 text-center">
                                    <i class="fa-solid fa-seedling text-3xl text-gray-300 mb-2 block"></i>
                                    <p class="text-sm text-gray-500 font-medium">No crop advisories yet</p>
                                    <a href="crop-advisory.php" class="text-xs text-[#2D6A4F] font-bold mt-1 inline-block hover:underline">Get your first advisory →</a>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Recent Pest Reports -->
                            <div>
                                <h3 class="font-bold text-gray-800 mb-3 flex items-center justify-between text-sm">
                                    <span class="flex items-center gap-2">
                                        <span class="w-7 h-7 bg-rose-100 text-rose-700 rounded-lg flex items-center justify-center text-xs"><i class="fa-solid fa-bug"></i></span>
                                        Pest & Disease Reports
                                    </span>
                                    <a href="pest-detection.php" class="text-xs text-[#2D6A4F] font-bold hover:underline flex items-center gap-1">Scan Now <i class="fa-solid fa-arrow-right text-[9px]"></i></a>
                                </h3>
                                <?php if (!empty($pest_reps)): ?>
                                <div class="space-y-2">
                                    <?php foreach($pest_reps as $pr):
                                        $sev = strtolower((string)($pr['severity'] ?? 'low'));
                                        $sevColor = $sev === 'high' ? 'red' : ($sev === 'medium' ? 'amber' : 'green');
                                    ?>
                                    <div class="flex items-center gap-3 bg-gray-50 rounded-xl p-3 border border-gray-100">
                                        <div class="w-9 h-9 bg-rose-100 text-rose-700 rounded-lg flex items-center justify-center text-xs shrink-0">
                                            <i class="fa-solid fa-bug"></i>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="font-bold text-gray-900 text-sm truncate"><?= htmlspecialchars((string)($pr['disease_name'] ?? 'Unknown Disease')) ?></div>
                                            <div class="flex items-center gap-2 mt-0.5">
                                                <span class="text-[10px] bg-<?= $sevColor ?>-100 text-<?= $sevColor ?>-700 font-bold px-2 py-0.5 rounded-full"><?= htmlspecialchars(ucfirst($sev)) ?></span>
                                                <span class="text-xs text-gray-400"><?= htmlspecialchars((string)($pr['confidence'] ?? '0')) ?>% confidence</span>
                                            </div>
                                        </div>
                                        <div class="text-[10px] text-gray-400 shrink-0"><?= !empty($pr['created_at']) ? date('d M', strtotime($pr['created_at'])) : '' ?></div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php else: ?>
                                <div class="bg-gray-50 rounded-xl p-6 border border-dashed border-gray-200 text-center">
                                    <i class="fa-solid fa-bug text-3xl text-gray-300 mb-2 block"></i>
                                    <p class="text-sm text-gray-500 font-medium">No pest reports yet</p>
                                    <a href="pest-detection.php" class="text-xs text-[#2D6A4F] font-bold mt-1 inline-block hover:underline">Scan a crop disease →</a>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Soil Health Reports -->
                            <div>
                                <h3 class="font-bold text-gray-800 mb-3 flex items-center justify-between text-sm">
                                    <span class="flex items-center gap-2">
                                        <span class="w-7 h-7 bg-amber-100 text-amber-700 rounded-lg flex items-center justify-center text-xs"><i class="fa-solid fa-flask"></i></span>
                                        Soil Health Reports
                                    </span>
                                    <a href="soil-health.php" class="text-xs text-[#2D6A4F] font-bold hover:underline flex items-center gap-1">Analyse Soil <i class="fa-solid fa-arrow-right text-[9px]"></i></a>
                                </h3>
                                <?php if (!empty($soil_reps)): ?>
                                <div class="space-y-2">
                                    <?php foreach($soil_reps as $sr):
                                        $hs = (float)($sr['health_score'] ?? 0);
                                        $hsColor = $hs >= 70 ? 'green' : ($hs >= 45 ? 'amber' : 'red');
                                    ?>
                                    <div class="flex items-center gap-3 bg-gray-50 rounded-xl p-3 border border-gray-100">
                                        <div class="w-9 h-9 bg-amber-100 text-amber-700 rounded-lg flex items-center justify-center text-xs shrink-0">
                                            <i class="fa-solid fa-flask"></i>
                                        </div>
                                        <div class="flex-1">
                                            <div class="font-bold text-gray-900 text-sm">pH <?= htmlspecialchars((string)($sr['ph'] ?? '-')) ?> &bull; N <?= htmlspecialchars((string)($sr['nitrogen'] ?? '-')) ?> &bull; P <?= htmlspecialchars((string)($sr['phosphorus'] ?? '-')) ?></div>
                                            <div class="flex items-center gap-2 mt-1">
                                                <div class="flex-1 h-1.5 bg-gray-200 rounded-full overflow-hidden">
                                                    <div class="h-full bg-<?= $hsColor ?>-500 rounded-full" style="width:<?= min(100, max(0, $hs)) ?>%"></div>
                                                </div>
                                                <span class="text-xs font-bold text-<?= $hsColor ?>-700"><?= $hs ?>%</span>
                                            </div>
                                        </div>
                                        <div class="text-[10px] text-gray-400 shrink-0"><?= !empty($sr['created_at']) ? date('d M', strtotime($sr['created_at'])) : '' ?></div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php else: ?>
                                <div class="bg-gray-50 rounded-xl p-6 border border-dashed border-gray-200 text-center">
                                    <i class="fa-solid fa-flask text-3xl text-gray-300 mb-2 block"></i>
                                    <p class="text-sm text-gray-500 font-medium">No soil reports yet</p>
                                    <a href="soil-health.php" class="text-xs text-[#2D6A4F] font-bold mt-1 inline-block hover:underline">Start soil analysis →</a>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Forum Posts -->
                            <div>
                                <h3 class="font-bold text-gray-800 mb-3 flex items-center justify-between text-sm">
                                    <span class="flex items-center gap-2">
                                        <span class="w-7 h-7 bg-purple-100 text-purple-700 rounded-lg flex items-center justify-center text-xs"><i class="fa-solid fa-comments"></i></span>
                                        Forum Questions
                                    </span>
                                    <a href="forum.php" class="text-xs text-[#2D6A4F] font-bold hover:underline flex items-center gap-1">Ask Question <i class="fa-solid fa-arrow-right text-[9px]"></i></a>
                                </h3>
                                <?php if (!empty($forum_posts)): ?>
                                <div class="space-y-2">
                                    <?php foreach($forum_posts as $fp):
                                        $statusColors = ['open' => 'blue', 'answered' => 'green', 'closed' => 'gray'];
                                        $fpStatus = (string)($fp['status'] ?? 'open');
                                        $sc = $statusColors[$fpStatus] ?? 'gray';
                                    ?>
                                    <div class="flex items-start gap-3 bg-gray-50 rounded-xl p-3 border border-gray-100">
                                        <div class="w-9 h-9 bg-purple-100 text-purple-700 rounded-lg flex items-center justify-center text-xs shrink-0 mt-0.5">
                                            <i class="fa-solid fa-question"></i>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="font-bold text-gray-900 text-xs leading-tight truncate"><?= htmlspecialchars((string)($fp['title'] ?? '')) ?></div>
                                            <div class="flex items-center gap-2 mt-1">
                                                <span class="text-[10px] bg-<?= $sc ?>-100 text-<?= $sc ?>-700 font-bold px-2 py-0.5 rounded-full capitalize"><?= htmlspecialchars($fpStatus) ?></span>
                                                <span class="text-[10px] text-gray-400"><i class="fa-regular fa-comment"></i> <?= (int)($fp['reply_count'] ?? 0) ?> replies</span>
                                            </div>
                                        </div>
                                        <div class="text-[10px] text-gray-400 shrink-0"><?= !empty($fp['created_at']) ? date('d M', strtotime($fp['created_at'])) : '' ?></div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php else: ?>
                                <div class="bg-gray-50 rounded-xl p-6 border border-dashed border-gray-200 text-center">
                                    <i class="fa-solid fa-comments text-3xl text-gray-300 mb-2 block"></i>
                                    <p class="text-sm text-gray-500 font-medium">No forum questions yet</p>
                                    <a href="forum.php" class="text-xs text-[#2D6A4F] font-bold mt-1 inline-block hover:underline">Ask the community →</a>
                                </div>
                                <?php endif; ?>
                            </div>

                        </div>
                    </div>

                    <!-- ╔════════════════════════════════════╗
                         ║  TAB: EDIT INFO                    ║
                         ╚════════════════════════════════════╝ -->
                    <div id="pane_edit" class="tab-pane <?= ($activeTab === 'edit') ? 'active' : '' ?>">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="update_profile">
                            <div class="space-y-5">

                                <!-- Personal -->
                                <div>
                                    <h3 class="font-bold text-gray-700 text-sm mb-3 flex items-center gap-2">
                                        <i class="fa-solid fa-user text-[#2D6A4F] text-xs"></i> Personal Details
                                    </h3>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-bold text-gray-600 mb-1.5">Full Name <span class="text-red-500">*</span></label>
                                            <input type="text" name="name" required class="form-ctrl" value="<?= htmlspecialchars($name) ?>">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-600 mb-1.5">Mobile Number <span class="text-red-500">*</span></label>
                                            <input type="tel" name="phone" maxlength="10" required class="form-ctrl" value="<?= htmlspecialchars($phone) ?>">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-xs font-bold text-gray-600 mb-1.5">Email Address <span class="text-gray-400 font-normal text-[11px]">(Optional — for scheme alerts)</span></label>
                                            <input type="email" name="email" class="form-ctrl" value="<?= htmlspecialchars($email) ?>" placeholder="e.g. farmer@example.com">
                                        </div>
                                    </div>
                                </div>

                                <div class="border-t border-gray-100"></div>

                                <!-- Location -->
                                <div>
                                    <h3 class="font-bold text-gray-700 text-sm mb-3 flex items-center gap-2">
                                        <i class="fa-solid fa-map-location-dot text-[#F4A261] text-xs"></i> Farm Location
                                    </h3>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                        <div>
                                            <label class="block text-xs font-bold text-gray-600 mb-1.5">State</label>
                                            <select name="state" class="form-ctrl" onchange="onStateChange(this.value)">
                                                <option value="">-- Select State --</option>
                                                <?php
                                                $stateOptions = ['Maharashtra','Uttar Pradesh','Punjab','Haryana','Madhya Pradesh','Gujarat','Karnataka','Andhra Pradesh','Telangana','Rajasthan','Bihar','West Bengal','Tamil Nadu','Odisha','Kerala','Assam','Jharkhand','Chhattisgarh','Uttarakhand','Himachal Pradesh'];
                                                if (!empty($state) && !in_array($state, $stateOptions, true)) {
                                                    array_unshift($stateOptions, $state);
                                                }
                                                foreach($stateOptions as $s): ?>
                                                <option value="<?= htmlspecialchars($s) ?>" <?= ($state === $s) ? 'selected' : '' ?>><?= htmlspecialchars($s) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-600 mb-1.5">District</label>
                                            <input type="text" name="district" class="form-ctrl" list="districtList" value="<?= htmlspecialchars($district) ?>" placeholder="e.g. Pune">
                                            <datalist id="districtList"></datalist>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-600 mb-1.5">Village / Taluka</label>
                                            <input type="text" name="village" class="form-ctrl" value="<?= htmlspecialchars($village) ?>" placeholder="e.g. Shirur">
                                        </div>
                                    </div>
                                </div>

                                <div class="border-t border-gray-100"></div>

                                <!-- Farm Profile -->
                                <div>
                                    <h3 class="font-bold text-gray-700 text-sm mb-3 flex items-center gap-2">
                                        <i class="fa-solid fa-tractor text-[#2D6A4F] text-xs"></i> Farm & Soil Profile
                                    </h3>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                        <div>
                                            <label class="block text-xs font-bold text-gray-600 mb-1.5">Land Size (Acres)</label>
                                            <input type="number" name="land_size" step="0.1" min="0" class="form-ctrl" value="<?= htmlspecialchars($land_size) ?>" placeholder="e.g. 2.5">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-600 mb-1.5">Soil Type</label>
                                            <select name="soil_type" class="form-ctrl">
                                                <option value="">-- Select --</option>
                                                <?php
                                                $soilOptions = ['Black (Vertisol)','Red Laterite','Alluvial','Sandy Loam','Clay','Loamy','Silty'];
                                                if (!empty($soil_type) && !in_array($soil_type, $soilOptions, true)) {
                                                    array_unshift($soilOptions, $soil_type);
                                                }
                                                foreach($soilOptions as $s): ?>
                                                <option value="<?= htmlspecialchars($s) ?>" <?= ($soil_type === $s) ? 'selected' : '' ?>><?= htmlspecialchars($s) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-600 mb-1.5">Irrigation Type</label>
                                            <select name="irrigation_type" class="form-ctrl">
                                                <option value="">-- Select --</option>
                                                <?php
                                                $irrOptions = ['Drip Irrigation','Sprinkler','Canal / Flood','Borewell / Pump','Rainfed (No Irrigation)'];
                                                if (!empty($irr_type) && !in_array($irr_type, $irrOptions, true)) {
                                                    array_unshift($irrOptions, $irr_type);
                                                }
                                                foreach($irrOptions as $i): ?>
                                                <option value="<?= htmlspecialchars($i) ?>" <?= ($irr_type === $i) ? 'selected' : '' ?>><?= htmlspecialchars($i) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="sm:col-span-3">
                                            <label class="block text-xs font-bold text-gray-600 mb-1.5">Primary Crops <span class="text-gray-400 font-normal text-[11px]">(comma separated)</span></label>
                                            <input type="text" name="primary_crops" class="form-ctrl" value="<?= htmlspecialchars($crops) ?>" placeholder="e.g. Wheat, Cotton, Soybean">
                                        </div>
                                    </div>
                                </div>

                                <!-- Save -->
                                <div class="flex justify-end gap-3 pt-2 border-t border-gray-100">
                                    <button type="button" onclick="switchTab('overview')" class="px-5 py-2.5 border border-gray-200 text-gray-600 rounded-xl font-semibold text-sm hover:bg-gray-50 transition">
                                        Cancel
                                    </button>
                                    <button type="submit" class="bg-[#2D6A4F] text-white px-6 py-2.5 rounded-xl font-bold text-sm hover:bg-[#1B4332] active:scale-95 transition flex items-center gap-2 shadow-md">
                                        <i class="fa-solid fa-floppy-disk text-xs"></i> Save Changes
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- ╔════════════════════════════════════╗
                         ║  TAB: SECURITY                     ║
                         ╚════════════════════════════════════╝ -->
                    <div id="pane_security" class="tab-pane <?= ($activeTab === 'security') ? 'active' : '' ?>">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                            <!-- Change Password -->
                            <div>
                                <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2 text-sm">
                                    <span class="w-7 h-7 bg-blue-100 text-blue-700 rounded-lg flex items-center justify-center text-xs"><i class="fa-solid fa-lock"></i></span>
                                    Change Password
                                </h3>
                                <form method="POST" action="">
                                    <input type="hidden" name="action" value="change_password">
                                    <div class="space-y-4">
                                        <div>
                                            <label class="block text-xs font-bold text-gray-600 mb-1.5">Current Password <span class="text-red-500">*</span></label>
                                            <div class="relative">
                                                <input type="password" name="current_password" id="cp1" required class="form-ctrl pr-10" placeholder="Your current password">
                                                <button type="button" onclick="togglePwd('cp1',this)" class="absolute right-3 top-2.5 text-gray-400 hover:text-gray-700 text-sm"><i class="fa-regular fa-eye"></i></button>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-600 mb-1.5">New Password <span class="text-red-500">*</span></label>
                                            <div class="relative">
                                                <input type="password" name="new_password" id="cp2" oninput="checkStrength(this.value)" required class="form-ctrl pr-10" placeholder="Min 6 characters">
                                                <button type="button" onclick="togglePwd('cp2',this)" class="absolute right-3 top-2.5 text-gray-400 hover:text-gray-700 text-sm"><i class="fa-regular fa-eye"></i></button>
                                            </div>
                                            <div class="mt-2 h-1.5 bg-gray-200 rounded-full overflow-hidden"><div id="pwdBar" class="h-full rounded-full w-0 transition-all duration-300"></div></div>
                                            <p id="pwdTxt" class="text-[11px] mt-1 font-medium text-gray-400"></p>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-600 mb-1.5">Confirm New Password <span class="text-red-500">*</span></label>
                                            <div class="relative">
                                                <input type="password" name="confirm_password" id="cp3" oninput="checkMatch()" required class="form-ctrl pr-10" placeholder="Repeat new password">
                                                <button type="button" onclick="togglePwd('cp3',this)" class="absolute right-3 top-2.5 text-gray-400 hover:text-gray-700 text-sm"><i class="fa-regular fa-eye"></i></button>
                                            </div>
                                            <p id="matchMsg" class="text-[11px] mt-1 font-medium"></p>
                                        </div>
                                        <button type="submit" class="w-full bg-[#2D6A4F] text-white py-2.5 rounded-xl font-bold text-sm hover:bg-[#1B4332] transition flex items-center justify-center gap-2 shadow-md">
                                            <i class="fa-solid fa-key text-xs"></i> Update Password
                                        </button>
                                    </div>
                                </form>
                            </div>

                            <!-- Security Info -->
                            <div class="space-y-4">
                                <div>
                                    <h3 class="font-bold text-gray-800 mb-3 flex items-center gap-2 text-sm">
                                        <span class="w-7 h-7 bg-emerald-100 text-emerald-700 rounded-lg flex items-center justify-center text-xs"><i class="fa-solid fa-shield-halved"></i></span>
                                        Security Status
                                    </h3>
                                    <div class="space-y-2">
                                        <?php
                                        $secChecks = [
                                            ['label' => 'Password Protected', 'ok' => true,         'icon' => 'fa-lock'],
                                            ['label' => 'Phone Verified',      'ok' => !empty($phone), 'icon' => 'fa-phone'],
                                            ['label' => 'Email Linked',        'ok' => !empty($email), 'icon' => 'fa-envelope'],
                                            ['label' => 'Farm Profile Complete','ok' => $completionPct >= 80, 'icon' => 'fa-tractor'],
                                        ];
                                        foreach ($secChecks as $sc): $c = $sc['ok'] ? 'emerald' : 'amber'; ?>
                                        <div class="flex items-center justify-between bg-<?= $c ?>-50 border border-<?= $c ?>-100 rounded-xl px-4 py-3">
                                            <div class="flex items-center gap-2.5 text-sm font-medium text-gray-800">
                                                <i class="fa-solid <?= $sc['icon'] ?> text-<?= $c ?>-600 w-4 text-xs"></i>
                                                <?= $sc['label'] ?>
                                            </div>
                                            <span class="text-xs font-bold text-<?= $c ?>-700"><?= $sc['ok'] ? '✓ Done' : '⚠ Pending' ?></span>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <div class="bg-red-50 border border-red-100 rounded-xl p-4">
                                    <h4 class="font-bold text-red-800 text-sm mb-2 flex items-center gap-2">
                                        <i class="fa-solid fa-triangle-exclamation text-red-500"></i> Danger Zone
                                    </h4>
                                    <p class="text-xs text-red-600 mb-3">End your current session and log out of SASMF.</p>
                                    <a href="../auth/logout.php" onclick="return confirm('Logout of SASMF?')"
                                       class="inline-flex items-center gap-2 bg-red-100 text-red-700 border border-red-200 px-4 py-2 rounded-lg text-xs font-bold hover:bg-red-200 transition">
                                        <i class="fa-solid fa-right-from-bracket text-xs"></i> Logout from this device
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                </div><!-- /tab content -->
            </div><!-- /tabs card -->
        </div><!-- /max-w -->
    </div><!-- /scroll -->
</main>

<script>
// ── Tab switching ───────────────────────────────────────────
function switchTab(id) {
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    const pane = document.getElementById('pane_' + id);
    const btn  = document.getElementById('tab_' + id);
    if (pane) pane.classList.add('active');
    if (btn)  btn.classList.add('active');
    if (history.replaceState) {
        const url = new URL(window.location.href);
        url.searchParams.set('tab', id);
        history.replaceState(null, '', url.toString());
    }
}

// ── District autocomplete ───────────────────────────────────
const stateDistricts = {
    "Maharashtra":["Pune","Nashik","Nagpur","Ahmednagar","Solapur","Kolhapur","Aurangabad","Satara","Jalgaon","Amravati","Nanded","Latur","Sangli"],
    "Uttar Pradesh":["Lucknow","Kanpur","Varanasi","Prayagraj","Agra","Meerut","Bareilly","Aligarh","Gorakhpur","Jhansi"],
    "Punjab":["Ludhiana","Amritsar","Jalandhar","Patiala","Bathinda","Hoshiarpur","Firozpur","Sangrur","Gurdaspur"],
    "Haryana":["Karnal","Hisar","Ambala","Rohtak","Sirsa","Sonipat","Panipat","Yamunanagar","Kurukshetra"],
    "Madhya Pradesh":["Indore","Bhopal","Jabalpur","Gwalior","Ujjain","Sagar","Dewas","Satna","Ratlam"],
    "Gujarat":["Ahmedabad","Surat","Vadodara","Rajkot","Bhavnagar","Jamnagar","Junagadh","Mehsana","Anand","Banaskantha"],
    "Karnataka":["Bengaluru Rural","Belagavi","Mysuru","Tumakuru","Ballari","Vijayapura","Shivamogga","Dharwad","Kalaburagi"],
    "Rajasthan":["Jaipur","Jodhpur","Kota","Bikaner","Ajmer","Udaipur","Bhilwara","Alwar","Sikar"],
    "Bihar":["Patna","Gaya","Bhagalpur","Muzaffarpur","Purnia","Darbhanga","Samastipur","Begusarai"],
    "Andhra Pradesh":["Visakhapatnam","Vijayawada","Guntur","Nellore","Kurnool","Kakinada","Rajahmundry"],
    "Telangana":["Hyderabad","Warangal","Nizamabad","Karimnagar","Khammam","Nalgonda"],
    "Tamil Nadu":["Coimbatore","Madurai","Tiruchirappalli","Salem","Tirunelveli","Thanjavur"],
    "West Bengal":["Burdwan","Murshidabad","Nadia","Hooghly","Midnapore","Birbhum","Malda"],
};
function onStateChange(state) {
    const dl = document.getElementById('districtList');
    if (!dl) return;
    dl.innerHTML = '';
    (stateDistricts[state] || []).forEach(d => {
        const o = document.createElement('option'); o.value = d; dl.appendChild(o);
    });
}
document.addEventListener('DOMContentLoaded', () => {
    const sel = document.querySelector('[name="state"]');
    if (sel?.value) onStateChange(sel.value);
});

// ── Password tools ──────────────────────────────────────────
function togglePwd(id, btn) {
    const f = document.getElementById(id);
    const i = btn.querySelector('i');
    f.type = f.type === 'password' ? 'text' : 'password';
    i.className = f.type === 'text' ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
}
function checkStrength(v) {
    const bar = document.getElementById('pwdBar');
    const txt = document.getElementById('pwdTxt');
    let s = 0;
    if (v.length >= 6) s++;
    if (v.length >= 8) s++;
    if (/[A-Z]/.test(v) && /[0-9]/.test(v)) s++;
    if (/[^A-Za-z0-9]/.test(v)) s++;
    const levels = [
        {w:'0%',c:'transparent',l:''},
        {w:'25%',c:'#ef4444',l:'Weak'},
        {w:'55%',c:'#f59e0b',l:'Fair'},
        {w:'80%',c:'#3b82f6',l:'Good'},
        {w:'100%',c:'#22c55e',l:'Strong 💪'},
    ];
    const lv = levels[Math.min(s, 4)];
    bar.style.width = v.length === 0 ? '0%' : lv.w;
    bar.style.backgroundColor = lv.c;
    txt.textContent = v.length === 0 ? '' : lv.l;
    txt.style.color = lv.c;
}
function checkMatch() {
    const np = document.getElementById('cp2').value;
    const cp = document.getElementById('cp3').value;
    const msg = document.getElementById('matchMsg');
    if (!cp) { msg.textContent = ''; return; }
    msg.textContent = np === cp ? '✓ Passwords match' : '✕ Does not match';
    msg.style.color  = np === cp ? '#22c55e' : '#ef4444';
}
</script>
</body>
</html>
