<?php
// config/database.php

define('DB_SERVER', 'db4free.net');
define('DB_USERNAME', 'alazibi'); // Change this to your database username
define('DB_PASSWORD', '0926443166');     // Change this to your database password
define('DB_NAME', 'alazibi'); // Change this to your database name

// Establish database connection
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if ($conn->connect_error) {
    // Log the error to a file (for production)
    error_log("Database connection failed: " . $conn->connect_error, 0);
    // Display a user-friendly message (for development/production)
    die("تعذر الاتصال بقاعدة البيانات. يرجى المحاولة لاحقًا.");
}

// Set character set to UTF-8 for proper Arabic display
$conn->set_charset("utf8mb4");

// Set default timezone for consistent timestamp handling (e.g., Africa/Tripoli for Libya)
date_default_timezone_set('Africa/Tripoli'); // Adjust as needed
?>