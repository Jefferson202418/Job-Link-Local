<?php
// Database configuration
$servername = "localhost";
$username = "root";
$password = ""; // Default XAMPP password is empty
$dbname = "joblinklocal";

// Create connection
$conn = new mysqli($servername, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if it doesn't exist
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
if ($conn->query($sql) === TRUE) {
    // Database created successfully or already exists
} else {
    echo "Error creating database: " . $conn->error;
}

// Select the database
$conn->select_db($dbname);

// Create users table
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    email VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    bio TEXT,
    location VARCHAR(100),
    job_title VARCHAR(100),
    company VARCHAR(100),
    profile_image VARCHAR(255),
    cv_file VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    // Table created successfully or already exists
} else {
    echo "Error creating users table: " . $conn->error;
}

// Create jobs table
$sql = "CREATE TABLE IF NOT EXISTS jobs (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    company VARCHAR(100) NOT NULL DEFAULT 'Local Olongapo Employer',
    positions INT(10) NOT NULL,
    location VARCHAR(100) DEFAULT 'Olongapo City',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    // Table created successfully or already exists
} else {
    echo "Error creating jobs table: " . $conn->error;
}

// Ensure older databases include the company column for company-based job feeds.
$companyColumnCheck = $conn->query("SHOW COLUMNS FROM jobs LIKE 'company'");
if ($companyColumnCheck && $companyColumnCheck->num_rows === 0) {
    $conn->query("ALTER TABLE jobs ADD COLUMN company VARCHAR(100) NOT NULL DEFAULT 'Local Olongapo Employer' AFTER title");
}

// Intentionally no sample jobs inserted.
// Keep this table fed with real Olongapo City records.

// Close connection
$conn->close();
?>