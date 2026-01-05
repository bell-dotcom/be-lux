<?php
// simplified admin product create (with CSRF & basic validation)
require_once __DIR__ . '/components/connection.php';
require_once __DIR__ . '/components/helpers.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request token.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $brand = trim($_POST['brand'] ?? '');
        $price = (int)($_POST['price'] ?? 0);
        $detail = trim($_POST['product_detail'] ?? '');
        $imagePath = '';

        // handle upload
        if (!empty($_FILES['image']['name'])) {
            $up = $_FILES['image'];
            $ext = strtolower(pathinfo($up['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','webp','gif'];
            if (!in_array($ext, $allowed)) {
                $errors[] = 'Unsupported image type.';
            } else {
                $targetDir = __DIR__ . '/uploads/';
                if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
                $fname = uniqid('p_') . '.' . $ext;
                if (move_uploaded_file($up['tmp_name'], $targetDir . $fname)) {
                    $imagePath = $fname;
                } else {
                    $errors[] = 'Failed to save uploaded file.';
                }
            }
        } else {
            $imagePath = trim($_POST['image_path'] ?? '');
        }

        if ($name === '') $errors[] = 'Name is required.';
        if ($price <= 0) $errors[] = 'Price must be greater than zero.';

        if (empty($errors)) {
            // ensure brand exists (create if not)
            $brand_id = null;
            if ($brand !== '') {
                $bst = $conn->prepare("SELECT id FROM brands WHERE name = ? LIMIT 1");
                $bst->execute([$brand]);
                $b = $bst->fetch();
                if ($b) {
                    $brand_id = (int)$b['id'];
                } else {
                    $slug = strtolower(preg_replace('/[^a-z0-9]+/i','_', $brand));
                    $insb = $conn->prepare("INSERT INTO brands (name, slug) VALUES (?, ?)");
                    $insb->execute([$brand, $slug]);
                    $brand_id = (int)$conn->lastInsertId();
                }
            }

            // dynamic insert (try created_at if available)
            $dbName = $conn->query('select database()')->fetchColumn();
            $colStmt = $conn->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'products' AND COLUMN_NAME = 'created_at'");
            $colStmt->execute([$dbName]);
            $hasCreatedAt = (bool)$colStmt->fetchColumn();

            $cols = ['name','price','image','product_detail','brand','brand_id'];
            $vals = [$name, $price, $imagePath, $detail, $brand, $brand_id];
            if ($hasCreatedAt) {
                $cols[] = 'created_at';
                $vals[] = date('Y-m-d H:i:s');
            }
            $placeholders = implode(',', array_fill(0, count($cols), '?'));
            $sql = "INSERT INTO products (" . implode(',', $cols) . ") VALUES ($placeholders)";
            $ins = $conn->prepare($sql);
            $ins->execute($vals);

            $success = 'Product saved successfully.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Add product — Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <?php include __DIR__ . '/components/header.php'; ?>

  <main class="container my-4">
    <h3>Add product</h3>
    <?php include __DIR__ . '/components/alert.php'; ?>

    <?php if ($errors): foreach ($errors as $e): ?>
      <div class="alert alert-danger"><?= esc($e) ?></div>
    <?php endforeach; endif; ?>
    <?php if ($success): ?>
      <div class="alert alert-success"><?= esc($success) ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="mt-3">
      <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
      <div class="mb-3">
        <label class="form-label">Name</label>
        <input name="name" class="form-control" value="<?= esc($_POST['name'] ?? '') ?>" required>
      </div>

      <div class="mb-3">
        <label class="form-label">Brand</label>
        <input name="brand" class="form-control" value="<?= esc($_POST['brand'] ?? '') ?>">
      </div>

      <div class="mb-3">
        <label class="form-label">Price (Rp)</label>
        <input name="price" type="number" class="form-control" value="<?= esc($_POST['price'] ?? '') ?>" required>
      </div>

      <div class="mb-3">
        <label class="form-label">Image (upload) or provide path</label>
        <input name="image" type="file" class="form-control mb-2" accept="image/*">
        <input name="image_path" type="text" class="form-control" placeholder="uploads/brands/xxx.jpg" value="<?= esc($_POST['image_path'] ?? '') ?>">
        <div class="form-text">If you upload, file saved to uploads/. Otherwise provide relative path.</div>
      </div>

      <div class="mb-3">
        <label class="form-label">Detail</label>
        <textarea name="product_detail" class="form-control" rows="4"><?= esc($_POST['product_detail'] ?? '') ?></textarea>
      </div>

      <div>
        <button class="btn btn-primary">Save product</button>
        <a href="view_products.php" class="btn btn-secondary">Back to products</a>
      </div>
    </form>
  </main>

  <?php include __DIR__ . '/components/footer.php'; ?>
</body>
</html>