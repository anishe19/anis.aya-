<?php
session_start();

$host = "localhost";
$user = "root";
$password = "";
$dbname = "school_d";

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create users table if it doesn't exist
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL,
    school_name VARCHAR(100) NOT NULL
)";

if ($conn->query($sql) === TRUE) {
    echo "Users table created successfully<br>";
} else {
    echo "Error creating table: " . $conn->error . "<br>";
}

// Delete existing admin user
$stmt = $conn->prepare("DELETE FROM users WHERE email = ?");
$admin_email = "at376371@gmail.com";
$stmt->bind_param("s", $admin_email);
$stmt->execute();

// Insert the admin user with exact credentials
$username = "Admin";
$email = "at376371@gmail.com";
$password = "ayatalhi";  // Store the password as is, without hashing
$role = "admin";
$school_name = "A-Education";

$stmt = $conn->prepare("INSERT INTO users (username, email, password, role, school_name) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $username, $email, $password, $role, $school_name);

if ($stmt->execute()) {
    echo "Admin user created successfully with these credentials:<br>";
    echo "Username: " . $username . "<br>";
    echo "Email: " . $email . "<br>";
    echo "Password: " . $password . "<br>";
    echo "Role: " . $role . "<br>";
    echo "School: " . $school_name . "<br>";
    
    // Verify the user was created
    $check = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $result = $check->get_result();
    if ($row = $result->fetch_assoc()) {
        echo "<br>Verification - User found in database:<br>";
        echo "Username: " . $row['username'] . "<br>";
        echo "Email: " . $row['email'] . "<br>";
        echo "Password: " . $row['password'] . "<br>";
        echo "Role: " . $row['role'] . "<br>";
        echo "School: " . $row['school_name'] . "<br>";
    }
} else {
    echo "Error creating admin user: " . $conn->error;
}

$stmt->close();
$conn->close();

echo "<br><a href='login.html'>Return to login page</a>";
?> 