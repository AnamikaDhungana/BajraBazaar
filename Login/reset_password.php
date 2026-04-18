<?php
session_start();
include '../database_connection.php';

// Check if email session is valid
if (!isset($_SESSION['reset_email'])) {
    echo "<script>alert('Invalid reset session.'); window.location.href='login.php';</script>";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['nickname'])) {
        $nickname = mysqli_real_escape_string($conn, trim($_POST['nickname']));
        $email = $_SESSION['reset_email'];

        // Query that checks both email and nickname match
        $query = "SELECT id, full_name FROM users WHERE email = ? AND nickname = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ss", $email, $nickname);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) === 1) {
            $user = mysqli_fetch_assoc($result);
            $_SESSION['reset_user_id'] = $user['id'];
            $_SESSION['reset_user_name'] = $user['full_name'];
            $_SESSION['reset_nickname'] = $nickname;
            header("Location: reset_password_form.php");
            exit;
        } else {
            echo "<script>alert('The nickname does not match with the provided email.'); window.location.href='forgot_password_form.php';</script>";
            exit;
        }
    } elseif (isset($_POST['new_password'], $_POST['confirm_password'])) {
        if (!isset($_SESSION['reset_user_id'])) {
            echo "<script>alert('Invalid reset session.'); window.location.href='login.php';</script>";
            exit;
        }

        $new_password = mysqli_real_escape_string($conn, trim($_POST['new_password']));
        $confirm_password = mysqli_real_escape_string($conn, trim($_POST['confirm_password']));

        if ($new_password !== $confirm_password) {
            echo "<script>alert('Passwords do not match.'); window.location.href='reset_password_form.php';</script>";
            exit;
        }

        if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&]).{8,}$/', $new_password)) {
            echo "<script>alert('Weak password format. Password must be at least 8 characters long and include uppercase, lowercase, number, and special character.'); window.location.href='reset_password_form.php';</script>";
            exit;
        }

        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $user_id = $_SESSION['reset_user_id'];

        $update_query = "UPDATE users SET password = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($stmt, "si", $hashed_password, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            // Clean up all reset-related session variables
            unset($_SESSION['reset_user_id'], $_SESSION['reset_user_name'], $_SESSION['reset_nickname'], $_SESSION['reset_email']);
            echo "<script>alert('Password successfully updated. Please login with your new password.'); window.location.href='login.php';</script>";
            exit;
        } else {
            echo "<script>alert('Error updating password. Please try again.'); window.location.href='reset_password_form.php';</script>";
            exit;
        }
    }
}

// If we get here without any proper POST data, redirect to login
header("Location: login.php");
exit;
?>