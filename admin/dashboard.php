<?php
require_once '../includes/auth.php';
requireAuth();
requireRole(['ADMIN']);
// Include database configuration
require_once '../config/db.php';
// Get system-wide statistics
$stats = [
    'totalDepartments' => 0,
    'totalTeachers' => 0,
    'totalLabs' => 0,
    'totalSchedules' => 0,
    'todaySchedules' => 0,
    'pendingReservations' => 0
];
// Get total departments
$departmentsQuery = "SELECT COUNT(*) as count FROM departments";
$stats['totalDepartments'] = $pdo->query($departmentsQuery)->fetchColumn();
// Get total teachers
$teachersQuery = "SELECT COUNT(*) as count FROM teachers";
$stats['totalTeachers'] = $pdo->query($teachersQuery)->fetchColumn();
// Get total labs
$labsQuery = "SELECT COUNT(*) as count FROM labs";
$stats['totalLabs'] = $pdo->query($labsQuery)->fetchColumn();
// Get total schedules
$schedulesQuery = "SELECT COUNT(*) as count FROM class_schedules";
$stats['totalSchedules'] = $pdo->query($schedulesQuery)->fetchColumn();
// Get today's schedules
$today = date('l');
$todaySchedulesQuery = "SELECT COUNT(*) as count FROM class_schedules WHERE day_of_week = '" . $today . "'";
$stats['todaySchedules'] = $pdo->query($todaySchedulesQuery)->fetchColumn();
// Get pending reservations
$pendingReservationsQuery = "SELECT COUNT(*) as count FROM lab_reservations WHERE status = 'Pending'";
$stats['pendingReservations'] = $pdo->query($pendingReservationsQuery)->fetchColumn();
// Get today's laboratory schedules
$todaySchedules = [];
$today = date('l');
$schedulesQuery = "SELECT cs.*, t.teacher_name, l.lab_name, l.location, d.department_name 
                   FROM class_schedules cs 
                   JOIN teachers t ON cs.teacher_id = t.teacher_id 
                   JOIN labs l ON cs.lab_id = l.lab_id
                   JOIN departments d ON cs.department_id = d.department_id
                   WHERE cs.day_of_week = '" . $today . "'
                   ORDER BY cs.start_time";
$todaySchedules = $pdo->query($schedulesQuery)->fetchAll();
// Get this week's schedules grouped by day
$weekSchedules = [];
$daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
foreach ($daysOfWeek as $day) {
    $schedulesQuery = "SELECT cs.*, t.teacher_name, l.lab_name, d.department_name 
                       FROM class_schedules cs 
                       JOIN teachers t ON cs.teacher_id = t.teacher_id 
                       JOIN labs l ON cs.lab_id = l.lab_id
                       JOIN departments d ON cs.department_id = d.department_id
                       WHERE cs.day_of_week = '" . $day . "'
                       ORDER BY cs.start_time";
    $daySchedules = $pdo->query($schedulesQuery)->fetchAll();
    if (!empty($daySchedules)) {
        $weekSchedules[$day] = $daySchedules;
    }
}
// Get lab utilization statistics
$labUtilization = [];
$labsQuery = "SELECT l.lab_id, l.lab_name, l.location, l.capacity
              FROM labs l";
$labs = $pdo->query($labsQuery)->fetchAll();
foreach ($labs as $lab) {
    $schedulesQuery = "SELECT COUNT(*) as schedule_count
                       FROM class_schedules
                       WHERE lab_id = " . $lab['lab_id'];
    $scheduleCount = $pdo->query($schedulesQuery)->fetchColumn();
    
    $reservationsQuery = "SELECT COUNT(*) as reservation_count
                          FROM lab_reservations
                          WHERE lab_id = " . $lab['lab_id'] . " AND status = 'Approved'";
    $reservationCount = $pdo->query($reservationsQuery)->fetchColumn();
    
    $labUtilization[] = [
        'lab_name' => $lab['lab_name'],
        'location' => $lab['location'],
        'capacity' => $lab['capacity'],
        'schedule_count' => $scheduleCount,
        'reservation_count' => $reservationCount
    ];
}
// Get department statistics
$departmentStats = [];
$deptQuery = "SELECT d.department_id, d.department_name, 
              COUNT(DISTINCT cs.teacher_id) as teacher_count,
              COUNT(cs.id) as schedule_count
              FROM departments d
              LEFT JOIN class_schedules cs ON d.department_id = cs.department_id
              GROUP BY d.department_id, d.department_name
              ORDER BY schedule_count DESC";
$departmentStats = $pdo->query($deptQuery)->fetchAll();
// Get recent pending reservations
$pendingReservations = [];
$reservationsQuery = "SELECT lr.*, l.lab_name 
                     FROM lab_reservations lr
                     JOIN labs l ON lr.lab_id = l.lab_id
                     WHERE lr.status = 'Pending'
                     ORDER BY lr.created_at DESC
                     LIMIT 5";
$pendingReservations = $pdo->query($reservationsQuery)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .main-content {
            margin-left: 260px;
            padding: 20px;
            transition: all 0.3s;
        }
        
        .stat-card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.8;
        }
        .schedule-card {
            border-left: 4px solid #f1c500ff;
            margin-bottom: 10px;
            transition: all 0.3s;
        }
        .schedule-card:hover {
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            transform: translateX(5px);
        }
         .admin-header {
            background: linear-gradient(135deg, #D19A00 0%, #C77B00 50%, #A65E2E 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .today-schedule {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
        }
        .lab-utilization {
            max-height: 300px;
            overflow-y: auto;
        }
        .quick-action-card {
            border-radius: 10px;
            transition: all 0.3s;
            cursor: pointer;
            height: 100%;
        }
        .quick-action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        }
        .day-schedule {
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 10px;
            background-color: #f8f9fa;
        }
        .day-schedule h6 {
            border-bottom: 2px solid #6a11cb;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        .department-stat {
            border-left: 4px solid #28a745;
            margin-bottom: 10px;
            padding-left: 15px;
        }
        .reservation-card {
            border-left: 4px solid #ffc107;
            margin-bottom: 10px;
            transition: all 0.3s;
        }
        .reservation-card:hover {
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            transform: translateX(5px);
        }
        html {
            scroll-behavior: smooth;
        }
        .equal-height-card {
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .equal-height-card .card-body {
            flex-grow: 1;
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
                        <h1 class="mb-1">Administrator Dashboard</h1>
                        <p class="mb-0">Welcome, <?= htmlspecialchars($_SESSION['username']) ?></p>
                    </div>
                    <div class="text-end">
                        <p class="mb-0">Role: <b><?= $_SESSION['role'] ?></b></p>
                        <p class="mb-0">System Overview</p>
                    </div>
                </div>
            </div>
            
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-xl-2 col-md-4 mb-4">
                    <div class="card stat-card border-left-primary h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Departments</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $stats['totalDepartments'] ?>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-building stat-icon text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-2 col-md-4 mb-4">
                    <div class="card stat-card border-left-success h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        Teachers</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $stats['totalTeachers'] ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-person-workspace stat-icon text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-2 col-md-4 mb-4">
                    <div class="card stat-card border-left-info h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                        Labs</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $stats['totalLabs'] ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-laptop stat-icon text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-2 col-md-4 mb-4">
                    <div class="card stat-card border-left-warning h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                        Total Schedules</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $stats['totalSchedules'] ?>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-calendar-week stat-icon text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-2 col-md-4 mb-4">
                    <div class="card stat-card border-left-danger h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                        Today's Schedules</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $stats['todaySchedules'] ?>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-calendar-day stat-icon text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-2 col-md-4 mb-4">
                    <div class="card stat-card border-left-secondary h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-secondary text-uppercase mb-1">
                                        Pending Reservations</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $stats['pendingReservations'] ?>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-hourglass-split stat-icon text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mb-4">
                <!-- Laboratory Schedule Today -->
                <div class="col-lg-8">
                    <div class="card shadow equal-height-card">
                        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="bi bi-calendar-day me-2"></i>Laboratory Schedule Today
                                (<?= date('l, F j, Y') ?>)
                            </h6>
                            <span class="badge bg-primary"><?= $stats['todaySchedules'] ?> Classes</span>
                        </div>
                        <div class="card-body">
                            <?php if (empty($todaySchedules)): ?>
                                <div class="text-center py-4">
                                    <i class="bi bi-calendar-x text-muted" style="font-size: 3rem;"></i>
                                    <p class="text-muted mt-2">No laboratory schedules for today</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($todaySchedules as $schedule): ?>
                                    <div class="schedule-card card">
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-2">
                                                    <h5 class="text-primary">
                                                        <?= date('h:i A', strtotime($schedule['start_time'])) ?> -
                                                        <?= date('h:i A', strtotime($schedule['end_time'])) ?></h5>
                                                </div>
                                                <div class="col-md-3">
                                                    <h6><?= htmlspecialchars($schedule['section']) ?></h6>
                                                    <small class="text-muted"><?= htmlspecialchars($schedule['teacher_name']) ?></small>
                                                </div>
                                                <div class="col-md-2">
                                                    <h6><?= htmlspecialchars($schedule['lab_name']) ?></h6>
                                                    <small class="text-muted"><?= htmlspecialchars($schedule['location']) ?></small>
                                                </div>
                                                <div class="col-md-3">
                                                    <h6><?= htmlspecialchars($schedule['department_name']) ?></h6>
                                                    <small class="text-muted">Department</small>
                                                </div>
                                                <div class="col-md-2 text-end">
                                                    <span class="badge bg-success">Active</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Right Panel -->
                <div class="col-lg-4">
                    <div class="row g-3">
                        <!-- Quick Actions -->
                        <div class="col-12">
                            <div class="card shadow">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                                </div>
                                <div class="card-body py-2">
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <div class="quick-action-card card bg-primary text-white"
                                                onclick="window.location.href='calendar.php'">
                                                <div class="card-body text-center py-2">
                                                    <i class="bi bi-calendar3" style="font-size: 1.2rem;"></i>
                                                    <p class="mb-0 mt-1 small">View Calendar</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="quick-action-card card bg-success text-white"
                                                onclick="scrollToWeekSchedule()">
                                                <div class="card-body text-center py-2">
                                                    <i class="bi bi-calendar-week" style="font-size: 1.2rem;"></i>
                                                    <p class="mb-0 mt-1 small">Week Schedule</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="quick-action-card card bg-info text-white"
                                                onclick="window.location.href='manage_departments.php'">
                                                <div class="card-body text-center py-2">
                                                    <i class="bi bi-building" style="font-size: 1.2rem;"></i>
                                                    <p class="mb-0 mt-1 small">Departments</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="quick-action-card card bg-warning text-white"
                                                onclick="window.location.href='manage_users.php'">
                                                <div class="card-body text-center py-2">
                                                    <i class="bi bi-people-fill" style="font-size: 1.2rem;"></i>
                                                    <p class="mb-0 mt-1 small">Manage Users</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="quick-action-card card bg-danger text-white"
                                                onclick="window.location.href='lab_reservations.php'">
                                                <div class="card-body text-center py-2">
                                                    <i class="bi bi-bookmark-check" style="font-size: 1.2rem;"></i>
                                                    <p class="mb-0 mt-1 small">Reservations</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Pending Reservations -->
                        <div class="col-12">
                            <div class="card shadow equal-height-card">
                                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="m-0 font-weight-bold text-warning">Pending Reservations</h6>
                                        <small class="text-muted">Awaiting approval</small>
                                    </div>
                                    <span class="badge bg-warning"><?= $stats['pendingReservations'] ?></span>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($pendingReservations)): ?>
                                        <div class="text-center py-2">
                                            <p class="text-muted">No pending reservations</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($pendingReservations as $reservation): ?>
                                            <div class="reservation-card card">
                                                <div class="card-body">
                                                    <div class="d-flex justify-content-between">
                                                        <div>
                                                            <h6><?= htmlspecialchars($reservation['lab_name']) ?></h6>
                                                            <small class="text-muted">
                                                                <?= date('M j, Y', strtotime($reservation['reservation_date'])) ?> |
                                                                <?= date('h:i A', strtotime($reservation['start_time'])) ?> - 
                                                                <?= date('h:i A', strtotime($reservation['end_time'])) ?>
                                                            </small>
                                                        </div>
                                                        <div class="text-end">
                                                            <button class="btn btn-sm btn-success" onclick="approveReservation(<?= $reservation['id'] ?>)">
                                                                <i class="bi bi-check"></i>
                                                            </button>
                                                            <button class="btn btn-sm btn-danger" onclick="rejectReservation(<?= $reservation['id'] ?>)">
                                                                <i class="bi bi-x"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                    <div class="mt-2">
                                                        <small class="text-muted">By: <?= htmlspecialchars($reservation['reserved_by']) ?></small>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                        <div class="text-center mt-2">
                                            <a href="lab_reservations.php?status=Pending" class="btn btn-sm btn-outline-warning">View All</a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mb-4">
                <!-- Department Statistics -->
                <div class="col-lg-6">
                    <div class="card shadow equal-height-card">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-info">Department Statistics</h6>
                            <small class="text-muted">Teachers and schedules per department</small>
                        </div>
                        <div class="card-body">
                            <?php if (empty($departmentStats)): ?>
                                <div class="text-center py-2">
                                    <p class="text-muted">No department data available</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($departmentStats as $dept): ?>
                                    <div class="department-stat">
                                        <div class="d-flex justify-content-between">
                                            <h6><?= htmlspecialchars($dept['department_name']) ?></h6>
                                            <span class="badge bg-info"><?= $dept['schedule_count'] ?> schedules</span>
                                        </div>
                                        <div class="progress mb-1" style="height: 8px;">
                                            <div class="progress-bar bg-info" role="progressbar" 
                                                style="width: <?= min(100, ($dept['schedule_count'] / max(1, $stats['totalSchedules'])) * 100) ?>%" 
                                                aria-valuenow="<?= $dept['schedule_count'] ?>" 
                                                aria-valuemin="0" 
                                                aria-valuemax="<?= $stats['totalSchedules'] ?>"></div>
                                        </div>
                                        <small class="text-muted"><?= $dept['teacher_count'] ?> teachers</small>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Lab Utilization -->
                <div class="col-lg-6">
                    <div class="card shadow equal-height-card">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-success">Laboratory Utilization</h6>
                            <small class="text-muted">Schedules and reservations per lab</small>
                        </div>
                        <div class="card-body">
                            <div class="lab-utilization">
                                <?php if (empty($labUtilization)): ?>
                                    <div class="text-center py-2">
                                        <p class="text-muted">No lab utilization data available</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($labUtilization as $lab): ?>
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between mb-1">
                                                <span><?= htmlspecialchars($lab['lab_name']) ?></span>
                                                <span><?= $lab['schedule_count'] ?> schedules, <?= $lab['reservation_count'] ?> reservations</span>
                                            </div>
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar bg-success" role="progressbar"
                                                    style="width: <?= min(100, (($lab['schedule_count'] + $lab['reservation_count']) / max(1, $stats['totalSchedules'] + $stats['pendingReservations'])) * 100) ?>%"
                                                    aria-valuenow="<?= $lab['schedule_count'] + $lab['reservation_count'] ?>" 
                                                    aria-valuemin="0"
                                                    aria-valuemax="<?= $stats['totalSchedules'] + $stats['pendingReservations'] ?>"></div>
                                            </div>
                                            <small class="text-muted"><?= htmlspecialchars($lab['location']) ?> | Capacity: <?= $lab['capacity'] ?></small>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Week Schedule Overview -->
            <div class="row" id="week-schedule-overview">
                <div class="col-12">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                            <h6 class="m-0 font-weight-bold text-info">
                                <i class="bi bi-calendar-week me-2"></i>This Week's Schedule Overview
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php if (empty($weekSchedules)): ?>
                                    <div class="col-12 text-center py-4">
                                        <p class="text-muted">No schedules found for this week</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($weekSchedules as $day => $schedules): ?>
                                        <div class="col-md-4 mb-3">
                                            <div class="day-schedule">
                                                <h6><?= $day ?></h6>
                                                <?php foreach ($schedules as $schedule): ?>
                                                    <div class="mb-2 pb-2 border-bottom">
                                                        <div class="d-flex justify-content-between">
                                                            <div>
                                                                <strong><?= date('h:i A', strtotime($schedule['start_time'])) ?></strong>
                                                                <small class="text-muted d-block"><?= htmlspecialchars($schedule['section']) ?></small>
                                                                <small class="text-muted"><?= htmlspecialchars($schedule['department_name']) ?></small>
                                                            </div>
                                                            <div class="text-end">
                                                                <small class="text-muted"><?= htmlspecialchars($schedule['lab_name']) ?></small>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function scrollToWeekSchedule() {
            document.getElementById('week-schedule-overview').scrollIntoView({ behavior: 'smooth' });
        }
        
        function approveReservation(id) {
            if (confirm('Are you sure you want to approve this reservation?')) {
                window.location.href = 'process_reservation.php?action=approve&id=' + id;
            }
        }
        
        function rejectReservation(id) {
            if (confirm('Are you sure you want to reject this reservation?')) {
                window.location.href = 'process_reservation.php?action=reject&id=' + id;
            }
        }
    </script>
</body>
</html>