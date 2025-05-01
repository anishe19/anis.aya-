<?php
session_start();

$host = "localhost";
$user = "root";
$password = "";
$dbname = "school_db";

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// L'email de l'administrateur que nous voulons mettre à jour
$admin_email = "at376371@gmail.com";
// Le nouveau mot de passe (à changer selon vos besoins)
$new_password = "admin123456";

// Hasher le nouveau mot de passe
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

// Mettre à jour le mot de passe dans la base de données
$stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ? AND role = 'admin'");
$stmt->bind_param("ss", $hashed_password, $admin_email);

if ($stmt->execute()) {
    echo "Le mot de passe a été mis à jour avec succès. <br>";
    echo "Email: " . $admin_email . "<br>";
    echo "Nouveau mot de passe: " . $new_password . "<br>";
    echo "<a href='login.html'>Retourner à la page de connexion</a>";
} else {
    echo "Erreur lors de la mise à jour du mot de passe: " . $conn->error;
}

$stmt->close();
$conn->close();
?> 