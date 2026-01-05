<?php
require_once __DIR__ . '/components/connection.php';
require_once __DIR__ . '/components/helpers.php';

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf($token)) {
        flash('Invalid request (missing token).', 'error');
        header('Location: cart.php');
        exit;
    }

    if ($action === 'add' && isset($_POST['product_id'])) {
        $pid = (int)$_POST['product_id'];
        $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$pid]);
        $p = $stmt->fetch();
        if ($p) {
            $cart = $_SESSION['cart'];
            $found = false;
            foreach ($cart as &$item) {
                if ($item['product_id'] == $p['id']) {
                    $item['qty'] += 1;
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $cart[] = [
                    'product_id' => $p['id'],
                    'name' => $p['name'],
                    'price' => $p['price'],
                    'image' => $p['image'],
                    'qty' => 1
                ];
            }
            $_SESSION['cart'] = $cart;
        }
        header('Location: cart.php');
        exit;
    }

    if (isset($_POST['update_cart'])) {
        $quantities = $_POST['qty'] ?? [];
        foreach ($quantities as $idx => $q) {
            if (isset($_SESSION['cart'][$idx])) {
                $_SESSION['cart'][$idx]['qty'] = max(1, (int)$q);
            }
        }
        flash('Cart updated.', 'success');
        header('Location: cart.php');
        exit;
    }

    if (isset($_POST['remove'])) {
        $idx = (int)$_POST['index'];
        if (isset($_SESSION['cart'][$idx])) {
            array_splice($_SESSION['cart'], $idx, 1);
            flash('Item removed from cart.', 'info');
        }
        header('Location: cart.php');
        exit;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cart</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <?php include 'components/header.php'; ?>
  <div class="container my-4">
    <h3>Your Cart</h3>
    <?php include 'components/alert.php'; ?>
    <form method="post">
      <input type="hidden" name="update_cart" value="1">
      <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr>
              <th>Product</th><th>Price</th><th>Quantity</th><th>Subtotal</th><th></th>
            </tr>
          </thead>
          <tbody>
            <?php $total = 0; ?>
            <?php foreach ($_SESSION['cart'] as $i => $item): ?>
              <?php $sub = $item['price'] * $item['qty']; $total += $sub; ?>
              <tr>
                <td>
                  <div class="d-flex align-items-center">
                    <img src="<?= esc('uploads/' . $item['image']) ?>" alt="" style="height:60px;object-fit:cover" class="me-3">
                    <div>
                      <div><?= esc($item['name']) ?></div>
                      <div class="small text-muted">ID: <?= (int)$item['product_id'] ?></div>
                    </div>
                  </div>
                </td>
                <td>Rp <?= number_format($item['price'],0,',','.') ?></td>
                <td style="width:110px;">
                  <input type="number" name="qty[<?= (int)$i ?>]" value="<?= (int)$item['qty'] ?>" min="1" class="form-control">
                </td>
                <td>Rp <?= number_format($sub,0,',','.') ?></td>
                <td>
                  <form method="post" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                    <input type="hidden" name="index" value="<?= (int)$i ?>">
                    <button name="remove" class="btn btn-sm btn-outline-danger">Remove</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="d-flex justify-content-between align-items-center">
        <div>
          <button class="btn btn-outline-secondary" type="submit">Update cart</button>
          <a href="view_products.php" class="btn btn-link">Continue shopping</a>
        </div>
        <div>
          <h5>Total: Rp <?= number_format($total,0,',','.') ?></h5>
          <a href="checkout.php" class="btn btn-success btn-rounded">Checkout</a>
        </div>
      </div>
    </form>
  </div>

  <?php include 'components/footer.php'; ?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>