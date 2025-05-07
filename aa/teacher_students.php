<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
$host = "localhost";
$user = "root";
$password = "";
$dbname = "school_d";

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

// Get teacher ID from session (you'll need to implement session handling)
session_start();
error_log("Session data in teacher_students.php: " . print_r($_SESSION, true));

$teacherId = $_SESSION['user_id'] ?? null;
error_log("Teacher ID from session: " . ($teacherId ?? 'null'));

if (!$teacherId) {
    error_log("No teacher ID found in session. Session data: " . print_r($_SESSION, true));
    die(json_encode(["error" => "Teacher not logged in"]));
}

// Get classes taught by the teacher
$classesQuery = "SELECT class_name FROM teacher_classes WHERE teacher_id = ?";
$stmt = $conn->prepare($classesQuery);
$stmt->bind_param("i", $teacherId);
$stmt->execute();
$result = $stmt->get_result();

$classes = [];
while ($row = $result->fetch_assoc()) {
    $classes[] = $row['class_name'];
}

error_log("Classes found for teacher: " . implode(', ', $classes));

if (empty($classes)) {
    die(json_encode([]));
}

// Get students from those classes
$placeholders = str_repeat('?,', count($classes) - 1) . '?';
$studentsQuery = "SELECT * FROM students WHERE class IN ($placeholders)";
$stmt = $conn->prepare($studentsQuery);
$stmt->bind_param(str_repeat('s', count($classes)), ...$classes);
$stmt->execute();
$result = $stmt->get_result();

$students = [];
while ($row = $result->fetch_assoc()) {
    $students[] = [
        'id' => $row['id'],
        'name' => $row['first_name'] . ' ' . $row['last_name'],
        'class' => $row['class'],
        'email' => $row['email'],
        'dob' => $row['birth_date'],
        'phone' => $row['phone'] ?? null,
        'picture' => $row['photo'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($row['first_name'] . '+' . $row['last_name']) . '&background=4270f4&color=fff'
    ];
}

error_log("Number of students found: " . count($students));

echo json_encode($students);

$conn->close();
?> 