<?php
$ASSET_LOGO = 'image/logo-horizontal.svg';
?>
<footer class="bg-dark text-white mt-5 pt-5">
  <div class="container">
    <div class="row gy-4">
      <div class="col-md-4">
        <img src="<?= esc($ASSET_LOGO) ?>" alt="logo" style="height:50px">
        <p class="mt-3">Belairé — curated luxury collections and considered design.</p>
      </div>
      <div class="col-md-2">
        <h5>Company</h5>
        <ul class="list-unstyled">
          <li><a class="text-white text-decoration-none" href="about.php">About</a></li>
          <li><a class="text-white text-decoration-none" href="#">Careers</a></li>
          <li><a class="text-white text-decoration-none" href="#">Press</a></li>
        </ul>
      </div>
      <div class="col-md-3">
        <h5>Support</h5>
        <ul class="list-unstyled">
          <li><a class="text-white text-decoration-none" href="contact.php">Help Center</a></li>
          <li><a class="text-white text-decoration-none" href="#">Shipping</a></li>
          <li><a class="text-white text-decoration-none" href="#">Terms</a></li>
        </ul>
      </div>
      <div class="col-md-3">
        <h5>Contact</h5>
        <p>123 Fashion St, Style City</p>
        <p><a class="text-white text-decoration-none" href="mailto:contact@Belairé.shop">contact@Belairé.shop</a></p>
      </div>
    </div>

    <div class="text-center py-3 mt-4 border-top">
      &copy; <?= date('Y') ?> Belairé — All rights reserved.
    </div>
  </div>
</footer>