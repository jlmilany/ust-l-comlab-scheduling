<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<style>
    .sidebar {
        position: fixed;
        top: 0;
        left: 0;
        height: 100vh;
        width: 280px;
        background: linear-gradient(135deg, #000000 0%, #1a1a1a 100%);
        /*padding-top: 20px;*/
        z-index: 1000;
        box-shadow: 2px 0 15px rgba(0,0,0,0.3);
        transition: all 0.3s;
        display: flex;
        flex-direction: column;
    }
    
    .logo-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 15px 20px;
        border-bottom: 1px solid rgba(255,255,255,0.15);
        margin-bottom: 20px;
    }
    
    .logo {
        width: 120px; /* Increased from 80px */
        height: 120px; /* Increased from 80px */
        border-radius: 0; /* Removed circular shape */
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 15px;
        background-color: transparent; /* Removed white background */
        box-shadow: none; /* Removed shadow */
    }
    
    .logo img {
        width: 100%;
        height: 100%;
        object-fit: contain; /* Ensures the image is fully visible while maintaining aspect ratio */
    }
    
    .logo i {
        font-size: 40px;
        color: #000000; /* Changed to black */
    }
    
    .logo-text {
        color: white;
        text-align: center;
    }
    
    .logo-text h2 {
        font-size: 1.4rem;
        margin: 0;
        font-weight: 700;
        line-height: 1.2;
    }
    
    .logo-text p {
        font-size: 1rem;
        margin: 5px 0 0 0;
        opacity: 0.9;
        font-weight: 500;
    }
    
    .user-profile {
        display: flex;
        align-items: center;
        padding: 5px 20px;
        padding-bottom: 20px;
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }
    
    .user-avatar {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #000000; /* Changed to black */
        font-weight: bold;
        font-size: 1.2rem;
        margin-right: 15px;
        box-shadow: 0 3px 8px rgba(0,0,0,0.3);
    }
    
    .user-info h5 {
        color: white;
        margin: 0;
        font-size: 1rem;
        font-weight: 600;
    }
    
    .user-info p {
        color: rgba(255,255,255,0.8);
        margin: 0;
        font-size: 0.85rem;
    }
    
    .sidebar-menu {
        padding: 0;
        margin: 0;
        list-style: none;
        flex-grow: 1;
        overflow-y: auto;
    }
    
    .sidebar-menu li {
        position: relative;
    }
    
    .sidebar-menu li a {
        display: flex;
        align-items: center;
        padding: 16px 20px; /* Adjusted padding for better height fit */
        color: rgba(255,255,255,0.85);
        text-decoration: none;
        transition: all 0.3s;
        font-size: 0.95rem;
        border-left: 3px solid transparent;
        height: auto; /* Ensures height fits content */
        min-height: 48px; /* Minimum height for touch targets */
    }
    
    .sidebar-menu li a:hover {
        color: white;
        background-color: rgba(255,255,255,0.1);
        border-left-color: #ffc107;
    }
    
    .sidebar-menu li a.active {
        color: white;
        background-color: rgba(255,255,255,0.15);
        border-left-color: #ffc107;
        font-weight: 500;
    }
    
    .sidebar-menu li a i {
        margin-right: 12px;
        font-size: 1.2rem;
        width: 24px;
        text-align: center;
        color: #ffc107; /* Changed icon color to yellow */
    }
    
    .sidebar-menu .sidebar-heading {
        padding: 10px 20px;
        color: rgba(255,255,255,0.6);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-top: 20px;
        margin-bottom: 5px;
        font-weight: 600;
    }
    
    .sidebar-footer {
        padding: 15px 20px;
        border-top: 1px solid rgba(255,255,255,0.1);
    }
    
    .sidebar-footer a {
        color: rgba(255,255,255,0.8);
        text-decoration: none;
        font-size: 0.95rem;
        display: flex;
        align-items: center;
        padding: 10px 0;
        transition: all 0.3s;
    }
    
    .sidebar-footer a:hover {
        color: white;
    }
    
    .sidebar-footer a i {
        margin-right: 10px;
        font-size: 1.1rem;
        color: #ffc107; /* Changed icon color to yellow */
    }
    
    .toggle-sidebar {
        display: none;
        position: fixed;
        top: 15px;
        left: 15px;
        z-index: 1001;
        background: #000000; /* Changed to black */
        color: #ffc107; /* Changed to yellow */
        border: none;
        padding: 10px 15px;
        border-radius: 6px;
        box-shadow: 0 3px 8px rgba(0,0,0,0.3);
        transition: all 0.3s;
    }
    
    .toggle-sidebar:hover {
        background: #1a1a1a;
    }
    
    @media (max-width: 768px) {
        .sidebar {
            width: 70px;
        }
        
        .logo-container h2,
        .logo-container p,
        .user-info h5,
        .user-info p,
        .sidebar-menu li a span,
        .sidebar-menu .sidebar-heading,
        .sidebar-footer a span {
            display: none;
        }
        
        .logo {
            width: 60px; /* Increased from 50px */
            height: 60px; /* Increased from 50px */
            margin-bottom: 10px;
        }
        
        .logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        
        .logo i {
            font-size: 28px;
        }
        
        .user-avatar {
            margin: 0 auto;
        }
        
        .user-profile {
            justify-content: center;
            padding: 10px;
        }
        
        .sidebar-menu li a {
            justify-content: center;
            padding: 18px 0;
            min-height: 56px; /* Adjusted for mobile touch targets */
        }
        
        .sidebar-menu li a i {
            margin: 0;
            font-size: 1.4rem;
        }
        
        .toggle-sidebar {
            display: block;
        }
        
        .sidebar.active {
            width: 280px;
        }
        
        .sidebar.active .logo-container h2,
        .sidebar.active .logo-container p,
        .sidebar.active .user-info h5,
        .sidebar.active .user-info p,
        .sidebar.active .sidebar-menu li a span,
        .sidebar.active .sidebar-menu .sidebar-heading,
        .sidebar.active .sidebar-footer a span {
            display: block;
        }
        
        .sidebar.active .user-profile {
            justify-content: flex-start;
            padding: 15px 20px;
        }
        
        .sidebar.active .user-avatar {
            margin-right: 15px;
        }
        
        .sidebar.active .sidebar-menu li a {
            justify-content: flex-start;
            padding: 16px 20px; /* Consistent with desktop */
        }
        
        .sidebar.active .sidebar-menu li a i {
            margin-right: 12px;
        }
        
        /* Adjust logo size when sidebar is expanded on mobile */
        .sidebar.active .logo {
            width: 120px;
            height: 120px;
        }
    }
</style>
<!-- Toggle button for mobile -->
<button class="toggle-sidebar" id="toggleSidebar">
    <i class="bi bi-list"></i>
</button>
<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <!-- Logo and Site Title -->
    <div class="logo-container">
        <div class="logo">
            <img src="../assets/ust-logo.png" alt="UST Logo">
        </div>
        <div class="logo-text">
            <h2>UST-LEGAZPI</h2>
            <p>Computer Laboratory Schedule Management Site</p>
            <p class="admin-panel">Admin Panel</p>
        </div>
    </div>
    
    <!-- User Profile -->
    <div class="user-profile">
        <div class="user-avatar">
            <?= strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)) ?>
        </div>
        <div class="user-info">
            <h5><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></h5>
            <p><?= htmlspecialchars($_SESSION['role'] ?? 'Role') ?></p>
        </div>
    </div>
    
    <!-- Menu Items -->
    <ul class="sidebar-menu">
        <li>
            <a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li>
            <a href="calendar.php" class="<?= basename($_SERVER['PHP_SELF']) == 'calendar.php' ? 'active' : '' ?>">
                <i class="bi bi-calendar3"></i>
                <span>Calendar</span>
            </a>
        </li>
        <li>
            <a href="teachers.php" class="<?= basename($_SERVER['PHP_SELF']) == 'teachers.php' ? 'active' : '' ?>">
                <i class="bi bi-people"></i>
                <span>Teachers</span>
            </a>
        </li>
        <li>
            <a href="labs.php" class="<?= basename($_SERVER['PHP_SELF']) == 'labs.php' ? 'active' : '' ?>">
                <i class="bi bi-laptop"></i>
                <span>Manage Labs</span>
            </a>
        </li>
        <li>
            <a href="lab_schedules.php" class="<?= basename($_SERVER['PHP_SELF']) == 'lab_schedules.php' ? 'active' : '' ?>">
                <i class="bi bi-calendar-week"></i>
                <span>Manage Lab Schedules</span>
            </a>
        </li>
        <li>
            <a href="class_schedules.php" class="<?= basename($_SERVER['PHP_SELF']) == 'class_schedules.php' ? 'active' : '' ?>">
                <i class="bi bi-calendar-range"></i>
                <span>Manage Class Schedules</span>
            </a>
        </li>
        <li>
            <a href="lab_reservations.php" class="<?= basename($_SERVER['PHP_SELF']) == 'lab_reservations.php' ? 'active' : '' ?>">
                <i class="bi bi-bookmark-check"></i>
                <span>Lab Reservations</span>
            </a>
        </li>
        
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'ADMIN'): ?>
        <li class="sidebar-heading">Administration</li>
        <li>
            <a href="manage_users.php" class="<?= basename($_SERVER['PHP_SELF']) == 'manage_users.php' ? 'active' : '' ?>">
                <i class="bi bi-person-gear"></i>
                <span>Manage Users</span>
            </a>
        </li>
        <li>
            <a href="manage_departments.php" class="<?= basename($_SERVER['PHP_SELF']) == 'manage_departments.php' ? 'active' : '' ?>">
                <i class="bi bi-building"></i>
                <span>Departments</span>
            </a>
        </li>
        <?php endif; ?>
    </ul>
    
    <!-- Logout -->
    <div class="sidebar-footer">
        <a href="../logout.php">
            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
        </a>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const toggleSidebar = document.getElementById('toggleSidebar');
        const sidebar = document.getElementById('sidebar');
        
        toggleSidebar.addEventListener('click', function() {
            sidebar.classList.toggle('active');
        });
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const isClickInsideSidebar = sidebar.contains(event.target);
            const isClickOnToggle = toggleSidebar.contains(event.target);
            
            if (!isClickInsideSidebar && !isClickOnToggle && window.innerWidth <= 768) {
                sidebar.classList.remove('active');
            }
        });
    });
</script>