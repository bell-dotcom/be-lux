<?php
// product_detail.php - product single view with add to cart
require_once __DIR__ . '/components/connection.php';
require_once __DIR__ . '/components/helpers.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header('Location: view_products.php'); exit; }

$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$product) { header('Location: view_products.php'); exit; }

$rel = [];
if (!empty($product['brand'])) {
    $rstmt = $conn->prepare("SELECT id, name, price, image FROM products WHERE brand = ? AND id <> ? LIMIT 4");
    $rstmt->execute([$product['brand'], $product['id']]);
    $rel = $rstmt->fetchAll(PDO::FETCH_ASSOC);
}

function product_image_src($img) {
    $path = 'uploads/' . ($img ?: '');
    if ($img && file_exists(__DIR__ . '/' . $path)) return $path;
    return 'img/placeholder.jpg';
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= esc($product['name']) ?> — Belairé</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <?php include __DIR__ . '/components/header.php'; ?>
  <div class="container my-4">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="home.php">Home</a></li>
        <li class="breadcrumb-item"><a href="view_products.php">Products</a></li>
        <?php if (!empty($product['brand'])): ?><li class="breadcrumb-item"><a href="view_products.php?brand=<?= urlencode($product['brand']) ?>"><?= esc($product['brand']) ?></a></li><?php endif; ?>
        <li class="breadcrumb-item active" aria-current="page"><?= esc($product['name']) ?></li>
      </ol>
    </nav>

    <div class="row g-4">
      <div class="col-md-6">
        <img src="<?= esc(product_image_src($product['image'])) ?>" class="img-fluid rounded shadow-sm" alt="<?= esc($product['name']) ?>">
      </div>
      <div class="col-md-6">
        <h2><?= esc($product['name']) ?></h2>
        <p class="text-muted">Brand: <?= esc($product['brand'] ?? '-') ?></p>
        <h4 class="text-primary">Rp <?= number_format($product['price'],0,',','.') ?></h4>
        <p><?= nl2br(esc($product['product_detail'])) ?></p>

        <form method="post" action="cart.php" class="mt-3">
          <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
          <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
          <input type="hidden" name="action" value="add">
          <div class="mb-3 d-flex align-items-center gap-2">
            <label class="me-2">Qty</label>
            <input type="number" name="qty" value="1" min="1" class="form-control w-25">
          </div>
          <button class="btn btn-success btn-rounded">Add to cart</button>
          <a href="view_products.php" class="btn btn-outline-secondary">Back</a>
        </form>
      </div>
    </div>

    <?php if (!empty($rel)): ?>
      <section class="mt-5">
        <h5>More from <?= esc($product['brand']) ?></h5>
        <div class="row g-3">
          <?php foreach ($rel as $r): ?>
            <div class="col-6 col-md-3">
              <div class="card h-100">
                <img src="<?= esc('uploads/' . $r['image']) ?>" class="card-img-top" style="height:150px;object-fit:cover" alt="<?= esc($r['name']) ?>">
                <div class="card-body p-2">
                  <div class="small"><?= esc($r['name']) ?></div>
                  <div class="text-muted small">Rp <?= number_format($r['price'],0,',','.') ?></div>
                  <a href="product_detail.php?id=<?= (int)$r['id'] ?>" class="stretched-link"></a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

  </div>

  <?php include __DIR__ . '/components/footer.php'; ?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>