<?php
// Set timezone to Indonesia (Jakarta)
date_default_timezone_set('Asia/Jakarta');

// Database configuration - edit as needed
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'sis_penjualan_kopi');
define('DB_USER', 'root');
define('DB_PASS', '');

function db_connect(){
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e){
            // For production, do not echo detailed error
            die('Database connection failed: ' . $e->getMessage());
        }
    }
    return $pdo;
}

// Simple helper to require login on pages
function ensure_logged_in(){
    session_start();
    if (!isset($_SESSION['user'])){
        header('Location: login.php');
        exit;
    }
}
