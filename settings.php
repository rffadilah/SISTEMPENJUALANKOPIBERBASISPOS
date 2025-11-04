<?php
require_once __DIR__ . '/config/db.php';
ensure_logged_in();
$user = $_SESSION['user'] ?? null;

// Settings file
$settingsFile = __DIR__ . '/config/settings.json';

// Defaults
$defaults = [
    'store_name' => 'RIZZCOFFEE',
    'address' => 'Jl. Lengkong Barang RT 01/06',
    'phone' => '0858-8598-3487',
    'receipt_footer' => 'Terima kasih atas kunjungan Anda!',
    'currency' => 'Rp',
    'tax_percent' => 0,
    'timezone' => 'Asia/Jakarta',
    'print_qr' => true,
    'logo' => 'assets/img/logo-new.png'
];

// Load existing
$settings = $defaults;
if (file_exists($settingsFile)){
    $json = @file_get_contents($settingsFile);
    $data = json_decode($json, true);
    if (is_array($data)) $settings = array_merge($settings, $data);
}

$message = '';
$error = '';
// Handle POST save
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    // sanitize inputs
    $settings['store_name'] = trim($_POST['store_name'] ?? $settings['store_name']);
    $settings['address'] = trim($_POST['address'] ?? $settings['address']);
    $settings['phone'] = trim($_POST['phone'] ?? $settings['phone']);
    $settings['receipt_footer'] = trim($_POST['receipt_footer'] ?? $settings['receipt_footer']);
    $settings['currency'] = trim($_POST['currency'] ?? $settings['currency']);
    $settings['tax_percent'] = floatval($_POST['tax_percent'] ?? $settings['tax_percent']);
    $settings['timezone'] = $_POST['timezone'] ?? $settings['timezone'];
    $settings['print_qr'] = isset($_POST['print_qr']) ? true : false;

    // Handle logo upload (optional)
    if (!empty($_FILES['logo']['name'])){
        $up = $_FILES['logo'];
        $ext = strtolower(pathinfo($up['name'], PATHINFO_EXTENSION));
        $allowed = ['png','jpg','jpeg','gif','webp'];
        if ($up['error'] === UPLOAD_ERR_OK && in_array($ext, $allowed)){
            $dstDir = __DIR__ . '/assets/img';
            if (!is_dir($dstDir)) @mkdir($dstDir, 0755, true);
            $dst = $dstDir . '/logo-new.' . $ext;
            if (move_uploaded_file($up['tmp_name'], $dst)){
                // update setting path (web path)
                $settings['logo'] = 'assets/img/logo-new.' . $ext;
            } else {
                $error = 'Gagal mengunggah logo.';
            }
        } else {
            $error = 'Format logo tidak didukung. Gunakan png/jpg/gif/webp.';
        }
    }

    if (!$error){
        // Save JSON
        $ok = @file_put_contents($settingsFile, json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        if ($ok !== false){
            $message = 'Pengaturan berhasil disimpan.';
            // set timezone
            @date_default_timezone_set($settings['timezone']);
        } else {
            $error = 'Gagal menyimpan pengaturan. Pastikan folder config dapat ditulis.';
        }
    }
}

// Basic HTML output
?><!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pengaturan - RIZZCOFFEE POS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="assets/style.css">
  <style>
    .settings-card{ max-width: 900px; margin: 24px auto; }
    .logo-preview{ max-height:80px; }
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
        <li class="nav-item"><a class="nav-link active" href="settings.php"><i class="bi bi-gear"></i> Pengaturan</a></li>
        <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="settings-card card card-glass p-3">
  <div class="card-body">
    <h4 class="card-title">Pengaturan Aplikasi</h4>
    <p class="text-muted">Ubah profil toko, opsi struk, dan preferensi sistem di sini.</p>

    <?php if($message): ?>
      <div class="alert alert-success"><?=htmlspecialchars($message)?></div>
    <?php endif; ?>
    <?php if($error): ?>
      <div class="alert alert-danger"><?=htmlspecialchars($error)?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
      <div class="row">
        <div class="col-md-8">
          <div class="mb-3">
            <label class="form-label">Nama Toko</label>
            <input name="store_name" class="form-control" value="<?=htmlspecialchars($settings['store_name'])?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Alamat</label>
            <textarea name="address" class="form-control" rows="2"><?=htmlspecialchars($settings['address'])?></textarea>
          </div>
          <div class="mb-3 row">
            <div class="col-md-6">
              <label class="form-label">Telepon</label>
              <input name="phone" class="form-control" value="<?=htmlspecialchars($settings['phone'])?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Mata Uang</label>
              <input name="currency" class="form-control" value="<?=htmlspecialchars($settings['currency'])?>">
            </div>
          </div>

          <div class="mb-3 row">
            <div class="col-md-6">
              <label class="form-label">Pajak (%)</label>
              <input name="tax_percent" type="number" step="0.1" class="form-control" value="<?=htmlspecialchars($settings['tax_percent'])?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Zona Waktu</label>
              <select name="timezone" class="form-control">
                <option value="Asia/Jakarta" <?= $settings['timezone']==='Asia/Jakarta' ? 'selected' : '' ?>>WIB (Asia/Jakarta)</option>
                <option value="Asia/Makassar" <?= $settings['timezone']==='Asia/Makassar' ? 'selected' : '' ?>>WITA (Asia/Makassar)</option>
                <option value="Asia/Jayapura" <?= $settings['timezone']==='Asia/Jayapura' ? 'selected' : '' ?>>WIT (Asia/Jayapura)</option>
                <option value="UTC" <?= $settings['timezone']==='UTC' ? 'selected' : '' ?>>UTC</option>
              </select>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Teks Footer Struk</label>
            <input name="receipt_footer" class="form-control" value="<?=htmlspecialchars($settings['receipt_footer'])?>">
          </div>

          <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" id="print_qr" name="print_qr" <?= $settings['print_qr'] ? 'checked' : '' ?>>
            <label class="form-check-label" for="print_qr">Cetak QR Code pada struk</label>
          </div>

          <div class="d-flex gap-2">
            <button class="btn btn-cta">Simpan Pengaturan</button>
            <a href="dashboard.php" class="btn btn-outline-secondary">Batal</a>
          </div>
        </div>

        <div class="col-md-4">
          <div class="mb-3 text-center">
            <label class="form-label d-block">Logo Toko</label>
            <?php if(!empty($settings['logo']) && file_exists(__DIR__ . '/' . $settings['logo'])): ?>
              <img src="<?=htmlspecialchars($settings['logo'])?>" class="logo-preview mb-2" alt="logo">
            <?php else: ?>
              <img src="assets/img/logo-new.png" class="logo-preview mb-2" alt="logo">
            <?php endif; ?>
            <input type="file" name="logo" class="form-control form-control-sm">
            <div class="form-text">Unggah logo (png/jpg/gif/webp). Jika diunggah, akan menggantikan logo saat ini.</div>
          </div>

          <div class="card p-2">
            <small class="text-muted">Preview Struk</small>
            <div class="mt-2 p-2 bg-white" style="border-radius:6px;">
              <div class="text-center">
                <strong><?=htmlspecialchars($settings['store_name'])?></strong>
                <div class="small"><?=htmlspecialchars($settings['address'])?></div>
                <div class="small"><?=htmlspecialchars($settings['phone'])?></div>
              </div>
              <hr>
              <div class="small">Item A x1 ...... <?=htmlspecialchars($settings['currency'])?>10.000</div>
              <div class="small">Item B x2 ...... <?=htmlspecialchars($settings['currency'])?>20.000</div>
              <hr>
              <div class="small text-end">Total: <strong><?=htmlspecialchars($settings['currency'])?>30.000</strong></div>
              <hr>
              <div class="small text-center text-muted"><?=htmlspecialchars($settings['receipt_footer'])?></div>
            </div>
          </div>
        </div>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
