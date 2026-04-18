<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Products - BajraBazaar</title>
    <link rel="stylesheet" href="./products.css">
</head>
<body class="body_class">

    <!-- Header -->
    <div id="header-placeholder"></div>
    <script>
        fetch("../Header/header.php")
            .then(response => response.text())
            .then(data => {
                document.getElementById("header-placeholder").innerHTML = data;
            })
            .catch(error => console.error("Error loading header:", error));
    </script>

    <main>
        <?php
        require_once "../database_connection.php";
        session_start();

        $categories = [
            "Polythene Bags" => "polythene-bags",
            "Paper Bags" => "paper-bags",
            "Cups And Spoons" => "cups-and-spoons",
            "Diapers" => "diapers",
            "Plastic Bottles" => "plastic-bottles",
            "Paper Plates" => "paper-plates"
        ];

        foreach ($categories as $categoryName => $sectionId) {
            echo "<section id='$sectionId' class='product-section'>";
            echo "<h2 class='category-title'>" . htmlspecialchars($categoryName) . "</h2>";
            echo "<div class='product-grid'>";

            $stmt = $conn->prepare("SELECT * FROM products WHERE category = ?");
            $stmt->bind_param("s", $categoryName);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    echo '<div class="product-item">';
                    echo '<img src="../Admin_Page/uploads/' . htmlspecialchars($row["image_url"]) . '" alt="' . htmlspecialchars($row["product_name"]) . '">';
                    echo '<h3 class="product-name">' . htmlspecialchars($row["product_name"]) . '</h3>';
                    
                    // ✅ Show product description if available
                    if (!empty($row["product_description"])) {
                        echo '<p class="product-description">' . htmlspecialchars($row["product_description"]) . '</p>';
                    }

                    echo '<p class="product-price">Price: Rs ' . htmlspecialchars($row["product_price"]) . '</p>';
                    echo '<button class="add-to-cart-btn" onclick="addToCart(\'' . $row["product_id"] . '\', \'' . $row["product_price"] . '\')">Add to Cart</button>';
                    echo '</div>';
                }
            } else {
                echo "<p>No products available in this category.</p>";
            }

            echo "</div></section>";
        }

        $conn->close();
        ?>
    </main>

    <!-- Footer -->
    <div id="footer-container"></div>
    <script>
        fetch("../Footer/footer.php")
            .then(response => response.text())
            .then(data => {
                document.getElementById("footer-container").innerHTML = data;
            })
            .catch(error => console.error("Error loading footer:", error));
    </script>

<script>
    function addToCart(productId, price) {
        // Function to set cookies with expiration
        function setCookie(name, value, days = 1) {
            const date = new Date();
            date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
            document.cookie = name + "=" + encodeURIComponent(value) + "; expires=" + date.toUTCString() + "; path=/; SameSite=Strict";
        }

        // Check if user is logged in
        <?php if (isset($_SESSION['isLoggedIn']) && $_SESSION['isLoggedIn']): ?>
            // User is logged in, proceed with adding to cart
            fetch("../HomePage/cart.php?action=add_to_cart&product_id=" + productId + "&quantity=1&price=" + price)
                .then(response => response.text())
                .then(data => {
                    try {
                        const jsonData = JSON.parse(data);
                        if (jsonData.success) {
                            alert("Item added to cart!");
                            window.location.reload();
                        } else {
                            alert(jsonData.message || "Failed to add item to cart");
                        }
                    } catch (e) {
                        if (data.includes("success") || data.includes("added")) {
                            alert("Item added to cart!");
                            window.location.reload();
                        } else {
                            alert("Item added to cart!");
                            window.location.href = "../HomePage/cart.php";
                        }
                    }
                })
                .catch(error => {
                    console.error("Error:", error);
                    alert("Item might have been added to cart. Redirecting to cart page...");
                    window.location.href = "../HomePage/cart.php";
                });
        <?php else: ?>
            // User is not logged in, save product info in cookies and redirect to login
            alert("Please login first to add items to your cart.");
            setCookie("pending_product_id", productId);
            setCookie("pending_product_price", price);
            window.location.href = "../Login/login.php";
        <?php endif; ?>
    }
</script>

</body>
</html>

<script>
// Ensure hash navigation scrolls to the right category (accounting for fixed header)
document.addEventListener('DOMContentLoaded', function () {
    function scrollToHash() {
        if (!location.hash) return;
        const id = decodeURIComponent(location.hash.slice(1));
        const el = document.getElementById(id);
        if (!el) return;
        const header = document.querySelector('header.site-header');
        const offset = header ? header.offsetHeight : 0;
        const y = el.getBoundingClientRect().top + window.pageYOffset - offset - 10;
        window.scrollTo({ top: y, behavior: 'smooth' });
    }

    if (location.hash) {
        // Try a few times in case header/content loads async
        setTimeout(scrollToHash, 0);
        setTimeout(scrollToHash, 150);
        setTimeout(scrollToHash, 400);
    }
});
</script>
