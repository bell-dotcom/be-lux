<?php
// order history (grouped by checkout date)
require_once __DIR__ . '/components/connection.php';
require_once __DIR__ . '/components/helpers.php';

if (empty($_SESSION['user_id'])) {
    flash('Silakan login untuk melihat pesanan Anda.', 'info');
    header('Location: login.php');
    exit;
}
$user_id = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("SELECT DISTINCT date FROM orders WHERE user_id = ? ORDER BY date DESC");
$stmt->execute([$user_id]);
$dates = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>My Orders — Belairé</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <?php include __DIR__ . '/components/header.php'; ?>

  <main class="container my-5">
    <h3 class="mb-4">My Orders</h3>
    <?php include __DIR__ . '/components/alert.php'; ?>

    <?php if (empty($dates)): ?>
      <div class="alert alert-info">You don't have any orders yet. <a href="view_products.php">Start shopping</a>.</div>
    <?php endif; ?>

    <?php foreach ($dates as $d):
        $stmt2 = $conn->prepare("SELECT o.*, p.name AS product_name, p.image AS product_image FROM orders o LEFT JOIN products p ON o.product_id = p.id WHERE o.user_id = ? AND o.date = ? ORDER BY o.id");
        $stmt2->execute([$user_id, $d]);
        $items = $stmt2->fetchAll(PDO::FETCH_ASSOC);
        if (empty($items)) continue;
        $total = 0; foreach ($items as $it) $total += $it['price'] * $it['qty'];
        $first = $items[0];
    ?>
      <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
          <div>
            <strong>Order</strong> <span class="text-muted">#<?= esc($first['id']) ?></span>
            <div class="small text-muted">Date: <?= esc(date('Y-m-d H:i', $d)) ?></div>
          </div>
          <div class="text-end">
            <span class="badge bg-<?= $first['status'] === 'paid' ? 'success' : 'warning' ?>"><?= esc($first['status']) ?></span>
            <a href="receipt.php?order_id=<?= (int)$first['id'] ?>" class="btn btn-sm btn-outline-secondary ms-2">View receipt</a>
          </div>
        </div>
        <div class="card-body">
          <?php foreach ($items as $it): ?>
            <div class="d-flex align-items-center gap-3 mb-3">
              <img src="<?= esc('uploads/' . ($it['product_image'] ?? '')) ?>" alt="<?= esc($it['product_name'] ?? '') ?>" style="width:80px;height:80px;object-fit:cover;border-radius:6px;">
              <div class="flex-grow-1">
                <h6 class="mb-0"><?= esc($it['product_name'] ?? 'Product') ?></h6>
                <div class="small text-muted">Brand: <?= esc($it['brand'] ?? '-') ?> · Qty: <?= (int)$it['qty'] ?></div>
              </div>
              <div class="text-end">
                <div>Rp <?= number_format($it['price'] * $it['qty'],0,',','.') ?></div>
                <div class="small text-muted">Unit: Rp <?= number_format($it['price'],0,',','.') ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center">
          <div><small class="text-muted">Payment: <?= esc($first['method']) ?></small></div>
          <div><strong>Total: Rp <?= number_format($total,0,',','.') ?></strong></div>
        </div>
      </div>
    <?php endforeach; ?>

  </main>

  <?php include __DIR__ . '/components/footer.php'; ?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>