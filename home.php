<?php
require_once __DIR__ . '/components/connection.php';
require_once __DIR__ . '/components/helpers.php';

if (!function_exists('product_image_src')) {
    function product_image_src($img) {
        $candidates = [];
        if (strpos($img, '/') !== false) {
            $candidates[] = __DIR__ . '/uploads/' . $img;
            $candidates[] = __DIR__ . '/' . $img;
        } else {
            $candidates[] = __DIR__ . '/uploads/' . $img;
            $candidates[] = __DIR__ . '/uploads/products/' . $img;
            $candidates[] = __DIR__ . '/img/' . $img;
        }
        foreach ($candidates as $p) {
            if ($p && file_exists($p)) {
                $web = str_replace(__DIR__ . '/', '', $p);
                return str_replace(DIRECTORY_SEPARATOR, '/', $web);
            }
        }
        return 'img/placeholder.jpg';
    }
}

// fetch brands from DB
$bstmt = $conn->prepare("SELECT id, name, slug, logo FROM brands ORDER BY name LIMIT 100");
$bstmt->execute();
$dbBrands = $bstmt->fetchAll(PDO::FETCH_ASSOC);

// fallback sample brands (if DB empty)
$brands = [
    ['label' => 'Gucci', 'logo' => 'img/gucci/gucci.jpg'],
    ['label' => 'Prada', 'logo' => 'img/prada/prada.jpg'],
    ['label' => 'Chanel', 'logo' => 'img/chanel/chanel1.jpg'],
    ['label' => 'Dior', 'logo' => 'img/dior/dior1.jpg'],
    ['label' => 'Louis Vuitton', 'logo' => 'img/louis/louis.jpg'],
    ['label' => 'Saint Laurent', 'logo' => 'img/saint/ysl.jpg'],
    ['label' => 'Versace', 'logo' => 'img/versace/versace.jpg'],
    ['label' => 'Tiffany', 'logo' => 'img/tiffany/tiffany.jpg'],
    ['label' => 'Hermes', 'logo' => 'img/hermes/hermes2.jpg'],
    ['label' => 'Celine', 'logo' => 'img/celine/celine.jpg'],
    ['label' => 'Bottega', 'logo' => 'img/bottega/bottega.jpg'],
    ['label' => 'Balenciaga', 'logo' => 'img/balenciaga/balenciaga1.png'],
    ['label' => 'Cartier', 'logo' => 'img/cartier/cartier.jpg'],
    ['label' => 'Miu Miu', 'logo' => 'img/miumiu/miumiu.jpg'],
];

// Prepare brand counts for Chart.js (brand distribution)
$chartLabels = [];
$chartData = [];
try {
    $cstmt = $conn->prepare("SELECT COALESCE(brand, 'Unknown') AS brand_name, COUNT(*) AS cnt FROM products GROUP BY brand_name ORDER BY cnt DESC LIMIT 8");
    $cstmt->execute();
    $rows = $cstmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        $chartLabels[] = $r['brand_name'];
        $chartData[] = (int)$r['cnt'];
    }
} catch (Exception $e) {
    // ignore; leave chart empty
    $chartLabels = [];
    $chartData = [];
}

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Belairé - Home</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <?php include 'components/header.php'; ?>

  <main class="container mt-4">
    <!-- Hero -->
    <section class="row align-items-center hero rounded mb-4 p-4" style="background-image: url('img/bg7.jpg'); background-size:cover;">
      <div class="col-md-7 text-white">
        <h1 class="display-5 fw-light">Discover curated luxury — refined for everyday grace</h1>
        <p class="lead">Handpicked collections from iconic houses and emerging ateliers. Explore pieces chosen for their craft, story, and timeless allure.</p>
        <a href="view_products.php" class="btn btn-light btn-rounded">Discover the Collection</a>
      </div>
      <div class="col-md-5 d-none d-md-block">
        <img src="img/belaire.jpg" alt="hero" class="img-fluid rounded" style="max-height:280px;object-fit:cover">
      </div>
    </section>

    <!-- ==== BRANDS SLIDER (replace existing Brands block) ==== -->
    <!-- Splide CSS (CDN) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@splidejs/splide@4.1.3/dist/css/splide.min.css">
      <section class="mb-5">
        <h3 class="mb-3">Brands</h3>
        <div id="brandSplide" class="splide">
          <div class="splide__track">
            <ul class="splide__list">
              <?php foreach ($brands as $b):
                $label = $b['label'] ?? ($b['name'] ?? 'Brand');
                $logoCandidate = $b['logo'] ?? '';
               
                $logoPath = '';
                if (!empty($logoCandidate)) {
                    if (file_exists(__DIR__ . '/' . $logoCandidate)) $logoPath = str_replace(__DIR__ . '/', '', __DIR__ . '/' . $logoCandidate);
                    elseif (file_exists(__DIR__ . '/uploads/' . $logoCandidate)) $logoPath = 'uploads/' . $logoCandidate;
                    elseif (file_exists(__DIR__ . '/img/' . $logoCandidate)) $logoPath = 'img/' . $logoCandidate;
                }
                if (empty($logoPath)) {
                    $slug = $b['slug'] ?? strtolower(preg_replace('/[^a-z0-9]+/i','_', $label));
                    if (file_exists(__DIR__ . "/img/brands/{$slug}.png")) $logoPath = "img/brands/{$slug}.png";
                    elseif (file_exists(__DIR__ . "/uploads/brands/{$slug}/logo.png")) $logoPath = "uploads/brands/{$slug}/logo.png";
                }
              ?>
              <li class="splide__slide">
                <div class="brand-slide-card">
                  <?php if ($logoPath): ?>
                    <img src="<?= esc($logoPath) ?>" alt="<?= esc($label) ?>" class="brand-slide-img" loading="lazy">
                  <?php else: ?>
                    <div class="brand-slide-fallback"><?= esc($label) ?></div>
                  <?php endif; ?>
                  <div class="brand-slide-overlay"><span><?= esc($label) ?></span></div>
                </div>
              </li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>

      <style>
        /* Brands slider styling */
        .brand-slide-card {
          position: relative;
          height: 140px;
          border-radius: 12px;
          background: #fff;
          display:flex;
          align-items:center;
          justify-content:center;
          padding: 10px;
          box-shadow: 0 6px 18px rgba(0,0,0,0.04);
          overflow: hidden;
        }
        .brand-slide-img {
          max-width: 80%;
          max-height: 80%;
          object-fit: contain;
          transition: transform .35s ease, filter .35s ease;
          z-index:1;
        }
        .brand-slide-fallback {
          font-weight:700;
          color:#222;
          text-transform:uppercase;
          letter-spacing:.6px;
        }

        /* soft fog overlay + centered label */
        .brand-slide-card::before{
          content:"";
          position:absolute;
          inset:0;
          background: linear-gradient(180deg, rgba(255,255,255,0.10), rgba(255,255,255,0.06));
          backdrop-filter: blur(0px);
          z-index:2;
          transition: background .25s ease, backdrop-filter .25s ease;
        }
        .brand-slide-overlay{
          position:absolute;
          inset:0;
          z-index:3;
          display:flex;
          align-items:center;
          justify-content:center;
          pointer-events:none;
          opacity:0;
          transition: opacity .22s ease;
        }
        .brand-slide-overlay span{
          background: rgba(0,0,0,0.55);
          color:#fff;
          padding:.35rem .6rem;
          border-radius:999px;
          font-size:.9rem;
          letter-spacing:.6px;
          text-transform:uppercase;
        }
        .brand-slide-card:hover .brand-slide-img{ transform: scale(1.05); filter: brightness(.94); }
        .brand-slide-card:hover .brand-slide-overlay{ opacity:1; }

        /* small screens: reduce height */
        @media (max-width:576px){
          .brand-slide-card { height:110px; }
          .brand-slide-img { max-width:72%; }
        }
      </style>
    </section>

    <!-- Splide JS (CDN) -->
    <script src="https://cdn.jsdelivr.net/npm/@splidejs/splide@4.1.3/dist/js/splide.min.js"></script>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        // initialize Splide for brands
        new Splide('#brandSplide', {
          type   : 'loop',
          perPage: 6,
          perMove: 1,
          gap    : '1rem',
          autoplay: true,
          interval: 3000,
          pauseOnHover: true,
          arrows: true,
          pagination: false,
          breakpoints: {
            1200: { perPage: 6 },
            992:  { perPage: 5 },
            768:  { perPage: 4 },
            576:  { perPage: 3 },
            420:  { perPage: 2 }
          }
        }).mount();
      });
    </script>

    <!-- Featured Collections -->
    <section class="mb-5">
      <h3 class="mb-3">Featured Collections</h3>
      <div class="row g-3">
        <div class="col-md-4">
          <div class="card h-100 text-white" style="background-image:url('img/bg8.jpg'); background-size:cover;">
            <div class="card-body d-flex flex-column justify-content-end" style="min-height:180px; background: linear-gradient(transparent, rgba(0,0,0,0.4));">
              <h5 class="card-title">Evening Elegance</h5>
              <p class="card-text small">Curated evening wear from top designers.</p>
              <a href="view_products.php?category=evening" class="btn btn-outline-light btn-sm">Explore</a>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card h-100 text-white" style="background-image:url('img/chanel/bag1.jpg'); background-size:cover;">
            <div class="card-body d-flex flex-column justify-content-end" style="min-height:180px; background: linear-gradient(transparent, rgba(0,0,0,0.4));">
              <h5 class="card-title">Luxury Bags</h5>
              <p class="card-text small">Handbags and clutches from iconic houses.</p>
              <a href="view_products.php?category=bags" class="btn btn-outline-light btn-sm">Shop Bags</a>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card h-100 text-white" style="background-image:url('img/jewelry.jpg'); background-size:cover;">
            <div class="card-body d-flex flex-column justify-content-end" style="min-height:180px; background: linear-gradient(transparent, rgba(0,0,0,0.4));">
              <h5 class="card-title">Signature Jewelry</h5>
              <p class="card-text small">Statement pieces and timeless classics.</p>
              <a href="view_products.php?category=jewelry" class="btn btn-outline-light btn-sm">Browse Jewelry</a>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Trending (brand chart) -->
    <section class="mb-5">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Brand Popularity</h3>
        <a href="view_products.php" class="small">Explore all products &raquo;</a>
      </div>
      <div class="card p-3 chart-card">
        <canvas id="brandChart" style="max-height:320px;"></canvas>
      </div>
    </section>
  </main>

  <?php include __DIR__ . '/components/footer.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.3.0/dist/chart.umd.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/@splidejs/splide@4.1.3/dist/js/splide.min.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      new Splide('#brandSplide', {
        type: 'loop',
        perPage: 6,
        gap: '1rem',
        autoplay: true,
        interval: 3000,
        pauseOnHover: true,
        arrows: true,
        pagination: false,
        breakpoints: { 1200:{perPage:6}, 992:{perPage:5}, 768:{perPage:4}, 576:{perPage:3}, 420:{perPage:2} }
      }).mount();

      const labels = <?= json_encode($chartLabels, JSON_UNESCAPED_UNICODE) ?>;
      const data = <?= json_encode($chartData) ?>;
      if (labels.length) {
        const ctx = document.getElementById('brandChart');
        new Chart(ctx, {
          type: 'bar',
          data: { labels, datasets: [{ label: 'Products per brand', data, backgroundColor: 'rgba(13,110,253,0.85)', borderRadius: 6 }] },
          options: { responsive: true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}}}
        });
      } else {
        document.getElementById('brandChart').closest('.card').innerHTML = '<div class="p-4 text-center text-muted">No data available yet.</div>';
      }
    });
  </script>
</body>
</html>