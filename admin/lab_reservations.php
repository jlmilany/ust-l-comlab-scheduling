<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAuth();
// Set page title
$pageTitle = "Lab Reservation Management";
// Allow access for ADMIN, DEAN, and PROGRAM_CHAIRPERSON roles
$allowedRoles = ['ADMIN', 'DEAN', 'PROGRAM_CHAIRPERSON'];
if (!in_array($_SESSION['role'], $allowedRoles)) {
    header("Location: ../unauthorized.php");
    exit();
}

// Handle AJAX availability check
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'check_availability') {
    header('Content-Type: application/json');
    
    $labId = intval($_POST['lab_id']);
    $reservationDate = trim($_POST['reservation_date']);
    $startTime = trim($_POST['start_time']);
    $endTime = trim($_POST['end_time']);
    
    // Validate required fields
    if ($labId <= 0 || empty($reservationDate) || empty($startTime) || empty($endTime)) {
        echo json_encode(['error' => 'Please fill all required fields.']);
        exit();
    }
    
    // Validate reservation date is not in the past
    if (strtotime($reservationDate) < strtotime('today')) {
        echo json_encode(['error' => 'Reservation date cannot be in the past.']);
        exit();
    }
    
    // Validate end time is after start time
    if (strtotime($startTime) >= strtotime($endTime)) {
        echo json_encode(['error' => 'End time must be after start time.']);
        exit();
    }
    
    try {
        $conflicts = [];
        
        // Check for operating hours conflicts
        $dayOfWeek = date('l', strtotime($reservationDate));
        $checkOperatingHours = $pdo->prepare("SELECT open_time, close_time FROM lab_schedules 
                                            WHERE lab_id = ? AND day_of_week = ?");
        $checkOperatingHours->execute([$labId, $dayOfWeek]);
        $operatingHours = $checkOperatingHours->fetch();
        
        if (!$operatingHours) {
            $conflicts['operatingHours'] = [
                'type' => 'operating_hours',
                'message' => 'Lab is not available on this day of the week'
            ];
        } else {
            $openTime = $operatingHours['open_time'];
            $closeTime = $operatingHours['close_time'];
            
            if (strtotime($startTime) < strtotime($openTime) || strtotime($endTime) > strtotime($closeTime)) {
                $conflicts['operatingHours'] = [
                    'type' => 'operating_hours',
                    'message' => "Lab operating hours on {$dayOfWeek}: {$openTime} - {$closeTime}",
                    'open_time' => $openTime,
                    'close_time' => $closeTime
                ];
            }
        }
        
        // Check for time conflicts with class schedules
        $checkSchedules = $pdo->prepare("SELECT day_of_week, start_time, end_time, section, teacher_id FROM class_schedules 
                                       WHERE lab_id = ? AND day_of_week = ? 
                                       AND ((start_time <= ? AND end_time > ?) OR (start_time < ? AND end_time >= ?))
                                       AND (valid_from IS NULL OR valid_from <= ?)
                                       AND (valid_until IS NULL OR valid_until >= ?)");
        $checkSchedules->execute([$labId, $dayOfWeek, $startTime, $startTime, $endTime, $endTime, $reservationDate, $reservationDate]);
        $scheduleConflicts = $checkSchedules->fetchAll();
        
        if (!empty($scheduleConflicts)) {
            // Get teacher names for the conflicts
            foreach ($scheduleConflicts as &$conflict) {
                $teacherQuery = $pdo->prepare("SELECT teacher_name FROM teachers WHERE teacher_id = ?");
                $teacherQuery->execute([$conflict['teacher_id']]);
                $teacher = $teacherQuery->fetch();
                $conflict['teacher_name'] = $teacher ? $teacher['teacher_name'] : 'Unknown Teacher';
            }
            $conflicts['schedules'] = $scheduleConflicts;
        }
        
        // Check for time conflicts with other reservations
        $checkReservations = $pdo->prepare("SELECT reservation_date, start_time, end_time, status, reserved_by FROM lab_reservations 
                                           WHERE lab_id = ? AND reservation_date = ? AND status IN ('Approved', 'Pending')
                                           AND ((start_time <= ? AND end_time > ?) OR (start_time < ? AND end_time >= ?))");
        $checkReservations->execute([$labId, $reservationDate, $startTime, $startTime, $endTime, $endTime]);
        $reservationConflicts = $checkReservations->fetchAll();
        
        if (!empty($reservationConflicts)) {
            $conflicts['reservations'] = $reservationConflicts;
        }
        
        $available = empty($conflicts);
        
        echo json_encode([
            'available' => $available,
            'conflicts' => $conflicts
        ]);
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_reservation'])) {
        // Add new reservation
        $labId = intval($_POST['lab_id']);
        $reservedBy = trim($_POST['reserved_by']);
        $purpose = trim($_POST['purpose']);
        $reservationDate = trim($_POST['reservation_date']);
        $startTime = trim($_POST['start_time']);
        $endTime = trim($_POST['end_time']);
        $status = trim($_POST['status']);
        $email = trim($_POST['email'] ?? '');
        $department = trim($_POST['department'] ?? '');
        
        // Validate required fields
        if ($labId <= 0 || empty($reservedBy) || empty($purpose) || empty($reservationDate) || empty($startTime) || empty($endTime) || empty($status)) {
            $_SESSION['error'] = "Please fill all required fields.";
            header("Location: lab_reservations.php");
            exit();
        }
        
        // Validate reservation date is not in the past
        if (strtotime($reservationDate) < strtotime('today')) {
            $_SESSION['error'] = "Reservation date cannot be in the past.";
            header("Location: lab_reservations.php");
            exit();
        }
        
        // Validate end time is after start time
        if (strtotime($startTime) >= strtotime($endTime)) {
            $_SESSION['error'] = "End time must be after start time.";
            header("Location: lab_reservations.php");
            exit();
        }
        
        try {
            $conflictMessages = [];
            
            // Check for operating hours conflicts
            $dayOfWeek = date('l', strtotime($reservationDate));
            $checkOperatingHours = $pdo->prepare("SELECT open_time, close_time FROM lab_schedules 
                                                WHERE lab_id = ? AND day_of_week = ?");
            $checkOperatingHours->execute([$labId, $dayOfWeek]);
            $operatingHours = $checkOperatingHours->fetch();
            
            if (!$operatingHours) {
                $conflictMessages[] = "Lab is not available on {$dayOfWeek}.";
            } else {
                $openTime = $operatingHours['open_time'];
                $closeTime = $operatingHours['close_time'];
                
                if (strtotime($startTime) < strtotime($openTime) || strtotime($endTime) > strtotime($closeTime)) {
                    $conflictMessages[] = "Reservation time must be within lab operating hours on {$dayOfWeek}: {$openTime} - {$closeTime}.";
                }
            }
            
            // Check for time conflicts with class schedules
            $checkSchedules = $pdo->prepare("SELECT COUNT(*) FROM class_schedules 
                                           WHERE lab_id = ? AND day_of_week = ? 
                                           AND ((start_time <= ? AND end_time > ?) OR (start_time < ? AND end_time >= ?))
                                           AND (valid_from IS NULL OR valid_from <= ?)
                                           AND (valid_until IS NULL OR valid_until >= ?)");
            $checkSchedules->execute([$labId, $dayOfWeek, $startTime, $startTime, $endTime, $endTime, $reservationDate, $reservationDate]);
            $hasScheduleConflict = $checkSchedules->fetchColumn();
            
            if ($hasScheduleConflict > 0) {
                $conflictMessages[] = "Time conflict with class schedule. Please choose a different time slot.";
            }
            
            // Check for time conflicts with other reservations
            $checkReservations = $pdo->prepare("SELECT COUNT(*) FROM lab_reservations 
                                               WHERE lab_id = ? AND reservation_date = ? AND status IN ('Approved', 'Pending')
                                               AND ((start_time <= ? AND end_time > ?) OR (start_time < ? AND end_time >= ?))");
            $checkReservations->execute([$labId, $reservationDate, $startTime, $startTime, $endTime, $endTime]);
            $hasReservationConflict = $checkReservations->fetchColumn();
            
            if ($hasReservationConflict > 0) {
                $conflictMessages[] = "Time conflict with another reservation. Please choose a different time slot.";
            }
            
            if (!empty($conflictMessages)) {
                $_SESSION['error'] = implode("<br>", $conflictMessages);
            } else {
                $stmt = $pdo->prepare("INSERT INTO lab_reservations (email, department, lab_id, day_of_week, reservation_date, start_time, end_time, reserved_by, purpose, status, admin_notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '')");
                $stmt->execute([$email, $department, $labId, $dayOfWeek, $reservationDate, $startTime, $endTime, $reservedBy, $purpose, $status]);
                $_SESSION['success'] = "Lab reservation added successfully!";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error adding lab reservation: " . $e->getMessage();
        }
        header("Location: lab_reservations.php");
        exit();
    } elseif (isset($_POST['update_reservation'])) {
        // Update reservation
        $reservationId = intval($_POST['reservation_id']);
        $labId = intval($_POST['lab_id']);
        $reservedBy = trim($_POST['reserved_by']);
        $purpose = trim($_POST['purpose']);
        $reservationDate = trim($_POST['reservation_date']);
        $startTime = trim($_POST['start_time']);
        $endTime = trim($_POST['end_time']);
        $status = trim($_POST['status']);
        $email = trim($_POST['email'] ?? '');
        $department = trim($_POST['department'] ?? '');
        
        // Validate required fields
        if ($labId <= 0 || empty($reservedBy) || empty($purpose) || empty($reservationDate) || empty($startTime) || empty($endTime) || empty($status)) {
            $_SESSION['error'] = "Please fill all required fields.";
            header("Location: lab_reservations.php");
            exit();
        }
        
        // Validate reservation date is not in the past
        if (strtotime($reservationDate) < strtotime('today')) {
            $_SESSION['error'] = "Reservation date cannot be in the past.";
            header("Location: lab_reservations.php");
            exit();
        }
        
        // Validate end time is after start time
        if (strtotime($startTime) >= strtotime($endTime)) {
            $_SESSION['error'] = "End time must be after start time.";
            header("Location: lab_reservations.php");
            exit();
        }
        
        try {
            $conflictMessages = [];
            
            // Check for operating hours conflicts
            $dayOfWeek = date('l', strtotime($reservationDate));
            $checkOperatingHours = $pdo->prepare("SELECT open_time, close_time FROM lab_schedules 
                                                WHERE lab_id = ? AND day_of_week = ?");
            $checkOperatingHours->execute([$labId, $dayOfWeek]);
            $operatingHours = $checkOperatingHours->fetch();
            
            if (!$operatingHours) {
                $conflictMessages[] = "Lab is not available on {$dayOfWeek}.";
            } else {
                $openTime = $operatingHours['open_time'];
                $closeTime = $operatingHours['close_time'];
                
                if (strtotime($startTime) < strtotime($openTime) || strtotime($endTime) > strtotime($closeTime)) {
                    $conflictMessages[] = "Reservation time must be within lab operating hours on {$dayOfWeek}: {$openTime} - {$closeTime}.";
                }
            }
            
            // Check for time conflicts with class schedules
            $checkSchedules = $pdo->prepare("SELECT COUNT(*) FROM class_schedules 
                                           WHERE lab_id = ? AND day_of_week = ? 
                                           AND ((start_time <= ? AND end_time > ?) OR (start_time < ? AND end_time >= ?))
                                           AND (valid_from IS NULL OR valid_from <= ?)
                                           AND (valid_until IS NULL OR valid_until >= ?)");
            $checkSchedules->execute([$labId, $dayOfWeek, $startTime, $startTime, $endTime, $endTime, $reservationDate, $reservationDate]);
            $hasScheduleConflict = $checkSchedules->fetchColumn();
            
            if ($hasScheduleConflict > 0) {
                $conflictMessages[] = "Time conflict with class schedule. Please choose a different time slot.";
            }
            
            // Check for time conflicts with other reservations (excluding current reservation)
            $checkReservations = $pdo->prepare("SELECT COUNT(*) FROM lab_reservations 
                                               WHERE lab_id = ? AND reservation_date = ? AND status IN ('Approved', 'Pending') AND id != ?
                                               AND ((start_time <= ? AND end_time > ?) OR (start_time < ? AND end_time >= ?))");
            $checkReservations->execute([$labId, $reservationDate, $reservationId, $startTime, $startTime, $endTime, $endTime]);
            $hasReservationConflict = $checkReservations->fetchColumn();
            
            if ($hasReservationConflict > 0) {
                $conflictMessages[] = "Time conflict with another reservation. Please choose a different time slot.";
            }
            
            if (!empty($conflictMessages)) {
                $_SESSION['error'] = implode("<br>", $conflictMessages);
            } else {
                $stmt = $pdo->prepare("UPDATE lab_reservations SET email = ?, department = ?, lab_id = ?, day_of_week = ?, reservation_date = ?, start_time = ?, end_time = ?, reserved_by = ?, purpose = ?, status = ? WHERE id = ?");
                $stmt->execute([$email, $department, $labId, $dayOfWeek, $reservationDate, $startTime, $endTime, $reservedBy, $purpose, $status, $reservationId]);
                $_SESSION['success'] = "Lab reservation updated successfully!";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error updating lab reservation: " . $e->getMessage();
        }
        header("Location: lab_reservations.php");
        exit();
    } elseif (isset($_POST['delete_reservation'])) {
        // Delete reservation
        $reservationId = intval($_POST['reservation_id']);
        
        try {
            $stmt = $pdo->prepare("DELETE FROM lab_reservations WHERE id = ?");
            $stmt->execute([$reservationId]);
            $_SESSION['success'] = "Lab reservation deleted successfully!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error deleting lab reservation: " . $e->getMessage();
        }
        header("Location: lab_reservations.php");
        exit();
    }
}
// Fetch all reservations with lab info
try {
    $reservationsQuery = "SELECT lr.*, l.lab_name 
                         FROM lab_reservations lr 
                         JOIN labs l ON lr.lab_id = l.lab_id 
                         ORDER BY lr.reservation_date DESC, lr.start_time";
    $reservations = $pdo->query($reservationsQuery)->fetchAll();
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching lab reservations: " . $e->getMessage();
    $reservations = [];
}
// Fetch all labs for dropdown
try {
    $labsQuery = "SELECT lab_id, lab_name FROM labs ORDER BY lab_name";
    $labs = $pdo->query($labsQuery)->fetchAll();
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching labs: " . $e->getMessage();
    $labs = [];
}
// Fetch departments for dropdown
try {
    $departmentsQuery = "SELECT department_id, department_name FROM departments ORDER BY department_name";
    $departments = $pdo->query($departmentsQuery)->fetchAll();
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching departments: " . $e->getMessage();
    $departments = [];
}
// Fetch lab operating hours
$labOperatingHours = [];
try {
    $hoursQuery = "SELECT * FROM lab_schedules ORDER BY lab_id, FIELD(day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday')";
    $hoursResult = $pdo->query($hoursQuery);
    
    while ($row = $hoursResult->fetch()) {
        if (!isset($labOperatingHours[$row['lab_id']])) {
            $labOperatingHours[$row['lab_id']] = [];
        }
        $labOperatingHours[$row['lab_id']][$row['day_of_week']] = [
            'open_time' => $row['open_time'],
            'close_time' => $row['close_time']
        ];
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching lab operating hours: " . $e->getMessage();
}
// Status options
$statusOptions = ['Pending', 'Approved', 'Rejected', 'Cancelled'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #D19A00 0%, #C77B00 50%, #A65E2E 100%);
            --primary-color: #D19A00;
            --secondary-color: #3498db;
            --success-color: #2ecc71;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --light-bg: #f8f9fa;
            --card-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --hover-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
        }
        
        body {
            background-color: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px;
        }
        
        .main-content {
            margin-left: 260px;
            padding: 20px;
            transition: all 0.3s;
        }
        
        .department-header {
            background: var(--primary-gradient);
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: var(--card-shadow);
            position: relative;
            overflow: hidden;
        }
        
        .department-header::before {
            content: "";
            position: absolute;
            top: -50px;
            right: -50px;
            width: 150px;
            height: 150px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }
        
        .department-header h1 {
            font-weight: 700;
            margin-bottom: 5px;
            position: relative;
            z-index: 1;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            margin-bottom: 25px;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            background-color: #b08800;
            border-color: #b08800;
            transform: translateY(-2px);
        }
        
        .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-outline-primary:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            border: 1px solid #ddd;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(209, 154, 0, 0.25);
        }
        
        .table th {
            background-color: var(--primary-color);
            color: white;
            border: none;
            font-weight: 600;
        }
        
        .table td {
            vertical-align: middle;
        }
        
        .action-buttons .btn {
            margin-right: 5px;
            border-radius: 8px;
        }
        
        .status-badge {
            font-size: 0.85rem;
            padding: 0.35em 0.65em;
        }
        
        .reservation-date {
            font-weight: 500;
            color: var(--primary-color);
        }
        
        .purpose-text {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .modal-header {
            background-color: var(--primary-gradient);
            color: white;
            border-radius: 15px 15px 0 0;
        }
        
        .modal-title {
            color:black;
        }
        
        .modal-content {
            border-radius: 15px;
            border: none;
        }
        
        .alert {
            border-radius: 10px;
            border: none;
        }
        
        .stats-card {
            background: var(--light-bg);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            text-align: center;
            transition: transform 0.3s;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
        }
        
        .stats-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .stats-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .availability-indicator {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: 8px;
        }
        
        .available {
            background-color: var(--success-color);
        }
        
        .unavailable {
            background-color: var(--danger-color);
        }
        
        .partial {
            background-color: var(--warning-color);
        }
        
        .lab-schedule {
            font-size: 0.85rem;
            color: #666;
            margin-top: 5px;
        }
        
        .conflict-warning {
            background-color: #fff3cd;
            border-left: 4px solid var(--warning-color);
            padding: 10px;
            margin-top: 10px;
            border-radius: 0 5px 5px 0;
        }
        
        .operating-hours {
            font-size: 0.85rem;
            color: #666;
            margin-top: 5px;
        }
        
        .hours-badge {
            font-size: 0.75rem;
            padding: 0.25em 0.5em;
            background-color: #e9ecef;
            border-radius: 4px;
            margin-right: 4px;
        }
        
        .lab-info-card {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .lab-info-title {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .hours-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 8px;
        }
        
        .hours-day {
            font-weight: 500;
            font-size: 0.85rem;
        }
        
        .hours-time {
            font-size: 0.8rem;
            color: #666;
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 70px;
            }
            
            .card {
                margin-bottom: 20px;
            }
            
            .department-header {
                padding: 20px;
            }
            
            .department-header h1 {
                font-size: 1.5rem;
            }
            
            .hours-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <!-- Include Sidebar -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="department-header">
            <h1 class="mb-0"><i class="bi bi-calendar-check me-2"></i>Lab Reservation Management</h1>
        </div>
        
        <!-- Success/Error Messages -->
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
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-number"><?= count($reservations) ?></div>
                    <div class="stats-label">Total Reservations</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-number"><?= count(array_filter($reservations, function($r) { return $r['status'] === 'Approved'; })) ?></div>
                    <div class="stats-label">Approved</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-number"><?= count(array_filter($reservations, function($r) { return $r['status'] === 'Pending'; })) ?></div>
                    <div class="stats-label">Pending</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-number"><?= count(array_filter($reservations, function($r) { return strtotime($r['reservation_date']) >= strtotime('today'); })) ?></div>
                    <div class="stats-label">Upcoming</div>
                </div>
            </div>
        </div>
        
        <!-- Lab Operating Hours Information -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Laboratory Operating Hours</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($labs as $lab): ?>
                        <div class="col-md-4 mb-3">
                            <div class="lab-info-card">
                                <div class="lab-info-title"><?= htmlspecialchars($lab['lab_name']) ?></div>
                                <div class="hours-grid">
                                    <?php
                                    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                                    foreach ($days as $day) {
                                        if (isset($labOperatingHours[$lab['lab_id']][$day])) {
                                            $hours = $labOperatingHours[$lab['lab_id']][$day];
                                            echo '<div class="mb-2">';
                                            echo '<div class="hours-day">' . substr($day, 0, 3) . '</div>';
                                            echo '<div class="hours-time">' . date('h:i A', strtotime($hours['open_time'])) . ' - ' . date('h:i A', strtotime($hours['close_time'])) . '</div>';
                                            echo '</div>';
                                        } else {
                                            echo '<div class="mb-2">';
                                            echo '<div class="hours-day">' . substr($day, 0, 3) . '</div>';
                                            echo '<div class="hours-time">Closed</div>';
                                            echo '</div>';
                                        }
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <!-- Reservations List -->
        <div class="card">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Lab Reservations List</h5>
                <button type="button" class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addReservationModal">
                    <i class="bi bi-plus-circle me-2"></i>Add New Reservation
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Laboratory</th>
                                <th>Reserved By</th>
                                <th>Purpose</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($reservations)): ?>
                                <tr>
                                    <td colspan="7" class="text-center">No lab reservations found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($reservations as $reservation): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <?= htmlspecialchars($reservation['lab_name']) ?>
                                                <div class="lab-schedule">
                                                    <?php
                                                    // Check availability status
                                                    $dayOfWeek = date('l', strtotime($reservation['reservation_date']));
                                                    $checkSchedules = $pdo->prepare("SELECT start_time, end_time FROM class_schedules 
                                                                                   WHERE lab_id = ? AND day_of_week = ?");
                                                    $checkSchedules->execute([$reservation['lab_id'], $dayOfWeek]);
                                                    $schedules = $checkSchedules->fetchAll();
                                                    
                                                    if (!empty($schedules)) {
                                                        echo '<span class="availability-indicator partial"></span>Partial availability';
                                                    } else {
                                                        echo '<span class="availability-indicator available"></span>Available';
                                                    }
                                                    ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($reservation['reserved_by']) ?></td>
                                        <td>
                                            <div class="purpose-text" title="<?= htmlspecialchars($reservation['purpose']) ?>">
                                                <?= htmlspecialchars($reservation['purpose']) ?>
                                            </div>
                                        </td>
                                        <td class="reservation-date"><?= date('M d, Y', strtotime($reservation['reservation_date'])) ?></td>
                                        <td><?= date('h:i A', strtotime($reservation['start_time'])) ?> - <?= date('h:i A', strtotime($reservation['end_time'])) ?></td>
                                        <td>
                                            <?php
                                            $statusClass = '';
                                            switch ($reservation['status']) {
                                                case 'Approved':
                                                    $statusClass = 'bg-success';
                                                    break;
                                                case 'Pending':
                                                    $statusClass = 'bg-warning text-dark';
                                                    break;
                                                case 'Rejected':
                                                    $statusClass = 'bg-danger';
                                                    break;
                                                case 'Cancelled':
                                                    $statusClass = 'bg-secondary';
                                                    break;
                                            }
                                            ?>
                                            <span class="badge status-badge <?= $statusClass ?>"><?= htmlspecialchars($reservation['status']) ?></span>
                                        </td>
                                        <td class="action-buttons">
                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $reservation['id'] ?>" title="Edit Reservation">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $reservation['id'] ?>" title="Delete Reservation">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Reservation Modal -->
    <div class="modal fade" id="addReservationModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add New Lab Reservation</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="lab_id" class="form-label">Laboratory *</label>
                                <select class="form-select" id="lab_id" name="lab_id" required>
                                    <option value="">Select Laboratory</option>
                                    <?php foreach ($labs as $lab): ?>
                                        <option value="<?= $lab['lab_id'] ?>"><?= htmlspecialchars($lab['lab_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div id="labOperatingHours" class="operating-hours mt-2"></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="reserved_by" class="form-label">Reserved By *</label>
                                <input type="text" class="form-control" id="reserved_by" name="reserved_by" placeholder="Name of person reserving" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" placeholder="Email address">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="department" class="form-label">Department</label>
                                <select class="form-select" id="department" name="department">
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $department): ?>
                                        <option value="<?= $department['department_id'] ?>"><?= htmlspecialchars($department['department_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label for="purpose" class="form-label">Purpose *</label>
                                <textarea class="form-control" id="purpose" name="purpose" rows="2" placeholder="Purpose of reservation" required></textarea>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="reservation_date" class="form-label">Reservation Date *</label>
                                <input type="date" class="form-control" id="reservation_date" name="reservation_date" min="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="start_time" class="form-label">Start Time *</label>
                                <input type="time" class="form-control" id="start_time" name="start_time" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="end_time" class="form-label">End Time *</label>
                                <input type="time" class="form-control" id="end_time" name="end_time" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="status" class="form-label">Status *</label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="">Select Status</option>
                                    <?php foreach ($statusOptions as $status): ?>
                                        <option value="<?= $status ?>"><?= $status ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-label">Availability Check</div>
                                <div id="availabilityResult" class="p-3 rounded bg-light">
                                    <p class="mb-0">Select date and time to check availability</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_reservation" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-2"></i>Add Reservation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Modals -->
    <?php foreach ($reservations as $reservation): ?>
        <div class="modal fade" id="editModal<?= $reservation['id'] ?>" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Lab Reservation</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST" action="">
                        <div class="modal-body">
                            <input type="hidden" name="reservation_id" value="<?= $reservation['id'] ?>">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="edit_lab_id<?= $reservation['id'] ?>" class="form-label">Laboratory *</label>
                                    <select class="form-select" id="edit_lab_id<?= $reservation['id'] ?>" name="lab_id" required>
                                        <?php foreach ($labs as $lab): ?>
                                            <option value="<?= $lab['lab_id'] ?>" <?= $reservation['lab_id'] == $lab['lab_id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($lab['lab_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div id="editLabOperatingHours<?= $reservation['id'] ?>" class="operating-hours mt-2"></div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="edit_reserved_by<?= $reservation['id'] ?>" class="form-label">Reserved By *</label>
                                    <input type="text" class="form-control" id="edit_reserved_by<?= $reservation['id'] ?>" name="reserved_by" value="<?= htmlspecialchars($reservation['reserved_by']) ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="edit_email<?= $reservation['id'] ?>" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="edit_email<?= $reservation['id'] ?>" name="email" value="<?= htmlspecialchars($reservation['email']) ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="edit_department<?= $reservation['id'] ?>" class="form-label">Department</label>
                                    <select class="form-select" id="edit_department<?= $reservation['id'] ?>" name="department">
                                        <option value="">Select Department</option>
                                        <?php foreach ($departments as $department): ?>
                                            <option value="<?= $department['department_id'] ?>" <?= $reservation['department'] == $department['department_id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($department['department_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label for="edit_purpose<?= $reservation['id'] ?>" class="form-label">Purpose *</label>
                                    <textarea class="form-control" id="edit_purpose<?= $reservation['id'] ?>" name="purpose" rows="2" required><?= htmlspecialchars($reservation['purpose']) ?></textarea>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="edit_reservation_date<?= $reservation['id'] ?>" class="form-label">Reservation Date *</label>
                                    <input type="date" class="form-control" id="edit_reservation_date<?= $reservation['id'] ?>" name="reservation_date" value="<?= $reservation['reservation_date'] ?>" min="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="edit_start_time<?= $reservation['id'] ?>" class="form-label">Start Time *</label>
                                    <input type="time" class="form-control" id="edit_start_time<?= $reservation['id'] ?>" name="start_time" value="<?= date('H:i', strtotime($reservation['start_time'])) ?>" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="edit_end_time<?= $reservation['id'] ?>" class="form-label">End Time *</label>
                                    <input type="time" class="form-control" id="edit_end_time<?= $reservation['id'] ?>" name="end_time" value="<?= date('H:i', strtotime($reservation['end_time'])) ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="edit_status<?= $reservation['id'] ?>" class="form-label">Status *</label>
                                    <select class="form-select" id="edit_status<?= $reservation['id'] ?>" name="status" required>
                                        <?php foreach ($statusOptions as $status): ?>
                                            <option value="<?= $status ?>" <?= $reservation['status'] == $status ? 'selected' : '' ?>>
                                                <?= $status ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="form-label">Availability Check</div>
                                    <div id="editAvailabilityResult<?= $reservation['id'] ?>" class="p-3 rounded bg-light">
                                        <p class="mb-0">Select date and time to check availability</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="update_reservation" class="btn btn-primary">
                                <i class="bi bi-pencil me-2"></i>Update
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    
    <!-- Delete Modals -->
    <?php foreach ($reservations as $reservation): ?>
        <div class="modal fade" id="deleteModal<?= $reservation['id'] ?>" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title"><i class="bi bi-trash me-2"></i>Delete Lab Reservation</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST" action="">
                        <div class="modal-body">
                            <p>Are you sure you want to delete this lab reservation?</p>
                            <p class="text-muted">This action cannot be undone.</p>
                            <input type="hidden" name="reservation_id" value="<?= $reservation['id'] ?>">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="delete_reservation" class="btn btn-danger">
                                <i class="bi bi-trash me-2"></i>Delete
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Lab operating hours data
            const labOperatingHours = <?= json_encode($labOperatingHours) ?>;
            
            // Function to display lab operating hours
            function displayLabOperatingHours(labId, targetElement) {
                if (!labId || !labOperatingHours[labId]) {
                    targetElement.innerHTML = '';
                    return;
                }
                
                const hours = labOperatingHours[labId];
                let html = '<div class="hours-grid">';
                
                const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                days.forEach(day => {
                    if (hours[day]) {
                        html += `
                            <div class="mb-1">
                                <div class="hours-day">${day.substring(0, 3)}</div>
                                <div class="hours-time">${formatTime(hours[day].open_time)} - ${formatTime(hours[day].close_time)}</div>
                            </div>
                        `;
                    } else {
                        html += `
                            <div class="mb-1">
                                <div class="hours-day">${day.substring(0, 3)}</div>
                                <div class="hours-time">Closed</div>
                            </div>
                        `;
                    }
                });
                
                html += '</div>';
                targetElement.innerHTML = html;
            }
            
            // Function to format time
            function formatTime(timeString) {
                const [hours, minutes] = timeString.split(':');
                const date = new Date();
                date.setHours(parseInt(hours));
                date.setMinutes(parseInt(minutes));
                return date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
            }
            
            // Function to check lab availability
            function checkAvailability(labId, date, startTime, endTime, targetElement) {
                if (!labId || !date || !startTime || !endTime) {
                    targetElement.innerHTML = '<p class="mb-0">Select date and time to check availability</p>';
                    return;
                }
                
                // Validate end time is after start time
                if (startTime >= endTime) {
                    targetElement.innerHTML = '<div class="conflict-warning"><i class="bi bi-exclamation-triangle me-2"></i>End time must be after start time</div>';
                    return;
                }
                
                // Create a FormData object
                const formData = new FormData();
                formData.append('action', 'check_availability');
                formData.append('lab_id', labId);
                formData.append('reservation_date', date);
                formData.append('start_time', startTime);
                formData.append('end_time', endTime);
                
                // Send the AJAX request
                fetch('lab_reservations.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        targetElement.innerHTML = `<div class="conflict-warning"><i class="bi bi-exclamation-triangle me-2"></i>${data.error}</div>`;
                        return;
                    }
                    
                    if (data.available) {
                        targetElement.innerHTML = `
                            <div class="d-flex align-items-center">
                                <span class="availability-indicator available"></span>
                                <span>Lab is available for the selected time slot</span>
                            </div>
                        `;
                    } else {
                        let conflictsHtml = '<div class="conflict-warning"><i class="bi bi-exclamation-triangle me-2"></i><strong>Time conflicts detected:</strong><ul class="mb-0 mt-2">';
                        
                        if (data.conflicts.operatingHours) {
                            const hours = data.conflicts.operatingHours;
                            conflictsHtml += `<li>${hours.message}</li>`;
                        }
                        
                        if (data.conflicts.schedules && data.conflicts.schedules.length > 0) {
                            conflictsHtml += '<li>Conflicts with class schedules:';
                            conflictsHtml += '<ul>';
                            data.conflicts.schedules.forEach(conflict => {
                                conflictsHtml += `<li>${conflict.day_of_week}: ${formatTime(conflict.start_time)} - ${formatTime(conflict.end_time)} (${conflict.section} - ${conflict.teacher_name})</li>`;
                            });
                            conflictsHtml += '</ul></li>';
                        }
                        
                        if (data.conflicts.reservations && data.conflicts.reservations.length > 0) {
                            conflictsHtml += '<li>Conflicts with other reservations:';
                            conflictsHtml += '<ul>';
                            data.conflicts.reservations.forEach(conflict => {
                                conflictsHtml += `<li>${conflict.reservation_date}: ${formatTime(conflict.start_time)} - ${formatTime(conflict.end_time)} (${conflict.status}) - Reserved by: ${conflict.reserved_by}</li>`;
                            });
                            conflictsHtml += '</ul></li>';
                        }
                        
                        conflictsHtml += '</ul></div>';
                        targetElement.innerHTML = conflictsHtml;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    targetElement.innerHTML = '<div class="conflict-warning"><i class="bi bi-exclamation-triangle me-2"></i>Error checking availability</div>';
                });
            }
            
            // Add event listeners for add modal
            const addLabId = document.getElementById('lab_id');
            const addDate = document.getElementById('reservation_date');
            const addStartTime = document.getElementById('start_time');
            const addEndTime = document.getElementById('end_time');
            const addAvailabilityResult = document.getElementById('availabilityResult');
            const addLabOperatingHours = document.getElementById('labOperatingHours');
            
            function checkAddAvailability() {
                checkAvailability(
                    addLabId.value,
                    addDate.value,
                    addStartTime.value,
                    addEndTime.value,
                    addAvailabilityResult
                );
            }
            
            addLabId.addEventListener('change', function() {
                displayLabOperatingHours(this.value, addLabOperatingHours);
                checkAddAvailability();
            });
            addDate.addEventListener('change', checkAddAvailability);
            addStartTime.addEventListener('change', checkAddAvailability);
            addEndTime.addEventListener('change', checkAddAvailability);
            
            // Add event listeners for edit modals
            <?php foreach ($reservations as $reservation): ?>
                const editLabId<?= $reservation['id'] ?> = document.getElementById('edit_lab_id<?= $reservation['id'] ?>');
                const editDate<?= $reservation['id'] ?> = document.getElementById('edit_reservation_date<?= $reservation['id'] ?>');
                const editStartTime<?= $reservation['id'] ?> = document.getElementById('edit_start_time<?= $reservation['id'] ?>');
                const editEndTime<?= $reservation['id'] ?> = document.getElementById('edit_end_time<?= $reservation['id'] ?>');
                const editAvailabilityResult<?= $reservation['id'] ?> = document.getElementById('editAvailabilityResult<?= $reservation['id'] ?>');
                const editLabOperatingHours<?= $reservation['id'] ?> = document.getElementById('editLabOperatingHours<?= $reservation['id'] ?>');
                
                function checkEditAvailability<?= $reservation['id'] ?>() {
                    checkAvailability(
                        editLabId<?= $reservation['id'] ?>.value,
                        editDate<?= $reservation['id'] ?>.value,
                        editStartTime<?= $reservation['id'] ?>.value,
                        editEndTime<?= $reservation['id'] ?>.value,
                        editAvailabilityResult<?= $reservation['id'] ?>
                    );
                }
                
                editLabId<?= $reservation['id'] ?>.addEventListener('change', function() {
                    displayLabOperatingHours(this.value, editLabOperatingHours<?= $reservation['id'] ?>);
                    checkEditAvailability<?= $reservation['id'] ?>();
                });
                editDate<?= $reservation['id'] ?>.addEventListener('change', checkEditAvailability<?= $reservation['id'] ?>);
                editStartTime<?= $reservation['id'] ?>.addEventListener('change', checkEditAvailability<?= $reservation['id'] ?>);
                editEndTime<?= $reservation['id'] ?>.addEventListener('change', checkEditAvailability<?= $reservation['id'] ?>);
                
                // Initial check when modal is shown
                document.getElementById('editModal<?= $reservation['id'] ?>').addEventListener('shown.bs.modal', function() {
                    displayLabOperatingHours(editLabId<?= $reservation['id'] ?>.value, editLabOperatingHours<?= $reservation['id'] ?>);
                    checkEditAvailability<?= $reservation['id'] ?>();
                });
            <?php endforeach; ?>
            
            // Reset add form when modal is hidden
            document.getElementById('addReservationModal').addEventListener('hidden.bs.modal', function() {
                document.getElementById('lab_id').value = '';
                document.getElementById('reserved_by').value = '';
                document.getElementById('email').value = '';
                document.getElementById('department').value = '';
                document.getElementById('purpose').value = '';
                document.getElementById('reservation_date').value = '';
                document.getElementById('start_time').value = '';
                document.getElementById('end_time').value = '';
                document.getElementById('status').value = '';
                addLabOperatingHours.innerHTML = '';
                addAvailabilityResult.innerHTML = '<p class="mb-0">Select date and time to check availability</p>';
            });
        });
    </script>
</body>
</html>