<?php
session_start();
header('Content-Type: application/json');

// Vérifier si l'utilisateur est connecté en tant qu'étudiant
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'teacher') {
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
    $teacher_id = $_SESSION['user_id'];
    
    // Requête pour récupérer les informations de l'étudiant
    $stmt = $conn->prepare("SELECT first_name, last_name, email, phone, photo, module, birth_date FROM teachers WHERE id = ?");
    $stmt->execute([$teacher_id]);
    
    if ($stmt->rowCount() > 0) {
        $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode([
            'success' => true,
            'data' => [
                'first_name' => $teacher['first_name'],
                'last_name' => $teacher['last_name'],
                'email' => $teacher['email'],
                'phone' => $teacher['phone'],
                'photo' => $teacher['photo'] ?: 'uploads/user.png',
                'module' => $teacher['module'],
                'birth_date' => $teacher['birth_date']
            ]
        ]);
    } else {
        echo json_encode(['error' => 'teacher not found']);
    }
} catch(PDOException $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?> 