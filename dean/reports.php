<?php
require_once '../includes/auth.php';
requireAuth();
requireRole(['DEAN','PROGRAM_CHAIRPERSON']);

// Include database configuration
require_once '../config/db.php';

// Get user's department_id from session or database
$userDepartmentId = $_SESSION['department_id'] ?? null;
if (!$userDepartmentId && isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
    $userQuery = "SELECT department_id FROM admin_users WHERE id = " . intval($userId);
    $userResult = $pdo->query($userQuery)->fetch();
    $userDepartmentId = $userResult['department_id'] ?? null;
    $_SESSION['department_id'] = $userDepartmentId;
}

// Get department information
$departmentInfo = null;
if ($userDepartmentId) {
    $deptQuery = "SELECT * FROM departments WHERE department_id = " . intval($userDepartmentId);
    $departmentInfo = $pdo->query($deptQuery)->fetch();
}

// Initialize report data
$reportType = isset($_GET['type']) ? $_GET['type'] : 'weekly';
$reportData = [];

// Generate report based on type
if ($userDepartmentId) {
    switch ($reportType) {
        case 'weekly':
            // Weekly schedule report
            $daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
            foreach ($daysOfWeek as $day) {
                $schedulesQuery = "SELECT cs.*, t.teacher_name, l.lab_name, l.location
                                   FROM class_schedules cs
                                   JOIN teachers t ON cs.teacher_id = t.teacher_id
                                   JOIN labs l ON cs.lab_id = l.lab_id
                                   WHERE cs.department_id = " . intval($userDepartmentId) . "
                                   AND cs.day_of_week = '" . $day . "'
                                   ORDER BY cs.start_time";
                $daySchedules = $pdo->query($schedulesQuery)->fetchAll();
                if (!empty($daySchedules)) {
                    $reportData[$day] = $daySchedules;
                }
            }
            break;
            
        case 'lab':
            // Lab utilization report
            $labsQuery = "SELECT DISTINCT l.lab_id, l.lab_name, l.location, l.capacity
                          FROM labs l
                          JOIN class_schedules cs ON l.lab_id = cs.lab_id
                          WHERE cs.department_id = " . intval($userDepartmentId);
            $labs = $pdo->query($labsQuery)->fetchAll();
            
            foreach ($labs as $lab) {
                $schedulesQuery = "SELECT cs.*, t.teacher_name
                                   FROM class_schedules cs
                                   JOIN teachers t ON cs.teacher_id = t.teacher_id
                                   WHERE cs.lab_id = " . $lab['lab_id'] . "
                                   AND cs.department_id = " . intval($userDepartmentId) . "
                                   ORDER BY cs.day_of_week, cs.start_time";
                $labSchedules = $pdo->query($schedulesQuery)->fetchAll();
                
                $reportData[] = [
                    'lab' => $lab,
                    'schedules' => $labSchedules,
                    'utilization' => count($labSchedules)
                ];
            }
            break;
            
        case 'teacher':
            // Teacher workload report
            $teachersQuery = "SELECT DISTINCT t.teacher_id, t.teacher_name, t.email
                             FROM teachers t
                             JOIN class_schedules cs ON t.teacher_id = cs.teacher_id
                             WHERE cs.department_id = " . intval($userDepartmentId) . "
                             ORDER BY t.teacher_name";
            $teachers = $pdo->query($teachersQuery)->fetchAll();
            
            foreach ($teachers as $teacher) {
                $schedulesQuery = "SELECT cs.*, l.lab_name
                                   FROM class_schedules cs
                                   JOIN labs l ON cs.lab_id = l.lab_id
                                   WHERE cs.teacher_id = " . $teacher['teacher_id'] . "
                                   AND cs.department_id = " . intval($userDepartmentId) . "
                                   ORDER BY cs.day_of_week, cs.start_time";
                $teacherSchedules = $pdo->query($schedulesQuery)->fetchAll();
                
                // Calculate total hours
                $totalHours = 0;
                foreach ($teacherSchedules as $schedule) {
                    $start = new DateTime($schedule['start_time']);
                    $end = new DateTime($schedule['end_time']);
                    $interval = $start->diff($end);
                    $totalHours += $interval->h + ($interval->i / 60);
                }
                
                $reportData[] = [
                    'teacher' => $teacher,
                    'schedules' => $teacherSchedules,
                    'totalHours' => round($totalHours, 2),
                    'totalClasses' => count($teacherSchedules)
                ];
            }
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - <?= htmlspecialchars($departmentInfo['department_name'] ?? 'Department') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body{
            padding-top: 20px;
        }
        .report-card {
            border-radius: 10px;
            transition: all 0.3s;
        }
        .report-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
        }
        .department-header {
            background: linear-gradient(135deg, #D19A00 0%, #C77B00 50%, #A65E2E 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .report-nav {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .report-nav .nav-link {
            color: #6a11cb;
            font-weight: 500;
            border-radius: 8px;
            margin: 0 5px;
        }
        .report-nav .nav-link.active {
            background-color: #6a11cb;
            color: white;
        }
        .schedule-card {
            border-left: 4px solid #6a11cb;
            margin-bottom: 10px;
            transition: all 0.3s;
        }
        .schedule-card:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transform: translateX(5px);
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
        .progress {
            height: 10px;
        }
        .table-container {
            max-height: 400px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <?php require_once __DIR__ . '/header.php'; ?>
    <?php require_once __DIR__ . '/sidebar.php'; ?>
    
    <div class="content">
        <div class="container-fluid px-4">
            <!-- Department Header -->
            <div class="department-header">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h1 class="mb-1">Reports</h1>
                        <p class="mb-0"><?= htmlspecialchars($departmentInfo['department_name'] ?? 'Department') ?></p>
                    </div>
                    <div class="text-end">
                        <p class="mb-0">Welcome, <?= htmlspecialchars($_SESSION['username']) ?></p>
                        <p class="mb-0">Role: <b><?= $_SESSION['role'] ?></b></p>
                    </div>
                </div>
            </div>
            
            <!-- Report Navigation -->
            <div class="report-nav">
                <ul class="nav nav-pills">
                    <li class="nav-item">
                        <a class="nav-link <?= $reportType == 'weekly' ? 'active' : '' ?>" href="?type=weekly">
                            <i class="bi bi-calendar-week me-2"></i>Weekly Schedule
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $reportType == 'lab' ? 'active' : '' ?>" href="?type=lab">
                            <i class="bi bi-building me-2"></i>Lab Utilization
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $reportType == 'teacher' ? 'active' : '' ?>" href="?type=teacher">
                            <i class="bi bi-person-workspace me-2"></i>Teacher Workload
                        </a>
                    </li>
                </ul>
            </div>
            
            <!-- Report Content -->
            <div class="row">
                <div class="col-12">
                    <!-- Weekly Schedule Report -->
                    <?php if ($reportType == 'weekly'): ?>
                        <div class="card shadow mb-4">
                            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                                <h6 class="m-0 font-weight-bold text-primary">
                                    <i class="bi bi-calendar-week me-2"></i>Weekly Schedule Report
                                </h6>
                            </div>
                            <div class="card-body">
                                <?php if (empty($reportData)): ?>
                                    <div class="text-center py-4">
                                        <i class="bi bi-calendar-x text-muted" style="font-size: 3rem;"></i>
                                        <p class="text-muted mt-2">No schedules found for this week</p>
                                    </div>
                                <?php else: ?>
                                    <div class="row">
                                        <?php foreach ($reportData as $day => $schedules): ?>
                                            <div class="col-md-6 mb-3">
                                                <div class="day-schedule">
                                                    <h6><?= $day ?></h6>
                                                    <?php foreach ($schedules as $schedule): ?>
                                                        <div class="schedule-card card">
                                                            <div class="card-body p-2">
                                                                <div class="d-flex justify-content-between">
                                                                    <div>
                                                                        <strong><?= date('h:i A', strtotime($schedule['start_time'])) ?> - <?= date('h:i A', strtotime($schedule['end_time'])) ?></strong>
                                                                        <small class="text-muted d-block"><?= htmlspecialchars($schedule['section']) ?></small>
                                                                        <small class="text-muted"><?= htmlspecialchars($schedule['teacher_name']) ?></small>
                                                                    </div>
                                                                    <div class="text-end">
                                                                        <small class="text-muted"><?= htmlspecialchars($schedule['lab_name']) ?></small>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Lab Utilization Report -->
                    <?php if ($reportType == 'lab'): ?>
                        <div class="card shadow mb-4">
                            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                                <h6 class="m-0 font-weight-bold text-primary">
                                    <i class="bi bi-building me-2"></i>Lab Utilization Report
                                </h6>
                            </div>
                            <div class="card-body">
                                <?php if (empty($reportData)): ?>
                                    <div class="text-center py-4">
                                        <i class="bi bi-building-x text-muted" style="font-size: 3rem;"></i>
                                        <p class="text-muted mt-2">No lab utilization data available</p>
                                    </div>
                                <?php else: ?>
                                    <!-- Lab Utilization Summary -->
                                    <div class="row mb-4">
                                        <?php 
                                        $totalLabs = count($reportData);
                                        $totalSchedules = array_sum(array_column($reportData, 'utilization'));
                                        $avgUtilization = $totalLabs > 0 ? round($totalSchedules / $totalLabs, 2) : 0;
                                        ?>
                                        <div class="col-xl-4 col-md-6 mb-4">
                                            <div class="card stat-card border-left-primary h-100 py-2">
                                                <div class="card-body">
                                                    <div class="row no-gutters align-items-center">
                                                        <div class="col mr-2">
                                                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                                                Total Labs</div>
                                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $totalLabs ?></div>
                                                        </div>
                                                        <div class="col-auto">
                                                            <i class="bi bi-building stat-icon text-gray-300"></i>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-xl-4 col-md-6 mb-4">
                                            <div class="card stat-card border-left-success h-100 py-2">
                                                <div class="card-body">
                                                    <div class="row no-gutters align-items-center">
                                                        <div class="col mr-2">
                                                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                                                Total Schedules</div>
                                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $totalSchedules ?></div>
                                                        </div>
                                                        <div class="col-auto">
                                                            <i class="bi bi-calendar-week stat-icon text-gray-300"></i>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-xl-4 col-md-6 mb-4">
                                            <div class="card stat-card border-left-info h-100 py-2">
                                                <div class="card-body">
                                                    <div class="row no-gutters align-items-center">
                                                        <div class="col mr-2">
                                                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                                                Avg. Utilization</div>
                                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $avgUtilization ?></div>
                                                        </div>
                                                        <div class="col-auto">
                                                            <i class="bi bi-graph-up stat-icon text-gray-300"></i>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Lab Utilization Details -->
                                    <div class="table-container">
                                        <table class="table table-bordered" width="100%" cellspacing="0">
                                            <thead>
                                                <tr>
                                                    <th>Lab Name</th>
                                                    <th>Location</th>
                                                    <th>Capacity</th>
                                                    <th>Schedules</th>
                                                    <th>Utilization</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($reportData as $labData): ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($labData['lab']['lab_name']) ?></td>
                                                        <td><?= htmlspecialchars($labData['lab']['location']) ?></td>
                                                        <td><?= $labData['lab']['capacity'] ?></td>
                                                        <td><?= $labData['utilization'] ?></td>
                                                        <td>
                                                            <div class="progress">
                                                                <div class="progress-bar bg-success" role="progressbar" 
                                                                     style="width: <?= min(100, ($labData['utilization'] / max(1, $totalSchedules)) * 100) ?>%"
                                                                     aria-valuenow="<?= $labData['utilization'] ?>" 
                                                                     aria-valuemin="0" 
                                                                     aria-valuemax="<?= $totalSchedules ?>"></div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Teacher Workload Report -->
                    <?php if ($reportType == 'teacher'): ?>
                        <div class="card shadow mb-4">
                            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                                <h6 class="m-0 font-weight-bold text-primary">
                                    <i class="bi bi-person-workspace me-2"></i>Teacher Workload Report
                                </h6>
                            </div>
                            <div class="card-body">
                                <?php if (empty($reportData)): ?>
                                    <div class="text-center py-4">
                                        <i class="bi bi-people text-muted" style="font-size: 3rem;"></i>
                                        <p class="text-muted mt-2">No teacher workload data available</p>
                                    </div>
                                <?php else: ?>
                                    <!-- Teacher Workload Summary -->
                                    <div class="row mb-4">
                                        <?php 
                                        $totalTeachers = count($reportData);
                                        $totalHours = array_sum(array_column($reportData, 'totalHours'));
                                        $avgHours = $totalTeachers > 0 ? round($totalHours / $totalTeachers, 2) : 0;
                                        $maxHours = max(array_column($reportData, 'totalHours'));
                                        $minHours = min(array_column($reportData, 'totalHours'));
                                        ?>
                                        <div class="col-xl-3 col-md-6 mb-4">
                                            <div class="card stat-card border-left-primary h-100 py-2">
                                                <div class="card-body">
                                                    <div class="row no-gutters align-items-center">
                                                        <div class="col mr-2">
                                                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                                                Total Teachers</div>
                                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $totalTeachers ?></div>
                                                        </div>
                                                        <div class="col-auto">
                                                            <i class="bi bi-people stat-icon text-gray-300"></i>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-xl-3 col-md-6 mb-4">
                                            <div class="card stat-card border-left-success h-100 py-2">
                                                <div class="card-body">
                                                    <div class="row no-gutters align-items-center">
                                                        <div class="col mr-2">
                                                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                                                Total Hours</div>
                                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $totalHours ?></div>
                                                        </div>
                                                        <div class="col-auto">
                                                            <i class="bi bi-clock stat-icon text-gray-300"></i>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-xl-3 col-md-6 mb-4">
                                            <div class="card stat-card border-left-info h-100 py-2">
                                                <div class="card-body">
                                                    <div class="row no-gutters align-items-center">
                                                        <div class="col mr-2">
                                                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                                                Avg. Hours</div>
                                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $avgHours ?></div>
                                                        </div>
                                                        <div class="col-auto">
                                                            <i class="bi bi-bar-chart stat-icon text-gray-300"></i>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-xl-3 col-md-6 mb-4">
                                            <div class="card stat-card border-left-warning h-100 py-2">
                                                <div class="card-body">
                                                    <div class="row no-gutters align-items-center">
                                                        <div class="col mr-2">
                                                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                                                Range</div>
                                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $minHours ?> - <?= $maxHours ?></div>
                                                        </div>
                                                        <div class="col-auto">
                                                            <i class="bi bi-arrow-up-down stat-icon text-gray-300"></i>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Teacher Workload Details -->
                                    <div class="table-container">
                                        <table class="table table-bordered" width="100%" cellspacing="0">
                                            <thead>
                                                <tr>
                                                    <th>Teacher Name</th>
                                                    <th>Email</th>
                                                    <th>Total Classes</th>
                                                    <th>Total Hours</th>
                                                    <th>Workload</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($reportData as $teacherData): ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($teacherData['teacher']['teacher_name']) ?></td>
                                                        <td><?= htmlspecialchars($teacherData['teacher']['email']) ?></td>
                                                        <td><?= $teacherData['totalClasses'] ?></td>
                                                        <td><?= $teacherData['totalHours'] ?></td>
                                                        <td>
                                                            <div class="progress">
                                                                <div class="progress-bar bg-<?= $teacherData['totalHours'] > $avgHours ? 'danger' : ($teacherData['totalHours'] < $avgHours ? 'success' : 'warning') ?>" 
                                                                     role="progressbar" 
                                                                     style="width: <?= min(100, ($teacherData['totalHours'] / max(1, $maxHours)) * 100) ?>%"
                                                                     aria-valuenow="<?= $teacherData['totalHours'] ?>" 
                                                                     aria-valuemin="0" 
                                                                     aria-valuemax="<?= $maxHours ?>"></div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function exportReport() {
            // Simple export functionality
            const reportType = '<?= $reportType ?>';
            const exportData = {
                type: reportType,
                department: '<?= htmlspecialchars($departmentInfo['department_name'] ?? 'Department') ?>',
                generated: new Date().toISOString()
            };
            
            const dataStr = JSON.stringify(exportData, null, 2);
            const dataBlob = new Blob([dataStr], {type: 'application/json'});
            const url = URL.createObjectURL(dataBlob);
            const link = document.createElement('a');
            link.href = url;
            link.download = 'report-' + reportType + '-' + new Date().toISOString().split('T')[0] + '.json';
            link.click();
        }
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>