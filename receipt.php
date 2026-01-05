<?php
require_once __DIR__ . '/components/connection.php';
require_once __DIR__ . '/components/helpers.php';

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if ($order_id <= 0) {
    flash('Order ID tidak valid.', 'error');
    header('Location: home.php');
    exit;
}

// fetch order
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();
if (!$order) {
    flash('Order tidak ditemukan.', 'error');
    header('Location: home.php');
    exit;
}

// require ownership (if user logged in)
if (!empty($_SESSION['user_id']) && $order['user_id'] != $_SESSION['user_id']) {
    flash('Anda tidak berhak melihat receipt ini.', 'error');
    header('Location: home.php');
    exit;
}

// fetch product data for display (safely)
$stmt2 = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt2->execute([(int)$order['product_id']]);
$product = $stmt2->fetch();

// helper: product image path (robust)
function receipt_product_img($img) {
    $c = [];
    if (empty($img)) return 'img/placeholder.jpg';
    if (strpos($img, '/') !== false) {
        $c[] = __DIR__ . '/' . $img;
        $c[] = __DIR__ . '/uploads/' . $img;
    } else {
        $c[] = __DIR__ . '/uploads/' . $img;
        $c[] = __DIR__ . '/uploads/products/' . $img;
        $c[] = __DIR__ . '/img/' . $img;
    }
    foreach ($c as $p) {
        if ($p && file_exists($p)) {
            $web = str_replace(__DIR__ . '/', '', $p);
            return str_replace(DIRECTORY_SEPARATOR, '/', $web);
        }
    }
    return 'img/placeholder.jpg';
}

// map status to bootstrap classes
$statusClass = 'secondary';
switch (strtolower($order['status'] ?? '')) {
    case 'paid': $statusClass = 'success'; break;
    case 'pending': $statusClass = 'warning'; break;
    case 'cancelled': case 'canceled': $statusClass = 'danger'; break;
    default: $statusClass = 'secondary';
}

// parse date
$timestamp = is_numeric($order['date']) ? (int)$order['date'] : strtotime($order['date']);
$formattedDate = $timestamp ? date('F j, Y H:i', $timestamp) : esc($order['date']);

// totals
$unitPrice = (float)$order['price'];
$qty = max(1, (int)$order['qty']);
$subtotal = $unitPrice * $qty;
$shipping = isset($order['shipping_cost']) ? (float)$order['shipping_cost'] : 0;
$discount = isset($order['discount']) ? (float)$order['discount'] : 0;
$total = max(0, $subtotal + $shipping - $discount);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Receipt #<?= esc($order_id) ?> — Belairé</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link rel="stylesheet" href="style.css">
  <style>
    :root{
      --gold: #b8892b;
      --bg: #f6f3ef;
      --muted: #6b6b6b;
      --panel: #fff;
    }

    body { background: var(--bg); font-family: "Inter", system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial; color:#222; margin:0; padding:0; }
    main.receipt-page { padding: 96px 16px 48px; min-height:100vh; }

    .receipt-wrap {
      max-width: 880px;
      margin: 0 auto;
      background: linear-gradient(180deg, rgba(255,255,255,0.98), rgba(255,255,255,0.99));
      border-radius: 14px;
      padding: 28px;
      box-shadow: 0 18px 40px rgba(0,0,0,0.06);
      border-top: 6px solid rgba(184,137,59,0.12);
      position: relative;
      overflow: visible;
    }

    .receipt-decor {
      position: absolute;
      right: 18px;
      top: -18px;
      width: 110px;
      height: 36px;
      background: linear-gradient(90deg, rgba(184,137,59,0.15), rgba(184,137,59,0.05));
      border-radius: 8px;
      display:flex; align-items:center; justify-content:center;
      color: var(--gold); font-weight:700;
      box-shadow: 0 6px 18px rgba(0,0,0,0.04);
    }

    .brand-block { display:flex; gap:14px; align-items:center; }
    .brand-logo {
      width:64px; height:64px; border-radius:10px; background:#111; color:#fff; display:flex;align-items:center;justify-content:center;
      font-weight:700; font-family: serif; font-size:22px;
      box-shadow: 0 8px 18px rgba(0,0,0,0.06);
    }
    .company-name { font-family: "Playfair Display", serif; font-size:1.15rem; font-weight:700; letter-spacing:.4px; }
    .company-sub { color:var(--muted); font-size:.95rem; margin-top:4px; }

    .meta { text-align:right; color:var(--muted); }
    .meta .order-no { font-weight:700; color:#111; }

    .section-title { font-weight:700; margin-top:18px; margin-bottom:8px; color:#111; font-size:.95rem; }

    /* Items table */
    .items-table { border-collapse: collapse; width:100%; }
    .items-table th, .items-table td { padding:14px 12px; border-bottom:1px solid #eee; }
    .items-table th { text-align:left; color: #444; font-weight:700; }
    .product-thumb { width:80px; height:80px; object-fit:cover; border-radius:10px; box-shadow:0 6px 18px rgba(0,0,0,0.04); }

    .summary-panel {
      background: linear-gradient(180deg, rgba(184,137,59,0.06), rgba(184,137,59,0.03));
      padding:14px;
      border-radius:10px;
      display:inline-block;
      min-width:210px;
    }
    .summary-total { font-weight:800; font-size:1.25rem; color:#111; }

    .footer-note { margin-top:18px; color:var(--muted); font-size:.95rem; }

    .side-actions { position: fixed; right:24px; top:100px; display:flex; flex-direction:column; gap:10px; z-index:1200; }
    .side-actions .btn { min-width:130px; }

    @media (max-width: 767px) {
      main.receipt-page { padding-top: 120px; }
      .receipt-wrap { padding:18px; margin:0 12px; }
      .meta { text-align:left; margin-top:12px; }
      .side-actions { position: static; flex-direction:row; justify-content:center; margin:16px 0; }
      .ornament { display:none; }
    }

    @media print {
      body { background:#fff; }
      main.receipt-page { padding:0; }
      .side-actions, .navbar, footer { display:none !important; }
      .receipt-wrap { box-shadow:none; border-radius:0; border-top:none; padding:0; margin:0; }
      .company-sub { display:block; }
      .items-table th, .items-table td { padding:8px 6px; }
      .summary-panel { border: none; background: transparent; }
    }
  </style>
</head>
<body>
  <?php include 'components/header.php'; ?>
  <main class="receipt-page">
    <div class="receipt-wrap">
      <div class="receipt-decor">Belairé</div>
      <div class="row align-items-start">
        <div class="col-md-8">
          <div class="brand-block">
            <div class="brand-logo">B</div>
            <div>
              <div class="company-name">Belairé</div>
              <div class="company-sub">123 Fashion St, Style City • contact@Belairé.shop</div>
            </div>
          </div>
        </div>
        <div class="col-md-4 meta">
          <div class="order-meta">
            <div class="order-no">Order #: <?= esc($order['id']) ?></div>
            <div class="text-muted">Date: <?= esc($formattedDate) ?></div>
            <div style="margin-top:10px;"><span class="badge bg-<?= esc($statusClass) ?>"><?= esc(ucfirst($order['status'])) ?></span></div>
          </div>
        </div>
      </div>

      <hr style="border:none;border-top:1px solid #eee;margin:18px 0;">

      <div class="row">
        <div class="col-md-6">
          <div class="section-title">Customer</div>
          <div><?= esc($order['name']) ?></div>
          <div class="text-muted small"><?= esc($order['email']) ?> • <?= esc($order['number']) ?></div>
          <div class="section-title">Shipping Address</div>
          <div><?= nl2br(esc($order['address'])) ?></div>
          <div class="text-muted small"><?= esc($order['address_type']) ?></div>
        </div>

        <div class="col-md-6 text-md-end">
          <div class="section-title">Summary</div>
          <div style="display:flex;flex-direction:column;align-items:flex-end;gap:8px;">
            <div class="text-muted">Items: <strong><?= (int)$order['qty'] ?></strong></div>
            <div class="text-muted">Payment: <strong><?= esc(ucfirst($order['method'])) ?></strong></div>
            <div class="summary-panel">
              <div class="text-muted small">Total</div>
              <div class="summary-total">Rp <?= number_format($total,0,',','.') ?></div>
            </div>
          </div>
        </div>
      </div>

      <div class="section-title mt-4">Items</div>
      <div class="table-responsive">
        <table class="items-table table">
          <thead>
            <tr>
              <th>Product</th>
              <th class="text-end">Price</th>
              <th class="text-center">Qty</th>
              <th class="text-end">Subtotal</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-3">
                  <img src="<?= esc(receipt_product_img($product['image'] ?? '')) ?>" alt="<?= esc($product['name'] ?? 'Product') ?>" class="product-thumb">
                  <div>
                    <div style="font-weight:700;"><?= esc($product['name'] ?? ($order['name'] ?? 'Product')) ?></div>
                    <div class="text-muted small"><?= esc($product['brand'] ?? ($order['brand'] ?? '')) ?></div>
                  </div>
                </div>
              </td>
              <td class="text-end">Rp <?= number_format($unitPrice,0,',','.') ?></td>
              <td class="text-center"><?= (int)$qty ?></td>
              <td class="text-end">Rp <?= number_format($subtotal,0,',','.') ?></td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="row align-items-center mt-3">
        <div class="col-md-8 footer-note">
          Thank you for shopping with Belairé — we hope your piece brings timeless joy. For questions, contact support@belaire.example
        </div>
        <div class="col-md-4 text-md-end">
          <div style="font-weight:700">Invoice total: Rp <?= number_format($total,0,',','.') ?></div>
        </div>
      </div>
      <div class="ornament" aria-hidden="true"></div>
    </div>
  </main>

  <!-- side actions -->
  <div class="side-actions d-none d-md-flex">
    <button class="btn btn-primary" onclick="window.print()">Print Receipt</button>
    <a href="home.php" class="btn btn-outline-secondary">Back</a>
  </div>

  <?php include 'components/footer.php'; ?>
</body>
</html>