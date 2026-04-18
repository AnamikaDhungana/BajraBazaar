<?php
session_start();
date_default_timezone_set('UTC');
require_once "../database_connection.php";

$isLoggedIn = isset($_SESSION['isLoggedIn']) && $_SESSION['isLoggedIn'];
$pendingProductAdded = false;
$pendingProductDetails = null;

// Handle AJAX add to cart request
if (isset($_GET['action']) && $_GET['action'] == 'add_to_cart' && isset($_GET['product_id'])) {
    if ($isLoggedIn && isset($_SESSION['userID'])) {
        $product_id = intval($_GET['product_id']);
        $quantity = isset($_GET['quantity']) ? intval($_GET['quantity']) : 1;
        $price = isset($_GET['price']) ? floatval($_GET['price']) : 0;
        
        try {
            // Get or create active order
            $stmt = mysqli_prepare($conn, "SELECT order_id FROM orders WHERE user_id = ? AND status = 'active'");
            mysqli_stmt_bind_param($stmt, "i", $_SESSION['userID']);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $order = mysqli_fetch_assoc($result);
            
            if (!$order) {
                // Create new order
                $stmt = mysqli_prepare($conn, "INSERT INTO orders (user_id, status, created_at) VALUES (?, 'active', NOW())");
                mysqli_stmt_bind_param($stmt, "i", $_SESSION['userID']);
                mysqli_stmt_execute($stmt);
                $order_id = mysqli_insert_id($conn);
            } else {
                $order_id = $order['order_id'];
            }
            
            // Check if item already exists in cart
            $stmt = mysqli_prepare($conn, "SELECT cart_item_id, quantity FROM cart_items WHERE order_id = ? AND product_id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $order_id, $product_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $existing_item = mysqli_fetch_assoc($result);
            
            if ($existing_item) {
                // Update quantity
                $new_quantity = $existing_item['quantity'] + $quantity;
                $stmt = mysqli_prepare($conn, "UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?");
                mysqli_stmt_bind_param($stmt, "ii", $new_quantity, $existing_item['cart_item_id']);
                mysqli_stmt_execute($stmt);
            } else {
                // Add new item
                $stmt = mysqli_prepare($conn, "INSERT INTO cart_items (order_id, product_id, quantity, price, added_at) VALUES (?, ?, ?, ?, NOW())");
                mysqli_stmt_bind_param($stmt, "iiid", $order_id, $product_id, $quantity, $price);
                mysqli_stmt_execute($stmt);
            }
            
            // Return JSON response for AJAX
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Item added to cart successfully']);
            exit;
            
        } catch (Exception $e) {
            error_log("Add to cart error: " . $e->getMessage());
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Error adding item to cart']);
            exit;
        }
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Please login first']);
        exit;
    }
}

// Handle pending product via cookies
if (isset($_COOKIE['pending_product_id']) && isset($_COOKIE['pending_product_price'])) {
    $pendingProductDetails = [
        'product_id' => $_COOKIE['pending_product_id'],
        'price' => $_COOKIE['pending_product_price']
    ];

    if ($isLoggedIn && $pendingProductDetails && isset($_SESSION['userID'])) {
        try {
            $stmt = mysqli_prepare($conn, "SELECT order_id FROM orders WHERE user_id = ? AND status = 'active'");
            mysqli_stmt_bind_param($stmt, "i", $_SESSION['userID']);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $cart = mysqli_fetch_assoc($result);

            if (!$cart) {
                $stmt = mysqli_prepare($conn, "INSERT INTO orders (user_id, status, created_at) VALUES (?, 'active', NOW())");
                mysqli_stmt_bind_param($stmt, "i", $_SESSION['userID']);
                mysqli_stmt_execute($stmt);
                $order_id = mysqli_insert_id($conn);
            } else {
                $order_id = $cart['order_id'];
            }

            $stmt = mysqli_prepare($conn, "INSERT INTO cart_items (order_id, product_id, quantity, price, added_at) VALUES (?, ?, 1, ?, NOW())");
            mysqli_stmt_bind_param($stmt, "iid", $order_id, $pendingProductDetails['product_id'], $pendingProductDetails['price']);
            mysqli_stmt_execute($stmt);

            setcookie('pending_product_id', '', time() - 3600, '/');
            setcookie('pending_product_price', '', time() - 3600, '/');
            $pendingProductAdded = true;
        } catch (Exception $e) {
            error_log("Error adding pending product: " . $e->getMessage());
        }
    }
}

// Handle item removal
if (isset($_GET['action']) && $_GET['action'] == 'remove_item' && isset($_GET['id'])) {
    if ($isLoggedIn && isset($_SESSION['userID'])) {
        $cart_item_id = intval($_GET['id']);
        try {
            $stmt = mysqli_prepare($conn, "DELETE FROM cart_items WHERE cart_item_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $cart_item_id);
            mysqli_stmt_execute($stmt);
        } catch (Exception $e) {
            error_log("Error removing item: " . $e->getMessage());
        }
    }
    header("Location: cart.php");
    exit;
}

// Handle quantity update
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_quantity"])) {
    if ($isLoggedIn && isset($_SESSION['userID'])) {
        $cart_item_id = intval($_POST["cart_item_id"]);
        $new_quantity = intval($_POST["quantity"]);
        
        if ($new_quantity > 0) {
            try {
                $stmt = mysqli_prepare($conn, "UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?");
                mysqli_stmt_bind_param($stmt, "ii", $new_quantity, $cart_item_id);
                mysqli_stmt_execute($stmt);
            } catch (Exception $e) {
                error_log("Error updating quantity: " . $e->getMessage());
            }
        }
    }
    header("Location: cart.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Your Cart | BajraBazaar</title>
    <link rel="stylesheet" href="cart.css">
</head>
<body>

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

<div class="main-content">
    <h1>Your Cart</h1>

    <?php if (!$isLoggedIn): ?>
        <div class="notification">
            <p>Please <a href="../Login/login.php">login</a> to view and manage your cart.</p>
        </div>
    <?php else: ?>
        <?php if ($pendingProductAdded): ?>
            <div class="notification">
                Product has been successfully added to your cart after login!
            </div>
        <?php endif; ?>

        <section class="cart-container">
            <?php
            $total = 0;
            $cart_items = [];

            if (isset($_SESSION['userID'])) {
                try {
                    $stmt = mysqli_prepare($conn, "
                        SELECT ci.*, p.product_name, p.image_url, p.product_price, o.order_id
                        FROM cart_items ci
                        JOIN orders o ON ci.order_id = o.order_id
                        JOIN products p ON ci.product_id = p.product_id
                        WHERE o.user_id = ? AND o.status = 'active'
                    ");
                    mysqli_stmt_bind_param($stmt, "i", $_SESSION['userID']);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);

                    while ($row = mysqli_fetch_assoc($result)) {
                        $cart_items[] = $row;
                    }

                    if (count($cart_items) > 0) {
                        foreach ($cart_items as $item) {
                            $subtotal = $item['price'] * $item['quantity'];
                            $total += $subtotal;
                            echo '
                            <div class="cart-item">
                                <img src="../Admin_Page/uploads/' . htmlspecialchars($item['image_url']) . '" alt="' . htmlspecialchars($item['product_name']) . '">
                                <div class="item-details">
                                    <h2>' . htmlspecialchars($item['product_name']) . '</h2>
                                    <p>Price: Rs.' . htmlspecialchars($item['product_price']) . '</p>
                                    <p>Quantity: 
                                        <form method="post" action="cart.php" onsubmit="return confirmUpdate()">
                                            <input type="number" name="quantity" value="' . htmlspecialchars($item['quantity']) . '" min="1" required>
                                            <input type="hidden" name="cart_item_id" value="' . $item['cart_item_id'] . '">
                                            <button type="submit" name="update_quantity" class="remove-btn">Update</button>
                                        </form>
                                    </p>
                                    <p>Subtotal: Rs.' . number_format($subtotal, 2) . '</p>
                                </div>
                                <a href="cart.php?action=remove_item&id=' . $item['cart_item_id'] . '" class="remove-btn">Remove</a>
                            </div>';
                        }
                    } else {
                        echo '<p class="empty-cart">Your cart is empty!</p>';
                    }
                } catch (Exception $e) {
                    echo '<p class="empty-cart">Error loading cart items: ' . htmlspecialchars($e->getMessage()) . '</p>';
                }
            }
            ?>
        </section>

        <?php if (!empty($cart_items)): ?>
            <div class="cart-summary">
                <p class="cart-total">Total: Rs.<?php echo number_format($total, 2); ?></p>
                <a href="../Products/proceed_to_checkout.php" class="checkout-btn">Proceed to Checkout</a>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Footer -->
<div id="footer-container"></div>
<script>
    fetch("../Footer/footer.php")
        .then(response => response.text())
        .then(data => {
            document.getElementById("footer-container").innerHTML = data;
        });

    document.querySelectorAll('a.remove-btn').forEach(button => {
        button.addEventListener('click', function (event) {
            const confirmed = confirm('Removing the item from cart');
            if (!confirmed) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('form').forEach(form => {
        const input = form.querySelector('input[name="quantity"]');
        if (input) {
            const originalValue = input.value;

            form.addEventListener('submit', function (event) {
                const confirmUpdate = confirm("Updating the product quantity");
                if (!confirmUpdate) {
                    event.preventDefault();
                    input.value = originalValue;
                }
            });
        }
    });
</script>

</body>
</html>