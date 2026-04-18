<?php
session_start();

// Check if the reset session is valid (email was provided)
if (!isset($_SESSION['reset_email'])) {
    echo "<script>alert('Please provide your email first.'); window.location.href = 'login.php';</script>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Forgot Password</title>
  <link rel="stylesheet" href="login_style.css" />
</head>
<body>
  <div class="image-section"></div>
  <div class="login-container">
    <div class="login-form">
      <h2>Reset Password</h2>
      <p>Enter your nickname to verify your identity.</p>
      <form action="reset_password.php" method="POST"> <br>
        <p>Email: <strong><?php echo htmlspecialchars($_SESSION['reset_email']); ?></strong></p>
        <label for="nickname">What is your nickname?</label>
        <input type="text" id="nickname" name="nickname"
               pattern="[A-Za-z0-9\s]{2,}" required
               title="Enter the nickname you used during registration.">
        <button type="submit" class="login-btn">Continue</button>
      </form>
      <p>Remember your password? <a href="login.php">Login here.</a></p>
    </div>
  </div>
</body>
</html>