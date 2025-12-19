<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include 'db.php'; // assumes you have $conn already set up

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Fetch user by email
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $user = $result->fetch_assoc()) {
        // Check hashed password
        if (password_verify($password, $user['password'])) {
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // Redirect based on role
            switch ($user['role']) {
                case 'admin':
                case 'owner':
                    header("Location: ../dashboard/dashboard.php");
                    break;
                case 'manager':
                case 'staff':
                    header("Location: ../dashboard/dashboard.php");
                    break;
                default:
                    header("Location: ../index.php?error=Unknown role");
            }
            exit();
        } else {
            header("Location: ../index.php?error=Incorrect password");
            exit();
        }
    } else {
        header("Location: ../index.php?error=User not found");
        exit();
    }
} else {
    header("Location: ../index.php?error=Invalid request");
    exit();
}