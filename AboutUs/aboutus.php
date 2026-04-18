<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>About BajraBazaar</title>
  <link rel="stylesheet" href="../AboutUs/aboutus.css"/>
</head>
<body>

  <!-- Header -->
  <div id="header-placeholder"></div>
  <script>
    fetch('../Header/header.php')
      .then(res => res.text())
      .then(data => document.getElementById('header-placeholder').innerHTML = data);
  </script>

  <!-- Hero Section -->
  <section class="about-hero">
    <div class="hero-text">
      <h1>About <span>BajraBazaar</span></h1>
      <p>Delivering quality plastic and paper goods with trust and care.</p>
    </div>
  </section>

  <!-- Who We Are Section -->
  <section class="about-section fade-in">
    <div class="about-text">
      <h2>Who We Are</h2>
      <p>BajraBazaar is a trusted source of quality plastic and paper products. From everyday household items to eco-friendly solutions, we aim to deliver durability and value.</p>
    </div>
    <div class="about-image slide-in-right">
      <img src="../images/Who_we_are.jpg" alt="Who We Are">
    </div>
  </section>

  <!-- What We Offer Section -->
  <section class="about-section reverse fade-in">
    <div class="about-image slide-in-left">
      <img src="../images/600ml_water_bottle.jpg" alt="What We Offer">
    </div>
    <div class="about-text">
      <h2>What We Offer</h2>
      <ul>
        <li>🧷 Plastic Buckets, Drums, Containers</li>
        <li>🧻 Diapers and Hygiene Products</li>
        <li>🛍️ Paper and Polythene Bags</li>
        <li>🧼 Daily Use Plastic Goods</li>
      </ul>
    </div>
  </section>

  <!-- Why Choose Us Section -->
  <section class="why-choose fade-in">
    <h2>Why Choose Us?</h2>
    <p>We stand by our promise of durability, eco-consciousness, and personalized service. Our products are crafted to serve both homes and businesses with reliability and ease.</p>
  </section>

  <!-- Footer -->
  <div id="footer-placeholder"></div>
  <script>
    fetch('../Footer/footer.php')
      .then(res => res.text())
      .then(data => document.getElementById('footer-placeholder').innerHTML = data);
  </script>

</body>
</html>
