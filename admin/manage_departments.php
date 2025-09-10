<?php
require_once '../includes/auth.php';
requireAuth();
requireRole(['ADMIN']);
// Include database configuration
require_once '../config/db.php';
// Process form actions
$action = isset($_GET['action']) ? $_GET['action'] : '';
$message = '';
$messageType = '';
// Handle department creation, update, or deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_department']) || isset($_POST['edit_department'])) {
        $department_name = trim($_POST['department_name']);
        
        // Validate input
        if (empty($department_name)) {
            $message = 'Department name is required.';
            $messageType = 'danger';
        } else {
            // Check if department name already exists (for new departments or when changing name)
            $checkName = "SELECT department_id FROM departments WHERE department_name = :department_name";
            if (isset($_POST['department_id']) && !empty($_POST['department_id'])) {
                // Editing existing department - exclude current department from check
                $checkName .= " AND department_id != :department_id";
            }
            $stmt = $pdo->prepare($checkName);
            $stmt->bindParam(':department_name', $department_name);
            if (isset($_POST['department_id']) && !empty($_POST['department_id'])) {
                $stmt->bindParam(':department_id', $_POST['department_id']);
            }
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $message = 'Department name already exists. Please choose a different name.';
                $messageType = 'danger';
            } else {
                if (isset($_POST['department_id']) && !empty($_POST['department_id'])) {
                    // Update existing department
                    $updateQuery = "UPDATE departments SET department_name = :department_name WHERE department_id = :department_id";
                    $stmt = $pdo->prepare($updateQuery);
                    $stmt->bindParam(':department_name', $department_name);
                    $stmt->bindParam(':department_id', $_POST['department_id']);
                    
                    if ($stmt->execute()) {
                        $message = 'Department updated successfully.';
                        $messageType = 'success';
                    } else {
                        $message = 'Error updating department.';
                        $messageType = 'danger';
                    }
                } else {
                    // Add new department
                    $insertQuery = "INSERT INTO departments (department_name) VALUES (:department_name)";
                    $stmt = $pdo->prepare($insertQuery);
                    $stmt->bindParam(':department_name', $department_name);
                    
                    if ($stmt->execute()) {
                        $message = 'Department added successfully.';
                        $messageType = 'success';
                    } else {
                        $message = 'Error adding department.';
                        $messageType = 'danger';
                    }
                }
            }
        }
    } elseif (isset($_POST['delete_department'])) {
        $department_id = $_POST['department_id'];
        
        // Check if department is being used by users or schedules
        $checkUsers = "SELECT COUNT(*) as count FROM admin_users WHERE department_id = :department_id";
        $stmt = $pdo->prepare($checkUsers);
        $stmt->bindParam(':department_id', $department_id);
        $stmt->execute();
        $userCount = $stmt->fetchColumn();
        
        $checkSchedules = "SELECT COUNT(*) as count FROM class_schedules WHERE department_id = :department_id";
        $stmt = $pdo->prepare($checkSchedules);
        $stmt->bindParam(':department_id', $department_id);
        $stmt->execute();
        $scheduleCount = $stmt->fetchColumn();
        
        if ($userCount > 0 || $scheduleCount > 0) {
            $message = 'Cannot delete department. It is being used by ' . $userCount . ' user(s) and ' . $scheduleCount . ' schedule(s).';
            $messageType = 'danger';
        } else {
            $deleteQuery = "DELETE FROM departments WHERE department_id = :department_id";
            $stmt = $pdo->prepare($deleteQuery);
            $stmt->bindParam(':department_id', $department_id);
            
            if ($stmt->execute()) {
                $message = 'Department deleted successfully.';
                $messageType = 'success';
            } else {
                $message = 'Error deleting department.';
                $messageType = 'danger';
            }
        }
    }
}
// Get all departments
$departments = [];
$query = "SELECT d.*, 
                 (SELECT COUNT(*) FROM admin_users WHERE department_id = d.department_id) as user_count,
                 (SELECT COUNT(*) FROM class_schedules WHERE department_id = d.department_id) as schedule_count
          FROM departments d 
          ORDER BY d.department_name";
$stmt = $pdo->query($query);
$departments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Departments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .main-content {
            margin-left: 260px;
            padding: 20px;
            transition: all 0.3s;
        }
        
        .admin-header {
            background: linear-gradient(135deg, #D19A00 0%, #C77B00 50%, #A65E2E 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .department-card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
            margin-bottom: 15px;
        }
        
        .department-card:hover {
            transform: translateY(-5px);
        }
        
        .action-buttons .btn {
            margin-right: 5px;
        }
        
        .form-container {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .stats-badge {
            font-size: 0.75rem;
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 70px;
            }
        }
    </style>
</head>
<body>
    <?php require_once __DIR__ . '/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid px-4">
            <!-- Administrator Header -->
            <div class="admin-header">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h1 class="mb-1">Manage Departments</h1>
                        <p class="mb-0">Create and manage academic departments</p>
                    </div>
                    <div class="text-end">
                        <p class="mb-0">Role: <b><?= $_SESSION['role'] ?></b></p>
                        <p class="mb-0">Department Management</p>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert">
                    <?= $message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <!-- Add Department Form -->
            <div class="form-container">
                <h4 class="mb-4">Add New Department</h4>
                <form method="post" action="manage_departments.php">
                    <input type="hidden" name="add_department" value="1">
                    
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="department_name" class="form-label">Department Name</label>
                            <input type="text" class="form-control" id="department_name" name="department_name" 
                                   placeholder="e.g., Computer Science, Information Technology" required>
                        </div>
                        <div class="col-md-4 mb-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">Add Department</button>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Departments List -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Academic Departments</h5>
                    <span class="badge bg-primary"><?= count($departments) ?> Departments</span>
                </div>
                <div class="card-body">
                    <?php if (empty($departments)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-building text-muted" style="font-size: 3rem;"></i>
                            <p class="text-muted mt-2">No departments found</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Department Name</th>
                                        <th>Users</th>
                                        <th>Schedules</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($departments as $department): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($department['department_name']) ?></td>
                                            <td>
                                                <span class="badge stats-badge bg-info">
                                                    <?= $department['user_count'] ?> User(s)
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge stats-badge bg-success">
                                                    <?= $department['schedule_count'] ?> Schedule(s)
                                                </span>
                                            </td>
                                            <td class="action-buttons">
                                                <button type="button" class="btn btn-sm btn-outline-primary edit-department-btn" 
                                                        data-bs-toggle="modal" data-bs-target="#editDepartmentModal"
                                                        data-id="<?= $department['department_id'] ?>"
                                                        data-name="<?= htmlspecialchars($department['department_name']) ?>"
                                                        title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <?php if ($department['user_count'] == 0 && $department['schedule_count'] == 0): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-danger" 
                                                            data-bs-toggle="modal" data-bs-target="#deleteModal<?= $department['department_id'] ?>" title="Delete">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button type="button" class="btn btn-sm btn-outline-secondary" 
                                                            title="Cannot delete (in use)" disabled>
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        
                                        <!-- Delete Confirmation Modal -->
                                        <div class="modal fade" id="deleteModal<?= $department['department_id'] ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Confirm Deletion</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        Are you sure you want to delete the department "<?= htmlspecialchars($department['department_name']) ?>"? This action cannot be undone.
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <form method="post" action="manage_departments.php" style="display: inline;">
                                                            <input type="hidden" name="department_id" value="<?= $department['department_id'] ?>">
                                                            <input type="hidden" name="delete_department" value="1">
                                                            <button type="submit" class="btn btn-danger">Delete</button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Department Usage Information -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0">Department Usage Information</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Note:</strong> Departments cannot be deleted if they are being used by users or schedules. 
                        You must first reassign or remove all users and schedules associated with the department before deletion.
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Edit Department Modal -->
    <div class="modal fade" id="editDepartmentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Department</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="manage_departments.php">
                    <input type="hidden" name="department_id" id="edit_department_id">
                    <input type="hidden" name="edit_department" value="1">
                    
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_department_name" class="form-label">Department Name</label>
                            <input type="text" class="form-control" id="edit_department_name" name="department_name" required>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Department</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Handle edit department button click
            const editDepartmentButtons = document.querySelectorAll('.edit-department-btn');
            
            editDepartmentButtons.forEach(button => {
                button.addEventListener('click', function() {
                    // Get department data from data attributes
                    const departmentId = this.getAttribute('data-id');
                    const departmentName = this.getAttribute('data-name');
                    
                    // Populate the modal form
                    document.getElementById('edit_department_id').value = departmentId;
                    document.getElementById('edit_department_name').value = departmentName;
                });
            });
        });
    </script>
</body>
</html>