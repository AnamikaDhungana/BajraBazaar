<?php 
session_start(); 
require_once "../database_connection.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>BajraBazaar</title>
  <link rel="stylesheet" href="../Header/header.css?v=1.3">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
  <header class="site-header">
    <div class="logo">
      <a href="../HomePage/home.php">
        <img src="../Images/logo.png" alt="BajraBazaar Logo">
      </a>
    </div>
        
    <nav class="main-nav">
      <ul>
        <li><a href="../HomePage/home.php">Home</a></li>
        <li><a href="../Products/product.php">Products</a></li>
        <li><a href="../AboutUs/aboutus.php">About Us</a></li>
                
        <?php if (isset($_SESSION['username'])): ?>
          <li class="user-info">
            Hi, <?= htmlspecialchars($_SESSION['username']); ?> |
            <a href="../Login/logout.php" class="logout-link">Logout</a>
          </li>
        <?php else: ?>
          <li><a href="../Login/login.php">Login</a></li>
        <?php endif; ?>
                
        <!-- Cart Icon within the navigation menu -->
        <li>
          <a href="../HomePage/cart.php" class="cart-icon">
            <i class="fas fa-shopping-cart"></i>
            <span class="cart-count">
              <?php
                // Get cart count from database instead of session
                $cartCount = 0;
                if (isset($_SESSION['userID']) && $_SESSION['userID']) {
                  try {
                    $stmt = mysqli_prepare($conn, "
                        SELECT SUM(ci.quantity) as total_items
                        FROM cart_items ci
                        JOIN orders o ON ci.order_id = o.order_id
                        WHERE o.user_id = ? AND o.status = 'active'
                    ");
                    mysqli_stmt_bind_param($stmt, "i", $_SESSION['userID']);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    $row = mysqli_fetch_assoc($result);
                    
                    $cartCount = $row['total_items'] ? (int)$row['total_items'] : 0;
                  } catch (Exception $e) {
                    error_log("Error getting cart count: " . $e->getMessage());
                    $cartCount = 0;
                  }
                }
                echo $cartCount;
              ?>
            </span>
          </a>
        </li>
      </ul>
    </nav>
        
    <!-- Search Bar -->
    <form action="../Header/search_results.php" method="get" class="search-box">
      <input type="text" name="query" placeholder="Search..." value="<?= isset($_GET['query']) ? htmlspecialchars($_GET['query']) : ''; ?>">
      <button type="submit">🔍</button>
    </form>
  </header>
</body>
</html>
