<?php
require_once __DIR__ . '/config/db.php';
ensure_logged_in();
$user = $_SESSION['user'] ?? null;
$pdo = db_connect();

// Load settings for currency
$settings = ['currency' => 'Rp'];
$settingsFile = __DIR__ . '/config/settings.json';
if (file_exists($settingsFile)){
    $s = @json_decode(@file_get_contents($settingsFile), true);
    if (is_array($s)) $settings = array_merge($settings, $s);
}

// Get date range from query params or default to current month
$end_date = date('Y-m-d');
$start_date = date('Y-m-01'); // First day of current month
if (isset($_GET['start_date']) && isset($_GET['end_date'])) {
    $start_date = $_GET['start_date'];
    $end_date = $_GET['end_date'];
}

// Get sales summary for date range
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_orders,
        COALESCE(SUM(total), 0) as total_sales,
        COALESCE(MIN(total), 0) as min_sale,
        COALESCE(MAX(total), 0) as max_sale,
        COALESCE(AVG(total), 0) as avg_sale
    FROM sales 
    WHERE DATE(created_at) BETWEEN ? AND ?
");
$stmt->execute([$start_date, $end_date]);
$summary = $stmt->fetch();

// Get top selling products
$stmt = $pdo->prepare("
    SELECT 
        p.name,
        p.price,
        SUM(si.qty) as total_qty,
        SUM(si.qty * p.price) as total_revenue,
        c.name as category
    FROM sale_items si
    JOIN products p ON si.product_id = p.id
    JOIN sales s ON si.sale_id = s.id
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE DATE(s.created_at) BETWEEN ? AND ?
    GROUP BY p.id
    ORDER BY total_qty DESC
    LIMIT 10
");
$stmt->execute([$start_date, $end_date]);
$top_products = $stmt->fetchAll();

// Get sales by category
$stmt = $pdo->prepare("
    SELECT 
        COALESCE(c.name, 'Uncategorized') as category,
        COUNT(DISTINCT s.id) as total_orders,
        SUM(si.qty) as total_items,
        SUM(si.qty * p.price) as total_revenue
    FROM sale_items si
    JOIN products p ON si.product_id = p.id
    JOIN sales s ON si.sale_id = s.id
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE DATE(s.created_at) BETWEEN ? AND ?
    GROUP BY c.id
    ORDER BY total_revenue DESC
");
$stmt->execute([$start_date, $end_date]);
$category_sales = $stmt->fetchAll();

// Get recent transactions
$stmt = $pdo->prepare("
    SELECT 
        s.*,
        GROUP_CONCAT(p.name SEPARATOR ', ') as items
    FROM sales s
    JOIN sale_items si ON s.id = si.sale_id
    JOIN products p ON si.product_id = p.id
    WHERE DATE(s.created_at) BETWEEN ? AND ?
    GROUP BY s.id
    ORDER BY s.created_at DESC
    LIMIT 10
");
$stmt->execute([$start_date, $end_date]);
$recent_sales = $stmt->fetchAll();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Laporan - RIZZCOFFEE POS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="assets/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    .stat-card { transition: all 0.2s; }
    .stat-card:hover { transform: translateY(-2px); }
    .table-hover tbody tr:hover { background: rgba(255,255,255,0.1); }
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
        <li class="nav-item"><a class="nav-link active" href="reports.php"><i class="bi bi-graph-up"></i> Laporan</a></li>
        <li class="nav-item"><a class="nav-link" href="cart.php"><i class="bi bi-cart"></i> Keranjang</a></li>
        <li class="nav-item"><a class="nav-link" href="settings.php"><i class="bi bi-gear"></i> Pengaturan</a></li>
        <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="container mt-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h3 class="mb-0">Laporan Penjualan</h3>
      <p class="text-muted">Periode: <?=date('d/m/Y', strtotime($start_date))?> - <?=date('d/m/Y', strtotime($end_date))?></p>
    </div>
    <form method="get" class="d-flex gap-2">
      <input type="date" name="start_date" value="<?=htmlspecialchars($start_date)?>" class="form-control form-control-sm" required>
      <input type="date" name="end_date" value="<?=htmlspecialchars($end_date)?>" class="form-control form-control-sm" required>
      <button class="btn btn-sm btn-outline-light">Filter</button>
    </form>
  </div>

  <!-- Summary Cards -->
  <div class="row mb-4">
    <div class="col-md-4">
      <div class="card stat-card h-100">
        <div class="card-body">
          <h6 class="card-title text-muted">Total Penjualan</h6>
          <h3 class="mb-0"><?=htmlspecialchars($settings['currency'])?> <?=number_format($summary['total_sales'],0,',','.')?></h3>
          <p class="small text-muted mb-0"><?=$summary['total_orders']?> transaksi</p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card stat-card h-100">
        <div class="card-body">
          <h6 class="card-title text-muted">Rata-rata per Transaksi</h6>
          <h3 class="mb-0"><?=htmlspecialchars($settings['currency'])?> <?=number_format($summary['avg_sale'],0,',','.')?></h3>
          <p class="small text-muted mb-0">
            Min: <?=htmlspecialchars($settings['currency'])?> <?=number_format($summary['min_sale'],0,',','.')?>
            | Max: <?=htmlspecialchars($settings['currency'])?> <?=number_format($summary['max_sale'],0,',','.')?>
          </p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card stat-card h-100">
        <div class="card-body">
          <h6 class="card-title text-muted">Transaksi per Hari</h6>
          <h3 class="mb-0"><?=number_format($summary['total_orders'] / max(1, floor((strtotime($end_date) - strtotime($start_date)) / 86400)), 1)?></h3>
          <p class="small text-muted mb-0">Rata-rata harian</p>
        </div>
      </div>
    </div>
  </div>

  <div class="row mb-4">
    <!-- Category Sales -->
    <div class="col-md-6">
      <div class="card h-100">
        <div class="card-body">
          <h5 class="card-title">Penjualan per Kategori</h5>
          <div style="height:300px">
            <canvas id="categoryChart"></canvas>
          </div>
        </div>
      </div>
    </div>

    <!-- Top Products -->
    <div class="col-md-6">
      <div class="card h-100">
        <div class="card-body">
          <h5 class="card-title">Produk Terlaris</h5>
          <div class="table-responsive" style="max-height:300px">
            <table class="table table-sm table-hover">
              <thead style="position:sticky;top:0;background:var(--bs-dark)">
                <tr>
                  <th>Produk</th>
                  <th>Kategori</th>
                  <th class="text-end">Qty</th>
                  <th class="text-end">Total</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach($top_products as $p): ?>
                <tr>
                  <td><?=htmlspecialchars($p['name'])?></td>
                  <td><small class="text-muted"><?=htmlspecialchars($p['category'] ?? 'Uncategorized')?></small></td>
                  <td class="text-end"><?=$p['total_qty']?></td>
                  <td class="text-end"><?=htmlspecialchars($settings['currency'])?> <?=number_format($p['total_revenue'],0,',','.')?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Recent Transactions -->
  <div class="card mb-4">
    <div class="card-body">
      <h5 class="card-title">Transaksi Terakhir</h5>
      <div class="table-responsive">
        <table class="table table-hover">
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Items</th>
              <th class="text-end">Total</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($recent_sales as $sale): ?>
            <tr>
              <td><?=date('d/m/Y H:i', strtotime($sale['created_at']))?></td>
              <td>
                <small><?=htmlspecialchars($sale['items'])?></small>
              </td>
              <td class="text-end"><?=htmlspecialchars($settings['currency'])?> <?=number_format($sale['total'],0,',','.')?></td>
              <td class="text-end">
                <a href="checkout.php?print=<?=(int)$sale['id']?>" class="btn btn-sm btn-outline-light">
                  <i class="bi bi-printer"></i>
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Setup category sales chart
const ctx = document.getElementById('categoryChart');
new Chart(ctx, {
  type: 'doughnut',
  data: {
    labels: [<?php echo implode(',', array_map(function($c) { return "'" . addslashes($c['category']) . "'"; }, $category_sales))?>],
    datasets: [{
      data: [<?php echo implode(',', array_map(function($c) { return $c['total_revenue']; }, $category_sales))?>],
      backgroundColor: [
        '#4CAF50','#2196F3','#FF9800','#E91E63','#9C27B0',
        '#00BCD4','#795548','#607D8B','#F44336','#3F51B5'
      ]
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: {
        position: 'right',
        labels: { color: '#fff' }
      }
    }
  }
});
</script>
</body>
</html>
