<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in as student
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    echo json_encode(['success' => false, 'error' => 'Not logged in as student']);
    exit;
}

// Database connection
$host = "localhost";
$username = "root";
$password = "";
$database = "school_d";

try {
    $conn = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Get student's class
    $stmt = $conn->prepare("SELECT class FROM students WHERE id = ? AND deleted = 0");
    $stmt->execute([$_SESSION['user_id']]);
    $class = $stmt->fetchColumn();

    if (!$class) {
        echo json_encode(['success' => false, 'error' => 'Class not found']);
        exit;
    }

    // Get attendance records for the student with formatted dates
    $query = "SELECT 
                DATE_FORMAT(sa.date, '%Y-%m-%d') as date,
                DATE_FORMAT(sa.start_time, '%H:%i') as start_time,
                DATE_FORMAT(sa.end_time, '%H:%i') as end_time,
                t.module,
                sa.status
              FROM student_attendance sa
              JOIN teachers t ON sa.teacher_id = t.id
              WHERE sa.student_id = ?
              ORDER BY sa.date DESC, sa.start_time DESC";

    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $attendance
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?> 