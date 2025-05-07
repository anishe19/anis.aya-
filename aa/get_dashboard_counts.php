<?php
header('Content-Type: application/json');
$host = "localhost";
$username = "root";
$password = "";
$database = "school_d";

try {
    $conn = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Nombre d'étudiants
    $students = $conn->query("SELECT COUNT(*) FROM students WHERE deleted = 0")->fetchColumn();

    // Nombre de professeurs
    $teachers = $conn->query("SELECT COUNT(*) FROM teachers WHERE deleted = 0")->fetchColumn();

    // Nombre de parents (on suppose 1 parent par élève, sinon adaptez selon votre table)
    $parents = $conn->query("SELECT COUNT(*) FROM students WHERE deleted = 0")->fetchColumn();

    echo json_encode([
        "success" => true,
        "students" => (int)$students,
        "teachers" => (int)$teachers,
        "parents" => (int)$parents
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "error" => $e->getMessage()
    ]);
}
