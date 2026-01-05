<?php
// Logout handled by /logout.php
require_once __DIR__ . '/helpers.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$user_name = $_SESSION['user_name'] ?? null;
$user_email = $_SESSION['user_email'] ?? null;

// cart count from session
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

// wishlist count: if user logged in, try fetch count from DB; else use session
$wish_count = 0;
if (!empty($_SESSION['user_id'])) {
    if (isset($conn)) {
        try {
            $stmt = $conn->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $wish_count = (int)$stmt->fetchColumn();
        } catch (Exception $e) {
            error_log('Wishlist count error: ' . $e->getMessage());
        }
    }
} else {
    $wish_count = isset($_SESSION['wishlist']) ? count($_SESSION['wishlist']) : 0;
}

$ASSET_ICON = 'image/logo-monogram.svg';
?>
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm fixed-top">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center" href="home.php">
      <img src="<?= esc($ASSET_ICON) ?>" alt="logo" style="height:40px;">
      <span class="ms-2 fw-bold">Belairé</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="home.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="view_products.php">Products</a></li>
        <li class="nav-item"><a class="nav-link" href="orders.php">Orders</a></li>
        <li class="nav-item"><a class="nav-link" href="about.php">About</a></li>
        <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
        <li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
      </ul>

      <div class="d-flex align-items-center">
        <a href="wishlist.php" class="btn btn-outline-secondary me-2 position-relative">
          <i class='bx bxs-heart'></i>
          <span class="badge bg-danger" id="wish-count"><?= esc($wish_count) ?></span>
        </a>
        <a href="cart.php" class="btn btn-outline-success me-3 position-relative">
          <i class='bx bxs-cart'></i>
          <span class="badge bg-danger" id="cart-count"><?= esc($cart_count) ?></span>
        </a>

        <?php if ($user_name): ?>
          <div class="dropdown">
            <button class="btn btn-light dropdown-toggle" type="button" id="userMenu" data-bs-toggle="dropdown">
              <i class="bx bxs-user"></i> <?= esc($user_name) ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
              <li class="dropdown-item-text"><strong><?= esc($user_name) ?></strong><br><small><?= esc($user_email) ?></small></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="orders.php">My Orders</a></li>
              <li>
                <form method="post" action="logout.php" class="m-0">
                  <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                  <button name="logout" class="dropdown-item">Log out</button>
                </form>
              </li>
            </ul>
          </div>
        <?php else: ?>
          <a href="login.php" class="btn btn-primary me-2">Login</a>
          <a href="register.php" class="btn btn-outline-primary">Register</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>