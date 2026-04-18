<?php
session_start();

// Check if the user has verified their email and nickname
if (!isset($_SESSION['reset_user_id']) || !isset($_SESSION['reset_email']) || !isset($_SESSION['reset_nickname'])) {
    echo "<script>alert('Please complete the verification process first.'); window.location.href = 'login.php';</script>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Reset Your Password</title>
  <link rel="stylesheet" href="login_style.css" />
  <script>
    function validatePasswords() {
      const newPassword = document.getElementById('new_password').value;
      const confirmPassword = document.getElementById('confirm_password').value;
      
      if (newPassword !== confirmPassword) {
        alert("Passwords do not match!");
        return false;
      }
      
      const passwordPattern = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/;
      if (!passwordPattern.test(newPassword)) {
        alert("Password must be at least 8 characters long, include an uppercase letter, a lowercase letter, a number, and a special character.");
        return false;
      }
      
      return true;
    }
  </script>
</head>
<body>
  <div class="image-section"></div>
  <div class="login-container">
    <div class="login-form">
      <h2>Set New Password</h2>
      <p>Hi <?php echo htmlspecialchars($_SESSION['reset_user_name']); ?>, please set your new password.</p>
      <p>Email: <strong><?php echo htmlspecialchars($_SESSION['reset_email']); ?></strong></p>
      
      <form action="reset_password.php" method="POST" onsubmit="return validatePasswords()">
        <label for="new_password">New Password:</label>
        <input type="password" id="new_password" name="new_password"
               pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&]).{8,}" required
               title="Must include uppercase, lowercase, number, and special character.">

        <label for="confirm_password">Confirm New Password:</label>
        <input type="password" id="confirm_password" name="confirm_password" required>

        <button type="submit" class="login-btn">Update Password</button>
      </form>
      <p><a href="login.php">Back to Login Page</a></p>
    </div>
  </div>
</body>
</html>