<?php
session_start();
header('Content-Type: application/json');

// Vérifier si l'utilisateur est connecté en tant qu'étudiant
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'student') {
    echo json_encode(['error' => 'Unauthorized access']);
    exit();
}

// Connexion à la base de données
$host = "localhost";
$username = "root";
$password = "";
$database = "school_d";

try {
    $conn = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Récupérer l'ID de l'étudiant depuis la session
    $student_id = $_SESSION['user_id'];
    
    // Requête pour récupérer le nom de l'étudiant
    $stmt = $conn->prepare("SELECT first_name, last_name FROM students WHERE id = ?");
    $stmt->execute([$student_id]);
    
    if ($stmt->rowCount() > 0) {
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode([
            'success' => true,
            'name' => $student['first_name'] . ' ' . $student['last_name']
        ]);
    } else {
        echo json_encode(['error' => 'Student not found']);
    }
} catch(PDOException $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?> 