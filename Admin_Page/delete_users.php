<?php
session_start();
include('../database_connection.php');

if (isset($_GET['id'])) {
    $user_id = intval($_GET['id']);

    // Check if user exists
    $checkUser = mysqli_prepare($conn, "SELECT id FROM users WHERE id = ?");
    mysqli_stmt_bind_param($checkUser, "i", $user_id);
    mysqli_stmt_execute($checkUser);
    $result = mysqli_stmt_get_result($checkUser);

    if (mysqli_num_rows($result) > 0) {
        // Begin transaction
        mysqli_begin_transaction($conn);

        try {
            // Delete related payments
            $stmt = mysqli_prepare($conn, "DELETE FROM payments WHERE user_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);

            // Delete related orders (which should delete cart_items due to ON DELETE CASCADE)
            $stmt = mysqli_prepare($conn, "DELETE FROM orders WHERE user_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);

            // Now delete user
            $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);

            mysqli_commit($conn);
            $_SESSION['success'] = "User and related data deleted successfully!";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $_SESSION['error'] = "Error deleting user: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "User not found.";
    }
} else {
    $_SESSION['error'] = "No user ID provided.";
}

header('Location: manage_users.php');
exit;
?>
