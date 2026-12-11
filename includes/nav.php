<?php
$current_page = basename($_SERVER['PHP_SELF']);
$user_name = $_SESSION['name'] ?? 'Farmer';
$role = $_SESSION['role'] ?? 'farmer';
?>
<style>
    .sidebar {
        width: 250px;
        background-color: var(--primary-green);
        color: var(--white);
        height: 100vh;
        position: fixed;
        left: 0;
        top: 0;
        overflow-y: auto;
        transition: transform 0.3s ease;
        z-index: 1000;
        display: flex;
        flex-direction: column;
    }
    .sidebar-header {
        padding: 20px;
        text-align: center;
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }
    .sidebar-logo {
        font-size: 24px;
        font-weight: 700;
        color: var(--accent-amber);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }
    .user-card {
        padding: 15px;
        text-align: center;
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }
    .user-avatar {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background-color: var(--light-green);
        color: var(--white);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        margin: 0 auto 10px;
    }
    .nav-links {
        list-style: none;
        padding: 0;
        margin: 0;
        flex-grow: 1;
    }
    .nav-item {
        margin: 0;
    }
    .nav-link {
        display: flex;
        align-items: center;
        padding: 15px 20px;
        color: rgba(255,255,255,0.8);
        text-decoration: none;
        transition: all 0.2s ease;
    }
    .nav-link:hover, .nav-link.active {
        background-color: rgba(255,255,255,0.1);
        color: var(--white);
        border-left: 4px solid var(--accent-amber);
    }
    .nav-link i {
        width: 25px;
        font-size: 18px;
    }
    .nav-badge {
        background-color: var(--accent-amber);
        color: var(--primary-green);
        padding: 2px 8px;
        border-radius: 10px;
        font-size: 12px;
        font-weight: bold;
        margin-left: auto;
    }
    .sidebar-footer {
        padding: 15px;
        border-top: 1px solid rgba(255,255,255,0.1);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .lang-toggle {
        background: none;
        border: 1px solid rgba(255,255,255,0.3);
        color: var(--white);
        padding: 5px 10px;
        border-radius: 4px;
        cursor: pointer;
    }
    
    .mobile-nav-toggle {
        display: none;
        position: fixed;
        top: 15px;
        left: 15px;
        z-index: 1001;
        background-color: var(--primary-green);
        color: white;
        border: none;
        padding: 10px;
        border-radius: 5px;
        cursor: pointer;
    }

    @media (max-width: 768px) {
        .sidebar {
            transform: translateX(-100%);
        }
        .sidebar.show {
            transform: translateX(0);
        }
        .mobile-nav-toggle {
            display: block;
        }
    }
</style>

<button class="mobile-nav-toggle" id="mobileNavToggle">
    <i class="fas fa-bars"></i>
</button>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <i class="fas fa-wheat-awn"></i> SASMF
        </div>
    </div>
    
    <div class="user-card">
        <div class="user-avatar">
            <?= strtoupper(substr($user_name, 0, 1)) ?>
        </div>
        <div style="font-weight: 600;"><?= htmlspecialchars($user_name) ?></div>
        <div style="font-size: 12px; color: rgba(255,255,255,0.7); text-transform: capitalize;"><?= htmlspecialchars($role) ?></div>
    </div>
    
    <ul class="nav-links">
        <li class="nav-item">
            <a href="<?= APP_URL ?>/farmer/dashboard.php" class="nav-link <?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
                <i class="fas fa-home"></i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= APP_URL ?>/farmer/crop_advisory.php" class="nav-link <?= $current_page == 'crop_advisory.php' ? 'active' : '' ?>">
                <i class="fas fa-seedling"></i> Crop Advisory
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= APP_URL ?>/farmer/pest_detection.php" class="nav-link <?= $current_page == 'pest_detection.php' ? 'active' : '' ?>">
                <i class="fas fa-bug"></i> Pest Detection
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= APP_URL ?>/farmer/weather.php" class="nav-link <?= $current_page == 'weather.php' ? 'active' : '' ?>">
                <i class="fas fa-cloud-sun-rain"></i> Weather
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= APP_URL ?>/farmer/market_prices.php" class="nav-link <?= $current_page == 'market_prices.php' ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i> Market Prices
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= APP_URL ?>/farmer/soil_health.php" class="nav-link <?= $current_page == 'soil_health.php' ? 'active' : '' ?>">
                <i class="fas fa-vial"></i> Soil Health
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= APP_URL ?>/farmer/schemes.php" class="nav-link <?= $current_page == 'schemes.php' ? 'active' : '' ?>">
                <i class="fas fa-file-invoice-dollar"></i> Govt Schemes
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= APP_URL ?>/farmer/forum.php" class="nav-link <?= $current_page == 'forum.php' ? 'active' : '' ?>">
                <i class="fas fa-comments"></i> Forum
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= APP_URL ?>/farmer/notifications.php" class="nav-link <?= $current_page == 'notifications.php' ? 'active' : '' ?>">
                <i class="fas fa-bell"></i> Notifications
                <span class="nav-badge">3</span>
            </a>
        </li>
    </ul>
    
    <div class="sidebar-footer">
        <button class="lang-toggle">EN / HI</button>
        <a href="<?= APP_URL ?>/auth/logout.php" style="color: var(--accent-amber); text-decoration: none;">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</aside>

<script>
    document.getElementById('mobileNavToggle').addEventListener('click', function() {
        document.getElementById('sidebar').classList.toggle('show');
    });
</script>
