<?php
require_once __DIR__ . '/config/db.php';

try {
    $pdo = db_connect();
    
    // Get products without images
    $stmt = $pdo->query('SELECT id, name FROM products WHERE image IS NULL');
    $products = $stmt->fetchAll();
    
    if (empty($products)) {
        echo "No products without images found.\n";
        exit;
    }
    
    // Create products/placeholder directory if it doesn't exist
    $placeholderDir = __DIR__ . '/assets/img/products/placeholder';
    if (!is_dir($placeholderDir)) {
        mkdir($placeholderDir, 0755, true);
    }
    
    // Create a simple colored placeholder for each product
    $colors = ['e57373', '81c784', '64b5f6', 'fff176', 'ba68c8', '4db6ac'];
    $updated = 0;
    
    foreach ($products as $p) {
        $color = $colors[array_rand($colors)];
        $filename = 'placeholder-' . $p['id'] . '.jpg';
        $imgPath = 'assets/img/products/placeholder/' . $filename;
        $fullPath = __DIR__ . '/' . $imgPath;
        
        // Create a 1x1 pixel image URL that browsers will scale
        $imgUrl = "https://placehold.co/300x300/$color/ffffff/jpeg";
        
        // Download the image
        $img = @file_get_contents($imgUrl);
        if ($img !== false) {
            file_put_contents($fullPath, $img);
            // Update product record
            $stmt = $pdo->prepare('UPDATE products SET image = ? WHERE id = ?');
            $stmt->execute([$imgPath, $p['id']]);
            $updated++;
            echo "Created placeholder for: " . $p['name'] . "\n";
        }
    }
    
    echo "\nDone! Created $updated placeholder images.\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}