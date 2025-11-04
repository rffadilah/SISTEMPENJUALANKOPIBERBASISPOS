<?php
require_once __DIR__ . '/config/db.php';

try {
    $pdo = db_connect();
    $pdo->exec(file_get_contents(__DIR__ . '/add_image_column.sql'));
    echo "Image column added successfully.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}