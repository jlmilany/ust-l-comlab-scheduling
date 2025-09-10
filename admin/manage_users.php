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

// Define default password
$defaultPassword = "UST-L-2025";

// Handle user creation, update, or deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_user']) || isset($_POST['edit_user'])) {
        $username = trim($_POST['username']);
        $role = $_POST['role'];
        $department_id = !empty($_POST['department_id']) ? $_POST['department_id'] : null;
        $password = $_POST['password'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        // Validate input
        if (empty($username) || empty($role)) {
            $message = 'Username and role are required fields.';
            $messageType = 'danger';
        } else {
            // Check if username already exists (for new users or when changing username)
            $checkUsername = "SELECT id FROM admin_users WHERE username = :username";
            if (isset($_POST['user_id']) && !empty($_POST['user_id'])) {
                // Editing existing user - exclude current user from check
                $checkUsername .= " AND id != :user_id";
            }
            $stmt = $pdo->prepare($checkUsername);
            $stmt->bindParam(':username', $username);
            if (isset($_POST['user_id']) && !empty($_POST['user_id'])) {
                $stmt->bindParam(':user_id', $_POST['user_id']);
            }
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $message = 'Username already exists. Please choose a different username.';
                $messageType = 'danger';
            } else {
                if (isset($_POST['user_id']) && !empty($_POST['user_id'])) {
                    // Update existing user
                    $updateQuery = "UPDATE admin_users SET username = :username, role = :role, department_id = :department_id, is_active = :is_active";
                    $params = [
                        ':username' => $username,
                        ':role' => $role,
                        ':department_id' => $department_id,
                        ':is_active' => $is_active,
                        ':user_id' => $_POST['user_id']
                    ];
                    
                    // Update password only if provided
                    if (!empty($password)) {
                        $password_hash = password_hash($password, PASSWORD_DEFAULT);
                        $updateQuery .= ", password_hash = :password_hash";
                        $params[':password_hash'] = $password_hash;
                    }
                    
                    $updateQuery .= " WHERE id = :user_id";
                    $stmt = $pdo->prepare($updateQuery);
                    foreach ($params as $key => $value) {
                        $stmt->bindValue($key, $value);
                    }
                    
                    if ($stmt->execute()) {
                        $message = 'User updated successfully.';
                        $messageType = 'success';
                    } else {
                        $message = 'Error updating user.';
                        $messageType = 'danger';
                    }
                } else {
                    // Add new user
                    // Use default password if none provided
                    if (empty($password)) {
                        $password = $defaultPassword;
                    }
                    
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $insertQuery = "INSERT INTO admin_users (username, role, password_hash, department_id, is_active) 
                                  VALUES (:username, :role, :password_hash, :department_id, :is_active)";
                    $stmt = $pdo->prepare($insertQuery);
                    $stmt->bindParam(':username', $username);
                    $stmt->bindParam(':role', $role);
                    $stmt->bindParam(':password_hash', $password_hash);
                    $stmt->bindParam(':department_id', $department_id);
                    $stmt->bindParam(':is_active', $is_active);
                    
                    if ($stmt->execute()) {
                        $message = 'User added successfully with default password.';
                        $messageType = 'success';
                    } else {
                        $message = 'Error adding user.';
                        $messageType = 'danger';
                    }
                }
            }
        }
    } elseif (isset($_POST['delete_user'])) {
        $user_id = $_POST['user_id'];
        
        // Prevent deletion of own account
        if ($user_id == $_SESSION['user_id']) {
            $message = 'You cannot delete your own account.';
            $messageType = 'danger';
        } else {
            $deleteQuery = "DELETE FROM admin_users WHERE id = :user_id";
            $stmt = $pdo->prepare($deleteQuery);
            $stmt->bindParam(':user_id', $user_id);
            
            if ($stmt->execute()) {
                $message = 'User deleted successfully.';
                $messageType = 'success';
            } else {
                $message = 'Error deleting user.';
                $messageType = 'danger';
            }
        }
    }
}
// Get user data for editing
$editUser = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $user_id = $_GET['id'];
    $query = "SELECT * FROM admin_users WHERE id = :user_id";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $editUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$editUser) {
        $message = 'User not found.';
        $messageType = 'danger';
    }
}
// Get all users
$users = [];
$query = "SELECT au.*, d.department_name 
          FROM admin_users au 
          LEFT JOIN departments d ON au.department_id = d.department_id 
          ORDER BY au.role, au.username";
$stmt = $pdo->query($query);
$users = $stmt->fetchAll();
// Get all departments for dropdown
$departments = [];
$query = "SELECT department_id, department_name FROM departments ORDER BY department_name";
$stmt = $pdo->query($query);
$departments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users</title>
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
        
        .user-card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
            margin-bottom: 15px;
        }
        
        .user-card:hover {
            transform: translateY(-5px);
        }
        
        .role-badge {
            font-size: 0.75rem;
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
                        <h1 class="mb-1">Manage Users</h1>
                        <p class="mb-0">Create and manage system user accounts</p>
                    </div>
                    <div class="text-end">
                        <p class="mb-0">Role: <b><?= $_SESSION['role'] ?></b></p>
                        <p class="mb-0">User Management</p>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert">
                    <?= $message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <!-- Add User Form -->
            <div class="form-container">
                <h4 class="mb-4">Add New User</h4>
                <form method="post" action="manage_users.php">
                    <input type="hidden" name="add_user" value="1">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="role" class="form-label">Role</label>
                            <select class="form-select" id="role" name="role" required>
                                <option value="">Select Role</option>
                                <option value="ADMIN">Admin</option>
                                <option value="DEAN">Dean</option>
                                <option value="PROGRAM_CHAIRPERSON">Program Chairperson</option>
                                <option value="TEACHER">Teacher</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">Password (Default: UST-L-2025)</label>
                            <input type="password" class="form-control" id="password" name="password" 
                                   value="UST-L-2025" placeholder="UST-L-2025">
                            <div class="form-text">Default password is "UST-L-2025". You can change it if needed.</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="department_id" class="form-label">Department</label>
                            <select class="form-select" id="department_id" name="department_id">
                                <option value="">None</option>
                                <?php foreach ($departments as $department): ?>
                                    <option value="<?= $department['department_id'] ?>">
                                        <?= htmlspecialchars($department['department_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="is_active" name="is_active" checked>
                        <label class="form-check-label" for="is_active">Active Account</label>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <div>
                            <button type="submit" class="btn btn-primary">Add User</button>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Users List -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">System Users</h5>
                    <span class="badge bg-primary"><?= count($users) ?> Users</span>
                </div>
                <div class="card-body">
                    <?php if (empty($users)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-people text-muted" style="font-size: 3rem;"></i>
                            <p class="text-muted mt-2">No users found</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Role</th>
                                        <th>Department</th>
                                        <th>Status</th>
                                        <th>Last Login</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($user['username']) ?></td>
                                            <td>
                                                <span class="badge role-badge 
                                                    <?= $user['role'] === 'ADMIN' ? 'bg-danger' : 
                                                       ($user['role'] === 'DEAN' ? 'bg-warning' : 
                                                       ($user['role'] === 'PROGRAM_CHAIRPERSON' ? 'bg-info' : 'bg-success')) ?>">
                                                    <?= $user['role'] ?>
                                                </span>
                                            </td>
                                            <td><?= $user['department_name'] ? htmlspecialchars($user['department_name']) : 'None' ?></td>
                                            <td>
                                                <span class="badge <?= $user['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                                                    <?= $user['is_active'] ? 'Active' : 'Inactive' ?>
                                                </span>
                                            </td>
                                            <td><?= $user['last_login'] ? date('M j, Y g:i A', strtotime($user['last_login'])) : 'Never' ?></td>
                                            <td class="action-buttons">
                                                <button type="button" class="btn btn-sm btn-outline-primary edit-user-btn" 
                                                        data-bs-toggle="modal" data-bs-target="#editUserModal"
                                                        data-id="<?= $user['id'] ?>"
                                                        data-username="<?= htmlspecialchars($user['username']) ?>"
                                                        data-role="<?= $user['role'] ?>"
                                                        data-department="<?= $user['department_id'] ?>"
                                                        data-active="<?= $user['is_active'] ?>"
                                                        title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-danger" 
                                                            data-bs-toggle="modal" data-bs-target="#deleteModal<?= $user['id'] ?>" title="Delete">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        
                                        <!-- Delete Confirmation Modal -->
                                        <div class="modal fade" id="deleteModal<?= $user['id'] ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Confirm Deletion</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        Are you sure you want to delete the user "<?= htmlspecialchars($user['username']) ?>"? This action cannot be undone.
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <form method="post" action="manage_users.php" style="display: inline;">
                                                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                            <input type="hidden" name="delete_user" value="1">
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
        </div>
    </div>
    
    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="manage_users.php">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    <input type="hidden" name="edit_user" value="1">
                    
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="edit_username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="edit_username" name="username" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="edit_role" class="form-label">Role</label>
                                <select class="form-select" id="edit_role" name="role" required>
                                    <option value="">Select Role</option>
                                    <option value="ADMIN">Admin</option>
                                    <option value="DEAN">Dean</option>
                                    <option value="PROGRAM_CHAIRPERSON">Program Chairperson</option>
                                    <option value="TEACHER">Teacher</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="edit_password" class="form-label">Password (Leave blank to keep current password)</label>
                                <input type="password" class="form-control" id="edit_password" name="password">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="edit_department_id" class="form-label">Department</label>
                                <select class="form-select" id="edit_department_id" name="department_id">
                                    <option value="">None</option>
                                    <?php foreach ($departments as $department): ?>
                                        <option value="<?= $department['department_id'] ?>">
                                            <?= htmlspecialchars($department['department_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="edit_is_active" name="is_active">
                            <label class="form-check-label" for="edit_is_active">Active Account</label>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Handle edit user button click
            const editUserButtons = document.querySelectorAll('.edit-user-btn');
            
            editUserButtons.forEach(button => {
                button.addEventListener('click', function() {
                    // Get user data from data attributes
                    const userId = this.getAttribute('data-id');
                    const username = this.getAttribute('data-username');
                    const role = this.getAttribute('data-role');
                    const department = this.getAttribute('data-department');
                    const isActive = this.getAttribute('data-active') === '1';
                    
                    // Populate the modal form
                    document.getElementById('edit_user_id').value = userId;
                    document.getElementById('edit_username').value = username;
                    document.getElementById('edit_role').value = role;
                    document.getElementById('edit_department_id').value = department;
                    document.getElementById('edit_is_active').checked = isActive;
                    
                    // Clear password field
                    document.getElementById('edit_password').value = '';
                });
            });
        });
    </script>
</body>
</html>