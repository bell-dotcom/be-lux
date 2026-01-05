<?php
// marketplace style product grid with wishlist + add to cart
require_once __DIR__ . '/components/connection.php';
require_once __DIR__ . '/components/helpers.php';

if (!function_exists('product_image_src')) {
    function product_image_src($img) {
        $path = 'uploads/' . ($img ?: '');
        if ($img && file_exists(__DIR__ . '/' . $path)) return $path;
        return 'img/placeholder.jpg';
    }
}

$brandFilter = trim($_GET['brand'] ?? '');
$search = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 24;
$offset = ($page - 1) * $perPage;

// Build query with params
$where = " WHERE 1=1 ";
$params = [];
if ($brandFilter !== '') { $where .= " AND brand = ? "; $params[] = $brandFilter; }
if ($search !== '')    { $where .= " AND name LIKE ? "; $params[] = '%' . $search . '%'; }

// count total
$countSql = "SELECT COUNT(*) FROM products" . $where;
$countStmt = $conn->prepare($countSql);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pages = max(1, ceil($total / $perPage));

// fetch products with limit
$sql = "SELECT * FROM products" . $where . " ORDER BY id DESC LIMIT ? OFFSET ?";
$params_with_limit = array_merge($params, [$perPage, $offset]);
$stmt = $conn->prepare($sql);
$stmt->execute($params_with_limit);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// fetch brands for sidebar
$bstmt = $conn->prepare("SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL AND brand <> '' ORDER BY brand");
$bstmt->execute();
$brands = $bstmt->fetchAll(PDO::FETCH_COLUMN);

// prepare wishlist set (for logged in users read from DB, else session)
$wishlistIds = [];
$user_id = $_SESSION['user_id'] ?? null;
if ($user_id) {
    try {
        $wstmt = $conn->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
        $wstmt->execute([$user_id]);
        $wishlistIds = $wstmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        $wishlistIds = [];
    }
} else {
    $wishlistIds = $_SESSION['wishlist'] ?? [];
}
$wishlistMap = array_flip(array_map('intval', $wishlistIds));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Products — Belairé</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link rel="stylesheet" href="style.css">
  <style>
    .product-box { border-radius:8px; overflow:hidden; transition: box-shadow .12s ease; }
    .product-box:hover { box-shadow: 0 8px 24px rgba(0,0,0,0.08); }
    .product-image { height:220px; object-fit:cover; width:100%; display:block; }
    .price-old { text-decoration: line-through; color:#888; font-size:.9rem; }
    .price-new { color:#0d6efd; font-weight:700; }
    .badge-discount { position:absolute; top:10px; left:10px; background:#dc3545; color:#fff; padding:.25rem .5rem; border-radius:6px; font-size:.85rem; }
  </style>
</head>
<body>
  <?php include 'components/header.php'; ?>
  <main class="container my-4">
    <div class="row mb-3 align-items-center">
      <div class="col-md-6">
        <h4 class="mb-0">Marketplace</h4>
        <small class="text-muted">Discover curated pieces from our collection</small>
      </div>
      <div class="col-md-6 text-md-end">
        <form class="d-flex justify-content-md-end" method="get" action="view_products.php" style="gap:.5rem;align-items:center;">
          <select name="brand" class="form-select form-select-sm" style="width:180px;">
            <option value="">All brands</option>
            <?php foreach ($brands as $b): ?>
              <option value="<?= esc($b) ?>" <?= $brandFilter === $b ? 'selected' : '' ?>><?= esc($b) ?></option>
            <?php endforeach; ?>
          </select>
          <input name="q" class="form-control form-control-sm" placeholder="Type to search (e.g. Gucci)" value="<?= esc($search) ?>" style="width:260px;">
          <button class="btn btn-sm btn-primary">Search</button>
        </form>
      </div>
    </div>

    <?php if (empty($products)): ?>
      <div class="alert alert-info">No products found. Try a different keyword or brand.</div>
    <?php else: ?>
      <div class="row g-3">
        <?php foreach ($products as $p): 
          $pid = (int)$p['id'];
          $img = product_image_src($p['image']);
          $price = (float)$p['price'];
          $discountPercent = isset($p['discount']) && is_numeric($p['discount']) ? (float)$p['discount'] : 0;
          $hasDiscount = $discountPercent > 0;
          $priceAfter = $hasDiscount ? round($price * (1 - $discountPercent/100)) : $price;
          $inWishlist = isset($wishlistMap[$pid]);
        ?>
          <div class="col-6 col-md-4 col-lg-3">
            <div class="card product-box h-100">
              <div class="position-relative">
                <?php if ($hasDiscount): ?>
                  <div class="badge-discount">-<?= (int)$discountPercent ?>%</div>
                <?php endif; ?>
                <img src="<?= esc($img) ?>" alt="<?= esc($p['name']) ?>" class="product-image" loading="lazy">
              </div>

              <div class="card-body d-flex flex-column">
                <div class="small text-muted mb-1"><?= esc($p['brand'] ?? '') ?></div>
                <h6 class="card-title mb-1" style="font-size:.95rem;"><?= esc($p['name']) ?></h6>
                <div class="mb-3">
                  <?php if ($hasDiscount): ?>
                    <div class="d-flex gap-2 align-items-center">
                      <div class="price-new">Rp <?= number_format($priceAfter,0,',','.') ?></div>
                      <div class="price-old"><?= number_format($price,0,',','.') ?></div>
                    </div>
                  <?php else: ?>
                    <div class="price-new">Rp <?= number_format($price,0,',','.') ?></div>
                  <?php endif; ?>
                </div>

                <div class="mt-auto d-flex gap-2">
                  <!-- Wishlist (Like) -->
                  <form method="post" action="wishlist.php" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                    <input type="hidden" name="product_id" value="<?= $pid ?>">
                    <?php if ($inWishlist): ?>
                      <input type="hidden" name="action" value="remove">
                      <button class="btn btn-sm btn-outline-danger" title="Remove from wishlist" type="submit">
                        <i class="bx bx-heart"></i> Wishlisted
                      </button>
                    <?php else: ?>
                      <input type="hidden" name="action" value="add">
                      <button class="btn btn-sm btn-outline-secondary" title="Add to wishlist" type="submit">
                        <i class="bx bx-heart"></i> Wishlist
                      </button>
                    <?php endif; ?>
                  </form>

                  <!-- Add to cart / Checkout -->
                  <form method="post" action="cart.php" class="d-inline ms-auto">
                    <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= $pid ?>">
                    <button class="btn btn-sm btn-success" type="submit">Add to Bag</button>
                  </form>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Pagination -->
      <?php if ($pages > 1): ?>
        <nav class="mt-4">
          <ul class="pagination justify-content-center">
            <?php for ($i=1; $i <= $pages; $i++): ?>
              <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page'=>$i])) ?>"><?= $i ?></a>
              </li>
            <?php endfor; ?>
          </ul>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </main>
  <?php include 'components/footer.php'; ?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://unpkg.com/boxicons@2.1.4/dist/boxicons.js"></script>
  <script src="script.js"></script>
  <?php include 'components/alert.php'; ?>
</body>
</html>