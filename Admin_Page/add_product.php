<?php 
include('../database_connection.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize and validate inputs
    $product_name = trim($_POST['name_en']);
    $product_price = floatval($_POST['price_en']);
    $product_description = trim($_POST['description_en']);
    $category = trim($_POST['category']);

    if ($product_price < 0) {
        echo "<script>alert('Price must be a non-negative number.'); window.history.back();</script>";
        exit();
    }

    $image = $_FILES['image']['name'];
    $target = "uploads/" . basename($image);

    if (!is_dir('uploads')) {
        mkdir('uploads', 0777, true);
    }

    if (!is_writable('uploads')) {
        die("Error: 'uploads' directory is not writable. Please check permissions.");
    }

    // Insert into database (no stock column anymore)
    $stmt = $conn->prepare("INSERT INTO products 
        (product_name, product_price, product_description, image_url, category) 
        VALUES (?, ?, ?, ?, ?)");

    $stmt->bind_param("sdsss", $product_name, $product_price, $product_description, $image, $category);
    
    if ($stmt->execute()) {
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            echo "<script>alert('Product added successfully!'); window.location.href='manage_products.php';</script>";
        } else {
            echo "Error: Unable to upload the image.";
        }
    } else {
        echo "Error: " . $stmt->error;
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product</title>
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            background-color: #F8F4E3;
            margin: 0;
            padding: 0;
        }
        .form-container {
            max-width: 500px;
            margin: 2rem auto;
            padding: 1rem;
            background: white;
            border: 1px solid #ccc;
            border-radius: 5px;
            background-color: #F8F4E3;
        }
        .form-container h2 {
            text-align: center;
        }
        .form-container label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
        }
        .form-container input,
        .form-container textarea {
            width: 100%;
            margin-bottom: 1rem;
            padding: 0.50rem;
            font-size: 1rem;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
        }
        .form-container textarea {
            height: 100px;
            resize: vertical;
        }
        .form-container button {
            background-color: #ff6f61;
            color: white;
            border: none;
            cursor: pointer;
            padding: 0.75rem;
            font-size: 1rem;
            border-radius: 5px;
            width: 100%;
        }
        .form-container button:hover {
            background-color: #ff3b2f;
        }
    </style>
</head>
<body>

<div id="header-placeholder"></div>
<script>
    fetch('../Admin_Page/admin_header.php')
        .then(response => response.text())
        .then(data => {
            document.getElementById('header-placeholder').innerHTML = data;
        })
        .catch(error => console.error('Error loading header:', error));
</script>

<div class="form-container">
    <h2>Add a New Product</h2>
    <form method="POST" enctype="multipart/form-data">
        <label for="name_en">Product Name:</label>
        <input type="text" name="name_en" id="name_en" required>

        <label for="price_en">Price:</label>
        <input type="text" name="price_en" id="price_en" required>

        <label for="description_en">Description:</label>
        <textarea name="description_en" id="description_en"></textarea>

        <label for="image">Product Image:</label>
        <input type="file" name="image" id="image" required>

        <label for="category">Category:</label>
        <input type="text" name="category" id="category" required>

        <button type="submit">Add Product</button>
    </form>
</div>

</body>
</html>
