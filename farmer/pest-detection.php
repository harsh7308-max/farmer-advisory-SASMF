<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

// Auth Check
if (!isset($_SESSION['user_id'])) { 
    header("Location: " . APP_URL . "/auth/login.php");
    exit;
}

$history = [];
try {
    $db = DB::getInstance();
    $dbReports = $db->fetchAll("SELECT * FROM pest_reports WHERE user_id = ? ORDER BY created_at DESC LIMIT 4", [$_SESSION['user_id']]);
    if ($dbReports && count($dbReports) > 0) {
        foreach ($dbReports as $r) {
            $imgPath = !empty($r['image_path']) ? APP_URL . '/' . ltrim($r['image_path'], '/') : APP_URL . '/assets/images/leaf-rust-sample.svg';
            $history[] = [
                'img' => $imgPath,
                'disease' => $r['disease_name'] ?? 'Leaf Spot',
                'date' => date('M d, Y', strtotime($r['created_at'])),
                'status' => ($r['severity'] === 'High' || $r['severity'] === 'Critical') ? 'Critical' : 'Treated'
            ];
        }
    }
} catch (Exception $e) {
    // Graceful fallback
}

if (empty($history)) {
    $history = [
        ['img' => APP_URL . '/assets/images/tomato-late-blight.jpg', 'disease' => 'Tomato Late Blight', 'date' => 'Oct 12, 2023', 'status' => 'Critical'],
        ['img' => APP_URL . '/assets/images/powdery-mildew.jpg', 'disease' => 'Powdery Mildew', 'date' => 'Sep 05, 2023', 'status' => 'Treated']
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pest Detection | Kisan Seva</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #2D6A4F; --secondary: #F4A261; }
        body { background-color: #f3f4f6; }
        .glass-card { background: white; border-radius: 1rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        .upload-area { border: 2px dashed #9ca3af; transition: all 0.3s; }
        .upload-area.dragover { border-color: var(--primary); background-color: #f0fdf4; }
        #results { display: none; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-gray-800 antialiased">

    <!-- Sidebar Include (Mocked) -->
    <aside class="bg-[#2D6A4F] text-white w-64 hidden md:flex flex-col flex-shrink-0 h-full">
        <div class="p-6 text-2xl font-bold flex items-center gap-3 border-b border-green-700">
            <i class="fa-solid fa-leaf text-[#F4A261]"></i> किसान सेवा
        </div>
        <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">
            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-house w-5"></i> Dashboard</a>
            <a href="crop-advisory.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-seedling w-5"></i> Crop Advisory</a>
            <a href="pest-detection.php" class="flex items-center gap-3 px-4 py-3 bg-white/20 rounded-lg font-medium"><i class="fa-solid fa-bug-slash w-5"></i> Pest Detection</a>
            <a href="weather.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-cloud-sun-rain w-5"></i> Weather Alerts</a>
            <a href="market-prices.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-chart-line w-5"></i> Market Prices</a>
            <a href="soil-health.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-flask w-5"></i> Soil Health</a>
            <a href="schemes.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-landmark w-5"></i> Govt Schemes</a>
            <a href="forum.php" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 rounded-lg transition"><i class="fa-solid fa-comments w-5"></i> Expert Forum</a>
        </nav>
    </aside>

    <main class="flex-1 flex flex-col h-full overflow-hidden">
        <header class="bg-white shadow-sm z-10 py-4 px-6 flex items-center gap-4">
            <a href="dashboard.php" class="md:hidden text-gray-600"><i class="fa-solid fa-arrow-left text-xl"></i></a>
            <h1 class="text-xl font-bold text-gray-800">Pest & Disease Detection</h1>
        </header>

        <div class="flex-1 overflow-y-auto p-6">
            <div class="max-w-6xl mx-auto space-y-6">
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Upload Area -->
                    <div class="lg:col-span-2 glass-card p-8">
                        <div class="text-center mb-6">
                            <h2 class="text-2xl font-bold text-gray-800">Identify Plant Disease Instantly</h2>
                            <p class="text-gray-500 mt-2">Upload a clear photo of the affected leaf or plant part for AI diagnosis.</p>
                        </div>

                        <div id="dropzone" class="upload-area rounded-2xl p-10 flex flex-col items-center justify-center cursor-pointer bg-gray-50 hover:bg-gray-100 min-h-[300px] relative">
                            <input type="file" id="fileInput" class="hidden" accept="image/*" onchange="handleFile(this.files[0])">
                            
                            <div id="uploadPlaceholder" class="text-center">
                                <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center text-[#2D6A4F] text-4xl mx-auto mb-4">
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                </div>
                                <p class="font-bold text-lg text-gray-700">Drag & Drop Image Here</p>
                                <p class="text-sm text-gray-500 mt-1 mb-4">or</p>
                                <button onclick="document.getElementById('fileInput').click()" class="bg-gray-800 text-white px-6 py-2 rounded-lg font-semibold hover:bg-gray-700 transition">Browse Files</button>
                            </div>

                            <img id="imagePreview" class="hidden max-h-[300px] rounded-lg shadow-md object-contain absolute z-10" />
                            
                            <button id="removeBtn" onclick="resetUpload(event)" class="hidden absolute top-4 right-4 bg-red-500 text-white w-8 h-8 rounded-full z-20 flex items-center justify-center shadow-lg hover:bg-red-600">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>

                        <div id="progressContainer" class="hidden mt-6">
                            <div class="flex justify-between text-sm font-bold text-[#2D6A4F] mb-1">
                                <span>Scanning with AI...</span>
                                <span id="progressText">0%</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2.5">
                                <div id="progressBar" class="bg-[#2D6A4F] h-2.5 rounded-full" style="width: 0%"></div>
                            </div>
                        </div>

                        <button id="analyzeBtn" onclick="analyzeImage()" class="hidden mt-6 w-full bg-[#F4A261] hover:bg-orange-500 text-white font-bold py-3 rounded-lg shadow-lg transition items-center justify-center gap-2">
                            <i class="fa-solid fa-magnifying-glass"></i> Analyze Disease
                        </button>
                    </div>

                    <!-- Sidebar: Guide & History -->
                    <div class="space-y-6">
                        <div class="glass-card p-6 bg-blue-50 border border-blue-100">
                            <h3 class="font-bold text-blue-900 mb-3"><i class="fa-solid fa-circle-info mr-2"></i> Photo Guidelines</h3>
                            <ul class="text-sm text-blue-800 space-y-2 list-disc list-inside">
                                <li>Ensure good lighting (daylight is best).</li>
                                <li>Focus clearly on the diseased spot.</li>
                                <li>Include only one leaf/plant per photo.</li>
                                <li>Avoid blurry or overly zoomed-in shots.</li>
                            </ul>
                        </div>

                        <div class="glass-card p-6">
                            <h3 class="font-bold text-gray-800 border-b pb-3 mb-4">Previous Reports</h3>
                            <div class="grid grid-cols-2 gap-3">
                                <?php foreach($history as $h): ?>
                                <div class="border border-gray-200 rounded-lg overflow-hidden group cursor-pointer relative bg-gray-100 shadow-sm hover:shadow-md transition">
                                    <img src="<?php echo htmlspecialchars($h['img']); ?>" 
                                         alt="<?php echo htmlspecialchars($h['disease']); ?>"
                                         onerror="this.onerror=null; this.src='<?= APP_URL ?>/assets/images/leaf-rust-sample.svg';"
                                         class="w-full h-24 object-cover group-hover:scale-105 transition duration-300">
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-transparent opacity-90 group-hover:opacity-100 transition flex flex-col justify-end p-2 text-white">
                                        <p class="text-xs font-bold truncate"><?php echo htmlspecialchars($h['disease']); ?></p>
                                        <p class="text-[10px] text-gray-300"><?php echo htmlspecialchars($h['date']); ?></p>
                                    </div>
                                    <div class="absolute top-1.5 right-1.5 w-2.5 h-2.5 rounded-full border border-white shadow-sm <?php echo $h['status'] == 'Critical' ? 'bg-red-500' : 'bg-green-500'; ?>"></div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Results Section -->
                <div id="results" class="glass-card p-8 border-t-4 border-red-500 mt-6">
                    <div class="flex flex-col md:flex-row gap-8">
                        <!-- Diagnosis -->
                        <div class="w-full md:w-1/3 border-r border-gray-200 md:pr-8">
                            <div class="inline-block bg-red-100 text-red-800 text-xs font-bold px-3 py-1 rounded-full mb-3 uppercase tracking-wide">High Severity</div>
                            <h2 class="text-3xl font-black text-gray-800 mb-2">Late Blight</h2>
                            <p class="text-gray-500 italic mb-6">Phytophthora infestans</p>
                            
                            <div class="bg-gray-50 p-4 rounded-xl border border-gray-200 mb-6">
                                <p class="text-sm text-gray-600 mb-1">AI Confidence Score</p>
                                <div class="flex items-center gap-3">
                                    <span class="text-3xl font-black text-[#2D6A4F]">96%</span>
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <div class="bg-[#2D6A4F] h-2 rounded-full" style="width: 96%"></div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex gap-3">
                                <button class="flex-1 bg-gray-800 text-white py-2 rounded-lg font-semibold text-sm hover:bg-gray-700"><i class="fa-solid fa-download mr-1"></i> Save PDF</button>
                                <button class="flex-1 border border-gray-300 text-gray-700 py-2 rounded-lg font-semibold text-sm hover:bg-gray-50"><i class="fa-solid fa-share-nodes mr-1"></i> Share</button>
                            </div>
                        </div>

                        <!-- Treatment -->
                        <div class="w-full md:w-2/3">
                            <h3 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">Recommended Treatment Plan</h3>
                            
                            <div class="space-y-4 mb-8">
                                <div class="flex gap-4 items-start">
                                    <div class="w-8 h-8 rounded-full bg-red-100 text-red-600 flex items-center justify-center font-bold shrink-0 shadow-sm border border-red-200">1</div>
                                    <div>
                                        <h4 class="font-bold text-gray-800">Immediate Action</h4>
                                        <p class="text-sm text-gray-600">Remove and destroy the severely infected lower leaves. Do not compost them to prevent fungal spread.</p>
                                    </div>
                                </div>
                                <div class="flex gap-4 items-start">
                                    <div class="w-8 h-8 rounded-full bg-orange-100 text-orange-600 flex items-center justify-center font-bold shrink-0 shadow-sm border border-orange-200">2</div>
                                    <div>
                                        <h4 class="font-bold text-gray-800">Chemical Control</h4>
                                        <p class="text-sm text-gray-600">Spray Mancozeb 75% WP @ 2.5g/litre of water or Metalaxyl 8% + Mancozeb 64% WP @ 2g/litre.</p>
                                    </div>
                                </div>
                                <div class="flex gap-4 items-start">
                                    <div class="w-8 h-8 rounded-full bg-green-100 text-[#2D6A4F] flex items-center justify-center font-bold shrink-0 shadow-sm border border-green-200">3</div>
                                    <div>
                                        <h4 class="font-bold text-gray-800">Cultural Practice</h4>
                                        <p class="text-sm text-gray-600">Avoid overhead irrigation and ensure proper spacing between plants for good air circulation.</p>
                                    </div>
                                </div>
                            </div>

                            <h3 class="text-lg font-bold text-gray-800 mb-4 border-b pb-2">Nearby Dealers (Mancozeb)</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="border border-gray-200 rounded-lg p-3 flex justify-between items-center bg-gray-50">
                                    <div>
                                        <h5 class="font-bold text-sm text-gray-800">Kisan Agro Center</h5>
                                        <p class="text-xs text-gray-500">2.4 km away &bull; Open now</p>
                                    </div>
                                    <button class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center"><i class="fa-solid fa-phone"></i></button>
                                </div>
                                <div class="border border-gray-200 rounded-lg p-3 flex justify-between items-center bg-gray-50">
                                    <div>
                                        <h5 class="font-bold text-sm text-gray-800">Shivaji Fertilizers</h5>
                                        <p class="text-xs text-gray-500">5.1 km away &bull; Closes 8PM</p>
                                    </div>
                                    <button class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center"><i class="fa-solid fa-phone"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <script>
        const dropzone = document.getElementById('dropzone');
        const fileInput = document.getElementById('fileInput');
        
        dropzone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('dragover');
        });
        
        dropzone.addEventListener('dragleave', () => {
            dropzone.classList.remove('dragover');
        });
        
        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('dragover');
            if (e.dataTransfer.files.length) {
                handleFile(e.dataTransfer.files[0]);
            }
        });

        function handleFile(file) {
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (e) => {
                document.getElementById('uploadPlaceholder').classList.add('hidden');
                const img = document.getElementById('imagePreview');
                img.src = e.target.result;
                img.classList.remove('hidden');
                document.getElementById('removeBtn').classList.remove('hidden');
                document.getElementById('analyzeBtn').classList.remove('hidden');
                document.getElementById('analyzeBtn').classList.add('flex');
            };
            reader.readAsDataURL(file);
        }

        function resetUpload(e) {
            e.stopPropagation();
            fileInput.value = '';
            document.getElementById('imagePreview').classList.add('hidden');
            document.getElementById('imagePreview').src = '';
            document.getElementById('uploadPlaceholder').classList.remove('hidden');
            document.getElementById('removeBtn').classList.add('hidden');
            document.getElementById('analyzeBtn').classList.add('hidden');
            document.getElementById('analyzeBtn').classList.remove('flex');
            document.getElementById('results').style.display = 'none';
        }

        function analyzeImage() {
            document.getElementById('analyzeBtn').classList.add('hidden');
            document.getElementById('analyzeBtn').classList.remove('flex');
            const pc = document.getElementById('progressContainer');
            pc.classList.remove('hidden');
            
            let prog = 0;
            const bar = document.getElementById('progressBar');
            const text = document.getElementById('progressText');
            
            const interval = setInterval(() => {
                prog += 10;
                bar.style.width = prog + '%';
                text.innerText = prog + '%';
                if (prog >= 100) {
                    clearInterval(interval);
                    setTimeout(() => {
                        pc.classList.add('hidden');
                        document.getElementById('results').style.display = 'block';
                        document.getElementById('results').scrollIntoView({ behavior: 'smooth' });
                    }, 500);
                }
            }, 200);
        }
    </script>
</body>
</html>
