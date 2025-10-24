<?php
// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "web2";

// Initialize variables
$events = [];
$eventType = '';
$connectionError = '';
$queryError = '';
$searchResults = [];
$searchType = '';
$eventTitles = [];

// Try to establish database connection
try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Get all unique event titles for search dropdown
    $titleQuery = $conn->query("SELECT DISTINCT event_title FROM events WHERE event_title IS NOT NULL ORDER BY event_title");
    while ($row = $titleQuery->fetch_assoc()) {
        $eventTitles[] = $row['event_title'];
    }

    // Check if an event type was requested and sanitize the input
    if (isset($_GET['type']) && !empty($_GET['type'])) {
        $eventType = trim($_GET['type']);
        
        // Prepare and execute query to get events of the selected type
        $stmt = $conn->prepare("SELECT event_title, start_datetime, end_datetime, venue, tags, description, student_name FROM events WHERE event_type = ? ORDER BY start_datetime ASC");
        
        if ($stmt === false) {
            $queryError = "Failed to prepare the statement.";
        } else {
            $stmt->bind_param("s", $eventType);
            $stmt->execute();
            $result = $stmt->get_result();
            
            // Fetch all events of this type
            while ($row = $result->fetch_assoc()) {
                $events[] = $row;
            }
            
            $stmt->close();
        }
    }

    // Handle search functionality
    if (isset($_GET['search']) && !empty($_GET['search'])) {
        $searchType = $_GET['search'];
        
        switch($searchType) {
            case 'student_participation':
                // Get student-wise participation list
                $stmt = $conn->prepare("SELECT student_name, event_type, event_title, start_datetime, reg_date FROM events WHERE student_name IS NOT NULL AND student_name != '' ORDER BY student_name, reg_date ASC");
                break;
                
            case 'calendar_events':
                // Get all events ordered by date
                $stmt = $conn->prepare("SELECT event_title, event_type, start_datetime, end_datetime, venue, student_name FROM events ORDER BY start_datetime ASC");
                break;
                
            case 'first_registrations':
                // Get first registrations for each event type
                $stmt = $conn->prepare("SELECT e1.* FROM events e1 INNER JOIN ( SELECT event_type, MIN(reg_date) as first_reg FROM events WHERE student_name IS NOT NULL AND student_name != '' GROUP BY event_type ) e2 ON e1.event_type = e2.event_type AND e1.reg_date = e2.first_reg ORDER BY e1.reg_date ASC");
                break;
                
            case 'event_count':
                // Get count of events by type
                $stmt = $conn->prepare("SELECT event_type, COUNT(*) as event_count FROM events GROUP BY event_type ORDER BY event_count DESC");
                break;
        }
        
        if (isset($stmt) && $stmt !== false) {
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $searchResults[] = $row;
            }
            
            $stmt->close();
        }
    }
    
    $conn->close();
} catch (Exception $e) {
    $connectionError = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Technical Event Finder</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), 
                        url('https://images.unsplash.com/photo-1533174072545-7a4b6ad7a6c3?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            color: #fff;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        header {
            text-align: center;
            padding: 40px 20px;
            background: rgba(0, 0, 0, 0.7);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.5);
            position: relative;
        }
        
        .header-buttons {
            position: absolute;
            top: 20px;
            right: 20px;
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .register-btn, .search-btn {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            padding: 10px 20px;
            border-radius: 50px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .register-btn:hover, .search-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }
        
        .search-container {
            position: relative;
            display: inline-block;
        }
        
        .search-dropdown {
            display: none;
            position: absolute;
            top: 100%;
            right: 0;
            background: rgba(0, 0, 0, 0.9);
            backdrop-filter: blur(10px);
            min-width: 280px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
            z-index: 1000;
            padding: 15px;
            margin-top: 10px;
        }
        
        .search-dropdown.show {
            display: block;
            animation: fadeIn 0.3s ease;
        }
        
        .search-option {
            padding: 12px 15px;
            margin: 5px 0;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .search-option:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateX(5px);
        }
        
        .search-option i {
            width: 20px;
            text-align: center;
        }
        
        h1 {
            font-size: 3.5rem;
            margin-bottom: 15px;
            background: linear-gradient(45deg, #ff8a00, #e52e71, #5e60ce);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: gradientShift 5s infinite alternate;
        }
        
        .tagline {
            font-size: 1.2rem;
            max-width: 800px;
            margin: 0 auto;
            color: #e0e0e0;
        }
        
        .container {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }
        
        .cards-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 30px;
            max-width: 1200px;
            margin-top: 30px;
        }
        
        .card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            width: 250px;
            height: 320px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 30px;
            text-align: center;
            transition: all 0.4s ease;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
            cursor: pointer;
            overflow: hidden;
            position: relative;
        }
        
        .card::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transform: rotate(45deg);
            transition: all 0.5s ease;
        }
        
        .card:hover::before {
            transform: rotate(45deg) translate(50%, 50%);
        }
        
        .card:hover {
            transform: translateY(-15px) scale(1.05);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
        }
        
        .card-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        
        .card:hover .card-icon {
            transform: scale(1.2);
        }
        
        .hackathon .card-icon {
            color: #ff6b6b;
        }
        
        .workshop .card-icon {
            color: #4ecdc4;
        }
        
        .seminar .card-icon {
            color: #ffd166;
        }
        
        .techfest .card-icon {
            color: #6a0572;
        }
        
        .card-title {
            font-size: 1.8rem;
            margin-bottom: 15px;
            font-weight: 700;
        }
        
        .card-desc {
            font-size: 1rem;
            color: #e0e0e0;
            margin-bottom: 20px;
        }
        
        .card-btn {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            padding: 10px 20px;
            border-radius: 50px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .card-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateX(5px);
        }
        
        /* Events List Styles */
        .events-container {
            width: 100%;
            max-width: 1000px;
            margin: 30px auto;
        }
        
        .events-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .back-btn {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            padding: 10px 20px;
            border-radius: 50px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .back-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateX(-5px);
        }
        
        .event-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }
        
        .event-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }
        
        .event-title {
            font-size: 1.5rem;
            margin-bottom: 10px;
            color: #fff;
        }
        
        .event-details {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .event-detail {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .event-detail i {
            font-size: 1.2rem;
            color: #4ecdc4;
        }
        
        .event-description {
            margin-top: 15px;
            line-height: 1.6;
            color: #e0e0e0;
        }
        
        /* Search Results Styles */
        .search-results-container {
            width: 100%;
            max-width: 1200px;
            margin: 30px auto;
        }
        
        .search-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .search-title {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .results-table {
            width: 100%;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            margin-bottom: 20px;
        }
        
        .results-table table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .results-table th {
            background: rgba(255, 255, 255, 0.2);
            padding: 15px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid rgba(255, 255, 255, 0.3);
        }
        
        .results-table td {
            padding: 12px 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .results-table tr:hover {
            background: rgba(255, 255, 255, 0.05);
        }
        
        .results-table tr:last-child td {
            border-bottom: none;
        }
        
        .student-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        
        .no-events {
            text-align: center;
            padding: 40px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            margin: 30px 0;
        }
        
        .db-error {
            text-align: center;
            padding: 20px;
            background: rgba(231, 76, 60, 0.2);
            border-radius: 10px;
            margin: 20px 0;
            border-left: 4px solid #e74c3c;
        }
        
        footer {
            text-align: center;
            padding: 20px;
            background: rgba(0, 0, 0, 0.8);
            margin-top: auto;
        }
        
        @keyframes gradientShift {
            0% {
                background-position: 0% 50%;
            }
            100% {
                background-position: 100% 50%;
            }
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @media (max-width: 768px) {
            .cards-container {
                flex-direction: column;
                align-items: center;
            }
            
            h1 {
                font-size: 2.5rem;
            }
            
            .header-buttons {
                position: relative;
                top: 0;
                right: 0;
                margin: 10px auto;
                justify-content: center;
                flex-wrap: wrap;
            }
            
            .event-details {
                grid-template-columns: 1fr;
            }
            
            .events-header {
                flex-direction: column;
                gap: 15px;
            }
            
            .search-dropdown {
                right: -50px;
            }
            
            .results-table {
                overflow-x: auto;
            }
            
            .results-table table {
                min-width: 600px;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-buttons">
            <div class="search-container">
                <button class="search-btn" onclick="toggleSearch()">
                    <i class="fas fa-search"></i> Search
                </button>
                <div class="search-dropdown" id="searchDropdown">
                    <div class="search-option" onclick="performSearch('student_participation')">
                        <i class="fas fa-users"></i>
                        <div>
                            <strong>Student Participation</strong>
                            <div style="font-size: 0.9rem; opacity: 0.8;">View student-wise event participation</div>
                        </div>
                    </div>
                    <div class="search-option" onclick="performSearch('calendar_events')">
                        <i class="fas fa-calendar-alt"></i>
                        <div>
                            <strong>Calendar Events</strong>
                            <div style="font-size: 0.9rem; opacity: 0.8;">View all events timeline</div>
                        </div>
                    </div>
                    <div class="search-option" onclick="performSearch('event_count')">
                        <i class="fas fa-chart-bar"></i>
                        <div>
                            <strong>Event Statistics</strong>
                            <div style="font-size: 0.9rem; opacity: 0.8;">Event counts by type</div>
                        </div>
                    </div>
                    <div class="search-option" onclick="performSearch('first_registrations')">
                        <i class="fas fa-trophy"></i>
                        <div>
                            <strong>First Registrations</strong>
                            <div style="font-size: 0.9rem; opacity: 0.8;">Who registered first</div>
                        </div>
                    </div>
                </div>
            </div>
            <a href="register.php" class="register-btn">
                <i class="fas fa-user-plus"></i> Register Event
            </a>
        </div>
        <h1>Technical Event Finder</h1>
        <p class="tagline">Discover, participate and excel in the world of technology through various events tailored for enthusiasts and professionals alike.</p>
    </header>
    
    <div class="container">
        <?php if (!empty($connectionError)): ?>
            <div class="db-error">
                <h3><i class="fas fa-exclamation-triangle"></i> Database Connection Error</h3>
                <p><?php echo htmlspecialchars($connectionError); ?></p>
                <p>Please check your database configuration and try again.</p>
            </div>
        <?php elseif (!empty($queryError)): ?>
            <div class="db-error">
                <h3><i class="fas fa-exclamation-triangle"></i> Query Error</h3>
                <p><?php echo htmlspecialchars($queryError); ?></p>
                <p>An error occurred while trying to fetch the events. Please contact support.</p>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($searchType)): ?>
            <!-- Show search results -->
            <div class="search-results-container">
                <div class="search-header">
                    <a href="?" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Home</a>
                    <div>
                        <h2 class="search-title">
                            <?php 
                                $searchTitles = [
                                    'student_participation' => 'Student Participation List',
                                    'calendar_events' => 'All Events Calendar',
                                    'event_count' => 'Event Statistics',
                                    'first_registrations' => 'First Registrations'
                                ];
                                echo $searchTitles[$searchType] ?? 'Search Results';
                            ?>
                        </h2>
                    </div>
                </div>
                
                <?php if (!empty($searchResults)): ?>
                    <div class="results-table">
                        <table>
                            <thead>
                                <?php if ($searchType == 'student_participation'): ?>
                                    <tr>
                                        <th>Student Name</th>
                                        <th>Event Type</th>
                                        <th>Event Title</th>
                                        <th>Event Date</th>
                                        <th>Registration Date</th>
                                    </tr>
                                <?php elseif ($searchType == 'calendar_events'): ?>
                                    <tr>
                                        <th>Event Title</th>
                                        <th>Event Type</th>
                                        <th>Start Date & Time</th>
                                        <th>End Date & Time</th>
                                        <th>Venue</th>
                                        <th>Student</th>
                                    </tr>
                                <?php elseif ($searchType == 'event_count'): ?>
                                    <tr>
                                        <th>Event Type</th>
                                        <th>Number of Events</th>
                                    </tr>
                                <?php elseif ($searchType == 'first_registrations'): ?>
                                    <tr>
                                        <th>Event Type</th>
                                        <th>Event Title</th>
                                        <th>Student Name</th>
                                        <th>Registration Date</th>
                                    </tr>
                                <?php endif; ?>
                            </thead>
                            <tbody>
                                <?php if ($searchType == 'student_participation'): ?>
                                    <?php foreach ($searchResults as $result): ?>
                                        <tr>
                                            <td><?php echo !empty($result['student_name']) ? htmlspecialchars($result['student_name']) : 'Unknown'; ?></td>
                                            <td><?php echo htmlspecialchars($result['event_type']); ?></td>
                                            <td><?php echo htmlspecialchars($result['event_title']); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($result['start_datetime'])); ?></td>
                                            <td><?php echo date('M j, Y g:i A', strtotime($result['reg_date'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    
                                <?php elseif ($searchType == 'calendar_events'): ?>
                                    <?php foreach ($searchResults as $event): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($event['event_title']); ?></td>
                                            <td><?php echo htmlspecialchars($event['event_type']); ?></td>
                                            <td><?php echo date('M j, Y g:i A', strtotime($event['start_datetime'])); ?></td>
                                            <td><?php echo date('M j, Y g:i A', strtotime($event['end_datetime'])); ?></td>
                                            <td><?php echo htmlspecialchars($event['venue']); ?></td>
                                            <td><?php echo !empty($event['student_name']) ? htmlspecialchars($event['student_name']) : 'N/A'; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    
                                <?php elseif ($searchType == 'event_count'): ?>
                                    <?php foreach ($searchResults as $stat): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($stat['event_type']); ?></td>
                                            <td><?php echo $stat['event_count']; ?> events</td>
                                        </tr>
                                    <?php endforeach; ?>
                                    
                                <?php elseif ($searchType == 'first_registrations'): ?>
                                    <?php foreach ($searchResults as $registration): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($registration['event_type']); ?></td>
                                            <td><?php echo htmlspecialchars($registration['event_title']); ?></td>
                                            <td><?php echo !empty($registration['student_name']) ? htmlspecialchars($registration['student_name']) : 'Unknown'; ?></td>
                                            <td><?php echo date('M j, Y g:i A', strtotime($registration['reg_date'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="no-events">
                        <i class="fas fa-search" style="font-size: 3rem; margin-bottom: 20px;"></i>
                        <h3>No results found</h3>
                        <p>Try a different search option.</p>
                    </div>
                <?php endif; ?>
            </div>
            
        <?php elseif (empty($eventType)): ?>
            <!-- Show category cards when no specific event type is selected -->
            <div class="cards-container">
                <div class="card hackathon" onclick="navigateTo('?type=Hackathon')">
                    <i class="fas fa-laptop-code card-icon"></i>
                    <h2 class="card-title">Hackathons</h2>
                    <p class="card-desc">Code, collaborate and create innovative solutions under time constraints.</p>
                    <button class="card-btn">Explore <i class="fas fa-arrow-right"></i></button>
                </div>
                
                <div class="card workshop" onclick="navigateTo('?type=Workshop')">
                    <i class="fas fa-tools card-icon"></i>
                    <h2 class="card-title">Workshops</h2>
                    <p class="card-desc">Hands-on sessions to learn new skills from industry experts.</p>
                    <button class="card-btn">Explore <i class="fas fa-arrow-right"></i></button>
                </div>
                
                <div class="card seminar" onclick="navigateTo('?type=Seminar')">
                    <i class="fas fa-chalkboard-teacher card-icon"></i>
                    <h2 class="card-title">Seminars</h2>
                    <p class="card-desc">Learn from thought leaders and expand your knowledge horizon.</p>
                    <button class="card-btn">Explore <i class="fas fa-arrow-right"></i></button>
                </div>
                
                <div class="card techfest" onclick="navigateTo('?type=Tech Fest')">
                    <i class="fas fa-robot card-icon"></i>
                    <h2 class="card-title">Tech Fests</h2>
                    <p class="card-desc">Experience the celebration of technology with exhibitions and competitions.</p>
                    <button class="card-btn">Explore <i class="fas fa-arrow-right"></i></button>
                </div>
            </div>
        <?php else: ?>
            <!-- Show events for the selected category -->
            <div class="events-container">
                <div class="events-header">
                    <a href="?" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Categories</a>
                    <h2><?php echo htmlspecialchars($eventType); ?> Events</h2>
                </div>
                
                <?php if (!empty($events)): ?>
                    <?php foreach ($events as $event): ?>
                        <div class="event-card">
                            <h3 class="event-title"><?php echo htmlspecialchars($event['event_title']); ?></h3>
                            <div class="event-details">
                                <div class="event-detail">
                                    <i class="fas fa-calendar-alt"></i>
                                    <span>
                                        <?php 
                                            $startDate = new DateTime($event['start_datetime']);
                                            $endDate = new DateTime($event['end_datetime']);
                                            echo $startDate->format('M j, Y') . ' - ' . $endDate->format('M j, Y');
                                        ?>
                                    </span>
                                </div>
                                <div class="event-detail">
                                    <i class="fas fa-clock"></i>
                                    <span>
                                        <?php 
                                            echo $startDate->format('g:i A') . ' - ' . $endDate->format('g:i A');
                                        ?>
                                    </span>
                                </div>
                                <div class="event-detail">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?php echo htmlspecialchars($event['venue']); ?></span>
                                </div>
                                <?php if (!empty($event['student_name'])): ?>
                                    <div class="event-detail">
                                        <i class="fas fa-user-graduate"></i>
                                        <span><?php echo htmlspecialchars($event['student_name']); ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($event['tags'])): ?>
                                    <div class="event-detail">
                                        <i class="fas fa-tags"></i>
                                        <span><?php echo htmlspecialchars($event['tags']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="event-description">
                                <?php echo nl2br(htmlspecialchars($event['description'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-events">
                        <i class="fas fa-calendar-times" style="font-size: 3rem; margin-bottom: 20px;"></i>
                        <h3>No <?php echo htmlspecialchars($eventType); ?> events found</h3>
                        <p>Check back later for upcoming events.</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <footer>
        <p>&copy; 2023 Technical Event Finder. All rights reserved.</p>
    </footer>

    <script>
        function navigateTo(url) {
            window.location.href = url;
        }
        
        function toggleSearch() {
            const dropdown = document.getElementById('searchDropdown');
            dropdown.classList.toggle('show');
        }
        
        function performSearch(searchType) {
            window.location.href = `?search=${searchType}`;
        }
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('searchDropdown');
            const searchBtn = document.querySelector('.search-btn');
            
            if (!searchBtn.contains(event.target) && !dropdown.contains(event.target)) {
                dropdown.classList.remove('show');
            }
        });
        
        // Add animation to cards on page load
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(50px)';
                
                setTimeout(() => {
                    card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, 200 * index);
            });
            
            // Animate event cards if they exist
            const eventCards = document.querySelectorAll('.event-card, .results-table');
            eventCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(30px)';
                
                setTimeout(() => {
                    card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, 200 * index);
            });
        });
    </script>
</body>
</html>