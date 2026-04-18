<?php
session_start();
require_once "../database_connection.php";

// Check if user is logged in
if (!isset($_SESSION['isLoggedIn']) || !$_SESSION['isLoggedIn']) {
    header("Location: ../Login/login.php");
    exit;
}

// Check if userID exists in session
if (!isset($_SESSION['userID'])) {
    header("Location: ../Login/login.php");
    exit;
}

$user_id = $_SESSION['userID'];

// Get cart items from database instead of session
$cart_items = [];
$total = 0;

try {
    $stmt = mysqli_prepare($conn, "
        SELECT ci.*, p.product_name, p.image_url, p.product_price, o.order_id
        FROM cart_items ci
        JOIN orders o ON ci.order_id = o.order_id
        JOIN products p ON ci.product_id = p.product_id
        WHERE o.user_id = ? AND o.status = 'active'
    ");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $cart_items[] = [
            'cart_item_id' => $row['cart_item_id'],
            'product_id' => $row['product_id'],
            'name' => $row['product_name'],
            'price' => $row['price'],
            'quantity' => $row['quantity'],
            'image_url' => $row['image_url']
        ];
        $total += $row['price'] * $row['quantity'];
    }
} catch (Exception $e) {
    error_log("Error fetching cart items: " . $e->getMessage());
}

// If cart is empty, redirect back to cart
if (empty($cart_items)) {
    header("Location: cart.php");
    exit;
}

// Convert cart_items to the format expected by the JavaScript (for compatibility)
$cart = $cart_items;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | BajraBazaar</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #fef6e4;
            line-height: 1.6;
        }
        
        .main-content {
            padding: 40px 20px;
            max-width: 1000px;
            margin: 0 auto;
        }
        
        h1 {
            color: #2f2f2f;
            margin-bottom: 30px;
            text-align: center;
            font-size: 2.5rem;
        }
        
        .checkout-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 30px;
        }
        
        .customer-form, .order-summary {
            background: #fff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .section-title {
            color: #2f2f2f;
            margin-bottom: 25px;
            font-size: 1.5rem;
            border-bottom: 3px solid #00bcd4;
            padding-bottom: 10px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2f2f2f;
            font-size: 1rem;
        }
        
        input {
            width: 100%;
            padding: 12px 15px;
            font-size: 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        
        input:focus {
            outline: none;
            border-color: #00bcd4;
            box-shadow: 0 0 0 3px rgba(0, 188, 212, 0.1);
        }
        
        input.error {
            border-color: #ff6f61;
            box-shadow: 0 0 0 3px rgba(255, 111, 97, 0.1);
        }
        
        .error-message {
            color: #ff6f61;
            font-size: 0.875rem;
            margin-top: 5px;
            display: none;
        }
        
        .order-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .order-item:last-child {
            border-bottom: none;
        }
        
        .item-details {
            flex: 1;
        }
        
        .item-name {
            font-weight: 600;
            color: #2f2f2f;
            margin-bottom: 5px;
        }
        
        .item-quantity {
            color: #666;
            font-size: 0.9rem;
        }
        
        .item-price {
            font-weight: 600;
            color: #ff6f61;
            font-size: 1.1rem;
        }
        
        .total-section {
            margin-top: 25px;
            padding-top: 25px;
            border-top: 2px solid #00bcd4;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 1rem;
        }
        
        .total-final {
            font-size: 1.3rem;
            font-weight: bold;
            color: #2f2f2f;
            border-top: 1px solid #e0e0e0;
            padding-top: 15px;
            margin-top: 15px;
        }
        
        .checkout-btn {
            background: linear-gradient(135deg, #00bcd4, #ff6f61);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
            width: 100%;
            margin-top: 25px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .checkout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 188, 212, 0.3);
        }
        
        .checkout-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        
        .checkout-btn:disabled:hover {
            transform: none;
            box-shadow: none;
        }
        
        #paymentStatus {
            margin-top: 25px;
            padding: 15px;
            border-radius: 8px;
            display: none;
        }
        
        .status-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .status-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .status-loading {
            background-color: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        .back-link {
            display: inline-block;
            color: #00bcd4;
            text-decoration: none;
            font-weight: 600;
            margin-bottom: 20px;
            transition: color 0.3s ease;
        }
        
        .back-link:hover {
            color: #ff6f61;
            text-decoration: underline;
        }
        
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
            margin-right: 10px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        @media (max-width: 768px) {
            .checkout-container {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            
            .main-content {
                padding: 20px 15px;
            }
            
            h1 {
                font-size: 2rem;
            }
            
            .customer-form, .order-summary {
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<!-- Header -->
<div id="header-placeholder"></div>
<script>
    fetch('../Header/header.php')
        .then(response => response.text())
        .then(data => {
            document.getElementById('header-placeholder').innerHTML = data;
        })
        .catch(error => console.error('Error loading header:', error));
</script>

<div class="main-content">
    <a href="../HomePage/cart.php" class="back-link">← Back to Cart</a>
    <h1>Checkout</h1>

    <div class="checkout-container">
        <!-- Customer Information Form -->
        <div class="customer-form">
            <h2 class="section-title">Customer Information</h2>
            
            <form id="checkoutForm">
                <div class="form-group">
                    <label for="customer_name">Full Name *</label>
                    <input type="text" id="customer_name" name="customer_name" required>
                    <div class="error-message" id="name-error">Please enter your full name</div>
                </div>

                <div class="form-group">
                    <label for="customer_email">Email Address *</label>
                    <input type="email" id="customer_email" name="customer_email" required>
                    <div class="error-message" id="email-error">Please enter a valid email address</div>
                </div>

                <div class="form-group">
                    <label for="customer_phone">Phone Number *</label>
                    <input type="tel" id="customer_phone" name="customer_phone" required>
                    <div class="error-message" id="phone-error">Please enter your phone number</div>
                </div>

                <div class="form-group">
                    <label for="delivery_address">Delivery Address (Optional)</label>
                    <input type="text" id="delivery_address" name="delivery_address" placeholder="Enter your delivery address">
                </div>

                <button type="submit" class="checkout-btn" id="payButton">
                    Pay Rs. <?= number_format($total, 2) ?> with Khalti
                </button>
            </form>

            <div id="paymentStatus"></div>
        </div>

        <!-- Order Summary -->
        <div class="order-summary">
            <h2 class="section-title">Order Summary</h2>
            
            <?php foreach ($cart as $item): ?>
                <div class="order-item">
                    <div class="item-details">
                        <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
                        <div class="item-quantity">
                            Quantity: <?= $item['quantity'] ?> × Rs. <?= number_format($item['price'], 2) ?>
                        </div>
                    </div>
                    <div class="item-price">
                        Rs. <?= number_format($item['price'] * $item['quantity'], 2) ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="total-section">
                <div class="total-row">
                    <span>Subtotal:</span>
                    <span>Rs. <?= number_format($total, 2) ?></span>
                </div>
                <div class="total-row">
                    <span>Delivery:</span>
                    <span>Free</span>
                </div>
                <div class="total-row total-final">
                    <span>Total:</span>
                    <span>Rs. <?= number_format($total, 2) ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<div id="footer-container"></div>
<script>
    fetch("../Footer/footer.php")
        .then(response => response.text())
        .then(data => {
            document.getElementById('footer-container').innerHTML = data;
        });
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const cart = <?= json_encode($cart) ?>;
    const total = <?= $total ?>; // Keep in NPR, not paisa
    const userId = <?= $user_id ?>; // Pass user_id to JavaScript
    const form = document.getElementById('checkoutForm');
    const payButton = document.getElementById('payButton');
    const paymentStatus = document.getElementById('paymentStatus');

    // Form validation
    function validateForm() {
        let isValid = true;
        
        // Reset previous errors
        document.querySelectorAll('.error-message').forEach(error => {
            error.style.display = 'none';
        });
        document.querySelectorAll('input').forEach(input => {
            input.classList.remove('error');
        });

        const customerName = document.getElementById('customer_name');
        const customerEmail = document.getElementById('customer_email');
        const customerPhone = document.getElementById('customer_phone');

        if (!customerName.value.trim()) {
            showFieldError(customerName, 'name-error');
            isValid = false;
        }

        if (!customerEmail.value.trim()) {
            showFieldError(customerEmail, 'email-error');
            isValid = false;
        } else if (!isValidEmail(customerEmail.value)) {
            showFieldError(customerEmail, 'email-error');
            document.getElementById('email-error').textContent = 'Please enter a valid email address';
            isValid = false;
        }

        if (!customerPhone.value.trim()) {
            showFieldError(customerPhone, 'phone-error');
            isValid = false;
        } else if (!isValidPhone(customerPhone.value)) {
            showFieldError(customerPhone, 'phone-error');
            document.getElementById('phone-error').textContent = 'Please enter a valid phone number';
            isValid = false;
        }

        return isValid;
    }

    function showFieldError(field, errorId) {
        field.classList.add('error');
        document.getElementById(errorId).style.display = 'block';
    }

    function isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    function isValidPhone(phone) {
        return /^[0-9]{10}$/.test(phone.replace(/\D/g, ''));
    }

    function showPaymentStatus(message, type) {
        paymentStatus.innerHTML = message;
        paymentStatus.className = `status-${type}`;
        paymentStatus.style.display = 'block';
    }

    // Form submission
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (!validateForm()) {
            return;
        }

        // Disable button and show loading
        payButton.disabled = true;
        payButton.innerHTML = '<span class="loading-spinner"></span>Processing Payment...';

        const customerName = document.getElementById('customer_name').value;
        const customerEmail = document.getElementById('customer_email').value;
        const customerPhone = document.getElementById('customer_phone').value;
        const deliveryAddress = document.getElementById('delivery_address').value;

        // Create product name from cart items
        const productNames = cart.map(item => `${item.name} (${item.quantity}x)`).join(', ');

        // Prepare payment data with user_id
        const paymentData = {
            amount: total, // Amount in NPR
            product_name: productNames,
            customer_name: customerName,
            customer_email: customerEmail,
            customer_phone: customerPhone,
            delivery_address: deliveryAddress,
            user_id: userId, // Include user_id in payment data
            cart_items: JSON.stringify(cart) // Include cart items for order processing
        };

        // Show loading status
        showPaymentStatus('Processing payment...', 'loading');

        // Make payment request
        fetch('http://localhost/BajraBazaar/paymentapi/khalti_api.php?action=initiate', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(paymentData)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showPaymentStatus(`
                    <p><strong>Payment initiated successfully!</strong></p>
                    <p>Order ID: ${data.order_id}</p>
                    <p>Payment ID: ${data.pidx}</p>
                    <p><a href="${data.payment_url}" target="_blank" style="color: #00bcd4; font-weight: bold;">Click here to pay with Khalti</a></p>
                    <p><em>You will be redirected to Khalti payment page</em></p>
                `, 'success');

                // Automatically redirect to payment page
                window.open(data.payment_url, '_blank');

                // Optional: Redirect to order confirmation page after a delay
                setTimeout(() => {
                    window.location.href = `order_confirmation.php?order_id=${data.order_id}`;
                }, 3000);

            } else {
                showPaymentStatus(`
                    <p><strong>Error:</strong> ${data.error}</p>
                `, 'error');
                
                // Re-enable button
                payButton.disabled = false;
                payButton.innerHTML = `Pay Rs. ${total.toFixed(2)} with Khalti`;
            }
        })
        .catch(error => {
            showPaymentStatus(`
                <p><strong>Error:</strong> ${error.message}</p>
            `, 'error');
            console.error('Payment error:', error);
            
            // Re-enable button
            payButton.disabled = false;
            payButton.innerHTML = `Pay Rs. ${total.toFixed(2)} with Khalti`;
        });
    });
});
</script>

</body>
</html>