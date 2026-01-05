<?php
require_once __DIR__ . '/components/connection.php';
require_once __DIR__ . '/components/helpers.php';

$success = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request token.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if ($name === '') $errors[] = 'Name is required';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required';
        if ($message === '') $errors[] = 'Message is required';

        if (empty($errors)) {
            $stmt = $conn->prepare("INSERT INTO contacts (name, email, phone, message, created_at) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $email, $phone, $message, date('Y-m-d H:i:s')]);
            $success = 'Terima kasih — pesan Anda telah kami terima. Kami akan menghubungi Anda segera.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Contact — Belairé</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <?php include __DIR__ . '/components/header.php'; ?>
  <div class="container my-5">
    <?php include __DIR__ . '/components/alert.php'; ?>
    <div class="row g-4">
      <div class="col-md-6">
        <h2>Contact Us</h2>
        <p>Questions about orders, sizing, or availability? Send us a message.</p>

        <?php if ($success): ?>
          <div class="alert alert-success"><?= esc($success) ?></div>
        <?php endif; ?>
        <?php if ($errors): foreach ($errors as $e): ?>
          <div class="alert alert-danger"><?= esc($e) ?></div>
        <?php endforeach; endif; ?>

        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
          <div class="mb-3">
            <label class="form-label">Your name</label>
            <input name="name" class="form-control" value="<?= esc($_POST['name'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input name="email" type="email" class="form-control" value="<?= esc($_POST['email'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Phone</label>
            <input name="phone" class="form-control" value="<?= esc($_POST['phone'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Message</label>
            <textarea name="message" rows="6" class="form-control"><?= esc($_POST['message'] ?? '') ?></textarea>
          </div>
          <button name="send_message" class="btn btn-primary btn-rounded">Send Message</button>
        </form>
      </div>

      <div class="col-md-6">
        <h4>Contact Details</h4>
        <p><strong>Address:</strong> 123 Fashion St, Style City</p>
        <p><strong>Email:</strong> <a href="mailto:contact@belaire.example">contact@Belairé.shop</a></p>
        <p><strong>Phone:</strong> +62 812-3456-7890</p>

        <h5 class="mt-4">Opening Hours</h5>
        <ul>
          <li>Mon-Fri: 09:00 — 18:00</li>
          <li>Sat: 10:00 — 16:00</li>
          <li>Sun: Closed</li>
        </ul>

        <div class="mt-4">
          <iframe class="w-100 rounded" style="height:250px;border:0" src="https://maps.google.com/maps?q=Jakarta&t=&z=11&ie=UTF8&iwloc=&output=embed"></iframe>
        </div>
      </div>
    </div>
  </div>

  <?php include __DIR__ . '/components/footer.php'; ?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>