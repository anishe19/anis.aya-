<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = "localhost";
$user = "root";
$password = "";
$dbname = "school_db";

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Function to validate input
function validateInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Function to validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Function to validate phone number
function validatePhone($phone) {
    return preg_match('/^\d{10}$/', $phone);
}

// Function to validate date
function validateDate($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

// Insert new student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    // Validate and sanitize inputs
    $firstName = validateInput($_POST['first_name'] ?? '');
    $lastName = validateInput($_POST['last_name'] ?? '');
    $age = intval($_POST['age'] ?? 0);
    $class = validateInput($_POST['class'] ?? '');
    $birthDate = validateInput($_POST['birth_date'] ?? '');
    $email = validateInput($_POST['email'] ?? '');
    $phone = validateInput($_POST['phone'] ?? '');
    $password = validateInput($_POST['password'] ?? '');

    // Validate required fields
    if (empty($firstName) || empty($lastName) || empty($age) || empty($class) || 
        empty($birthDate) || empty($email) || empty($phone) || empty($password)) {
        echo json_encode(["status" => "error", "message" => "All fields are required"]);
        exit;
    }

    // Validate specific fields
    if (!validateEmail($email)) {
        echo json_encode(["status" => "error", "message" => "Invalid email format"]);
        exit;
    }

    if (!validatePhone($phone)) {
        echo json_encode(["status" => "error", "message" => "Phone number must be 10 digits"]);
        exit;
    }

    if (!validateDate($birthDate)) {
        echo json_encode(["status" => "error", "message" => "Invalid date format"]);
        exit;
    }

    if ($age < 5 || $age > 20) {
        echo json_encode(["status" => "error", "message" => "Age must be between 5 and 20"]);
        exit;
    }

    // Check for duplicates
    $stmt = $conn->prepare("SELECT * FROM students WHERE first_name = ? AND last_name = ? AND age = ? AND birth_date = ?");
    if (!$stmt) {
        echo json_encode(["status" => "error", "message" => "Database error: " . $conn->error]);
        exit;
    }
    
    $stmt->bind_param("ssis", $firstName, $lastName, $age, $birthDate);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo json_encode([
            "status" => "duplicate",
            "message" => "This student is already registered."
        ]);
        exit;
    }
    $stmt->close();

    // Handle photo upload
    $photoPath = "uploads/default.png";
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $targetDir = "uploads/";
        if (!is_dir($targetDir)) {
            if (!mkdir($targetDir, 0755, true)) {
                echo json_encode(["status" => "error", "message" => "Failed to create upload directory"]);
                exit;
            }
        }

        // Validate file type
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        $fileType = $_FILES['photo']['type'];
        if (!in_array($fileType, $allowedTypes)) {
            echo json_encode(["status" => "error", "message" => "Only JPG, PNG & GIF files are allowed"]);
            exit;
        }

        $fileName = basename($_FILES["photo"]["name"]);
        $targetFilePath = $targetDir . time() . "_" . $fileName;
        
        if (move_uploaded_file($_FILES["photo"]["tmp_name"], $targetFilePath)) {
            $photoPath = $targetFilePath;
        } else {
            echo json_encode(["status" => "error", "message" => "Failed to upload photo"]);
            exit;
        }
    }

    $stmt = $conn->prepare("INSERT INTO students (first_name, last_name, age, class, birth_date, email, phone, photo, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt) {
        echo json_encode(["status" => "error", "message" => "Database error: " . $conn->error]);
        exit;
    }
    
    $stmt->bind_param("ssissssss", $firstName, $lastName, $age, $class, $birthDate, $email, $phone, $photoPath, $password);
    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Student added successfully."]);
    } else {
        error_log("SQL Error: " . $stmt->error);
        echo json_encode(["status" => "error", "message" => "Database error occurred. Please try again."]);
    }
    $stmt->close();
    exit;
}

// Update student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'update') {
    // Validate and sanitize inputs
    $id = intval($_POST['id'] ?? 0);
    $firstName = validateInput($_POST['first_name'] ?? '');
    $lastName = validateInput($_POST['last_name'] ?? '');
    $age = intval($_POST['age'] ?? 0);
    $class = validateInput($_POST['class'] ?? '');
    $birthDate = validateInput($_POST['birth_date'] ?? '');
    $email = validateInput($_POST['email'] ?? '');
    $phone = validateInput($_POST['phone'] ?? '');
    $password = validateInput($_POST['password'] ?? '');

    // Validate required fields
    if ($id <= 0 || empty($firstName) || empty($lastName) || empty($age) || empty($class) || 
        empty($birthDate) || empty($email) || empty($phone) || empty($password)) {
        echo json_encode(["status" => "error", "message" => "All fields are required"]);
        exit;
    }

    // Validate specific fields
    if (!validateEmail($email)) {
        echo json_encode(["status" => "error", "message" => "Invalid email format"]);
        exit;
    }

    if (!validatePhone($phone)) {
        echo json_encode(["status" => "error", "message" => "Phone number must be 10 digits"]);
        exit;
    }

    if (!validateDate($birthDate)) {
        echo json_encode(["status" => "error", "message" => "Invalid date format"]);
        exit;
    }

    if ($age < 5 || $age > 20) {
        echo json_encode(["status" => "error", "message" => "Age must be between 5 and 20"]);
        exit;
    }

    $photoUpdate = "";
    $params = [$firstName, $lastName, $age, $class, $birthDate, $email, $phone, $password];

    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $targetDir = "uploads/";
        if (!is_dir($targetDir)) {
            if (!mkdir($targetDir, 0755, true)) {
                echo json_encode(["status" => "error", "message" => "Failed to create upload directory"]);
                exit;
            }
        }

        // Validate file type
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        $fileType = $_FILES['photo']['type'];
        if (!in_array($fileType, $allowedTypes)) {
            echo json_encode(["status" => "error", "message" => "Only JPG, PNG & GIF files are allowed"]);
            exit;
        }

        $fileName = basename($_FILES["photo"]["name"]);
        $targetFilePath = $targetDir . time() . "_" . $fileName;
        
        if (move_uploaded_file($_FILES["photo"]["tmp_name"], $targetFilePath)) {
            $photoUpdate = ", photo = ?";
            $params[] = $targetFilePath;
        } else {
            echo json_encode(["status" => "error", "message" => "Failed to upload photo"]);
            exit;
        }
    }

    $params[] = $id;
    $query = "UPDATE students SET first_name=?, last_name=?, age=?, class=?, birth_date=?, email=?, phone=?, password=?$photoUpdate WHERE id=?";
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        echo json_encode(["status" => "error", "message" => "Database error: " . $conn->error]);
        exit;
    }

    $types = str_repeat("s", count($params) - 1) . "i";
    $stmt->bind_param($types, ...$params);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Student updated successfully."]);
    } else {
        error_log("SQL Error: " . $stmt->error);
        echo json_encode(["status" => "error", "message" => "Database error occurred. Please try again."]);
    }
    $stmt->close();
    exit;
}

// Delete student (hard delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(["status" => "error", "message" => "Invalid student ID"]);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
    if (!$stmt) {
        echo json_encode(["status" => "error", "message" => "Database error: " . $conn->error]);
        exit;
    }
    
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Student deleted successfully."]);
    } else {
        error_log("SQL Error: " . $stmt->error);
        echo json_encode(["status" => "error", "message" => "Failed to delete student"]);
    }
    $stmt->close();
    exit;
}

// Return students
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $result = $conn->query("SELECT * FROM students");
    if (!$result) {
        echo json_encode(["status" => "error", "message" => "Database error: " . $conn->error]);
        exit;
    }
    
    $students = [];
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
    echo json_encode($students);
    exit;
}

$conn->close();
?>
