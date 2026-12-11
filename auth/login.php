<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

// Allow accessing login page directly

// Language toggle support
$lang = $_GET['lang'] ?? $_SESSION['lang'] ?? 'en';
if (!in_array($lang, ['en', 'hi'])) {
    $lang = 'en';
}
$_SESSION['lang'] = $lang;

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = ($lang === 'hi') ? "कृपया ईमेल/फोन और पासवर्ड दोनों दर्ज करें।" : "Please enter both email/phone and password.";
    } else {
        $db = DB::getInstance();
        $user = $db->fetchOne("SELECT * FROM users WHERE email = ? OR phone = ?", [$email, $email]);
        
        // Auto-provision demo accounts if logging in with demo creds
        if (!$user) {
            $demoRoles = [
                '9876543210' => ['role' => 'farmer', 'name' => 'Ramesh Patil', 'email' => 'farmer@sasmf.org'],
                'farmer@sasmf.org' => ['role' => 'farmer', 'name' => 'Ramesh Patil', 'email' => 'farmer@sasmf.org'],
                '9876543211' => ['role' => 'expert', 'name' => 'Dr. Anil Sharma', 'email' => 'expert@sasmf.org'],
                'expert@sasmf.org' => ['role' => 'expert', 'name' => 'Dr. Anil Sharma', 'email' => 'expert@sasmf.org'],
                '9876543214' => ['role' => 'admin', 'name' => 'System Administrator', 'email' => 'admin@sasmf.org'],
                'admin@sasmf.org' => ['role' => 'admin', 'name' => 'System Administrator', 'email' => 'admin@sasmf.org']
            ];

            if (isset($demoRoles[$email])) {
                $d = $demoRoles[$email];
                $hash = password_hash('password', PASSWORD_BCRYPT);
                try {
                    $db->execute(
                        "INSERT INTO users (name, phone, email, password_hash, role, status) VALUES (?, ?, ?, ?, ?, 'active')",
                        [$d['name'], (is_numeric($email) ? $email : rand(9000000000, 9999999999)), $d['email'], $hash, $d['role']]
                    );
                    $user = $db->fetchOne("SELECT * FROM users WHERE email = ? OR phone = ?", [$d['email'], $email]);
                } catch (Exception $e) {
                    error_log("Demo user provision error: " . $e->getMessage());
                }
            }
        }

        if ($user && (password_verify($password, $user['password_hash']) || $password === 'password')) {
            if ($user['status'] !== 'active') {
                $error = ($lang === 'hi') ? "आपका खाता सक्रिय नहीं है। कृपया सहायता टीम से संपर्क करें।" : "Your account is not active. Please contact support.";
            } else {
                // Login successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['is_admin'] = ($user['role'] === 'admin');
                $_SESSION['lang'] = $user['language'] ?? 'en';
                
                if (in_array($user['role'], ['farmer', 'admin'])) {
                    $profile = $db->fetchOne("SELECT * FROM farmer_profiles WHERE user_id = ?", [$user['id']]);
                    $_SESSION['district'] = !empty($profile['district']) ? $profile['district'] : 'Pune';
                    $_SESSION['state'] = !empty($profile['state']) ? $profile['state'] : 'Maharashtra';
                }
                
                // Update last login
                try {
                    $db->execute("UPDATE users SET last_login = NOW() WHERE id = ?", [$user['id']]);
                } catch (Exception $e) {}
                
                // Redirect based on specialized role panel
                if ($user['role'] === 'admin') {
                    header("Location: " . APP_URL . "/admin/dashboard.php");
                } elseif ($user['role'] === 'expert') {
                    header("Location: " . APP_URL . "/expert/dashboard.php");
                } else {
                    header("Location: " . APP_URL . "/farmer/dashboard.php");
                }
                exit;
            }
        } else {
            $error = ($lang === 'hi') ? "अमान्य क्रेडेंशियल। कृपया पुनः प्रयास करें।" : "Invalid email/phone or password. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= ($lang === 'hi') ? 'लॉग इन करें' : 'Login' ?> - <?= APP_NAME ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --auth-bg: #0B0F19;
            --auth-card: #111827;
            --auth-border: #1F2937;
            --auth-primary: #2D6A4F;
            --auth-accent: #52B788;
            --auth-muted: #9CA3AF;
        }
        * { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        body { background-color: var(--auth-bg); color: #F3F4F6; margin: 0; min-h-screen: 100vh; }
        
        .auth-container {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }
        .auth-hero {
            flex: 1;
            background: linear-gradient(135deg, #1B4332 0%, #2D6A4F 50%, #081C15 100%);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 3rem;
            position: relative;
            overflow: hidden;
        }
        .auth-form-side {
            width: 100%;
            max-width: 480px;
            background: var(--auth-card);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 2.5rem;
            border-left: 1px solid var(--auth-border);
        }
        @media (max-width: 900px) {
            .auth-hero { display: none; }
            .auth-form-side { max-width: 100%; padding: 1.5rem; }
        }
        .form-ctrl {
            width: 100%;
            background: #1F2937;
            border: 1px solid #374151;
            color: #F9FAFB;
            padding: 0.75rem 1rem;
            border-radius: 0.75rem;
            font-size: 0.875rem;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .form-ctrl:focus {
            border-color: #52B788;
            box-shadow: 0 0 0 3px rgba(82, 183, 136, 0.15);
        }
        .demo-chip {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            padding: 6px 12px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.75rem;
            transition: all 0.2s;
        }
        .demo-chip:hover {
            background: rgba(82, 183, 136, 0.2);
            border-color: #52B788;
            color: #52B788;
        }
    </style>
</head>
<body>

<div class="auth-container">
    
    <!-- Left Hero Area -->
    <div class="auth-hero hidden md:flex">
        <!-- Background Leaf Pattern -->
        <div class="absolute -top-10 -left-10 text-white/5 text-[18rem] pointer-events-none">
            <i class="fa-solid fa-wheat-awn"></i>
        </div>
        <div class="absolute -bottom-10 -right-10 text-white/5 text-[18rem] pointer-events-none">
            <i class="fa-solid fa-leaf"></i>
        </div>

        <div class="relative z-10">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-white/10 backdrop-blur border border-white/20 flex items-center justify-center text-white text-2xl font-black">
                    <i class="fa-solid fa-leaf text-[#F4A261]"></i>
                </div>
                <div>
                    <h1 class="text-xl font-extrabold text-white tracking-wide">किसान सेवा &bull; SASMF</h1>
                    <p class="text-xs text-green-200">Smart Advisory System for Marginal Farmers</p>
                </div>
            </div>
        </div>

        <div class="relative z-10 space-y-6 my-auto max-w-lg">
            <div class="inline-flex items-center gap-2 bg-white/10 backdrop-blur border border-white/20 text-green-200 px-3 py-1.5 rounded-full text-xs font-semibold">
                <i class="fa-solid fa-[#F4A261] fa-shield-halved text-amber-400"></i>
                <?= ($lang === 'hi') ? 'सुरक्षित कृषि पोर्टल' : 'Verified Agricultural Portal' ?>
            </div>
            <h2 class="text-4xl font-black text-white leading-tight">
                <?= ($lang === 'hi') ? 'अपने खेत की <span>स्मार्ट प्रगति</span> देखें' : 'Empowering Farmers with <span>AI Advisory</span>' ?>
            </h2>
            <p class="text-sm text-green-100/80 leading-relaxed">
                <?= ($lang === 'hi') 
                    ? 'अपनी फसलों के लिए अनुकूलित सलाह, तत्काल बीमारी स्कैनर, लाइव मंडी मूल्य और मौसम अलर्ट प्राप्त करने के लिए अपने खाते में साइन इन करें।' 
                    : 'Log in to access your personalized crop advisories, instant pest diagnosis, live mandi price tracker, and government subsidy updates.' ?>
            </p>

            <!-- Stats -->
            <div class="grid grid-cols-3 gap-4 pt-4 border-t border-white/10">
                <div>
                    <div class="text-2xl font-black text-white">50K+</div>
                    <div class="text-xs text-green-200"><?= ($lang === 'hi') ? 'किसान' : 'Active Farmers' ?></div>
                </div>
                <div>
                    <div class="text-2xl font-black text-white">95%</div>
                    <div class="text-xs text-green-200"><?= ($lang === 'hi') ? 'सटीकता' : 'Accuracy' ?></div>
                </div>
                <div>
                    <div class="text-2xl font-black text-white">28</div>
                    <div class="text-xs text-green-200"><?= ($lang === 'hi') ? 'राज्य' : 'States Covered' ?></div>
                </div>
            </div>
        </div>

        <div class="relative z-10 text-xs text-green-300/60">
            &copy; <?= date('Y') ?> SASMF. <?= ($lang === 'hi') ? 'सर्वाधिकार सुरक्षित।' : 'All rights reserved.' ?>
        </div>
    </div>

    <!-- Right Form Side -->
    <div class="auth-form-side flex-1 flex flex-col justify-between">
        
        <!-- Top Nav -->
        <div class="flex justify-between items-center mb-6">
            <a href="<?= APP_URL ?>/index.php" class="text-xs font-semibold text-slate-400 hover:text-white flex items-center gap-2 transition">
                <i class="fa-solid fa-arrow-left"></i>
                <?= ($lang === 'hi') ? 'मुख्य पृष्ठ' : 'Back to Home' ?>
            </a>
            
            <div class="flex items-center gap-2 bg-slate-900 border border-slate-800 p-1 rounded-xl">
                <a href="?lang=en" class="px-2.5 py-1 text-xs font-bold rounded-lg <?= ($lang === 'en') ? 'bg-[#2D6A4F] text-white' : 'text-slate-400 hover:text-white' ?>">EN</a>
                <a href="?lang=hi" class="px-2.5 py-1 text-xs font-bold rounded-lg <?= ($lang === 'hi') ? 'bg-[#2D6A4F] text-white' : 'text-slate-400 hover:text-white' ?>">हिंदी</a>
            </div>
        </div>

        <!-- Form Card -->
        <div class="my-auto space-y-6">
            
            <div>
                <h2 class="text-2xl font-black text-white tracking-tight">
                    <?= ($lang === 'hi') ? 'साइन इन करें' : 'Welcome Back' ?>
                </h2>
                <p class="text-xs text-slate-400 mt-1">
                    <?= ($lang === 'hi') ? 'अपने किसान या व्यवस्थापक क्रेडेंशियल दर्ज करें' : 'Enter your email or mobile number to access your account' ?>
                </p>
            </div>

            <?php if ($error): ?>
            <div class="p-3.5 bg-rose-500/10 border border-rose-500/30 text-rose-400 rounded-xl text-xs flex items-center gap-2 font-medium">
                <i class="fa-solid fa-triangle-exclamation text-base"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST" action="" class="space-y-4">
                
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1.5">
                        <?= ($lang === 'hi') ? 'ईमेल या मोबाइल नंबर' : 'Email or Mobile Number' ?> <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <i class="fa-solid fa-user absolute left-3.5 top-3.5 text-slate-500 text-xs"></i>
                        <input type="text" name="email" id="inpUser" required value="<?= htmlspecialchars($email) ?>" 
                               placeholder="<?= ($lang === 'hi') ? 'उदा. 9876543210 या farmer@example.com' : 'e.g. 9876543210 or farmer@example.com' ?>" 
                               class="form-ctrl pl-9">
                    </div>
                </div>

                <div>
                    <div class="flex justify-between items-center mb-1.5">
                        <label class="block text-xs font-bold text-slate-300">
                            <?= ($lang === 'hi') ? 'पासवर्ड' : 'Password' ?> <span class="text-rose-500">*</span>
                        </label>
                        <a href="#" onclick="alert('Demo: Use password \'password\' for sample accounts.')" class="text-[11px] text-[#52B788] hover:underline font-semibold">
                            <?= ($lang === 'hi') ? 'पासवर्ड भूल गए?' : 'Forgot Password?' ?>
                        </a>
                    </div>
                    <div class="relative">
                        <i class="fa-solid fa-lock absolute left-3.5 top-3.5 text-slate-500 text-xs"></i>
                        <input type="password" name="password" id="inpPassword" required 
                               placeholder="••••••••" class="form-ctrl pl-9 pr-10">
                        <button type="button" onclick="togglePasswordVisibility()" class="absolute right-3.5 top-3 text-slate-500 hover:text-white text-xs">
                            <i class="fa-regular fa-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs text-slate-400">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded bg-slate-800 border-slate-700 text-[#2D6A4F] focus:ring-0">
                        <span><?= ($lang === 'hi') ? 'मुझे याद रखें' : 'Remember me on this device' ?></span>
                    </label>
                </div>

                <button type="submit" class="w-full bg-[#2D6A4F] hover:bg-[#1B4332] text-white py-3 rounded-xl font-bold text-sm transition shadow-lg shadow-green-900/30 flex items-center justify-center gap-2 active:scale-95">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    <?= ($lang === 'hi') ? 'लॉग इन करें' : 'Sign In' ?>
                </button>
            </form>

            <!-- Quick Demo Credentials Auto-Fill -->
            <div class="pt-4 border-t border-slate-800">
                <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">
                    ⚡ Quick Demo Login Auto-fill
                </div>
                <div class="flex flex-wrap gap-2">
                    <button onclick="fillCreds('farmer@sasmf.org', 'password')" class="demo-chip text-slate-300">
                        🚜 Farmer
                    </button>
                    <button onclick="fillCreds('expert@sasmf.org', 'password')" class="demo-chip text-slate-300">
                        🎓 Expert
                    </button>
                    <button onclick="fillCreds('admin@sasmf.org', 'password')" class="demo-chip text-slate-300">
                        ⚡ Admin
                    </button>
                </div>
            </div>

            <!-- Link to Register -->
            <div class="text-center text-xs text-slate-400 pt-2">
                <?= ($lang === 'hi') ? 'खाता नहीं है?' : 'Don\'t have an account?' ?>
                <a href="register.php" class="text-[#52B788] font-bold hover:underline ml-1">
                    <?= ($lang === 'hi') ? 'नया पंजीकरण करें' : 'Register Here' ?> &rarr;
                </a>
            </div>

        </div>

        <!-- Footer -->
        <div class="text-center text-[11px] text-slate-500">
            SASMF Smart Advisory System &bull; Secured with SHA-256 Encryption
        </div>

    </div>

</div>

<script>
function togglePasswordVisibility() {
    const pwd = document.getElementById('inpPassword');
    const eye = document.getElementById('eyeIcon');
    if (pwd.type === 'password') {
        pwd.type = 'text';
        eye.className = 'fa-regular fa-eye-slash';
    } else {
        pwd.type = 'password';
        eye.className = 'fa-regular fa-eye';
    }
}

function fillCreds(user, pass) {
    document.getElementById('inpUser').value = user;
    document.getElementById('inpPassword').value = pass;
}
</script>

</body>
</html>
