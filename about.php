<?php
require_once __DIR__ . '/components/connection.php';
require_once __DIR__ . '/components/helpers.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>About — Belairé</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <?php include 'components/header.php'; ?>

  <main class="container my-5">
    <section class="row align-items-center mb-5">
      <div class="col-md-6">
        <h1 class="display-5">About Belairé</h1>
        <p class="lead">Curated luxury women's fashion — iconic brands, mindful sourcing, and timeless pieces designed for modern lifestyles.</p>
        <p>We bring together bags, jewelry, and apparel from trusted designer houses and boutique brands. Our mission is to make refined pieces accessible with thoughtful service and attention to quality and sustainability.</p>
        <a href="view_products.php" class="btn btn-primary btn-rounded">Browse Products</a>
      </div>
      <div class="col-md-6">
        <img src="image/be.jpg" class="img-fluid rounded shadow-sm" alt="About Belairé">
      </div>
    </section>

    <section class="mb-5">
      <div class="row text-center">
        <div class="col-md-4">
          <h2 class="display-6 text-success">500+</h2>
          <p>Products curated</p>
        </div>
        <div class="col-md-4">
          <h2 class="display-6 text-success">20</h2>
          <p>Brands featured</p>
        </div>
        <div class="col-md-4">
          <h2 class="display-6 text-success">10k+</h2>
          <p>Happy customers</p>
        </div>
      </div>
    </section>

    <section class="mb-5">
      <h3 class="mb-3">Our Showroom</h3>
      <div class="row">
        <div class="col-md-6">
          <p>
            Kunjungi showroom kami untuk merasakan koleksi secara langsung—lihat tekstur bahan, pasang potongan pilihan, dan dapatkan saran styling dari tim kurator kami. Kami bekerja dengan sistem janji temu untuk memastikan pengalaman yang privat dan penuh perhatian; setiap kunjungan dirancang agar Anda dapat menjelajah dengan tenang dan menemukan pilihan yang selaras dengan selera dan kebutuhan.
          </p>
          <p>
            Layanan kami mencakup sesi styling privat, event presentasi koleksi terbatas, serta preview eksklusif bagi pelanggan setia. Jika Anda mencari rekomendasi untuk acara khusus atau ingin membangun capsule wardrobe yang tahan lama, tim Belairé siap membantu.
          </p>
          <ul>
            <li>Personal styling sessions</li>
            <li>Curated brand events</li>
            <li>Exclusive previews</li>
          </ul>
        </div>
        <div class="col-md-6">
          <img src="image/12.jpg" class="img-fluid rounded" alt="Showroom Belairé">
        </div>
      </div>
    </section>

    <section class="mb-5">
      <h3 class="mb-3">Testimonials</h3>
      <div id="testimonials" class="carousel slide" data-bs-ride="carousel">
        <div class="carousel-inner">
          <div class="carousel-item active">
            <div class="card p-4">
              <p>"Beautiful selection and great service — my go-to for statement bags!"</p>
              <small class="text-muted">— Anna, Los Angeles</small>
            </div>
          </div>
          <div class="carousel-item">
            <div class="card p-4">
              <p>"Fast delivery and the packaging feels luxurious."</p>
              <small class="text-muted">— Jenn, New York</small>
            </div>
          </div>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#testimonials" data-bs-slide="prev">
          <span class="carousel-control-prev-icon"></span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#testimonials" data-bs-slide="next">
          <span class="carousel-control-next-icon"></span>
        </button>
      </div>
    </section>

  </main>

  <?php include 'components/footer.php'; ?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>