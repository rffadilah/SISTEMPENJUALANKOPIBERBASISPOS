<?php
require_once __DIR__ . '/config/db.php';
ensure_logged_in();
$pdo = db_connect();

// Load settings
$settings = json_decode(file_get_contents(__DIR__ . '/config/settings.json'), true);

// Get user info from session
$user = $_SESSION['user'] ?? ['name' => 'Admin'];

$cart = $_SESSION['cart'] ?? [];
if (!$cart){
    header('Location: cart.php');
    exit;
}

// fetch products
$ids = implode(',', array_map('intval', array_keys($cart)));
$stmt = $pdo->query("SELECT * FROM products WHERE id IN ($ids)");
$products = [];
foreach($stmt->fetchAll() as $p) $products[$p['id']] = $p;

// calculate total
$total = 0;
foreach($cart as $pid => $qty){
    $p = $products[$pid] ?? null;
    if ($p) $total += $p['price'] * $qty;
}

// Check if this is the payment confirmation
$payment_method = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_method'])) {
    $payment_method = $_POST['payment_method'];
    
    // perform checkout (store sale)
    try {
        // Check if payment_method column exists
        $checkColumn = $pdo->query("SHOW COLUMNS FROM sales LIKE 'payment_method'");
        if ($checkColumn->rowCount() == 0) {
            $pdo->exec("ALTER TABLE sales ADD COLUMN payment_method VARCHAR(50) DEFAULT 'Tunai' AFTER total");
        }
        
        $pdo->beginTransaction();
        $ins = $pdo->prepare('INSERT INTO sales (total, payment_method) VALUES (?, ?)');
        $ins->execute([$total, $payment_method]);
        $sale_id = $pdo->lastInsertId();
    $insItem = $pdo->prepare('INSERT INTO sale_items (sale_id, product_id, qty, price) VALUES (?,?,?,?)');
    foreach($cart as $pid => $qty){
        $p = $products[$pid];
        $insItem->execute([$sale_id, $pid, $qty, $p['price']]);
        // reduce stock (optional)
        $upd = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
        $upd->execute([$qty, $pid]);
    }
    $pdo->commit();
    // clear cart
    unset($_SESSION['cart']);
} catch (Exception $e){
    $pdo->rollBack();
    die('Checkout gagal: ' . $e->getMessage());
}

}

?>
<?php
// Ensure variables exist to avoid undefined warnings when page is loaded without a recent sale
$sale_id = $sale_id ?? null;
$payment_method = $payment_method ?? null;
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Checkout - SISTEM PENJUALAN KOPI</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="assets/style.css">
  <style>
    /* Style untuk tampilan layar */
    .receipt-container { max-width: 400px; margin: 0 auto; }
    .receipt { background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 8px; }
    .receipt-header { text-align: center; margin-bottom: 20px; }
    .receipt-logo { width: 80px; height: 80px; margin: 0 auto 10px; display: block; }
    .receipt-items { margin: 15px 0; }
    .receipt-footer { text-align: center; font-size: 0.9em; margin-top: 20px; }
    .payment-info { border-top: 1px dashed #ddd; margin-top: 15px; padding-top: 15px; }
    .qr-code { width: 100px; height: 100px; margin: 15px auto; display: block; }
    
    /* Style khusus untuk print */
    @media print {
      .no-print { display: none; }
      .receipt { border: none; }
      body { font-size: 12px; }
      .receipt-container { max-width: 100%; }
      .table td, .table th { padding: 5px !important; }
    }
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
  <!-- Tombol untuk layar saja -->
  <div class="mb-4 no-print">
    <?php if (!$sale_id): ?>
    <form method="POST" action="" id="paymentForm" class="mb-3">
      <div class="card" style="max-width: 500px; margin: 0 auto;">
        <div class="card-body">
          <h5 class="card-title mb-3">Pembayaran</h5>
          <div class="row align-items-center">
            <div class="col-md-6">
              <div class="mb-3">
                <label for="payment_method" class="form-label">Metode Pembayaran</label>
                <select name="payment_method" id="payment_method" class="form-select" required>
                  <option value="">Pilih metode pembayaran</option>
                  <option value="Tunai">Tunai</option>
                  <option value="QRIS">QRIS</option>
                  <option value="Debit">Kartu Debit</option>
                </select>
              </div>
              <h5 class="mb-3">Total: Rp <?=number_format($total,0,',','.')?></h5>
              <button type="submit" class="btn btn-primary">
                <i class="bi bi-cash-coin"></i> Bayar
              </button>
            </div>
            <div class="col-md-6">
              <div id="qrisContainer" style="display: none; text-align: center;">
                <img src="https://1.bp.blogspot.com/-Iq0Ztu117_8/XzNYaM4ABdI/AAAAAAAAHA0/MabT7B-NNHkR4lIgBF2vDexUTXpwwj9_gCLcBGAsYHQ/s1000/qris.jpg" 
                     alt="QRIS Code" style="max-width: 200px; margin: 10px auto;">
                <p class="small text-muted">Scan QRIS untuk pembayaran</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </form>
    <script>
    document.getElementById('payment_method').addEventListener('change', function() {
        const qrisContainer = document.getElementById('qrisContainer');
        qrisContainer.style.display = this.value === 'QRIS' ? 'block' : 'none';
    });
    </script>
    <?php else: ?>
    <button onclick="window.print()" class="btn btn-success">
      <i class="bi bi-printer"></i> Cetak Struk
    </button>
    <a href="products.php" class="btn btn-primary">
      <i class="bi bi-cart"></i> Transaksi Baru
    </a>
    <?php endif; ?>
  </div>

  <!-- Struk -->
  <div class="receipt-container">
    <div class="receipt">
      <div class="receipt-header">
        <img src="<?=htmlspecialchars($settings['logo'])?>" alt="Logo" class="receipt-logo">
        <h4><?=htmlspecialchars($settings['store_name'])?></h4>
        <p class="mb-0"><?=htmlspecialchars($settings['address'])?></p>
        <p>Telp: <?=htmlspecialchars($settings['phone'])?></p>
        <hr>
        <p class="mb-0">No. Transaksi: #<?= $sale_id !== null ? htmlspecialchars($sale_id) : 'N/A' ?></p>
        <p class="mb-0">Tanggal: <?=date('d/m/Y H:i')?></p>
        <p>Kasir: <?=htmlspecialchars($user['name'] ?? 'Admin')?></p>
      </div>

      <div class="receipt-items">
        <table class="table table-sm">
          <thead>
            <tr>
              <th>Item</th>
              <th class="text-end">Qty</th>
              <th class="text-end">Harga</th>
              <th class="text-end">Subtotal</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($cart as $pid => $qty): 
              $p = $products[$pid];
              $subtotal = $qty * $p['price'];
            ?>
            <tr>
              <td><?=htmlspecialchars($p['name'])?></td>
              <td class="text-end"><?=$qty?></td>
              <td class="text-end"><?=number_format($p['price'],0,',','.')?></td>
              <td class="text-end"><?=number_format($subtotal,0,',','.')?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <th colspan="3" class="text-end">Total</th>
              <th class="text-end"><?=number_format($total,0,',','.')?></th>
            </tr>
          </tfoot>
        </table>
      </div>

      <div class="payment-info">
        <div class="row">
          <div class="col-6">
            <strong>Metode Pembayaran:</strong><br>
            <?=htmlspecialchars($payment_method ?? 'Tunai')?>
          </div>
          <div class="col-6 text-end">
            <strong>Total:</strong><br>
            Rp <?=number_format($total,0,',','.')?>
          </div>
        </div>
      </div>

      <div class="receipt-footer">
     <!-- Generate QR Code dengan data transaksi -->
     <?php if ($sale_id !== null): ?>
     <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=TRANS-<?=urlencode($sale_id)?>-<?=date('YmdHis')?>" 
       alt="QR Code" class="qr-code">
     <?php else: ?>
     <p class="text-center small text-muted">(Tidak ada transaksi untuk dicetak)</p>
     <?php endif; ?>
        <p class="mb-0"><?=htmlspecialchars($settings['receipt_footer'])?></p>
        <p class="small text-muted mb-0">Struk ini sebagai bukti pembayaran yang sah</p>
        <p class="small text-muted"><?=date('d/m/Y H:i:s')?></p>
      </div>
    </div>
  </div>
</div>

<script>
// Auto print setelah pembayaran berhasil
<?php if ($sale_id && $_SERVER['REQUEST_METHOD'] === 'POST'): ?>
    window.onload = function() {
        setTimeout(function() {
            window.print();
        }, 1000); // Delay 1 detik untuk memastikan halaman sudah ter-render
    };
<?php endif; ?>
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
