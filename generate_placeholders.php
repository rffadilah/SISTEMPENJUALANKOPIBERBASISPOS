<?php
/**
 * Generate simple placeholder PNG images for products that have no image.
 * Uses GD. Creates files under assets/img/products/product-<id>.png
 * Run from CLI or browser (localhost only).
 */
require_once __DIR__ . '/config/db.php';

// simple localhost protection
if (php_sapi_name() !== 'cli'){
    $host = $_SERVER['SERVER_NAME'] ?? 'localhost';
    if (!in_array($host, ['localhost','127.0.0.1'])){
        echo "Only allowed on localhost."; exit;
    }
}

try{ $pdo = db_connect(); } catch (Exception $e){ echo 'DB error: '.$e->getMessage(); exit; }

$stmt = $pdo->query('SELECT id, name, image FROM products');
$products = $stmt->fetchAll();

$created = 0;
foreach($products as $p){
    if (!empty($p['image']) && file_exists(__DIR__ . '/' . $p['image'])) continue;
    $dstDir = __DIR__ . '/assets/img/products';
    if (!is_dir($dstDir)) mkdir($dstDir, 0755, true);
    $filename = $dstDir . '/product-' . $p['id'] . '.png';

    $w = 600; $h = 400;
    $im = imagecreatetruecolor($w,$h);
    $bg = imagecolorallocate($im, 230, 240, 255);
    $textc = imagecolorallocate($im, 40, 60, 90);
    imagefilledrectangle($im,0,0,$w,$h,$bg);
    // Add simple text (wrap long names)
    $name = $p['name'];
    $font = __DIR__ . '/assets/arial.ttf'; // best-effort; may not exist
    $fontAvailable = file_exists($font);
    $fontSize = 18;
    if ($fontAvailable){
        // wrap text into 2 lines
        $lines = [];
        $words = explode(' ', $name);
        $line = '';
        foreach($words as $wrd){
            $test = $line === '' ? $wrd : $line . ' ' . $wrd;
            $bbox = imagettfbbox($fontSize, 0, $font, $test);
            $tw = $bbox[2] - $bbox[0];
            if ($tw > ($w - 80) && $line !== ''){ $lines[] = $line; $line = $wrd; } else { $line = $test; }
        }
        if ($line !== '') $lines[] = $line;
        $y = ($h - count($lines) * ($fontSize + 6)) / 2 + 30;
        foreach($lines as $ln){
            imagettftext($im, $fontSize, 0, 40, $y, $textc, $font, $ln);
            $y += $fontSize + 6;
        }
    } else {
        // fallback with imagestring
        imagestring($im, 5, 20, $h/2 - 8, $name, $textc);
    }
    imagepng($im, $filename);
    imagedestroy($im);

    // update product image path
    $webPath = 'assets/img/products/product-' . $p['id'] . '.png';
    $u = $pdo->prepare('UPDATE products SET image = ? WHERE id = ?');
    $u->execute([$webPath, $p['id']]);
    $created++;
}

echo "Generated $created placeholder images.";
if (php_sapi_name() !== 'cli') echo '<p><a href="products.php">Back to products</a></p>';

?>
