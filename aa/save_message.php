<?php
// Connexion à la base de données
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "school_d";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Connection failed: ' . $e->getMessage()]);
    exit();
}

// Vérifier si la requête est de type POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Récupérer les données du formulaire
    $recipientType = $_POST['recipientType'] ?? '';
    $recipientEmail = $_POST['recipientEmail'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $message = $_POST['message'] ?? '';
    
    // Validation des données
    if (empty($recipientType) || empty($recipientEmail) || empty($subject) || empty($message)) {
        echo json_encode(['status' => 'error', 'message' => 'All fields are required']);
        exit();
    }

    try {
        // Récupérer l'ID de l'expéditeur (admin) - à adapter selon votre système d'authentification
        $senderId = 1; // ID de l'admin par défaut, à modifier selon votre système

        // Vérifier si l'email existe dans la table appropriée
        $table = ($recipientType === 'teacher') ? 'teachers' : 'students';
        $stmt = $conn->prepare("SELECT id FROM $table WHERE email = :email");
        $stmt->bindParam(':email', $recipientEmail);
        $stmt->execute();
        $recipient = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$recipient) {
            echo json_encode(['status' => 'error', 'message' => 'Email does not exist in the ' . $recipientType . 's table']);
            exit();
        }

        // Insérer le message dans la base de données
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, recipient_id, recipient_type, email, subject, message_content) 
                               VALUES (:sender_id, :recipient_id, :recipient_type, :email, :subject, :message_content)");
        
        $stmt->bindParam(':sender_id', $senderId);
        $stmt->bindParam(':recipient_id', $recipient['id']);
        $stmt->bindParam(':recipient_type', $recipientType);
        $stmt->bindParam(':email', $recipientEmail);
        $stmt->bindParam(':subject', $subject);
        $stmt->bindParam(':message_content', $message);
        
        $stmt->execute();

        echo json_encode(['status' => 'success', 'message' => 'Message sent successfully']);
    } catch(PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?> 