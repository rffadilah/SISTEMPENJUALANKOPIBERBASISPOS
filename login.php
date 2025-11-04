<?php
require_once __DIR__ . '/config/db.php';
session_start();

$pdo = null;
try { $pdo = db_connect(); } catch (Exception $e) { /* die message in db_connect */ }

// If users table empty, create admin default
if ($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM information_schema.tables WHERE table_schema = '" . DB_NAME . "' AND table_name = 'users'");
    $row = $stmt->fetch();
    // If users table exists, check count
    $createAdmin = false;
    try {
        $c = $pdo->query('SELECT COUNT(*) AS c FROM users')->fetch();
        if ($c && $c['c'] == 0) $createAdmin = true;
    } catch (Exception $e) {
        // users table may not exist yet if init.sql not imported; ignore here
    }
    if ($createAdmin) {
        $pass = password_hash('admin123', PASSWORD_DEFAULT);
        $ins = $pdo->prepare('INSERT INTO users (username, password, name, role) VALUES (?,?,?,?)');
        $ins->execute(['admin', $pass, 'Administrator', 'admin']);
    }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === '' || $password === ''){
        $error = 'Masukkan username & password.';
    } else {
        try{
            $stmt = db_connect()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            if ($user && (password_verify($password, $user['password']) || $password === $user['password'])){
                // login success
                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'name' => $user['name'] ?? $user['username'],
                    'role' => $user['role'] ?? 'user'
                ];
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Username atau password salah.';
            }
        } catch (Exception $e){
            $error = 'Terjadi error pada server: ' . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login - RIZZCOFEE POS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="assets/style.css">
  <style>
    :root{ --glass-bg: rgba(255,255,255,0.08); --glass-border: rgba(255,255,255,0.12);} 
    body,html{height:100%;}
      body{background: linear-gradient(180deg,#2e7d32 0%, #388e3c 60%); display:flex; align-items:center;}
    .center-wrap{width:100%;}
    .card-glass{backdrop-filter: blur(6px); background:linear-gradient(180deg, rgba(255,255,255,0.06), rgba(255,255,255,0.03)); border:1px solid rgba(255,255,255,0.08); border-radius:14px;}
    .login-panel{max-width:980px; margin:40px auto;}
      .left-visual{background: url('assets/img/logo-new.png'), linear-gradient(135deg, rgba(0,0,0,0.15), rgba(0,0,0,0.05)); background-position:center 40px; background-repeat:no-repeat; background-size:120px; padding:40px; color:#fff;}
    .left-visual h2{font-weight:800; letter-spacing:1px;}
      .accent{color:#4caf50}
    .input-with-icon{position:relative}
    .input-with-icon .bi{position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#999}
    .input-with-icon input{padding-left:40px}
      .btn-cta{background:#1b5e20; color:#fff}
    .small-muted{color:rgba(255,255,255,0.8)}
    @media (max-width:767px){ .left-visual{display:none} }
  </style>
</head>
<body>
  <div class="container center-wrap">
    <div class="login-panel row g-0 shadow-lg card-glass">
      <div class="col-md-6 left-visual d-flex flex-column justify-content-center">
        <h2>RIZZCOFFEE <span class="accent">POS</span></h2>
        <p class="small-muted">POS sederhana untuk kedai kopi. Cepat, mudah, dan siap pakai.</p>

      </div>
      <div class="col-md-6 p-4">
        <div class="p-3">
          <div class="text-center mb-3">
              <img src="assets/img/logo-new.png" alt="logo" style="width:72px; height:72px; filter: drop-shadow(0 2px 6px rgba(0,0,0,0.4));">
            <h4 class="mt-2" style="font-weight:700">Masuk ke <span class="accent">RIZZCOFFEE</span></h4>
            <p class="text-muted">Gunakan akun Anda untuk mulai berjualan</p>
          </div>

          <?php if($error): ?>
            <div class="alert alert-danger"><?=htmlspecialchars($error)?></div>
          <?php endif; ?>

          <form method="post" novalidate>
            <div class="mb-3 input-with-icon">
              <i class="bi bi-person-circle"></i>
              <input name="username" class="form-control form-control-lg" placeholder="Username" required>
            </div>
            <div class="mb-3 input-with-icon">
              <i class="bi bi-lock-fill"></i>
              <input id="pwd" name="password" type="password" class="form-control form-control-lg" placeholder="Password" required>
              <button type="button" class="btn btn-sm btn-outline-secondary" style="position:absolute; right:8px; top:8px;" onclick="togglePwd()">Show</button>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" id="remember">
                <label class="form-check-label" for="remember">Ingat saya</label>
              </div>
              <a href="#" class="small">Lupa password?</a>
            </div>

            <div class="d-grid mb-3">
              <button class="btn btn-cta btn-lg">Masuk</button>
            </div>

            <div class="text-center mb-3">
              <small class="text-muted">Atau masuk cepat</small>
            </div>
            <div class="d-flex gap-2 justify-content-center mb-2">
              <!-- Use filled buttons so icons are clearly visible on the card background -->
              <button type="button" class="btn btn-secondary btn-sm text-white" aria-label="Masuk cepat scan"><i class="bi bi-upc-scan"></i></button>
              <button type="button" class="btn btn-secondary btn-sm text-white" aria-label="Masuk cepat kunci"><i class="bi bi-key"></i></button>
            </div>

            <div class="text-center mt-3 small text-muted">Akun default: <strong>admin</strong> / <strong>admin123</strong></div>
          </form>

          <div class="text-center mt-4 small text-muted">© <?=date('Y')?> Rizzcoffee</div>
        </div>
      </div>
    </div>
  </div>

  <script>
    function togglePwd(){
      var p = document.getElementById('pwd');
      if(p.type === 'password'){ p.type='text'; } else { p.type='password'; }
    }
  </script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
