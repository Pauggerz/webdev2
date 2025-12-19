<?php
$host = "sql210.infinityfree.com";
$user = "if0_40720136";
$password = "sA2yas3NcJCXoO"; // or use your XAMPP MySQL password if set
$dbname = "if0_40720136_webdev2"; // <-- use your actual DB name

$conn = new mysqli($host, $user, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>