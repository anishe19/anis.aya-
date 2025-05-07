<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
$host = "localhost";
$user = "root";
$password = "";
$dbname = "school_d";

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

// Create events table if it doesn't exist
$createEventsTable = "CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    event_date DATE NOT NULL,
    event_type VARCHAR(50) NOT NULL,
    description TEXT,
    recipients JSON NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if (!$conn->query($createEventsTable)) {
    die(json_encode(["error" => "Failed to create events table: " . $conn->error]));
}

// Handle different operations
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get':
        // Get all events
        $result = $conn->query("SELECT * FROM events ORDER BY event_date");
        $events = [];
        while ($row = $result->fetch_assoc()) {
            $events[] = [
                'id' => $row['id'],
                'title' => $row['title'],
                'start' => $row['event_date'],
                'allDay' => true,
                'description' => $row['description'],
                'type' => $row['event_type'],
                'recipients' => json_decode($row['recipients'], true),
                'className' => 'event-' . $row['event_type']
            ];
        }
        echo json_encode($events);
        break;

    case 'add':
        // Add new event
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!$data) {
            die(json_encode(["error" => "Invalid data"]));
        }

        $stmt = $conn->prepare("INSERT INTO events (title, event_date, event_type, description, recipients) VALUES (?, ?, ?, ?, ?)");
        $recipients = json_encode($data['recipients']);
        $stmt->bind_param("sssss", $data['title'], $data['start'], $data['type'], $data['description'], $recipients);
        
        if ($stmt->execute()) {
            echo json_encode([
                "success" => true,
                "id" => $conn->insert_id,
                "message" => "Event added successfully"
            ]);
        } else {
            echo json_encode(["error" => "Failed to add event: " . $stmt->error]);
        }
        break;

    case 'update':
        // Update existing event
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!$data || !isset($data['id'])) {
            die(json_encode(["error" => "Invalid data or missing event ID"]));
        }

        $stmt = $conn->prepare("UPDATE events SET title = ?, event_date = ?, event_type = ?, description = ?, recipients = ? WHERE id = ?");
        $recipients = json_encode($data['recipients']);
        $stmt->bind_param("sssssi", $data['title'], $data['start'], $data['type'], $data['description'], $recipients, $data['id']);
        
        if ($stmt->execute()) {
            echo json_encode([
                "success" => true,
                "message" => "Event updated successfully"
            ]);
        } else {
            echo json_encode(["error" => "Failed to update event: " . $stmt->error]);
        }
        break;

    case 'delete':
        // Delete event
        $id = $_GET['id'] ?? 0;
        
        if (!$id) {
            die(json_encode(["error" => "Missing event ID"]));
        }

        $stmt = $conn->prepare("DELETE FROM events WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            echo json_encode([
                "success" => true,
                "message" => "Event deleted successfully"
            ]);
        } else {
            echo json_encode(["error" => "Failed to delete event: " . $stmt->error]);
        }
        break;

    default:
        echo json_encode(["error" => "Invalid action"]);
}

$conn->close();
?> 