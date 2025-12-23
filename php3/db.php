<?php
$host = "localhost";
$user = "root";   // XAMPP default
$pass = "";       // No password in XAMPP
$db = "my_db";

$conn = mysqli_connect($host, $user, $pass, $db);

// If connection fails:
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>
