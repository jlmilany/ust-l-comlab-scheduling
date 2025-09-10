<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAuth();
// Set page title
$pageTitle = "Laboratories Management";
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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Invalid request. Please try again.";
        header("Location: labs.php");
        exit();
    }
    
    if (isset($_POST['add_lab'])) {
        // Add new lab
        $labName = trim($_POST['lab_name']);
        $labCapacity = intval($_POST['lab_capacity']);
        $labDescription = trim($_POST['lab_description']);
        
        // Validate input
        if (empty($labName)) {
            $_SESSION['error'] = "Laboratory name is required.";
        } elseif (strlen($labName) < 3 || strlen($labName) > 100) {
            $_SESSION['error'] = "Laboratory name must be between 3 and 100 characters.";
        } elseif ($labCapacity <= 0) {
            $_SESSION['error'] = "Capacity must be a positive number.";
        } else {
            try {
                // Check if lab already exists
                $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM labs WHERE lab_name = ?");
                $checkStmt->execute([$labName]);
                
                if ($checkStmt->fetchColumn() > 0) {
                    $_SESSION['error'] = "A laboratory with this name already exists.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO labs (lab_name, capacity, description) VALUES (?, ?, ?)");
                    $stmt->execute([$labName, $labCapacity, $labDescription]);
                    $_SESSION['success'] = "Laboratory added successfully!";
                }
            } catch (PDOException $e) {
                $_SESSION['error'] = "Error adding laboratory: " . $e->getMessage();
            }
        }
        header("Location: labs.php");
        exit();
    } elseif (isset($_POST['update_lab'])) {
        // Update lab
        $labId = intval($_POST['lab_id']);
        $labName = trim($_POST['lab_name']);
        $labCapacity = intval($_POST['lab_capacity']);
        $labDescription = trim($_POST['lab_description']);
        
        // Validate input
        if (empty($labName)) {
            $_SESSION['error'] = "Laboratory name is required.";
        } elseif (strlen($labName) < 3 || strlen($labName) > 100) {
            $_SESSION['error'] = "Laboratory name must be between 3 and 100 characters.";
        } elseif ($labCapacity <= 0) {
            $_SESSION['error'] = "Capacity must be a positive number.";
        } else {
            try {
                // Check if lab already exists (excluding current lab)
                $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM labs WHERE lab_name = ? AND lab_id != ?");
                $checkStmt->execute([$labName, $labId]);
                
                if ($checkStmt->fetchColumn() > 0) {
                    $_SESSION['error'] = "A laboratory with this name already exists.";
                } else {
                    $stmt = $pdo->prepare("UPDATE labs SET lab_name = ?, capacity = ?, description = ? WHERE lab_id = ?");
                    $stmt->execute([$labName, $labCapacity, $labDescription, $labId]);
                    $_SESSION['success'] = "Laboratory updated successfully!";
                }
            } catch (PDOException $e) {
                $_SESSION['error'] = "Error updating laboratory: " . $e->getMessage();
            }
        }
        header("Location: labs.php");
        exit();
    } elseif (isset($_POST['delete_lab'])) {
        // Delete lab
        $labId = intval($_POST['lab_id']);
        
        try {
            // Check if lab has schedules or reservations
            $checkSchedules = $pdo->prepare("SELECT COUNT(*) FROM class_schedules WHERE lab_id = ?");
            $checkSchedules->execute([$labId]);
            $hasSchedules = $checkSchedules->fetchColumn();
            
            $checkReservations = $pdo->prepare("SELECT COUNT(*) FROM lab_reservations WHERE lab_id = ?");
            $checkReservations->execute([$labId]);
            $hasReservations = $checkReservations->fetchColumn();
            
            if ($hasSchedules > 0 || $hasReservations > 0) {
                $_SESSION['error'] = "Cannot delete laboratory. It has associated schedules or reservations.";
            } else {
                // Also delete lab schedules
                $pdo->prepare("DELETE FROM lab_schedules WHERE lab_id = ?")->execute([$labId]);
                
                $stmt = $pdo->prepare("DELETE FROM labs WHERE lab_id = ?");
                $stmt->execute([$labId]);
                $_SESSION['success'] = "Laboratory deleted successfully!";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error deleting laboratory: " . $e->getMessage();
        }
        header("Location: labs.php");
        exit();
    } elseif (isset($_POST['add_schedule'])) {
        // Add new schedule
        $labId = intval($_POST['lab_id']);
        $dayOfWeek = trim($_POST['day_of_week']);
        $openTime = trim($_POST['open_time']);
        $closeTime = trim($_POST['close_time']);
        
        // Validate input
        if (empty($dayOfWeek) || empty($openTime) || empty($closeTime)) {
            $_SESSION['error'] = "Please fill all schedule fields.";
        } elseif ($openTime >= $closeTime) {
            $_SESSION['error'] = "Close time must be after open time.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO lab_schedules (lab_id, day_of_week, open_time, close_time) VALUES (?, ?, ?, ?)");
                $stmt->execute([$labId, $dayOfWeek, $openTime, $closeTime]);
                $_SESSION['success'] = "Schedule added successfully!";
            } catch (PDOException $e) {
                $_SESSION['error'] = "Error adding schedule: " . $e->getMessage();
            }
        }
        header("Location: labs.php");
        exit();
    } elseif (isset($_POST['update_schedule'])) {
        // Update schedule
        $scheduleId = intval($_POST['id']);
        $dayOfWeek = trim($_POST['day_of_week']);
        $openTime = trim($_POST['open_time']);
        $closeTime = trim($_POST['close_time']);
        
        // Validate input
        if (empty($dayOfWeek) || empty($openTime) || empty($closeTime)) {
            $_SESSION['error'] = "Please fill all schedule fields.";
        } elseif ($openTime >= $closeTime) {
            $_SESSION['error'] = "Close time must be after open time.";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE lab_schedules SET day_of_week = ?, open_time = ?, close_time = ? WHERE id = ?");
                $stmt->execute([$dayOfWeek, $openTime, $closeTime, $scheduleId]);
                $_SESSION['success'] = "Schedule updated successfully!";
            } catch (PDOException $e) {
                $_SESSION['error'] = "Error updating schedule: " . $e->getMessage();
            }
        }
        header("Location: labs.php");
        exit();
    } elseif (isset($_POST['delete_schedule'])) {
        // Delete schedule
        $scheduleId = intval($_POST['id']);
        
        try {
            $stmt = $pdo->prepare("DELETE FROM lab_schedules WHERE id = ?");
            $stmt->execute([$scheduleId]);
            $_SESSION['success'] = "Schedule deleted successfully!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error deleting schedule: " . $e->getMessage();
        }
        header("Location: labs.php");
        exit();
    }
}

// Fetch all labs with additional info
try {
    $labsQuery = "SELECT l.*, 
                 (SELECT COUNT(*) FROM class_schedules WHERE lab_id = l.lab_id) as schedule_count,
                 (SELECT COUNT(*) FROM lab_reservations WHERE lab_id = l.lab_id) as reservation_count,
                 (SELECT COUNT(*) FROM lab_schedules WHERE lab_id = l.lab_id) as schedule_days_count
                 FROM labs l 
                 ORDER BY l.lab_name";
    $labs = $pdo->query($labsQuery)->fetchAll();
    
    // Fetch schedules for each lab
    $labSchedules = [];
    foreach ($labs as $lab) {
        $scheduleQuery = "SELECT * FROM lab_schedules WHERE lab_id = ?";
        $stmt = $pdo->prepare($scheduleQuery);
        $stmt->execute([$lab['lab_id']]);
        $schedules = $stmt->fetchAll();
        
        // Sort schedules by day of week in PHP
        $dayOrder = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        usort($schedules, function($a, $b) use ($dayOrder) {
            $dayA = array_search($a['day_of_week'], $dayOrder);
            $dayB = array_search($b['day_of_week'], $dayOrder);
            if ($dayA != $dayB) {
                return $dayA - $dayB;
            }
            
            // If open_time exists, sort by it, otherwise maintain original order
            if (isset($a['open_time']) && isset($b['open_time'])) {
                return strcmp($a['open_time'], $b['open_time']);
            }
            return 0;
        });
        
        $labSchedules[$lab['lab_id']] = $schedules;
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching laboratories: " . $e->getMessage();
    $labs = [];
    $labSchedules = [];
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
        
        .lab-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .lab-icon {
            font-size: 1.8rem;
            color: var(--primary-color);
        }
        
        .lab-name {
            font-weight: 500;
        }
        
        .lab-description {
            font-size: 0.9rem;
            color: #666;
            margin-top: 2px;
        }
        
        .badge {
            font-size: 0.85rem;
            padding: 0.35em 0.65em;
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
        
        .schedule-day {
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .schedule-time {
            font-size: 0.9rem;
            color: #555;
        }
        
        .schedule-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }
        
        .schedule-card:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        
        .schedule-actions {
            display: flex;
            justify-content: flex-end;
            margin-top: 10px;
        }
        
        .schedule-actions .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        
        .no-schedule {
            text-align: center;
            padding: 20px;
            color: #666;
            font-style: italic;
        }
        
        .no-results {
            text-align: center;
            padding: 30px;
            color: #666;
        }
        
        .no-results i {
            font-size: 3rem;
            color: #ddd;
            margin-bottom: 15px;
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
            
            .action-buttons .btn {
                margin-bottom: 5px;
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
            <h1 class="mb-0"><i class="bi bi-building me-2"></i>Laboratories Management</h1>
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
                    <div class="stats-number"><?= count($labs) ?></div>
                    <div class="stats-label">Total Labs</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-number"><?= array_sum(array_column($labs, 'schedule_count')) ?></div>
                    <div class="stats-label">Class Schedules</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-number"><?= array_sum(array_column($labs, 'reservation_count')) ?></div>
                    <div class="stats-label">Reservations</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-number"><?= array_sum(array_column($labs, 'capacity')) ?></div>
                    <div class="stats-label">Total Capacity</div>
                </div>
            </div>
        </div>
        
        <!-- Labs List -->
        <div class="card">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Laboratories List</h5>
                <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#addLabModal">
                    <i class="bi bi-plus-circle me-1"></i>Add Laboratory
                </button>
            </div>
            <div class="card-body">
                <!-- Labs Table -->
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Laboratory</th>
                                <th>Capacity</th>
                                <th>Activities</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($labs)): ?>
                                <tr>
                                    <td colspan="5" class="no-results">
                                        <i class="bi bi-inbox"></i>
                                        <p>No laboratories found.</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($labs as $lab): ?>
                                    <tr>
                                        <td><?= $lab['lab_id'] ?></td>
                                        <td>
                                            <div class="lab-info">
                                                <i class="bi bi-lab lab-icon"></i>
                                                <div>
                                                    <div class="lab-name"><?= htmlspecialchars($lab['lab_name']) ?></div>
                                                    <?php if (!empty($lab['description'])): ?>
                                                        <div class="lab-description"><?= htmlspecialchars($lab['description']) ?></div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary"><?= $lab['capacity'] ?> seats</span>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1 flex-wrap">
                                                <span class="badge bg-info"><?= $lab['schedule_count'] ?> Classes</span>
                                                <span class="badge bg-warning"><?= $lab['reservation_count'] ?> Reservations</span>
                                                <?php if ($lab['schedule_days_count'] > 0): ?>
                                                    <span class="badge bg-success"><?= $lab['schedule_days_count'] ?> Days</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="action-buttons">
                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $lab['lab_id'] ?>" title="Edit Laboratory">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $lab['lab_id'] ?>" title="Delete Laboratory" <?= ($lab['schedule_count'] > 0 || $lab['reservation_count'] > 0) ? 'disabled' : '' ?>>
                                                <i class="bi bi-trash"></i>
                                            </button>
                                            <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#scheduleModal<?= $lab['lab_id'] ?>" title="View Schedule">
                                                <i class="bi bi-calendar-week"></i>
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
    
    <!-- Add Lab Modal -->
    <div class="modal fade" id="addLabModal" tabindex="-1" aria-labelledby="addLabModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addLabModalLabel">Add New Laboratory</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="labs.php" id="addLabForm">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="lab_name" class="form-label">Laboratory Name *</label>
                            <input type="text" class="form-control" id="lab_name" name="lab_name" placeholder="e.g., Computer Lab 1" required>
                            <div class="form-text">Laboratory name must be between 3 and 100 characters.</div>
                        </div>
                        <div class="mb-3">
                            <label for="lab_capacity" class="form-label">Capacity *</label>
                            <input type="number" class="form-control" id="lab_capacity" name="lab_capacity" min="1" placeholder="Maximum number of students" required>
                            <div class="form-text">Enter the maximum number of students the lab can accommodate.</div>
                        </div>
                        <div class="mb-3">
                            <label for="lab_description" class="form-label">Description</label>
                            <textarea class="form-control" id="lab_description" name="lab_description" rows="3" placeholder="Brief description of the laboratory (optional)"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_lab" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-1"></i>Add Laboratory
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Lab Modals -->
    <?php foreach ($labs as $lab): ?>
        <!-- Edit Lab Modal -->
        <div class="modal fade" id="editModal<?= $lab['lab_id'] ?>" tabindex="-1" aria-labelledby="editModalLabel<?= $lab['lab_id'] ?>" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editModalLabel<?= $lab['lab_id'] ?>">Edit Laboratory</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="labs.php">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <div class="modal-body">
                            <input type="hidden" name="lab_id" value="<?= $lab['lab_id'] ?>">
                            <div class="mb-3">
                                <label for="edit_lab_name<?= $lab['lab_id'] ?>" class="form-label">Laboratory Name *</label>
                                <input type="text" class="form-control" id="edit_lab_name<?= $lab['lab_id'] ?>" name="lab_name" value="<?= htmlspecialchars($lab['lab_name']) ?>" required>
                                <div class="form-text">Laboratory name must be between 3 and 100 characters.</div>
                            </div>
                            <div class="mb-3">
                                <label for="edit_lab_capacity<?= $lab['lab_id'] ?>" class="form-label">Capacity *</label>
                                <input type="number" class="form-control" id="edit_lab_capacity<?= $lab['lab_id'] ?>" name="lab_capacity" value="<?= $lab['capacity'] ?>" min="1" required>
                                <div class="form-text">Enter the maximum number of students the lab can accommodate.</div>
                            </div>
                            <div class="mb-3">
                                <label for="edit_lab_description<?= $lab['lab_id'] ?>" class="form-label">Description</label>
                                <textarea class="form-control" id="edit_lab_description<?= $lab['lab_id'] ?>" name="lab_description" rows="3"><?= htmlspecialchars($lab['description']) ?></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="update_lab" class="btn btn-primary">Update</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Delete Lab Modal -->
        <div class="modal fade" id="deleteModal<?= $lab['lab_id'] ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?= $lab['lab_id'] ?>" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="deleteModalLabel<?= $lab['lab_id'] ?>">Delete Laboratory</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="labs.php">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <div class="modal-body">
                            <?php if ($lab['schedule_count'] > 0 || $lab['reservation_count'] > 0): ?>
                                <div class="alert alert-warning">
                                    <i class="bi bi-exclamation-triangle me-2"></i>
                                    This laboratory cannot be deleted because it has:
                                    <ul class="mb-0 mt-2">
                                        <?php if ($lab['schedule_count'] > 0): ?>
                                            <li><?= $lab['schedule_count'] ?> class schedule(s)</li>
                                        <?php endif; ?>
                                        <?php if ($lab['reservation_count'] > 0): ?>
                                            <li><?= $lab['reservation_count'] ?> reservation(s)</li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                            <?php else: ?>
                                <p>Are you sure you want to delete <strong><?= htmlspecialchars($lab['lab_name']) ?></strong>?</p>
                                <p class="text-muted">This action cannot be undone.</p>
                            <?php endif; ?>
                            <input type="hidden" name="lab_id" value="<?= $lab['lab_id'] ?>">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <?php if ($lab['schedule_count'] == 0 && $lab['reservation_count'] == 0): ?>
                                <button type="submit" name="delete_lab" class="btn btn-danger">Delete</button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Schedule Modal -->
        <div class="modal fade" id="scheduleModal<?= $lab['lab_id'] ?>" tabindex="-1" aria-labelledby="scheduleModalLabel<?= $lab['lab_id'] ?>" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="scheduleModalLabel<?= $lab['lab_id'] ?>">Schedule for <?= htmlspecialchars($lab['lab_name']) ?></h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-4">
                            <h6 class="text-primary mb-3">Add New Schedule</h6>
                            <form method="POST" action="labs.php">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <input type="hidden" name="lab_id" value="<?= $lab['lab_id'] ?>">
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label for="day_of_week<?= $lab['lab_id'] ?>" class="form-label">Day of Week</label>
                                        <select class="form-select" id="day_of_week<?= $lab['lab_id'] ?>" name="day_of_week" required>
                                            <option value="">Select Day</option>
                                            <?php foreach ($daysOfWeek as $day): ?>
                                                <option value="<?= $day ?>"><?= $day ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="open_time<?= $lab['lab_id'] ?>" class="form-label">Open Time</label>
                                        <input type="time" class="form-control" id="open_time<?= $lab['lab_id'] ?>" name="open_time" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="close_time<?= $lab['lab_id'] ?>" class="form-label">Close Time</label>
                                        <input type="time" class="form-control" id="close_time<?= $lab['lab_id'] ?>" name="close_time" required>
                                    </div>
                                </div>
                                <button type="submit" name="add_schedule" class="btn btn-primary btn-sm">
                                    <i class="bi bi-plus-circle me-1"></i>Add Schedule
                                </button>
                            </form>
                        </div>
                        
                        <h6 class="text-primary mb-3">Current Schedule</h6>
                        <?php if (isset($labSchedules[$lab['lab_id']]) && !empty($labSchedules[$lab['lab_id']])): ?>
                            <?php foreach ($labSchedules[$lab['lab_id']] as $schedule): ?>
                                <div class="schedule-card">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="schedule-day"><?= $schedule['day_of_week'] ?></div>
                                            <div class="schedule-time">
                                                <?php 
                                                    // Handle the correct column names for open and close times
                                                    $openTime = isset($schedule['open_time']) ? $schedule['open_time'] : 'N/A';
                                                    $closeTime = isset($schedule['close_time']) ? $schedule['close_time'] : 'N/A';
                                                    
                                                    if ($openTime != 'N/A' && $closeTime != 'N/A') {
                                                        echo date('h:i A', strtotime($openTime)) . ' - ' . 
                                                             date('h:i A', strtotime($closeTime));
                                                    } else {
                                                        echo 'Time not available';
                                                    }
                                                ?>
                                            </div>
                                        </div>
                                        <div class="schedule-actions">
                                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editScheduleModal<?= $schedule['id'] ?>" title="Edit Schedule">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteScheduleModal<?= $schedule['id'] ?>" title="Delete Schedule">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-schedule">
                                <i class="bi bi-calendar-x fs-1 text-muted"></i>
                                <p class="mt-2">No schedule set for this laboratory.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <a href="lab_reservations.php?lab_id=<?= $lab['lab_id'] ?>" class="btn btn-outline-primary">
                            <i class="bi bi-calendar-check me-1"></i>View Reservations
                        </a>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    
    <!-- Schedule Modals -->
    <?php foreach ($labs as $lab): ?>
        <?php if (isset($labSchedules[$lab['lab_id']]) && !empty($labSchedules[$lab['lab_id']])): ?>
            <?php foreach ($labSchedules[$lab['lab_id']] as $schedule): ?>
                <!-- Edit Schedule Modal -->
                <div class="modal fade" id="editScheduleModal<?= $schedule['id'] ?>" tabindex="-1" aria-labelledby="editScheduleModalLabel<?= $schedule['id'] ?>" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="editScheduleModalLabel<?= $schedule['id'] ?>">Edit Schedule</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form method="POST" action="labs.php">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <div class="modal-body">
                                    <input type="hidden" name="id" value="<?= $schedule['id'] ?>">
                                    <div class="mb-3">
                                        <label for="edit_day_of_week<?= $schedule['id'] ?>" class="form-label">Day of Week</label>
                                        <select class="form-select" id="edit_day_of_week<?= $schedule['id'] ?>" name="day_of_week" required>
                                            <?php foreach ($daysOfWeek as $day): ?>
                                                <option value="<?= $day ?>" <?= $day == $schedule['day_of_week'] ? 'selected' : '' ?>><?= $day ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_open_time<?= $schedule['id'] ?>" class="form-label">Open Time</label>
                                        <input type="time" class="form-control" id="edit_open_time<?= $schedule['id'] ?>" name="open_time" value="<?= $schedule['open_time'] ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_close_time<?= $schedule['id'] ?>" class="form-label">Close Time</label>
                                        <input type="time" class="form-control" id="edit_close_time<?= $schedule['id'] ?>" name="close_time" value="<?= $schedule['close_time'] ?>" required>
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
                
                <!-- Delete Schedule Modal -->
                <div class="modal fade" id="deleteScheduleModal<?= $schedule['id'] ?>" tabindex="-1" aria-labelledby="deleteScheduleModalLabel<?= $schedule['id'] ?>" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-danger text-white">
                                <h5 class="modal-title" id="deleteScheduleModalLabel<?= $schedule['id'] ?>">Delete Schedule</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form method="POST" action="labs.php">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <div class="modal-body">
                                    <p>Are you sure you want to delete this schedule?</p>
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
        <?php endif; ?>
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
            const addLabModal = document.getElementById('addLabModal');
            if (addLabModal) {
                addLabModal.addEventListener('hidden.bs.modal', function() {
                    this.querySelector('form').reset();
                });
            }
            
            // Handle form submission for add lab
            const addLabForm = document.getElementById('addLabForm');
            if (addLabForm) {
                addLabForm.addEventListener('submit', function(e) {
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