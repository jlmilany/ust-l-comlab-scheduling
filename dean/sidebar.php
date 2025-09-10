<?php
// Get the current page filename to determine which link should be active
$current_page = basename($_SERVER['PHP_SELF']);
// Fetch department name if user has a department ID
$departmentName = '';
if (!empty($userDepartmentId)) {
    // Function to get department name by ID from database
    function getDepartmentNameById($deptId) {
        global $pdo; // Assuming you have a PDO connection available
        
        try {
            $stmt = $pdo->prepare("SELECT department_name FROM departments WHERE department_id = ?");
            $stmt->execute([$deptId]);
            $department = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $department ? strtoupper($department['department_name']) : 'DEPT ' . $deptId;
        } catch (PDOException $e) {
            // Log error and return fallback
            error_log("Error fetching department name: " . $e->getMessage());
            return 'DEPT ' . $deptId;
        }
    }
    
    $departmentName = getDepartmentNameById($userDepartmentId);
}
?>
<div class="sidebar">
    <div class="logo-container">
        <div class="logo">
            <img src="../assets/ust-logo.png" alt="UST Logo" class="logo-img">
            
            <span class="logo-text">UST Legazpi Computer Laboratory Schedule Management Site</span>
        </div>
        <div class="logo-subtitle"><?= $_SESSION['role'] === 'ADMIN' ? 'Admin Panel' : ($_SESSION['role'] === 'DEAN' ? 'Dean Panel' : 'Program Chairperson Panel') ?></div>
    </div>
    
    <div class="user-profile">
        <div class="user-avatar">
            <?= strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)) ?>
        </div>
        <div class="user-info">
            <div class="user-name"><?= $_SESSION['username'] ?? '' ?></div>
            <div class="user-role"><?= $userDepartmentId ? '   ' . $departmentName : '' ?></div>
        </div>
    </div>
    
    <nav class="sidebar-nav">
        <a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard</span>
        </a>
        <a href="calendar.php" class="<?= $current_page == 'calendar.php' ? 'active' : '' ?>">
            <i class="bi bi-calendar3"></i>
            <span>Lab Calendar</span>
        </a>
        <a href="teachers.php" class="<?= $current_page == 'teachers.php' ? 'active' : '' ?>">
            <i class="bi bi-people"></i>
            <span>Teachers</span>
        </a>
        <a href="reports.php" class="<?= $current_page == 'reports.php' ? 'active' : '' ?>">
            <i class="bi bi-file-earmark-text"></i>
            <span>Reports</span>
        </a>
        
        <?php if ($_SESSION['role'] === 'ADMIN'): ?>
        <div class="admin-section">
            <div class="admin-heading">Admin Tools</div>
            <a href="manage_users.php" class="<?= $current_page == 'manage_users.php' ? 'active' : '' ?>">
                <i class="bi bi-people"></i>
                <span>Manage Users</span>
            </a>
            <a href="manage_departments.php" class="<?= $current_page == 'manage_departments.php' ? 'active' : '' ?>">
                <i class="bi bi-building"></i>
                <span>Manage Departments</span>
            </a>
            <a href="manage_labs.php" class="<?= $current_page == 'manage_labs.php' ? 'active' : '' ?>">
                <i class="bi bi-laptop"></i>
                <span>Manage Labs</span>
            </a>
            <a href="manage_reservations.php" class="<?= $current_page == 'manage_reservations.php' ? 'active' : '' ?>">
                <i class="bi bi-calendar-check"></i>
                <span>Manage Reservations</span>
            </a>
        </div>
        <?php endif; ?>
    </nav>
    
    <div class="sidebar-footer">
        <a href="../logout.php" class="logout-btn">
            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
        </a>
    </div>
</div>

<style>
.sidebar {
    width: 260px;
    background-color: #1a1a1a;
    border-right: 1px solid #FFD700;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    display: flex;
    flex-direction: column;
    z-index: 1000;
    transition: all 0.3s;
    color: #ffffff;
}

.logo-container {
    padding: 20px;
    text-align: center;
    border-bottom: 1px solid #FFD700;
    background-color: #1a1a1a;
}

.logo {
    display: flex;
    flex-direction: column;
    align-items: center;
    margin-bottom: 10px;
}

.logo-img {
    height: 60px;
    margin-bottom: 10px;
}

.logo-text {
    font-size: 16px;
    font-weight: bold;
    color: #FFD700;
    line-height: 1.2;
}

.logo-subtitle {
    font-size: 14px;
    color: #cccccc;
}

.user-profile {
    display: flex;
    align-items: center;
    padding: 15px 20px;
    border-bottom: 1px solid #FFD700;
    background-color: #222222;
}

.user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background-color: #FFD700;
    color: #1a1a1a;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    margin-right: 15px;
}

.user-info {
    flex: 1;
}

.user-name {
    font-weight: bold;
    font-size: 14px;
    color: #ffffff;
}

.user-role {
    font-size: 12px;
    color: #cccccc;
}

.sidebar-nav {
    flex: 1;
    padding: 20px 0;
    overflow-y: auto;
    background-color: #1a1a1a;
}

.sidebar-nav a {
    display: flex;
    align-items: center;
    padding: 12px 20px;
    color: #ffffff;
    text-decoration: none;
    transition: all 0.3s;
}

.sidebar-nav a:hover {
    background-color: #222222;
    color: #FFD700;
}

.sidebar-nav a.active {
    background-color: #222222;
    color: #FFD700;
    border-left: 3px solid #FFD700;
}

.sidebar-nav i {
    margin-right: 10px;
    font-size: 18px;
}

.admin-section {
    margin-top: 20px;
    border-top: 1px solid #333333;
    padding-top: 15px;
}

.admin-heading {
    padding: 5px 20px;
    font-size: 12px;
    font-weight: bold;
    color: #cccccc;
    text-transform: uppercase;
}

.sidebar-footer {
    padding: 15px 20px;
    border-top: 1px solid #FFD700;
    background-color: #1a1a1a;
}

.logout-btn {
    display: flex;
    align-items: center;
    color: #FFD700;
    text-decoration: none;
    font-weight: 500;
}

.logout-btn i {
    margin-right: 10px;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .sidebar {
        width: 70px;
    }
    
    .logo-text, .logo-subtitle, .user-info, .sidebar-nav span, .admin-heading, .logout-btn span {
        display: none;
    }
    
    .user-avatar {
        margin: 0 auto;
    }
    
    .sidebar-nav a {
        justify-content: center;
    }
    
    .sidebar-nav i {
        margin: 0;
    }
    
    .logout-btn {
        justify-content: center;
    }
    
    .logout-btn i {
        margin: 0;
    }
}
</style>