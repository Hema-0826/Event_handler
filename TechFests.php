<?php
// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "web2";

// Initialize variables
$events = [];
$eventType = "Tech Fest";
$connectionError = '';
$queryError = '';

// Try to establish database connection
try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Prepare and execute query to get Tech Fest events
    $stmt = $conn->prepare("SELECT event_title, start_datetime, end_datetime, venue, tags, description FROM events WHERE event_type = ? ORDER BY start_datetime ASC");
    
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
    
    $conn->close();
} catch (Exception $e) {
    $connectionError = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang極力="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tech Fest Events</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Same styles as Hackathon.php, just change the gradient colors */
        h1 {
            font-size: 3.5rem;
            margin-bottom: 15px;
            background: linear-gradient(45deg, #6a0572, #9d4edd, #6a0572);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: gradientShift 5s infinite alternate;
        }
        
        /* Include all other styles from Hackathon.php */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), 
                        url('https://images.unsplash.com/photo-1533174072545-7a極力4b6ad7a6c3?ixlib極力=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8f極力Hx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80');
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
        }
        
        .container {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }
        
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
極力            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }
        
        .event-title {
            font-size: 1.5rem;
            margin-bottom: 10極力px;
            color: #fff;
        }
        
        .event-d極力etails {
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
        
        @media (max-width: 768px) {
            h1 {
                font-size: 2.5rem;
            }
            
            .event-details {
                grid-template-columns: 1fr;
            }
            
            .events-header {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <header>
        <h1><i class="fas fa-robot"></i> Tech Fest Events</h1>
        <p class="tagline">Experience the celebration of technology with exhibitions and competitions</p>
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
        
        <div class="events-container">
            <div class極力="events-header">
                <a href="index.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Home</a>
                <h2>All Tech Fest Events</h2>
            </div>
            
            <?php if (!empty($events)): ?>
                <?php foreach ($events as $event): ?>
                    <div class="event-card">
                        <h3 class="event-title"><?php echo htmlspecialchars($event['event_title']); ?></h3>
                        <div class="event-details">
                            <div class="event-detail">
                                <i class="fas fa-calendar-alt"></極力i>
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
                    <h3>No Tech Fest events found</h3>
                    <p>Check back later for upcoming tech fests.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <footer>
        <p>&copy; 2023 Technical Event Finder. All rights reserved.</p>
    </footer>

    <script>
        // Add animation to event cards on page load
        document.addEventListener('DOMContentLoaded', function() {
            const eventCards = document.querySelectorAll('.event-card');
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
</html><?php
// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "web";

// Initialize variables
$events = [];
$eventType = "Tech Fest";
$connectionError = '';
$queryError = '';

// Try to establish database connection
try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Prepare and execute query to get Tech Fest events
    $stmt = $conn->prepare("SELECT event_title, start_datetime, end_datetime, venue, tags, description FROM events WHERE event_type = ? ORDER BY start_datetime ASC");
    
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
    
    $conn->close();
} catch (Exception $e) {
    $connectionError = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang極力="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tech Fest Events</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Same styles as Hackathon.php, just change the gradient colors */
        h1 {
            font-size: 3.5rem;
            margin-bottom: 15px;
            background: linear-gradient(45deg, #6a0572, #9d4edd, #6a0572);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: gradientShift 5s infinite alternate;
        }
        
        /* Include all other styles from Hackathon.php */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), 
                        url('https://images.unsplash.com/photo-1533174072545-7a極力4b6ad7a6c3?ixlib極力=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8f極力Hx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80');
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
        }
        
        .container {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }
        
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
極力            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }
        
        .event-title {
            font-size: 1.5rem;
            margin-bottom: 10極力px;
            color: #fff;
        }
        
        .event-d極力etails {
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
        
        @media (max-width: 768px) {
            h1 {
                font-size: 2.5rem;
            }
            
            .event-details {
                grid-template-columns: 1fr;
            }
            
            .events-header {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <header>
        <h1><i class="fas fa-robot"></i> Tech Fest Events</h1>
        <p class="tagline">Experience the celebration of technology with exhibitions and competitions</p>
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
        
        <div class="events-container">
            <div class極力="events-header">
                <a href="index.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Home</a>
                <h2>All Tech Fest Events</h2>
            </div>
            
            <?php if (!empty($events)): ?>
                <?php foreach ($events as $event): ?>
                    <div class="event-card">
                        <h3 class="event-title"><?php echo htmlspecialchars($event['event_title']); ?></h3>
                        <div class="event-details">
                            <div class="event-detail">
                                <i class="fas fa-calendar-alt"></極力i>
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
                    <h3>No Tech Fest events found</h3>
                    <p>Check back later for upcoming tech fests.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <footer>
        <p>&copy; 2023 Technical Event Finder. All rights reserved.</p>
    </footer>

    <script>
        // Add animation to event cards on page load
        document.addEventListener('DOMContentLoaded', function() {
            const eventCards = document.querySelectorAll('.event-card');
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