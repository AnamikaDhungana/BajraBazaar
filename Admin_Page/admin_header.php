<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Panel</title>
  <style>
    header {
      background: linear-gradient(to right, #00bcd4, #ff6f61); /* Aqua ➜ Coral */
      color: white;
      padding: 1rem 2rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 1rem;
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
      font-family: 'Open Sans', sans-serif;
    }

    /* Logo Styling */
    .logo img {
      height: 50px;
      width: auto;
      opacity: 0.85;
      transform: scale(1.02);
      transition: all 0.3s ease;
    }

    .logo img:hover {
      opacity: 1;
      transform: scale(1.05);
      cursor: pointer;
    }

    /* Navigation Styling */
    nav ul {
      list-style: none;
      display: flex;
      gap: 3.5rem; /* Increased spacing between items */
    }

    nav ul li a {
      color: white;
      text-decoration: none;
      font-size: 1.1rem;
      font-weight: 600;
      padding: 0.4rem 0.6rem;
      border-radius: 5px;
      transition: background-color 0.3s ease, color 0.3s ease;
    }

    nav ul li a:hover {
      background-color: white;
      color: #ff6f61; /* Coral on hover */
    }
  </style>
</head>
<body>

<header>
  <!-- Logo Section -->
  <div class="logo">
    <a href="auth_admin.php">
      <img src="../Images/logo.png" alt="Logo" />
    </a>
  </div>

  <!-- Navigation Menu -->
  <nav>
    <ul>
      <li><a href="auth_admin.php">Dashboard</a></li>
      <li><a href="manage_products.php">Manage Products</a></li>
      <li><a href="add_product.php">Add Products</a></li>
      <li><a href="manage_users.php">Manage Users</a></li>
      <li><a href="../Admin_Page/admin_orders.php">Orders</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </nav>
</header>

</body>
</html>
