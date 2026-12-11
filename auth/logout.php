<?php
session_start();
session_unset();
session_destroy();
require_once __DIR__ . '/../config/config.php';
header("Location: " . APP_URL . "/auth/login.php");
exit;
