<?php
// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "web2";

// Initialize variables
$successMessage = "";
$errorMessage = "";
$eventCounts = [];
$popupMessage = "";

// Create database connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// If form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $studentName = $_POST['studentName'];
    $eventTitle = $_POST['eventTitle'];
    $eventType = $_POST['eventType'];
    $eventDescription = $_POST['eventDescription'];
    $eventTags = $_POST['eventTags'];
    $startDateTime = $_POST['startDateTime'];
    $endDateTime = $_POST['endDateTime'];
    $eventVenue = $_POST['eventVenue'];

    // Insert new event with student name
    $stmt = $conn->prepare("INSERT INTO events (student_name, event_title, event_type, description, tags, start_datetime, end_datetime, venue) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssss", $studentName, $eventTitle, $eventType, $eventDescription, $eventTags, $startDateTime, $endDateTime, $eventVenue);

    if ($stmt->execute()) {
        $successMessage = "✅ Event registered successfully!";

        // Get count of students (events) for this event type
        $countQuery = $conn->prepare("SELECT COUNT(*) AS total FROM events WHERE event_type = ?");
        $countQuery->bind_param("s", $eventType);
        $countQuery->execute();
        $countResult = $countQuery->get_result();
        $row = $countResult->fetch_assoc();
        $typeCount = $row['total'] ?? 0;

        // Prepare popup message
        $popupMessage = "Student Name: $studentName\\nEvent Title: $eventTitle\\nEvent Type: $eventType\\nNumber of participants registered for this type of event: $typeCount";

        $countQuery->close();
    } else {
        $errorMessage = "❌ Error: " . $stmt->error;
    }

    $stmt->close();
}

// Fetch overall event type counts
$countQuery = "SELECT event_type, COUNT(*) AS total FROM events GROUP BY event_type";
$result = $conn->query($countQuery);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $eventCounts[$row['event_type']] = $row['total'];
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Registration</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            color: #333; min-height: 100vh;
            display: flex; flex-direction: column;
            justify-content: center; align-items: center;
            padding: 20px;
        }
        .container {
            width: 100%; max-width: 800px; background: white;
            border-radius: 12px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            overflow: hidden; margin-bottom: 20px;
        }
        header { background: #4e54c8; color: white; padding: 25px; text-align: center; }
        h1 { font-size: 28px; margin-bottom: 10px; }
        .subtitle { font-size: 16px; opacity: 0.9; }
        .form-container { padding: 30px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #444; }
        input, select, textarea {
            width: 100%; padding: 14px; border: 1px solid #ddd;
            border-radius: 6px; font-size: 16px; transition: border 0.3s;
        }
        input:focus, select:focus, textarea:focus {
            outline: none; border-color: #4e54c8;
            box-shadow: 0 0 0 2px rgba(78, 84, 200, 0.2);
        }
        textarea { min-height: 120px; resize: vertical; }
        .required::after { content: " *"; color: #e74c3c; }
        .btn-container { text-align: center; margin-top: 30px; }
        .btn {
            background: #4e54c8; color: white; border: none;
            padding: 15px 40px; font-size: 18px; border-radius: 6px;
            cursor: pointer; transition: background 0.3s;
        }
        .btn:hover { background: #3a3eb3; }
        .message { padding: 15px; border-radius: 6px; text-align: center; margin-top: 20px; }
        .success { background: #2ecc71; color: white; }
        .error { background: #e74c3c; color: white; }
        .info-box {
            background: #f9f9f9; border-radius: 12px; padding: 20px;
            margin-top: 20px; max-width: 800px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .info-box h2 { color: #4e54c8; margin-bottom: 15px; }
        .info-content { display: flex; flex-wrap: wrap; gap: 10px; }
        .info-item {
            background: white; padding: 10px 20px;
            border-radius: 8px; box-shadow: 0 0 5px rgba(0,0,0,0.1);
            font-weight: 500;
        }
        footer { text-align: center; margin-top: 20px; color: white; font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Event Registration</h1>
            <p class="subtitle">Register your hackathons, seminars, workshops, and tech fests</p>
        </header>

        <div class="form-container">
            <form id="eventForm" method="POST" action="">
                <div class="form-group">
                    <label for="studentName" class="required">Student Name</label>
                    <input type="text" id="studentName" name="studentName" required placeholder="Enter your full name" value="<?php echo isset($_POST['studentName']) ? htmlspecialchars($_POST['studentName']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="eventTitle" class="required">Event Title</label>
                    <input type="text" id="eventTitle" name="eventTitle" required placeholder="Enter event title" value="<?php echo isset($_POST['eventTitle']) ? htmlspecialchars($_POST['eventTitle']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="eventType" class="required">Event Type</label>
                    <select id="eventType" name="eventType" required>
                        <option value="">Select event type</option>
                        <?php
                        $types = ['Hackathon', 'Seminar', 'Workshop', 'Tech Fest', 'Other'];
                        foreach ($types as $type) {
                            $selected = (isset($_POST['eventType']) && $_POST['eventType'] == $type) ? 'selected' : '';
                            echo "<option value='$type' $selected>$type</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="eventDescription" class="required">Long Description/Agenda</label>
                    <textarea id="eventDescription" name="eventDescription" required placeholder="Provide detailed description and agenda of the event"><?php echo isset($_POST['eventDescription']) ? htmlspecialchars($_POST['eventDescription']) : ''; ?></textarea>
                </div>

                <div class="form-group">
                    <label for="eventTags">Tags/Keywords</label>
                    <input type="text" id="eventTags" name="eventTags" placeholder="Enter comma-separated tags" value="<?php echo isset($_POST['eventTags']) ? htmlspecialchars($_POST['eventTags']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="startDateTime" class="required">Start Date & Time</label>
                    <input type="datetime-local" id="startDateTime" name="startDateTime" required value="<?php echo isset($_POST['startDateTime']) ? htmlspecialchars($_POST['startDateTime']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="endDateTime" class="required">End Date & Time</label>
                    <input type="datetime-local" id="endDateTime" name="endDateTime" required value="<?php echo isset($_POST['endDateTime']) ? htmlspecialchars($_POST['endDateTime']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="eventVenue" class="required">Venue/Location</label>
                    <input type="text" id="eventVenue" name="eventVenue" required placeholder="Enter event venue" value="<?php echo isset($_POST['eventVenue']) ? htmlspecialchars($_POST['eventVenue']) : ''; ?>">
                </div>

                <div class="btn-container">
                    <button type="submit" class="btn">Register Event</button>
                </div>
            </form>

            <?php if (!empty($successMessage)): ?>
                <div class="message success"><?php echo $successMessage; ?></div>
            <?php endif; ?>

            <?php if (!empty($errorMessage)): ?>
                <div class="message error"><?php echo $errorMessage; ?></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Display overall event counts -->
    <div class="info-box">
        <h2>📊 Overall Event Counts</h2>
        <div class="info-content">
            <?php
            if (!empty($eventCounts)) {
                foreach ($types as $type) {
                    $count = isset($eventCounts[$type]) ? $eventCounts[$type] : 0;
                    echo "<div class='info-item'>$type: $count</div>";
                }
            } else {
                echo "<p>No events registered yet.</p>";
            }
            ?>
        </div>
    </div>

    <footer>
        <p>Event Registration System &copy; 2025</p>
    </footer>

    <?php if (!empty($popupMessage)): ?>
        <script>
            alert("<?php echo $popupMessage; ?>");
        </script>
    <?php endif; ?>
</body>
</html>