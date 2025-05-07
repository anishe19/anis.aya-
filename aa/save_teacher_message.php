<?php
session_start();

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "school_d";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Ensure recipient_type column exists
    $conn->exec("ALTER TABLE messages ADD COLUMN IF NOT EXISTS recipient_type VARCHAR(50) AFTER recipient_id");
} catch(PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Connection failed: ' . $e->getMessage()]);
    exit();
}

// Check if user is logged in as teacher
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'teacher') {
    echo json_encode(['status' => 'error', 'message' => 'Please log in as a teacher to send messages']);
    exit();
}

// Get teacher's ID from session
$teacherId = $_SESSION['user_id'] ?? '';

if (empty($teacherId)) {
    echo json_encode(['status' => 'error', 'message' => 'Teacher ID not found in session']);
    exit();
}

// Check if it's a POST request
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $recipientType = $_POST['recipientType'] ?? '';
    $recipientEmail = $_POST['recipientEmail'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $message = $_POST['message'] ?? '';
    
    // Validate data
    if (empty($recipientType) || empty($recipientEmail) || empty($subject) || empty($message)) {
        echo json_encode(['status' => 'error', 'message' => 'All fields are required']);
        exit();
    }

    try {
        // Debug log
        error_log("Recipient Type: " . $recipientType);
        error_log("Recipient Email: " . $recipientEmail);

        // Verify if recipient exists in the appropriate table
        if ($recipientType === 'parent') {
            // For parents, check the students table
            $stmt = $conn->prepare("SELECT id FROM students WHERE email = :email");
            $stmt->bindParam(':email', $recipientEmail);
        } else {
            // For admin, check the users table
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = :email AND role = 'admin'");
            $stmt->bindParam(':email', $recipientEmail);
        }
        $stmt->execute();
        $recipient = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$recipient) {
            echo json_encode(['status' => 'error', 'message' => 'Email does not exist in the ' . $recipientType . 's table']);
            exit();
        }

        // Insert message into database
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, recipient_id, recipient_type, email, subject, message_content, sent_date) 
                               VALUES (:sender_id, :recipient_id, :recipient_type, :email, :subject, :message_content, NOW())");
        
        $stmt->bindParam(':sender_id', $teacherId);
        $stmt->bindParam(':recipient_id', $recipient['id']);
        $stmt->bindParam(':recipient_type', $recipientType);
        $stmt->bindParam(':email', $recipientEmail);
        $stmt->bindParam(':subject', $subject);
        $stmt->bindParam(':message_content', $message);
        
        // Debug log before execution
        error_log("Inserting message with recipient_type: " . $recipientType);
        
        $stmt->execute();

        // Debug log after execution
        error_log("Message inserted successfully");

        echo json_encode(['status' => 'success', 'message' => 'Message sent successfully']);
    } catch(PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?> 