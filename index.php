<?php
session_start();

// Mock language detection
$lang = isset($_SESSION['lang']) ? $_SESSION['lang'] : 'en';
if (isset($_GET['lang'])) {
    $lang = $_GET['lang'];
    $_SESSION['lang'] = $lang;
}

$translations = [
    'en' => [
        'title' => 'किसान सेवा - Smart Advisory for Farmers',
        'subtitle' => 'Empowering small & marginal farmers with AI-driven crop advisory, pest detection, and real-time market insights.',
        'login' => 'Login',
        'register' => 'Register',
    ],
    'hi' => [
        'title' => 'किसान सेवा - किसानों के लिए स्मार्ट सलाह',
        'subtitle' => 'एआई-संचालित फसल सलाह, कीट पहचान और वास्तविक समय बाजार की जानकारी के साथ छोटे और सीमांत किसानों को सशक्त बनाना।',
        'login' => 'लॉग इन करें',
        'register' => 'पंजीकरण करें',
    ]
];

$t = $translations[$lang];
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $t['title']; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2D6A4F;
            --secondary: #F4A261;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8fdf8;
        }
        .bg-gradient-hero {
            background: linear-gradient(135deg, #1b4332 0%, #2D6A4F 50%, #40916c 100%);
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.15);
        }
        .feature-card {
            transition: transform 0.6s;
            transform-style: preserve-3d;
        }
        .feature-card:hover {
            transform: translateY(-10px) rotateX(5deg);
        }
        .btn-primary {
            background-color: var(--secondary);
            color: white;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background-color: #e76f51;
            transform: scale(1.05);
        }
        .marquee {
            white-space: nowrap;
            overflow: hidden;
            box-sizing: border-box;
        }
        .marquee span {
            display: inline-block;
            padding-left: 100%;
            animation: marquee 15s linear infinite;
        }
        @keyframes marquee {
            0% { transform: translate(0, 0); }
            100% { transform: translate(-100%, 0); }
        }
        .leaf-anim {
            animation: float 6s ease-in-out infinite;
        }
        @keyframes float {
            0% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(5deg); }
            100% { transform: translateY(0px) rotate(0deg); }
        }
    </style>
</head>
<body class="antialiased text-gray-800">

    <!-- Navigation -->
    <nav class="absolute w-full z-10 top-0 py-4 px-6 md:px-12 flex justify-between items-center text-white">
        <div class="text-2xl font-bold flex items-center gap-2">
            <i class="fa-solid fa-leaf text-[#F4A261]"></i> किसान सेवा
        </div>
        <div class="flex gap-3 items-center">
            <a href="?lang=<?php echo $lang == 'en' ? 'hi' : 'en'; ?>" class="hover:text-[#F4A261] font-semibold transition mr-2">
                <i class="fa-solid fa-language"></i> <?php echo $lang == 'en' ? 'हिंदी' : 'English'; ?>
            </a>
            <a href="auth/login.php" class="hover:bg-white/20 bg-white/10 px-4 py-1.5 rounded-full font-semibold transition border border-white/30 text-sm flex items-center gap-1.5">
                <i class="fa-solid fa-right-to-bracket"></i> <?php echo $t['login']; ?>
            </a>
            <a href="auth/register.php" class="btn-primary px-5 py-2 rounded-full font-bold shadow-lg text-sm flex items-center gap-1.5">
                <i class="fa-solid fa-user-plus"></i> <?php echo $t['register']; ?>
            </a>
        </div>
    </nav>

    <!-- Hero Section -->
    <header class="bg-gradient-hero min-h-screen flex items-center relative overflow-hidden text-white pt-20">
        <!-- SVG Background elements -->
        <div class="absolute top-20 left-10 opacity-20 leaf-anim">
            <i class="fa-solid fa-wheat-awn text-9xl"></i>
        </div>
        <div class="absolute bottom-20 right-10 opacity-20 leaf-anim" style="animation-delay: 2s;">
            <i class="fa-brands fa-envira text-9xl"></i>
        </div>

        <div class="container mx-auto px-6 md:px-12 flex flex-col md:flex-row items-center relative z-10">
            <div class="w-full md:w-1/2 space-y-6 text-center md:text-left">
                <h1 class="text-4xl md:text-6xl font-extrabold leading-tight">
                    <?php echo $t['title']; ?>
                </h1>
                <p class="text-lg md:text-xl text-green-100 max-w-lg mx-auto md:mx-0">
                    <?php echo $t['subtitle']; ?>
                </p>
                <div class="flex gap-4 justify-center md:justify-start pt-4">
                    <a href="auth/register.php" class="btn-primary px-8 py-3 rounded-full font-bold text-lg shadow-xl shadow-orange-500/30">Get Started</a>
                    <a href="#features" class="bg-white/20 hover:bg-white/30 px-8 py-3 rounded-full font-bold text-lg backdrop-blur-sm transition border border-white/30">Learn More</a>
                </div>
            </div>
            <div class="w-full md:w-1/2 mt-12 md:mt-0 flex justify-center">
                <div class="glass-card p-6 rounded-2xl w-full max-w-md transform rotate-2 hover:rotate-0 transition duration-500">
                    <img src="assets/images/farmer_hero.jpg" alt="Happy Farmer" class="rounded-xl shadow-inner mb-4 w-full h-64 object-cover">
                    <div class="flex items-center justify-between text-gray-800">
                        <div>
                            <p class="font-bold text-lg">Ramesh Kumar</p>
                            <p class="text-sm text-gray-500">Increased yield by 40%</p>
                        </div>
                        <div class="text-[#2D6A4F] text-2xl">
                            <i class="fa-solid fa-arrow-trend-up"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Marquee -->
    <div class="bg-[#F4A261] text-white py-2 font-bold text-lg marquee shadow-md">
        <span>🌾 Wheat (₹2125/q) &nbsp;&bull;&nbsp; 🍚 Rice (₹2040/q) &nbsp;&bull;&nbsp; 🌽 Maize (₹1962/q) &nbsp;&bull;&nbsp; 🥔 Potato (₹1200/q) &nbsp;&bull;&nbsp; 🍅 Tomato (₹1500/q) &nbsp;&bull;&nbsp; 🧅 Onion (₹1800/q)</span>
    </div>

    <!-- Stats -->
    <section class="py-16 bg-white">
        <div class="container mx-auto px-6 md:px-12">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
                <div class="p-6 rounded-2xl bg-green-50 shadow-sm border border-green-100">
                    <h3 class="text-4xl font-black text-[#2D6A4F] mb-2">50K+</h3>
                    <p class="text-gray-600 font-medium">Farmers</p>
                </div>
                <div class="p-6 rounded-2xl bg-orange-50 shadow-sm border border-orange-100">
                    <h3 class="text-4xl font-black text-[#F4A261] mb-2">95%</h3>
                    <p class="text-gray-600 font-medium">Accuracy</p>
                </div>
                <div class="p-6 rounded-2xl bg-green-50 shadow-sm border border-green-100">
                    <h3 class="text-4xl font-black text-[#2D6A4F] mb-2">28</h3>
                    <p class="text-gray-600 font-medium">States</p>
                </div>
                <div class="p-6 rounded-2xl bg-orange-50 shadow-sm border border-orange-100">
                    <h3 class="text-4xl font-black text-[#F4A261] mb-2">200+</h3>
                    <p class="text-gray-600 font-medium">Crops</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Features -->
    <section id="features" class="py-20 bg-gray-50">
        <div class="container mx-auto px-6 md:px-12">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-5xl font-bold text-[#2D6A4F] mb-4">Our Services</h2>
                <p class="text-gray-600 max-w-2xl mx-auto">Comprehensive digital tools designed specifically for the needs of Indian farmers.</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- Feature 1 -->
                <div class="glass-card p-8 rounded-2xl feature-card border-t-4 border-[#2D6A4F]">
                    <div class="w-14 h-14 bg-green-100 rounded-full flex items-center justify-center text-[#2D6A4F] text-2xl mb-6 shadow-sm">
                        <i class="fa-solid fa-seedling"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3">Crop Advisory</h3>
                    <p class="text-gray-600">AI-driven recommendations for the best crops based on your soil, weather, and region.</p>
                </div>
                <!-- Feature 2 -->
                <div class="glass-card p-8 rounded-2xl feature-card border-t-4 border-[#F4A261]">
                    <div class="w-14 h-14 bg-orange-100 rounded-full flex items-center justify-center text-[#F4A261] text-2xl mb-6 shadow-sm">
                        <i class="fa-solid fa-bug-slash"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3">Pest Detection</h3>
                    <p class="text-gray-600">Upload a photo of your diseased crop and get instant diagnosis and treatment plans.</p>
                </div>
                <!-- Feature 3 -->
                <div class="glass-card p-8 rounded-2xl feature-card border-t-4 border-[#2D6A4F]">
                    <div class="w-14 h-14 bg-green-100 rounded-full flex items-center justify-center text-[#2D6A4F] text-2xl mb-6 shadow-sm">
                        <i class="fa-solid fa-cloud-sun-rain"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3">Weather Alerts</h3>
                    <p class="text-gray-600">Hyper-local 7-day weather forecasts and timely alerts to protect your harvest.</p>
                </div>
                <!-- Feature 4 -->
                <div class="glass-card p-8 rounded-2xl feature-card border-t-4 border-[#F4A261]">
                    <div class="w-14 h-14 bg-orange-100 rounded-full flex items-center justify-center text-[#F4A261] text-2xl mb-6 shadow-sm">
                        <i class="fa-solid fa-chart-line"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3">Market Prices</h3>
                    <p class="text-gray-600">Real-time Mandi prices across states to help you sell at the best profit margins.</p>
                </div>
                <!-- Feature 5 -->
                <div class="glass-card p-8 rounded-2xl feature-card border-t-4 border-[#2D6A4F]">
                    <div class="w-14 h-14 bg-green-100 rounded-full flex items-center justify-center text-[#2D6A4F] text-2xl mb-6 shadow-sm">
                        <i class="fa-solid fa-landmark"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3">Govt Schemes</h3>
                    <p class="text-gray-600">Discover and apply for eligible subsidies, loans, and insurance schemes easily.</p>
                </div>
                <!-- Feature 6 -->
                <div class="glass-card p-8 rounded-2xl feature-card border-t-4 border-[#F4A261]">
                    <div class="w-14 h-14 bg-orange-100 rounded-full flex items-center justify-center text-[#F4A261] text-2xl mb-6 shadow-sm">
                        <i class="fa-solid fa-comments"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3">Expert Forum</h3>
                    <p class="text-gray-600">Connect with agricultural experts and fellow farmers to solve your farming queries.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- How it Works Timeline -->
    <section class="py-20 bg-white">
        <div class="container mx-auto px-6 md:px-12">
            <h2 class="text-3xl md:text-5xl font-bold text-center text-[#2D6A4F] mb-16">How It Works</h2>
            <div class="flex flex-col md:flex-row justify-between items-center relative">
                <div class="hidden md:block absolute top-1/2 left-0 w-full h-1 bg-green-100 -translate-y-1/2 z-0"></div>
                
                <div class="relative z-10 flex flex-col items-center mb-8 md:mb-0 bg-white p-4">
                    <div class="w-16 h-16 rounded-full bg-[#2D6A4F] text-white flex items-center justify-center text-2xl font-bold shadow-lg mb-4">1</div>
                    <h4 class="font-bold text-lg text-center">Register</h4>
                    <p class="text-sm text-gray-500 text-center max-w-[150px]">Create an account with basic details</p>
                </div>
                
                <div class="relative z-10 flex flex-col items-center mb-8 md:mb-0 bg-white p-4">
                    <div class="w-16 h-16 rounded-full bg-[#F4A261] text-white flex items-center justify-center text-2xl font-bold shadow-lg mb-4">2</div>
                    <h4 class="font-bold text-lg text-center">Profile setup</h4>
                    <p class="text-sm text-gray-500 text-center max-w-[150px]">Add your land and crop details</p>
                </div>

                <div class="relative z-10 flex flex-col items-center mb-8 md:mb-0 bg-white p-4">
                    <div class="w-16 h-16 rounded-full bg-[#2D6A4F] text-white flex items-center justify-center text-2xl font-bold shadow-lg mb-4">3</div>
                    <h4 class="font-bold text-lg text-center">Get Advisory</h4>
                    <p class="text-sm text-gray-500 text-center max-w-[150px]">Receive personalized AI recommendations</p>
                </div>

                <div class="relative z-10 flex flex-col items-center bg-white p-4">
                    <div class="w-16 h-16 rounded-full bg-[#F4A261] text-white flex items-center justify-center text-2xl font-bold shadow-lg mb-4">4</div>
                    <h4 class="font-bold text-lg text-center">Grow & Earn</h4>
                    <p class="text-sm text-gray-500 text-center max-w-[150px]">Increase yield and sell at best prices</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials -->
    <section class="py-20 bg-[#2D6A4F] text-white">
        <div class="container mx-auto px-6 md:px-12">
            <h2 class="text-3xl md:text-4xl font-bold text-center mb-16 text-[#F4A261]">Voices of our Farmers</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- T1 -->
                <div class="bg-white/10 p-8 rounded-2xl backdrop-blur-md border border-white/20">
                    <div class="flex items-center gap-4 mb-6">
                        <img src="https://ui-avatars.com/api/?name=Harish+Patel&background=F4A261&color=fff" alt="Farmer" class="w-16 h-16 rounded-full border-2 border-[#F4A261]">
                        <div>
                            <h4 class="font-bold text-lg">Harish Patel</h4>
                            <p class="text-sm text-green-200">Gujarat</p>
                        </div>
                    </div>
                    <p class="text-gray-100 italic">"The pest detection tool saved my entire cotton crop this year. I just uploaded a photo and got the exact pesticide recommendation instantly."</p>
                </div>
                <!-- T2 -->
                <div class="bg-white/10 p-8 rounded-2xl backdrop-blur-md border border-white/20">
                    <div class="flex items-center gap-4 mb-6">
                        <img src="https://ui-avatars.com/api/?name=Anita+Devi&background=2D6A4F&color=fff" alt="Farmer" class="w-16 h-16 rounded-full border-2 border-green-400">
                        <div>
                            <h4 class="font-bold text-lg">Anita Devi</h4>
                            <p class="text-sm text-green-200">Bihar</p>
                        </div>
                    </div>
                    <p class="text-gray-100 italic">"I finally found out which government scheme I am eligible for through the portal. The application process was explained perfectly."</p>
                </div>
                <!-- T3 -->
                <div class="bg-white/10 p-8 rounded-2xl backdrop-blur-md border border-white/20">
                    <div class="flex items-center gap-4 mb-6">
                        <img src="https://ui-avatars.com/api/?name=Suresh+Singh&background=F4A261&color=fff" alt="Farmer" class="w-16 h-16 rounded-full border-2 border-[#F4A261]">
                        <div>
                            <h4 class="font-bold text-lg">Suresh Singh</h4>
                            <p class="text-sm text-green-200">Punjab</p>
                        </div>
                    </div>
                    <p class="text-gray-100 italic">"Market price alerts help me decide when and where to sell my wheat. I've seen a 20% increase in my profits."</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Govt Logos -->
    <section class="py-12 bg-white">
        <div class="container mx-auto px-6 md:px-12 text-center">
            <h3 class="text-gray-500 font-semibold mb-8 uppercase tracking-widest">In Partnership With</h3>
            <div class="flex justify-center items-center gap-8 md:gap-16 flex-wrap opacity-50 grayscale hover:grayscale-0 transition-all duration-500">
                <div class="font-bold text-xl"><i class="fa-solid fa-building-columns"></i> Ministry of Agriculture</div>
                <div class="font-bold text-xl"><i class="fa-solid fa-handshake"></i> NABARD</div>
                <div class="font-bold text-xl"><i class="fa-solid fa-microscope"></i> ICAR</div>
                <div class="font-bold text-xl"><i class="fa-solid fa-satellite"></i> IMD Weather</div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-[#1b4332] text-green-100 py-12 border-t border-green-800">
        <div class="container mx-auto px-6 md:px-12 grid grid-cols-1 md:grid-cols-4 gap-8">
            <div>
                <div class="text-2xl font-bold flex items-center gap-2 text-white mb-4">
                    <i class="fa-solid fa-leaf text-[#F4A261]"></i> किसान सेवा
                </div>
                <p class="text-sm mb-4">Empowering farmers with technology for a prosperous tomorrow.</p>
                <div class="flex gap-4">
                    <a href="#" class="w-8 h-8 rounded-full bg-white/10 flex items-center justify-center hover:bg-[#F4A261] transition"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="#" class="w-8 h-8 rounded-full bg-white/10 flex items-center justify-center hover:bg-[#F4A261] transition"><i class="fa-brands fa-twitter"></i></a>
                    <a href="#" class="w-8 h-8 rounded-full bg-white/10 flex items-center justify-center hover:bg-[#F4A261] transition"><i class="fa-brands fa-youtube"></i></a>
                </div>
            </div>
            <div>
                <h4 class="font-bold text-white mb-4">Quick Links</h4>
                <ul class="space-y-2 text-sm">
                    <li><a href="#" class="hover:text-white transition">About Us</a></li>
                    <li><a href="#" class="hover:text-white transition">Features</a></li>
                    <li><a href="#" class="hover:text-white transition">Pricing</a></li>
                    <li><a href="#" class="hover:text-white transition">Contact</a></li>
                </ul>
            </div>
            <div>
                <h4 class="font-bold text-white mb-4">Services</h4>
                <ul class="space-y-2 text-sm">
                    <li><a href="#" class="hover:text-white transition">Crop Advisory</a></li>
                    <li><a href="#" class="hover:text-white transition">Pest Detection</a></li>
                    <li><a href="#" class="hover:text-white transition">Market Prices</a></li>
                    <li><a href="#" class="hover:text-white transition">Weather Alerts</a></li>
                </ul>
            </div>
            <div>
                <h4 class="font-bold text-white mb-4">Contact</h4>
                <ul class="space-y-2 text-sm">
                    <li><i class="fa-solid fa-phone mr-2"></i> 1800-120-1010 (Toll Free)</li>
                    <li><i class="fa-solid fa-envelope mr-2"></i> support@kisanseva.in</li>
                    <li><i class="fa-solid fa-location-dot mr-2"></i> Krishi Bhawan, New Delhi</li>
                </ul>
            </div>
        </div>
        <div class="container mx-auto px-6 md:px-12 mt-12 pt-8 border-t border-green-800 text-sm text-center">
            &copy; <?php echo date('Y'); ?> Kisan Seva Advisory System. All rights reserved.
        </div>
    </footer>

</body>
</html>
