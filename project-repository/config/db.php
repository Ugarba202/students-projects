<?php
// =============================================
// Database Connection Configuration
// =============================================
// This file connects to the MySQL database
// using MySQLi extension.
// =============================================

// Database credentials
$db_host = 'localhost';
$db_user = 'root';         // Default XAMPP user
$db_pass = '';             // Default XAMPP has no password
$db_name = 'project_repo';

// Create connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set character set to utf8mb4
$conn->set_charset("utf8mb4");
?>
