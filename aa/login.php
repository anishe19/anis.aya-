<?php
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Debug form submission
error_log("Form submitted: " . print_r($_POST, true));

// Database connection
$host = "localhost";
$username = "root";
$password = "";
$database = "school_d";

try {
    $conn = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Add deleted column to students table if it doesn't exist
    $conn->exec("ALTER TABLE students ADD COLUMN IF NOT EXISTS deleted TINYINT(1) DEFAULT 0");
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']); // Remove any whitespace
    $password = trim($_POST['password']); // Remove any whitespace
    $role = $_POST['role'];

    // Debug information
    error_log("Login attempt - Email: " . $email . ", Role: " . $role);

    // Admin login
    if ($role === 'admin') {
        error_log("Admin login attempt");
        error_log("Provided email: " . $email);
        error_log("Provided password: " . $password);
        
        $stmt = $conn->prepare("SELECT id, username, email, role, school_name, password FROM users WHERE email = ? AND role = 'admin'");
        $stmt->execute([$email]);
        
        if ($stmt->rowCount() > 0) {
            $admin = $stmt->fetch();
            // Check exact password match
            if ($password === $admin['password']) {
                $_SESSION['user_role'] = 'admin';
                $_SESSION['user_email'] = $email;
                $_SESSION['user_id'] = $admin['id'];
                $_SESSION['username'] = $admin['username'];
                $_SESSION['school_name'] = $admin['school_name'];
                header("Location: log.html");
                exit();
            } else {
                error_log("Admin password did not match");
                header("Location: login.html?error=invalid_admin");
                exit();
            }
        } else {
            error_log("Admin credentials did not match");
            header("Location: login.html?error=invalid_admin");
            exit();
        }
    }

    // Student login
    else if ($role === 'student') {
        $stmt = $conn->prepare("SELECT id, first_name, last_name, email, class, birth_date FROM students WHERE email = ? AND password = ? AND deleted = 0");
        $stmt->execute([$email, $password]);
        
        if ($stmt->rowCount() > 0) {
            $student = $stmt->fetch();
            $_SESSION['user_role'] = 'student';
            $_SESSION['user_email'] = $email;
            $_SESSION['user_id'] = $student['id'];
            $_SESSION['user_name'] = $student['first_name'] . ' ' . $student['last_name'];
            $_SESSION['user_class'] = $student['class'];
            header("Location: Eleve.html");
            exit();
        } else {
            header("Location: login.html?error=invalid_student");
            exit();
        }
    }

    // Teacher login
    else if ($role === 'teacher') {
        $stmt = $conn->prepare("SELECT id, first_name, last_name, email, module, birth_date FROM teachers WHERE email = ? AND password = ? AND deleted = 0");
        $stmt->execute([$email, $password]);
        
        if ($stmt->rowCount() > 0) {
            $teacher = $stmt->fetch();
            $_SESSION['user_role'] = 'teacher';
            $_SESSION['user_email'] = $email;
            $_SESSION['user_id'] = $teacher['id'];
            $_SESSION['user_name'] = $teacher['first_name'] . ' ' . $teacher['last_name'];
            $_SESSION['module'] = $teacher['module'];
            
            // Debug session
            error_log("Login successful - Session data: " . print_r($_SESSION, true));
            
            header("Location: homeprof.html");
            exit();
        } else {
            error_log("Login failed - No matching teacher found");
            header("Location: login.html?error=invalid_teacher");
            exit();
        }
    }

    // Parent login (using student credentials)
    else if ($role === 'parent') {
        $stmt = $conn->prepare("SELECT id, first_name, last_name, email, class FROM students WHERE email = ? AND password = ? AND deleted = 0");
        $stmt->execute([$email, $password]);
        
        if ($stmt->rowCount() > 0) {
            $student = $stmt->fetch();
            $_SESSION['user_role'] = 'parent';
            $_SESSION['user_email'] = $email;
            $_SESSION['student_id'] = $student['id'];
            $_SESSION['student_name'] = $student['first_name'] . ' ' . $student['last_name'];
            $_SESSION['student_class'] = $student['class'];
            header("Location: parents.html");
            exit();
    } else {
            header("Location: login.html?error=invalid_parent");
            exit();
        }
    }
}

// If something goes wrong, redirect back to login
header("Location: login.html?error=general");
exit();
?>
