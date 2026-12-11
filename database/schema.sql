CREATE DATABASE IF NOT EXISTS farmer_advisory;
USE farmer_advisory;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('farmer','expert','admin') DEFAULT 'farmer',
    phone VARCHAR(20) UNIQUE NOT NULL,
    language VARCHAR(10) DEFAULT 'en',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    status ENUM('active','inactive','banned') DEFAULT 'active'
);

CREATE TABLE IF NOT EXISTS farmer_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    aadhaar VARCHAR(20) UNIQUE,
    land_size_acres DECIMAL(10,2),
    state VARCHAR(100),
    district VARCHAR(100),
    village VARCHAR(100),
    soil_type VARCHAR(100),
    irrigation_type VARCHAR(100),
    primary_crops VARCHAR(255),
    profile_photo VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS crop_recommendations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    nitrogen DECIMAL(10,2),
    phosphorus DECIMAL(10,2),
    potassium DECIMAL(10,2),
    temperature DECIMAL(10,2),
    humidity DECIMAL(10,2),
    ph DECIMAL(10,2),
    rainfall DECIMAL(10,2),
    state VARCHAR(100),
    recommended_crops JSON,
    confidence_scores JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS pest_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    image_path VARCHAR(255),
    disease_name VARCHAR(255),
    confidence DECIMAL(5,2),
    severity VARCHAR(50),
    treatment TEXT,
    status VARCHAR(50) DEFAULT 'pending',
    expert_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS soil_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    ph DECIMAL(10,2),
    nitrogen DECIMAL(10,2),
    phosphorus DECIMAL(10,2),
    potassium DECIMAL(10,2),
    organic_matter DECIMAL(10,2),
    texture VARCHAR(100),
    health_score DECIMAL(5,2),
    fertilizer_recommendation TEXT,
    amendment_schedule TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS market_prices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    commodity VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    district VARCHAR(100) NOT NULL,
    mandi_name VARCHAR(100) NOT NULL,
    price_per_quintal DECIMAL(10,2) NOT NULL,
    unit VARCHAR(50) DEFAULT 'quintal',
    date DATE NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX (commodity, state, district)
);

CREATE TABLE IF NOT EXISTS government_schemes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    eligibility TEXT,
    benefits TEXT,
    application_link VARCHAR(255),
    deadline DATE,
    ministry VARCHAR(255),
    category VARCHAR(100),
    active BOOL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS forum_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    category VARCHAR(100) DEFAULT 'General',
    status VARCHAR(50) DEFAULT 'open',
    views INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS forum_replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    reply TEXT NOT NULL,
    is_expert TINYINT(1) DEFAULT 0,
    helpful_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES forum_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS weather_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    state VARCHAR(100) NOT NULL,
    district VARCHAR(100) NOT NULL,
    weather_data JSON,
    forecast_data JSON,
    alerts JSON,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX (state, district)
);

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50),
    is_read BOOL DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Sample Data Insertions
INSERT INTO users (name, email, password_hash, role, phone, language) VALUES
('Admin User', 'admin@sasmf.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '9999999999', 'en'),
('Farmer One', 'farmer1@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'farmer', '9876543210', 'hi'),
('Farmer Two', 'farmer2@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'farmer', '9876543211', 'en'),
('Farmer Three', 'farmer3@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'farmer', '9876543212', 'hi'),
('Dr. Expert', 'expert@sasmf.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'expert', '9876543213', 'en');

INSERT INTO farmer_profiles (user_id, aadhaar, land_size_acres, state, district, village, soil_type, irrigation_type, primary_crops) VALUES
(2, '123456789012', 2.5, 'Maharashtra', 'Pune', 'Shirur', 'Black Soil', 'Drip', 'Sugarcane, Cotton'),
(3, '123456789013', 4.0, 'Punjab', 'Ludhiana', 'Raikot', 'Alluvial', 'Canal', 'Wheat, Rice'),
(4, '123456789014', 1.5, 'Karnataka', 'Mandya', 'Malavalli', 'Red Soil', 'Rainfed', 'Ragi, Maize');

INSERT INTO government_schemes (title, description, eligibility, benefits, application_link, deadline, ministry, category) VALUES
('PM-KISAN', 'Pradhan Mantri Kisan Samman Nidhi', 'Small and marginal farmers', 'Rs 6000 per year', 'https://pmkisan.gov.in', '2027-12-31', 'Ministry of Agriculture', 'Financial Aid'),
('Pradhan Mantri Fasal Bima Yojana', 'Crop Insurance Scheme', 'All farmers', 'Comprehensive insurance cover against failure of the crop', 'https://pmfby.gov.in', '2027-12-31', 'Ministry of Agriculture', 'Insurance'),
('Kisan Credit Card', 'KCC provides adequate and timely credit support', 'All farmers', 'Affordable credit for agricultural needs', 'https://www.myscheme.gov.in', '2027-12-31', 'Ministry of Finance', 'Credit'),
('Paramparagat Krishi Vikas Yojana', 'Promotes organic farming', 'Farmers grouped in clusters', 'Financial assistance for organic farming', 'https://pgsindia-ncof.gov.in', '2027-12-31', 'Ministry of Agriculture', 'Organic Farming'),
('National Agriculture Market (e-NAM)', 'Pan-India electronic trading portal', 'All farmers, traders', 'Better price discovery', 'https://enam.gov.in', '2027-12-31', 'Ministry of Agriculture', 'Market'),
('Soil Health Card Scheme', 'Information on soil nutrient status', 'All farmers', 'Recommendations on appropriate dosage of nutrients', 'https://soilhealth.dac.gov.in', '2027-12-31', 'Ministry of Agriculture', 'Soil Health'),
('Pradhan Mantri Krishi Sinchayee Yojana', 'Enhance physical access of water on farm', 'All farmers', 'Subsidies on micro irrigation', 'https://pmksy.gov.in', '2027-12-31', 'Ministry of Agriculture', 'Irrigation'),
('Rashtriya Krishi Vikas Yojana', 'Incentivise states to draw up comprehensive agriculture plans', 'States/Farmers', 'Infrastructure development', 'https://rkvy.nic.in', '2027-12-31', 'Ministry of Agriculture', 'Infrastructure'),
('National Mission on Sustainable Agriculture', 'Climate change adaptation', 'Farmers in vulnerable areas', 'Resource conservation', 'https://nmsa.dac.gov.in', '2027-12-31', 'Ministry of Agriculture', 'Sustainability'),
('Sub-Mission on Agricultural Mechanization', 'Promote farm mechanization', 'Small and marginal farmers', 'Subsidies on farm machinery', 'https://agrimachinery.nic.in', '2027-12-31', 'Ministry of Agriculture', 'Mechanization');

INSERT INTO market_prices (commodity, state, district, mandi_name, price_per_quintal, date) VALUES
('Wheat', 'Punjab', 'Ludhiana', 'Ludhiana Mandi', 2125.00, CURDATE()),
('Wheat', 'Haryana', 'Karnal', 'Karnal Mandi', 2150.00, CURDATE()),
('Rice', 'Punjab', 'Amritsar', 'Amritsar Mandi', 3200.00, CURDATE()),
('Rice', 'Andhra Pradesh', 'Guntur', 'Guntur Mandi', 3100.00, CURDATE()),
('Corn', 'Karnataka', 'Davanagere', 'Davanagere Mandi', 1900.00, CURDATE()),
('Corn', 'Bihar', 'Purnia', 'Purnia Mandi', 1850.00, CURDATE()),
('Cotton', 'Maharashtra', 'Amravati', 'Amravati Mandi', 7500.00, CURDATE()),
('Cotton', 'Gujarat', 'Rajkot', 'Rajkot Mandi', 7600.00, CURDATE()),
('Sugarcane', 'Uttar Pradesh', 'Meerut', 'Meerut Mandi', 350.00, CURDATE()),
('Sugarcane', 'Maharashtra', 'Kolhapur', 'Kolhapur Mandi', 340.00, CURDATE()),
('Soybean', 'Madhya Pradesh', 'Indore', 'Indore Mandi', 4800.00, CURDATE()),
('Soybean', 'Maharashtra', 'Latur', 'Latur Mandi', 4900.00, CURDATE()),
('Mustard', 'Rajasthan', 'Bharatpur', 'Bharatpur Mandi', 5500.00, CURDATE()),
('Mustard', 'Haryana', 'Hisar', 'Hisar Mandi', 5400.00, CURDATE()),
('Onion', 'Maharashtra', 'Nashik', 'Lasalgaon', 1500.00, CURDATE()),
('Onion', 'Karnataka', 'Hubli', 'Hubli Mandi', 1600.00, CURDATE()),
('Tomato', 'Karnataka', 'Kolar', 'Kolar Mandi', 1200.00, CURDATE()),
('Tomato', 'Maharashtra', 'Pune', 'Pune Mandi', 1300.00, CURDATE()),
('Potato', 'Uttar Pradesh', 'Agra', 'Agra Mandi', 1100.00, CURDATE()),
('Potato', 'West Bengal', 'Hooghly', 'Hooghly Mandi', 1150.00, CURDATE());

INSERT INTO pest_reports (user_id, disease_name, confidence, severity, treatment, status, expert_notes) VALUES
(2, 'Tomato Late Blight', 98.20, 'High', 'Spray Mancozeb 75WP @ 2.5g/L', 'pending', ''),
(3, 'Cotton Pink Bollworm', 91.50, 'Medium', 'Spray Imidacloprid 17.8SL @ 0.5ml/L', 'pending', ''),
(4, 'Rice Blast Fungus', 87.10, 'High', 'Spray Tricyclazole 75WP @ 0.6g/L', 'pending', '');

INSERT INTO forum_posts (user_id, title, content, category, status) VALUES
(2, 'Yellowing of leaves in wheat', 'My wheat crop leaves are turning yellow at the tips. What could be the reason and how to fix it?', 'Crop Health', 'open'),
(3, 'Best time to sow cotton in Maharashtra', 'When is the optimal time to sow Bt cotton in the Vidarbha region for maximum yield?', 'Sowing', 'open'),
(4, 'Organic pest control for tomatoes', 'What are some effective organic methods to control fruit borers in tomatoes?', 'Organic Farming', 'open');

INSERT INTO forum_replies (post_id, user_id, reply, is_expert) VALUES
(1, 5, 'Yellowing of tips in wheat could indicate a nitrogen deficiency or water stress. I recommend a foliar spray of 2% urea and ensuring adequate moisture.', 1),
(1, 3, 'I had this issue last year, applying urea helped within a week.', 0),
(2, 5, 'The best time for sowing cotton in Vidarbha is between the first week of June to the first week of July, ideally after the onset of the monsoon.', 1);
