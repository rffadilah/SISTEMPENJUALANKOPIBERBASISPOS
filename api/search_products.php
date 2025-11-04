<?php
require_once __DIR__ . '/../config/db.php';
session_start();
if (!isset($_SESSION['user'])) {
    header('HTTP/1.1 403 Forbidden');
    exit('Not authorized');
}

$q = trim($_GET['q'] ?? '');
if (strlen($q) < 1) {
    exit(json_encode(['products' => []]));
}

try {
    $pdo = db_connect();
    $like = '%' . $q . '%';
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category 
        FROM products p 
        LEFT JOIN categories c ON p.category_id=c.id 
        WHERE p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?
        ORDER BY p.name
        LIMIT 8
    ");
    $stmt->execute([$like, $like, $like]);
    $products = $stmt->fetchAll();
    
    // Format products for display
    $result = array_map(function($p) {
        return [
            'id' => $p['id'],
            'name' => $p['name'],
            'category' => $p['category'] ?? 'Uncategorized',
            'price' => number_format($p['price'],0,',','.'),
            'stock' => $p['stock'],
            'image' => $p['image'] ?? '',
            'url' => '#product-' . $p['id']
        ];
    }, $products);
    
    header('Content-Type: application/json');
    echo json_encode(['products' => $result]);
    
} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => $e->getMessage()]);
}