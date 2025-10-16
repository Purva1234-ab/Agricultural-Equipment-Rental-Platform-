<?php
$servername = "localhost";
$username = "Project"; // default for XAMPP
$password = "root";     // default for XAMPP
$dbname = "agri_rent"; // your database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
