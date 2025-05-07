<?php
session_start();

// Debug session information
error_log("Session contents: " . print_r($_SESSION, true));

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "school_d";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Connection failed: ' . $e->getMessage()]);
    exit();
}

// Check if user is logged in as teacher
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    echo json_encode([
        'status' => 'error', 
        'message' => 'Please log in as a teacher to access messages'
    ]);
    exit();
}

// Get teacher's ID from session
$teacherId = $_SESSION['user_id'] ?? '';

if (empty($teacherId)) {
    echo json_encode([
        'status' => 'error', 
        'message' => 'Teacher ID not found in session'
    ]);
    exit();
}

try {
    // First verify if teacher exists
    $stmt = $conn->prepare("SELECT id, email FROM teachers WHERE id = :teacher_id");
    $stmt->bindParam(':teacher_id', $teacherId);
    $stmt->execute();
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$teacher) {
        echo json_encode([
            'status' => 'error', 
            'message' => 'Teacher not found in database'
        ]);
        exit();
    }

    // Get messages for this teacher using teacher_id
    $stmt = $conn->prepare("
        SELECT m.*, 
               CASE 
                   WHEN m.recipient_type = 'student' THEN s.full_name
                   WHEN m.recipient_type = 'parent' THEN p.full_name
                   WHEN m.recipient_type = 'admin' THEN 'Admin'
               END as sender_name
        FROM messages m
        LEFT JOIN students s ON m.sender_id = s.id AND m.recipient_type = 'student'
        LEFT JOIN parents p ON m.sender_id = p.id AND m.recipient_type = 'parent'
        WHERE m.recipient_id = :teacher_id 
        AND m.recipient_type = 'teacher'
        ORDER BY m.sent_date DESC
    ");
    
    $stmt->bindParam(':teacher_id', $teacherId);
    $stmt->execute();
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format messages for frontend
    $formattedMessages = array_map(function($msg) {
        return [
            'senderType' => ucfirst($msg['recipient_type']),
            'senderName' => $msg['sender_name'],
            'subject' => $msg['subject'],
            'message' => $msg['message_content'],
            'date' => date('Y-m-d', strtotime($msg['sent_date'])),
            'isRead' => (bool)$msg['is_read']
        ];
    }, $messages);

    echo json_encode(['status' => 'success', 'messages' => $formattedMessages]);

} catch(PDOException $e) {
    echo json_encode([
        'status' => 'error', 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?> 