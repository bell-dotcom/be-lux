<?php
// user registration (CSRF + validation)
require_once __DIR__ . '/components/connection.php';
require_once __DIR__ . '/components/helpers.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: home.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        flash('Invalid request token.', 'error');
        header('Location: register.php');
        exit;
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['pass'] ?? '';
    $cpass = $_POST['cpass'] ?? '';

    $errors = [];
    if ($pass !== $cpass) $errors[] = 'Password dan konfirmasi tidak cocok';
    if (strlen($pass) < 6) $errors[] = 'Password minimal 6 karakter';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email tidak valid';

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $errors[] = 'Email sudah terdaftar';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $ins = $conn->prepare("INSERT INTO users (name, email, password, user_type) VALUES (?, ?, ?, ?)");
            $ins->execute([$name, $email, $hash, 'user']);
            $_SESSION['user_id'] = (int)$conn->lastInsertId();
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            flash('Akun berhasil dibuat. Selamat datang, ' . $name . '!', 'success');
            header('Location: home.php');
            exit;
        }
    }

    foreach ($errors as $e) flash($e, 'error');
    header('Location: register.php');
    exit;
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Register — Belairé</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <?php include __DIR__ . '/components/header.php'; ?>
  <div class="container my-5">
    <?php include __DIR__ . '/components/alert.php'; ?>
    <div class="row justify-content-center">
      <div class="col-md-8">
        <div class="card shadow-sm p-4">
          <h4>Create account</h4>
          <p class="text-muted">Start your shopping journey with Belairé.</p>

          <form method="post">
            <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
            <div class="mb-3">
              <label class="form-label">Full name</label>
              <input name="name" required class="form-control" value="<?= esc($_POST['name'] ?? '') ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Email</label>
              <input name="email" type="email" required class="form-control" value="<?= esc($_POST['email'] ?? '') ?>">
            </div>
            <div class="mb-3 row">
              <div class="col">
                <label class="form-label">Password</label>
                <input id="pass" name="pass" type="password" required class="form-control">
              </div>
              <div class="col">
                <label class="form-label">Confirm Password</label>
                <input name="cpass" type="password" required class="form-control">
              </div>
            </div>
            <div class="mb-3">
              <small class="text-muted">By creating an account you agree to our Terms & Privacy.</small>
            </div>
            <div class="d-grid">
              <button name="submit" class="btn btn-primary btn-rounded">Create account</button>
            </div>
            <div class="text-center mt-3">
              <small>Already have an account? <a href="login.php">Sign in</a></small>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</body>
</html>