<?php

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');

date_default_timezone_set('Asia/Jakarta');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/helpers/fungsi.php';
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Flasher.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Upload.php';
require_once __DIR__ . '/core/KeranjangService.php';
require_once __DIR__ . '/core/Controller.php';
require_once __DIR__ . '/core/App.php';
