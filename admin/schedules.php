<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAuth();

// Set page title
$pageTitle = "Lab Schedules Management";

// Allow access for ADMIN, DEAN, and PROGRAM_CHAIRPERSON roles
$allowedRoles = ['ADMIN', 'DEAN', 'PROGRAM_CHAIRPERSON'];
if (!in_array($_SESSION['role'], $allowedRoles)) {
    header("Location: ../unauthorized.php");
    exit();
}

// Get lab ID from URL if provided
$labId = isset($_GET['lab_id']) ? intval($_GET['lab_id']) : null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_schedule'])) {
        // Add new lab schedule
        $labId = intval($_POST['lab_id']);
        $dayOfWeek = trim($_POST['day_of_week']);
        $openTime = trim($_POST['open_time']);
        $closeTime = trim($_POST['close_time']);
        
        // Validate required fields
        if ($labId <= 0 || empty($dayOfWeek) || empty($openTime) || empty($closeTime)) {
            $_SESSION['error'] = "Please fill all required fields.";
            header("Location: schedules.php" . ($labId ? "?lab_id=" . $labId : ""));
            exit();
        }
        
        // Validate time range
        if (strtotime($openTime) >= strtotime($closeTime)) {
            $_SESSION['error'] = "Close time must be after open time.";
            header("Location: schedules.php" . ($labId ? "?lab_id=" . $labId : ""));
            exit();
        }
        
        try {
            // Check if schedule already exists for this lab and day
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM lab_schedules WHERE lab_id = ? AND day_of_week = ?");
            $checkStmt->execute([$labId, $dayOfWeek]);
            $exists = $checkStmt->fetchColumn();
            
            if ($exists > 0) {
                $_SESSION['error'] = "Schedule already exists for this lab on " . $dayOfWeek . ".";
            } else {
                $stmt = $pdo->prepare("INSERT INTO lab_schedules (lab_id, day_of_week, open_time, close_time) VALUES (?, ?, ?, ?)");
                $stmt->execute([$labId, $dayOfWeek, $openTime, $closeTime]);
                $_SESSION['success'] = "Lab schedule added successfully!";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error adding lab schedule: " . $e->getMessage();
        }
        header("Location: schedules.php" . ($labId ? "?lab_id=" . $labId : ""));
        exit();
    } elseif (isset($_POST['update_schedule'])) {
        // Update lab schedule
        $scheduleId = intval($_POST['id']);
        $dayOfWeek = trim($_POST['day_of_week']);
        $openTime = trim($_POST['open_time']);
        $closeTime = trim($_POST['close_time']);
        
        // Validate required fields
        if (empty($dayOfWeek) || empty($openTime) || empty($closeTime)) {
            $_SESSION['error'] = "Please fill all required fields.";
            header("Location: schedules.php" . ($labId ? "?lab_id=" . $labId : ""));
            exit();
        }
        
        // Validate time range
        if (strtotime($openTime) >= strtotime($closeTime)) {
            $_SESSION['error'] = "Close time must be after open time.";
            header("Location: schedules.php" . ($labId ? "?lab_id=" . $labId : ""));
            exit();
        }
        
        try {
            // Get lab ID for this schedule
            $getLabId = $pdo->prepare("SELECT lab_id FROM lab_schedules WHERE id = ?");
            $getLabId->execute([$scheduleId]);
            $currentLabId = $getLabId->fetchColumn();
            
            // Check if schedule already exists for this lab and day (excluding current)
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM lab_schedules WHERE lab_id = ? AND day_of_week = ? AND id != ?");
            $checkStmt->execute([$currentLabId, $dayOfWeek, $scheduleId]);
            $exists = $checkStmt->fetchColumn();
            
            if ($exists > 0) {
                $_SESSION['error'] = "Schedule already exists for this lab on " . $dayOfWeek . ".";
            } else {
                $stmt = $pdo->prepare("UPDATE lab_schedules SET day_of_week = ?, open_time = ?, close_time = ? WHERE id = ?");
                $stmt->execute([$dayOfWeek, $openTime, $closeTime, $scheduleId]);
                $_SESSION['success'] = "Lab schedule updated successfully!";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error updating lab schedule: " . $e->getMessage();
        }
        header("Location: schedules.php" . ($currentLabId ? "?lab_id=" . $currentLabId : ""));
        exit();
    } elseif (isset($_POST['delete_schedule'])) {
        // Delete lab schedule
        $scheduleId = intval($_POST['id']);
        
        try {
            // Get lab ID for this schedule before deletion
            $getLabId = $pdo->prepare("SELECT lab_id FROM lab_schedules WHERE id = ?");
            $getLabId->execute([$scheduleId]);
            $currentLabId = $getLabId->fetchColumn();
            
            $stmt = $pdo->prepare("DELETE FROM lab_schedules WHERE id = ?");
            $stmt->execute([$scheduleId]);
            $_SESSION['success'] = "Lab schedule deleted successfully!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error deleting lab schedule: " . $e->getMessage();
        }
        header("Location: schedules.php" . ($currentLabId ? "?lab_id=" . $currentLabId : ""));
        exit();
    }
}

// Fetch all labs for dropdown
try {
    $labsQuery = "SELECT lab_id, lab_name FROM labs ORDER BY lab_name";
    $labs = $pdo->query($labsQuery)->fetchAll();
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching labs: " . $e->getMessage();
    $labs = [];
}

// Fetch lab schedules
try {
    if ($labId) {
        $schedulesQuery = "SELECT ls.*, l.lab_name 
                           FROM lab_schedules ls 
                           JOIN labs l ON ls.lab_id = l.lab_id 
                           WHERE ls.lab_id = ? 
                           ORDER BY CASE ls.day_of_week 
                                WHEN 'Monday' THEN 1 
                                WHEN 'Tuesday' THEN 2 
                                WHEN 'Wednesday' THEN 3 
                                WHEN 'Thursday' THEN 4 
                                WHEN 'Friday' THEN 5 
                                WHEN 'Saturday' THEN 6 
                                WHEN 'Sunday' THEN 7 
                           END";
        $schedules = $pdo->prepare($schedulesQuery);
        $schedules->execute([$labId]);
        $schedules = $schedules->fetchAll();
    } else {
        $schedulesQuery = "SELECT ls.*, l.lab_name 
                           FROM lab_schedules ls 
                           JOIN labs l ON ls.lab_id = l.lab_id 
                           ORDER BY l.lab_name, CASE ls.day_of_week 
                                WHEN 'Monday' THEN 1 
                                WHEN 'Tuesday' THEN 2 
                                WHEN 'Wednesday' THEN 3 
                                WHEN 'Thursday' THEN 4 
                                WHEN 'Friday' THEN 5 
                                WHEN 'Saturday' THEN 6 
                                WHEN 'Sunday' THEN 7 
                           END";
        $schedules = $pdo->query($schedulesQuery)->fetchAll();
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching lab schedules: " . $e->getMessage();
    $schedules = [];
}

// Days of week for dropdown
$daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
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
            --primary-yellow: #FFC107;
            --dark-yellow: #FF8F00;
            --light-yellow: #FFF8E1;
            --accent-yellow: #FFD54F;
            --text-dark: #333333;
            --text-medium: #666666;
            --text-light: #999999;
            --bg-light: #FAFAFA;
            --border-color: #E0E0E0;
            --shadow: 0 2px 8px rgba(0,0,0,0.1);
            --shadow-hover: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        body {
            background-color: var(--bg-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-dark);
        }
        
        .main-content {
            margin-left: 260px;
            padding: 20px;
        }
        
        

         .page-header {
            background: linear-gradient(135deg, #D19A00 0%, #C77B00 50%, #A65E2E 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .page-header::before {
            content: "";
            position: absolute;
            top: -30px;
            right: -30px;
            width: 100px;
            height: 100px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
        }
        
        .page-header h1 {
            font-weight: 600;
            margin-bottom: 0;
            position: relative;
            z-index: 1;
        }
        
        .card {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            box-shadow: var(--shadow);
            margin-bottom: 25px;
            transition: all 0.3s ease;
            background: white;
        }
        
        .card:hover {
            box-shadow: var(--shadow-hover);
        }
        
        .card-header {
            background-color: var(--primary-yellow);
            color: var(--text-dark);
            font-weight: 600;
            border-bottom: 1px solid var(--border-color);
            border-radius: 8px 8px 0 0 !important;
            padding: 15px 20px;
        }
        
        .btn-primary {
            background-color: var(--primary-yellow);
            border-color: var(--primary-yellow);
            color: var(--text-dark);
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background-color: var(--dark-yellow);
            border-color: var(--dark-yellow);
            color: white;
            transform: translateY(-2px);
        }
        
        .btn-outline-primary {
            color: var(--primary-yellow);
            border-color: var(--primary-yellow);
        }
        
        .btn-outline-primary:hover {
            background-color: var(--primary-yellow);
            border-color: var(--primary-yellow);
            color: var(--text-dark);
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table th {
            background-color: var(--dark-yellow);
            color: white;
            font-weight: 600;
            border: none;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }
        
        .table td {
            vertical-align: middle;
            padding: 12px 15px;
        }
        
        .table-hover tbody tr:hover {
            background-color: var(--light-yellow);
        }
        
        .stats-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: var(--shadow);
            text-align: center;
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }
        
        .stats-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }
        
        .stats-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-yellow);
            margin-bottom: 5px;
        }
        
        .stats-label {
            color: var(--text-medium);
            font-size: 0.95rem;
            font-weight: 500;
        }
        
        .stats-icon {
            font-size: 2rem;
            color: var(--accent-yellow);
            margin-bottom: 10px;
        }
        
        .filter-section {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border-color);
        }
        
        .form-section {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border-color);
        }
        
        .form-section .card-header {
            background: linear-gradient(135deg, #4CAF50 0%, #388E3C 100%);
            color: white;
        }
        
        .modal-header {
            background: linear-gradient(135deg, var(--primary-yellow) 0%, var(--dark-yellow) 100%);
            color: white;
            border-radius: 8px 8px 0 0;
        }
        
        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }
        
        .modal-content {
            border: none;
            border-radius: 8px;
            box-shadow: var(--shadow-hover);
        }
        
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: var(--text-medium);
        }
        
        .empty-state i {
            font-size: 4rem;
            color: var(--accent-yellow);
            margin-bottom: 20px;
        }
        
        .add-button {
            position: fixed;
            bottom: 25px;
            right: 25px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-yellow) 0%, var(--dark-yellow) 100%);
            color: white;
            border: none;
            box-shadow: var(--shadow-hover);
            font-size: 24px;
            z-index: 1000;
            transition: all 0.3s ease;
        }
        
        .add-button:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(255, 193, 7, 0.4);
        }
        
        .badge {
            font-weight: 500;
            padding: 6px 10px;
            border-radius: 4px;
        }
        
        .form-control, .form-select {
            border: 1px solid var(--border-color);
            border-radius: 6px;
            padding: 10px 15px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-yellow);
            box-shadow: 0 0 0 0.2rem rgba(255, 193, 7, 0.25);
        }
        
        .alert {
            border: none;
            border-radius: 8px;
            box-shadow: var(--shadow);
        }
        
        .alert-success {
            background-color: #E8F5E9;
            color: #2E7D32;
            border-left: 4px solid #4CAF50;
        }
        
        .alert-danger {
            background-color: #FFEBEE;
            color: #C62828;
            border-left: 4px solid #F44336;
        }
        
        .action-buttons .btn {
            margin-right: 5px;
            border-radius: 6px;
            padding: 6px 12px;
            transition: all 0.3s ease;
        }
        
        .action-buttons .btn:hover {
            transform: translateY(-2px);
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 70px;
            }
            
            .stats-card {
                margin-bottom: 15px;
            }
            
            .page-header {
                padding: 20px;
            }
            
            .page-header h1 {
                font-size: 1.5rem;
            }
            
            .add-button {
                width: 50px;
                height: 50px;
                font-size: 20px;
                bottom: 20px;
                right: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Include Sidebar -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <h1 class="mb-0"><i class="bi bi-clock-history me-3"></i>Lab Schedules Management</h1>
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
            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <i class="bi bi-calendar-week stats-icon"></i>
                    <div class="stats-number"><?= count($schedules) ?></div>
                    <div class="stats-label">Total Schedules</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <i class="bi bi-building stats-icon"></i>
                    <div class="stats-number"><?= count($labs) ?></div>
                    <div class="stats-label">Total Labs</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <i class="bi bi-check-circle stats-icon"></i>
                    <?php 
                    $uniqueLabsWithSchedules = count(array_unique(array_column($schedules, 'lab_id')));
                    ?>
                    <div class="stats-number"><?= $uniqueLabsWithSchedules ?></div>
                    <div class="stats-label">Labs with Schedules</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <i class="bi bi-clock stats-icon"></i>
                    <?php 
                    $avgHoursPerDay = 0;
                    if (count($schedules) > 0) {
                        $totalMinutes = 0;
                        foreach ($schedules as $schedule) {
                            $openTime = strtotime($schedule['open_time']);
                            $closeTime = strtotime($schedule['close_time']);
                            $totalMinutes += ($closeTime - $openTime) / 60;
                        }
                        $avgHoursPerDay = round($totalMinutes / count($schedules) / 60, 1);
                    }
                    ?>
                    <div class="stats-number"><?= $avgHoursPerDay ?></div>
                    <div class="stats-label">Avg Hours per Day</div>
                </div>
            </div>
        </div>
        
        <!-- Lab Filter -->
        <div class="filter-section">
            <div class="row align-items-end">
                <div class="col-md-8">
                    <label for="lab_filter" class="form-label fw-bold">Filter by Laboratory</label>
                    <select class="form-select" id="lab_filter" onchange="window.location.href='schedules.php?lab_id=' + this.value">
                        <option value="">All Laboratories</option>
                        <?php foreach ($labs as $lab): ?>
                            <option value="<?= $lab['lab_id'] ?>" <?= $labId == $lab['lab_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($lab['lab_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <a href="schedules.php" class="btn btn-outline-primary w-100">
                        <i class="bi bi-arrow-counterclockwise me-2"></i>Reset Filter
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Schedules List -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Lab Schedules List</h5>
            </div>
            <div class="card-body p-0">
                <?php if (empty($schedules)): ?>
                    <div class="empty-state">
                        <i class="bi bi-calendar-x"></i>
                        <h3>No Lab Schedules Found</h3>
                        <p>Use the form above or click the + button to add a new lab schedule</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Laboratory</th>
                                    <th>Day of Week</th>
                                    <th>Open Time</th>
                                    <th>Close Time</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($schedules as $schedule): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <span><?= htmlspecialchars($schedule['lab_name']) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-warning text-dark"><?= htmlspecialchars($schedule['day_of_week']) ?></span>
                                        </td>
                                        <td><?= date('h:i A', strtotime($schedule['open_time'])) ?></td>
                                        <td><?= date('h:i A', strtotime($schedule['close_time'])) ?></td>
                                        <td class="action-buttons">
                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $schedule['id'] ?>" title="Edit Schedule">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $schedule['id'] ?>" title="Delete Schedule">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Add Button (Floating) -->
    <button type="button" class="add-button" data-bs-toggle="modal" data-bs-target="#addScheduleModal" title="Add New Schedule">
        <i class="bi bi-plus"></i>
    </button>
    
    <!-- Add Schedule Modal -->
    <div class="modal fade" id="addScheduleModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add New Lab Schedule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="modal_lab_id" class="form-label fw-bold">Laboratory *</label>
                            <select class="form-select" id="modal_lab_id" name="lab_id" required>
                                <option value="">Select Laboratory</option>
                                <?php foreach ($labs as $lab): ?>
                                    <option value="<?= $lab['lab_id'] ?>" <?= $labId == $lab['lab_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($lab['lab_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="modal_day_of_week" class="form-label fw-bold">Day of Week *</label>
                            <select class="form-select" id="modal_day_of_week" name="day_of_week" required>
                                <option value="">Select Day</option>
                                <?php foreach ($daysOfWeek as $day): ?>
                                    <option value="<?= $day ?>"><?= $day ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="modal_open_time" class="form-label fw-bold">Open Time *</label>
                                <input type="time" class="form-control" id="modal_open_time" name="open_time" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="modal_close_time" class="form-label fw-bold">Close Time *</label>
                                <input type="time" class="form-control" id="modal_close_time" name="close_time" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_schedule" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-2"></i>Add Schedule
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Modals -->
    <?php foreach ($schedules as $schedule): ?>
        <div class="modal fade" id="editModal<?= $schedule['id'] ?>" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Lab Schedule</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST" action="">
                        <div class="modal-body">
                            <input type="hidden" name="id" value="<?= $schedule['id'] ?>">
                            <div class="mb-3">
                                <label for="edit_day_of_week<?= $schedule['id'] ?>" class="form-label fw-bold">Day of Week *</label>
                                <select class="form-select" id="edit_day_of_week<?= $schedule['id'] ?>" name="day_of_week" required>
                                    <?php foreach ($daysOfWeek as $day): ?>
                                        <option value="<?= $day ?>" <?= $schedule['day_of_week'] == $day ? 'selected' : '' ?>>
                                            <?= $day ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="edit_open_time<?= $schedule['id'] ?>" class="form-label fw-bold">Open Time *</label>
                                    <input type="time" class="form-control" id="edit_open_time<?= $schedule['id'] ?>" name="open_time" value="<?= date('H:i', strtotime($schedule['open_time'])) ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="edit_close_time<?= $schedule['id'] ?>" class="form-label fw-bold">Close Time *</label>
                                    <input type="time" class="form-control" id="edit_close_time<?= $schedule['id'] ?>" name="close_time" value="<?= date('H:i', strtotime($schedule['close_time'])) ?>" required>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="update_schedule" class="btn btn-primary">
                                <i class="bi bi-check-circle me-2"></i>Update
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    
    <!-- Delete Modals -->
    <?php foreach ($schedules as $schedule): ?>
        <div class="modal fade" id="deleteModal<?= $schedule['id'] ?>" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title"><i class="bi bi-trash me-2"></i>Delete Lab Schedule</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST" action="">
                        <div class="modal-body">
                            <p>Are you sure you want to delete this lab schedule?</p>
                            <p class="text-muted">This action cannot be undone.</p>
                            <input type="hidden" name="id" value="<?= $schedule['id'] ?>">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="delete_schedule" class="btn btn-danger">
                                <i class="bi bi-trash me-2"></i>Delete
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>