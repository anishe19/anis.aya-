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

// Start session to get teacher information
session_start();
$teacherId = $_SESSION['user_id'] ?? null;

if (!$teacherId) {
    die(json_encode(["error" => "Teacher not logged in"]));
}

// Get teacher's module and name
$moduleQuery = "SELECT t.module, t.first_name, t.last_name 
                FROM teachers t 
                WHERE t.id = ?";
$stmt = $conn->prepare($moduleQuery);
$stmt->bind_param("i", $teacherId);
$stmt->execute();
$result = $stmt->get_result();
$teacher = $result->fetch_assoc();
$teacherModule = $teacher['module'];
$teacherName = $teacher['first_name'] . ' ' . $teacher['last_name'];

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
        die(json_encode(["error" => "Invalid data: " . json_last_error_msg()]));
    }

    $studentId = $data['student_id'] ?? null;
    $grade = $data['grade'] ?? null;

    if (!$studentId || $grade === null) {
        die(json_encode(["error" => "Missing required fields"]));
    }

    // Validate grade
    if (!is_numeric($grade) || $grade < 0 || $grade > 20) {
        die(json_encode(["error" => "Invalid grade value"]));
    }

    // Vérifier si la table student_grades existe
    $checkTableQuery = "SHOW TABLES LIKE 'student_grades'";
    $tableResult = $conn->query($checkTableQuery);
    if ($tableResult->num_rows === 0) {
        die(json_encode(["error" => "Table student_grades does not exist"]));
    }

    // Vérifier la structure de la table
    $describeQuery = "DESCRIBE student_grades";
    $describeResult = $conn->query($describeQuery);
    if (!$describeResult) {
        die(json_encode(["error" => "Failed to describe table: " . $conn->error]));
    }

    // Check if grade exists
    $checkQuery = "SELECT id FROM student_grades WHERE student_id = ? AND module = ?";
    $stmt = $conn->prepare($checkQuery);
    if (!$stmt) {
        die(json_encode([
            "error" => "Prepare failed: " . $conn->error,
            "query" => $checkQuery,
            "params" => ["student_id" => $studentId, "module" => $teacherModule]
        ]));
    }
    
    $stmt->bind_param("is", $studentId, $teacherModule);
    if (!$stmt->execute()) {
        die(json_encode(["error" => "Execute failed: " . $stmt->error]));
    }
    
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Update existing grade
        $updateQuery = "UPDATE student_grades SET grade = ?, updated_at = CURRENT_TIMESTAMP WHERE student_id = ? AND module = ?";
        $stmt = $conn->prepare($updateQuery);
        if (!$stmt) {
            die(json_encode([
                "error" => "Prepare failed: " . $conn->error,
                "query" => $updateQuery,
                "params" => ["grade" => $grade, "student_id" => $studentId, "module" => $teacherModule]
            ]));
        }
        $stmt->bind_param("dis", $grade, $studentId, $teacherModule);
    } else {
        // Insert new grade
        $insertQuery = "INSERT INTO student_grades (student_id, module, grade, created_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP)";
        $stmt = $conn->prepare($insertQuery);
        if (!$stmt) {
            die(json_encode([
                "error" => "Prepare failed: " . $conn->error,
                "query" => $insertQuery,
                "params" => ["student_id" => $studentId, "module" => $teacherModule, "grade" => $grade]
            ]));
        }
        $stmt->bind_param("isd", $studentId, $teacherModule, $grade);
    }

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Grade saved successfully"]);
    } else {
        echo json_encode(["error" => "Failed to save grade: " . $stmt->error]);
    }
    exit;
}

// Get students with their grades
$placeholders = str_repeat('?,', count($classes) - 1) . '?';
$studentsQuery = "SELECT s.id, s.first_name, s.last_name, s.class, 
                 (SELECT grade FROM student_grades WHERE student_id = s.id AND module = ?) as grade,
                 (SELECT updated_at FROM student_grades WHERE student_id = s.id AND module = ?) as last_updated
                 FROM students s 
                 WHERE s.class IN ($placeholders)
                 ORDER BY s.class, s.last_name, s.first_name";

$stmt = $conn->prepare($studentsQuery);
$types = "ss" . str_repeat('s', count($classes));
$params = array_merge([$teacherModule, $teacherModule], $classes);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$students = [];
while ($row = $result->fetch_assoc()) {
    $students[] = [
        'id' => $row['id'],
        'name' => $row['first_name'] . ' ' . $row['last_name'],
        'class' => $row['class'],
        'grade' => $row['grade'] ?? '-',
        'last_updated' => $row['last_updated'] ?? null
    ];
}

echo json_encode([
    'module' => $teacherModule,
    'teacher_name' => $teacherName,
    'students' => $students
]);

$conn->close();
?> 