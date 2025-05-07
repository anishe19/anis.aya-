<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    echo json_encode(['success' => false, 'error' => 'Not logged in as student']);
    exit;
}

$host = "localhost";
$username = "root";
$password = "";
$database = "school_d";

try {
    $conn = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $conn->prepare("SELECT class FROM students WHERE id = ? AND deleted = 0");
    $stmt->execute([$_SESSION['user_id']]);
    $class = $stmt->fetchColumn();

    if ($class) {
        echo json_encode(['success' => true, 'class' => $class]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Class not found']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}