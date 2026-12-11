<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

// Allow accessing register page directly


// Language toggle support
$lang = $_GET['lang'] ?? $_SESSION['lang'] ?? 'en';
if (!in_array($lang, ['en', 'hi'])) {
    $lang = 'en';
}
$_SESSION['lang'] = $lang;

$error = '';
$success = false;

// Form values retention
$name = '';
$phone = '';
$email = '';
$state = '';
$district = '';
$village = '';
$land_size = '';
$soil_type = '';
$irrigation_type = '';
$primary_crops = [];
$role = 'farmer';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $state = trim($_POST['state'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $village = trim($_POST['village'] ?? '');
    $land_size = !empty($_POST['land_size']) ? (float)$_POST['land_size'] : null;
    $soil_type = trim($_POST['soil_type'] ?? '');
    $irrigation_type = trim($_POST['irrigation_type'] ?? '');

    // Role validation
    $allowed_roles = ['farmer', 'expert'];
    $role = trim($_POST['role'] ?? 'farmer');
    if (!in_array($role, $allowed_roles)) $role = 'farmer';
    
    // Primary crops (array or string)
    if (isset($_POST['primary_crops']) && is_array($_POST['primary_crops'])) {
        $primary_crops = array_map('trim', $_POST['primary_crops']);
        $crops_string = implode(', ', $primary_crops);
    } else {
        $crops_string = trim($_POST['primary_crops'] ?? '');
        $primary_crops = !empty($crops_string) ? explode(', ', $crops_string) : [];
    }

    // Validations
    if (empty($name) || empty($phone) || empty($password) || empty($confirm_password)) {
        $error = ($lang === 'hi') ? "कृपया सभी आवश्यक फ़ील्ड भरें।" : "Please fill in all required fields.";
    } elseif (!preg_match('/^[6-9]\d{9}$/', $phone)) {
        $error = ($lang === 'hi') ? "कृपया एक मान्य 10-अंकीय मोबाइल नंबर दर्ज करें।" : "Please enter a valid 10-digit Indian mobile number.";
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = ($lang === 'hi') ? "कृपया एक मान्य ईमेल पता दर्ज करें।" : "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = ($lang === 'hi') ? "पासवर्ड कम से कम 6 वर्णों का होना चाहिए।" : "Password must be at least 6 characters long.";
    } elseif ($password !== $confirm_password) {
        $error = ($lang === 'hi') ? "पासवर्ड मेल नहीं खाते।" : "Passwords do not match.";
    } else {
        $db = DB::getInstance();

        // Check if phone exists
        $existingPhone = $db->fetchOne("SELECT id FROM users WHERE phone = ?", [$phone]);
        if ($existingPhone) {
            $error = ($lang === 'hi') ? "इस फ़ोन नंबर के साथ पहले से ही एक खाता मौजूद है।" : "An account with this phone number already exists.";
        } else {
            // Check if email exists (if email is provided)
            $email_val = !empty($email) ? $email : null;
            if ($email_val !== null) {
                $existingEmail = $db->fetchOne("SELECT id FROM users WHERE email = ?", [$email_val]);
                if ($existingEmail) {
                    $error = ($lang === 'hi') ? "इस ईमेल के साथ पहले से ही एक खाता मौजूद है।" : "An account with this email address already exists.";
                }
            }

            if (empty($error)) {
                try {
                    $db->query("BEGIN");

                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $db->execute("INSERT INTO users (name, phone, email, password_hash, role, language) VALUES (?, ?, ?, ?, ?, ?)", 
                                [$name, $phone, $email_val, $hash, $role, $lang]);

                    $user_id = $db->lastInsertId();

                    $db->execute("INSERT INTO farmer_profiles (user_id, state, district, village, land_size_acres, soil_type, irrigation_type, primary_crops) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                                [$user_id, $state, $district, $village, $land_size, $soil_type, $irrigation_type, $crops_string]);

                    $db->query("COMMIT");

                    // Auto-login registered user
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['user_name'] = $name;
                    $_SESSION['role'] = $role;
                    $_SESSION['lang'] = $lang;
                    $_SESSION['district'] = !empty($district) ? $district : 'Pune';
                    $_SESSION['state'] = !empty($state) ? $state : 'Maharashtra';

                    $success = true;
                } catch (Exception $e) {
                    $db->query("ROLLBACK");
                    $error = ($lang === 'hi') ? "पंजीकरण विफल रहा। कृपया पुन: प्रयास करें।" : "Registration failed. Please try again.";
                    error_log($e->getMessage());
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= ($lang === 'hi') ? 'किसान पंजीकरण' : 'Farmer Registration' ?> - <?= APP_NAME ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;500;600;700&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Auth CSS -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/auth.css">
</head>
<body>
<div class="auth-layout">
    
    <!-- Left Hero Banner (Desktop) -->
    <div class="auth-hero">
        <div class="auth-hero-header">
            <div class="auth-brand-icon">
                <i class="fas fa-wheat-awn"></i>
            </div>
            <div>
                <h3 style="margin: 0; font-size: 1.25rem; font-weight: 700; color: #ffffff;">SASMF</h3>
                <p style="margin: 0; font-size: 0.8rem; color: #74C69D;">Smart Advisory System</p>
            </div>
        </div>

        <div class="auth-hero-content">
            <div class="auth-badge">
                <i class="fas fa-seedling"></i>
                <?= ($lang === 'hi') ? 'कृषि क्रांति 2.0' : 'Next-Gen AgriTech Platform' ?>
            </div>
            <h1 class="auth-hero-title">
                <?= ($lang === 'hi') ? 'स्मार्ट खेती, <span>अधिक उपज</span>' : 'Empowering Farmers with <span>AI Precision</span>' ?>
            </h1>
            <p class="auth-hero-desc">
                <?= ($lang === 'hi') 
                    ? 'AI फसल सलाह, त्वरित कीट पहचान, वास्तविक समय मंडी भाव और सरकारी योजनाओं के साथ अपने खेत को समृद्ध बनाएं।' 
                    : 'Join thousands of farmers maximizing crop yields with localized AI advisories, instant pest diagnosis, live mandi rates, and direct weather alerts.' ?>
            </p>

            <div class="auth-features-list">
                <div class="auth-feature-item">
                    <div class="auth-feature-icon"><i class="fas fa-brain"></i></div>
                    <div>
                        <strong><?= ($lang === 'hi') ? 'AI आधारित फसल सिफारिश' : 'AI Crop Advisory' ?></strong>
                        <div style="font-size: 0.82rem; color: var(--auth-muted);"><?= ($lang === 'hi') ? 'मिट्टी और मौसम के अनुकूल सबसे लाभकारी फसलें' : 'Personalized to your soil NPK, pH & weather data' ?></div>
                    </div>
                </div>
                <div class="auth-feature-item">
                    <div class="auth-feature-icon"><i class="fas fa-bug"></i></div>
                    <div>
                        <strong><?= ($lang === 'hi') ? 'तुरंत कीट एवं रोग निदान' : 'Instant Pest & Disease Diagnosis' ?></strong>
                        <div style="font-size: 0.82rem; color: var(--auth-muted);"><?= ($lang === 'hi') ? 'पत्ती की तस्वीर अपलोड करें और उपचार पाएं' : 'Take a leaf photo for instant cure recommendations' ?></div>
                    </div>
                </div>
                <div class="auth-feature-item">
                    <div class="auth-feature-icon"><i class="fas fa-chart-line"></i></div>
                    <div>
                        <strong><?= ($lang === 'hi') ? 'लाइव मंडी भाव व मौसम' : 'Live Mandi Prices & Forecasts' ?></strong>
                        <div style="font-size: 0.82rem; color: var(--auth-muted);"><?= ($lang === 'hi') ? 'अपनी नजदीकी एपीएमसी मंडी के सही दाम जानें' : 'Real-time APMC commodity prices & rain alerts' ?></div>
                    </div>
                </div>
            </div>

            <div class="auth-stats-strip">
                <div>
                    <div class="auth-stat-num">50,000+</div>
                    <div class="auth-stat-lbl"><?= ($lang === 'hi') ? 'पंजीकृत किसान' : 'Active Farmers' ?></div>
                </div>
                <div>
                    <div class="auth-stat-num">94.8%</div>
                    <div class="auth-stat-lbl"><?= ($lang === 'hi') ? 'रोग पहचान सटीकता' : 'Diagnosis Accuracy' ?></div>
                </div>
                <div>
                    <div class="auth-stat-num">100% Free</div>
                    <div class="auth-stat-lbl"><?= ($lang === 'hi') ? 'सरकारी योजना सहयोग' : 'Govt Support' ?></div>
                </div>
            </div>
        </div>

        <div style="font-size: 0.8rem; color: var(--auth-muted);">
            &copy; <?= date('Y') ?> SASMF. <?= ($lang === 'hi') ? 'सभी अधिकार सुरक्षित।' : 'All rights reserved.' ?>
        </div>
    </div>

    <!-- Right Form Container -->
    <div class="auth-form-container">
        
        <!-- Top Navigation Bar -->
        <div class="auth-top-bar">
            <a href="<?= APP_URL ?>/index.php" class="auth-back-link">
                <i class="fas fa-arrow-left"></i>
                <?= ($lang === 'hi') ? 'मुख्य पृष्ठ पर वापस जाएं' : 'Back to Home' ?>
            </a>
            
            <div style="display: flex; align-items: center; gap: 12px;">
                <a href="login.php" style="color: var(--auth-accent); font-weight: 600; font-size: 0.85rem; text-decoration: none; display: flex; align-items: center; gap: 5px;">
                    <i class="fas fa-right-to-bracket"></i> <?= ($lang === 'hi') ? 'लॉग इन करें' : 'Log In' ?>
                </a>
                <div class="lang-switch-box">
                    <a href="?lang=en" class="lang-btn <?= ($lang === 'en') ? 'active' : '' ?>">English</a>
                    <a href="?lang=hi" class="lang-btn <?= ($lang === 'hi') ? 'active' : '' ?>">हिंदी</a>
                </div>
            </div>
        </div>

        <div class="auth-card">
            
            <?php if ($success): ?>
                <!-- Registration Success Screen -->
                <div class="success-card">
                    <div class="success-icon-wrap">
                        <i class="fas fa-check"></i>
                    </div>
                    <h2 style="font-size: 1.6rem; font-weight: 700; color: #ffffff; margin-bottom: 0.5rem;">
                        <?= ($lang === 'hi') ? 'पंजीकरण सफल!' : 'Registration Successful!' ?>
                    </h2>
                    <p style="color: #CBD5E1; font-size: 0.95rem; margin-bottom: 1.5rem;">
                        <?= ($lang === 'hi') 
                            ? 'नमस्ते ' . htmlspecialchars($name) . ', आपका किसान खाता सफलतापूर्वक बना दिया गया है।' 
                            : 'Welcome aboard, ' . htmlspecialchars($name) . '! Your SASMF farmer profile is ready.' ?>
                    </p>

                    <div style="background: rgba(255,255,255,0.05); border: 1px solid var(--auth-border); border-radius: 12px; padding: 1rem; margin-bottom: 1.75rem; text-align: left;">
                        <div style="font-size: 0.85rem; color: var(--auth-muted); margin-bottom: 4px;"><?= ($lang === 'hi') ? 'पंजीकृत मोबाइल:' : 'Registered Phone:' ?></div>
                        <div style="font-size: 1.1rem; font-weight: 700; color: #ffffff; font-family: monospace; letter-spacing: 0.5px;"><?= htmlspecialchars($phone) ?></div>
                        <?php if (!empty($email)): ?>
                            <div style="font-size: 0.85rem; color: var(--auth-muted); margin-top: 8px; margin-bottom: 4px;"><?= ($lang === 'hi') ? 'पंजीकृत ईमेल:' : 'Registered Email:' ?></div>
                            <div style="font-size: 0.95rem; font-weight: 500; color: #ffffff;"><i class="fas fa-envelope" style="color: var(--auth-accent); margin-right: 8px;"></i> <?= htmlspecialchars($email) ?></div>
                        <?php endif; ?>
                    </div>

                    <?php
                        $redirectUrl = ($role === 'expert') ? (APP_URL . "/expert/dashboard.php") : (APP_URL . "/farmer/dashboard.php");
                        $roleLabel = ['farmer' => 'Farmer Dashboard', 'expert' => 'Expert Portal'];
                        $roleLabelHi = ['farmer' => 'किसान डैशबोर्ड', 'expert' => 'विशेषज्ञ पोर्टल'];
                    ?>
                    <a href="<?= $redirectUrl ?>" class="btn-auth-primary" style="width: 100%; text-decoration: none; box-sizing: border-box;">
                        <i class="fas fa-tachometer-alt"></i>
                        <?= ($lang === 'hi') ? ($roleLabelHi[$role] ?? 'डैशबोर्ड पर जाएं') : ('Go to ' . ($roleLabel[$role] ?? 'Dashboard')) ?>
                    </a>
                    
                    <div style="margin-top: 1rem; display: inline-flex; align-items: center; gap: 6px; font-size: 0.8rem; color: var(--auth-muted); background: rgba(255,255,255,0.05); border: 1px solid var(--auth-border); border-radius: 8px; padding: 6px 12px;">
                        <?php
                        $roleIcons = ['farmer' => 'fa-tractor', 'expert' => 'fa-user-graduate'];
                        $roleNames = ['farmer' => 'Farmer', 'expert' => 'Agricultural Expert'];
                        ?>
                        <i class="fas <?= $roleIcons[$role] ?? 'fa-user' ?>" style="color: var(--auth-accent);"></i>
                        Registered as: <strong style="color: #fff;"><?= $roleNames[$role] ?? 'User' ?></strong>
                    </div>

                    <div style="margin-top: 1.25rem; font-size: 0.85rem; color: var(--auth-muted);">
                        <?= ($lang === 'hi') ? '5 सेकंड में स्वचालित रूप से भेजा जा रहा है...' : 'Redirecting to your dashboard in 5 seconds...' ?>
                    </div>
                </div>
                <script>
                    setTimeout(() => {
                        window.location.href = "<?= $redirectUrl ?>";
                    }, 5000);
                </script>
            <?php else: ?>
                
                <!-- Form Header -->
                <div class="auth-header">
                    <h2><?= ($lang === 'hi') ? 'नया पंजीकरण' : 'Create Your Account' ?></h2>
                    <p><?= ($lang === 'hi') ? 'कृषि विशेषज्ञ सलाह एवं सहायता के लिए निःशुल्क जुड़ें' : 'Join SASMF free — select your role to get started' ?></p>
                    <div style="margin-top: 8px; font-size: 0.85rem; color: var(--auth-muted);">
                        <?= ($lang === 'hi') ? 'पहले से खाता है?' : 'Already have an account?' ?>
                        <a href="login.php" style="color: var(--auth-accent); font-weight: 600; text-decoration: underline; margin-left: 4px;"><?= ($lang === 'hi') ? 'लॉग इन करें' : 'Log In' ?></a>
                    </div>
                </div>

                <!-- Error Display -->
                <?php if ($error): ?>
                    <div class="alert-box error">
                        <i class="fas fa-exclamation-circle" style="font-size: 1.1rem; margin-top: 2px;"></i>
                        <div><?= htmlspecialchars($error) ?></div>
                    </div>
                <?php endif; ?>

                <!-- Progress Step Wizard -->
                <div class="step-wizard" id="stepWizard">
                    <div class="step-wizard-progress" id="stepProgress"></div>
                    <div class="step-item active" data-step="1" onclick="jumpToStep(1)">
                        <div class="step-circle"><i class="fas fa-user"></i></div>
                        <span class="step-text"><?= ($lang === 'hi') ? 'खाता विवरण' : 'Account' ?></span>
                    </div>
                    <div class="step-item" data-step="2" onclick="jumpToStep(2)">
                        <div class="step-circle"><i class="fas fa-map-marker-alt"></i></div>
                        <span class="step-text"><?= ($lang === 'hi') ? 'खेत का स्थान' : 'Location' ?></span>
                    </div>
                    <div class="step-item" data-step="3" onclick="jumpToStep(3)">
                        <div class="step-circle"><i class="fas fa-tractor"></i></div>
                        <span class="step-text"><?= ($lang === 'hi') ? 'फसल व मिट्टी' : 'Farm Profile' ?></span>
                    </div>
                </div>

                <!-- Registration Multi-Step Form -->
                <form method="POST" action="" id="registrationForm" novalidate>
                    
                    <!-- STEP 1: Account Credentials -->
                    <div class="step-pane active" id="stepPane1">

                        <!-- ROLE SELECTOR (Requested Feature) -->
                        <div class="form-group" style="margin-bottom: 1.25rem;">
                            <label class="form-label">
                                <span><?= ($lang === 'hi') ? 'मैं हूँ एक' : 'I am registering as' ?><span class="req">*</span></span>
                                <span class="hint"><?= ($lang === 'hi') ? 'भूमिका चुनें' : 'Choose your role' ?></span>
                            </label>
                            <input type="hidden" name="role" id="roleInput" value="<?= htmlspecialchars($role) ?>" required>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 6px;">
                                <?php
                                $roles = [
                                    ['value' => 'farmer',     'icon' => 'fa-tractor',      'en' => 'Farmer',               'hi' => 'किसान',       'en_desc' => 'Crop advisory & subsidies', 'hi_desc' => 'फसल सलाह व सब्सिडी'],
                                    ['value' => 'expert',     'icon' => 'fa-user-graduate', 'en' => 'Agricultural Expert',  'hi' => 'कृषि विशेषज्ञ', 'en_desc' => 'Provide expert answers', 'hi_desc' => 'विशेषज्ञ उत्तर दें'],
                                ];
                                foreach ($roles as $r): 
                                    $isSelected = ($role === $r['value']);
                                ?>
                                <div class="role-card <?= $isSelected ? 'role-card-active' : '' ?>" 
                                     onclick="selectRole('<?= $r['value'] ?>', this)"
                                     id="roleCard_<?= $r['value'] ?>">
                                    <div class="role-card-icon">
                                        <i class="fas <?= $r['icon'] ?>"></i>
                                    </div>
                                    <div class="role-card-body">
                                        <div class="role-card-title"><?= ($lang === 'hi') ? $r['hi'] : $r['en'] ?></div>
                                        <div class="role-card-desc"><?= ($lang === 'hi') ? $r['hi_desc'] : $r['en_desc'] ?></div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- DYNAMIC EXPERT ROLE FIELDS -->
                            <div id="expertFieldsBlock" style="display: none; margin-top: 12px; padding: 12px; background: rgba(82, 183, 136, 0.08); border: 1px solid var(--auth-accent); border-radius: 10px;">
                                <div style="font-size: 0.82rem; font-weight: 700; color: var(--auth-accent); margin-bottom: 8px;"><i class="fas fa-user-graduate"></i> Agricultural Expert Credentials</div>
                                <div class="form-grid form-grid-2">
                                    <div class="form-group" style="margin-bottom: 8px;">
                                        <label class="form-label">Specialization Domain</label>
                                        <select name="expert_specialization" class="form-control" style="font-size: 0.82rem;">
                                            <option value="Plant Pathology">Plant Pathology & Pest Cure</option>
                                            <option value="Agronomy">Agronomy & Crop Management</option>
                                            <option value="Soil Science">Soil Science & Fertilizers</option>
                                            <option value="Entomology">Entomology & Insect Control</option>
                                            <option value="Horticulture">Horticulture & Cash Crops</option>
                                        </select>
                                    </div>
                                    <div class="form-group" style="margin-bottom: 8px;">
                                        <label class="form-label">Institution / University</label>
                                        <input type="text" name="expert_institution" placeholder="e.g. ICAR / SAU / KVK" class="form-control" style="font-size: 0.82rem;">
                                    </div>
                                </div>
                            </div>



                            <div id="roleError" style="color: #ef4444; font-size: 0.78rem; margin-top: 6px; display: none;">
                                <i class="fas fa-exclamation-circle"></i>
                                <?= ($lang === 'hi') ? 'कृपया अपनी भूमिका चुनें।' : 'Please select your role to continue.' ?>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="name">
                                <span><?= ($lang === 'hi') ? 'पूरा नाम' : 'Full Name' ?><span class="req">*</span></span>
                                <span class="hint"><?= ($lang === 'hi') ? 'आधार अनुसार' : 'As per Aadhaar/Records' ?></span>
                            </label>
                            <div class="input-wrap">
                                <i class="fas fa-user input-icon"></i>
                                <input type="text" id="name" name="name" class="form-control" 
                                       placeholder="<?= ($lang === 'hi') ? 'उदा. रमेश पाटिल' : 'e.g. Ramesh Patil' ?>" 
                                       value="<?= htmlspecialchars($name) ?>" required>
                            </div>
                        </div>

                        <div class="form-grid form-grid-2">
                            <div class="form-group">
                                <label class="form-label" for="phone">
                                    <span><?= ($lang === 'hi') ? 'मोबाइल नंबर' : 'Mobile Number' ?><span class="req">*</span></span>
                                    <span class="hint">10 digits</span>
                                </label>
                                <div class="input-wrap">
                                    <i class="fas fa-phone-alt input-icon"></i>
                                    <input type="tel" id="phone" name="phone" class="form-control" maxlength="10" 
                                           placeholder="9876543210" 
                                           value="<?= htmlspecialchars($phone) ?>" required>
                                </div>
                            </div>

                            <!-- EMAIL FIELD (Requested by user) -->
                            <div class="form-group">
                                <label class="form-label" for="email">
                                    <span><?= ($lang === 'hi') ? 'ईमेल पता' : 'Email Address' ?></span>
                                    <span class="hint"><?= ($lang === 'hi') ? 'वैकल्पिक' : 'Optional' ?></span>
                                </label>
                                <div class="input-wrap">
                                    <i class="fas fa-envelope input-icon"></i>
                                    <input type="email" id="email" name="email" class="form-control" 
                                           placeholder="<?= ($lang === 'hi') ? 'उदा. farmer@example.com' : 'e.g. farmer@example.com' ?>" 
                                           value="<?= htmlspecialchars($email) ?>">
                                </div>
                            </div>
                        </div>

                        <div class="form-grid form-grid-2">
                            <div class="form-group">
                                <label class="form-label" for="password">
                                    <span><?= ($lang === 'hi') ? 'पासवर्ड' : 'Password' ?><span class="req">*</span></span>
                                    <span class="hint">Min 6 chars</span>
                                </label>
                                <div class="input-wrap">
                                    <i class="fas fa-lock input-icon"></i>
                                    <input type="password" id="password" name="password" class="form-control" 
                                           placeholder="••••••••" required>
                                    <span class="pwd-toggle" onclick="togglePasswordVisibility('password', this)">
                                        <i class="far fa-eye"></i>
                                    </span>
                                </div>
                                <div class="strength-meter-wrap">
                                    <div class="strength-bar-bg">
                                        <div class="strength-bar" id="strengthBar"></div>
                                    </div>
                                    <div class="strength-info">
                                        <span><?= ($lang === 'hi') ? 'मजबूती:' : 'Strength:' ?></span>
                                        <span id="strengthText" style="font-weight: 600;">-</span>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="confirm_password">
                                    <span><?= ($lang === 'hi') ? 'पासवर्ड की पुष्टि' : 'Confirm Password' ?><span class="req">*</span></span>
                                    <span class="hint" id="matchHint"></span>
                                </label>
                                <div class="input-wrap">
                                    <i class="fas fa-shield-alt input-icon"></i>
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                                           placeholder="••••••••" required>
                                    <span class="pwd-toggle" onclick="togglePasswordVisibility('confirm_password', this)">
                                        <i class="far fa-eye"></i>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="wizard-actions">
                            <button type="button" id="step1NextBtn" class="btn-auth-primary" onclick="handleStep1Next()" style="width: 100%;">
                                <span><?= ($lang === 'hi') ? 'अगला: खेत का स्थान' : 'Next: Farm Location' ?></span>
                                <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>

                    </div>

                    <!-- STEP 2: Location & Land -->
                    <div class="step-pane" id="stepPane2">
                        
                        <div class="form-grid form-grid-2">
                            <div class="form-group">
                                <label class="form-label" for="state">
                                    <span><?= ($lang === 'hi') ? 'राज्य' : 'State' ?><span class="req">*</span></span>
                                </label>
                                <div class="input-wrap">
                                    <i class="fas fa-map input-icon"></i>
                                    <select id="state" name="state" class="form-control" onchange="onStateChange(this.value)" required>
                                        <option value=""><?= ($lang === 'hi') ? '-- राज्य चुनें --' : '-- Select State --' ?></option>
                                        <option value="Maharashtra" <?= ($state === 'Maharashtra') ? 'selected' : '' ?>>Maharashtra (महाराष्ट्र)</option>
                                        <option value="Uttar Pradesh" <?= ($state === 'Uttar Pradesh') ? 'selected' : '' ?>>Uttar Pradesh (उत्तर प्रदेश)</option>
                                        <option value="Punjab" <?= ($state === 'Punjab') ? 'selected' : '' ?>>Punjab (पंजाब)</option>
                                        <option value="Haryana" <?= ($state === 'Haryana') ? 'selected' : '' ?>>Haryana (हरियाणा)</option>
                                        <option value="Madhya Pradesh" <?= ($state === 'Madhya Pradesh') ? 'selected' : '' ?>>Madhya Pradesh (मध्य प्रदेश)</option>
                                        <option value="Gujarat" <?= ($state === 'Gujarat') ? 'selected' : '' ?>>Gujarat (गुजरात)</option>
                                        <option value="Karnataka" <?= ($state === 'Karnataka') ? 'selected' : '' ?>>Karnataka (कर्नाटक)</option>
                                        <option value="Andhra Pradesh" <?= ($state === 'Andhra Pradesh') ? 'selected' : '' ?>>Andhra Pradesh (आंध्र प्रदेश)</option>
                                        <option value="Telangana" <?= ($state === 'Telangana') ? 'selected' : '' ?>>Telangana (तेलंगाना)</option>
                                        <option value="Rajasthan" <?= ($state === 'Rajasthan') ? 'selected' : '' ?>>Rajasthan (राजस्थान)</option>
                                        <option value="Bihar" <?= ($state === 'Bihar') ? 'selected' : '' ?>>Bihar (बिहार)</option>
                                        <option value="West Bengal" <?= ($state === 'West Bengal') ? 'selected' : '' ?>>West Bengal (पश्चिम बंगाल)</option>
                                        <option value="Tamil Nadu" <?= ($state === 'Tamil Nadu') ? 'selected' : '' ?>>Tamil Nadu (तमिलनाडु)</option>
                                        <option value="Odisha" <?= ($state === 'Odisha') ? 'selected' : '' ?>>Odisha (ओडिशा)</option>
                                        <option value="Other" <?= ($state === 'Other') ? 'selected' : '' ?>><?= ($lang === 'hi') ? 'अन्य' : 'Other' ?></option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="district">
                                    <span><?= ($lang === 'hi') ? 'जिला' : 'District' ?></span>
                                </label>
                                <div class="input-wrap">
                                    <i class="fas fa-location-arrow input-icon"></i>
                                    <input type="text" id="district" name="district" class="form-control" list="districtList" 
                                           placeholder="<?= ($lang === 'hi') ? 'उदा. पुणे, नाशिक, लखनऊ' : 'e.g. Pune, Nashik, Lucknow' ?>" 
                                           value="<?= htmlspecialchars($district) ?>">
                                    <datalist id="districtList"></datalist>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="village">
                                <span><?= ($lang === 'hi') ? 'गाँव / तालुका / ब्लॉक' : 'Village / Taluka / Block' ?></span>
                                <span class="hint"><?= ($lang === 'hi') ? 'सटीक मौसम के लिए' : 'For accurate weather' ?></span>
                            </label>
                            <div class="input-wrap">
                                <i class="fas fa-home input-icon"></i>
                                <input type="text" id="village" name="village" class="form-control" 
                                       placeholder="<?= ($lang === 'hi') ? 'उदा. बारामती, हवेली' : 'e.g. Baramati, Haveli' ?>" 
                                       value="<?= htmlspecialchars($village) ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="land_size">
                                <span><?= ($lang === 'hi') ? 'कुल कृषि भूमि (एकड़)' : 'Total Agricultural Land (Acres)' ?></span>
                                <span class="hint"><?= ($lang === 'hi') ? 'एकड़ में' : 'in Acres' ?></span>
                            </label>
                            <div class="input-wrap">
                                <i class="fas fa-vector-square input-icon"></i>
                                <input type="number" step="0.1" min="0" max="500" id="land_size" name="land_size" class="form-control" 
                                       placeholder="2.5" 
                                       value="<?= htmlspecialchars($land_size ?? '') ?>">
                            </div>
                            <!-- Quick Select Pills -->
                            <div class="quick-pills">
                                <span class="quick-pill" onclick="setLandSize(1)">1 Acre (सीमांत)</span>
                                <span class="quick-pill" onclick="setLandSize(2.5)">2.5 Acres (छोटा)</span>
                                <span class="quick-pill" onclick="setLandSize(5)">5 Acres (मध्यम)</span>
                                <span class="quick-pill" onclick="setLandSize(10)">10+ Acres (बड़ा)</span>
                            </div>
                        </div>

                        <div class="wizard-actions">
                            <button type="button" class="btn-secondary" onclick="switchStep(1)">
                                <i class="fas fa-arrow-left"></i>
                                <span><?= ($lang === 'hi') ? 'पीछे' : 'Back' ?></span>
                            </button>
                            <button type="button" class="btn-auth-primary" onclick="switchStep(3)">
                                <span><?= ($lang === 'hi') ? 'अगला: फसल विवरण' : 'Next: Crop & Soil' ?></span>
                                <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>

                    </div>

                    <!-- STEP 3: Farm & Crop Profile -->
                    <div class="step-pane" id="stepPane3">
                        
                        <div class="form-grid form-grid-2">
                            <div class="form-group">
                                <label class="form-label" for="soil_type">
                                    <span><?= ($lang === 'hi') ? 'मिट्टी का प्रकार' : 'Soil Type' ?></span>
                                </label>
                                <div class="input-wrap">
                                    <i class="fas fa-mountain input-icon"></i>
                                    <select id="soil_type" name="soil_type" class="form-control">
                                        <option value=""><?= ($lang === 'hi') ? '-- मिट्टी चुनें --' : '-- Select Soil --' ?></option>
                                        <option value="Alluvial" <?= ($soil_type === 'Alluvial') ? 'selected' : '' ?>><?= ($lang === 'hi') ? 'जलोढ़ मिट्टी (Alluvial)' : 'Alluvial Soil' ?></option>
                                        <option value="Black" <?= ($soil_type === 'Black') ? 'selected' : '' ?>><?= ($lang === 'hi') ? 'काली मिट्टी / रेगुर (Black Soil)' : 'Black Soil (Regur)' ?></option>
                                        <option value="Red" <?= ($soil_type === 'Red') ? 'selected' : '' ?>><?= ($lang === 'hi') ? 'लाल और पीली मिट्टी (Red & Yellow)' : 'Red Soil' ?></option>
                                        <option value="Laterite" <?= ($soil_type === 'Laterite') ? 'selected' : '' ?>><?= ($lang === 'hi') ? 'लेटराइट मिट्टी (Laterite)' : 'Laterite Soil' ?></option>
                                        <option value="Sandy Loam" <?= ($soil_type === 'Sandy Loam') ? 'selected' : '' ?>><?= ($lang === 'hi') ? 'बलुई दोमट (Sandy Loam)' : 'Sandy Loam' ?></option>
                                        <option value="Clayey" <?= ($soil_type === 'Clayey') ? 'selected' : '' ?>><?= ($lang === 'hi') ? 'चिकनी मिट्टी (Clayey)' : 'Clayey Soil' ?></option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="irrigation_type">
                                    <span><?= ($lang === 'hi') ? 'सिंचाई का साधन' : 'Irrigation Source' ?></span>
                                </label>
                                <div class="input-wrap">
                                    <i class="fas fa-water input-icon"></i>
                                    <select id="irrigation_type" name="irrigation_type" class="form-control">
                                        <option value=""><?= ($lang === 'hi') ? '-- सिंचाई साधन चुनें --' : '-- Select Irrigation --' ?></option>
                                        <option value="Rainfed" <?= ($irrigation_type === 'Rainfed') ? 'selected' : '' ?>><?= ($lang === 'hi') ? 'वर्षा आधारित (Rainfed)' : 'Rainfed / Monsoon' ?></option>
                                        <option value="Borewell" <?= ($irrigation_type === 'Borewell') ? 'selected' : '' ?>><?= ($lang === 'hi') ? 'बोरवेल / ट्यूबवेल (Borewell)' : 'Tube Well / Borewell' ?></option>
                                        <option value="Canal" <?= ($irrigation_type === 'Canal') ? 'selected' : '' ?>><?= ($lang === 'hi') ? 'नहर (Canal)' : 'Canal System' ?></option>
                                        <option value="Drip" <?= ($irrigation_type === 'Drip') ? 'selected' : '' ?>><?= ($lang === 'hi') ? 'ड्रिप सिंचाई (Drip)' : 'Drip Irrigation' ?></option>
                                        <option value="Sprinkler" <?= ($irrigation_type === 'Sprinkler') ? 'selected' : '' ?>><?= ($lang === 'hi') ? 'फव्वारा सिंचाई (Sprinkler)' : 'Sprinkler System' ?></option>
                                        <option value="Well/Tank" <?= ($irrigation_type === 'Well/Tank') ? 'selected' : '' ?>><?= ($lang === 'hi') ? 'कुआं / तालाब (Well/Tank)' : 'Open Well / Farm Pond' ?></option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <span><?= ($lang === 'hi') ? 'आपकी मुख्य फसलें' : 'Primary Crops Cultivated' ?></span>
                                <span class="hint"><?= ($lang === 'hi') ? 'लागू सभी चुनें' : 'Select all that apply' ?></span>
                            </label>
                            
                            <div class="crop-tags-grid">
                                <?php
                                $cropsList = [
                                    ['Wheat', 'Wheat (गेहूँ)', 'fa-wheat-awn'],
                                    ['Rice', 'Rice (धान/चावल)', 'fa-bowl-rice'],
                                    ['Cotton', 'Cotton (कपास)', 'fa-cloud'],
                                    ['Sugarcane', 'Sugarcane (गन्ना)', 'fa-leaf'],
                                    ['Soybean', 'Soybean (सोयाबीन)', 'fa-seedling'],
                                    ['Maize', 'Maize (मक्का)', 'fa-cubes-stacked'],
                                    ['Mustard', 'Mustard (सरसों)', 'fa-sun'],
                                    ['Gram', 'Gram / Pulses (चना/दालें)', 'fa-circle-dot'],
                                    ['Vegetables', 'Vegetables (सब्जियां)', 'fa-carrot'],
                                    ['Fruits', 'Fruits (फल)', 'fa-apple-whole'],
                                ];
                                foreach ($cropsList as $crop):
                                    $checked = in_array($crop[0], $primary_crops) ? 'checked' : '';
                                ?>
                                    <div class="crop-tag-item">
                                        <input type="checkbox" name="primary_crops[]" value="<?= $crop[0] ?>" id="crop_<?= $crop[0] ?>" <?= $checked ?>>
                                        <label for="crop_<?= $crop[0] ?>" class="crop-tag-label">
                                            <i class="fas <?= $crop[2] ?>"></i>
                                            <span><?= $crop[1] ?></span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="wizard-actions">
                            <button type="button" class="btn-secondary" onclick="switchStep(2)">
                                <i class="fas fa-arrow-left"></i>
                                <span><?= ($lang === 'hi') ? 'पीछे' : 'Back' ?></span>
                            </button>
                            <button type="submit" class="btn-auth-primary" id="submitBtn">
                                <i class="fas fa-user-check"></i>
                                <span><?= ($lang === 'hi') ? 'पंजीकरण पूर्ण करें' : 'Complete Registration' ?></span>
                            </button>
                        </div>

                    </div>

                </form>

                <div class="auth-footer-text">
                    <?= ($lang === 'hi') ? 'पहले से खाता है?' : 'Already have an account?' ?>
                    <a href="login.php"><?= ($lang === 'hi') ? 'लॉग इन करें' : 'Login here' ?></a>
                </div>

            <?php endif; ?>

        </div>
    </div>
</div>

<script>
// State Districts Mapping for quick auto-complete
const stateDistricts = {
    "Maharashtra": ["Pune", "Nashik", "Nagpur", "Ahmednagar", "Solapur", "Kolhapur", "Aurangabad", "Satara", "Jalgaon", "Amravati", "Nanded", "Latur", "Sangli"],
    "Uttar Pradesh": ["Lucknow", "Kanpur", "Varanasi", "Prayagraj", "Agra", "Meerut", "Bareilly", "Aligarh", "Gorakhpur", "Jhansi", "Barabanki", "Ayodhya"],
    "Punjab": ["Ludhiana", "Amritsar", "Jalandhar", "Patiala", "Bathinda", "Hoshiarpur", "Firozpur", "Sangrur", "Gurdaspur", "Moga"],
    "Haryana": ["Karnal", "Hisar", "Ambala", "Rohtak", "Sirsa", "Sonipat", "Panipat", "Yamunanagar", "Kurukshetra", "Fatehabad"],
    "Madhya Pradesh": ["Indore", "Bhopal", "Jabalpur", "Gwalior", "Ujjain", "Sagar", "Dewas", "Satna", "Ratlam", "Rewa"],
    "Gujarat": ["Ahmedabad", "Surat", "Vadodara", "Rajkot", "Bhavnagar", "Jamnagar", "Junagadh", "Mehsana", "Anand", "Banaskantha"],
    "Karnataka": ["Bengaluru Rural", "Belagavi", "Mysuru", "Tumakuru", "Ballari", "Vijayapura", "Shivamogga", "Dharwad", "Kalaburagi", "Mandya"],
    "Rajasthan": ["Jaipur", "Jodhpur", "Kota", "Bikaner", "Ajmer", "Udaipur", "Bhilwara", "Alwar", "Sikar", "Sri Ganganagar"],
    "Bihar": ["Patna", "Gaya", "Bhagalpur", "Muzaffarpur", "Purnia", "Darbhanga", "Samastipur", "Begusarai", "Rohtas"],
    "Andhra Pradesh": ["Visakhapatnam", "Vijayawada", "Guntur", "Nellore", "Kurnool", "Kakinada", "Rajahmundry", "Tirupati"],
    "Telangana": ["Hyderabad", "Warangal", "Nizamabad", "Karimnagar", "Khammam", "Nalgonda", "Mahbubnagar"],
    "Tamil Nadu": ["Coimbatore", "Madurai", "Tiruchirappalli", "Salem", "Tirunelveli", "Thanjavur", "Erode", "Dindigul"],
    "West Bengal": ["Burdwan", "Murshidabad", "Nadia", "Hooghly", "Midnapore", "Birbhum", "Malda", "North 24 Parganas"]
};

function onStateChange(stateName) {
    const datalist = document.getElementById('districtList');
    datalist.innerHTML = '';
    if (stateDistricts[stateName]) {
        stateDistricts[stateName].forEach(dist => {
            const opt = document.createElement('option');
            opt.value = dist;
            datalist.appendChild(opt);
        });
    }
}

// Initial populate if state is set
document.addEventListener('DOMContentLoaded', () => {
    const stateEl = document.getElementById('state');
    if (stateEl && stateEl.value) {
        onStateChange(stateEl.value);
    }
});

// Quick set Land Size
function setLandSize(val) {
    const input = document.getElementById('land_size');
    if (input) {
        input.value = val;
        document.querySelectorAll('.quick-pill').forEach(pill => pill.classList.remove('active'));
        if (event && event.target) {
            event.target.classList.add('active');
        }
    }
}

// Toggle Password Visibility
function togglePasswordVisibility(fieldId, iconContainer) {
    const field = document.getElementById(fieldId);
    const icon = iconContainer.querySelector('i');
    if (field.type === 'password') {
        field.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        field.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Password Strength Meter
const passwordInput = document.getElementById('password');
const strengthBar = document.getElementById('strengthBar');
const strengthText = document.getElementById('strengthText');
const isHindi = "<?= $lang ?>" === "hi";

if (passwordInput) {
    passwordInput.addEventListener('input', () => {
        const val = passwordInput.value;
        let score = 0;
        if (val.length >= 6) score++;
        if (val.length >= 8) score++;
        if (/[A-Z]/.test(val) && /[0-9]/.test(val)) score++;
        if (/[^A-Za-z0-9]/.test(val)) score++;

        if (val.length === 0) {
            strengthBar.style.width = '0%';
            strengthBar.style.backgroundColor = 'transparent';
            strengthText.textContent = '-';
            strengthText.style.color = 'var(--auth-muted)';
        } else if (score <= 1) {
            strengthBar.style.width = '25%';
            strengthBar.style.backgroundColor = 'var(--auth-danger)';
            strengthText.textContent = isHindi ? 'कमज़ोर' : 'Weak';
            strengthText.style.color = 'var(--auth-danger)';
        } else if (score === 2) {
            strengthBar.style.width = '60%';
            strengthBar.style.backgroundColor = 'var(--auth-amber)';
            strengthText.textContent = isHindi ? 'मध्यम' : 'Fair';
            strengthText.style.color = 'var(--auth-amber)';
        } else {
            strengthBar.style.width = '100%';
            strengthBar.style.backgroundColor = 'var(--auth-accent)';
            strengthText.textContent = isHindi ? 'मजबूत' : 'Strong';
            strengthText.style.color = 'var(--auth-accent)';
        }
    });
}

// Password Match Feedback
const confirmInput = document.getElementById('confirm_password');
const matchHint = document.getElementById('matchHint');

if (confirmInput && passwordInput) {
    confirmInput.addEventListener('input', () => {
        if (!confirmInput.value) {
            matchHint.textContent = '';
            return;
        }
        if (confirmInput.value === passwordInput.value) {
            matchHint.textContent = isHindi ? '✓ मेल खाता है' : '✓ Matches';
            matchHint.style.color = 'var(--auth-accent)';
        } else {
            matchHint.textContent = isHindi ? '✕ मेल नहीं खा रहा' : '✕ Does not match';
            matchHint.style.color = 'var(--auth-danger)';
        }
    });
}

// Role Card Selection & Form Adaptation
function selectRole(value, cardEl) {
    document.getElementById('roleInput').value = value;
    document.querySelectorAll('.role-card').forEach(c => c.classList.remove('role-card-active'));
    if (cardEl) cardEl.classList.add('role-card-active');

    const err = document.getElementById('roleError');
    if (err) err.style.display = 'none';

    // Role-specific custom blocks
    const expertBlock = document.getElementById('expertFieldsBlock');

    if (expertBlock) expertBlock.style.display = (value === 'expert') ? 'block' : 'none';

    // Dynamic button label & wizard adaptation
    const nextBtn = document.getElementById('step1NextBtn');
    const stepWizard = document.getElementById('stepWizard');

    if (nextBtn) {
        if (value === 'farmer') {
            nextBtn.innerHTML = `<span>${isHindi ? 'अगला: खेत का स्थान' : 'Next: Farm Location'}</span> <i class="fas fa-arrow-right"></i>`;
            if (stepWizard) stepWizard.style.display = 'flex';
        } else {
            const roleBtnLabels = {
                'expert': isHindi ? 'कृषि विशेषज्ञ के रूप में पंजीकरण पूर्ण करें' : 'Complete Registration as Agricultural Expert'
            };
            nextBtn.innerHTML = `<i class="fas fa-user-check"></i> <span>${roleBtnLabels[value] || 'Complete Registration'}</span>`;
            if (stepWizard) stepWizard.style.display = 'none';
        }
    }
}

function handleStep1Next() {
    const role = document.getElementById('roleInput').value;
    if (role === 'farmer') {
        validateStep1AndProceed();
    } else {
        const name = document.getElementById('name').value;
        const phone = document.getElementById('phone').value;
        const password = document.getElementById('password').value;
        const confirm = document.getElementById('confirm_password').value;

        if (!name || !phone || !password || !confirm) {
            alert(isHindi ? "कृपया सभी आवश्यक फ़ील्ड भरें।" : "Please fill in all required fields (Name, Phone, Password).");
            return;
        }
        if (password !== confirm) {
            alert(isHindi ? "पासवर्ड मेल नहीं खाते।" : "Passwords do not match.");
            return;
        }

        const form = document.getElementById('registrationForm');
        form.submit();
    }
}

// Step Navigation
let currentStep = 1;

function switchStep(stepNumber) {
    if (stepNumber < 1 || stepNumber > 3) return;
    currentStep = stepNumber;

    // Panes
    document.querySelectorAll('.step-pane').forEach((pane, idx) => {
        pane.classList.toggle('active', idx + 1 === stepNumber);
    });

    // Step items
    document.querySelectorAll('.step-item').forEach((item, idx) => {
        const itemStep = idx + 1;
        item.classList.remove('active', 'completed');
        if (itemStep === stepNumber) {
            item.classList.add('active');
        } else if (itemStep < stepNumber) {
            item.classList.add('completed');
            item.querySelector('.step-circle').innerHTML = '<i class="fas fa-check"></i>';
        } else {
            const icons = ['fa-user', 'fa-map-marker-alt', 'fa-tractor'];
            item.querySelector('.step-circle').innerHTML = `<i class="fas ${icons[idx]}"></i>`;
        }
    });

    // Progress Bar
    const progressPercent = ((stepNumber - 1) / 2) * 100;
    const progressEl = document.getElementById('stepProgress');
    if (progressEl) {
        progressEl.style.width = `calc(${progressPercent}% * 0.88)`;
    }

    // Scroll to top of card on mobile
    document.querySelector('.auth-card').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function jumpToStep(stepNumber) {
    if (stepNumber > currentStep) {
        if (currentStep === 1 && !validateStep1()) return;
    }
    switchStep(stepNumber);
}

function validateStep1() {
    // 1. Validate role selection first
    const role = document.getElementById('roleInput');
    if (!role || !role.value) {
        const err = document.getElementById('roleError');
        if (err) err.style.display = 'block';
        document.querySelector('.role-card')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return false;
    }

    const name = document.getElementById('name');
    const phone = document.getElementById('phone');
    const email = document.getElementById('email');
    const pwd = document.getElementById('password');
    const confirm = document.getElementById('confirm_password');

    if (!name.value.trim()) {
        alert(isHindi ? 'कृपया अपना पूरा नाम दर्ज करें।' : 'Please enter your full name.');
        name.focus();
        return false;
    }

    const phoneRegex = /^[6-9]\d{9}$/;
    if (!phoneRegex.test(phone.value.trim())) {
        alert(isHindi ? 'कृपया 10 अंकों का मान्य भारतीय मोबाइल नंबर दर्ज करें।' : 'Please enter a valid 10-digit Indian mobile number.');
        phone.focus();
        return false;
    }

    if (email && email.value.trim()) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email.value.trim())) {
            alert(isHindi ? 'कृपया एक मान्य ईमेल पता दर्ज करें।' : 'Please enter a valid email address.');
            email.focus();
            return false;
        }
    }

    if (!pwd.value || pwd.value.length < 6) {
        alert(isHindi ? 'पासवर्ड कम से कम 6 अक्षरों का होना चाहिए।' : 'Password must be at least 6 characters long.');
        pwd.focus();
        return false;
    }

    if (pwd.value !== confirm.value) {
        alert(isHindi ? 'पासवर्ड और पुष्टि पासवर्ड मेल नहीं खाते।' : 'Passwords do not match.');
        confirm.focus();
        return false;
    }

    return true;
}

function validateStep1AndProceed() {
    if (validateStep1()) {
        switchStep(2);
    }
}
</script>
</body>
</html>
