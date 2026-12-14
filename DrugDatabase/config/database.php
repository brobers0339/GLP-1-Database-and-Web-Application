
<?php

$servername = "127.0.0.1";
$username = "root";
$password = "";
$database = "drug_database";
$port = 3307;

// Establish database connection
$conn = new mysqli(
    $servername,
    $username,
    $password,
    $database,
    $port
);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed: "
        . $conn->connect_error);
}

// Set character encoding
$conn->set_charset("utf8mb4");

?>
