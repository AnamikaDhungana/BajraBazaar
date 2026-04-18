<?php
session_start();
if (!isset($_SESSION['isLoggedIn']) || $_SESSION['userRole'] !== 'Admin') {
    header("Location: ../Login/login.php");
    exit();
}

include('../database_connection.php');

// Handle order deletion
if (isset($_POST['delete_order'])) {
    $order_id = mysqli_real_escape_string($conn, $_POST['order_id']);
    
    // Start transaction
    mysqli_begin_transaction($conn);
    
    try {
       
        $delete_cart_items_query = "DELETE FROM cart_items WHERE order_id = $order_id";
        mysqli_query($conn, $delete_cart_items_query);
        
        $delete_items_query = "DELETE FROM order_items WHERE order_id = $order_id";
        mysqli_query($conn, $delete_items_query);
        
        $delete_order_query = "DELETE FROM orders WHERE order_id = $order_id";
        if (!mysqli_query($conn, $delete_order_query)) {
            throw new Exception("Error deleting order: " . mysqli_error($conn));
        }
        
        // Commit transaction
        mysqli_commit($conn);
        
        $_SESSION['message'] = "Order #$order_id has been successfully deleted.";
        $_SESSION['message_type'] = "success";
    } catch (Exception $e) {
        // Rollback transaction on error
        mysqli_rollback($conn);
        
        // Set error message
        $_SESSION['message'] = "Failed to delete order: " . $e->getMessage();
        $_SESSION['message_type'] = "error";
    }
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Get order details with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

$total_query = "SELECT COUNT(*) as total FROM orders";
$total_result = mysqli_query($conn, $total_query);
$total_row = mysqli_fetch_assoc($total_result);
$total_records = $total_row['total'];
$total_pages = ceil($total_records / $records_per_page);

$orders_query = "SELECT o.order_id, o.created_at, o.status, u.full_name, u.email, u.phone 
                FROM orders o 
                JOIN users u ON o.user_id = u.id 
                ORDER BY o.created_at DESC 
                LIMIT $offset, $records_per_page";
$orders_result = mysqli_query($conn, $orders_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management</title>
    <link rel="stylesheet" href="admin_style.css?v=<?php echo time(); ?>">
    <style>
        .orders-container {
            padding: 20px;
        }
        .order-card {
            background-color: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-bottom: 20px;
            padding: 15px;
        }
        .order-header {
            display: flex;
            justify-content: space-between;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        .order-items {
            margin-top: 15px;
        }
        .order-items table {
            width: 100%;
            border-collapse: collapse;
        }
        .order-items th, .order-items td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        .order-items th {
            background-color: #f2f2f2;
        }
        .pagination {
            margin-top: 20px;
            text-align: center;
        }
        .pagination a {
            display: inline-block;
            padding: 8px 16px;
            text-decoration: none;
            background-color: #f1f1f1;
            color: black;
            margin: 0 4px;
            border-radius: 5px;
        }
        .pagination a.active {
            background-color: #4CAF50;
            color: white;
        }
        .order-detail-btn {
            background-color: #4CAF50;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 3px;
            cursor: pointer;
        }
        .delete-btn {
            background-color: #f44336;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 3px;
            cursor: pointer;
            margin-left: 5px;
        }
        .customer-info {
            margin-bottom: 15px;
        }
        .action-buttons {
            display: flex;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .alert-success {
            background-color: #dff0d8;
            color: #3c763d;
            border: 1px solid #d6e9c6;
        }
        .alert-error {
            background-color: #f2dede;
            color: #a94442;
            border: 1px solid #ebccd1;
        }
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-active {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-completed {
            background-color: #d4edda;
            color: #155724;
        }
        .status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }
        /* Modal styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.4);
        }
        .modal-content {
            background-color: #fefefe;
            margin: 15% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 300px;
            border-radius: 5px;
            text-align: center;
        }
        .modal-buttons {
            margin-top: 20px;
        }
        .modal-buttons button {
            padding: 8px 16px;
            margin: 0 5px;
            cursor: pointer;
            border: none;
            border-radius: 4px;
        }
        .confirm-delete {
            background-color: #f44336;
            color: white;
        }
        .cancel-delete {
            background-color: #ccc;
        }
    </style>
</head>
<body>
    <!--JS for the Header-->
    <div id="header-placeholder"></div>
    <script>
        fetch('../Admin_Page/admin_header.php')
            .then(response => response.text())
            .then(data => {
                document.getElementById('header-placeholder').innerHTML = data;
            })
            .catch(error => console.error('Error loading header:', error));
    </script>

    <div class="orders-container">
        <h1>Order Management</h1>
        
        <?php if(isset($_SESSION['message'])): ?>
            <div class="alert alert-<?php echo $_SESSION['message_type']; ?>">
                <?php 
                    echo $_SESSION['message']; 
                    unset($_SESSION['message']);
                    unset($_SESSION['message_type']);
                ?>
            </div>
        <?php endif; ?>
        
        <?php if(mysqli_num_rows($orders_result) > 0): ?>
            <?php while($order = mysqli_fetch_assoc($orders_result)): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <h3>Order #<?php echo $order['order_id']; ?></h3>
                            <p>Date: <?php echo date('F j, Y, g:i a', strtotime($order['created_at'])); ?></p>
                            <span class="status-badge status-<?php echo strtolower($order['status']); ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </div>
                        <div class="action-buttons">
                            <button class="order-detail-btn" onclick="toggleOrderDetails(<?php echo $order['order_id']; ?>)">View Details</button>
                            <button class="delete-btn" onclick="showDeleteConfirmation(<?php echo $order['order_id']; ?>)">Delete Order</button>
                        </div>
                    </div>
                    
                    <div class="customer-info">
                        <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['full_name']); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['phone']); ?></p>
                    </div>
                    
                    <div id="order-details-<?php echo $order['order_id']; ?>" class="order-items" style="display: none;">
                        <h4>Order Items</h4>
                        
                        <?php
                        // Check if this order has cart_items (active orders) or order_items (completed orders)
                        $items_query = "";
                        if ($order['status'] == 'active') {
                            // For active orders, check cart_items
                            $items_query = "SELECT ci.*, p.product_name, p.image_url, ci.price
                                           FROM cart_items ci 
                                           JOIN products p ON ci.product_id = p.product_id 
                                           WHERE ci.order_id = {$order['order_id']}";
                        } else {
                            // For completed orders, check order_items
                            $items_query = "SELECT oi.*, p.product_name, p.image_url 
                                           FROM order_items oi 
                                           JOIN products p ON oi.product_id = p.product_id 
                                           WHERE oi.order_id = {$order['order_id']}";
                        }
                        
                        $items_result = mysqli_query($conn, $items_query);
                        $order_total = 0;
                        
                        if (mysqli_num_rows($items_result) > 0): ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Price</th>
                                        <th>Quantity</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($item = mysqli_fetch_assoc($items_result)):
                                        $subtotal = $item['price'] * $item['quantity'];
                                        $order_total += $subtotal;
                                    ?>
                                        <tr>
                                            <td>
                                                <div style="display: flex; align-items: center;">
                                                    <img src="../Admin_Page/uploads/<?php echo htmlspecialchars($item['image_url']); ?>" 
                                                         alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                                                         style="width: 50px; height: 50px; object-fit: cover; margin-right: 10px;">
                                                    <?php echo htmlspecialchars($item['product_name']); ?>
                                                </div>
                                            </td>
                                            <td>Rs.<?php echo number_format($item['price'], 2); ?></td>
                                            <td><?php echo $item['quantity']; ?></td>
                                            <td>Rs.<?php echo number_format($subtotal, 2); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="3" style="text-align: right;"><strong>Total:</strong></td>
                                        <td><strong>Rs.<?php echo number_format($order_total, 2); ?></strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        <?php else: ?>
                            <p>No items found for this order.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>" <?php echo ($i == $page) ? 'class="active"' : ''; ?>><?php echo $i; ?></a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
            
        <?php else: ?>
            <p>No orders found.</p>
        <?php endif; ?>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <p>Are you sure you want to delete this order?</p>
            <p>This action cannot be undone.</p>
            <div class="modal-buttons">
                <form method="post" id="deleteForm">
                    <input type="hidden" name="order_id" id="deleteOrderId">
                    <button type="button" class="cancel-delete" onclick="closeDeleteModal()">Cancel</button>
                    <button type="submit" name="delete_order" class="confirm-delete">Delete</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function toggleOrderDetails(orderId) {
            const detailsElement = document.getElementById(`order-details-${orderId}`);
            if (detailsElement.style.display === 'none') {
                detailsElement.style.display = 'block';
            } else {
                detailsElement.style.display = 'none';
            }
        }
        
        // Delete confirmation modal functions
        function showDeleteConfirmation(orderId) {
            document.getElementById('deleteOrderId').value = orderId;
            document.getElementById('deleteModal').style.display = 'block';
        }
        
        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }
        
        // Close modal if user clicks outside of it
        window.onclick = function(event) {
            const modal = document.getElementById('deleteModal');
            if (event.target == modal) {
                closeDeleteModal();
            }
        }
    </script>
</body>
</html>