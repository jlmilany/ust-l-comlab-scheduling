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
// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get lab ID from URL if provided
$labId = isset($_GET['lab_id']) ? intval($_GET['lab_id']) : null;
// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Invalid request. Please try again.";
        header("Location: lab_schedules.php" . ($labId ? "?lab_id=" . $labId : ""));
        exit();
    }
    
    if (isset($_POST['add_schedule'])) {
        // Add new lab schedule
        $labId = intval($_POST['lab_id']);
        $dayOfWeek = trim($_POST['day_of_week']);
        $openTime = trim($_POST['open_time']);
        $closeTime = trim($_POST['close_time']);
        
        // Validate required fields
        if ($labId <= 0 || empty($dayOfWeek) || empty($openTime) || empty($closeTime)) {
            $_SESSION['error'] = "Please fill all required fields.";
            header("Location: lab_schedules.php" . ($labId ? "?lab_id=" . $labId : ""));
            exit();
        }
        
        // Validate time range
        if (strtotime($openTime) >= strtotime($closeTime)) {
            $_SESSION['error'] = "Close time must be after open time.";
            header("Location: lab_schedules.php" . ($labId ? "?lab_id=" . $labId : ""));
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
        header("Location: lab_schedules.php" . ($labId ? "?lab_id=" . $labId : ""));
        exit();
    } elseif (isset($_POST['update_schedule'])) {
        // Update lab schedule
        $scheduleId = intval($_POST['id']); // Using 'id' instead of 'schedule_id'
        $dayOfWeek = trim($_POST['day_of_week']);
        $openTime = trim($_POST['open_time']);
        $closeTime = trim($_POST['close_time']);
        
        // Validate required fields
        if (empty($dayOfWeek) || empty($openTime) || empty($closeTime)) {
            $_SESSION['error'] = "Please fill all required fields.";
            header("Location: lab_schedules.php" . ($labId ? "?lab_id=" . $labId : ""));
            exit();
        }
        
        // Validate time range
        if (strtotime($openTime) >= strtotime($closeTime)) {
            $_SESSION['error'] = "Close time must be after open time.";
            header("Location: lab_schedules.php" . ($labId ? "?lab_id=" . $labId : ""));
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
        header("Location: lab_schedules.php" . ($currentLabId ? "?lab_id=" . $currentLabId : ""));
        exit();
    } elseif (isset($_POST['delete_schedule'])) {
        // Delete lab schedule
        $scheduleId = intval($_POST['id']); // Using 'id' instead of 'schedule_id'
        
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
        header("Location: lab_schedules.php" . ($currentLabId ? "?lab_id=" . $currentLabId : ""));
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
        
        .lab-filter {
            margin-bottom: 20px;
        }
        
        .schedule-time {
            font-weight: 500;
            color: var(--primary-color);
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
        
        .modal-backdrop {
            background-color: rgba(0, 0, 0, 0.5);
        }
        
        .alert {
            border-radius: 10px;
            border: none;
        }
        
        .stats-card {
            background: var(--light-bg);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            text-align: center;
            transition: all 0.3s;
            box-shadow: var(--card-shadow);
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }
        
        .stats-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .stats-label {
            color: #666;
            font-size: 1rem;
            font-weight: 500;
        }
        
        .stats-icon {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 10px;
            opacity: 0.8;
        }
        
        .modal-body {
            padding: 1.5rem;
        }
        
        .modal-footer {
            border-top: none;
            padding-top: 0;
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
            
            .stats-card {
                margin-bottom: 15px;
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
            <h1 class="mb-0"><i class="bi bi-clock-history me-2"></i>Lab Schedules Management</h1>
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
        <div class="card lab-filter">
            <div class="card-body">
                <div class="row align-items-end">
                    <div class="col-md-8">
                        <label for="lab_filter" class="form-label">Filter by Laboratory</label>
                        <select class="form-select" id="lab_filter" onchange="window.location.href='lab_schedules.php?lab_id=' + this.value">
                            <option value="">All Laboratories</option>
                            <?php foreach ($labs as $lab): ?>
                                <option value="<?= $lab['lab_id'] ?>" <?= $labId == $lab['lab_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($lab['lab_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <a href="lab_schedules.php" class="btn btn-outline-primary w-100">
                            <i class="bi bi-arrow-counterclockwise me-2"></i>Reset Filter
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Schedules List -->
        <div class="card">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Lab Schedules List</h5>
                <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#addScheduleModal">
                    <i class="bi bi-plus-circle me-1"></i>Add Schedule
                </button>
            </div>
            <div class="card-body">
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
                            <?php if (empty($schedules)): ?>
                                <tr>
                                    <td colspan="5" class="text-center">No lab schedules found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($schedules as $schedule): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($schedule['lab_name']) ?></td>
                                        <td><?= htmlspecialchars($schedule['day_of_week']) ?></td>
                                        <td class="schedule-time"><?= date('h:i A', strtotime($schedule['open_time'])) ?></td>
                                        <td class="schedule-time"><?= date('h:i A', strtotime($schedule['close_time'])) ?></td>
                                        <td class="action-buttons">
                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $schedule['id'] ?>">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $schedule['id'] ?>">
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
    
    <!-- Add Schedule Modal -->
    <div class="modal fade" id="addScheduleModal" tabindex="-1" aria-labelledby="addScheduleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addScheduleModalLabel">Add New Lab Schedule</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="lab_schedules.php" id="addScheduleForm">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="lab_id" class="form-label">Laboratory *</label>
                            <select class="form-select" id="lab_id" name="lab_id" required>
                                <option value="">Select Laboratory</option>
                                <?php foreach ($labs as $lab): ?>
                                    <option value="<?= $lab['lab_id'] ?>" <?= $labId == $lab['lab_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($lab['lab_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="day_of_week" class="form-label">Day of Week *</label>
                            <select class="form-select" id="day_of_week" name="day_of_week" required>
                                <option value="">Select Day</option>
                                <?php foreach ($daysOfWeek as $day): ?>
                                    <option value="<?= $day ?>"><?= $day ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="open_time" class="form-label">Open Time *</label>
                                <input type="time" class="form-control" id="open_time" name="open_time" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="close_time" class="form-label">Close Time *</label>
                                <input type="time" class="form-control" id="close_time" name="close_time" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_schedule" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-1"></i>Add Schedule
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Modals -->
    <?php foreach ($schedules as $schedule): ?>
        <div class="modal fade" id="editModal<?= $schedule['id'] ?>" tabindex="-1" aria-labelledby="editModalLabel<?= $schedule['id'] ?>" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editModalLabel<?= $schedule['id'] ?>">Edit Lab Schedule</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="lab_schedules.php">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <div class="modal-body">
                            <input type="hidden" name="id" value="<?= $schedule['id'] ?>">
                            <div class="mb-3">
                                <label for="edit_day_of_week<?= $schedule['id'] ?>" class="form-label">Day of Week *</label>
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
                                    <label for="edit_open_time<?= $schedule['id'] ?>" class="form-label">Open Time *</label>
                                    <input type="time" class="form-control" id="edit_open_time<?= $schedule['id'] ?>" name="open_time" value="<?= date('H:i', strtotime($schedule['open_time'])) ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="edit_close_time<?= $schedule['id'] ?>" class="form-label">Close Time *</label>
                                    <input type="time" class="form-control" id="edit_close_time<?= $schedule['id'] ?>" name="close_time" value="<?= date('H:i', strtotime($schedule['close_time'])) ?>" required>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="update_schedule" class="btn btn-primary">Update</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    
    <!-- Delete Modals -->
    <?php foreach ($schedules as $schedule): ?>
        <div class="modal fade" id="deleteModal<?= $schedule['id'] ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?= $schedule['id'] ?>" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="deleteModalLabel<?= $schedule['id'] ?>">Delete Lab Schedule</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="lab_schedules.php">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <div class="modal-body">
                            <p>Are you sure you want to delete this lab schedule?</p>
                            <p class="text-muted">This action cannot be undone.</p>
                            <input type="hidden" name="id" value="<?= $schedule['id'] ?>">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="delete_schedule" class="btn btn-danger">Delete</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Fix modal backdrop issues
            document.querySelectorAll('.modal').forEach(modal => {
                modal.addEventListener('show.bs.modal', function() {
                    // Remove any existing backdrops
                    document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
                        backdrop.remove();
                    });
                });
                
                modal.addEventListener('hidden.bs.modal', function() {
                    // Remove any lingering backdrops
                    document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
                        backdrop.remove();
                    });
                    
                    // Reset body classes
                    document.body.classList.remove('modal-open');
                    document.body.style.paddingRight = '';
                });
            });
            
            // Clear form when add modal is hidden
            const addScheduleModal = document.getElementById('addScheduleModal');
            if (addScheduleModal) {
                addScheduleModal.addEventListener('hidden.bs.modal', function() {
                    this.querySelector('form').reset();
                });
            }
            
            // Handle form submission for add schedule
            const addScheduleForm = document.getElementById('addScheduleForm');
            if (addScheduleForm) {
                addScheduleForm.addEventListener('submit', function(e) {
                    // Add a small delay to allow the form to submit
                    setTimeout(() => {
                        const modals = document.querySelectorAll('.modal.show');
                        modals.forEach(modal => {
                            const modalInstance = bootstrap.Modal.getInstance(modal);
                            if (modalInstance) {
                                modalInstance.hide();
                            }
                        });
                    }, 100);
                });
            }
        });
    </script>
</body>
</html>