<?php
require_once __DIR__ . '/config/db.php';
ensure_logged_in();
$user = $_SESSION['user'];
$pdo = db_connect();

// Get today's sales
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT COUNT(*) as total_trans, COALESCE(SUM(total), 0) as total_sales FROM sales WHERE DATE(created_at) = ?");
$stmt->execute([$today]);
$sales_today = $stmt->fetch();

// Get total products
$stmt = $pdo->query("SELECT COUNT(*) as total FROM products");
$total_products = $stmt->fetch()['total'];

// Get best selling products
$stmt = $pdo->query("
    SELECT p.name, SUM(si.qty) as total_sold 
    FROM products p 
    JOIN sale_items si ON p.id = si.product_id 
    GROUP BY p.id 
    ORDER BY total_sold DESC 
    LIMIT 5
");
$best_sellers = $stmt->fetchAll();

// Get low stock products (less than 10)
$stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE stock < 10");
$low_stock = $stmt->fetch()['total'];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard - RIZZCOFFEE POS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="assets/style.css">
  <style>
    .card { margin-bottom: 1rem; }
    .bg-warning { color: #000; }
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
  <div class="container-fluid">
    <a class="navbar-brand d-flex align-items-center" href="dashboard.php">
      <img src="assets/img/logo-new.png" alt="Logo" style="height:28px; margin-right:8px;">
      RIZZCOFFEE POS
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="products.php"><i class="bi bi-bag"></i> Produk</a></li>
        <li class="nav-item"><a class="nav-link" href="categories.php"><i class="bi bi-tags"></i> Kategori</a></li>
        <li class="nav-item"><a class="nav-link" href="reports.php"><i class="bi bi-graph-up"></i> Laporan</a></li>
        <li class="nav-item"><a class="nav-link" href="cart.php"><i class="bi bi-cart"></i> Keranjang</a></li>
        <li class="nav-item"><a class="nav-link" href="settings.php"><i class="bi bi-gear"></i> Pengaturan</a></li>
  <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="container mt-4">
  <div class="row mb-4">
    <div class="col-12">
      <h3>Selamat datang, <?=htmlspecialchars($user['name'])?></h3>
      <p class="text-muted">Overview sistem penjualan hari ini</p>
    </div>
  </div>

  <!-- Statistik Cards -->
  <div class="row mb-4">
    <div class="col-md-3">
      <div class="card bg-primary text-white">
        <div class="card-body">
          <h6 class="card-title">Penjualan Hari Ini</h6>
          <h3 class="mb-0" id="todaySales">Rp <?=number_format($sales_today['total_sales'],0,',','.')?></h3>
          <small id="todayTrans"><?=$sales_today['total_trans']?> transaksi</small>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card bg-success text-white">
        <div class="card-body">
          <h6 class="card-title">Total Produk</h6>
          <h3 class="mb-0"><?=$total_products?></h3>
          <small>jenis produk</small>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card bg-warning">
        <div class="card-body">
          <h6 class="card-title">Stok Menipis</h6>
          <h3 class="mb-0"><?=$low_stock?></h3>
          <small>produk < 10 stok</small>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card bg-info text-white">
        <div class="card-body">
          <h6 class="card-title">Waktu Server</h6>
          <h3 class="mb-0"><?=date('H:i')?></h3>
          <small><?=date('d M Y')?></small>
        </div>
      </div>
    </div>
  </div>

  <!-- Info Cards -->
  <div class="row">
    <div class="col-md-6">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Produk Terlaris</h5>
          <div class="list-group list-group-flush">
            <?php foreach($best_sellers as $product): ?>
            <div class="list-group-item d-flex justify-content-between align-items-center">
              <?=htmlspecialchars($product['name'])?>
              <span class="badge bg-primary rounded-pill"><?=$product['total_sold']?> terjual</span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Menu Cepat</h5>
          <div class="d-grid gap-2">
            <a href="products.php" class="btn btn-primary">
              <i class="bi bi-cart"></i> Mulai Transaksi Baru
            </a>
            <a href="cart.php" class="btn btn-outline-secondary">
              <i class="bi bi-basket"></i> Cek Keranjang
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
