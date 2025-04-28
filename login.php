<?php
session_start();
header('Content-Type: application/json');

$host = "localhost";
$user = "root";
$password = "";
$dbname = "school_db";

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die(json_encode(["status" => "error", "message" => "Connection failed: " . $conn->connect_error]));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $role = trim($_POST['role']);

    // Validation
    if (empty($email) || empty($password) || empty($role)) {
        echo json_encode(["status" => "error", "message" => "Tous les champs sont obligatoires"]);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(["status" => "error", "message" => "Format d'email invalide"]);
        exit;
    }

    $success = false;
    $redirect = '';

    switch ($role) {
        case 'admin':
            // Vérifier dans la table users pour l'admin
            $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'");
            if (!$stmt) {
                echo json_encode(["status" => "error", "message" => "Erreur de préparation de la requête"]);
                exit;
            }
            
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                echo json_encode([
                    "status" => "error",
                    "message" => "The user cannot access the platform"
                ]);
                exit;
            }

            $user = $result->fetch_assoc();
            
            // Vérifier si le mot de passe correspond
            if (!password_verify($password, $user['password'])) {
                echo json_encode([
                    "status" => "error",
                    "message" => "Incorrect password",
                    "field" => "password"
                ]);
                exit;
            }

            // Si tout est correct, on définit les variables de session et on redirige
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = 'admin';
            $_SESSION['email'] = $user['email'];
            $success = true;
            $redirect = 'log.html';
            break;

        case 'student':
            // Vérifier dans la table students
            $stmt = $conn->prepare("SELECT * FROM students WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $student = $result->fetch_assoc();
                if ($password !== $student['password']) {
                    echo json_encode([
                        "status" => "error",
                        "message" => "Incorrect password",
                        "field" => "password"
                    ]);
                    exit;
                }
                $success = true;
                $redirect = 'Eleve.html';
                $_SESSION['user_id'] = $student['id'];
                $_SESSION['role'] = 'student';
            }
            break;

        case 'teacher':
            // Vérifier dans la table teachers
            $stmt = $conn->prepare("SELECT * FROM teachers WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $teacher = $result->fetch_assoc();
                if ($password !== $teacher['password']) {
                    echo json_encode([
                        "status" => "error",
                        "message" => "Incorrect password",
                        "field" => "password"
                    ]);
                    exit;
                }
                $success = true;
                $redirect = 'homeprof.html';
                $_SESSION['user_id'] = $teacher['id'];
                $_SESSION['role'] = 'teacher';
            }
            break;

        case 'parent':
            // Vérifier dans la table students car les parents utilisent les informations de leurs enfants
            $stmt = $conn->prepare("SELECT * FROM students WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $student = $result->fetch_assoc();
                if ($password === $student['password']) {
                    $success = true;
                    $redirect = 'parents.html';
                    $_SESSION['user_id'] = $student['id'];
                    $_SESSION['role'] = 'parent';
                    $_SESSION['student_id'] = $student['id'];
                }
            }
            break;
    }

    if ($success) {
        echo json_encode([
            "status" => "success",
            "message" => "Connexion réussie",
            "redirect" => $redirect
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "The user cannot access the platform"
        ]);
    }
}

$conn->close();
?>
