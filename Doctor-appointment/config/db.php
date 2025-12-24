<?php
// Database configuration for XAMPP default
$servername = "localhost";
$username = "root";
$password = "";        // XAMPP default root password is empty
$database = "doctor_appointment";

// Create connection
$conn = new mysqli($servername, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Optional: set character set to UTF-8
$conn->set_charset("utf8");

