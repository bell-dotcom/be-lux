<?php
// collect shipping/payment and create orders
require_once __DIR__ . '/components/connection.php';
require_once __DIR__ . '/components/helpers.php';

if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

$user_id = $_SESSION['user_id'] ?? null;
$cart = $_SESSION['cart'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request token.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $number = trim($_POST['number'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $address_type = trim($_POST['address_type'] ?? 'Home');
        $method = trim($_POST['method'] ?? 'cod');
        $status = ($method === 'card') ? 'paid' : 'pending';
        $date = time();

        if ($name === '' || $number === '' || $email === '' || $address === '') {
            $error = 'Please complete the required fields.';
        } else {
            try {
                $conn->beginTransaction();
                $order_ids = [];
                foreach ($cart as $item) {
                    $stmt = $conn->prepare("INSERT INTO orders (user_id, name, number, email, address, address_type, method, product_id, price, qty, date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $user_id,
                        $name,
                        $number,
                        $email,
                        $address,
                        $address_type,
                        $method,
                        $item['product_id'],
                        $item['price'],
                        $item['qty'],
                        $date,
                        $status
                    ]);
                    $order_ids[] = $conn->lastInsertId();
                }
                $conn->commit();
                unset($_SESSION['cart']);
                flash('Order placed successfully.', 'success');
                header('Location: receipt.php?order_id=' . urlencode($order_ids[0]));
                exit;
            } catch (Exception $e) {
                $conn->rollBack();
                $error = 'Failed to place order. Please try again later.';
                error_log('Order error: ' . $e->getMessage());
            }
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Checkout — Belairé</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <?php include __DIR__ . '/components/header.php'; ?>
  <div class="container my-4">
    <h3>Checkout</h3>
    <?php include __DIR__ . '/components/alert.php'; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= esc($error) ?></div><?php endif; ?>

    <form method="post" class="row g-3">
      <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
      <div class="col-md-6">
        <label class="form-label">Full name</label>
        <input required name="name" class="form-control" value="<?= esc($_SESSION['user_name'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Phone</label>
        <input required name="number" class="form-control" value="">
      </div>
      <div class="col-md-6">
        <label class="form-label">Email</label>
        <input required name="email" type="email" class="form-control" value="<?= esc($_SESSION['user_email'] ?? '') ?>">
      </div>
      <div class="col-12">
        <label class="form-label">Address</label>
        <textarea name="address" class="form-control" rows="3" required></textarea>
      </div>
      <div class="col-md-6">
        <label class="form-label">Address type</label>
        <select name="address_type" class="form-select">
          <option>Home</option>
          <option>Office</option>
          <option>Other</option>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Payment method</label>
        <select name="method" class="form-select" required>
          <option value="cod">Cash on Delivery</option>
          <option value="card">Card Payment</option>
        </select>
        <div class="form-text">Payments are accepted.</div>
      </div>

      <div class="col-12">
        <h5>Order summary</h5>
        <ul class="list-group mb-3">
          <?php $total = 0; foreach ($cart as $item): $total += $item['price'] * $item['qty']; ?>
            <li class="list-group-item d-flex justify-content-between">
              <div>
                <strong><?= esc($item['name']) ?></strong><br>
                <small>qty <?= (int)$item['qty'] ?></small>
              </div>
              <div>Rp <?= number_format($item['price'] * $item['qty'],0,',','.') ?></div>
            </li>
          <?php endforeach; ?>
          <li class="list-group-item d-flex justify-content-between">
            <strong>Total</strong>
            <strong>Rp <?= number_format($total,0,',','.') ?></strong>
          </li>
        </ul>
      </div>

      <div class="col-12 d-flex justify-content-end">
        <button name="place_order" class="btn btn-success btn-rounded">Place Order</button>
      </div>
    </form>
  </div>

  <?php include __DIR__ . '/components/footer.php'; ?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>