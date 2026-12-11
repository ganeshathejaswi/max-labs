<?php
date_default_timezone_set('Asia/Kolkata');
// Database configuration
$host = 'localhost';
$username = 'root';  // Default XAMPP username
$password = '';      // Default XAMPP password (empty)
$database = 'maxlabs_db';

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8");
$conn->query("SET time_zone = '+05:30'");
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
