<?php
require_once __DIR__ . '/../config/db.php';
session_start();
// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header('HTTP/1.1 403 Forbidden');
    exit('{"error":"Not authorized"}');
}

header('Content-Type: application/json');

try {
    $pdo = db_connect();
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_trans, COALESCE(SUM(total), 0) as total_sales FROM sales WHERE DATE(created_at) = ?");
    $stmt->execute([$today]);
    $sales = $stmt->fetch();
    
    echo json_encode([
        'total_sales' => $sales['total_sales'],
        'total_trans' => $sales['total_trans'],
        'formatted_sales' => 'Rp ' . number_format($sales['total_sales'],0,',','.'),
        'formatted_trans' => $sales['total_trans'] . ' transaksi'
    ]);
} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => $e->getMessage()]);
}