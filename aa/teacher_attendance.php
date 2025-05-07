<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session and check if teacher is logged in
session_start();
if (!isset($_SESSION['user_role'])) {
    error_log('Session user_role not set');
}
if (!isset($_SESSION['user_id'])) {
    error_log('Session user_id not set');
}
// if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'teacher') {
//     http_response_code(401);
//     echo json_encode(['error' => 'Unauthorized access']);
//     exit;
// }

// Database connection
$host = "localhost";
$user = "root";
$password = "";
$dbname = "school_d";

try {
    $conn = new mysqli($host, $user, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}

// Get teacher ID from session
$teacherId = $_SESSION['user_id'];

// Handle GET request - Fetch attendance data
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
        
        // First get all students taught by this teacher
        $studentsQuery = "
            SELECT DISTINCT s.id, s.first_name, s.last_name, s.class
            FROM students s
            JOIN teacher_classes tc ON s.class = tc.class_name
            WHERE tc.teacher_id = ?
            ORDER BY s.class, s.first_name, s.last_name";
            
        $stmt = $conn->prepare($studentsQuery);
        if (!$stmt) {
            throw new Exception("Failed to prepare students query: " . $conn->error);
        }
        
        $stmt->bind_param("i", $teacherId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $students = [];
        while ($row = $result->fetch_assoc()) {
            // Get attendance status for this student on the specified date
            $attendanceQuery = "
                SELECT status, start_time, end_time 
                FROM student_attendance 
                WHERE student_id = ? AND teacher_id = ? AND date = ?";
                
            $attendanceStmt = $conn->prepare($attendanceQuery);
            $attendanceStmt->bind_param("iis", $row['id'], $teacherId, $date);
            $attendanceStmt->execute();
            $attendanceResult = $attendanceStmt->get_result();
            $attendance = $attendanceResult->fetch_assoc();
            
            $students[] = [
                'id' => $row['id'],
                'fullName' => $row['first_name'] . ' ' . $row['last_name'],
                'class' => $row['class'],
                'status' => $attendance ? $attendance['status'] : '',
                'time' => $attendance ? ($attendance['start_time'] . ' - ' . $attendance['end_time']) : '',
                'date' => $date
            ];
            
            $attendanceStmt->close();
        }
        
        echo json_encode($students);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

// Handle POST request - Save attendance data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get JSON data from request body
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        
        if (!$data || !is_array($data)) {
            throw new Exception("Invalid data format");
        }
        
        $conn->begin_transaction();
        
        foreach ($data as $record) {
            // Validate required fields
            if (!isset($record['student_id']) || !isset($record['status']) || 
                !isset($record['start_time']) || !isset($record['end_time'])) {
                throw new Exception("Missing required fields");
            }
            
            // Validate status
            $validStatuses = ['Present', 'Absent', 'Late'];
            if (!in_array($record['status'], $validStatuses)) {
                throw new Exception("Invalid status value");
            }
            
            // Check if record exists
            $checkQuery = "
                SELECT id FROM student_attendance 
                WHERE student_id = ? AND teacher_id = ? AND date = ?";
                
            $checkStmt = $conn->prepare($checkQuery);
            $checkStmt->bind_param("iis", $record['student_id'], $teacherId, $record['date']);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            
            if ($checkResult->num_rows > 0) {
                // Update existing record
                $updateQuery = "
                    UPDATE student_attendance 
                    SET status = ?, start_time = ?, end_time = ? 
                    WHERE student_id = ? AND teacher_id = ? AND date = ?";
                    
                $updateStmt = $conn->prepare($updateQuery);
                $updateStmt->bind_param(
                    "sssiss", 
                    $record['status'],
                    $record['start_time'],
                    $record['end_time'],
                    $record['student_id'],
                    $teacherId,
                    $record['date']
                );
                
                if (!$updateStmt->execute()) {
                    throw new Exception("Failed to update attendance record");
                }
                
            } else {
                // Insert new record
                $insertQuery = "
                    INSERT INTO student_attendance 
                    (student_id, teacher_id, date, status, start_time, end_time) 
                    VALUES (?, ?, ?, ?, ?, ?)";
                    
                $insertStmt = $conn->prepare($insertQuery);
                $insertStmt->bind_param(
                    "iissss", 
                    $record['student_id'],
                    $teacherId,
                    $record['date'],
                    $record['status'],
                    $record['start_time'],
                    $record['end_time']
                );
                
                if (!$insertStmt->execute()) {
                    throw new Exception("Failed to insert attendance record");
                }
            }
        }
        
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Attendance records saved successfully']);
        
    } catch (Exception $e) {
        $conn->rollback();
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

$conn->close();
?>
