<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'admin':
        case 'owner':
        case 'manager':
        case 'staff':
            header("Location: dashboard/dashboard.php");
            exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>5G Coffee Login</title>
  <link rel="stylesheet" href="css/styles.css">
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      margin: 0;
      padding: 0;
      background-image: url('https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=1950&q=80');
      background-size: cover;
      background-position: center;
      height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    .logo-title {
      display: flex;
      align-items: left;
      margin-top: 30px;
      margin-bottom: 10px;
      text-decoration: none;
      color: #4B3621;
    }

    .logo-title img {
      height: 50px;
      margin-right: 10px;
    }

    .site-name {
      font-size: 24px;
      font-weight: bold;
    }

    .login-box {
      background: rgba(255, 255, 255, 0.9);
      padding: 40px;
      border-radius: 15px;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
      backdrop-filter: blur(8px);
      width: 100%;
      max-width: 400px;
      margin-top: 10px;
    }

    h2 {
      text-align: center;
      margin-bottom: 20px;
      color: #4B3621;
    }

    input, button {
      display: block;
      width: 100%;
      margin: 10px 0;
      padding: 12px;
      font-size: 16px;
      border-radius: 8px;
      border: 1px solid #ccc;
      box-sizing: border-box; 
    }

    input:focus {
      outline: none;
      border-color: #4B3621;
    }

    button {
      background-color: #4B3621;
      color: white;
      font-weight: bold;
      transition: background-color 0.3s ease;
    }

    button:hover {
      background-color: #6B4F3B;
    }

    .error {
      color: red;
      text-align: center;
    }
  </style>
</head>
<body>

  <a href="../landingpage/landing_page.html" class="logo-title">
    <img src="landingpage/src/5G H LOGO.png" alt="5G Coffee Logo">
  </a>

  <div class="login-box">
    <h2>5G Coffee House POS</h2>
    <form method="POST" action="includes/auth.php">
      <input type="email" name="email" placeholder="Email" required />
      <input type="password" name="password" placeholder="Password" required />
      <button type="submit">Login</button>
    </form>
    <?php if (isset($_GET['error'])): ?>
      <p class="error"><?php echo htmlspecialchars($_GET['error']); ?></p>
    <?php endif; ?>
  </div>

</body>
</html>
