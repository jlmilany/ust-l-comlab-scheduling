<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAuth();

// Set page title
$pageTitle = "Teachers Management";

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

// Fix the department connection for teachers
try {
    // Update teachers with 'PRESCHOOL AND PRIMARY' department to connect to department_id 7
    $updateStmt = $pdo->prepare("UPDATE teachers SET department_id = 7 WHERE department = 'PRESCHOOL AND PRIMARY'");
    $updateStmt->execute();
    
    // Update department names to match the departments table
    $updateNamesStmt = $pdo->prepare("UPDATE teachers t 
                                    JOIN departments d ON t.department_id = d.department_id 
                                    SET t.department = d.department_name 
                                    WHERE t.department_id IS NOT NULL");
    $updateNamesStmt->execute();
} catch (PDOException $e) {
    // Silently handle error
}

// Fetch departments for filter
try {
    $deptStmt = $pdo->query("SELECT department_id, department_name FROM departments ORDER BY department_name");
    $departments = $deptStmt->fetchAll();
} catch (PDOException $e) {
    $departments = [];
}

// Get filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$departmentFilter = isset($_GET['department']) ? trim($_GET['department']) : '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Invalid request. Please try again.";
        header("Location: teachers.php");
        exit();
    }
    
    if (isset($_POST['add_teacher'])) {
        // Add new teacher
        $teacherName = trim($_POST['teacher_name']);
        $departmentId = isset($_POST['department_id']) ? trim($_POST['department_id']) : '';
        
        // Validate input
        if (empty($teacherName)) {
            $_SESSION['error'] = "Teacher name is required.";
        } elseif (strlen($teacherName) < 3 || strlen($teacherName) > 100) {
            $_SESSION['error'] = "Teacher name must be between 3 and 100 characters.";
        } elseif (!preg_match("/^[a-zA-Z\s\.]+$/", $teacherName)) {
            $_SESSION['error'] = "Teacher name can only contain letters, spaces, and periods.";
        } else {
            try {
                // Check if teacher already exists in the same department
                $checkQuery = "SELECT COUNT(*) FROM teachers WHERE teacher_name = ?";
                $checkParams = [$teacherName];
                
                // If department is selected, add to the check
                if (!empty($departmentId)) {
                    $checkQuery .= " AND department_id = ?";
                    $checkParams[] = $departmentId;
                } else {
                    $checkQuery .= " AND (department_id IS NULL OR department_id = '')";
                }
                
                $checkStmt = $pdo->prepare($checkQuery);
                $checkStmt->execute($checkParams);
                
                if ($checkStmt->fetchColumn() > 0) {
                    $_SESSION['error'] = "A teacher with this name already exists in this department.";
                } else {
                    // Insert new teacher
                    $insertQuery = "INSERT INTO teachers (teacher_name, department_id) VALUES (?, ?)";
                    $insertParams = [$teacherName, !empty($departmentId) ? $departmentId : null];
                    
                    $stmt = $pdo->prepare($insertQuery);
                    $stmt->execute($insertParams);
                    $_SESSION['success'] = "Teacher added successfully!";
                }
            } catch (PDOException $e) {
                $_SESSION['error'] = "Error adding teacher: " . $e->getMessage();
            }
        }
        header("Location: teachers.php");
        exit();
    } elseif (isset($_POST['update_teacher'])) {
        // Update teacher
        $teacherId = intval($_POST['teacher_id']);
        $teacherName = trim($_POST['teacher_name']);
        $departmentId = isset($_POST['department_id']) ? trim($_POST['department_id']) : '';
        
        // Validate input
        if (empty($teacherName)) {
            $_SESSION['error'] = "Teacher name is required.";
        } elseif (strlen($teacherName) < 3 || strlen($teacherName) > 100) {
            $_SESSION['error'] = "Teacher name must be between 3 and 100 characters.";
        } elseif (!preg_match("/^[a-zA-Z\s\.]+$/", $teacherName)) {
            $_SESSION['error'] = "Teacher name can only contain letters, spaces, and periods.";
        } else {
            try {
                // Check if teacher already exists in the same department (excluding current teacher)
                $checkQuery = "SELECT COUNT(*) FROM teachers WHERE teacher_name = ? AND teacher_id != ?";
                $checkParams = [$teacherName, $teacherId];
                
                // If department is selected, add to the check
                if (!empty($departmentId)) {
                    $checkQuery .= " AND department_id = ?";
                    $checkParams[] = $departmentId;
                } else {
                    $checkQuery .= " AND (department_id IS NULL OR department_id = '')";
                }
                
                $checkStmt = $pdo->prepare($checkQuery);
                $checkStmt->execute($checkParams);
                
                if ($checkStmt->fetchColumn() > 0) {
                    $_SESSION['error'] = "A teacher with this name already exists in this department.";
                } else {
                    // Update teacher
                    $updateQuery = "UPDATE teachers SET teacher_name = ?, department_id = ? WHERE teacher_id = ?";
                    $updateParams = [$teacherName, !empty($departmentId) ? $departmentId : null, $teacherId];
                    
                    $stmt = $pdo->prepare($updateQuery);
                    $stmt->execute($updateParams);
                    $_SESSION['success'] = "Teacher updated successfully!";
                }
            } catch (PDOException $e) {
                $_SESSION['error'] = "Error updating teacher: " . $e->getMessage();
            }
        }
        header("Location: teachers.php");
        exit();
    } elseif (isset($_POST['delete_teacher'])) {
        // Delete teacher
        $teacherId = intval($_POST['teacher_id']);
        
        // Check if teacher exists
        try {
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM teachers WHERE teacher_id = ?");
            $checkStmt->execute([$teacherId]);
            
            if ($checkStmt->fetchColumn() == 0) {
                $_SESSION['error'] = "Teacher not found.";
            } else {
                // Check if teacher has schedules
                $checkSchedulesStmt = $pdo->prepare("SELECT COUNT(*) FROM class_schedules WHERE teacher_id = ?");
                $checkSchedulesStmt->execute([$teacherId]);
                $hasSchedules = $checkSchedulesStmt->fetchColumn();
                
                if ($hasSchedules > 0) {
                    $_SESSION['error'] = "Cannot delete teacher. Teacher has assigned schedules.";
                } else {
                    $stmt = $pdo->prepare("DELETE FROM teachers WHERE teacher_id = ?");
                    $stmt->execute([$teacherId]);
                    $_SESSION['success'] = "Teacher deleted successfully!";
                }
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error deleting teacher: " . $e->getMessage();
        }
        header("Location: teachers.php");
        exit();
    }
}

// Build the query with search and filter
try {
    // Base query with joins
    $query = "SELECT t.*, d.department_name, 
              (SELECT COUNT(*) FROM class_schedules WHERE teacher_id = t.teacher_id) as schedule_count 
              FROM teachers t
              LEFT JOIN departments d ON t.department_id = d.department_id";
    
    $params = [];
    $whereConditions = [];
    
    // Add search condition if provided
    if (!empty($search)) {
        $whereConditions[] = "t.teacher_name LIKE ?";
        $params[] = "%$search%";
    }
    
    // Add department filter if provided
    if (!empty($departmentFilter)) {
        if ($departmentFilter === 'none') {
            // Filter for teachers with no department
            $whereConditions[] = "(t.department_id IS NULL OR t.department_id = '')";
        } else {
            // Filter for specific department
            $whereConditions[] = "t.department_id = ?";
            $params[] = $departmentFilter;
        }
    }
    
    // Combine WHERE conditions
    if (!empty($whereConditions)) {
        $query .= " WHERE " . implode(" AND ", $whereConditions);
    }
    
    // Default ordering by teacher name
    $query .= " ORDER BY t.teacher_name ASC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $teachers = $stmt->fetchAll();
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching teachers: " . $e->getMessage();
    $teachers = [];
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
        
        .teacher-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .teacher-icon {
            font-size: 1.8rem;
            color: var(--primary-color);
        }
        
        .teacher-name {
            font-weight: 500;
        }
        
        .schedule-badge {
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
        
        .search-box {
            position: relative;
        }
        
        .search-box .search-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
        }
        
        .search-box input {
            padding-left: 40px;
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
        
        .department-badge {
            background-color: #e9ecef;
            color: #495057;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.875rem;
            display: inline-block;
        }
        
        .filter-section {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .filter-label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #495057;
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
            <h1 class="mb-0"><i class="bi bi-person-badge me-2"></i>Teachers Management</h1>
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
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="stats-number"><?= count($teachers) ?></div>
                    <div class="stats-label">Total Teachers</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="stats-number"><?= array_sum(array_column($teachers, 'schedule_count')) ?></div>
                    <div class="stats-label">Total Schedules</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="stats-number"><?= count(array_filter($teachers, fn($t) => $t['schedule_count'] > 0)) ?></div>
                    <div class="stats-label">Active Teachers</div>
                </div>
            </div>
        </div>
        
        <!-- Teachers List with Search and Controls -->
        <div class="card">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Teachers List</h5>
                <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#addTeacherModal">
                    <i class="bi bi-plus-circle me-1"></i>Add Teacher
                </button>
            </div>
            <div class="card-body">
                <!-- Search and Filter Controls -->
                <div class="filter-section">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="filter-label">Search Teachers</div>
                            <div class="search-box">
                                <i class="bi bi-search search-icon"></i>
                                <input type="text" class="form-control" id="searchInput" placeholder="Search teachers..." value="<?= htmlspecialchars($search) ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="filter-label">Filter by Department</div>
                            <select class="form-select" id="departmentFilter">
                                <option value="">All Departments</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?= $dept['department_id'] ?>" <?= $departmentFilter == $dept['department_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($dept['department_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                
                <!-- Teachers Table -->
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Teacher Name</th>
                                <th>Department</th>
                                <th>Schedules</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($teachers)): ?>
                                <tr>
                                    <td colspan="5" class="no-results">
                                        <i class="bi bi-inbox"></i>
                                        <p>No teachers found.</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($teachers as $teacher): ?>
                                    <tr>
                                        <td><?= $teacher['teacher_id'] ?></td>
                                        <td>
                                            <div class="teacher-info">
                                                <i class="bi bi-person-circle teacher-icon"></i>
                                                <span class="teacher-name"><?= htmlspecialchars($teacher['teacher_name']) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if (!empty($teacher['department_name'])): ?>
                                                <span class="department-badge"><?= htmlspecialchars($teacher['department_name']) ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">Not assigned</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($teacher['schedule_count'] > 0): ?>
                                                <span class="badge bg-primary schedule-badge"><?= $teacher['schedule_count'] ?> Schedule(s)</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary schedule-badge">No Schedules</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="action-buttons">
                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $teacher['teacher_id'] ?>" title="Edit Teacher">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $teacher['teacher_id'] ?>" title="Delete Teacher" <?= $teacher['schedule_count'] > 0 ? 'disabled' : '' ?>>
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
    
    <!-- Add Teacher Modal -->
    <div class="modal fade" id="addTeacherModal" tabindex="-1" aria-labelledby="addTeacherModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addTeacherModalLabel">Add New Teacher</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="teacher_name" class="form-label">Teacher Name *</label>
                            <input type="text" class="form-control" id="teacher_name" name="teacher_name" placeholder="Enter teacher's full name" required>
                            <div class="form-text">Teacher name must be between 3 and 100 characters and can only contain letters, spaces, and periods.</div>
                        </div>
                        <div class="mb-3">
                            <label for="department_id" class="form-label">Department</label>
                            <select class="form-select" id="department_id" name="department_id">
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?= $dept['department_id'] ?>"><?= htmlspecialchars($dept['department_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_teacher" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-1"></i>Add Teacher
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Modals -->
    <?php foreach ($teachers as $teacher): ?>
    <div class="modal fade" id="editModal<?= $teacher['teacher_id'] ?>" tabindex="-1" aria-labelledby="editModalLabel<?= $teacher['teacher_id'] ?>" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel<?= $teacher['teacher_id'] ?>">Edit Teacher</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <div class="modal-body">
                        <input type="hidden" name="teacher_id" value="<?= $teacher['teacher_id'] ?>">
                        <div class="mb-3">
                            <label for="edit_teacher_name<?= $teacher['teacher_id'] ?>" class="form-label">Teacher Name *</label>
                            <input type="text" class="form-control" id="edit_teacher_name<?= $teacher['teacher_id'] ?>" name="teacher_name" value="<?= htmlspecialchars($teacher['teacher_name']) ?>" required>
                            <div class="form-text">Teacher name must be between 3 and 100 characters and can only contain letters, spaces, and periods.</div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_department_id<?= $teacher['teacher_id'] ?>" class="form-label">Department</label>
                            <select class="form-select" id="edit_department_id<?= $teacher['teacher_id'] ?>" name="department_id">
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?= $dept['department_id'] ?>" <?= $teacher['department_id'] == $dept['department_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($dept['department_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Current Schedules</label>
                            <div>
                                <?php if ($teacher['schedule_count'] > 0): ?>
                                    <span class="badge bg-primary"><?= $teacher['schedule_count'] ?> Schedule(s)</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">No Schedules</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_teacher" class="btn btn-primary">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Delete Modals -->
    <div class="modal fade" id="deleteModal<?= $teacher['teacher_id'] ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?= $teacher['teacher_id'] ?>" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteModalLabel<?= $teacher['teacher_id'] ?>">Delete Teacher</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <?php if ($teacher['schedule_count'] > 0): ?>
                    <div class="modal-body">
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            This teacher cannot be deleted because they have <?= $teacher['schedule_count'] ?> assigned schedule(s).
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                <?php else: ?>
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="teacher_id" value="<?= $teacher['teacher_id'] ?>">
                        <div class="modal-body">
                            <p>Are you sure you want to delete <strong><?= htmlspecialchars($teacher['teacher_name']) ?></strong>?</p>
                            <p class="text-muted">This action cannot be undone.</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="delete_teacher" class="btn btn-danger">Delete</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Get DOM elements
            const searchInput = document.getElementById('searchInput');
            const departmentFilter = document.getElementById('departmentFilter');
            
            // Apply filters
            function applyFilters() {
                const search = searchInput.value.trim();
                const department = departmentFilter.value;
                
                // Build URL with current parameters
                const params = new URLSearchParams();
                
                if (search) {
                    params.set('search', search);
                }
                
                if (department) {
                    params.set('department', department);
                }
                
                // Redirect to new URL
                window.location.href = `${window.location.pathname}?${params.toString()}`;
            }
            
            // Event listeners
            if (searchInput) {
                searchInput.addEventListener('keyup', function(e) {
                    if (e.key === 'Enter') {
                        applyFilters();
                    }
                });
            }
            
            if (departmentFilter) {
                departmentFilter.addEventListener('change', applyFilters);
            }
            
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
            const addTeacherModal = document.getElementById('addTeacherModal');
            if (addTeacherModal) {
                addTeacherModal.addEventListener('hidden.bs.modal', function() {
                    this.querySelector('form').reset();
                });
            }
        });
    </script>
</body>
</html>