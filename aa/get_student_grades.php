

<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['email'])) {
    echo json_encode(['error' => 'No email in session']);
    exit;
}

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'error' => 'User not logged in'
    ]);
    exit();
}

// Configuration de la base de données
$host = 'localhost';
$dbname = 'school_d';
$username = 'root';
$password = '';

try {
    // Connexion à la base de données
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Vérifier si l'ID de l'étudiant est bien défini
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        echo json_encode([
            'success' => false,
            'error' => 'Student ID not found in session'
        ]);
        exit();
    }

    // Récupérer l'ID de l'étudiant connecté
    $student_id = $_SESSION['user_id'];

    // Vérifier si l'étudiant existe dans la base de données
    $checkStudent = $pdo->prepare("SELECT COUNT(*) FROM students WHERE id = :student_id");
    $checkStudent->bindParam(':student_id', $student_id, PDO::PARAM_INT);
    $checkStudent->execute();
    
    if ($checkStudent->fetchColumn() == 0) {
        echo json_encode([
            'success' => false,
            'error' => 'Student not found in database'
        ]);
        exit();
    }

    // Définir les coefficients pour chaque module
    $moduleCoefficients = [
        'Mathematics' => 4,
        'Physics' => 3,
        'Science' => 3,
        'Arabic' => 4,
        'French' => 4,
        'English' => 4,
        'History' => 2,
        'Geography' => 2,
        'Islamic Education' => 2,
        'Art Education' => 1,
        'Computer Science' => 1
    ];

    // Requête pour récupérer les notes de l'étudiant
    $query = "SELECT module, COALESCE(grade, '-') as grade 
              FROM student_grades 
              WHERE student_id = :student_id 
              ORDER BY module";

    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':student_id', $student_id, PDO::PARAM_INT);
    $stmt->execute();
    $grades = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Créer un tableau associatif des notes
    $gradesMap = [];
    foreach ($grades as $grade) {
        $gradesMap[$grade['module']] = $grade['grade'];
    }

    // Combiner les modules avec leurs notes et coefficients
    $result = [];
    $totalCoefficient = 0;
    $weightedSum = 0;
    $allModulesFilled = true;

    foreach ($moduleCoefficients as $module => $coefficient) {
        $grade = $gradesMap[$module] ?? '-';
        $result[] = [
            'module' => $module,
            'grade' => $grade,
            'coefficient' => $coefficient
        ];

        // Calculer la moyenne pondérée si la note existe
        if ($grade !== '-') {
            $totalCoefficient += $coefficient;
            $weightedSum += ($grade * $coefficient);
        } else {
            $allModulesFilled = false;
        }
    }

    // Calculer la moyenne finale
    $average = $allModulesFilled ? round($weightedSum / $totalCoefficient, 2) : null;

    // Retourner les données au format JSON
    echo json_encode([
        'success' => true,
        'grades' => $result,
        'average' => $average,
        'allModulesFilled' => $allModulesFilled,
        'totalCoefficient' => array_sum($moduleCoefficients) // Total des coefficients (30)
    ]);

} catch(PDOException $e) {
    // En cas d'erreur, retourner un message d'erreur détaillé
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage(),
        'details' => [
            'code' => $e->getCode(),
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]
    ]);
}
?> 