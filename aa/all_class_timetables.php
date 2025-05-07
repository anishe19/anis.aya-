<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "school_d";

try {
    $conn = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Récupérer toutes les classes distinctes
    $classes = $conn->query("SELECT DISTINCT class_name FROM timetable ORDER BY class_name")->fetchAll(PDO::FETCH_COLUMN);

    // Récupérer tous les créneaux horaires et jours
    $time_slots = $conn->query("SELECT DISTINCT time_slot FROM timetable ORDER BY time_slot")->fetchAll(PDO::FETCH_COLUMN);
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    echo "<!DOCTYPE html><html lang='en'><head>
    <meta charset='UTF-8'><title>All Classes Timetables</title>
    <link rel='stylesheet' href='log.css'>
    <style>
      table { margin-bottom: 40px; }
      th, td { padding: 8px 12px; }
      h2 { color: #0f2a65; margin-top: 40px; }
    </style>
    </head><body>
    <div class='main-content'>
    <h1>All Classes Timetables</h1>";

    foreach ($classes as $class) {
        echo "<h2>Class: $class</h2>";
        echo "<table border='1'><thead><tr><th>Time</th>";
        foreach ($days as $day) {
            echo "<th>$day</th>";
        }
        echo "</tr></thead><tbody>";

        foreach ($time_slots as $slot) {
            echo "<tr><td>$slot</td>";
            foreach ($days as $day) {
                $stmt = $conn->prepare("SELECT subject, teacher FROM timetable WHERE class_name = ? AND day = ? AND time_slot = ?");
                $stmt->execute([$class, $day, $slot]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    echo "<td>{$row['subject']}" . ($row['teacher'] ? "<br><small>{$row['teacher']}</small>" : "") . "</td>";
                } else {
                    echo "<td></td>";
                }
            }
            echo "</tr>";
        }
        echo "</tbody></table>";
    }

    echo "</div></body></html>";

} catch (PDOException $e) {
    echo "Erreur : " . $e->getMessage();
}
?>