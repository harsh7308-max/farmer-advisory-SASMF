<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: " . APP_URL . "/auth/login.php");
    exit;
}

// Auto-recover session role if missing or empty
if (empty($_SESSION['role'])) {
    try {
        if (class_exists('DB')) {
            $db = DB::getInstance();
            $user_row = $db->fetchOne("SELECT role, name FROM users WHERE id = ?", [$_SESSION['user_id']]);
            if ($user_row && !empty($user_row['role'])) {
                $_SESSION['role'] = $user_row['role'];
                if (empty($_SESSION['user_name']) && !empty($user_row['name'])) {
                    $_SESSION['user_name'] = $user_row['name'];
                }
                if ($user_row['role'] === 'admin') {
                    $_SESSION['is_admin'] = true;
                }
            } else {
                $_SESSION['role'] = 'farmer';
            }
        } else {
            $_SESSION['role'] = 'farmer';
        }
    } catch (Exception $e) {
        $_SESSION['role'] = 'farmer';
    }
}

// Function to check roles with Admin Superuser privileges
function requireRole($allowed_roles) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['user_id'])) {
        header("Location: " . APP_URL . "/auth/login.php");
        exit;
    }

    // Recover role if missing
    if (empty($_SESSION['role'])) {
        if (class_exists('DB')) {
            try {
                $db = DB::getInstance();
                $user_row = $db->fetchOne("SELECT role FROM users WHERE id = ?", [$_SESSION['user_id']]);
                $_SESSION['role'] = !empty($user_row['role']) ? $user_row['role'] : 'farmer';
            } catch (Exception $e) {
                $_SESSION['role'] = 'farmer';
            }
        } else {
            $_SESSION['role'] = 'farmer';
        }
    }
    
    $user_role = $_SESSION['role'];

    // ADMIN SUPERUSER ALWAYS HAS FULL UNRESTRICTED ACCESS TO ALL FEATURES & PAGES
    if ($user_role === 'admin' || ($_SESSION['is_admin'] ?? false) === true) {
        return true;
    }
    
    $roles_array = is_array($allowed_roles) ? $allowed_roles : [$allowed_roles];
    
    if (!in_array($user_role, $roles_array)) {
        $roleDashboards = [
            'farmer'     => APP_URL . '/farmer/dashboard.php',
            'expert'     => APP_URL . '/expert/dashboard.php',
            'admin'      => APP_URL . '/admin/dashboard.php'
        ];
        $targetDashboard = $roleDashboards[$user_role] ?? (APP_URL . '/farmer/dashboard.php');
        
        $roleLabels = [
            'farmer'     => 'Farmer',
            'expert'     => 'Agricultural Expert',
            'admin'      => 'Administrator'
        ];
        $displayRole = $roleLabels[$user_role] ?? (!empty($user_role) ? ucfirst($user_role) : 'Guest / Unassigned');
        $allowedLabels = array_map(function($r) use ($roleLabels) {
            return $roleLabels[$r] ?? ucfirst($r);
        }, $roles_array);
        $requiredRolesStr = implode(' / ', $allowedLabels);

        die("<!DOCTYPE html>
        <html lang='en'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Access Restricted | SASMF Portal</title>
            <link href='https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap' rel='stylesheet'>
            <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'>
            <style>
                * { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; box-sizing: border-box; }
                body { margin: 0; padding: 0; background: #0B0F19; color: #F3F4F6; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
                .card { background: #111827; border: 1px solid #1F2937; border-radius: 1.5rem; padding: 3rem 2.5rem; max-width: 500px; width: 90%; text-align: center; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5); }
                .icon-wrap { width: 4.5rem; height: 4.5rem; background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.3); color: #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; font-size: 2rem; }
                h1 { color: #F8FAFC; font-size: 1.75rem; font-weight: 800; margin: 0 0 0.5rem; tracking-tight; }
                p { color: #94A3B8; font-size: 0.925rem; line-height: 1.6; margin: 0 0 1.5rem; }
                .role-badge { background: #1F2937; color: #F59E0B; border: 1px solid #374151; padding: 0.25rem 0.75rem; border-radius: 9999px; font-weight: 700; display: inline-block; }
                .req-badge { color: #EF4444; font-weight: 700; }
                .btn-group { display: flex; flex-direction: column; gap: 0.75rem; margin-top: 1rem; }
                .btn-primary { background: #2D6A4F; color: #ffffff; text-decoration: none; padding: 0.85rem 1.5rem; border-radius: 0.75rem; font-weight: 700; font-size: 0.9rem; transition: background 0.2s; display: flex; align-items: center; justify-content: center; gap: 0.5rem; }
                .btn-primary:hover { background: #1B4332; }
                .btn-secondary { background: #1F2937; color: #CBD5E1; text-decoration: none; padding: 0.75rem 1.5rem; border-radius: 0.75rem; font-weight: 600; font-size: 0.85rem; border: 1px solid #374151; transition: background 0.2s; display: flex; align-items: center; justify-content: center; gap: 0.5rem; }
                .btn-secondary:hover { background: #374151; color: #ffffff; }
            </style>
        </head>
        <body>
            <div class='card'>
                <div class='icon-wrap'><i class='fa-solid fa-user-lock'></i></div>
                <h1>Access Restricted</h1>
                <p>Your current user role (<span class='role-badge'>" . htmlspecialchars($displayRole) . "</span>) does not have permission to view this page.<br><span style='font-size:0.82rem; color:#64748B; margin-top:8px; display:block;'>Required Role: <strong class='req-badge'>" . htmlspecialchars($requiredRolesStr) . "</strong></span></p>
                <div class='btn-group'>
                    <a href='" . htmlspecialchars($targetDashboard) . "' class='btn-primary'><i class='fa-solid fa-gauge-high'></i> Return to My Dashboard (" . htmlspecialchars($displayRole) . ")</a>
                    <a href='" . APP_URL . "/auth/login.php' class='btn-secondary'><i class='fa-solid fa-right-to-bracket'></i> Switch Account / Sign In</a>
                </div>
            </div>
        </body>
        </html>");
    }
    return true;
}

// Function to check if active user is Admin
function isAdmin() {
    return (($_SESSION['role'] ?? '') === 'admin' || ($_SESSION['is_admin'] ?? false) === true);
}

