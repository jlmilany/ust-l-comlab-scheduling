<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAuth();
// Set page title
$pageTitle = "Class Schedule Management";
// Allow access for ADMIN, DEAN, and PROGRAM_CHAIRPERSON roles
$allowedRoles = ['ADMIN', 'DEAN', 'PROGRAM_CHAIRPERSON'];
if (!in_array($_SESSION['role'], $allowedRoles)) {
    header("Location: ../unauthorized.php");
    exit();
}
// Days of week for validation
$daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_schedule'])) {
        // Add new schedule
        $labId = intval($_POST['lab_id']);
        $teacherId = intval($_POST['teacher_id']);
        $departmentId = intval($_POST['department_id']);
        $section = trim($_POST['section']);
        $dayOfWeek = trim($_POST['day_of_week']);
        $startTime = trim($_POST['start_time']);
        $endTime = trim($_POST['end_time']);
        $validFrom = !empty($_POST['valid_from']) ? $_POST['valid_from'] : null;
        $validUntil = !empty($_POST['valid_until']) ? $_POST['valid_until'] : null;
        
        // Validate required fields
        if ($labId <= 0 || $teacherId <= 0 || $departmentId <= 0 || empty($section) || empty($dayOfWeek) || empty($startTime) || empty($endTime)) {
            $_SESSION['error'] = "Please fill all required fields.";
            header("Location: class_schedules.php");
            exit();
        }
        
        // Validate day of week
        if (!in_array($dayOfWeek, $daysOfWeek)) {
            $_SESSION['error'] = "Invalid day of week selected.";
            header("Location: class_schedules.php");
            exit();
        }
        
        // Validate time range
        if ($startTime >= $endTime) {
            $_SESSION['error'] = "Start time must be before end time.";
            header("Location: class_schedules.php");
            exit();
        }
        
        try {
            // Check for time conflicts using proper overlap detection
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM class_schedules 
                                      WHERE lab_id = ? AND day_of_week = ? 
                                      AND start_time < ? AND end_time > ?");
            $checkStmt->execute([$labId, $dayOfWeek, $endTime, $startTime]);
            $hasConflict = $checkStmt->fetchColumn();
            
            if ($hasConflict > 0) {
                $_SESSION['error'] = "Time conflict detected. Please choose a different time slot.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO class_schedules (department_id, day_of_week, start_time, end_time, section, teacher_id, lab_id, valid_from, valid_until) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$departmentId, $dayOfWeek, $startTime, $endTime, $section, $teacherId, $labId, $validFrom, $validUntil]);
                $_SESSION['success'] = "Class schedule added successfully!";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error adding class schedule: " . $e->getMessage();
        }
        header("Location: class_schedules.php");
        exit();
    } elseif (isset($_POST['update_schedule'])) {
        // Update schedule
        $scheduleId = intval($_POST['id']);
        $labId = intval($_POST['lab_id']);
        $teacherId = intval($_POST['teacher_id']);
        $departmentId = intval($_POST['department_id']);
        $section = trim($_POST['section']);
        $dayOfWeek = trim($_POST['day_of_week']);
        $startTime = trim($_POST['start_time']);
        $endTime = trim($_POST['end_time']);
        $validFrom = !empty($_POST['valid_from']) ? $_POST['valid_from'] : null;
        $validUntil = !empty($_POST['valid_until']) ? $_POST['valid_until'] : null;
        
        // Validate required fields
        if ($labId <= 0 || $teacherId <= 0 || $departmentId <= 0 || empty($section) || empty($dayOfWeek) || empty($startTime) || empty($endTime)) {
            $_SESSION['error'] = "Please fill all required fields.";
            header("Location: class_schedules.php");
            exit();
        }
        
        // Validate day of week
        if (!in_array($dayOfWeek, $daysOfWeek)) {
            $_SESSION['error'] = "Invalid day of week selected.";
            header("Location: class_schedules.php");
            exit();
        }
        
        // Validate time range
        if ($startTime >= $endTime) {
            $_SESSION['error'] = "Start time must be before end time.";
            header("Location: class_schedules.php");
            exit();
        }
        
        try {
            // Check for time conflicts (excluding current schedule)
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM class_schedules 
                                      WHERE lab_id = ? AND day_of_week = ? AND id != ?
                                      AND start_time < ? AND end_time > ?");
            $checkStmt->execute([$labId, $dayOfWeek, $scheduleId, $endTime, $startTime]);
            $hasConflict = $checkStmt->fetchColumn();
            
            if ($hasConflict > 0) {
                $_SESSION['error'] = "Time conflict detected. Please choose a different time slot.";
            } else {
                $stmt = $pdo->prepare("UPDATE class_schedules SET department_id = ?, day_of_week = ?, start_time = ?, end_time = ?, section = ?, teacher_id = ?, lab_id = ?, valid_from = ?, valid_until = ? WHERE id = ?");
                $stmt->execute([$departmentId, $dayOfWeek, $startTime, $endTime, $section, $teacherId, $labId, $validFrom, $validUntil, $scheduleId]);
                $_SESSION['success'] = "Class schedule updated successfully!";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error updating class schedule: " . $e->getMessage();
        }
        header("Location: class_schedules.php");
        exit();
    } elseif (isset($_POST['delete_schedule'])) {
        // Delete schedule - FIXED VERSION
        $scheduleId = intval($_POST['delete_schedule']); // Get ID from button value
        
        // Validate that we have a valid ID
        if ($scheduleId <= 0) {
            $_SESSION['error'] = "Invalid schedule ID provided.";
            header("Location: class_schedules.php");
            exit();
        }
        
        try {
            // First, verify the schedule exists
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM class_schedules WHERE id = ?");
            $checkStmt->execute([$scheduleId]);
            $exists = $checkStmt->fetchColumn();
            
            if (!$exists) {
                $_SESSION['error'] = "Schedule not found.";
            } else {
                $stmt = $pdo->prepare("DELETE FROM class_schedules WHERE id = ?");
                $stmt->execute([$scheduleId]);
                $_SESSION['success'] = "Class schedule deleted successfully!";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error deleting class schedule: " . $e->getMessage();
        }
        header("Location: class_schedules.php");
        exit();
    }
}
// Fetch all schedules with related info
try {
    $selectedDepartmentId = isset($_GET['department_id']) ? intval($_GET['department_id']) : 0;
    $selectedDayOfWeek = isset($_GET['day_of_week']) ? trim($_GET['day_of_week']) : '';
    
    $schedulesQuery = "SELECT cs.*, l.lab_name, t.teacher_name, d.department_name 
                       FROM class_schedules cs 
                       JOIN labs l ON cs.lab_id = l.lab_id 
                       JOIN teachers t ON cs.teacher_id = t.teacher_id 
                       JOIN departments d ON cs.department_id = d.department_id ";
    
    // Apply filters if they exist
    $conditions = [];
    if ($selectedDepartmentId > 0) {
        $conditions[] = "cs.department_id = $selectedDepartmentId";
    }
    if (!empty($selectedDayOfWeek) && in_array($selectedDayOfWeek, $daysOfWeek)) {
        $conditions[] = "cs.day_of_week = '$selectedDayOfWeek'";
    }
    
    if (!empty($conditions)) {
        $schedulesQuery .= " WHERE " . implode(" AND ", $conditions);
    }
    
    $schedulesQuery .= " ORDER BY 
                       CASE cs.day_of_week
                           WHEN 'Monday' THEN 1
                           WHEN 'Tuesday' THEN 2
                           WHEN 'Wednesday' THEN 3
                           WHEN 'Thursday' THEN 4
                           WHEN 'Friday' THEN 5
                           ELSE 6
                       END, 
                       cs.start_time";
                       
    $schedules = $pdo->query($schedulesQuery)->fetchAll();
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching class schedules: " . $e->getMessage();
    $schedules = [];
}
// Fetch all labs for dropdown
try {
    $labsQuery = "SELECT lab_id, lab_name FROM labs ORDER BY lab_name";
    $labs = $pdo->query($labsQuery)->fetchAll();
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching labs: " . $e->getMessage();
    $labs = [];
}
// Fetch all teachers for dropdown
try {
    $teachersQuery = "SELECT teacher_id, teacher_name FROM teachers ORDER BY teacher_name";
    $teachers = $pdo->query($teachersQuery)->fetchAll();
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching teachers: " . $e->getMessage();
    $teachers = [];
}
// Fetch all departments for dropdown
try {
    $departmentsQuery = "SELECT department_id, department_name FROM departments ORDER BY department_name";
    $departments = $pdo->query($departmentsQuery)->fetchAll();
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching departments: " . $e->getMessage();
    $departments = [];
}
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
        
        .btn-success {
            background-color: var(--success-color);
            border-color: var(--success-color);
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-success:hover {
            background-color: #27ae60;
            border-color: #27ae60;
            transform: translateY(-2px);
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
        
        .schedule-time {
            font-weight: 500;
            color: var(--primary-color);
        }
        
        .day-badge {
            background-color: var(--secondary-color);
            color: white;
            padding: 0.25em 0.6em;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .modal-header {
            background-color: var(--primary-gradient);
            color: white;
            border-radius: 15px 15px 0 0;
        }
        
        .modal-title {
            color: black;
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
        
        .filter-card {
            background: linear-gradient(to right, rgba(209, 154, 0, 0.1), rgba(209, 154, 0, 0.05));
            border-left: 4px solid var(--primary-color);
        }
        
        .filter-section {
            padding: 20px;
        }
        
        .filter-section h5 {
            color: var(--primary-color);
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .active-filter {
            background-color: rgba(209, 154, 0, 0.2);
            border-radius: 20px;
            padding: 5px 15px;
            display: inline-block;
            margin-right: 10px;
            margin-bottom: 10px;
            font-weight: 500;
        }
        
        .active-filter .btn-close {
            font-size: 0.7rem;
            margin-left: 8px;
            opacity: 0.8;
        }
        
        .active-filter .btn-close:hover {
            opacity: 1;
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
            
            .filter-section {
                padding: 15px;
            }
        }
        h5{
            color: black
        }
    </style>
</head>
<body>
    <!-- Include Sidebar -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="department-header">
            <h1 class="mb-0"><i class="bi bi-calendar-week me-2"></i>Class Schedule Management</h1>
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
                    <div class="stats-number"><?= count($schedules) ?></div>
                    <div class="stats-label">Total Schedules</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-number"><?= count(array_unique(array_column($schedules, 'lab_id'))) ?></div>
                    <div class="stats-label">Labs Used</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-number"><?= count(array_unique(array_column($schedules, 'teacher_id'))) ?></div>
                    <div class="stats-label">Teachers</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-number"><?= count(array_unique(array_column($schedules, 'department_id'))) ?></div>
                    <div class="stats-label">Departments</div>
                </div>
            </div>
        </div>
        
        <!-- Department Filter Section -->
        <div class="card mb-4 filter-card">
            <div class="card-body filter-section">
                <h5><i class="bi bi-funnel me-2"></i>Filter Schedules</h5>
                <form method="GET" action="class_schedules.php" class="row g-3">
                    <div class="col-md-4">
                        <label for="filter_department" class="form-label">Department</label>
                        <select class="form-select" id="filter_department" name="department_id">
                            <option value="0">All Departments</option>
                            <?php foreach ($departments as $department): ?>
                                <option value="<?= intval($department['department_id']) ?>" 
                                    <?= (isset($_GET['department_id']) && intval($_GET['department_id']) == intval($department['department_id'])) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($department['department_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="filter_day" class="form-label">Day of Week</label>
                        <select class="form-select" id="filter_day" name="day_of_week">
                            <option value="">All Days</option>
                            <?php foreach ($daysOfWeek as $day): ?>
                                <option value="<?= htmlspecialchars($day) ?>" 
                                    <?= (isset($_GET['day_of_week']) && $_GET['day_of_week'] == $day) ? 'selected' : '' ?>>
                                    <?= $day ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search me-2"></i>Apply Filters
                        </button>
                    </div>
                </form>
                
                <!-- Active Filters Display -->
                <?php if (isset($_GET['department_id']) && intval($_GET['department_id']) > 0 || isset($_GET['day_of_week']) && !empty($_GET['day_of_week'])): ?>
                    <div class="mt-3">
                        <div class="d-flex align-items-center mb-2">
                            <strong>Active Filters:</strong>
                            <a href="class_schedules.php" class="btn btn-sm btn-outline-secondary ms-auto">
                                <i class="bi bi-x-circle me-1"></i>Clear All
                            </a>
                        </div>
                        <div class="active-filters">
                            <?php if (isset($_GET['department_id']) && intval($_GET['department_id']) > 0): 
                                $filteredDept = array_filter($departments, function($d) {
                                    return $d['department_id'] == intval($_GET['department_id']);
                                });
                                $deptName = !empty($filteredDept) ? reset($filteredDept)['department_name'] : '';
                            ?>
                                <span class="active-filter">
                                    Department: <?= htmlspecialchars($deptName) ?>
                                    <a href="class_schedules.php?<?= isset($_GET['day_of_week']) ? 'day_of_week=' . urlencode($_GET['day_of_week']) : '' ?>" class="btn-close"></a>
                                </span>
                            <?php endif; ?>
                            
                            <?php if (isset($_GET['day_of_week']) && !empty($_GET['day_of_week'])): ?>
                                <span class="active-filter">
                                    Day: <?= htmlspecialchars($_GET['day_of_week']) ?>
                                    <a href="class_schedules.php?<?= isset($_GET['department_id']) ? 'department_id=' . intval($_GET['department_id']) : '' ?>" class="btn-close"></a>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Schedules Table Card -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-list-ul me-2"></i>
                    Class Schedules List
                    <?php if (isset($_GET['department_id']) && intval($_GET['department_id']) > 0): 
                        $filteredDept = array_filter($departments, function($d) {
                            return $d['department_id'] == intval($_GET['department_id']);
                        });
                        $deptName = !empty($filteredDept) ? reset($filteredDept)['department_name'] : '';
                    ?>
                        <span class="badge bg-light text-primary ms-2"><?= htmlspecialchars($deptName) ?></span>
                    <?php endif; ?>
                </h5>
                <div>
                    <a href="upload_feature/upload_schedule.php" class="btn btn-success me-2">
                        <i class="bi bi-file-earmark-excel me-1"></i>Upload via Excel
                    </a>
                    <button type="button" class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addScheduleModal">
                        <i class="bi bi-plus-circle me-1"></i>Add New Schedule
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Laboratory</th>
                                <th>Teacher</th>
                                <th>Department</th>
                                <th>Section</th>
                                <th>Day</th>
                                <th>Time</th>
                                <th>Validity</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($schedules)): ?>
                                <tr>
                                    <td colspan="8" class="text-center">No class schedules found matching your criteria.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($schedules as $schedule): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($schedule['lab_name']) ?></td>
                                        <td><?= htmlspecialchars($schedule['teacher_name']) ?></td>
                                        <td><?= htmlspecialchars($schedule['department_name']) ?></td>
                                        <td><?= htmlspecialchars($schedule['section']) ?></td>
                                        <td><span class="day-badge"><?= htmlspecialchars($schedule['day_of_week']) ?></span></td>
                                        <td class="schedule-time"><?= date('h:i A', strtotime($schedule['start_time'])) ?> - <?= date('h:i A', strtotime($schedule['end_time'])) ?></td>
                                        <td>
                                            <?php if (!empty($schedule['valid_from']) && !empty($schedule['valid_until'])): ?>
                                                <?= date('M j, Y', strtotime($schedule['valid_from'])) ?> - <?= date('M j, Y', strtotime($schedule['valid_until'])) ?>
                                            <?php else: ?>
                                                <span class="text-muted">Ongoing</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="action-buttons">
                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editModal<?php echo intval($schedule['id']); ?>" title="Edit Schedule">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo intval($schedule['id']); ?>" title="Delete Schedule">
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
    <div class="modal fade" id="addScheduleModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Class Schedule</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="class_schedules.php">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="lab_id" class="form-label">Laboratory *</label>
                                <select class="form-select" id="lab_id" name="lab_id" required>
                                    <option value="">Select Laboratory</option>
                                    <?php foreach ($labs as $lab): ?>
                                        <option value="<?php echo intval($lab['lab_id']); ?>"><?= htmlspecialchars($lab['lab_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="teacher_id" class="form-label">Teacher *</label>
                                <select class="form-select" id="teacher_id" name="teacher_id" required>
                                    <option value="">Select Teacher</option>
                                    <?php foreach ($teachers as $teacher): ?>
                                        <option value="<?php echo intval($teacher['teacher_id']); ?>"><?= htmlspecialchars($teacher['teacher_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="department_id" class="form-label">Department *</label>
                                <select class="form-select" id="department_id" name="department_id" required>
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $department): ?>
                                        <option value="<?php echo intval($department['department_id']); ?>"><?= htmlspecialchars($department['department_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="section" class="form-label">Section *</label>
                                <input type="text" class="form-control" id="section" name="section" placeholder="e.g., BSIT-1A" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="day_of_week" class="form-label">Day of Week *</label>
                                <select class="form-select" id="day_of_week" name="day_of_week" required>
                                    <option value="">Select Day</option>
                                    <?php foreach ($daysOfWeek as $day): ?>
                                        <option value="<?= htmlspecialchars($day) ?>"><?= $day ?></option>
                                    <?php endforeach; ?>
                                </select>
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
                                <label for="valid_from" class="form-label">Valid From</label>
                                <input type="date" class="form-control" id="valid_from" name="valid_from">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="valid_until" class="form-label">Valid Until</label>
                                <input type="date" class="form-control" id="valid_until" name="valid_until">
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
    
    <!-- Edit and Delete Modals -->
    <?php if (!empty($schedules)): ?>
        <?php foreach ($schedules as $schedule): ?>
            <!-- Edit Modal -->
            <div class="modal fade" id="editModal<?php echo intval($schedule['id']); ?>" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Class Schedule</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <form method="POST" action="class_schedules.php">
                            <div class="modal-body">
                                <input type="hidden" name="id" value="<?php echo intval($schedule['id']); ?>">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_lab_id<?php echo intval($schedule['id']); ?>" class="form-label">Laboratory *</label>
                                        <select class="form-select" id="edit_lab_id<?php echo intval($schedule['id']); ?>" name="lab_id" required>
                                            <?php foreach ($labs as $lab): ?>
                                                <option value="<?php echo intval($lab['lab_id']); ?>" <?php echo ($schedule['lab_id'] == $lab['lab_id']) ? 'selected' : ''; ?>>
                                                    <?= htmlspecialchars($lab['lab_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_teacher_id<?php echo intval($schedule['id']); ?>" class="form-label">Teacher *</label>
                                        <select class="form-select" id="edit_teacher_id<?php echo intval($schedule['id']); ?>" name="teacher_id" required>
                                            <?php foreach ($teachers as $teacher): ?>
                                                <option value="<?php echo intval($teacher['teacher_id']); ?>" <?php echo ($schedule['teacher_id'] == $teacher['teacher_id']) ? 'selected' : ''; ?>>
                                                    <?= htmlspecialchars($teacher['teacher_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_department_id<?php echo intval($schedule['id']); ?>" class="form-label">Department *</label>
                                        <select class="form-select" id="edit_department_id<?php echo intval($schedule['id']); ?>" name="department_id" required>
                                            <?php foreach ($departments as $department): ?>
                                                <option value="<?php echo intval($department['department_id']); ?>" <?php echo ($schedule['department_id'] == $department['department_id']) ? 'selected' : ''; ?>>
                                                    <?= htmlspecialchars($department['department_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_section<?php echo intval($schedule['id']); ?>" class="form-label">Section *</label>
                                        <input type="text" class="form-control" id="edit_section<?php echo intval($schedule['id']); ?>" name="section" value="<?= htmlspecialchars($schedule['section']) ?>" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="edit_day_of_week<?php echo intval($schedule['id']); ?>" class="form-label">Day of Week *</label>
                                        <select class="form-select" id="edit_day_of_week<?php echo intval($schedule['id']); ?>" name="day_of_week" required>
                                            <?php foreach ($daysOfWeek as $day): ?>
                                                <option value="<?= htmlspecialchars($day) ?>" <?php echo ($schedule['day_of_week'] == $day) ? 'selected' : ''; ?>>
                                                    <?= $day ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="edit_start_time<?php echo intval($schedule['id']); ?>" class="form-label">Start Time *</label>
                                        <input type="time" class="form-control" id="edit_start_time<?php echo intval($schedule['id']); ?>" name="start_time" value="<?= htmlspecialchars($schedule['start_time']) ?>" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="edit_end_time<?php echo intval($schedule['id']); ?>" class="form-label">End Time *</label>
                                        <input type="time" class="form-control" id="edit_end_time<?php echo intval($schedule['id']); ?>" name="end_time" value="<?= htmlspecialchars($schedule['end_time']) ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_valid_from<?php echo intval($schedule['id']); ?>" class="form-label">Valid From</label>
                                        <input type="date" class="form-control" id="edit_valid_from<?php echo intval($schedule['id']); ?>" name="valid_from" value="<?= htmlspecialchars($schedule['valid_from']) ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_valid_until<?php echo intval($schedule['id']); ?>" class="form-label">Valid Until</label>
                                        <input type="date" class="form-control" id="edit_valid_until<?php echo intval($schedule['id']); ?>" name="valid_until" value="<?= htmlspecialchars($schedule['valid_until']) ?>">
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
            
            <!-- Delete Modal - FIXED VERSION -->
            <div class="modal fade" id="deleteModal<?php echo intval($schedule['id']); ?>" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header bg-danger text-white">
                            <h5 class="modal-title">Delete Class Schedule</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <form method="POST" action="class_schedules.php">
                            <div class="modal-body">
                                <p>Are you sure you want to delete this class schedule?</p>
                                <p class="text-muted">This action cannot be undone.</p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" name="delete_schedule" value="<?php echo intval($schedule['id']); ?>" class="btn btn-danger">Delete</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add JavaScript to ensure forms are submitted properly
        document.addEventListener('DOMContentLoaded', function() {
            // Close modals after form submission
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function() {
                    // Hide all modals when form is submitted
                    const modals = document.querySelectorAll('.modal');
                    modals.forEach(modal => {
                        const modalInstance = bootstrap.Modal.getInstance(modal);
                        if (modalInstance) {
                            modalInstance.hide();
                        }
                    });
                });
            });
        });
    </script>
</body>
</html>