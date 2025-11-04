<?php
require_once __DIR__ . '/config/db.php';
ensure_logged_in();
$user = $_SESSION['user'] ?? null;
$isAdmin = isset($user) && ($user['role'] ?? '') === 'admin';
$pdo = db_connect();

// Handle category operations (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdmin) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' && !empty($_POST['name'])) {
        $name = trim($_POST['name']);
        $desc = trim($_POST['description'] ?? '');
        $stmt = $pdo->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
        $stmt->execute([$name, $desc]);
        header('Location: categories.php?success=added');
        exit;
    }
    
    if ($action === 'edit' && !empty($_POST['id']) && !empty($_POST['name'])) {
        $id = (int)$_POST['id'];
        $name = trim($_POST['name']);
        $desc = trim($_POST['description'] ?? '');
        $stmt = $pdo->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?');
        $stmt->execute([$name, $desc, $id]);
        header('Location: categories.php?success=updated');
        exit;
    }
    
    if ($action === 'delete' && !empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        // Check if category has products
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            header('Location: categories.php?error=has_products');
            exit;
        }
        $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        header('Location: categories.php?success=deleted');
        exit;
    }
}

// Get categories with product counts
$stmt = $pdo->query('
    SELECT c.*, COUNT(p.id) as product_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id 
    GROUP BY c.id 
    ORDER BY c.name
');
$categories = $stmt->fetchAll();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kategori - RIZZCOFFEE POS</title>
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
        <li class="nav-item"><a class="nav-link active" href="categories.php"><i class="bi bi-tags"></i> Kategori</a></li>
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
    <div>
      <h3 class="mb-0">Manajemen Kategori</h3>
      <p class="text-muted">Kelola kategori untuk mengorganisir produk</p>
    </div>
    <?php if($isAdmin): ?>
    <button class="btn btn-outline-light" data-bs-toggle="collapse" data-bs-target="#addCategoryForm">
      <i class="bi bi-plus-circle"></i> Tambah Kategori
    </button>
    <?php endif; ?>
  </div>

  <?php if(isset($_GET['error'])): ?>
    <div class="alert alert-danger">
      <?php if($_GET['error'] === 'has_products'): ?>
        Kategori tidak dapat dihapus karena masih memiliki produk terkait.
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if(isset($_GET['success'])): ?>
    <div class="alert alert-success">
      <?php if($_GET['success'] === 'added'): ?>
        Kategori berhasil ditambahkan.
      <?php elseif($_GET['success'] === 'updated'): ?>
        Kategori berhasil diperbarui.
      <?php elseif($_GET['success'] === 'deleted'): ?>
        Kategori berhasil dihapus.
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if($isAdmin): ?>
  <div class="collapse mb-4" id="addCategoryForm">
    <div class="card card-glass p-3">
      <form method="post">
        <input type="hidden" name="action" value="add">
        <div class="row g-2">
          <div class="col-md-4">
            <input type="text" name="name" class="form-control" placeholder="Nama kategori" required>
          </div>
          <div class="col-md-6">
            <input type="text" name="description" class="form-control" placeholder="Deskripsi (opsional)">
          </div>
          <div class="col-md-2">
            <button type="submit" class="btn btn-cta w-100">Simpan</button>
          </div>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <div class="row">
    <?php if(empty($categories)): ?>
      <div class="col">
        <div class="card card-glass p-3">
          <p class="mb-0">Belum ada kategori. <?php if($isAdmin): ?>Klik tombol "Tambah Kategori" untuk membuat kategori baru.<?php endif; ?></p>
        </div>
      </div>
    <?php else: ?>
      <?php foreach($categories as $cat): ?>
        <div class="col-md-4 mb-3">
          <div class="card h-100">
            <div class="card-body">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <h5 class="card-title"><?=htmlspecialchars($cat['name'])?></h5>
                  <?php if(!empty($cat['description'])): ?>
                    <p class="card-text text-muted small"><?=htmlspecialchars($cat['description'])?></p>
                  <?php endif; ?>
                </div>
                <span class="badge bg-primary rounded-pill"><?=$cat['product_count']?> produk</span>
              </div>

              <?php if($isAdmin): ?>
              <div class="mt-3 d-flex gap-2">
                <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#editCategory-<?=$cat['id']?>">
                  Edit
                </button>
                <?php if($cat['product_count'] == 0): ?>
                  <form method="post" style="display:inline" onsubmit="return confirm('Hapus kategori ini?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?=$cat['id']?>">
                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                  </form>
                <?php endif; ?>
              </div>

              <div class="collapse mt-3" id="editCategory-<?=$cat['id']?>">
                <form method="post">
                  <input type="hidden" name="action" value="edit">
                  <input type="hidden" name="id" value="<?=$cat['id']?>">
                  <div class="mb-2">
                    <input type="text" name="name" class="form-control form-control-sm" value="<?=htmlspecialchars($cat['name'])?>" required>
                  </div>
                  <div class="mb-2">
                    <input type="text" name="description" class="form-control form-control-sm" value="<?=htmlspecialchars($cat['description'] ?? '')?>" placeholder="Deskripsi">
                  </div>
                  <button type="submit" class="btn btn-sm btn-cta">Update</button>
                </form>
              </div>
              <?php endif; ?>

            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
