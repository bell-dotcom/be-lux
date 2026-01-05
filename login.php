<?php
require_once __DIR__ . '/components/connection.php';
require_once __DIR__ . '/components/helpers.php';

// redirect if already logged in
if (!empty($_SESSION['user_id'])) {
    header('Location: home.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        flash('Invalid request token.', 'error');
        header('Location: login.php');
        exit;
    }

    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['pass'] ?? '';

    if ($email === '' || $pass === '') {
        flash('Email dan password harus diisi.', 'error');
        header('Location: login.php');
        exit;
    }

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && (password_verify($pass, $user['password']) || sha1($pass) === $user['password'])) {
        if (sha1($pass) === $user['password']) {
            $newHash = password_hash($pass, PASSWORD_DEFAULT);
            $up = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $up->execute([$newHash, $user['id']]);
        }
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        flash('Berhasil login. Selamat datang, ' . $user['name'] . '!', 'success');
        header('Location: home.php');
        exit;
    } else {
        flash('Email atau password salah.', 'error');
        header('Location: login.php');
        exit;
    }
}

$page_title = 'Login';
?>
<body>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link rel="stylesheet" href="style.css">
  <?php include __DIR__ . '/components/header.php'; ?>

  <div class="container my-5">
    <?php include __DIR__ . '/components/alert.php'; ?>
    <div class="row justify-content-center">
      <div class="col-lg-10">
        <div class="card shadow-sm overflow-hidden">
          <div class="row g-0">
            <!-- LEFT: brand image + fake QR -->
            <div class="col-md-6 d-none d-md-flex align-items-center justify-content-center" style="background:#f8f9fa;">
              <div class="text-center p-4" style="max-width:340px;">
                <!-- Brand image -->
                <img src="image/logo-workmark.svg" alt="Belairé — Curated Luxury" class="img-fluid rounded mb-3" style="max-height:220px; object-fit:cover;">
                <p class="text-muted small mb-3">Curated luxury women's fashion — discover handpicked collections & exclusive previews.</p>

                <!-- Fake QR area -->
                <div id="qrArea" class="d-none" aria-hidden="true">
                </div>

                <div class="mt-3">
                  <button id="showQrBtn" type="button" class="btn btn-outline-secondary btn-sm">Show QR</button>
                  <a href="view_products.php" class="btn btn-link btn-sm">Browse</a>
                </div>
                <small class="form-text text-muted mt-2">Tip: gunakan QR untuk membuka halaman ini di perangkat lain.</small>
              </div>
            </div>

            <!-- RIGHT: login form -->
            <div class="col-md-6 p-4">
              <h4>Welcome back</h4>
              <p class="text-muted">Sign in to access your account and orders.</p>

              <form method="post" novalidate>
                <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                <div class="mb-3">
                  <label class="form-label">Email</label>
                  <input name="email" type="email" required class="form-control" placeholder="you@domain.com">
                </div>
                <div class="mb-3 position-relative">
                  <label class="form-label">Password</label>
                  <input id="pass" name="pass" type="password" required class="form-control">
                  <button type="button" class="btn btn-sm btn-outline-secondary position-absolute" style="right:10px;top:35px" onclick="togglePass()">Show</button>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <div><input type="checkbox" id="remember"> <label for="remember">Remember me</label></div>
                  <a href="#">Forgot password?</a>
                </div>
                <div class="d-grid">
                  <button name="submit" class="btn btn-primary btn-rounded">Sign in</button>
                </div>
                <div class="text-center mt-3">
                  <small>Don't have an account? <a href="register.php">Register</a></small>
                </div>
              </form>

              <hr>
              <div class="text-center">
                <small>Or sign in with</small>
                <div class="mt-2">
                  <button class="btn btn-outline-danger btn-sm me-1"><i class='bx bxl-google'></i> Google</button>
                  <button class="btn btn-outline-primary btn-sm"><i class='bx bxl-facebook'></i> Facebook</button>
                </div>
              </div>

            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php include __DIR__ . '/components/footer.php'; ?>

  <script>
    function togglePass(){
      const p = document.getElementById('pass');
      p.type = p.type === 'password' ? 'text' : 'password';
    }

    // looks like a QR code.
    document.addEventListener('DOMContentLoaded', function () {
      const btn = document.getElementById('showQrBtn');
      const qrArea = document.getElementById('qrArea');

      // fake QR SVG for UI/demo use only
      const fakeSvg = `
        <svg width="220" height="220" viewBox="0 0 220 220" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Demo QR code">
          <rect width="220" height="220" fill="#fff" rx="8" />
          <!-- corner finder squares -->
          <rect x="10" y="10" width="60" height="60" rx="4" fill="#111"/>
          <rect x="20" y="20" width="40" height="40" rx="2" fill="#fff"/>
          <rect x="30" y="30" width="20" height="20" rx="1" fill="#111"/>

          <rect x="150" y="10" width="60" height="60" rx="4" fill="#111"/>
          <rect x="160" y="20" width="40" height="40" rx="2" fill="#fff"/>
          <rect x="170" y="30" width="20" height="20" rx="1" fill="#111"/>

          <rect x="10" y="150" width="60" height="60" rx="4" fill="#111"/>
          <rect x="20" y="160" width="40" height="40" rx="2" fill="#fff"/>
          <rect x="30" y="170" width="20" height="20" rx="1" fill="#111"/>

          <!-- decorative pseudo-random blocks -->
          <rect x="90" y="30" width="12" height="12" fill="#111"/>
          <rect x="110" y="30" width="12" height="12" fill="#111"/>
          <rect x="130" y="50" width="12" height="12" fill="#111"/>
          <rect x="70" y="70" width="12" height="12" fill="#111"/>
          <rect x="100" y="90" width="12" height="12" fill="#111"/>
          <rect x="50" y="110" width="12" height="12" fill="#111"/>
          <rect x="140" y="110" width="12" height="12" fill="#111"/>
          <rect x="80" y="140" width="12" height="12" fill="#111"/>
          <rect x="120" y="170" width="12" height="12" fill="#111"/>

          <!-- small border -->
          <rect x="6" y="6" width="208" height="208" rx="8" fill="none" stroke="#eee" stroke-width="2"/>
        </svg>
      `;

      btn && btn.addEventListener('click', function () {
        if (qrArea.classList.contains('d-none')) {
          qrArea.innerHTML = fakeSvg;
          qrArea.classList.remove('d-none');
          btn.textContent = 'Hide QR';
        } else {
          qrArea.classList.add('d-none');
          btn.textContent = 'Show QR';
        }
      });
    });
  </script>
</body>
</html>