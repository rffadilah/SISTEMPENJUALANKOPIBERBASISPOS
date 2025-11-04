<?php
/**
 * Seed additional sample products into the database.
 * Usage:
 *  - From browser: open http://localhost/SISTEMPENJUALANKOPIBERBASISPOS/seed_more_products.php
 *  - From CLI: php seed_more_products.php
 */
require_once __DIR__ . '/config/db.php';
// allow run from CLI or browser; simple protection: only run on localhost
$allowedHost = ['localhost', '127.0.0.1'];
if (php_sapi_name() !== 'cli'){
    $host = $_SERVER['SERVER_NAME'] ?? 'localhost';
    if (!in_array($host, $allowedHost)){
        echo "This seeder can only be run on localhost.\n";
        exit;
    }
}

try{
    $pdo = db_connect();
} catch (Exception $e){
    echo "DB connect error: " . $e->getMessage();
    exit;
}

$items = [
    // Pastries & snacks
    ['name' => 'Croissant', 'category' => 'Snacks', 'price' => 12000, 'stock' => 30],
    ['name' => 'Chocolate Muffin', 'category' => 'Snacks', 'price' => 15000, 'stock' => 25],
    ['name' => 'Blueberry Tart', 'category' => 'Snacks', 'price' => 18000, 'stock' => 20],
    // Specialty drinks
    ['name' => 'Flat White', 'category' => 'Milk Based', 'price' => 23000, 'stock' => 30],
    ['name' => 'Mocha', 'category' => 'Milk Based', 'price' => 25000, 'stock' => 25],
    ['name' => 'Affogato', 'category' => 'Espresso', 'price' => 27000, 'stock' => 15],
    ['name' => 'Iced Latte', 'category' => 'Cold Brew', 'price' => 24000, 'stock' => 20],
    ['name' => 'Caramel Macchiato', 'category' => 'Milk Based', 'price' => 26000, 'stock' => 18],
    ['name' => 'Vanilla Frappé', 'category' => 'Cold Brew', 'price' => 28000, 'stock' => 12],
    // Teas and alternatives
    ['name' => 'Matcha Latte', 'category' => 'Tea', 'price' => 22000, 'stock' => 20],
    ['name' => 'Earl Grey Tea', 'category' => 'Tea', 'price' => 15000, 'stock' => 40],
    ['name' => 'Lemon Honey Tea', 'category' => 'Tea', 'price' => 16000, 'stock' => 35],
    // Bottled / add-ons
    ['name' => 'Bottled Water', 'category' => 'Beverage', 'price' => 5000, 'stock' => 100],
    ['name' => 'Extra Shot', 'category' => 'Add-on', 'price' => 5000, 'stock' => 9999],
    ['name' => 'Syrup Vanilla', 'category' => 'Add-on', 'price' => 3000, 'stock' => 200],
    ['name' => 'Almond Milk', 'category' => 'Add-on', 'price' => 8000, 'stock' => 50],
];

$inserted = 0; $skipped = 0;
foreach($items as $it){
    // ensure category exists
    $catName = $it['category'];
    $stmt = $pdo->prepare('SELECT id FROM categories WHERE name = ? LIMIT 1');
    $stmt->execute([$catName]);
    $cat = $stmt->fetchColumn();
    if (!$cat){
        $ins = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
        $ins->execute([$catName]);
        $cat = $pdo->lastInsertId();
    }

    // skip if product name exists
    $pstmt = $pdo->prepare('SELECT id FROM products WHERE name = ? LIMIT 1');
    $pstmt->execute([$it['name']]);
    if ($pstmt->fetchColumn()){
        $skipped++;
        continue;
    }

    $insP = $pdo->prepare('INSERT INTO products (name, category_id, price, stock) VALUES (?,?,?,?)');
    $insP->execute([$it['name'], $cat, $it['price'], $it['stock']]);
    $inserted++;
}

echo "Seeder finished. Inserted: $inserted, Skipped (already exists): $skipped\n";
if (php_sapi_name() === 'cli') exit;
echo '<p><a href="products.php">Lihat Produk</a></p>';
?>
