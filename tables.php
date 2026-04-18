<?php 
include 'database_connection.php';  

// SQL to create users table 
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(15) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nickname VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    echo "Table 'users' created successfully! <br>";
} else {
    echo "Error creating table: " . $conn->error;
}
 
// Create the `products` table 
$sql_products = "CREATE TABLE IF NOT EXISTS products (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    product_name VARCHAR(100) NOT NULL,
    product_price VARCHAR(50) NOT NULL,
    product_description TEXT,
    stock INT DEFAULT 0,
    image_url VARCHAR(255),
    category VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql_products) === TRUE) {
    echo "Table 'products' created successfully! <br>";
} else {
    echo "Error creating table: " . $conn->error;
}

// Create orders table
$sql_orders = "CREATE TABLE IF NOT EXISTS orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    status ENUM('active', 'completed', 'abandoned') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";

if ($conn->query($sql_orders) === TRUE) {
    echo "Table 'orders' created successfully! <br>";
} else {
    echo "Error creating 'orders': " . $conn->error . "<br>";
}


// Create order_items table
$sql_order_items = "CREATE TABLE IF NOT EXISTS order_items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
)";

if ($conn->query($sql_order_items) === TRUE) {
    echo "Table 'order_items' created successfully! <br>";
} else {
    echo "Error creating 'order_items': " . $conn->error . "<br>";
}


// Create the `cart_items` table
$sql_cart_items = "CREATE TABLE IF NOT EXISTS cart_items (
    cart_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    price DECIMAL(10, 2) NOT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
)";
if (mysqli_query($conn, $sql_cart_items)) {
    echo "Table 'cart_items' created successfully.<br>";
} else {
    echo "Error creating 'cart_items' table: " . mysqli_error($conn) . "<br>";
}

$result = mysqli_query($conn, "SHOW COLUMNS FROM cart_items LIKE 'status'");
if (mysqli_num_rows($result) == 0) {
    // Add the column if it doesn't exist
    $alterQuery = "ALTER TABLE cart_items ADD COLUMN status VARCHAR(255) DEFAULT 'active'";
    mysqli_query($conn, $alterQuery);
}

// Create payments table
$sql = "CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    purchase_order_id VARCHAR(100) UNIQUE NOT NULL,
    pidx VARCHAR(100),
    transaction_id VARCHAR(100),
    amount INT NOT NULL,
    status VARCHAR(50) DEFAULT 'initiated',
    customer_name VARCHAR(100),
    customer_email VARCHAR(100),
    customer_phone VARCHAR(20),
    product_name VARCHAR(200),
    user_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
)";
if ($conn->query($sql) === TRUE) {
    echo "Table 'payments' created successfully! <br>";
} else {
    echo "Error creating 'payments': " . $conn->error . "<br>";
}

// Remove the 'stock' column from 'products' table
$alter_query = "ALTER TABLE products DROP COLUMN stock";

if ($conn->query($alter_query) === TRUE) {
    echo "Column 'stock' removed successfully from 'products' table!";
} else {
    echo "Error removing column: " . $conn->error;
}

$conn->close();
?>