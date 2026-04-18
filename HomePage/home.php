<!DOCTYPE html> 
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BajraBazaar - Home</title>
  <link rel="stylesheet" href="../HomePage/home.css">
</head>
<body>

  <!-- JS for the Header -->
  <div id="header-placeholder"></div>
  <script>
    fetch('../Header/header.php')
      .then(response => response.text())
      .then(data => {
        document.getElementById('header-placeholder').innerHTML = data;
      })
      .catch(error => console.error('Error loading header:', error));
  </script>

  <!-- Hero Section with Video Background -->
  <section class="hero-section">
    <video class="hero-video" autoplay muted loop playsinline>
      <source src="../Images/Backgroung_video.mp4" type="video/mp4">
      <!-- Fallback for browsers that don't support video -->
      Your browser does not support the video tag.
    </video>
    <div class="hero-overlay">
      <h1>Welcome to <br> <span>BajraBazaar!</span></h1>
      <p>Your one-stop shop for quality plastic and paper products.</p>
      <a href="#products" class="cta-button">Shop Now</a>
    </div>
  </section>

  <!-- Featured Products -->
  <section class="featured-products" id="products">
    <h2>Featured Products</h2>
    <div class="products-grid">
      <div class="product-item">
        <img src="../Images/2_liter_water_bottle.jpg" alt="Plastic Bottles">
        <h3>Plastic Bottles</h3>
        <p>High-quality plastic bottles for everyday use.</p>
        <a href="../Products/product.php#plastic-bottles" class="btn">View Products</a>
      </div>
      <div class="product-item">
        <img src="../Images/Paper_plate_8.jpg" alt="Paper Plates">
        <h3>Paper Plates</h3>
        <p>Eco-friendly paper plates for parties.</p>
        <a href="../Products/product.php#paper-plates" class="btn">View Products</a>
      </div>
      <div class="product-item">
        <img src="../Images/Aiwibi.jpeg" alt="Diapers">
        <h3>Diapers</h3>
        <p>Soft and absorbent diapers for children.</p>
        <a href="../Products/product.php#diapers" class="btn">View Products</a>
      </div>
      <div class="product-item">
        <img src="../Images/Half_kg_plastic.jpg" alt="Polythene Bags">
        <h3>Polythene Bags</h3>
        <p>Durable and versatile polythene bags for daily use.</p>
        <a href="../Products/product.php#polythene-bags" class="btn">View Products</a>
      </div>
      <div class="product-item">
        <img src="../Images/Small_paper_bag.jpg" alt="Paper Bags">
        <h3>Paper Bags</h3>
        <p>Eco-friendly paper bags suitable for shopping and gifting.</p>
        <a href="../Products/product.php#paper-bags" class="btn">View Products</a>
      </div>
      
      <div class="product-item">
        <img src="../Images/Same_cup_1.jpg" alt="Paper_cup">
        <h3>Paper Cups</h3>
        <p>Eco-friendly disposable paper cups, perfect for hot and cold beverages, available in different sizes and designs.</p>
        <a href="../Products/product.php#cups-and-spoons" class="btn">View Products</a>
      </div>
    </div>
  </section>

  <!-- JS for footer -->
  <div id="footer-container"></div>
  <script>
    fetch("../Footer/footer.php")
      .then(response => response.text())
      .then(data => {
        document.getElementById('footer-container').innerHTML = data;
      });
  </script>

</body>
</html>