<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
$host = "localhost";
$user = "root";
$password = "";
$dbname = "school_db";

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

// Start session to get teacher information
session_start();
$teacherId = $_SESSION['user_id'] ?? null;

if (!$teacherId) {
    die(json_encode(["error" => "Teacher not logged in"]));
}

// Get teacher's module
$moduleQuery = "SELECT module FROM teachers WHERE id = ?";
$stmt = $conn->prepare($moduleQuery);
$stmt->bind_param("i", $teacherId);
$stmt->execute();
$result = $stmt->get_result();
$teacher = $result->fetch_assoc();
$teacherModule = $teacher['module'];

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

if (empty($classes)) {
    die(json_encode([]));
}

// Handle POST request for saving grades
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {
        die(json_encode(["error" => "Invalid data"]));
    }

    $studentId = $data['student_id'];
    $grade = $data['grade'];

    // Validate grade
    if (!is_numeric($grade) || $grade < 0 || $grade > 20) {
        die(json_encode(["error" => "Invalid grade"]));
    }

    // Check if grade exists
    $checkQuery = "SELECT id FROM student_grades WHERE student_id = ? AND module = ?";
    $stmt = $conn->prepare($checkQuery);
    $stmt->bind_param("is", $studentId, $teacherModule);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Update existing grade
        $updateQuery = "UPDATE student_grades SET grade = ? WHERE student_id = ? AND module = ?";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bind_param("dis", $grade, $studentId, $teacherModule);
    } else {
        // Insert new grade
        $insertQuery = "INSERT INTO student_grades (student_id, module, grade) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($insertQuery);
        $stmt->bind_param("isd", $studentId, $teacherModule, $grade);
    }

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Grade saved successfully"]);
    } else {
        echo json_encode(["error" => "Failed to save grade"]);
    }
    exit;
}

// Get students with their grades
$placeholders = str_repeat('?,', count($classes) - 1) . '?';
$studentsQuery = "SELECT s.id, s.first_name, s.last_name, s.class, 
                 (SELECT grade FROM student_grades WHERE student_id = s.id AND module = ?) as grade
                 FROM students s 
                 WHERE s.class IN ($placeholders)";

$stmt = $conn->prepare($studentsQuery);
$types = "s" . str_repeat('s', count($classes));
$params = array_merge([$teacherModule], $classes);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$students = [];
while ($row = $result->fetch_assoc()) {
    $students[] = [
        'id' => $row['id'],
        'name' => $row['first_name'] . ' ' . $row['last_name'],
        'class' => $row['class'],
        'grade' => $row['grade'] ?? '-'
    ];
}

echo json_encode([
    'module' => $teacherModule,
    'students' => $students
]);

$conn->close();
?> 