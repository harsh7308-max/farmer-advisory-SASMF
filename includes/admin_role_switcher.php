<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Only render if user is Admin AND currently inside the Admin panel (/admin/)
$user_role = $_SESSION['role'] ?? 'farmer';
$is_admin = ($user_role === 'admin' || ($_SESSION['is_admin'] ?? false) === true);
$is_admin_page = (strpos($_SERVER['PHP_SELF'] ?? '', '/admin/') !== false || strpos($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') !== false);

if ($is_admin && $is_admin_page):
?>
<!-- Admin Super Access & Role Switcher Banner -->
<div class="bg-gradient-to-r from-amber-600 via-amber-700 to-yellow-600 text-white px-4 py-2 flex flex-wrap items-center justify-between text-xs shadow-md border-b border-amber-500/40 relative z-50">
    <div class="flex items-center gap-2 font-bold">
        <span class="bg-black/20 px-2 py-0.5 rounded-full flex items-center gap-1.5 text-amber-200">
            <i class="fa-solid fa-crown text-yellow-300"></i> Admin Superuser Access
        </span>
        <span class="hidden sm:inline text-amber-100 font-normal">| Full System Privileges Active Across All Panels</span>
    </div>

    <div class="flex items-center gap-2 font-medium">
        <span class="text-amber-200 font-bold hidden md:inline">Jump to Panel:</span>
        <div class="flex items-center gap-1 bg-black/20 p-0.5 rounded-lg flex-wrap">
            <a href="<?= APP_URL ?>/admin/dashboard.php" class="px-2 py-1 rounded text-[11px] font-bold transition flex items-center gap-1 <?= (strpos($_SERVER['PHP_SELF'], '/admin/') !== false) ? 'bg-amber-300 text-amber-950 shadow' : 'hover:bg-white/10 text-white' ?>">
                <i class="fa-solid fa-shield-halved"></i> Admin
            </a>
            <a href="<?= APP_URL ?>/farmer/dashboard.php" class="px-2 py-1 rounded text-[11px] font-bold transition flex items-center gap-1 <?= (strpos($_SERVER['PHP_SELF'], '/farmer/') !== false) ? 'bg-amber-300 text-amber-950 shadow' : 'hover:bg-white/10 text-white' ?>">
                <i class="fa-solid fa-tractor"></i> Farmer
            </a>
            <a href="<?= APP_URL ?>/expert/dashboard.php" class="px-2 py-1 rounded text-[11px] font-bold transition flex items-center gap-1 <?= (strpos($_SERVER['PHP_SELF'], '/expert/') !== false) ? 'bg-amber-300 text-amber-950 shadow' : 'hover:bg-white/10 text-white' ?>">
                <i class="fa-solid fa-user-graduate"></i> Expert
            </a>
        </div>
    </div>
</div>
<?php endif; ?>
