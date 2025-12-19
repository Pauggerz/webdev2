<?php
session_start();
include 'includes/db.php';

// Only allow access to admin and owner roles
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'owner'])) {
    echo "<style>
            body {
              font-family: Arial, sans-serif;
              background-color: #f2f2f2;
              display: flex;
              justify-content: center;
              align-items: center;
              height: 100vh;
              margin: 0;
            }
            .unauth-box {
              background: white;
              padding: 30px;
              border-radius: 10px;
              box-shadow: 0 0 10px rgba(0,0,0,0.1);
              text-align: center;
            }
          </style>
          <div class='unauth-box'>
            <h3>Unauthorized Access</h3>
            <a href='dashboard/dashboard.php'>Return to Dashboard</a>
          </div>";
    exit();
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = htmlspecialchars($_POST['username']);
    $email = htmlspecialchars($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    // Only admin can create owner accounts
    if ($_SESSION['role'] !== 'admin' && $role === 'owner') {
        echo "Only admin can create owner accounts.";
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $username, $email, $password, $role);

    if ($stmt->execute()) {
        echo "<script>alert('Account created successfully.');</script>";
    } else {
        echo "<script>alert('Error: " . $stmt->error . "');</script>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Create Staff Account</title>
  <link rel="stylesheet" href="css/styles.css">
  <style>
    body {
      font-family: Arial, sans-serif;
      background-color: #f9f9f9;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      margin: 0;
    }
    .register-box {
      background: white;
      padding: 40px;
      border-radius: 10px;
      box-shadow: 0 0 15px rgba(0,0,0,0.1);
      width: 100%;
      max-width: 400px;
    }
    .register-box h2 {
      margin-bottom: 20px;
      text-align: center;
    }
    input, select, button {
      width: 100%;
      padding: 10px;
      margin-top: 10px;
      border: 1px solid #ddd;
      border-radius: 5px;
      box-sizing: border-box;
    }
    button {
      background-color: #333;
      color: white;
      border: none;
      cursor: pointer;
    }
    .back-link {
      display: inline-block;
      margin-top: 15px;
      text-align: center;
      width: 100%;
    }
    .back-link a {
      color: #555;
      text-decoration: none;
      font-size: 14px;
    }
    .back-link a:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <div class="register-box">
    <h2>Create New User</h2>
    <form method="POST">
      <input type="text" name="username" placeholder="Username" required>
      <input type="email" name="email" placeholder="Email" required>
      <input type="password" name="password" placeholder="Password" required>
        <select name="role" required>
          <?php if ($_SESSION['role'] === 'admin'): ?>
            <option value="admin">Admin</option>
            <option value="owner">Owner</option>
          <?php endif; ?>
          <option value="manager">Manager</option>
          <option value="staff">Staff</option>
        </select>
      <button type="submit">Create Account</button>
    </form>
    <div class="back-link">
      <a href="dashboard/dashboard.php">← Back to Dashboard</a>
    </div>
  </div>
</body>
</html>
