<?php
// Script to set default image (assets/img/kopi.jpg) for products without a valid image.
require_once __DIR__ . '/../config/db.php';
$pdo = db_connect();
$default = 'assets/img/kopi.jpg';
$updated = 0;
$checked = 0;
$missingFiles = [];

// Ensure default file exists
if (!file_exists(__DIR__ . '/../' . $default)){
    echo "Default image not found: $default\n";
    exit(1);
}

$stmt = $pdo->query("SELECT id, image FROM products");
$rows = $stmt->fetchAll();
foreach($rows as $r){
    $checked++;
    $id = (int)$r['id'];
    $img = trim($r['image'] ?? '');
    $needs = false;
    if ($img === '' || $img === null){
        $needs = true;
        $reason = 'empty';
    } else {
        // check file exists relative to project root
        $path = __DIR__ . '/../' . $img;
        if (!file_exists($path)){
            $needs = true;
            $reason = 'missing-file';
            $missingFiles[] = $img;
        }
    }
    if ($needs){
        $upd = $pdo->prepare('UPDATE products SET image = ? WHERE id = ?');
        $upd->execute([$default, $id]);
        $updated++;
        echo "Updated product #$id -> $default (reason: $reason)\n";
    }
}

echo "Checked: $checked products. Updated: $updated products.\n";
if (!empty($missingFiles)){
    echo "Some products referenced missing images (sample):\n";
    foreach(array_slice($missingFiles,0,10) as $mf) echo " - $mf\n";
}

return 0;
