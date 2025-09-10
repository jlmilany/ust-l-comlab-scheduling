<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
requireAuth();
requireRole(['ADMIN', 'DEAN', 'PROGRAM_CHAIRPERSON']);
require_once __DIR__ . '/../../vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
$pageTitle = "Upload Class Schedules";
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
// Enhanced time conversion function
function excelTimeToTimeString($value) {
    // If already in time format, return as is
    if (is_string($value) && preg_match('/^([01]\d|2[0-3]):([0-5]\d)(:[0-5]\d)?$/', $value)) {
        return trim($value);
    }
    
    // Handle numeric Excel time values
    if (is_numeric($value)) {
        $secondsInDay = 24 * 60 * 60;
        $seconds = round($value * $secondsInDay);
        return gmdate('H:i:s', $seconds);
    }
    
    // Handle cases like "0.375:00" where Excel might output time as a string with a colon and decimal
    if (is_string($value) && strpos($value, ':') !== false) {
        $parts = explode(':', $value);
        if (count($parts) >= 2 && is_numeric($parts[0])) {
            $secondsInDay = 24 * 60 * 60;
            $seconds = round(floatval($parts[0]) * $secondsInDay);
            return gmdate('H:i:s', $seconds);
        }
    }
    
    // Try to parse with strtotime for formats like "8:00 AM"
    if (is_string($value)) {
        $timestamp = strtotime($value);
        if ($timestamp !== false) {
            return date('H:i:s', $timestamp);
        }
    }
    
    return trim($value);
}
// Generate template function
function generateTemplate() {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    // Set headers
    $sheet->setCellValue('A1', 'Laboratory');
    $sheet->setCellValue('B1', 'Teacher');
    $sheet->setCellValue('C1', 'Department');
    $sheet->setCellValue('D1', 'Section');
    $sheet->setCellValue('E1', 'Day');
    $sheet->setCellValue('F1', 'Start Time');
    $sheet->setCellValue('G1', 'End Time');
    
    // Add sample data
    $sheet->setCellValue('A2', 'Computer Lab 1');
    $sheet->setCellValue('B2', 'Dr. Smith');
    $sheet->setCellValue('C2', 'Computer Science');
    $sheet->setCellValue('D2', 'CS-101');
    $sheet->setCellValue('E2', 'Monday');
    $sheet->setCellValue('F2', '08:00');
    $sheet->setCellValue('G2', '10:00');
    
    // Auto-size columns
    foreach (range('A', 'G') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    
    // Style the header row
    $sheet->getStyle('A1:G1')->getFont()->setBold(true);
    $sheet->getStyle('A1:G1')->getFill()
        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
        ->getStartColor()->setARGB('FFE0E0E0');
    
    $writer = new Xlsx($spreadsheet);
    
    // Set headers for download
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="class_schedule_template.xlsx"');
    header('Cache-Control: max-age=0');
    
    $writer->save('php://output');
    exit;
}
// Handle template download
if (isset($_GET['action']) && $_GET['action'] === 'download_template') {
    generateTemplate();
}
$parsedSchedules = [];
$uploadErrors = [];
$uploadSuccess = false;
$processingTime = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_file'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Invalid request. Please try again.";
        header("Location: upload_schedule.php");
        exit();
    }
    
    if (isset($_FILES['schedule_file']) && $_FILES['schedule_file']['error'] === UPLOAD_ERR_OK) {
        $startTime = microtime(true);
        
        $fileTmpPath = $_FILES['schedule_file']['tmp_name'];
        $fileName = $_FILES['schedule_file']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedfileExtensions = ['xlsx'];
        
        if (in_array($fileExtension, $allowedfileExtensions)) {
            try {
                $spreadsheet = IOFactory::load($fileTmpPath);
                $sheet = $spreadsheet->getActiveSheet();
                $highestRow = $sheet->getHighestRow();
                $highestColumn = $sheet->getHighestColumn();
                
                $headerRow = $sheet->rangeToArray('A1:' . $highestColumn . '1', NULL, TRUE, FALSE)[0];
                $dataRows = $sheet->rangeToArray('A2:' . $highestColumn . $highestRow, NULL, TRUE, FALSE);
                
                $columnMap = [
                    'lab_name' => array_search('Laboratory', $headerRow),
                    'teacher_name' => array_search('Teacher', $headerRow),
                    'department_name' => array_search('Department', $headerRow),
                    'section' => array_search('Section', $headerRow),
                    'day_of_week' => array_search('Day', $headerRow),
                    'start_time' => array_search('Start Time', $headerRow),
                    'end_time' => array_search('End Time', $headerRow),
                ];
                
                foreach ($columnMap as $key => $colIndex) {
                    if ($colIndex === false) {
                        throw new Exception("Missing required column header: " . ucfirst(str_replace('_', ' ', $key)));
                    }
                }
                
                $labs = $pdo->query("SELECT lab_id, lab_name FROM labs")->fetchAll(PDO::FETCH_KEY_PAIR);
                $teachers = $pdo->query("SELECT teacher_id, teacher_name FROM teachers")->fetchAll(PDO::FETCH_KEY_PAIR);
                $departments = $pdo->query("SELECT department_id, department_name FROM departments")->fetchAll(PDO::FETCH_KEY_PAIR);
                $labSchedules = $pdo->query("SELECT lab_id, day_of_week, open_time, close_time FROM lab_schedules")->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($dataRows as $rowIndex => $row) {
                    $schedule = [
                        'original_row' => $rowIndex + 2,
                        'lab_name' => trim($row[$columnMap['lab_name']] ?? ''),
                        'teacher_name' => trim($row[$columnMap['teacher_name']] ?? ''),
                        'department_name' => trim($row[$columnMap['department_name']] ?? ''),
                        'section' => trim($row[$columnMap['section']] ?? ''),
                        'day_of_week' => trim($row[$columnMap['day_of_week']] ?? ''),
                        'start_time' => excelTimeToTimeString($row[$columnMap['start_time']] ?? ''),
                        'end_time' => excelTimeToTimeString($row[$columnMap['end_time']] ?? ''),
                        'status' => 'Pending',
                        'errors' => [],
                        'warnings' => [],
                        'lab_id' => null,
                        'teacher_id' => null,
                        'department_id' => null,
                    ];
                    
                    // Validate lab
                    $labId = array_search($schedule['lab_name'], $labs);
                    if ($labId !== false) {
                        $schedule['lab_id'] = $labId;
                    } else {
                        $schedule['errors'][] = "Laboratory '{$schedule['lab_name']}' not found.";
                    }
                    
                    // Validate teacher
                    $teacherId = array_search($schedule['teacher_name'], $teachers);
                    if ($teacherId !== false) {
                        $schedule['teacher_id'] = $teacherId;
                    } else {
                        $schedule['errors'][] = "Teacher '{$schedule['teacher_name']}' not found.";
                    }
                    
                    // Validate department
                    $departmentId = array_search($schedule['department_name'], $departments);
                    if ($departmentId !== false) {
                        $schedule['department_id'] = $departmentId;
                    } else {
                        $schedule['errors'][] = "Department '{$schedule['department_name']}' not found.";
                    }
                    
                    // Validate day
                    $validDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                    if (!in_array($schedule['day_of_week'], $validDays)) {
                        $schedule['errors'][] = "Invalid Day of Week: '{$schedule['day_of_week']}'.";
                    }
                    
                    // Validate time format
                    $timePattern = '/^([01]\d|2[0-3]):([0-5]\d)(:[0-5]\d)?$/';
                    
                    if (!preg_match($timePattern, $schedule['start_time'])) {
                        if (is_numeric($schedule['start_time'])) {
                            $secondsInDay = 24 * 60 * 60;
                            $seconds = round(floatval($schedule['start_time']) * $secondsInDay);
                            $schedule['start_time'] = gmdate('H:i:s', $seconds);
                        } else {
                            $schedule['errors'][] = "Invalid Start Time format: '{$schedule['start_time']}'. Expected HH:MM or HH:MM:SS.";
                        }
                    }
                    
                    if (!preg_match($timePattern, $schedule['end_time'])) {
                        if (is_numeric($schedule['end_time'])) {
                            $secondsInDay = 24 * 60 * 60;
                            $seconds = round(floatval($schedule['end_time']) * $secondsInDay);
                            $schedule['end_time'] = gmdate('H:i:s', $seconds);
                        } else {
                            $schedule['errors'][] = "Invalid End Time format: '{$schedule['end_time']}'. Expected HH:MM or HH:MM:SS.";
                        }
                    }
                    
                    // Additional validations if no errors so far
                    if (empty($schedule['errors'])) {
                        // Check if start time is before end time
                        if (strtotime($schedule['start_time']) >= strtotime($schedule['end_time'])) {
                            $schedule['errors'][] = "Start Time must be before End Time.";
                        }
                        
                        // Check lab operating hours - this is now a critical error
                        $labOperatingHours = array_filter($labSchedules, function($ls) use ($schedule) {
                            return $ls['lab_id'] == $schedule['lab_id'] && $ls['day_of_week'] == $schedule['day_of_week'];
                        });
                        
                        if (!empty($labOperatingHours)) {
                            $labOpen = strtotime(current($labOperatingHours)['open_time']);
                            $labClose = strtotime(current($labOperatingHours)['close_time']);
                            $scheduleStart = strtotime($schedule['start_time']);
                            $scheduleEnd = strtotime($schedule['end_time']);
                            
                            if ($scheduleStart < $labOpen || $scheduleEnd > $labClose) {
                                $schedule['errors'][] = "Schedule outside lab operating hours ({$schedule['day_of_week']}: " . date('h:i A', $labOpen) . " - " . date('h:i A', $labClose) . ").";
                            }
                        } else {
                            $schedule['errors'][] = "No operating hours defined for this lab on {$schedule['day_of_week']}. Please set lab hours first.";
                        }
                        
                        // Check for scheduling conflicts
                        $conflictCheckStmt = $pdo->prepare("SELECT COUNT(*) FROM class_schedules 
                                                            WHERE lab_id = ? AND day_of_week = ? 
                                                            AND ((start_time < ? AND end_time > ?) OR (start_time < ? AND end_time > ?))");
                        $conflictCheckStmt->execute([
                            $schedule['lab_id'],
                            $schedule['day_of_week'],
                            $schedule['end_time'],
                            $schedule['start_time'],
                            $schedule['start_time'],
                            $schedule['end_time']
                        ]);
                        
                        if ($conflictCheckStmt->fetchColumn() > 0) {
                            $schedule['errors'][] = "Time conflict with an existing class schedule.";
                        }
                    }
                    
                    $parsedSchedules[] = $schedule;
                }
                
                $processingTime = round(microtime(true) - $startTime, 2);
                $_SESSION['parsed_schedules'] = $parsedSchedules;
                $uploadSuccess = true;
            } catch (\PhpOffice\PhpSpreadsheet\Reader\Exception $e) {
                $uploadErrors[] = "Error reading spreadsheet: " . $e->getMessage();
            } catch (Exception $e) {
                $uploadErrors[] = "An unexpected error occurred: " . $e->getMessage();
            }
        } else {
            $uploadErrors[] = "Invalid file type. Only .xlsx files are allowed.";
        }
    } else {
        $uploadErrors[] = "Error uploading file: " . $_FILES['schedule_file']['error'];
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_save'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Invalid request. Please try again.";
        header("Location: upload_schedule.php");
        exit();
    }
    
    $schedulesToSave = $_SESSION['parsed_schedules'] ?? [];
    $savedCount = 0;
    $failedCount = 0;
    $skipErrors = isset($_POST['skip_errors']);
    
    foreach ($schedulesToSave as $schedule) {
        if ($skipErrors && !empty($schedule['errors'])) {
            $failedCount++;
            continue;
        }
        
        if (empty($schedule['errors']) && $schedule['lab_id'] && $schedule['teacher_id'] && $schedule['department_id']) {
            try {
                // Double-check lab operating hours before saving
                $labOperatingHours = $pdo->prepare("SELECT open_time, close_time FROM lab_schedules 
                                                   WHERE lab_id = ? AND day_of_week = ?");
                $labOperatingHours->execute([$schedule['lab_id'], $schedule['day_of_week']]);
                $labHours = $labOperatingHours->fetch(PDO::FETCH_ASSOC);
                
                if ($labHours) {
                    $labOpen = strtotime($labHours['open_time']);
                    $labClose = strtotime($labHours['close_time']);
                    $scheduleStart = strtotime($schedule['start_time']);
                    $scheduleEnd = strtotime($schedule['end_time']);
                    
                    if ($scheduleStart >= $labOpen && $scheduleEnd <= $labClose) {
                        $stmt = $pdo->prepare("INSERT INTO class_schedules (department_id, day_of_week, start_time, end_time, section, teacher_id, lab_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([
                            $schedule['department_id'],
                            $schedule['day_of_week'],
                            $schedule['start_time'],
                            $schedule['end_time'],
                            $schedule['section'],
                            $schedule['teacher_id'],
                            $schedule['lab_id']
                        ]);
                        $savedCount++;
                    } else {
                        error_log("Schedule rejected due to lab hours violation for row {$schedule['original_row']}");
                        $failedCount++;
                    }
                } else {
                    error_log("No lab hours defined for row {$schedule['original_row']}");
                    $failedCount++;
                }
            } catch (PDOException $e) {
                error_log("Failed to save schedule from row {$schedule['original_row']}: " . $e->getMessage());
                $failedCount++;
            }
        } else {
            $failedCount++;
        }
    }
    
    unset($_SESSION['parsed_schedules']);
    
    if ($savedCount > 0) {
        $_SESSION['success'] = "Successfully saved {$savedCount} schedules. {$failedCount} schedules failed or had errors.";
    } else {
        $_SESSION['error'] = "No schedules were saved. All schedules had errors or were not confirmed.";
    }
    
    header("Location: upload_schedule.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" />
    <style>
        :root {
            --sidebar-width: 280px; /* Updated to match new sidebar width */
            --primary-color: #D19A00;
            --secondary-color: #3498db;
            --success-color: #2ecc71;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --light-bg: #f8f9fa;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-bg);
        }
        
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
            width: calc(100% - var(--sidebar-width));
            transition: all 0.3s;
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                width: 100%;
            }
        }
        
        .department-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, #C77B00 50%, #A65E2E 100%);
            color: #fff;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        
        .card {
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        
        .card-header {
            border-radius: 8px 8px 0 0 !important;
            font-weight: 600;
        }
        
        .error-row { 
            background-color: #f8d7da; 
        }
        
        .warning-row { 
            background-color: #fff3cd; 
        }
        
        .error-message { 
            color: #842029; 
            font-size: 0.85em; 
        }
        
        .warning-message { 
            color: #664d03; 
            font-size: 0.85em; 
        }
        
        .table-responsive {
            border-radius: 8px;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table th {
            background-color: var(--primary-color);
            color: white;
            font-weight: 600;
            border-top: none;
        }
        
        .btn {
            border-radius: 6px;
            font-weight: 500;
            padding: 8px 16px;
        }
        
        .form-control, .form-select {
            border-radius: 6px;
        }
        
        .progress {
            height: 6px;
            border-radius: 3px;
        }
        
        .processing-time {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 10px;
        }
        
        .template-card {
            border-left: 4px solid var(--primary-color);
        }
        
        .stats-card {
            border-left: 4px solid var(--success-color);
        }
        
        .validation-card {
            border-left: 4px solid var(--danger-color);
        }
        
        .validation-rules {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .validation-rules h6 {
            color: var(--danger-color);
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .validation-rules ul {
            margin-bottom: 0;
            padding-left: 20px;
        }
        
        .validation-rules li {
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <?php
    // Start session if not already started
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    ?>
    <style>
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 280px;
            background: linear-gradient(135deg, #000000 0%, #1a1a1a 100%);
            padding-top: 20px;
            z-index: 1000;
            box-shadow: 2px 0 15px rgba(0,0,0,0.3);
            transition: all 0.3s;
            display: flex;
            flex-direction: column;
        }
        
        .logo-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.15);
            margin-bottom: 20px;
        }
        
        .logo {
            width: 120px; /* Increased from 80px */
            height: 120px; /* Increased from 80px */
            border-radius: 0; /* Removed circular shape */
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            background-color: transparent; /* Removed white background */
            box-shadow: none; /* Removed shadow */
        }
        
        .logo img {
            width: 100%;
            height: 100%;
            object-fit: contain; /* Ensures the image is fully visible while maintaining aspect ratio */
        }
        
        .logo i {
            font-size: 40px;
            color: #000000; /* Changed to black */
        }
        
        .logo-text {
            color: white;
            text-align: center;
        }
        
        .logo-text h2 {
            font-size: 1.4rem;
            margin: 0;
            font-weight: 700;
            line-height: 1.2;
        }
        
        .logo-text p {
            font-size: 1rem;
            margin: 5px 0 0 0;
            opacity: 0.9;
            font-weight: 500;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            margin-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #000000; /* Changed to black */
            font-weight: bold;
            font-size: 1.2rem;
            margin-right: 15px;
            box-shadow: 0 3px 8px rgba(0,0,0,0.3);
        }
        
        .user-info h5 {
            color: white;
            margin: 0;
            font-size: 1rem;
            font-weight: 600;
        }
        
        .user-info p {
            color: rgba(255,255,255,0.8);
            margin: 0;
            font-size: 0.85rem;
        }
        
        .sidebar-menu {
            padding: 0;
            margin: 0;
            list-style: none;
            flex-grow: 1;
            overflow-y: auto;
        }
        
        .sidebar-menu li {
            position: relative;
        }
        
        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 16px 20px; /* Adjusted padding for better height fit */
            color: rgba(255,255,255,0.85);
            text-decoration: none;
            transition: all 0.3s;
            font-size: 0.95rem;
            border-left: 3px solid transparent;
            height: auto; /* Ensures height fits content */
            min-height: 48px; /* Minimum height for touch targets */
        }
        
        .sidebar-menu li a:hover {
            color: white;
            background-color: rgba(255,255,255,0.1);
            border-left-color: #ffc107;
        }
        
        .sidebar-menu li a.active {
            color: white;
            background-color: rgba(255,255,255,0.15);
            border-left-color: #ffc107;
            font-weight: 500;
        }
        
        .sidebar-menu li a i {
            margin-right: 12px;
            font-size: 1.2rem;
            width: 24px;
            text-align: center;
            color: #ffc107; /* Changed icon color to yellow */
        }
        
        .sidebar-menu .sidebar-heading {
            padding: 10px 20px;
            color: rgba(255,255,255,0.6);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 20px;
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        .sidebar-footer {
            padding: 15px 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-footer a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            padding: 10px 0;
            transition: all 0.3s;
        }
        
        .sidebar-footer a:hover {
            color: white;
        }
        
        .sidebar-footer a i {
            margin-right: 10px;
            font-size: 1.1rem;
            color: #ffc107; /* Changed icon color to yellow */
        }
        
        .toggle-sidebar {
            display: none;
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1001;
            background: #000000; /* Changed to black */
            color: #ffc107; /* Changed to yellow */
            border: none;
            padding: 10px 15px;
            border-radius: 6px;
            box-shadow: 0 3px 8px rgba(0,0,0,0.3);
            transition: all 0.3s;
        }
        
        .toggle-sidebar:hover {
            background: #1a1a1a;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .logo-container h2,
            .logo-container p,
            .user-info h5,
            .user-info p,
            .sidebar-menu li a span,
            .sidebar-menu .sidebar-heading,
            .sidebar-footer a span {
                display: none;
            }
            
            .logo {
                width: 60px; /* Increased from 50px */
                height: 60px; /* Increased from 50px */
                margin-bottom: 10px;
            }
            
            .logo img {
                width: 100%;
                height: 100%;
                object-fit: contain;
            }
            
            .logo i {
                font-size: 28px;
            }
            
            .user-avatar {
                margin: 0 auto;
            }
            
            .user-profile {
                justify-content: center;
                padding: 10px;
            }
            
            .sidebar-menu li a {
                justify-content: center;
                padding: 18px 0;
                min-height: 56px; /* Adjusted for mobile touch targets */
            }
            
            .sidebar-menu li a i {
                margin: 0;
                font-size: 1.4rem;
            }
            
            .toggle-sidebar {
                display: block;
            }
            
            .sidebar.active {
                width: 280px;
            }
            
            .sidebar.active .logo-container h2,
            .sidebar.active .logo-container p,
            .sidebar.active .user-info h5,
            .sidebar.active .user-info p,
            .sidebar.active .sidebar-menu li a span,
            .sidebar.active .sidebar-menu .sidebar-heading,
            .sidebar.active .sidebar-footer a span {
                display: block;
            }
            
            .sidebar.active .user-profile {
                justify-content: flex-start;
                padding: 15px 20px;
            }
            
            .sidebar.active .user-avatar {
                margin-right: 15px;
            }
            
            .sidebar.active .sidebar-menu li a {
                justify-content: flex-start;
                padding: 16px 20px; /* Consistent with desktop */
            }
            
            .sidebar.active .sidebar-menu li a i {
                margin-right: 12px;
            }
            
            /* Adjust logo size when sidebar is expanded on mobile */
            .sidebar.active .logo {
                width: 120px;
                height: 120px;
            }
        }
    </style>
    <!-- Toggle button for mobile -->
    <button class="toggle-sidebar" id="toggleSidebar">
        <i class="bi bi-list"></i>
    </button>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <!-- Logo and Site Title -->
        <div class="logo-container">
            <div class="logo">
                <img src="../../assets/ust-logo.png" alt="UST Logo">
            </div>
            <div class="logo-text">
                <h2>UST Legazpi</h2>
                <p>Computer Laboratory Schedule Management Site</p>
                <p class="admin-panel">Admin Panel</p>
            </div>
        </div>
        
        <!-- User Profile -->
        <div class="user-profile">
            <div class="user-avatar">
                <?= strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)) ?>
            </div>
            <div class="user-info">
                <h5><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></h5>
                <p><?= htmlspecialchars($_SESSION['role'] ?? 'Role') ?></p>
            </div>
        </div>
        
        <!-- Menu Items -->
        <ul class="sidebar-menu">
            <li>
                <a href="../dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="../calendar.php" class="<?= basename($_SERVER['PHP_SELF']) == 'calendar.php' ? 'active' : '' ?>">
                    <i class="bi bi-calendar3"></i>
                    <span>Calendar</span>
                </a>
            </li>
            <li>
                <a href="../teachers.php" class="<?= basename($_SERVER['PHP_SELF']) == 'teachers.php' ? 'active' : '' ?>">
                    <i class="bi bi-people"></i>
                    <span>Teachers</span>
                </a>
            </li>
            <li>
                <a href="../labs.php" class="<?= basename($_SERVER['PHP_SELF']) == 'labs.php' ? 'active' : '' ?>">
                    <i class="bi bi-laptop"></i>
                    <span>Manage Labs</span>
                </a>
            </li>
            <li>
                <a href="../lab_schedules.php" class="<?= basename($_SERVER['PHP_SELF']) == 'lab_schedules.php' ? 'active' : '' ?>">
                    <i class="bi bi-calendar-week"></i>
                    <span>Manage Lab Schedules</span>
                </a>
            </li>
            <li>
                <a href="../class_schedules.php" class="<?= basename($_SERVER['PHP_SELF']) == 'class_schedules.php' ? 'active' : '' ?>">
                    <i class="bi bi-calendar-range"></i>
                    <span>Manage Class Schedules</span>
                </a>
            </li>
            <li>
                <a href="../lab_reservations.php" class="<?= basename($_SERVER['PHP_SELF']) == 'lab_reservations.php' ? 'active' : '' ?>">
                    <i class="bi bi-bookmark-check"></i>
                    <span>Lab Reservations</span>
                </a>
            </li>
            
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'ADMIN'): ?>
            <li class="sidebar-heading">Administration</li>
            <li>
                <a href="../manage_users.php" class="<?= basename($_SERVER['PHP_SELF']) == 'manage_users.php' ? 'active' : '' ?>">
                    <i class="bi bi-person-gear"></i>
                    <span>Manage Users</span>
                </a>
            </li>
            <li>
                <a href="../manage_departments.php" class="<?= basename($_SERVER['PHP_SELF']) == 'manage_departments.php' ? 'active' : '' ?>">
                    <i class="bi bi-building"></i>
                    <span>Departments</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
        
        <!-- Logout -->
        <div class="sidebar-footer">
            <a href="../logout.php">
                <i class="bi bi-box-arrow-right"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="department-header">
            <h1 class="mb-0"><i class="bi bi-upload me-2"></i>Upload Class Schedules</h1>
        </div>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i><?= $_SESSION['success'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i><?= $_SESSION['error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        
        <?php if (!empty($uploadErrors)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <h4 class="alert-heading"><i class="bi bi-exclamation-octagon me-2"></i>Upload Errors!</h4>
                <ul>
                    <?php foreach ($uploadErrors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-file-earmark-arrow-up me-2"></i>Upload Excel File (.xlsx)</h5>
                    </div>
                    <div class="card-body">
                        <form action="upload_schedule.php" method="POST" enctype="multipart/form-data" id="uploadForm">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>" />
                            <div class="mb-3">
                                <label for="schedule_file" class="form-label">Select Excel File</label>
                                <input class="form-control" type="file" id="schedule_file" name="schedule_file" accept=".xlsx" required />
                                <div class="form-text">Please upload an Excel file (.xlsx) containing your class schedules.</div>
                                <div class="form-text">Expected columns: "Laboratory", "Teacher", "Department", "Section", "Day", "Start Time", "End Time".</div>
                            </div>
                            <div class="progress" id="uploadProgress" style="display: none;">
                                <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 100%"></div>
                            </div>
                            <div class="processing-time" id="processingTime" style="display: none;">
                                Processing... <span id="timeElapsed">0</span> seconds
                            </div>
                            <button type="submit" name="upload_file" class="btn btn-primary mt-2">
                                <i class="bi bi-cloud-arrow-up me-2"></i>Upload and Review
                            </button>
                        </form>
                    </div>
                </div>
                
                <?php if ($uploadSuccess && !empty($parsedSchedules)): ?>
                    <div class="card mt-4">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="bi bi-check-circle me-2"></i>Review Uploaded Schedules</h5>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                <strong>Important:</strong> Schedules with errors cannot be saved. Please correct all errors before confirming.
                            </div>
                            
                            <div class="stats-card card mb-3">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4 text-center">
                                            <h5 class="text-success"><?= count(array_filter($parsedSchedules, fn($s) => empty($s['errors']))) ?></h5>
                                            <p class="mb-0">Valid Schedules</p>
                                        </div>
                                        <div class="col-md-4 text-center">
                                            <h5 class="text-danger"><?= count(array_filter($parsedSchedules, fn($s) => !empty($s['errors']))) ?></h5>
                                            <p class="mb-0">Schedules with Errors</p>
                                        </div>
                                        <div class="col-md-4 text-center">
                                            <h5 class="text-warning"><?= count(array_filter($parsedSchedules, fn($s) => !empty($s['warnings']))) ?></h5>
                                            <p class="mb-0">Schedules with Warnings</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <form action="upload_schedule.php" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>" />
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="skipErrors" name="skip_errors">
                                    <label class="form-check-label" for="skipErrors">
                                        Skip rows with errors and save only valid schedules
                                    </label>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover">
                                        <thead>
                                            <tr>
                                                <th>Row</th>
                                                <th>Laboratory</th>
                                                <th>Teacher</th>
                                                <th>Department</th>
                                                <th>Section</th>
                                                <th>Day</th>
                                                <th>Start Time</th>
                                                <th>End Time</th>
                                                <th>Status / Notes</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($parsedSchedules as $schedule): ?>
                                                <?php
                                                    $rowClass = '';
                                                    if (!empty($schedule['errors'])) {
                                                        $rowClass = 'error-row';
                                                    } elseif (!empty($schedule['warnings'])) {
                                                        $rowClass = 'warning-row';
                                                    }
                                                ?>
                                                <tr class="<?= $rowClass ?>">
                                                    <td><?= $schedule['original_row'] ?></td>
                                                    <td><?= htmlspecialchars($schedule['lab_name']) ?> (ID: <?= $schedule['lab_id'] ?? 'N/A' ?>)</td>
                                                    <td><?= htmlspecialchars($schedule['teacher_name']) ?> (ID: <?= $schedule['teacher_id'] ?? 'N/A' ?>)</td>
                                                    <td><?= htmlspecialchars($schedule['department_name']) ?> (ID: <?= $schedule['department_id'] ?? 'N/A' ?>)</td>
                                                    <td><?= htmlspecialchars($schedule['section']) ?></td>
                                                    <td><?= htmlspecialchars($schedule['day_of_week']) ?></td>
                                                    <td><?= htmlspecialchars($schedule['start_time']) ?></td>
                                                    <td><?= htmlspecialchars($schedule['end_time']) ?></td>
                                                    <td>
                                                        <?php if (!empty($schedule['errors'])): ?>
                                                            <?php foreach ($schedule['errors'] as $error): ?>
                                                                <div class="error-message"><i class="bi bi-x-circle-fill me-1"></i><?= htmlspecialchars($error) ?></div>
                                                            <?php endforeach; ?>
                                                        <?php elseif (!empty($schedule['warnings'])): ?>
                                                            <?php foreach ($schedule['warnings'] as $warning): ?>
                                                                <div class="warning-message"><i class="bi bi-exclamation-triangle-fill me-1"></i><?= htmlspecialchars($warning) ?></div>
                                                            <?php endforeach; ?>
                                                        <?php else: ?>
                                                            <span class="text-success"><i class="bi bi-check-circle-fill me-1"></i>OK</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <button type="submit" name="confirm_save" class="btn btn-success">
                                    <i class="bi bi-save me-2"></i>Confirm and Save Valid Schedules
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="col-lg-4">
                <div class="card template-card">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="bi bi-download me-2"></i>Download Template</h5>
                    </div>
                    <div class="card-body">
                        <p>Download a template Excel file with the required columns to ensure your data is formatted correctly.</p>
                        <a href="upload_schedule.php?action=download_template" class="btn btn-secondary w-100">
                            <i class="bi bi-file-earmark-arrow-down me-2"></i>Download Template
                        </a>
                    </div>
                </div>
                
                <div class="card validation-card mt-4">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0"><i class="bi bi-shield-exclamation me-2"></i>Validation Rules</h5>
                    </div>
                    <div class="card-body">
                        <div class="validation-rules">
                            <h6><i class="bi bi-x-circle-fill me-1"></i>Critical Errors (Will block saving):</h6>
                            <ul>
                                <li>Invalid laboratory, teacher, or department</li>
                                <li>Invalid day of the week</li>
                                <li>Invalid time format</li>
                                <li>Start time after end time</li>
                                <li>Schedule outside lab operating hours</li>
                                <li>No lab hours defined for the day</li>
                                <li>Time conflicts with existing schedules</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Upload Instructions</h5>
                    </div>
                    <div class="card-body">
                        <ol>
                            <li>Download the template file to see the expected format.</li>
                            <li>Fill in your schedule data in the Excel file.</li>
                            <li>Ensure all required fields are filled correctly.</li>
                            <li>Time should be in 24-hour format (HH:MM or HH:MM:SS).</li>
                            <li>Upload the file using the form on the left.</li>
                            <li>Review the parsed data and confirm to save.</li>
                        </ol>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="bi bi-question-circle me-2"></i>Common Issues</h5>
                    </div>
                    <div class="card-body">
                        <ul>
                            <li><strong>Time format errors:</strong> Ensure times are in HH:MM format.</li>
                            <li><strong>Missing data:</strong> All fields except Section are required.</li>
                            <li><strong>Invalid references:</strong> Laboratories, teachers, and departments must exist in the system.</li>
                            <li><strong>Lab hours:</strong> Schedules must be within defined lab operating hours.</li>
                            <li><strong>Time conflicts:</strong> Check for overlapping schedules in the same lab.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const toggleSidebar = document.getElementById('toggleSidebar');
            const sidebar = document.getElementById('sidebar');
            
            toggleSidebar.addEventListener('click', function() {
                sidebar.classList.toggle('active');
            });
            
            // Close sidebar when clicking outside on mobile
            document.addEventListener('click', function(event) {
                const isClickInsideSidebar = sidebar.contains(event.target);
                const isClickOnToggle = toggleSidebar.contains(event.target);
                
                if (!isClickInsideSidebar && !isClickOnToggle && window.innerWidth <= 768) {
                    sidebar.classList.remove('active');
                }
            });
            
            const uploadForm = document.getElementById('uploadForm');
            const uploadProgress = document.getElementById('uploadProgress');
            const processingTime = document.getElementById('processingTime');
            const timeElapsed = document.getElementById('timeElapsed');
            let startTime;
            
            if (uploadForm) {
                uploadForm.addEventListener('submit', function() {
                    uploadProgress.style.display = 'block';
                    processingTime.style.display = 'block';
                    startTime = Date.now();
                    
                    // Update elapsed time every second
                    const timer = setInterval(function() {
                        const elapsed = Math.floor((Date.now() - startTime) / 1000);
                        timeElapsed.textContent = elapsed;
                    }, 1000);
                    
                    // Stop timer when page unloads
                    window.addEventListener('beforeunload', function() {
                        clearInterval(timer);
                    });
                });
            }
        });
    </script>
</body>
</html>