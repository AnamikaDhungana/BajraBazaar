<?php
session_start();
include("../database_connection.php");

// Check if email is submitted
if (!isset($_POST['email']) || empty($_POST['email'])) {
    echo "<script>alert('Email is required.'); window.location.href = 'login.php';</script>";
    exit();
}

// Get and validate email
$email = strtolower(trim($_POST['email']));

// Email Validation
if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9.%+-]*@gmail\.com$/', $email)) {
    echo "<script>alert('Invalid email! Please use a valid Gmail address.'); window.location.href = 'login.php';</script>";
    exit();
}

// Check if email exists in database
$stmt = $conn->prepare("SELECT id, full_name FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $row = $result->fetch_assoc();
    $_SESSION['reset_user_id'] = $row['id'];
    $_SESSION['reset_user_name'] = $row['full_name'];
    $_SESSION['reset_email'] = $email;
    
    // Redirect to the nickname verification page
    header("Location: forgot_password_form.php");
    exit();
} else {
    echo "<script>alert('No account found with this email. Please register.'); window.location.href = 'register.php';</script>";
    exit();
}

$stmt->close();
$conn->close();
?>