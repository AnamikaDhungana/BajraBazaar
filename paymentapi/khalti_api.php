<?php
$db_host = 'localhost';
$db_name = 'bajrabazaar';
$db_user = 'root';
$db_pass = '';

// Khalti API configuration
$khalti_secret_key = '9e3aa31d210143589df66620a7f31ec2'; 
$khalti_api_url = 'https://dev.khalti.com/api/v2/'; 
$website_url = 'http://localhost/BajraBazaar/'; 
$return_url = 'http://localhost/BajraBazaar/paymentapi/khalti_api.php?action=callback'; 

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
}

function generateOrderId() {
    return 'ORDER_' . time() . '_' . rand(1000, 9999);
}

function khaltiApiRequest($url, $data, $secret_key) {
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => array(
            'Authorization: key ' . $secret_key,
            'Content-Type: application/json',
        ),
    ));
    
    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    
    if ($error) {
        throw new Exception("CURL Error: " . $error);
    }
    
    $decodedResponse = json_decode($response, true);
    return $decodedResponse;
    if ($httpCode !== 200) {
        throw new Exception("API Error: " . ($decodedResponse['detail'] ?? 'Unknown error'));
    }
    
    return $decodedResponse;
}

function sendJsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function renderPaymentResult($success, $title, $message, $details = []) {
    $statusColor = $success ? '#10B981' : '#EF4444';
    $bgGradient = $success ? 
        'linear-gradient(135deg, #10B981 0%, #059669 100%)' : 
        'linear-gradient(135deg, #EF4444 0%, #DC2626 100%)';
    
    $iconSvg = $success ? 
        '<div class="success-icon">
            <svg viewBox="0 0 24 24" fill="none">
                <circle cx="12" cy="12" r="10" fill="#10B981"/>
                <path d="m9 12 2 2 4-4" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>' :
        '<div class="error-icon">
            <svg viewBox="0 0 24 24" fill="none">
                <circle cx="12" cy="12" r="10" fill="#EF4444"/>
                <path d="M15 9l-6 6m0-6l6 6" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>';
    
    echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Payment Result - BajraBazaar</title>
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: $bgGradient;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }
        
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 100 100\"><defs><pattern id=\"grain\" patternUnits=\"userSpaceOnUse\" width=\"100\" height=\"100\"><circle cx=\"25\" cy=\"25\" r=\"1\" fill=\"white\" opacity=\"0.1\"/><circle cx=\"75\" cy=\"75\" r=\"1\" fill=\"white\" opacity=\"0.1\"/><circle cx=\"50\" cy=\"10\" r=\"1\" fill=\"white\" opacity=\"0.05\"/></pattern></defs><rect width=\"100\" height=\"100\" fill=\"url(%23grain)\"/></svg>');
            animation: float 20s infinite linear;
        }
        
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
            100% { transform: translateY(0px); }
        }
        
        .container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: 
                0 25px 50px rgba(0, 0, 0, 0.15),
                0 0 0 1px rgba(255, 255, 255, 0.1);
            padding: 50px;
            max-width: 550px;
            width: 100%;
            text-align: center;
            position: relative;
            z-index: 1;
            animation: slideUp 0.8s ease-out;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .success-icon, .error-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 25px;
            animation: bounce 1s ease-out;
        }
        
        .success-icon svg, .error-icon svg {
            width: 100%;
            height: 100%;
            drop-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        
        @keyframes bounce {
            0%, 60%, 75%, 90%, 100% {
                transform: translateY(0);
            }
            30% {
                transform: translateY(-20px);
            }
            45% {
                transform: translateY(-10px);
            }
        }
        
        h1 {
            color: #1F2937;
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 16px;
            background: linear-gradient(135deg, #1F2937 0%, #374151 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .message {
            color: #6B7280;
            font-size: 18px;
            line-height: 1.6;
            margin-bottom: 35px;
        }
        
        .details {
            background: linear-gradient(135deg, #F8FAFC 0%, #F1F5F9 100%);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 35px;
            text-align: left;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.08);
            transition: background-color 0.2s ease;
        }
        
        .detail-row:hover {
            background-color: rgba(255, 255, 255, 0.5);
            margin: 0 -15px;
            padding: 12px 15px;
            border-radius: 8px;
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            color: #374151;
            font-weight: 600;
            font-size: 15px;
        }
        
        .detail-value {
            color: #1F2937;
            font-weight: 700;
            font-size: 15px;
        }
        
        .btn-container {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 15px 30px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 16px;
            position: relative;
            overflow: hidden;
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
            transition: left 0.5s;
        }
        
        .btn:hover::before {
            left: 100%;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #7C3AED 0%, #5B21B6 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(124, 58, 237, 0.3);
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #6D28D9 0%, #4C1D95 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(124, 58, 237, 0.4);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #F8FAFC 0%, #E2E8F0 100%);
            color: #374151;
            border: 2px solid rgba(0, 0, 0, 0.1);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .btn-secondary:hover {
            background: linear-gradient(135deg, #E2E8F0 0%, #CBD5E1 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
        
        .brand-logo {
            width: 140px;
            height: auto;
            margin-bottom: 25px;
            filter: drop-shadow(0 2px 8px rgba(0, 0, 0, 0.1));
        }
        
        @media (max-width: 640px) {
            .container { 
                padding: 40px 25px; 
                margin: 20px;
            }
            h1 { font-size: 28px; }
            .message { font-size: 16px; }
            .btn-container { flex-direction: column; }
            .btn { width: 100%; }
            .details { padding: 20px; }
            .detail-row { flex-direction: column; align-items: flex-start; gap: 5px; }
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }
    </style>
</head>
<body>
    <div class='container'>
        <div class='pulse'>
            <img src='../Images/khalti.png' alt='Khalti' class='brand-logo'>
        </div>
        
        $iconSvg
        
        <h1>$title</h1>
        <p class='message'>$message</p>";
        
    if (!empty($details)) {
        echo "<div class='details'>";
        foreach ($details as $label => $value) {
            echo "<div class='detail-row'>
                    <span class='detail-label'>$label</span>
                    <span class='detail-value'>$value</span>
                  </div>";
        }
        echo "</div>";
    }
    
    echo "<div class='btn-container'>
            <a href='$GLOBALS[website_url]/Products/product.php' class='btn btn-primary'>Continue Shopping</a>
            <button onclick='window.print()' class='btn btn-secondary'>Print Receipt</button>
        </div>
    </div>
    
    <script>
        // Auto-close after 30 seconds if opened in popup
        if (window.opener) {
            setTimeout(() => {
                if (confirm('Close this window?')) {
                    window.close();
                }
            }, 30000);
        }
    </script>
</body>
</html>";
    exit;
}

// Handle different actions
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'initiate':
        
        try {
            
            $required_fields = ['amount', 'product_name', 'customer_name', 'customer_email', 'customer_phone'];
            foreach ($required_fields as $field) {
                if (!isset($_POST[$field]) || empty($_POST[$field])) {
                    throw new Exception("Field '$field' is required");
                }
            }
            
            $purchase_order_id = generateOrderId();
            $amount = (int)($_POST['amount']); 
            $product_name = $_POST['product_name'];
            $customer_name = $_POST['customer_name'];
            $customer_email = $_POST['customer_email'];
            $customer_phone = $_POST['customer_phone'];
            $userId = $_POST['user_id'];
          
            // Save payment record
            $stmt = $pdo->prepare("INSERT INTO payments (purchase_order_id, amount, customer_name, customer_email, customer_phone, product_name, status, user_id) VALUES (?, ?, ?, ?, ?, ?, 'initiated', ?)");
            $stmt->execute([$purchase_order_id, $amount, $customer_name, $customer_email, $customer_phone, $product_name, $userId]);
            
            // Prepare payment data
            $payment_data = [
                'return_url' => $return_url,
                'website_url' => $website_url,
                'amount' => $amount*100,
                'purchase_order_id' => $purchase_order_id,
                'purchase_order_name' => $product_name,
                'customer_info' => [
                    'name' => $customer_name,
                    'email' => $customer_email,
                    'phone' => $customer_phone
                ]
            ];
            
            // Make API request to Khalti
            $response = khaltiApiRequest($khalti_api_url . 'epayment/initiate/', $payment_data, $khalti_secret_key);
            
            // Update payment with pidx
            $stmt = $pdo->prepare("UPDATE payments SET pidx = ? WHERE purchase_order_id = ?");
            $stmt->execute([$response['pidx'], $purchase_order_id]);
            
            sendJsonResponse([
                'success' => true,
                'payment_url' => $response['payment_url'],
                'pidx' => $response['pidx'],
                'order_id' => $purchase_order_id,
                'message' => 'Payment initiated successfully'
            ]);
            
        } catch (Exception $e) {
            sendJsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
        break;

    case 'callback':
        $pidx = $_GET['pidx'] ?? '';
        $status = $_GET['status'] ?? '';
        $transaction_id = $_GET['transaction_id'] ?? '';
        $amount = $_GET['amount'] ?? '';
        $purchase_order_id = $_GET['purchase_order_id'] ?? '';
        
        try {
            if ($status === 'Completed') {
                // Verify payment with lookup API
                $lookup_data = ['pidx' => $pidx];
                $lookup_response = khaltiApiRequest($khalti_api_url . 'epayment/lookup/', $lookup_data, $khalti_secret_key);
                
                if ($lookup_response['status'] === 'Completed') {
                    // Update payment status
                    $stmt = $pdo->prepare("UPDATE payments SET status = 'completed', transaction_id = ?, updated_at = NOW() WHERE pidx = ?");
                    $stmt->execute([$lookup_response['transaction_id'], $pidx]);

                    // Clear the cart - get user_id from payment record and clear their active cart
                    $stmt = $pdo->prepare("SELECT user_id FROM payments WHERE pidx = ?");
                    $stmt->execute([$pidx]);
                    $payment_record = $stmt->fetch(PDO::FETCH_ASSOC);

                   if ($payment_record && $payment_record['user_id']) {
                        // Get active order for this user
                        $stmt = $pdo->prepare("SELECT order_id FROM orders WHERE user_id = ? AND status = 'active'");
                        $stmt->execute([$payment_record['user_id']]);
                        $active_order = $stmt->fetch(PDO::FETCH_ASSOC);
    
                       if ($active_order) {
                            // Update order status to completed and clear cart items
                            $stmt = $pdo->prepare("UPDATE orders SET status = 'completed' WHERE order_id = ?");
                            $stmt->execute([$active_order['order_id']]);
                        }
                    }
                    
                    // Get payment details for display
                    $stmt = $pdo->prepare("SELECT * FROM payments WHERE pidx = ?");
                    $stmt->execute([$pidx]);
                    $payment = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    // Render success UI
                    renderPaymentResult(
                        true,
                        'Payment Successful!',
                        'Your payment has been processed successfully. Thank you for your purchase.',
                        [
                            'Order ID' => $purchase_order_id,
                            'Transaction ID' => $lookup_response['transaction_id'],
                            'Amount' => 'NPR ' . number_format($lookup_response['total_amount'] / 100, 2),
                            'Product' => $payment['product_name'] ?? 'N/A',
                            'Customer' => $payment['customer_name'] ?? 'N/A',
                            'Payment Method' => 'Khalti Digital Wallet',
                            'Date' => date('M d, Y h:i A')
                        ]
                    );
                } else {
                    throw new Exception("Payment verification failed. Status: " . $lookup_response['status']);
                }
            } else {
                // Handle failed/canceled payments
                $stmt = $pdo->prepare("UPDATE payments SET status = ?, updated_at = NOW() WHERE pidx = ?");
                $stmt->execute([strtolower(str_replace(' ', '_', $status)), $pidx]);
                
                // Get payment details for display
                $stmt = $pdo->prepare("SELECT * FROM payments WHERE pidx = ?");
                $stmt->execute([$pidx]);
                $payment = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Render failure UI
                $statusMessages = [
                    'User canceled' => 'You have canceled the payment process.',
                    'Expired' => 'The payment session has expired.',
                    'Failed' => 'The payment could not be processed.',
                ];
                
                $message = $statusMessages[$status] ?? "Payment was $status.";
                
                renderPaymentResult(
                    false,
                    'Payment ' . ucfirst($status),
                    $message . ' Please try again or contact support if you continue to experience issues.',
                    [
                        'Order ID' => $purchase_order_id,
                        'Status' => ucfirst($status),
                        'Product' => $payment['product_name'] ?? 'N/A',
                        'Amount' => 'NPR ' . number_format(($payment['amount'] ?? 0) / 100, 2),
                        'Date' => date('M d, Y h:i A')
                    ]
                );
            }
        } catch (Exception $e) {
            // Render error UI
            renderPaymentResult(
                false,
                'Payment Error',
                'An error occurred while processing your payment: ' . $e->getMessage(),
                [
                    'Order ID' => $purchase_order_id ?: 'N/A',
                    'Error' => $e->getMessage(),
                    'Date' => date('M d, Y h:i A')
                ]
            );
        }
        break;

    case 'verify':
        // POST /khalti-payment.php?action=verify
        // Required: pidx or order_id
        
        try {
            $pidx = $_POST['pidx'] ?? '';
            $order_id = $_POST['order_id'] ?? '';
            
            if (empty($pidx) && empty($order_id)) {
                throw new Exception("Either 'pidx' or 'order_id' is required");
            }
            
            // Get pidx from order_id if pidx not provided
            if (empty($pidx) && !empty($order_id)) {
                $stmt = $pdo->prepare("SELECT pidx FROM payments WHERE purchase_order_id = ?");
                $stmt->execute([$order_id]);
                $payment = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$payment || !$payment['pidx']) {
                    throw new Exception("Payment not found or not initiated");
                }
                $pidx = $payment['pidx'];
            }
            
            // Lookup payment status
            $lookup_data = ['pidx' => $pidx];
            $lookup_response = khaltiApiRequest($khalti_api_url . 'epayment/lookup/', $lookup_data, $khalti_secret_key);
            
            // Update payment status in database
            $new_status = strtolower(str_replace(' ', '_', $lookup_response['status']));
            $stmt = $pdo->prepare("UPDATE payments SET status = ?, transaction_id = ?, updated_at = NOW() WHERE pidx = ?");
            $stmt->execute([$new_status, $lookup_response['transaction_id'] ?? null, $pidx]);
            
            sendJsonResponse([
                'success' => true,
                'pidx' => $pidx,
                'order_id' => $order_id,
                'status' => $lookup_response['status'],
                'transaction_id' => $lookup_response['transaction_id'],
                'amount' => $lookup_response['total_amount'],
                'fee' => $lookup_response['fee'],
                'refunded' => $lookup_response['refunded']
            ]);
            
        } catch (Exception $e) {
            sendJsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
        break;

    case 'status':
        // GET /khalti-payment.php?action=status&order_id=ORDER_123
        // Get payment status from database
        
        try {
            $order_id = $_GET['order_id'] ?? '';
            
            if (empty($order_id)) {
                throw new Exception("'order_id' parameter is required");
            }
            
            $stmt = $pdo->prepare("SELECT * FROM payments WHERE purchase_order_id = ?");
            $stmt->execute([$order_id]);
            $payment = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$payment) {
                throw new Exception("Payment not found");
            }
            
            sendJsonResponse([
                'success' => true,
                'order_id' => $payment['purchase_order_id'],
                'pidx' => $payment['pidx'],
                'transaction_id' => $payment['transaction_id'],
                'amount' => $payment['amount'],
                'status' => $payment['status'],
                'customer_name' => $payment['customer_name'],
                'customer_email' => $payment['customer_email'],
                'customer_phone' => $payment['customer_phone'],
                'product_name' => $payment['product_name'],
                'created_at' => $payment['created_at'],
                'updated_at' => $payment['updated_at']
            ]);
            
        } catch (Exception $e) {
            sendJsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
        break;

    case 'list':
        // GET /khalti-payment.php?action=list&limit=10&offset=0
        // List all payments with pagination
        
        try {
            $limit = (int)($_GET['limit'] ?? 10);
            $offset = (int)($_GET['offset'] ?? 0);
            $status = $_GET['status'] ?? '';
            
            $query = "SELECT * FROM payments";
            $params = [];
            
            if (!empty($status)) {
                $query .= " WHERE status = ?";
                $params[] = $status;
            }
            
            $query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get total count
            $count_query = "SELECT COUNT(*) as total FROM payments";
            if (!empty($status)) {
                $count_query .= " WHERE status = ?";
                $count_stmt = $pdo->prepare($count_query);
                $count_stmt->execute([$status]);
            } else {
                $count_stmt = $pdo->prepare($count_query);
                $count_stmt->execute();
            }
            $total = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            sendJsonResponse([
                'success' => true,
                'payments' => $payments,
                'pagination' => [
                    'total' => (int)$total,
                    'limit' => $limit,
                    'offset' => $offset,
                    'has_more' => ($offset + $limit) < $total
                ]
            ]);
            
        } catch (Exception $e) {
            sendJsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
        break;

    case 'sample':
        // GET /khalti-payment.php?action=sample
        // Generate sample payment data for testing
        
        $sample_data = [
            'initiate_payment' => [
                'method' => 'POST',
                'url' => $website_url . '?action=initiate',
                'data' => [
                    'amount' => 100, // NPR amount
                    'product_name' => 'Sample Product',
                    'customer_name' => 'Test Bahadur',
                    'customer_email' => 'test@example.com',
                    'customer_phone' => '9800000001'
                ]
            ],
            'verify_payment' => [
                'method' => 'POST',
                'url' => $website_url . '?action=verify',
                'data' => [
                    'pidx' => 'HT6o6PEZRWFJ5ygavzHWd5' // OR order_id
                ]
            ],
            'check_status' => [
                'method' => 'GET',
                'url' => $website_url . '?action=status&order_id=ORDER_123'
            ],
            'list_payments' => [
                'method' => 'GET',
                'url' => $website_url . '?action=list&limit=10&offset=0&status=completed'
            ],
            'test_credentials' => [
                'khalti_id' => ['9800000000', '9800000001', '9800000002', '9800000003', '9800000004', '9800000005'],
                'mpin' => '1111',
                'otp' => '987654'
            ]
        ];
        
        sendJsonResponse($sample_data);
        break;

    default:
        sendJsonResponse([
            'success' => false,
            'error' => 'Invalid action',
            'available_actions' => ['initiate', 'callback', 'verify', 'status', 'list', 'sample'],
            'usage' => [
                'initiate' => 'POST ?action=initiate (amount, product_name, customer_name, customer_email, customer_phone)',
                'callback' => 'GET ?action=callback (handled automatically by Khalti)',
                'verify' => 'POST ?action=verify (pidx or order_id)',
                'status' => 'GET ?action=status&order_id=ORDER_123',
                'list' => 'GET ?action=list&limit=10&offset=0&status=completed',
                'sample' => 'GET ?action=sample (get sample request data)'
            ]
        ], 400);
        break;
}
?>
