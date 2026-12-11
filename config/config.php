<?php
// Database Constants
define('DB_HOST', 'localhost');
define('DB_NAME', 'farmer_advisory');
define('DB_USER', 'root');
define('DB_PASS', '');

// App Constants
define('APP_NAME', 'Smart Advisory System for Small & Marginal Farmers');
define('APP_URL', 'http://localhost/farmer-advisory-SASMF');
define('APP_VERSION', '1.0.0');

// API Keys
define('OPENWEATHER_API_KEY', 'your_api_key_here');

// Upload Settings
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB

// Session Settings
define('SESSION_LIFETIME', 86400); // 1 day

// External Executables
define('PYTHON_PATH', 'python'); // or python3 depending on the environment
