<?php
// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "web2";

// Initialize variables
$connectionError = '';
$queryError = '';
$searchResults = [];
$selectedAcademicYear = '';
$selectedSemester = '';
$searchEventName = '';
$searchEventType = '';

// Function to get academic year from reg_date
function getAcademicYearFromDate($date) {
    $month = date('n', strtotime($date));
    $year = date('Y', strtotime($date));
    
    // Academic year: June to May (June 2025 to May 2026 = 2025-2026)
    if ($month >= 6) {
        // June to December - Current year to next year
        return $year . '-' . ($year + 1);
    } else {
        // January to May - Previous year to current year
        return ($year - 1) . '-' . $year;
    }
}

// Function to get semester from reg_date
function getSemesterFromDate($date) {
    $month = date('n', strtotime($date));
    
    // Semester 1: January to June (1-6)
    // Semester 2: July to December (7-12)
    if ($month >= 1 && $month <= 6) {
        return 'Sem1';
    } else {
        return 'Sem2';
    }
}

// Function to generate academic years
function generateAcademicYears() {
    $currentYear = date('Y');
    $years = [];
    
    // Generate years from 2020 to current year + 1
    for ($year = 2020; $year <= $currentYear + 1; $year++) {
        $years[] = $year . '-' . ($year + 1);
    }
    
    return $years;
}

// Set default values
$academicYears = generateAcademicYears();
$currentAcademicYear = getAcademicYearFromDate(date('Y-m-d'));
$selectedAcademicYear = isset($_POST['academic_year']) ? $_POST['academic_year'] : $currentAcademicYear;
$selectedSemester = isset($_POST['semester']) ? $_POST['semester'] : getSemesterFromDate(date('Y-m-d'));
$searchEventName = isset($_POST['event_name']) ? $_POST['event_name'] : '';
$searchEventType = isset($_POST['event_type']) ? $_POST['event_type'] : '';

// Try to establish database connection
try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Handle search functionality
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['search']) || isset($_POST['download']))) {
        // Build the query based on search criteria - USING reg_date
        $query = "SELECT * FROM events WHERE 1=1";
        $params = [];
        $types = "";
        
        // Filter by academic year and semester using reg_date
        if (!empty($selectedAcademicYear)) {
            // Get the date range for the selected academic year
            $years = explode('-', $selectedAcademicYear);
            $startYear = $years[0];
            $endYear = $years[1];
            
            if (!empty($selectedSemester)) {
                // Filter by both academic year and semester
                if ($selectedSemester == 'Sem1') {
                    // Semester 1: January to June of end year
                    $query .= " AND reg_date >= ? AND reg_date <= ?";
                    $params[] = $endYear . '-01-01 00:00:00';
                    $params[] = $endYear . '-06-30 23:59:59';
                    $types .= "ss";
                } else {
                    // Semester 2: July to December of start year
                    $query .= " AND reg_date >= ? AND reg_date <= ?";
                    $params[] = $startYear . '-07-01 00:00:00';
                    $params[] = $startYear . '-12-31 23:59:59';
                    $types .= "ss";
                }
            } else {
                // Filter by academic year only (June to May)
                $query .= " AND reg_date >= ? AND reg_date <= ?";
                $params[] = $startYear . '-06-01 00:00:00';
                $params[] = $endYear . '-05-31 23:59:59';
                $types .= "ss";
            }
        } elseif (!empty($selectedSemester)) {
            // Filter by semester only (current academic year)
            if ($selectedSemester == 'Sem1') {
                $query .= " AND MONTH(reg_date) BETWEEN 1 AND 6";
            } else {
                $query .= " AND MONTH(reg_date) BETWEEN 7 AND 12";
            }
        }
        
        if (!empty($searchEventName)) {
            $query .= " AND event_title LIKE ?";
            $params[] = "%" . $searchEventName . "%";
            $types .= "s";
        }
        
        if (!empty($searchEventType)) {
            $query .= " AND event_type = ?";
            $params[] = $searchEventType;
            $types .= "s";
        }
        
        $query .= " ORDER BY reg_date DESC";
        
        $stmt = $conn->prepare($query);
        
        if ($stmt === false) {
            $queryError = "Failed to prepare the statement: " . $conn->error;
        } else {
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                
                while ($row = $result->fetch_assoc()) {
                    // Add calculated academic year and semester to results based on reg_date
                    $row['calculated_academic_year'] = getAcademicYearFromDate($row['reg_date']);
                    $row['calculated_semester'] = getSemesterFromDate($row['reg_date']);
                    $searchResults[] = $row;
                }
            } else {
                $queryError = "Query execution failed: " . $stmt->error;
            }
            
            $stmt->close();
        }
    }
    
    $conn->close();
} catch (Exception $e) {
    $connectionError = $e->getMessage();
}

// Handle download functionality
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['download'])) {
    $format = $_POST['download_format'] ?? 'csv';
    downloadReport($searchResults, $format, $selectedAcademicYear, $selectedSemester);
}

// Function to handle download - FIXED VERSION WITH SHARE FUNCTIONALITY
function downloadReport($data, $format, $academicYear, $semester) {
    $filename = "event_report_" . date('Y_m_d_H_i_s');
    
    switch ($format) {
        case 'pdf':
            header('Content-Type: text/html');
            header('Content-Disposition: attachment; filename="' . $filename . '.html"');
            break;
        case 'excel':
            header('Content-Type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
            break;
        case 'csv':
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
            break;
        case 'word':
            header('Content-Type: application/msword');
            header('Content-Disposition: attachment; filename="' . $filename . '.doc"');
            break;
    }
    
    outputReportData($data, $academicYear, $semester, $format);
    exit;
}

function outputReportData($data, $academicYear, $semester, $format) {
    if ($format == 'csv' || $format == 'excel') {
        $output = fopen('php://output', 'w');
        
        // Add headers
        fputcsv($output, ['Event Report']);
        fputcsv($output, ['Academic Year:', $academicYear]);
        fputcsv($output, ['Semester:', $semester]);
        fputcsv($output, ['Generated on:', date('Y-m-d H:i:s')]);
        fputcsv($output, []);
        
        if (!empty($data)) {
            $headers = ['Event Title', 'Event Type', 'Student Name', 'Start Date', 'End Date', 'Venue', 'Registration Date', 'Academic Year', 'Semester'];
            fputcsv($output, $headers);
            
            foreach ($data as $row) {
                $outputRow = [
                    $row['event_title'],
                    $row['event_type'],
                    !empty($row['student_name']) ? $row['student_name'] : 'N/A',
                    date('M j, Y g:i A', strtotime($row['start_datetime'])),
                    date('M j, Y g:i A', strtotime($row['end_datetime'])),
                    $row['venue'],
                    date('M j, Y g:i A', strtotime($row['reg_date'])),
                    $row['calculated_academic_year'],
                    $row['calculated_semester']
                ];
                fputcsv($output, $outputRow);
            }
        } else {
            fputcsv($output, ['No events found for the selected criteria.']);
        }
        
        fclose($output);
        
    } elseif ($format == 'pdf') {
        // PDF STYLE - Professional and clean with Share Options
        $html = '<!DOCTYPE html>
        <html>
        <head>
            <title>Event Report - PDF Format</title>
            <meta charset="UTF-8">
            <style>
                /* PDF SPECIFIC STYLES */
                body { 
                    font-family: "Times New Roman", Times, serif; 
                    margin: 40px; 
                    line-height: 1.4;
                    color: #2c3e50;
                }
                .header { 
                    text-align: center; 
                    margin-bottom: 30px;
                    border-bottom: 3px double #3498db;
                    padding-bottom: 20px;
                }
                .header h1 { 
                    color: #2c3e50; 
                    font-size: 28px;
                    margin-bottom: 10px;
                }
                .header .subtitle {
                    color: #7f8c8d;
                    font-size: 16px;
                    font-style: italic;
                }
                .info-section { 
                    background: #f8f9fa; 
                    padding: 20px; 
                    border-radius: 8px;
                    margin-bottom: 25px;
                    border-left: 5px solid #3498db;
                }
                .info-section h3 {
                    color: #2c3e50;
                    margin-bottom: 15px;
                    font-size: 18px;
                }
                .info-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                    gap: 15px;
                }
                .info-item {
                    margin-bottom: 8px;
                }
                .info-label {
                    font-weight: bold;
                    color: #34495e;
                }
                table { 
                    width: 100%; 
                    border-collapse: collapse; 
                    margin-top: 20px;
                    font-size: 12px;
                }
                th { 
                    background: #34495e; 
                    color: white; 
                    padding: 12px 8px;
                    text-align: left;
                    font-weight: bold;
                    border: 1px solid #2c3e50;
                }
                td { 
                    padding: 10px 8px; 
                    border: 1px solid #bdc3c7;
                    vertical-align: top;
                }
                tr:nth-child(even) { 
                    background: #ecf0f1; 
                }
                tr:hover { 
                    background: #d5dbdb; 
                }
                .total-events {
                    text-align: center;
                    margin-top: 20px;
                    padding: 15px;
                    background: #2ecc71;
                    color: white;
                    border-radius: 5px;
                    font-weight: bold;
                }
                .no-data {
                    text-align: center;
                    padding: 40px;
                    color: #7f8c8d;
                    font-style: italic;
                }
                .share-section {
                    background: #e8f4fc;
                    padding: 20px;
                    border-radius: 10px;
                    margin: 25px 0;
                    border: 2px solid #3498db;
                }
                .share-title {
                    text-align: center;
                    color: #2c3e50;
                    margin-bottom: 15px;
                    font-size: 18px;
                    font-weight: bold;
                }
                .share-buttons {
                    display: flex;
                    justify-content: center;
                    gap: 15px;
                    flex-wrap: wrap;
                }
                .share-btn {
                    padding: 10px 20px;
                    border: none;
                    border-radius: 25px;
                    cursor: pointer;
                    font-weight: bold;
                    text-decoration: none;
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    transition: all 0.3s ease;
                    color: white;
                    font-size: 14px;
                }
                .share-btn:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
                }
                .share-email { background: #e74c3c; }
                .share-whatsapp { background: #25D366; }
                .share-telegram { background: #0088cc; }
                .share-drive { background: #4285F4; }
                .footer {
                    text-align: center;
                    margin-top: 30px;
                    padding-top: 20px;
                    border-top: 1px solid #bdc3c7;
                    color: #7f8c8d;
                    font-size: 12px;
                }
                @media print {
                    .share-section { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>📊 Event Management Report</h1>
                <div class="subtitle">Official Academic Event Analysis</div>
            </div>
            
            <div class="info-section">
                <h3>📅 Report Parameters</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Academic Year:</span> ' . $academicYear . '
                    </div>
                    <div class="info-item">
                        <span class="info-label">Semester:</span> ' . $semester . '
                    </div>
                    <div class="info-item">
                        <span class="info-label">Generated:</span> ' . date('F j, Y g:i A') . '
                    </div>
                    <div class="info-item">
                        <span class="info-label">Total Events:</span> ' . count($data) . '
                    </div>
                </div>
            </div>';
        
        // Share Section
        $html .= '<div class="share-section">
                <div class="share-title">📤 Share This Report</div>
                <div class="share-buttons">
                    <button class="share-btn share-email" onclick="shareViaEmail()">
                        📧 Email
                    </button>
                    <button class="share-btn share-whatsapp" onclick="shareViaWhatsApp()">
                        💬 WhatsApp
                    </button>
                    <button class="share-btn share-telegram" onclick="shareViaTelegram()">
                        📱 Telegram
                    </button>
                    <button class="share-btn share-drive" onclick="shareViaDrive()">
                        ☁️ Google Drive
                    </button>
                </div>
            </div>';
        
        if (!empty($data)) {
            $html .= '<table>
                <thead>
                    <tr>
                        <th>Event Title</th>
                        <th>Event Type</th>
                        <th>Student Name</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Venue</th>
                        <th>Registration Date</th>
                        <th>Academic Year</th>
                        <th>Semester</th>
                    </tr>
                </thead>
                <tbody>';
            
            foreach ($data as $event) {
                $html .= '<tr>
                    <td>' . htmlspecialchars($event['event_title']) . '</td>
                    <td>' . htmlspecialchars($event['event_type']) . '</td>
                    <td>' . (!empty($event['student_name']) ? htmlspecialchars($event['student_name']) : 'N/A') . '</td>
                    <td>' . date('M j, Y g:i A', strtotime($event['start_datetime'])) . '</td>
                    <td>' . date('M j, Y g:i A', strtotime($event['end_datetime'])) . '</td>
                    <td>' . htmlspecialchars($event['venue']) . '</td>
                    <td>' . date('M j, Y g:i A', strtotime($event['reg_date'])) . '</td>
                    <td><strong>' . $event['calculated_academic_year'] . '</strong></td>
                    <td><strong>' . $event['calculated_semester'] . '</strong></td>
                </tr>';
            }
            
            $html .= '</tbody></table>';
        } else {
            $html .= '<div class="no-data">
                <h3>No Events Found</h3>
                <p>No events match the selected criteria for ' . $academicYear . ' ' . $semester . '</p>
            </div>';
        }
        
        $html .= '<div class="footer">
            Generated by Event Management System • ' . date('Y') . ' • Confidential
        </div>
        
        <script>
            function shareViaEmail() {
                const subject = "Event Management Report - ' . $academicYear . ' ' . $semester . '";
                const body = "Please find attached the event management report for ' . $academicYear . ' ' . $semester . '. Generated on ' . date('F j, Y') . '.";
                window.location.href = "mailto:?subject=" + encodeURIComponent(subject) + "&body=" + encodeURIComponent(body);
            }
            
            function shareViaWhatsApp() {
                const text = "📊 Event Management Report\\n\\nAcademic Year: ' . $academicYear . '\\nSemester: ' . $semester . '\\nTotal Events: ' . count($data) . '\\nGenerated: ' . date('F j, Y g:i A') . '\\n\\nDownload the full report for detailed analysis.";
                window.open("https://wa.me/?text=" + encodeURIComponent(text), "_blank");
            }
            
            function shareViaTelegram() {
                const text = "📊 Event Management Report\\n\\nAcademic Year: ' . $academicYear . '\\nSemester: ' . $semester . '\\nTotal Events: ' . count($data) . '\\nGenerated: ' . date('F j, Y g:i A') . '\\n\\nDownload the full report for detailed analysis.";
                window.open("https://t.me/share/url?url=&text=" + encodeURIComponent(text), "_blank");
            }
            
            function shareViaDrive() {
                alert("To share via Google Drive:\\n\\n1. Save this file to your computer\\n2. Go to drive.google.com\\n3. Click New → File Upload\\n4. Select this file\\n5. Right-click the uploaded file and select Share");
            }
        </script>
        </body></html>';
        
        echo $html;
        
    } elseif ($format == 'word') {
        // WORD DOCUMENT STYLE - Simple and corporate with Share Options
        $html = '<!DOCTYPE html>
        <html>
        <head>
            <title>Event Report - Word Document</title>
            <meta charset="UTF-8">
            <style>
                /* WORD DOCUMENT SPECIFIC STYLES */
                body { 
                    font-family: "Calibri", Arial, sans-serif; 
                    margin: 1in; 
                    line-height: 1.3;
                    color: #2c3e50;
                }
                .report-title { 
                    text-align: center; 
                    margin-bottom: 0.5in;
                    color: #2c3e50;
                }
                .report-title h1 { 
                    font-size: 24pt;
                    margin-bottom: 10pt;
                }
                .report-info { 
                    margin-bottom: 0.3in;
                    padding: 15pt;
                    background: #f0f8ff;
                    border: 1pt solid #b0c4de;
                }
                .report-table { 
                    width: 100%; 
                    border-collapse: collapse; 
                    margin-top: 0.2in;
                    font-size: 10pt;
                }
                .report-table th { 
                    background: #4b6a9a; 
                    color: white; 
                    padding: 8pt 6pt;
                    text-align: left;
                    border: 1pt solid #365f91;
                    font-weight: bold;
                }
                .report-table td { 
                    padding: 6pt 5pt; 
                    border: 1pt solid #95a5a6;
                    vertical-align: top;
                }
                .report-table tr:nth-child(even) { 
                    background: #f8f9fa; 
                }
                .summary {
                    margin-top: 0.3in;
                    padding: 10pt;
                    background: #e8f4f8;
                    border-left: 4pt solid #3498db;
                }
                .no-results {
                    text-align: center;
                    padding: 0.5in;
                    color: #7f8c8d;
                    font-style: italic;
                }
                .share-panel {
                    background: #fff3cd;
                    border: 2pt solid #ffc107;
                    padding: 15pt;
                    margin: 20pt 0;
                    border-radius: 5pt;
                }
                .share-panel h3 {
                    color: #856404;
                    margin-bottom: 10pt;
                    text-align: center;
                }
                .share-options {
                    display: flex;
                    justify-content: center;
                    gap: 10pt;
                    flex-wrap: wrap;
                }
                .share-link {
                    color: #007bff;
                    text-decoration: none;
                    padding: 5pt 10pt;
                    border: 1pt solid #007bff;
                    border-radius: 3pt;
                    font-size: 9pt;
                }
                .share-link:hover {
                    background: #007bff;
                    color: white;
                }
                .document-footer {
                    margin-top: 0.5in;
                    text-align: center;
                    font-size: 9pt;
                    color: #7f8c8d;
                }
                @media print {
                    .share-panel { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="report-title">
                <h1>EVENT MANAGEMENT REPORT</h1>
                <p>Academic Year Analysis Document</p>
            </div>
            
            <div class="report-info">
                <p><strong>Academic Period:</strong> ' . $academicYear . ' | ' . $semester . '</p>
                <p><strong>Report Date:</strong> ' . date('F j, Y') . '</p>
                <p><strong>Generation Time:</strong> ' . date('g:i A') . '</p>
                <p><strong>Events Count:</strong> ' . count($data) . '</p>
            </div>
            
            <div class="share-panel">
                <h3>🔗 Share This Document</h3>
                <div class="share-options">
                    <a href="mailto:?subject=Event Report ' . $academicYear . ' ' . $semester . '&body=Please review the attached event management report." class="share-link">📧 Email</a>
                    <a href="#" onclick="alert(\'Save this file and share via your preferred platform.\')" class="share-link">💬 WhatsApp</a>
                    <a href="#" onclick="alert(\'Save this file and upload to cloud storage for sharing.\')" class="share-link">☁️ Cloud</a>
                    <a href="#" onclick="window.print()" class="share-link">🖨️ Print</a>
                </div>
            </div>';
        
        if (!empty($data)) {
            $html .= '<div class="summary">
                <p><strong>Report Summary:</strong> This document contains ' . count($data) . ' event registration(s) for the specified academic period.</p>
            </div>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Event Title</th>
                        <th>Type</th>
                        <th>Student</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Venue</th>
                        <th>Reg Date</th>
                        <th>Acad Year</th>
                        <th>Sem</th>
                    </tr>
                </thead>
                <tbody>';
            
            foreach ($data as $event) {
                $html .= '<tr>
                    <td>' . htmlspecialchars($event['event_title']) . '</td>
                    <td>' . htmlspecialchars($event['event_type']) . '</td>
                    <td>' . (!empty($event['student_name']) ? htmlspecialchars($event['student_name']) : 'N/A') . '</td>
                    <td>' . date('M j, Y g:i A', strtotime($event['start_datetime'])) . '</td>
                    <td>' . date('M j, Y g:i A', strtotime($event['end_datetime'])) . '</td>
                    <td>' . htmlspecialchars($event['venue']) . '</td>
                    <td>' . date('M j, Y g:i A', strtotime($event['reg_date'])) . '</td>
                    <td>' . $event['calculated_academic_year'] . '</td>
                    <td>' . $event['calculated_semester'] . '</td>
                </tr>';
            }
            
            $html .= '</tbody></table>';
        } else {
            $html .= '<div class="no-results">
                <h3>NO DATA AVAILABLE</h3>
                <p>No event registrations found matching the selected criteria.</p>
                <p><em>Academic Year: ' . $academicYear . ' | Semester: ' . $semester . '</em></p>
            </div>';
        }
        
        $html .= '<div class="document-footer">
            <p>--- End of Report ---</p>
            <p>Event Management System | Generated on ' . date('Y-m-d') . ' | Page 1 of 1</p>
            <p><em>To share: Save this document and distribute via email or cloud storage</em></p>
        </div>
        
        <script>
            // Simple share functionality for Word documents
            function shareDocument() {
                alert("To share this document:\\n\\n1. Save this file to your computer\\n2. Attach it to an email or upload to cloud storage\\n3. Share the link with intended recipients");
            }
        </script>
        </body></html>';
        
        echo $html;
        
    } else {
        // Simple text output with share instructions
        echo "EVENT REPORT\n";
        echo "============\n\n";
        echo "Academic Year: " . $academicYear . "\n";
        echo "Semester: " . $semester . "\n";
        echo "Generated on: " . date('Y-m-d H:i:s') . "\n\n";
        echo "Total Events: " . count($data) . "\n\n";
        
        echo "SHARE INSTRUCTIONS:\n";
        echo "-------------------\n";
        echo "1. Save this file to your device\n";
        echo "2. Share via:\n";
        echo "   - Email: Attach this file to an email\n";
        echo "   - WhatsApp: Send as document\n";
        echo "   - Cloud Storage: Upload to Google Drive/Dropbox\n";
        echo "   - Team Collaboration: Share via Teams/Slack\n\n";
        
        if (!empty($data)) {
            foreach ($data as $index => $event) {
                echo "Event #" . ($index + 1) . "\n";
                echo "-----------\n";
                echo "Event Title: " . $event['event_title'] . "\n";
                echo "Event Type: " . $event['event_type'] . "\n";
                echo "Student Name: " . (!empty($event['student_name']) ? $event['student_name'] : 'N/A') . "\n";
                echo "Start Date: " . date('M j, Y g:i A', strtotime($event['start_datetime'])) . "\n";
                echo "End Date: " . date('M j, Y g:i A', strtotime($event['end_datetime'])) . "\n";
                echo "Venue: " . $event['venue'] . "\n";
                echo "Registration Date: " . date('M j, Y g:i A', strtotime($event['reg_date'])) . "\n";
                echo "Academic Year: " . $event['calculated_academic_year'] . "\n";
                echo "Semester: " . $event['calculated_semester'] . "\n";
                echo "\n";
            }
        } else {
            echo "No events found for the selected criteria.\n";
        }
        
        echo "\n--- END OF REPORT ---\n";
        echo "Share this file with colleagues for review and analysis.\n";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Management Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #333;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        header {
            text-align: center;
            padding: 30px 20px;
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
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
        
        .home-btn, .download-btn {
            background: #4e54c8;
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
        
        .home-btn:hover, .download-btn:hover {
            background: #3a3eb3;
            transform: translateY(-2px);
        }
        
        .download-container {
            position: relative;
            display: inline-block;
        }
        
        .download-dropdown {
            display: none;
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            min-width: 200px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            z-index: 1000;
            padding: 15px;
            margin-top: 10px;
        }
        
        .download-dropdown.show {
            display: block;
            animation: fadeIn 0.3s ease;
        }
        
        .download-option {
            padding: 12px 15px;
            margin: 5px 0;
            background: #f8f9fa;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            width: 100%;
            border: none;
            color: #333;
            font-size: 14px;
        }
        
        .download-option:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }
        
        h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            color: #4e54c8;
        }
        
        .tagline {
            font-size: 1.1rem;
            max-width: 800px;
            margin: 0 auto;
            color: #666;
        }
        
        .container {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 30px 20px;
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
        }
        
        .search-form {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin: 0 auto 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            width: 100%;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            margin-bottom: 8px;
            font-weight: 600;
            color: #444;
        }
        
        .form-group select,
        .form-group input {
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: white;
            font-size: 16px;
            color: #333;
        }
        
        .search-btn {
            background: #4e54c8;
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin: 0 auto;
        }
        
        .search-btn:hover {
            background: #3a3eb3;
            transform: translateY(-2px);
        }
        
        .results-container {
            width: 100%;
            margin: 0 auto;
        }
        
        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .results-title {
            font-size: 1.5rem;
            color: #333;
        }
        
        .results-info {
            color: #666;
            font-size: 1rem;
        }
        
        .results-table {
            width: 100%;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        .results-table table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .results-table th {
            background: #4e54c8;
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #3a3eb3;
        }
        
        .results-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            color: #333;
        }
        
        .results-table tr:hover {
            background: #f8f9fa;
        }
        
        .results-table tr:last-child td {
            border-bottom: none;
        }
        
        .no-results {
            text-align: center;
            padding: 40px;
            background: white;
            border-radius: 15px;
            margin: 30px 0;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .no-results i {
            font-size: 3rem;
            margin-bottom: 20px;
            color: #ccc;
        }
        
        .db-error {
            text-align: center;
            padding: 20px;
            background: #f8d7da;
            border-radius: 10px;
            margin: 20px 0;
            border-left: 4px solid #dc3545;
            color: #721c24;
        }
        
        footer {
            text-align: center;
            padding: 20px;
            background: rgba(255, 255, 255, 0.9);
            margin-top: auto;
            color: #666;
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
            .header-buttons {
                position: relative;
                top: 0;
                right: 0;
                margin: 10px auto;
                justify-content: center;
                flex-wrap: wrap;
            }
            
            h1 {
                font-size: 2rem;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .results-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .results-table {
                overflow-x: auto;
            }
            
            .results-table table {
                min-width: 800px;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-buttons">
            <div class="download-container">
                <button class="download-btn" onclick="toggleDownload()">
                    <i class="fas fa-download"></i> Download
                </button>
                <div class="download-dropdown" id="downloadDropdown">
                    <form method="POST" id="downloadForm">
                        <input type="hidden" name="academic_year" value="<?php echo $selectedAcademicYear; ?>">
                        <input type="hidden" name="semester" value="<?php echo $selectedSemester; ?>">
                        <input type="hidden" name="event_name" value="<?php echo $searchEventName; ?>">
                        <input type="hidden" name="event_type" value="<?php echo $searchEventType; ?>">
                        <input type="hidden" name="download" value="1">
                        <button type="submit" name="download_format" value="pdf" class="download-option">
                            <i class="fas fa-file-pdf"></i> PDF Format
                        </button>
                        <button type="submit" name="download_format" value="excel" class="download-option">
                            <i class="fas fa-file-excel"></i> Excel Format
                        </button>
                        <button type="submit" name="download_format" value="csv" class="download-option">
                            <i class="fas fa-file-csv"></i> CSV Format
                        </button>
                        <button type="submit" name="download_format" value="word" class="download-option">
                            <i class="fas fa-file-word"></i> Word Format
                        </button>
                    </form>
                </div>
            </div>
            <a href="homepage.php" class="home-btn">
                <i class="fas fa-home"></i> Home
            </a>
        </div>
        <h1>Event Management Dashboard</h1>
        <p class="tagline">Search and analyze event registrations by academic year and semester</p>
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
            </div>
        <?php endif; ?>
        
        <!-- Search Form -->
        <form method="POST" class="search-form">
            <div class="form-grid">
                <div class="form-group">
                    <label for="academic_year"><i class="fas fa-calendar-alt"></i> Academic Year</label>
                    <select id="academic_year" name="academic_year">
                        <option value="">All Academic Years</option>
                        <?php foreach ($academicYears as $year): ?>
                            <option value="<?php echo $year; ?>" <?php echo $selectedAcademicYear == $year ? 'selected' : ''; ?>>
                                <?php echo $year; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="semester"><i class="fas fa-book"></i> Semester</label>
                    <select id="semester" name="semester">
                        <option value="">All Semesters</option>
                        <option value="Sem1" <?php echo $selectedSemester == 'Sem1' ? 'selected' : ''; ?>>Semester 1 (January - June)</option>
                        <option value="Sem2" <?php echo $selectedSemester == 'Sem2' ? 'selected' : ''; ?>>Semester 2 (July - December)</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="event_name"><i class="fas fa-tag"></i> Event Name</label>
                    <input type="text" id="event_name" name="event_name" value="<?php echo htmlspecialchars($searchEventName); ?>" placeholder="Enter event name...">
                </div>
                
                <div class="form-group">
                    <label for="event_type"><i class="fas fa-filter"></i> Event Type</label>
                    <select id="event_type" name="event_type">
                        <option value="">All Event Types</option>
                        <option value="Hackathon" <?php echo $searchEventType == 'Hackathon' ? 'selected' : ''; ?>>Hackathon</option>
                        <option value="Seminar" <?php echo $searchEventType == 'Seminar' ? 'selected' : ''; ?>>Seminar</option>
                        <option value="Workshop" <?php echo $searchEventType == 'Workshop' ? 'selected' : ''; ?>>Workshop</option>
                        <option value="Tech Fest" <?php echo $searchEventType == 'Tech Fest' ? 'selected' : ''; ?>>Tech Fest</option>
                        <option value="Other" <?php echo $searchEventType == 'Other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
            </div>
            
            <button type="submit" name="search" class="search-btn">
                <i class="fas fa-search"></i> Search Events
            </button>
        </form>
        
        <!-- Search Results -->
        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search'])): ?>
            <div class="results-container">
                <div class="results-header">
                    <h2 class="results-title">Search Results</h2>
                    <div class="results-info">
                        <?php if (!empty($selectedAcademicYear)): ?>
                            Academic Year: <strong><?php echo $selectedAcademicYear; ?></strong> | 
                        <?php endif; ?>
                        <?php if (!empty($selectedSemester)): ?>
                            Semester: <strong><?php echo $selectedSemester; ?></strong> |
                        <?php endif; ?>
                        Found: <strong><?php echo count($searchResults); ?></strong> events
                    </div>
                </div>
                
                <?php if (!empty($searchResults)): ?>
                    <div class="results-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Event Title</th>
                                    <th>Event Type</th>
                                    <th>Student Name</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Venue</th>
                                    <th>Registration Date</th>
                                    <th>Academic Year</th>
                                    <th>Semester</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($searchResults as $event): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($event['event_title']); ?></td>
                                        <td><?php echo htmlspecialchars($event['event_type']); ?></td>
                                        <td><?php echo !empty($event['student_name']) ? htmlspecialchars($event['student_name']) : 'N/A'; ?></td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($event['start_datetime'])); ?></td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($event['end_datetime'])); ?></td>
                                        <td><?php echo htmlspecialchars($event['venue']); ?></td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($event['reg_date'])); ?></td>
                                        <td><strong><?php echo $event['calculated_academic_year']; ?></strong></td>
                                        <td><strong><?php echo $event['calculated_semester']; ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="no-results">
                        <i class="fas fa-search"></i>
                        <h3>No events found</h3>
                        <p>Try adjusting your search criteria or try a different academic period.</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <footer>
        <p>&copy; 2023 Event Management Dashboard. All rights reserved.</p>
    </footer>

    <script>
        function toggleDownload() {
            const dropdown = document.getElementById('downloadDropdown');
            dropdown.classList.toggle('show');
        }
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('downloadDropdown');
            const downloadBtn = document.querySelector('.download-btn');
            
            if (!downloadBtn.contains(event.target) && !dropdown.contains(event.target)) {
                dropdown.classList.remove('show');
            }
        });
        
        // Update download form hidden fields when search criteria change
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('.search-form');
            const downloadForm = document.getElementById('downloadForm');
            
            form.addEventListener('submit', function() {
                setTimeout(() => {
                    const academicYear = document.getElementById('academic_year').value;
                    const semester = document.getElementById('semester').value;
                    const eventName = document.getElementById('event_name').value;
                    const eventType = document.getElementById('event_type').value;
                    
                    downloadForm.querySelector('input[name="academic_year"]').value = academicYear;
                    downloadForm.querySelector('input[name="semester"]').value = semester;
                    downloadForm.querySelector('input[name="event_name"]').value = eventName;
                    downloadForm.querySelector('input[name="event_type"]').value = eventType;
                }, 100);
            });
            
            const formFields = ['academic_year', 'semester', 'event_name', 'event_type'];
            formFields.forEach(field => {
                document.getElementById(field).addEventListener('change', function() {
                    downloadForm.querySelector(`input[name="${field}"]`).value = this.value;
                });
            });
        });
    </script>
</body>
</html>