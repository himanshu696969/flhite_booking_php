<?php
// First, connect to MySQL without selecting a database
$host = "localhost";
$user = "root";
$pass = "";

$conn = mysqli_connect($host, $user, $pass);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Create database
$sql_create_db = "CREATE DATABASE IF NOT EXISTS my_db";
if (mysqli_query($conn, $sql_create_db)) {
    echo "✅ Database 'my_db' created successfully (or already exists)<br>";
} else {
    echo "❌ Error creating database: " . mysqli_error($conn);
}

mysqli_close($conn);

// Now connect to the database and run setup
echo "<br>Now running setup_database.php...<br>";
include 'setup_database.php';
?>
