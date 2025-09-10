<?php
require_once '../includes/auth.php';
requireAuth();
requireRole(['TEACHER']);
// Include database configuration
require_once '../config/db.php';
// Get teacher information from session
$userId = $_SESSION['user_id'] ?? null;
$teacherInfo = null;
$departmentInfo = null;
if ($userId) {
    // Get teacher information from admin_users
    $userQuery = "SELECT au.*, d.department_name 
                  FROM admin_users au 
                  LEFT JOIN departments d ON au.department_id = d.department_id 
                  WHERE au.id = " . intval($userId);
    $userResult = $pdo->query($userQuery);
    if ($userResult) {
        $userRow = $userResult->fetch();
        
        // Get teacher details from teachers table
        if ($userRow) {
            $teacherQuery = "SELECT * FROM teachers WHERE teacher_name = '" . $userRow['username'] . "'";
            $teacherResult = $pdo->query($teacherQuery);
            if ($teacherResult) {
                $teacherInfo = $teacherResult->fetch();
            }
            
            // Get department information
            if ($userRow['department_id']) {
                $deptQuery = "SELECT * FROM departments WHERE department_id = " . intval($userRow['department_id']);
                $departmentResult = $pdo->query($deptQuery);
                if ($departmentResult) {
                    $departmentInfo = $departmentResult->fetch();
                }
            }
        }
    }
}
// Get department statistics
$stats = [
    'totalTeachers' => 0,
    'totalClasses' => 0,
    'totalLabs' => 0,
    'totalReservations' => 0,
    'todaySchedules' => 0
];
if ($departmentInfo && is_array($departmentInfo)) {
    $departmentId = $departmentInfo['department_id'];
    
    // Get total teachers in the department
    $teachersQuery = "SELECT COUNT(DISTINCT t.teacher_id) as count 
                     FROM teachers t
                     JOIN class_schedules cs ON t.teacher_id = cs.teacher_id
                     WHERE cs.department_id = " . intval($departmentId);
    $teachersResult = $pdo->query($teachersQuery);
    if ($teachersResult) {
        $stats['totalTeachers'] = $teachersResult->fetchColumn();
    }
    
    // Get total classes for the department
    $classesQuery = "SELECT COUNT(*) as count 
                    FROM class_schedules 
                    WHERE department_id = " . intval($departmentId);
    $classesResult = $pdo->query($classesQuery);
    if ($classesResult) {
        $stats['totalClasses'] = $classesResult->fetchColumn();
    }
    
    // Get total labs used by the department
    $labsQuery = "SELECT COUNT(DISTINCT lab_id) as count 
                  FROM class_schedules 
                  WHERE department_id = " . intval($departmentId);
    $labsResult = $pdo->query($labsQuery);
    if ($labsResult) {
        $stats['totalLabs'] = $labsResult->fetchColumn();
    }
    
    // Get total reservations for the department
    $reservationsQuery = "SELECT COUNT(*) as count 
                         FROM lab_reservations 
                         WHERE department = '" . $departmentInfo['department_name'] . "'";
    $reservationsResult = $pdo->query($reservationsQuery);
    if ($reservationsResult) {
        $stats['totalReservations'] = $reservationsResult->fetchColumn();
    }
    
    // Get today's schedules for the department
    $today = date('l'); // Get current day name
    $todaySchedulesQuery = "SELECT COUNT(*) as count 
                            FROM class_schedules 
                            WHERE department_id = " . intval($departmentId) . "
                            AND day_of_week = '" . $today . "'";
    $todaySchedulesResult = $pdo->query($todaySchedulesQuery);
    if ($todaySchedulesResult) {
        $stats['todaySchedules'] = $todaySchedulesResult->fetchColumn();
    }
}
// Get today's laboratory schedules for the department
$todaySchedules = [];
if ($departmentInfo && is_array($departmentInfo)) {
    $today = date('l');
    $schedulesQuery = "SELECT cs.*, l.lab_name, l.location, t.teacher_name 
                       FROM class_schedules cs 
                       JOIN labs l ON cs.lab_id = l.lab_id 
                       JOIN teachers t ON cs.teacher_id = t.teacher_id
                       WHERE cs.department_id = " . intval($departmentInfo['department_id']) . "
                       AND cs.day_of_week = '" . $today . "'
                       ORDER BY cs.start_time";
    $schedulesResult = $pdo->query($schedulesQuery);
    if ($schedulesResult) {
        $todaySchedules = $schedulesResult->fetchAll();
    }
}
// Get this week's schedules grouped by day for the department
$weekSchedules = [];
if ($departmentInfo && is_array($departmentInfo)) {
    $daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    foreach ($daysOfWeek as $day) {
        $schedulesQuery = "SELECT cs.*, l.lab_name, t.teacher_name
                           FROM class_schedules cs 
                           JOIN labs l ON cs.lab_id = l.lab_id 
                           JOIN teachers t ON cs.teacher_id = t.teacher_id
                           WHERE cs.department_id = " . intval($departmentInfo['department_id']) . "
                           AND cs.day_of_week = '" . $day . "'
                           ORDER BY cs.start_time";
        $daySchedulesResult = $pdo->query($schedulesQuery);
        if ($daySchedulesResult) {
            $daySchedules = $daySchedulesResult->fetchAll();
            if (!empty($daySchedules)) {
                $weekSchedules[$day] = $daySchedules;
            }
        }
    }
}
// Get department teachers list
$departmentTeachers = [];
if ($departmentInfo && is_array($departmentInfo)) {
    $teachersQuery = "SELECT DISTINCT t.teacher_id, t.teacher_name, t.email
                     FROM teachers t
                     JOIN class_schedules cs ON t.teacher_id = cs.teacher_id
                     WHERE cs.department_id = " . intval($departmentInfo['department_id']) . "
                     ORDER BY t.teacher_name";
    $teachersResult = $pdo->query($teachersQuery);
    if ($teachersResult) {
        $departmentTeachers = $teachersResult->fetchAll();
    }
}
?>
<!-- Include Sidebar -->
<?php require_once __DIR__ . '/sidebar.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - <?= htmlspecialchars(is_array($departmentInfo) ? $departmentInfo['department_name'] : 'Department') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
            --success-color: #2ecc71;
            --info-color: #3498db;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --light-bg: #f8f9fa;
            --card-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --hover-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
        }
        
        body {
            background-color: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            margin-left: 260px; /* Space for the sidebar */
        }
        
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .content {
            padding-top: 20px;
        }
        
        .stat-card {
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            border: none;
            overflow: hidden;
            height: 100%;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }
        
        .stat-card .card-body {
            padding: 1.5rem;
        }
        
        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.8;
            margin-bottom: 0.5rem;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        
        .stat-label {
            font-size: 0.875rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            opacity: 0.8;
        }
        
        .schedule-card {
            border-radius: 12px;
            margin-bottom: 12px;
            transition: all 0.3s ease;
            border: none;
            box-shadow: 0 2px 4px rgba(0,0,0,.05);
            border-left: 4px solid var(--primary-color);
        }
        
        .schedule-card:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 8px rgba(0,0,0,.1);
        }
        
        .teacher-header {
            background: linear-gradient(135deg, #D19A00 0%, #C77B00 50%, #A65E2E 100%);
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: var(--card-shadow);
            position: relative;
            overflow: hidden;
        }
        
        .teacher-header::before {
            content: "";
            position: absolute;
            top: -50px;
            right: -50px;
            width: 150px;
            height: 150px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }
        
        .teacher-header h1 {
            font-weight: 700;
            margin-bottom: 5px;
            position: relative;
            z-index: 1;
        }
        
        .day-schedule {
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 15px;
            background-color: #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,.05);
            border: 1px solid #e9ecef;
        }
        
        .day-schedule h6 {
            border-bottom: 2px solid var(--primary-color);
            padding-bottom: 8px;
            margin-bottom: 12px;
            font-weight: 600;
        }
        
        .teacher-list {
            max-height: 300px;
            overflow-y: auto;
            padding-right: 5px;
        }
        
        .teacher-list::-webkit-scrollbar {
            width: 5px;
        }
        
        .teacher-list::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        .teacher-list::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 10px;
        }
        
        .teacher-list::-webkit-scrollbar-thumb:hover {
            background: #555;
        }
        
        .teacher-item {
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 8px;
            background-color: #fff;
            border: 1px solid #e9ecef;
            transition: all 0.2s ease;
        }
        
        .teacher-item:hover {
            background-color: #f8f9fa;
            transform: translateX(5px);
            border-color: var(--primary-color);
        }
        
        .highlight-teacher {
            background-color: rgba(52, 152, 219, 0.1);
            border-left: 4px solid var(--primary-color);
        }
        
        .badge-custom {
            font-size: 0.75rem;
            padding: 0.35em 0.65em;
            font-weight: 500;
        }
        
        .card-custom {
            border-radius: 15px;
            border: none;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            overflow: hidden;
        }
        
        .card-custom:hover {
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
        }
        
        .card-header-custom {
            background-color: #fff;
            border-bottom: 1px solid #e9ecef;
            padding: 1rem 1.5rem;
            font-weight: 600;
        }
        
        .card-body-custom {
            padding: 1.5rem;
        }
        
        .week-schedule-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .equal-height-card {
            display: flex;
            flex-direction: column;
        }
        
        .equal-height-card .card-body-custom {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        @media (max-width: 768px) {
            body {
                margin-left: 70px; /* Adjust for collapsed sidebar */
            }
            
            .main-container {
                padding: 15px;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
            
            .teacher-header {
                padding: 20px;
            }
            
            .teacher-header h1 {
                font-size: 1.5rem;
            }
            
            .week-schedule-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Department Header -->
        <div class="teacher-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="mb-1">
                        <?= htmlspecialchars(is_array($departmentInfo) ? $departmentInfo['department_name'] : 'Department') ?>
                    </h1>
                    <p class="mb-0 fs-5">Welcome, <?= htmlspecialchars(is_array($teacherInfo) ? $teacherInfo['teacher_name'] : 'Teacher') ?></p>
                </div>
                <div class="text-end">
                    <p class="mb-1"><span class="badge bg-light text-dark badge-custom">Role: <?= $_SESSION['role'] ?></span></p>
                    <p class="mb-0"><span class="badge bg-light text-dark badge-custom">ID: <?= is_array($departmentInfo) ? $departmentInfo['department_id'] : 'N/A' ?></span></p>
                </div>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card border-left-primary">
                    <div class="card-body text-center">
                        <i class="bi bi-people stat-icon text-primary"></i>
                        <div class="stat-number text-primary"><?= $stats['totalTeachers'] ?></div>
                        <div class="stat-label text-primary">Teachers</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card border-left-success">
                    <div class="card-body text-center">
                        <i class="bi bi-book stat-icon text-success"></i>
                        <div class="stat-number text-success"><?= $stats['totalClasses'] ?></div>
                        <div class="stat-label text-success">Classes</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card border-left-info">
                    <div class="card-body text-center">
                        <i class="bi bi-building stat-icon text-info"></i>
                        <div class="stat-number text-info"><?= $stats['totalLabs'] ?></div>
                        <div class="stat-label text-info">Labs</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card border-left-warning">
                    <div class="card-body text-center">
                        <i class="bi bi-calendar-day stat-icon text-warning"></i>
                        <div class="stat-number text-warning"><?= $stats['todaySchedules'] ?></div>
                        <div class="stat-label text-warning">Today's Classes</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Today's Schedule (Full Width) -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card card-custom equal-height-card">
                    <div class="card-header card-header-custom d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="bi bi-calendar-day me-2 text-primary"></i>
                            Today's Schedule
                            <span class="text-muted fw-normal ms-2">(<?= date('l, F j, Y') ?>)</span>
                        </h5>
                        <span class="badge bg-primary badge-custom"><?= $stats['todaySchedules'] ?> Classes</span>
                    </div>
                    <div class="card-body card-body-custom">
                        <?php if (empty($todaySchedules)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-calendar-x text-muted" style="font-size: 3rem;"></i>
                                <p class="text-muted mt-2">No laboratory schedules for today</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($todaySchedules as $schedule): ?>
                                <?php if (is_array($schedule)): ?>
                                    <div class="schedule-card">
                                        <div class="card-body">
                                            <div class="row align-items-center">
                                                <div class="col-md-3">
                                                    <div class="text-primary fw-bold">
                                                        <i class="bi bi-clock me-1"></i>
                                                        <?= date('h:i A', strtotime($schedule['start_time'])) ?> -
                                                        <?= date('h:i A', strtotime($schedule['end_time'])) ?>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <h6 class="mb-1"><?= htmlspecialchars($schedule['section']) ?></h6>
                                                    <small class="text-muted">
                                                        <i class="bi bi-person me-1"></i>
                                                        <?= htmlspecialchars($schedule['teacher_name']) ?>
                                                    </small>
                                                </div>
                                                <div class="col-md-3">
                                                    <h6 class="mb-1"><?= htmlspecialchars($schedule['lab_name']) ?></h6>
                                                    <small class="text-muted">
                                                        <i class="bi bi-geo-alt me-1"></i>
                                                        <?= htmlspecialchars($schedule['location']) ?>
                                                    </small>
                                                </div>
                                                <div class="col-md-3 text-end">
                                                    <?php if (is_array($teacherInfo) && $schedule['teacher_name'] == $teacherInfo['teacher_name']): ?>
                                                        <span class="badge bg-success badge-custom">Your Class</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-primary badge-custom">Department</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Department Teachers (Full Width) -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card card-custom">
                    <div class="card-header card-header-custom">
                        <h5 class="mb-0">
                            <i class="bi bi-people me-2 text-info"></i>
                            Department Teachers
                        </h5>
                    </div>
                    <div class="card-body card-body-custom">
                        <div class="teacher-list">
                            <?php if (empty($departmentTeachers)): ?>
                                <div class="text-center py-3">
                                    <p class="text-muted">No teachers found</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($departmentTeachers as $teacher): ?>
                                    <?php if (is_array($teacher)): ?>
                                        <div class="teacher-item <?php if (is_array($teacherInfo) && $teacher['teacher_name'] == $teacherInfo['teacher_name']) echo 'highlight-teacher'; ?>">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong><?= htmlspecialchars($teacher['teacher_name']) ?></strong>
                                                    <?php if (!empty($teacher['email'])): ?>
                                                        <small class="text-muted d-block">
                                                            <i class="bi bi-envelope me-1"></i>
                                                            <?= htmlspecialchars($teacher['email']) ?>
                                                        </small>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if (is_array($teacherInfo) && $teacher['teacher_name'] == $teacherInfo['teacher_name']): ?>
                                                    <span class="badge bg-primary badge-custom">You</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Week Schedule Overview (Full Width) -->
        <div class="row mb-4">
            <div class="col-12" id="week-schedule-overview">
                <div class="card card-custom">
                    <div class="card-header card-header-custom">
                        <h5 class="mb-0">
                            <i class="bi bi-calendar-week me-2 text-info"></i>
                            Week Schedule Overview
                        </h5>
                    </div>
                    <div class="card-body card-body-custom">
                        <?php if (empty($weekSchedules)): ?>
                            <div class="text-center py-4">
                                <p class="text-muted">No schedules found for this week</p>
                            </div>
                        <?php else: ?>
                            <div class="week-schedule-grid">
                                <?php foreach ($weekSchedules as $day => $schedules): ?>
                                    <div class="day-schedule">
                                        <h6><?= $day ?></h6>
                                        <?php foreach ($schedules as $schedule): ?>
                                            <?php if (is_array($schedule)): ?>
                                                <div class="mb-2 pb-2 border-bottom">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <div>
                                                            <strong class="text-primary">
                                                                <i class="bi bi-clock me-1"></i>
                                                                <?= date('h:i A', strtotime($schedule['start_time'])) ?>
                                                            </strong>
                                                            <small class="text-muted d-block">
                                                                <?= htmlspecialchars($schedule['section']) ?> • 
                                                                <?= htmlspecialchars($schedule['teacher_name']) ?>
                                                            </small>
                                                        </div>
                                                        <div class="text-end">
                                                            <small class="text-muted">
                                                                <?= htmlspecialchars($schedule['lab_name']) ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>