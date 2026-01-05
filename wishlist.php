<?php
// add/remove and view wishlist (CSRF-protected)
require_once __DIR__ . '/components/connection.php';
require_once __DIR__ . '/components/helpers.php';

$user_id = $_SESSION['user_id'] ?? null;

function fetch_products_by_ids($conn, $ids) {
    if (empty($ids)) return [];
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $map = [];
    foreach ($rows as $r) $map[$r['id']] = $r;
    $ordered = [];
    foreach ($ids as $id) if (isset($map[$id])) $ordered[] = $map[$id];
    return $ordered;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        flash('Invalid request token.', 'error');
        header('Location: wishlist.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    $pid = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

    if ($action === 'add' && $pid) {
        if ($user_id) {
            $chk = $conn->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
            $chk->execute([$user_id, $pid]);
            if ($chk->rowCount() === 0) {
                $pstmt = $conn->prepare("SELECT price FROM products WHERE id = ?");
                $pstmt->execute([$pid]);
                $p = $pstmt->fetch();
                $price = $p ? (int)$p['price'] : 0;
                $ins = $conn->prepare("INSERT INTO wishlist (user_id, product_id, price) VALUES (?, ?, ?)");
                $ins->execute([$user_id, $pid, $price]);
            }
        } else {
            if (!isset($_SESSION['wishlist'])) $_SESSION['wishlist'] = [];
            if (!in_array($pid, $_SESSION['wishlist'])) $_SESSION['wishlist'][] = $pid;
        }
    }

    if ($action === 'remove' && $pid) {
        if ($user_id) {
            $del = $conn->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
            $del->execute([$user_id, $pid]);
        } else {
            if (isset($_SESSION['wishlist'])) $_SESSION['wishlist'] = array_values(array_filter($_SESSION['wishlist'], fn($x) => $x != $pid));
        }
    }

    if ($action === 'move_to_cart' && $pid) {
        $pstmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
        $pstmt->execute([$pid]);
        $product = $pstmt->fetch(PDO::FETCH_ASSOC);
        if ($product) {
            if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
            $found = false;
            foreach ($_SESSION['cart'] as &$item) {
                if ($item['product_id'] == $product['id']) { $item['qty'] += 1; $found = true; break; }
            }
            if (!$found) {
                $_SESSION['cart'][] = ['product_id'=>$product['id'],'name'=>$product['name'],'price'=>$product['price'],'image'=>$product['image'],'qty'=>1];
            }
            if ($user_id) {
                $del = $conn->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
                $del->execute([$user_id, $pid]);
            } else {
                if (isset($_SESSION['wishlist'])) $_SESSION['wishlist'] = array_values(array_filter($_SESSION['wishlist'], fn($x)=> $x != $pid));
            }
        }
    }

    header('Location: wishlist.php');
    exit;
}

$wishlist_products = [];
$wish_count = 0;
if ($user_id) {
    $wstmt = $conn->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
    $wstmt->execute([$user_id]);
    $pids = $wstmt->fetchAll(PDO::FETCH_COLUMN);
    $wish_count = count($pids);
    if (!empty($pids)) $wishlist_products = fetch_products_by_ids($conn, $pids);
} else {
    $pids = $_SESSION['wishlist'] ?? [];
    $wish_count = count($pids);
    if (!empty($pids)) $wishlist_products = fetch_products_by_ids($conn, $pids);
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Wishlist — Belairé</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <?php include __DIR__ . '/components/header.php'; ?>
  <main class="container my-5">
    <?php include __DIR__ . '/components/alert.php'; ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h3>Your Wishlist</h3>
      <div><small class="text-muted"><?= (int)$wish_count ?> item<?= $wish_count !== 1 ? 's' : '' ?></small></div>
    </div>
    <?php if (empty($wishlist_products)): ?>
      <div class="alert alert-info">
        Your wishlist is empty. <a href="view_products.php" class="link-primary">Browse products</a>.
      </div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($wishlist_products as $p): ?>
          <div class="col-12 col-md-6 col-lg-4">
            <div class="card h-100">
              <img src="<?= esc('uploads/' . $p['image']) ?>" class="card-img-top" alt="<?= esc($p['name']) ?>" style="height:220px;object-fit:cover">
              <div class="card-body d-flex flex-column">
                <h5 class="card-title"><?= esc($p['name']) ?></h5>
                <p class="text-muted mb-2">Rp <?= number_format($p['price'],0,',','.') ?></p>
                <div class="mt-auto d-flex gap-2">
                  <a href="product_detail.php?id=<?= (int)$p['id'] ?>" class="btn btn-outline-primary btn-sm">View</a>

                  <form method="post" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                    <input type="hidden" name="action" value="move_to_cart">
                    <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                    <button type="submit" class="btn btn-success btn-sm">Move to cart</button>
                  </form>

                  <form method="post" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Remove this item from wishlist?')">Remove</button>
                  </form>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>
  <?php include __DIR__ . '/components/footer.php'; ?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>