<?php
require_once __DIR__ . '/config/db.php';
ensure_logged_in();
$pdo = db_connect();

// load settings (for currency symbol etc.)
$settings = ['currency' => 'Rp'];
$settingsFile = __DIR__ . '/config/settings.json';
if (file_exists($settingsFile)){
  $s = @json_decode(@file_get_contents($settingsFile), true);
  if (is_array($s)) $settings = array_merge($settings, $s);
}
// current user for navbar
$user = $_SESSION['user'] ?? null;

// update quantities or remove
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
  // Clear cart action
  if (isset($_POST['action']) && $_POST['action'] === 'clear'){
    unset($_SESSION['cart']);
    header('Location: cart.php'); exit;
  }

  // Determine if user clicked Checkout (flag sent via hidden input)
  $doCheckout = isset($_POST['checkout']) && $_POST['checkout'] == '1';

  if (isset($_POST['qty']) && is_array($_POST['qty'])){
    foreach ($_POST['qty'] as $pid => $q){
      $q = max(0, (int)$q);
      if ($q <= 0) unset($_SESSION['cart'][$pid]);
      else $_SESSION['cart'][$pid] = $q;
    }
  }

  // Redirect to checkout if requested, otherwise back to cart
  if ($doCheckout){
    header('Location: checkout.php');
  } else {
    header('Location: cart.php');
  }
  exit;
}

$cart = $_SESSION['cart'] ?? [];
$products = [];
if ($cart){
    $ids = implode(',', array_map('intval', array_keys($cart)));
    $stmt = $pdo->query("SELECT * FROM products WHERE id IN ($ids)");
    $products = $stmt->fetchAll();
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Keranjang - SISTEM PENJUALAN KOPI</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="assets/style.css">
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
  <div class="row">
    <div class="col-md-8">
      <h3>Keranjang</h3>

      <?php if (empty($cart)): ?>
        <div class="card card-glass p-3">
          <p class="mb-0">Keranjang kosong. <a href="products.php">Tambah produk</a>.</p>
        </div>
      <?php else: ?>
        <form method="post" id="cartForm">
          <input type="hidden" name="checkout" id="checkoutFlag" value="0">
        <table class="table align-middle">
          <thead>
            <tr>
              <th style="width:70px"></th>
              <th>Produk</th>
              <th class="text-end">Harga</th>
              <th style="width:140px">Qty</th>
              <th class="text-end">Subtotal</th>
              <th style="width:90px"></th>
            </tr>
          </thead>
          <tbody>
            <?php $total = 0; foreach($products as $p): $qty = $_SESSION['cart'][$p['id']] ?? 0; $sub = $qty * $p['price']; $total += $sub;?>
            <tr>
              <td>
                <?php if(!empty($p['image']) && file_exists(__DIR__ . '/' . $p['image'])): ?>
                  <img src="<?=htmlspecialchars($p['image'])?>" style="height:56px; width:56px; object-fit:cover; border-radius:6px;">
                <?php else: ?>
                  <div style="height:56px; width:56px; background:#f1f1f1; border-radius:6px;"></div>
                <?php endif; ?>
              </td>
              <td><?=htmlspecialchars($p['name'])?><br><small class="text-muted"><?=htmlspecialchars($p['category'] ?? '')?></small></td>
              <td class="text-end"><?=htmlspecialchars($settings['currency'] ?? 'Rp') ?> <?=number_format($p['price'],0,',','.')?></td>
              <td>
                <div class="input-group input-group-sm">
                  <button type="button" class="btn btn-outline-secondary" onclick="changeQty(<?= (int)$p['id'] ?>, -1)">-</button>
                  <input type="number" name="qty[<?=$p['id']?>]" id="qty-<?=$p['id']?>" value="<?=$qty?>" min="0" class="form-control text-center cart-qty" style="max-width:80px;" data-price="<?=htmlspecialchars($p['price'])?>">
                  <button type="button" class="btn btn-outline-secondary" onclick="changeQty(<?= (int)$p['id'] ?>, 1)">+</button>
                </div>
              </td>
              <td class="text-end" id="sub-<?=$p['id']?>"><?=htmlspecialchars($settings['currency'] ?? 'Rp') ?> <?=number_format($sub,0,',','.')?></td>
              <td class="text-end">
                <button type="submit" name="update" value="1" class="btn btn-sm btn-outline-secondary" onclick="return submitUpdate();">Update</button>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        </form>

          <div class="d-flex justify-content-between align-items-center mt-3">
          <div>
            <form method="post" onsubmit="return confirm('Kosongkan keranjang?');" style="display:inline">
              <input type="hidden" name="action" value="clear">
              <button class="btn btn-danger me-2">Clear Cart</button>
            </form>
            <a href="products.php" class="btn btn-primary">Lanjutkan Belanja</a>
          </div>
          <div>
            <strong>Total: <?=htmlspecialchars($settings['currency'] ?? 'Rp') ?> <span id="totalDisplay"><?=number_format($total,0,',','.')?></span></strong>
            <button type="button" class="btn btn-success ms-3" onclick="goCheckout();">Checkout</button>
          </div>
        </div>

      <?php endif; ?>
    </div>
    <div class="col-md-4">
      <div class="card card-glass p-3">
  <h5>Ringkasan</h5>
  <p class="small text-muted">Jumlah item: <span id="itemCount"><?=array_sum($cart)?></span></p>
  <p class="small text-muted">Subtotal: <?=htmlspecialchars($settings['currency'] ?? 'Rp') ?> <span id="summarySubtotal"><?=number_format($total ?? 0,0,',','.')?></span></p>
  <p class="small text-muted">Pajak: <?=htmlspecialchars($settings['tax_percent'] ?? 0)?>%</p>
  <hr>
  <p class="mb-0"><strong>Total</strong> <?=htmlspecialchars($settings['currency'] ?? 'Rp') ?> <span id="summaryTotal"><?=number_format($total ?? 0,0,',','.')?></span></p>
      </div>
    </div>
  </div>
</div>

<script>
// currency from PHP settings
var currency = '<?=addslashes($settings['currency'] ?? 'Rp')?>';

function formatNumber(n){
  // integer formatting with dot as thousands separator
  return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

function recalcTotals(){
  var inputs = document.querySelectorAll('.cart-qty');
  var total = 0;
  var itemCount = 0;
  inputs.forEach(function(inp){
    var qty = parseInt(inp.value) || 0;
    var price = parseFloat(inp.getAttribute('data-price')) || 0;
    var sub = qty * price;
    // update subtotal cell
    var parts = inp.id.split('-');
    var id = parts[1];
    var subEl = document.getElementById('sub-' + id);
    if(subEl){
      subEl.innerText = currency + ' ' + formatNumber(Math.round(sub));
    }
    total += sub;
    itemCount += qty;
  });

  // update totals on page
  var totalDisplay = document.getElementById('totalDisplay');
  var summarySubtotal = document.getElementById('summarySubtotal');
  var summaryTotal = document.getElementById('summaryTotal');
  var itemCountEl = document.getElementById('itemCount');
  if(totalDisplay) totalDisplay.innerText = formatNumber(Math.round(total));
  if(summarySubtotal) summarySubtotal.innerText = formatNumber(Math.round(total));
  if(summaryTotal) summaryTotal.innerText = formatNumber(Math.round(total));
  if(itemCountEl) itemCountEl.innerText = itemCount;
}

function changeQty(id, delta){
  var el = document.getElementById('qty-' + id);
  if(!el) return;
  var v = parseInt(el.value) || 0;
  v += delta;
  if(v < 0) v = 0;
  el.value = v;
  recalcTotals();
}

// submit update (will submit the form 'cartForm')
function submitUpdate(){
  // allow form submit
  return true;
}

// attach listeners to number inputs to recalc when user types
document.addEventListener('DOMContentLoaded', function(){
  document.querySelectorAll('.cart-qty').forEach(function(el){
    el.addEventListener('change', function(){ recalcTotals(); });
    el.addEventListener('input', function(){ recalcTotals(); });
  });
  // initial calculation to ensure page is consistent
  recalcTotals();
});

function goCheckout(){
  // set flag and submit the cart form to persist quantities, then server will redirect to checkout
  var f = document.getElementById('cartForm');
  if(!f) return false;
  document.getElementById('checkoutFlag').value = '1';
  f.submit();
  return false;
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
