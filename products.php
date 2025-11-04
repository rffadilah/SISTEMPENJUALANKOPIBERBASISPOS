<?php
require_once __DIR__ . '/config/db.php';
ensure_logged_in();
$pdo = db_connect();
// current user (for navbar display if needed)
$user = $_SESSION['user'] ?? null;

// --- Product management (add / edit / delete) ---
// Only allow when logged in as admin
$isAdmin = isset($user) && ($user['role'] ?? '') === 'admin';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdmin && isset($_POST['action'])){
  $action = $_POST['action'];
  if ($action === 'add'){
    $name = trim($_POST['name'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    $category_id = empty($_POST['category_id']) ? null : (int)$_POST['category_id'];
    $desc = trim($_POST['description'] ?? '');
    if ($name !== ''){
      $ins = $pdo->prepare('INSERT INTO products (name, category_id, price, stock, description) VALUES (?,?,?,?,?)');
      $ins->execute([$name, $category_id, $price, $stock, $desc]);
      $newId = $pdo->lastInsertId();
      // image upload
      if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK){
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['png','jpg','jpeg','gif','webp'];
        if (in_array($ext, $allowed)){
          $dstDir = __DIR__ . '/assets/img/products';
          if (!is_dir($dstDir)) @mkdir($dstDir, 0755, true);
          $dst = $dstDir . '/product-' . $newId . '.' . $ext;
          move_uploaded_file($_FILES['image']['tmp_name'], $dst);
          $upd = $pdo->prepare('UPDATE products SET image = ? WHERE id = ?');
          $upd->execute(['assets/img/products/product-' . $newId . '.' . $ext, $newId]);
        }
      }
    }
    header('Location: products.php'); exit;
  }
  if ($action === 'edit'){
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    $category_id = empty($_POST['category_id']) ? null : (int)$_POST['category_id'];
    $desc = trim($_POST['description'] ?? '');
    if ($id && $name !== ''){
      $upd = $pdo->prepare('UPDATE products SET name=?, category_id=?, price=?, stock=?, description=? WHERE id=?');
      $upd->execute([$name, $category_id, $price, $stock, $desc, $id]);
      // image upload
      if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK){
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['png','jpg','jpeg','gif','webp'];
        if (in_array($ext, $allowed)){
          $dstDir = __DIR__ . '/assets/img/products';
          if (!is_dir($dstDir)) @mkdir($dstDir, 0755, true);
          $dst = $dstDir . '/product-' . $id . '.' . $ext;
          move_uploaded_file($_FILES['image']['tmp_name'], $dst);
          $upd2 = $pdo->prepare('UPDATE products SET image = ? WHERE id = ?');
          $upd2->execute(['assets/img/products/product-' . $id . '.' . $ext, $id]);
        }
      }
    }
    header('Location: products.php'); exit;
  }
  if ($action === 'delete'){
    $id = (int)($_POST['id'] ?? 0);
    if ($id){
      // remove image file if exists
      $stmt = $pdo->prepare('SELECT image FROM products WHERE id = ?'); $stmt->execute([$id]); $row = $stmt->fetch();
      if ($row && !empty($row['image']) && file_exists(__DIR__ . '/' . $row['image'])) @unlink(__DIR__ . '/' . $row['image']);
      $del = $pdo->prepare('DELETE FROM products WHERE id = ?'); $del->execute([$id]);
    }
    header('Location: products.php'); exit;
  }
}
// Handle CSV import (admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdmin && isset($_POST['csv_import'])){
  if (!empty($_FILES['csvfile']['tmp_name'])){
    $fp = fopen($_FILES['csvfile']['tmp_name'], 'r');
    if ($fp){
      $row = 0; $added = 0; $skipped = 0;
      while(($data = fgetcsv($fp, 1000, ',')) !== false){
        // skip empty rows
        if (count($data) < 2) continue;
        // handle header row guess
        if ($row === 0){
          $isHeader = false;
          $h = array_map('strtolower', $data);
          if (in_array('name', $h) || in_array('price', $h)) { $isHeader = true; $row++; continue; }
        }
        $name = trim($data[0] ?? '');
        $category = trim($data[1] ?? '');
        $price = floatval($data[2] ?? 0);
        $stock = (int)($data[3] ?? 0);
        $desc = trim($data[4] ?? '');
        if ($name === '') { $row++; continue; }
        // find or create category
        $catId = null;
        if ($category !== ''){
          $cstmt = $pdo->prepare('SELECT id FROM categories WHERE name = ? LIMIT 1'); $cstmt->execute([$category]);
          $catId = $cstmt->fetchColumn();
          if (!$catId){ $pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$category]); $catId = $pdo->lastInsertId(); }
        }
        // skip if exists
        $pstmt = $pdo->prepare('SELECT id FROM products WHERE name = ? LIMIT 1'); $pstmt->execute([$name]);
        if ($pstmt->fetchColumn()){ $skipped++; $row++; continue; }
        $ins = $pdo->prepare('INSERT INTO products (name, category_id, price, stock, description) VALUES (?,?,?,?,?)');
        $ins->execute([$name, $catId, $price, $stock, $desc]); $added++; $row++;
      }
      fclose($fp);
      header('Location: products.php'); exit;
    }
  }
}

// add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])){
    $pid = (int)$_POST['product_id'];
    $qty = max(1, (int)($_POST['qty'] ?? 1));
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    if (!isset($_SESSION['cart'][$pid])) $_SESSION['cart'][$pid] = 0;
    $_SESSION['cart'][$pid] += $qty;
    header('Location: cart.php');
    exit;
}

// search and pagination
$q = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 9;
$params = [];
$where = '';
if ($q !== ''){
  $where = "WHERE p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?";
  $like = '%' . $q . '%';
  $params = [$like, $like, $like];
}

$countSql = "SELECT COUNT(*) FROM products p LEFT JOIN categories c ON p.category_id=c.id $where";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalItems = (int)$countStmt->fetchColumn();
$totalPages = max(1, ceil($totalItems / $perPage));
$offset = ($page - 1) * $perPage;

$sql = "SELECT p.*, c.name as category FROM products p LEFT JOIN categories c ON p.category_id=c.id $where ORDER BY p.id DESC LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
// default image to use when product image is missing
$defaultImage = 'assets/img/kopi.jpg';
// fetch categories for management form
$catStmt = $pdo->query('SELECT id, name FROM categories ORDER BY name');
$categories = $catStmt->fetchAll();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Product - RIZZCOFFEE POS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="assets/style.css">
  <style>
    /* Live search results styling */
    #searchResults {
      background: var(--bs-dark);
      border: 1px solid rgba(255,255,255,.1);
      border-radius: 6px;
      box-shadow: 0 3px 8px rgba(0,0,0,.2);
    }
    .search-item {
      padding: .75rem;
      border-bottom: 1px solid rgba(255,255,255,.1);
      cursor: pointer;
      transition: all 0.2s;
    }
    .search-item:last-child { border-bottom: none; }
    .search-item:hover { background: rgba(255,255,255,.1); }
    .search-item img {
      width: 40px;
      height: 40px;
      object-fit: cover;
      border-radius: 4px;
    }
    .search-item .price {
      color: var(--accent);
      font-weight: 600;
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
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Daftar Produk</h3>
    <div class="d-flex gap-2">
      <form class="d-flex position-relative" method="get" style="min-width:260px" id="searchForm">
        <input name="q" value="<?=htmlspecialchars($q)?>" class="form-control form-control-sm me-2" 
               placeholder="Cari produk atau kategori..." id="searchInput" autocomplete="off">
        <button class="btn btn-sm btn-outline-light">Cari</button>
        
        <!-- Live search results -->
        <div id="searchResults" class="position-absolute w-100 mt-1 d-none" 
             style="top:100%; z-index:1000; max-height:400px; overflow-y:auto;">
        </div>
      </form>
      <?php if($isAdmin): ?>
        <button class="btn btn-outline-light" type="button" data-bs-toggle="collapse" data-bs-target="#addProductCollapse">Tambah Produk</button>
      <?php endif; ?>
    </div>
  </div>

  <?php if($isAdmin): ?>
  <div class="collapse mb-4" id="addProductCollapse">
    <div class="card card-glass p-3">
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="action" value="add">
        <div class="row g-2">
          <div class="col-md-4"><input name="name" class="form-control" placeholder="Nama produk" required></div>
          <div class="col-md-2"><input name="price" class="form-control" placeholder="Harga" required></div>
          <div class="col-md-2"><input name="stock" type="number" class="form-control" placeholder="Stok" value="0"></div>
          <div class="col-md-2">
            <select name="category_id" class="form-select">
              <option value="">Kategori (pilih)</option>
              <?php foreach($categories as $c): ?>
                <option value="<?= (int)$c['id'] ?>"><?=htmlspecialchars($c['name'])?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2"><input type="file" name="image" class="form-control"></div>
          <div class="col-12"><textarea name="description" class="form-control" placeholder="Deskripsi (opsional)"></textarea></div>
          <div class="col-12 text-end"><button class="btn btn-cta">Simpan Produk</button></div>
        </div>
      </form>
      <hr>
      <h6>Impor CSV (bulk)</h6>
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csv_import" value="1">
        <div class="d-flex gap-2">
          <input type="file" name="csvfile" accept=".csv" class="form-control form-control-sm">
          <button class="btn btn-sm btn-outline-light">Upload CSV</button>
        </div>
        <div class="form-text mt-1">Format CSV: name,category,price,stock,description (header optional)</div>
      </form>
    </div>
  </div>
  <?php endif; ?>
  <div class="row">
  <?php foreach($products as $p): ?>
      <div class="col-md-4">
        <div class="card product-card">
            <?php
              // show product image if available, otherwise use default kopi image
              $imgPath = (!empty($p['image']) && file_exists(__DIR__ . '/' . $p['image'])) ? $p['image'] : $defaultImage;
            ?>
            <img src="<?=htmlspecialchars($imgPath)?>" class="card-img-top" style="height:180px; object-fit:cover;">
          <div class="card-body">
            <h5 class="card-title"><?=htmlspecialchars($p['name'])?></h5>
            <p class="small-muted"><?=htmlspecialchars($p['category'] ?: 'Uncategorized')?></p>
            <p class="price">Rp <?=number_format($p['price'],0,',','.')?></p>
            <p class="small-muted">Stok: <?= (int)$p['stock'] ?></p>
            <form method="post" class="d-flex gap-2 align-items-center mb-2">
              <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
              <input type="number" name="qty" value="1" min="1" class="form-control" style="max-width:100px;">
              <button class="btn btn-primary">Tambah ke Keranjang</button>
            </form>

            <?php if($isAdmin): ?>
              <div class="d-flex gap-2">
                <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#editProduct-<?= (int)$p['id'] ?>">Edit</button>
                <form method="post" onsubmit="return confirm('Hapus produk ini?');" style="display:inline">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                  <button class="btn btn-sm btn-danger">Hapus</button>
                </form>
              </div>
              <div class="collapse mt-2" id="editProduct-<?= (int)$p['id'] ?>">
                <div class="card card-body">
                  <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                    <div class="mb-2"><input name="name" class="form-control" value="<?=htmlspecialchars($p['name'])?>" required></div>
                    <div class="row g-2 mb-2">
                      <div class="col"><input name="price" class="form-control" value="<?=htmlspecialchars($p['price'])?>"></div>
                      <div class="col"><input name="stock" type="number" class="form-control" value="<?= (int)$p['stock'] ?>"></div>
                      <div class="col">
                        <select name="category_id" class="form-select">
                          <option value="">Kategori (pilih)</option>
                          <?php foreach($categories as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= (isset($p['category_id']) && $p['category_id']==$c['id']) ? 'selected' : '' ?>><?=htmlspecialchars($c['name'])?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                    </div>
                    <div class="mb-2"><input type="file" name="image" class="form-control"></div>
                    <div class="mb-2"><textarea name="description" class="form-control"><?=htmlspecialchars($p['description'] ?? '')?></textarea></div>
                    <div class="text-end"><button class="btn btn-sm btn-cta">Simpan</button></div>
                  </form>
                </div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Live search functionality
const searchInput = document.getElementById('searchInput');
const searchResults = document.getElementById('searchResults');
let searchTimeout = null;
const defaultImage = '<?=addslashes($defaultImage)?>';

// Handle search input
searchInput.addEventListener('input', function(e) {
    const query = e.target.value.trim();
    
    // Clear previous timeout
    if (searchTimeout) clearTimeout(searchTimeout);
    
    // Hide results if query too short
    if (query.length < 1) {
        searchResults.classList.add('d-none');
        return;
    }
    
    // Set new timeout (delay 300ms to avoid too many requests)
    searchTimeout = setTimeout(() => {
        fetch('api/search_products.php?q=' + encodeURIComponent(query))
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    console.error('Search error:', data.error);
                    return;
                }
                
                if (data.products.length === 0) {
                    searchResults.classList.add('d-none');
                    return;
                }
                
                // Build results HTML
        const html = data.products.map(p => `
          <div class="search-item d-flex align-items-center gap-3" onclick="location.href='#product-${p.id}'">
            ${p.image ? `<img src="${p.image}" alt="${p.name}">` 
                : `<img src="${defaultImage}" alt="${p.name}" style="width:40px;height:40px;object-fit:cover;border-radius:4px">`}
                        <div class="flex-grow-1">
                            <div>${p.name}</div>
                            <small class="text-muted">${p.category}</small>
                        </div>
                        <div class="text-end">
                            <div class="price">Rp ${p.price}</div>
                            <small class="text-muted">Stok: ${p.stock}</small>
                        </div>
                    </div>
                `).join('');
                
                searchResults.innerHTML = html;
                searchResults.classList.remove('d-none');
            })
            .catch(error => console.error('Error:', error));
    }, 300);
});

// Hide results when clicking outside
document.addEventListener('click', function(e) {
    if (!e.target.closest('#searchForm')) {
        searchResults.classList.add('d-none');
    }
});

// Prevent form submission when selecting result
searchResults.addEventListener('click', function(e) {
    e.preventDefault();
});

// Show results again when focusing input
searchInput.addEventListener('focus', function() {
    if (this.value.trim().length > 0) {
        searchResults.classList.remove('d-none');
    }
});
</script>
</body>
</html>
