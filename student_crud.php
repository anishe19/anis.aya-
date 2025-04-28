<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Add error logging
function logError($message) {
    error_log(date('Y-m-d H:i:s') . " - " . $message . "\n", 3, "teacher_errors.log");
}

// Ensure proper JSON response
function sendJsonResponse($status, $message, $data = null) {
    $response = [
        'status' => $status,
        'message' => $message
    ];
    if ($data !== null) {
        $response['data'] = $data;
    }
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Database connection
$host = "localhost";
$user = "root";
$password = "";
$dbname = "school_db";

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    logError("Database connection failed: " . $conn->connect_error);
    sendJsonResponse("error", "Connection failed: " . $conn->connect_error);
}

// Create tables if they don't exist
$createTeachersTable = "CREATE TABLE IF NOT EXISTS teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    module VARCHAR(50) NOT NULL,
    birth_date DATE NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(15) NOT NULL,
    password VARCHAR(100) NOT NULL,
    photo VARCHAR(255) DEFAULT 'default.jpg',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted TINYINT(1) DEFAULT 0
)";

$createTeacherClassesTable = "CREATE TABLE IF NOT EXISTS teacher_classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    class_name VARCHAR(10) NOT NULL,
    semester INT NOT NULL,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
)";

if (!$conn->query($createTeachersTable)) {
    logError("Failed to create teachers table: " . $conn->error);
    sendJsonResponse("error", "Failed to create teachers table: " . $conn->error);
}

if (!$conn->query($createTeacherClassesTable)) {
    logError("Failed to create teacher_classes table: " . $conn->error);
    sendJsonResponse("error", "Failed to create teacher_classes table: " . $conn->error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    logError("Received POST request: " . json_encode($_POST));
    if (isset($_FILES['photo'])) {
        logError("Photo upload info: " . json_encode($_FILES['photo']));
    }
    
    $action = $_POST["action"] ?? "";
    
    if ($action == "add" || $action == "update") {
        try {
            $id = $_POST["id"] ?? null;
            $firstName = trim($_POST["first_name"] ?? "");
            $lastName = trim($_POST["last_name"] ?? "");
            $module = trim($_POST["module"] ?? "");
            $birthDate = trim($_POST["birth_date"] ?? "");
            $email = trim($_POST["email"] ?? "");
            $phone = trim($_POST["phone"] ?? "");
            
            // Decode classes JSON with error checking
            $classesJson = $_POST["classes"] ?? "[]";
            logError("Received classes JSON: " . $classesJson);
            
            $classes = json_decode($classesJson, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                logError("JSON decode error: " . json_last_error_msg());
                throw new Exception("Invalid classes data: " . json_last_error_msg());
            }
            logError("Decoded classes: " . json_encode($classes));
            
            // Validate required fields
            if (empty($firstName) || empty($lastName) || empty($module) || 
                empty($birthDate) || empty($email) || empty($phone)) {
                throw new Exception("All fields are required");
            }

            // Check for duplicate teacher
            if ($action == "add") {
                $stmt = $conn->prepare("SELECT id FROM teachers WHERE first_name = ? AND last_name = ? AND birth_date = ?");
                if (!$stmt) {
                    throw new Exception("Prepare failed for duplicate check: " . $conn->error);
                }
                $stmt->bind_param("sss", $firstName, $lastName, $birthDate);
            } else if ($action == "update") {
                $stmt = $conn->prepare("SELECT id FROM teachers WHERE first_name = ? AND last_name = ? AND birth_date = ? AND id != ?");
                if (!$stmt) {
                    throw new Exception("Prepare failed for duplicate check: " . $conn->error);
                }
                $stmt->bind_param("sssi", $firstName, $lastName, $birthDate, $id);
            }
            if (!$stmt->execute()) {
                throw new Exception("Failed to check for duplicate teacher: " . $stmt->error);
            }
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                throw new Exception("A professor with the same name and birth date is already registered");
            }

            // Validate that at least one class is selected
            if (empty($classes)) {
                throw new Exception("Please select at least one class");
            }

            // Validate phone number format (10 digits)
            if (!preg_match("/^\d{10}$/", $phone)) {
                throw new Exception("Phone number must be 10 digits");
            }

            // Validate email format
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Invalid email format");
            }

    // Handle photo upload
            $photo = "default.jpg"; // Default photo
            if (isset($_FILES["photo"]) && $_FILES["photo"]["error"] == 0) {
                $targetDir = "uploads/";
                // Create uploads directory if it doesn't exist
                if (!file_exists($targetDir)) {
                    if (!mkdir($targetDir, 0777, true)) {
                        logError("Failed to create uploads directory");
                        throw new Exception("Failed to create uploads directory");
                    }
                    // Ensure proper permissions
                    chmod($targetDir, 0777);
                }
                
                // Log the upload attempt
                logError("Attempting to upload file: " . $_FILES["photo"]["name"]);
                
                $fileExtension = strtolower(pathinfo($_FILES["photo"]["name"], PATHINFO_EXTENSION));
                $allowedExtensions = ["jpg", "jpeg", "png"];
                
                if (!in_array($fileExtension, $allowedExtensions)) {
                    throw new Exception("Only JPG, JPEG & PNG files are allowed");
                }

                $photo = uniqid() . "." . $fileExtension;
                $targetFilePath = $targetDir . $photo;
                
                if (!move_uploaded_file($_FILES["photo"]["tmp_name"], $targetFilePath)) {
                    logError("Failed to move uploaded file to: " . $targetFilePath);
                    throw new Exception("Failed to upload photo");
                }
                
                // Log successful upload
                logError("Successfully uploaded photo to: " . $targetFilePath);
            } else if (isset($_FILES["photo"]) && $_FILES["photo"]["error"] != 4) { // 4 means no file was uploaded
                logError("Photo upload error: " . $_FILES["photo"]["error"]);
                throw new Exception("Error uploading photo: " . $_FILES["photo"]["error"]);
            }
            
            // Generate password
            $password = $firstName . $lastName . "*" . date("dmY", strtotime($birthDate));
            
            try {
                $conn->begin_transaction();
                
                if ($action == "add") {
                    // Insert teacher
                    $stmt = $conn->prepare("INSERT INTO teachers (first_name, last_name, module, birth_date, email, phone, password, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    if (!$stmt) {
                        throw new Exception("Prepare failed: " . $conn->error);
                    }
                    
                    $stmt->bind_param("ssssssss", $firstName, $lastName, $module, $birthDate, $email, $phone, $password, $photo);
                    
                    if (!$stmt->execute()) {
                        throw new Exception("Failed to insert teacher: " . $stmt->error);
                    }
                    
                    $teacherId = $conn->insert_id;
                    logError("Inserted teacher with ID: " . $teacherId);
                    
                    // Get and validate classes data
                    $classesJson = $_POST['classes'] ?? null;
                    logError("Received classes JSON: " . $classesJson);

                    if (!$classesJson) {
                        throw new Exception("No classes data provided");
                    }

                    try {
                        $classes = json_decode($classesJson, true);
                        if (json_last_error() !== JSON_ERROR_NONE) {
                            throw new Exception("Invalid classes JSON: " . json_last_error_msg());
                        }
                        logError("Decoded classes data: " . print_r($classes, true));
                    } catch (Exception $e) {
                        logError("JSON decode error: " . $e->getMessage());
                        throw new Exception("Failed to parse classes data: " . $e->getMessage());
                    }

                    if (!is_array($classes) || empty($classes)) {
                        throw new Exception("Classes must be a non-empty array");
                    }

                    // Start transaction for class insertion
                    $conn->begin_transaction();

                    try {
                        // Prepare the statement outside the loop
                        $stmt = $conn->prepare("INSERT INTO teacher_classes (teacher_id, class_name, semester) VALUES (?, ?, ?)");
                        if (!$stmt) {
                            throw new Exception("Failed to prepare class insertion statement: " . $conn->error);
                        }

                        foreach ($classes as $class) {
                            if (!isset($class['name']) || !isset($class['semester'])) {
                                throw new Exception("Invalid class data structure");
                            }

                            logError("Inserting class: " . print_r($class, true));
                            
                            if (!$stmt->bind_param("isi", $teacherId, $class['name'], $class['semester'])) {
                                throw new Exception("Failed to bind parameters for class: " . $stmt->error);
                            }
                            
                            if (!$stmt->execute()) {
                                throw new Exception("Failed to insert class: " . $stmt->error);
                            }
                        }

                        $stmt->close();
                        $conn->commit();
                        
                        sendJsonResponse("success", "Teacher added successfully");
                    } catch (Exception $e) {
                        $conn->rollback();
                        logError("Error in class insertion: " . $e->getMessage());
                        throw new Exception("Failed to save classes: " . $e->getMessage());
                    }
                } else {
                    // Update teacher
                    if (isset($_FILES["photo"]) && $_FILES["photo"]["error"] == 0) {
                        // New photo uploaded, update photo field
                        $stmt = $conn->prepare("UPDATE teachers SET first_name=?, last_name=?, module=?, birth_date=?, email=?, phone=?, password=?, photo=? WHERE id=?");
                        if (!$stmt) {
                            throw new Exception("Prepare failed: " . $conn->error);
                        }
                        $stmt->bind_param("ssssssssi", $firstName, $lastName, $module, $birthDate, $email, $phone, $password, $photo, $id);
                    } else {
                        // No new photo uploaded, keep existing photo
                        $stmt = $conn->prepare("UPDATE teachers SET first_name=?, last_name=?, module=?, birth_date=?, email=?, phone=?, password=? WHERE id=?");
                        if (!$stmt) {
                            throw new Exception("Prepare failed: " . $conn->error);
                        }
                        $stmt->bind_param("sssssssi", $firstName, $lastName, $module, $birthDate, $email, $phone, $password, $id);
                    }
                    if (!$stmt->execute()) {
                        throw new Exception("Failed to update teacher: " . $stmt->error);
                    }
                    
                    // Delete existing classes
                    $stmt = $conn->prepare("DELETE FROM teacher_classes WHERE teacher_id=?");
                    if (!$stmt) {
                        throw new Exception("Prepare failed for delete: " . $conn->error);
                    }
                    
                    $stmt->bind_param("i", $id);
                    if (!$stmt->execute()) {
                        throw new Exception("Failed to delete existing classes: " . $stmt->error);
                    }
                    
                    // Insert new classes
                    $stmt = $conn->prepare("INSERT INTO teacher_classes (teacher_id, class_name, semester) VALUES (?, ?, ?)");
                    if (!$stmt) {
                        throw new Exception("Prepare failed for classes: " . $conn->error);
                    }
                    
                    foreach ($classes as $class) {
                        if (!isset($class['name']) || !isset($class['semester'])) {
                            throw new Exception("Invalid class data structure");
                        }
                        $stmt->bind_param("isi", $id, $class['name'], $class['semester']);
                        if (!$stmt->execute()) {
                            throw new Exception("Failed to insert class: " . $stmt->error);
                        }
                    }
                    
                    $conn->commit();
                    sendJsonResponse("success", "Teacher updated successfully");
                }
                
            } catch (Exception $e) {
                $conn->rollback();
                logError("Database error: " . $e->getMessage());
                throw new Exception("Database error: " . $e->getMessage());
            }
            
        } catch (Exception $e) {
            logError("Error in teacher_crud.php: " . $e->getMessage());
            sendJsonResponse("error", $e->getMessage());
        }
    } else if ($action == "delete") {
        try {
            $id = intval($_POST["id"] ?? 0);
            if ($id <= 0) {
                throw new Exception("Invalid teacher ID");
            }

            $conn->begin_transaction();

            // Delete classes first (foreign key constraint)
            $stmt = $conn->prepare("DELETE FROM teacher_classes WHERE teacher_id = ?");
            if (!$stmt) {
                throw new Exception("Prepare failed for delete classes: " . $conn->error);
            }
            $stmt->bind_param("i", $id);
            if (!$stmt->execute()) {
                throw new Exception("Failed to delete teacher classes");
            }

            // Then delete the teacher
            $stmt = $conn->prepare("DELETE FROM teachers WHERE id = ?");
            if (!$stmt) {
                throw new Exception("Prepare failed for delete teacher: " . $conn->error);
            }
            $stmt->bind_param("i", $id);
            if (!$stmt->execute()) {
                throw new Exception("Failed to delete teacher");
            }

            $conn->commit();
            sendJsonResponse("success", "Teacher deleted successfully");

        } catch (Exception $e) {
            $conn->rollback();
            logError("Delete error: " . $e->getMessage());
            sendJsonResponse("error", $e->getMessage());
        }
    } else {
        sendJsonResponse("error", "Invalid action");
    }
} else if ($_SERVER["REQUEST_METHOD"] == "GET") {
    try {
        $query = "SELECT * FROM teachers WHERE deleted = 0 ORDER BY id DESC";
        $result = $conn->query($query);
        
        if (!$result) {
            throw new Exception("Failed to fetch teachers: " . $conn->error);
        }
        
        $teachers = [];
        while ($row = $result->fetch_assoc()) {
            // Get classes for this teacher
            $classQuery = "SELECT class_name, semester FROM teacher_classes WHERE teacher_id = ?";
            $stmt = $conn->prepare($classQuery);
            if (!$stmt) {
                throw new Exception("Failed to prepare class query: " . $conn->error);
            }
            
            $stmt->bind_param("i", $row['id']);
            if (!$stmt->execute()) {
                throw new Exception("Failed to fetch classes: " . $stmt->error);
            }
            
            $classResult = $stmt->get_result();
            $classes = [];
            while ($classRow = $classResult->fetch_assoc()) {
                $classes[] = $classRow;
            }
            
            $row['classes'] = $classes;
            // Handle photo path
            $row['photo'] = $row['photo'] === 'default.jpg' ? './user.png' : './uploads/' . $row['photo'];
            
            $teachers[] = $row;
        }
        
        // For GET requests, return the array directly
        echo json_encode($teachers);
        
    } catch (Exception $e) {
        logError("Error in GET request: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

$conn->close();
?>
