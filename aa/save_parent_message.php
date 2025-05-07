<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set proper headers for JSON response
header('Content-Type: application/json');

// Debug session
error_log("Session contents: " . print_r($_SESSION, true));

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "school_d";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    error_log("Database connection successful");
} catch(PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Connection failed: ' . $e->getMessage()]);
    exit();
}

// Check if user is logged in as parent
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'parent') {
    error_log("User not logged in as parent. Session role: " . ($_SESSION['user_role'] ?? 'not set'));
    echo json_encode(['status' => 'error', 'message' => 'Please log in as a parent to send messages']);
    exit();
}

// Get parent's ID from session
$parentId = $_SESSION['user_id'] ?? '';
error_log("Parent ID from session: " . $parentId);

if (empty($parentId)) {
    error_log("Parent ID not found in session");
    echo json_encode(['status' => 'error', 'message' => 'Parent ID not found in session']);
    exit();
}

// Check if it's a POST request
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Debug POST data
    error_log("POST data: " . print_r($_POST, true));

    // Get form data
    $recipientType = $_POST['recipientType'] ?? '';
    $recipientName = $_POST['recipientName'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $message = $_POST['message'] ?? '';
    
    // Validate data
    if (empty($recipientType) || empty($recipientName) || empty($subject) || empty($message)) {
        error_log("Missing required fields");
        echo json_encode(['status' => 'error', 'message' => 'All fields are required']);
        exit();
    }

    try {
        // Debug log
        error_log("Processing message for recipient type: " . $recipientType);
        error_log("Recipient identifier: " . $recipientName);

        // Verify if recipient exists in the appropriate table
        if (strtolower($recipientType) === 'teacher') {
            // For teachers, check the teachers table by email
            $stmt = $conn->prepare("SELECT id, email FROM teachers WHERE email = :email");
            $stmt->bindParam(':email', $recipientName);
        } else if (strtolower($recipientType) === 'admin') {
            // For admin, check the users table by email
            $stmt = $conn->prepare("SELECT id, email FROM users WHERE email = :email AND role = 'admin'");
            $stmt->bindParam(':email', $recipientName);
        } else {
            error_log("Invalid recipient type: " . $recipientType);
            echo json_encode(['status' => 'error', 'message' => 'Invalid recipient type']);
            exit();
        }

        $stmt->execute();
        $recipient = $stmt->fetch(PDO::FETCH_ASSOC);
        error_log("Recipient query result: " . print_r($recipient, true));

        if (!$recipient) {
            $errorMessage = strtolower($recipientType) === 'teacher' 
                ? 'Teacher not found. Please check the email.' 
                : 'Admin not found. Please check the email.';
            error_log($errorMessage);
            echo json_encode(['status' => 'error', 'message' => $errorMessage]);
            exit();
        }

        // Insert message into database
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, recipient_id, recipient_type, email, subject, message_content, sent_date) 
                               VALUES (:sender_id, :recipient_id, :recipient_type, :email, :subject, :message_content, NOW())");
        
        $stmt->bindParam(':sender_id', $parentId);
        $stmt->bindParam(':recipient_id', $recipient['id']);
        $stmt->bindParam(':recipient_type', strtolower($recipientType));
        $stmt->bindParam(':email', $recipient['email']);
        $stmt->bindParam(':subject', $subject);
        $stmt->bindParam(':message_content', $message);
        
        error_log("Attempting to insert message");
        $stmt->execute();
        error_log("Message inserted successfully");

        echo json_encode(['status' => 'success', 'message' => 'Message sent successfully']);
    } catch(PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    } catch(Exception $e) {
        error_log("General error: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    error_log("Invalid request method: " . $_SERVER["REQUEST_METHOD"]);
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?> 