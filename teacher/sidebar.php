<?php
// Get the current page filename to determine which link should be active
$current_page = basename($_SERVER['PHP_SELF']);

// Initialize variables
$departmentName = '';
$userDepartmentId = null;

// Get the current user's ID from session
$userId = $_SESSION['user_id'] ?? null;

if ($userId) {
    // Fetch user's department ID from the database
    try {
        require_once '../config/db.php';
        $stmt = $pdo->prepare("SELECT department_id FROM admin_users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && !empty($user['department_id'])) {
            $userDepartmentId = $user['department_id'];
            
            // Now get the department name
            $stmt = $pdo->prepare("SELECT department_name FROM departments WHERE department_id = ?");
            $stmt->execute([$userDepartmentId]);
            $department = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($department) {
                $departmentName = strtoupper($department['department_name']);
            } else {
                $departmentName = 'DEPT ' . $userDepartmentId;
            }
        }
    } catch (PDOException $e) {
        // Log error
        error_log("Error fetching department info: " . $e->getMessage());
    }
}
?>
<div class="sidebar">
    <div class="logo-container">
        <div class="logo">
            <img src="../assets/ust-logo.png" alt="UST Logo" class="logo-img">
            
            <span class="logo-text">UST Legazpi Computer Laboratory Schedule Management Site</span>
        </div>
        <div class="logo-subtitle">Teacher Panel</div>
    </div>
    
    <div class="user-profile">
        <div class="user-avatar">
            <?= strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)) ?>
        </div>
        <div class="user-info">
            <div class="user-name"><?= $_SESSION['username'] ?? '' ?></div>
            <div class="user-role"><?= $departmentName ?></div>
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
    
    .logo-text, .logo-subtitle, .user-info, .sidebar-nav span, .logout-btn span {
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