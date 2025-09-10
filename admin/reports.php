<?php
require_once '../includes/auth.php';
requireAuth();
requireRole(['ADMIN']);
// Include database configuration
require_once '../config/db.php';

// Initialize variables
$reportType = isset($_GET['type']) ? $_GET['type'] : 'overview';
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');
$departmentId = isset($_GET['department_id']) ? $_GET['department_id'] : '';
$labId = isset($_GET['lab_id']) ? $_GET['lab_id'] : '';
$teacherId = isset($_GET['teacher_id']) ? $_GET['teacher_id'] : '';
$format = isset($_GET['format']) ? $_GET['format'] : 'html';

// Get departments for filter dropdown
$departments = [];
$deptQuery = "SELECT department_id, department_name FROM departments ORDER BY department_name";
$departments = $pdo->query($deptQuery)->fetchAll();

// Get labs for filter dropdown
$labs = [];
$labQuery = "SELECT lab_id, lab_name, location FROM labs ORDER BY lab_name";
$labs = $pdo->query($labQuery)->fetchAll();

// Get teachers for filter dropdown
$teachers = [];
$teacherQuery = "SELECT teacher_id, teacher_name FROM teachers ORDER BY teacher_name";
$teachers = $pdo->query($teacherQuery)->fetchAll();

// Generate report data based on selected type
$reportData = [];
$reportTitle = '';

switch ($reportType) {
    case 'overview':
        $reportTitle = 'System Overview Report';
        
        // Get overall statistics
        $stats = [
            'totalDepartments' => 0,
            'totalTeachers' => 0,
            'totalLabs' => 0,
            'totalSchedules' => 0,
            'totalReservations' => 0,
            'activeUsers' => 0
        ];
        
        $stats['totalDepartments'] = $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
        $stats['totalTeachers'] = $pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
        $stats['totalLabs'] = $pdo->query("SELECT COUNT(*) FROM labs")->fetchColumn();
        $stats['totalSchedules'] = $pdo->query("SELECT COUNT(*) FROM class_schedules")->fetchColumn();
        $stats['totalReservations'] = $pdo->query("SELECT COUNT(*) FROM lab_reservations")->fetchColumn();
        $stats['activeUsers'] = $pdo->query("SELECT COUNT(*) FROM admin_users WHERE is_active = 1")->fetchColumn();
        
        $reportData['stats'] = $stats;
        
        // Get department statistics - FIXED QUERY
        $deptStatsQuery = "SELECT d.department_name, 
                           COUNT(DISTINCT cs.teacher_id) as teacher_count,
                           COUNT(DISTINCT cs.id) as schedule_count
                           FROM departments d
                           LEFT JOIN class_schedules cs ON d.department_id = cs.department_id
                           GROUP BY d.department_id, d.department_name
                           ORDER BY schedule_count DESC";
        $reportData['departmentStats'] = $pdo->query($deptStatsQuery)->fetchAll();
        
        // Get lab utilization
        $labUtilizationQuery = "SELECT l.lab_name, l.location, l.capacity,
                               COUNT(DISTINCT cs.id) as schedule_count,
                               COUNT(DISTINCT lr.id) as reservation_count
                               FROM labs l
                               LEFT JOIN class_schedules cs ON l.lab_id = cs.lab_id
                               LEFT JOIN lab_reservations lr ON l.lab_id = lr.lab_id
                               GROUP BY l.lab_id, l.lab_name, l.location, l.capacity
                               ORDER BY schedule_count DESC";
        $reportData['labUtilization'] = $pdo->query($labUtilizationQuery)->fetchAll();
        break;
        
    case 'schedules':
        $reportTitle = 'Schedule Report';
        
        // Build query based on filters
        $query = "SELECT cs.*, t.teacher_name, l.lab_name, l.location, d.department_name 
                  FROM class_schedules cs 
                  JOIN teachers t ON cs.teacher_id = t.teacher_id 
                  JOIN labs l ON cs.lab_id = l.lab_id
                  JOIN departments d ON cs.department_id = d.department_id
                  WHERE 1=1";
        
        $params = [];
        
        if (!empty($startDate) && !empty($endDate)) {
            $query .= " AND cs.schedule_date BETWEEN :start_date AND :end_date";
            $params[':start_date'] = $startDate;
            $params[':end_date'] = $endDate;
        }
        
        if (!empty($departmentId)) {
            $query .= " AND cs.department_id = :department_id";
            $params[':department_id'] = $departmentId;
        }
        
        if (!empty($labId)) {
            $query .= " AND cs.lab_id = :lab_id";
            $params[':lab_id'] = $labId;
        }
        
        if (!empty($teacherId)) {
            $query .= " AND cs.teacher_id = :teacher_id";
            $params[':teacher_id'] = $teacherId;
        }
        
        $query .= " ORDER BY cs.schedule_date, cs.start_time";
        
        $stmt = $pdo->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $reportData['schedules'] = $stmt->fetchAll();
        break;
        
    case 'utilization':
        $reportTitle = 'Lab Utilization Report';
        
        // Get lab utilization data
        $query = "SELECT l.lab_id, l.lab_name, l.location, l.capacity,
                  COUNT(DISTINCT cs.id) as schedule_count,
                  SUM(TIME_TO_SEC(cs.end_time) - TIME_TO_SEC(cs.start_time)) as total_hours
                  FROM labs l
                  LEFT JOIN class_schedules cs ON l.lab_id = cs.lab_id";
        
        $params = [];
        
        if (!empty($startDate) && !empty($endDate)) {
            $query .= " AND (cs.schedule_date BETWEEN :start_date AND :end_date OR cs.schedule_date IS NULL)";
            $params[':start_date'] = $startDate;
            $params[':end_date'] = $endDate;
        }
        
        if (!empty($departmentId)) {
            $query .= " AND (cs.department_id = :department_id OR cs.department_id IS NULL)";
            $params[':department_id'] = $departmentId;
        }
        
        $query .= " GROUP BY l.lab_id, l.lab_name, l.location, l.capacity
                   ORDER BY schedule_count DESC";
        
        $stmt = $pdo->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $reportData['labs'] = $stmt->fetchAll();
        break;
        
    case 'reservations':
        $reportTitle = 'Reservation Report';
        
        // Build query based on filters
        $query = "SELECT lr.*, l.lab_name, l.location, u.username as reserved_by
                  FROM lab_reservations lr
                  JOIN labs l ON lr.lab_id = l.lab_id
                  JOIN admin_users u ON lr.user_id = u.id
                  WHERE 1=1";
        
        $params = [];
        
        if (!empty($startDate) && !empty($endDate)) {
            $query .= " AND lr.reservation_date BETWEEN :start_date AND :end_date";
            $params[':start_date'] = $startDate;
            $params[':end_date'] = $endDate;
        }
        
        if (!empty($labId)) {
            $query .= " AND lr.lab_id = :lab_id";
            $params[':lab_id'] = $labId;
        }
        
        if (isset($_GET['status']) && !empty($_GET['status'])) {
            $query .= " AND lr.status = :status";
            $params[':status'] = $_GET['status'];
        }
        
        $query .= " ORDER BY lr.reservation_date, lr.start_time";
        
        $stmt = $pdo->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $reportData['reservations'] = $stmt->fetchAll();
        break;
        
    case 'departments':
        $reportTitle = 'Department Report';
        
        // Get department data - FIXED QUERY
        $query = "SELECT d.*, 
                  COUNT(DISTINCT cs.teacher_id) as teacher_count,
                  COUNT(DISTINCT cs.id) as schedule_count
                  FROM departments d
                  LEFT JOIN class_schedules cs ON d.department_id = cs.department_id";
        
        $params = [];
        
        if (!empty($startDate) && !empty($endDate)) {
            $query .= " AND (cs.schedule_date BETWEEN :start_date AND :end_date OR cs.schedule_date IS NULL)";
            $params[':start_date'] = $startDate;
            $params[':end_date'] = $endDate;
        }
        
        $query .= " GROUP BY d.department_id, d.department_name
                   ORDER BY schedule_count DESC";
        
        $stmt = $pdo->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $reportData['departments'] = $stmt->fetchAll();
        break;
}

// Handle export to CSV
if ($format === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $reportTitle . ' - ' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    switch ($reportType) {
        case 'overview':
            fputcsv($output, ['System Overview Report']);
            fputcsv($output, []);
            fputcsv($output, ['Metric', 'Count']);
            fputcsv($output, ['Total Departments', $reportData['stats']['totalDepartments']]);
            fputcsv($output, ['Total Teachers', $reportData['stats']['totalTeachers']]);
            fputcsv($output, ['Total Labs', $reportData['stats']['totalLabs']]);
            fputcsv($output, ['Total Schedules', $reportData['stats']['totalSchedules']]);
            fputcsv($output, ['Total Reservations', $reportData['stats']['totalReservations']]);
            fputcsv($output, ['Active Users', $reportData['stats']['activeUsers']]);
            fputcsv($output, []);
            fputcsv($output, ['Department Statistics']);
            fputcsv($output, ['Department', 'Teachers', 'Schedules']);
            foreach ($reportData['departmentStats'] as $dept) {
                fputcsv($output, [$dept['department_name'], $dept['teacher_count'], $dept['schedule_count']]);
            }
            fputcsv($output, []);
            fputcsv($output, ['Lab Utilization']);
            fputcsv($output, ['Lab', 'Location', 'Capacity', 'Schedules', 'Reservations']);
            foreach ($reportData['labUtilization'] as $lab) {
                fputcsv($output, [$lab['lab_name'], $lab['location'], $lab['capacity'], $lab['schedule_count'], $lab['reservation_count']]);
            }
            break;
            
        case 'schedules':
            fputcsv($output, [$reportTitle]);
            fputcsv($output, []);
            fputcsv($output, ['Date', 'Day', 'Start Time', 'End Time', 'Section', 'Teacher', 'Lab', 'Location', 'Department']);
            foreach ($reportData['schedules'] as $schedule) {
                fputcsv($output, [
                    $schedule['schedule_date'],
                    $schedule['day_of_week'],
                    $schedule['start_time'],
                    $schedule['end_time'],
                    $schedule['section'],
                    $schedule['teacher_name'],
                    $schedule['lab_name'],
                    $schedule['location'],
                    $schedule['department_name']
                ]);
            }
            break;
            
        case 'utilization':
            fputcsv($output, [$reportTitle]);
            fputcsv($output, []);
            fputcsv($output, ['Lab', 'Location', 'Capacity', 'Schedule Count', 'Total Hours']);
            foreach ($reportData['labs'] as $lab) {
                $totalHours = round($lab['total_hours'] / 3600, 2);
                fputcsv($output, [
                    $lab['lab_name'],
                    $lab['location'],
                    $lab['capacity'],
                    $lab['schedule_count'],
                    $totalHours
                ]);
            }
            break;
            
        case 'reservations':
            fputcsv($output, [$reportTitle]);
            fputcsv($output, []);
            fputcsv($output, ['Date', 'Start Time', 'End Time', 'Lab', 'Location', 'Reserved By', 'Status', 'Purpose']);
            foreach ($reportData['reservations'] as $reservation) {
                fputcsv($output, [
                    $reservation['reservation_date'],
                    $reservation['start_time'],
                    $reservation['end_time'],
                    $reservation['lab_name'],
                    $reservation['location'],
                    $reservation['reserved_by'],
                    $reservation['status'],
                    $reservation['purpose']
                ]);
            }
            break;
            
        case 'departments':
            fputcsv($output, [$reportTitle]);
            fputcsv($output, []);
            fputcsv($output, ['Department', 'Teachers', 'Schedules']);
            foreach ($reportData['departments'] as $dept) {
                fputcsv($output, [
                    $dept['department_name'],
                    $dept['teacher_count'],
                    $dept['schedule_count']
                ]);
            }
            break;
    }
    
    fclose($output);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Laboratory Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .main-content {
            margin-left: 260px;
            padding: 20px;
            transition: all 0.3s;
        }
        
        .admin-header {
            background: linear-gradient(135deg, #1a237e 0%, #3949ab 50%, #5c6bc0 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .report-card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
            margin-bottom: 20px;
        }
        
        .report-card:hover {
            transform: translateY(-5px);
        }
        
        .filter-section {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .report-type-card {
            border-radius: 10px;
            transition: all 0.3s;
            cursor: pointer;
            height: 100%;
            border: 2px solid transparent;
        }
        
        .report-type-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        }
        
        .report-type-card.active {
            border-color: #3949ab;
            background-color: #e8eaf6;
        }
        
        .stats-card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
            height: 100%;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.8;
        }
        
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
        }
        
        .btn-export {
            position: absolute;
            top: 20px;
            right: 20px;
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
                        <h1 class="mb-1">Reports</h1>
                        <p class="mb-0">Generate and view system reports</p>
                    </div>
                    <div class="text-end">
                        <p class="mb-0">Role: <b><?= $_SESSION['role'] ?></b></p>
                        <p class="mb-0">Reports & Analytics</p>
                    </div>
                </div>
            </div>
            
            <!-- Report Type Selection -->
            <div class="row mb-4">
                <div class="col-12">
                    <h5 class="mb-3">Select Report Type</h5>
                    <div class="row g-3">
                        <div class="col-md-3 col-sm-6">
                            <div class="report-type-card card <?= $reportType === 'overview' ? 'active' : '' ?>" 
                                 onclick="window.location.href='reports.php?type=overview'">
                                <div class="card-body text-center">
                                    <i class="bi bi-speedometer2" style="font-size: 2rem; color: #3949ab;"></i>
                                    <h6 class="mt-2">System Overview</h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="report-type-card card <?= $reportType === 'schedules' ? 'active' : '' ?>" 
                                 onclick="window.location.href='reports.php?type=schedules'">
                                <div class="card-body text-center">
                                    <i class="bi bi-calendar-week" style="font-size: 2rem; color: #3949ab;"></i>
                                    <h6 class="mt-2">Schedule Report</h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="report-type-card card <?= $reportType === 'utilization' ? 'active' : '' ?>" 
                                 onclick="window.location.href='reports.php?type=utilization'">
                                <div class="card-body text-center">
                                    <i class="bi bi-pie-chart" style="font-size: 2rem; color: #3949ab;"></i>
                                    <h6 class="mt-2">Lab Utilization</h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="report-type-card card <?= $reportType === 'reservations' ? 'active' : '' ?>" 
                                 onclick="window.location.href='reports.php?type=reservations'">
                                <div class="card-body text-center">
                                    <i class="bi bi-bookmark-check" style="font-size: 2rem; color: #3949ab;"></i>
                                    <h6 class="mt-2">Reservation Report</h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="report-type-card card <?= $reportType === 'departments' ? 'active' : '' ?>" 
                                 onclick="window.location.href='reports.php?type=departments'">
                                <div class="card-body text-center">
                                    <i class="bi bi-building" style="font-size: 2rem; color: #3949ab;"></i>
                                    <h6 class="mt-2">Department Report</h6>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Report Filters -->
            <div class="filter-section">
                <h5 class="mb-3">Report Filters</h5>
                <form method="get" action="reports.php">
                    <input type="hidden" name="type" value="<?= $reportType ?>">
                    
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="start_date" class="form-label">Start Date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" value="<?= $startDate ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="end_date" class="form-label">End Date</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" value="<?= $endDate ?>">
                        </div>
                        
                        <?php if ($reportType === 'schedules' || $reportType === 'utilization'): ?>
                            <div class="col-md-3">
                                <label for="department_id" class="form-label">Department</label>
                                <select class="form-select" id="department_id" name="department_id">
                                    <option value="">All Departments</option>
                                    <?php foreach ($departments as $department): ?>
                                        <option value="<?= $department['department_id'] ?>" 
                                                <?= $departmentId == $department['department_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($department['department_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($reportType === 'schedules'): ?>
                            <div class="col-md-3">
                                <label for="teacher_id" class="form-label">Teacher</label>
                                <select class="form-select" id="teacher_id" name="teacher_id">
                                    <option value="">All Teachers</option>
                                    <?php foreach ($teachers as $teacher): ?>
                                        <option value="<?= $teacher['teacher_id'] ?>" 
                                                <?= $teacherId == $teacher['teacher_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($teacher['teacher_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($reportType === 'schedules' || $reportType === 'utilization' || $reportType === 'reservations'): ?>
                            <div class="col-md-3">
                                <label for="lab_id" class="form-label">Laboratory</label>
                                <select class="form-select" id="lab_id" name="lab_id">
                                    <option value="">All Labs</option>
                                    <?php foreach ($labs as $lab): ?>
                                        <option value="<?= $lab['lab_id'] ?>" 
                                                <?= $labId == $lab['lab_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($lab['lab_name']) ?> (<?= htmlspecialchars($lab['location']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($reportType === 'reservations'): ?>
                            <div class="col-md-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Statuses</option>
                                    <option value="Pending" <?= isset($_GET['status']) && $_GET['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="Approved" <?= isset($_GET['status']) && $_GET['status'] === 'Approved' ? 'selected' : '' ?>>Approved</option>
                                    <option value="Rejected" <?= isset($_GET['status']) && $_GET['status'] === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                                </select>
                            </div>
                        <?php endif; ?>
                        
                        <div class="col-12 d-flex justify-content-between align-items-end">
                            <div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-funnel me-1"></i> Apply Filters
                                </button>
                                <a href="reports.php?type=<?= $reportType ?>" class="btn btn-secondary">
                                    <i class="bi bi-arrow-clockwise me-1"></i> Reset
                                </a>
                            </div>
                            <div>
                                <a href="reports.php?type=<?= $reportType ?>&format=csv&<?= http_build_query($_GET) ?>" 
                                   class="btn btn-success">
                                    <i class="bi bi-download me-1"></i> Export to CSV
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Report Results -->
            <div class="report-card card">
                <div class="card-header py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0"><?= $reportTitle ?></h5>
                            <small class="text-muted">
                                <?php if (!empty($startDate) && !empty($endDate)): ?>
                                    <?= date('F j, Y', strtotime($startDate)) ?> - <?= date('F j, Y', strtotime($endDate)) ?>
                                <?php else: ?>
                                    All time
                                <?php endif; ?>
                            </small>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($reportType === 'overview'): ?>
                        <!-- System Overview Report -->
                        <div class="row mb-4">
                            <div class="col-xl-2 col-md-4 mb-4">
                                <div class="stats-card card border-left-primary h-100 py-2">
                                    <div class="card-body">
                                        <div class="row no-gutters align-items-center">
                                            <div class="col mr-2">
                                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                                    Departments</div>
                                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $reportData['stats']['totalDepartments'] ?>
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
                                <div class="stats-card card border-left-success h-100 py-2">
                                    <div class="card-body">
                                        <div class="row no-gutters align-items-center">
                                            <div class="col mr-2">
                                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                                    Teachers</div>
                                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $reportData['stats']['totalTeachers'] ?></div>
                                            </div>
                                            <div class="col-auto">
                                                <i class="bi bi-person-workspace stat-icon text-gray-300"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-2 col-md-4 mb-4">
                                <div class="stats-card card border-left-info h-100 py-2">
                                    <div class="card-body">
                                        <div class="row no-gutters align-items-center">
                                            <div class="col mr-2">
                                                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                                    Labs</div>
                                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $reportData['stats']['totalLabs'] ?></div>
                                            </div>
                                            <div class="col-auto">
                                                <i class="bi bi-laptop stat-icon text-gray-300"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-2 col-md-4 mb-4">
                                <div class="stats-card card border-left-warning h-100 py-2">
                                    <div class="card-body">
                                        <div class="row no-gutters align-items-center">
                                            <div class="col mr-2">
                                                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                                    Schedules</div>
                                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $reportData['stats']['totalSchedules'] ?>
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
                                <div class="stats-card card border-left-danger h-100 py-2">
                                    <div class="card-body">
                                        <div class="row no-gutters align-items-center">
                                            <div class="col mr-2">
                                                <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                                    Reservations</div>
                                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $reportData['stats']['totalReservations'] ?>
                                                </div>
                                            </div>
                                            <div class="col-auto">
                                                <i class="bi bi-bookmark-check stat-icon text-gray-300"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-2 col-md-4 mb-4">
                                <div class="stats-card card border-left-secondary h-100 py-2">
                                    <div class="card-body">
                                        <div class="row no-gutters align-items-center">
                                            <div class="col mr-2">
                                                <div class="text-xs font-weight-bold text-secondary text-uppercase mb-1">
                                                    Active Users</div>
                                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $reportData['stats']['activeUsers'] ?>
                                                </div>
                                            </div>
                                            <div class="col-auto">
                                                <i class="bi bi-people-fill stat-icon text-gray-300"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-lg-6">
                                <h6 class="mb-3">Department Statistics</h6>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Department</th>
                                                <th>Teachers</th>
                                                <th>Schedules</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($reportData['departmentStats'] as $dept): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($dept['department_name']) ?></td>
                                                    <td><?= $dept['teacher_count'] ?></td>
                                                    <td><?= $dept['schedule_count'] ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            
                            <div class="col-lg-6">
                                <h6 class="mb-3">Lab Utilization</h6>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Lab</th>
                                                <th>Location</th>
                                                <th>Capacity</th>
                                                <th>Schedules</th>
                                                <th>Reservations</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($reportData['labUtilization'] as $lab): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($lab['lab_name']) ?></td>
                                                    <td><?= htmlspecialchars($lab['location']) ?></td>
                                                    <td><?= $lab['capacity'] ?></td>
                                                    <td><?= $lab['schedule_count'] ?></td>
                                                    <td><?= $lab['reservation_count'] ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                    <?php elseif ($reportType === 'schedules'): ?>
                        <!-- Schedule Report -->
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Day</th>
                                        <th>Time</th>
                                        <th>Section</th>
                                        <th>Teacher</th>
                                        <th>Lab</th>
                                        <th>Department</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($reportData['schedules'])): ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-3">No schedules found with the selected filters</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($reportData['schedules'] as $schedule): ?>
                                            <tr>
                                                <td><?= date('M j, Y', strtotime($schedule['schedule_date'])) ?></td>
                                                <td><?= $schedule['day_of_week'] ?></td>
                                                <td><?= date('h:i A', strtotime($schedule['start_time'])) ?> - 
                                                    <?= date('h:i A', strtotime($schedule['end_time'])) ?></td>
                                                <td><?= htmlspecialchars($schedule['section']) ?></td>
                                                <td><?= htmlspecialchars($schedule['teacher_name']) ?></td>
                                                <td><?= htmlspecialchars($schedule['lab_name']) ?></td>
                                                <td><?= htmlspecialchars($schedule['department_name']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                    <?php elseif ($reportType === 'utilization'): ?>
                        <!-- Lab Utilization Report -->
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Lab</th>
                                        <th>Location</th>
                                        <th>Capacity</th>
                                        <th>Schedule Count</th>
                                        <th>Total Hours</th>
                                        <th>Utilization %</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($reportData['labs'])): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-3">No lab utilization data found with the selected filters</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($reportData['labs'] as $lab): ?>
                                            <?php 
                                                $totalHours = round($lab['total_hours'] / 3600, 2);
                                                $maxPossibleHours = 40; // Assuming 8 hours/day for 5 days
                                                $utilization = $maxPossibleHours > 0 ? round(($totalHours / $maxPossibleHours) * 100, 1) : 0;
                                            ?>
                                            <tr>
                                                <td><?= htmlspecialchars($lab['lab_name']) ?></td>
                                                <td><?= htmlspecialchars($lab['location']) ?></td>
                                                <td><?= $lab['capacity'] ?></td>
                                                <td><?= $lab['schedule_count'] ?></td>
                                                <td><?= $totalHours ?></td>
                                                <td>
                                                    <div class="progress" style="height: 20px;">
                                                        <div class="progress-bar <?= $utilization > 80 ? 'bg-danger' : ($utilization > 50 ? 'bg-warning' : 'bg-success') ?>" 
                                                             role="progressbar" 
                                                             style="width: <?= $utilization ?>%" 
                                                             aria-valuenow="<?= $utilization ?>" 
                                                             aria-valuemin="0" 
                                                             aria-valuemax="100">
                                                            <?= $utilization ?>%
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                    <?php elseif ($reportType === 'reservations'): ?>
                        <!-- Reservation Report -->
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Lab</th>
                                        <th>Reserved By</th>
                                        <th>Status</th>
                                        <th>Purpose</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($reportData['reservations'])): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-3">No reservations found with the selected filters</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($reportData['reservations'] as $reservation): ?>
                                            <tr>
                                                <td><?= date('M j, Y', strtotime($reservation['reservation_date'])) ?></td>
                                                <td><?= date('h:i A', strtotime($reservation['start_time'])) ?> - 
                                                    <?= date('h:i A', strtotime($reservation['end_time'])) ?></td>
                                                <td><?= htmlspecialchars($reservation['lab_name']) ?></td>
                                                <td><?= htmlspecialchars($reservation['reserved_by']) ?></td>
                                                <td>
                                                    <span class="badge <?= 
                                                        $reservation['status'] === 'Approved' ? 'bg-success' : 
                                                        ($reservation['status'] === 'Pending' ? 'bg-warning' : 'bg-danger') ?>">
                                                        <?= $reservation['status'] ?>
                                                    </span>
                                                </td>
                                                <td><?= htmlspecialchars($reservation['purpose']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                    <?php elseif ($reportType === 'departments'): ?>
                        <!-- Department Report -->
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Department</th>
                                        <th>Teachers</th>
                                        <th>Schedules</th>
                                        <th>Avg. Schedules per Teacher</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($reportData['departments'])): ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-3">No department data found with the selected filters</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($reportData['departments'] as $dept): ?>
                                            <?php 
                                                $avgSchedules = $dept['teacher_count'] > 0 ? 
                                                    round($dept['schedule_count'] / $dept['teacher_count'], 1) : 0;
                                            ?>
                                            <tr>
                                                <td><?= htmlspecialchars($dept['department_name']) ?></td>
                                                <td><?= $dept['teacher_count'] ?></td>
                                                <td><?= $dept['schedule_count'] ?></td>
                                                <td><?= $avgSchedules ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set default date range to current month if not set
        document.addEventListener('DOMContentLoaded', function() {
            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');
            
            if (!startDateInput.value && !endDateInput.value) {
                const today = new Date();
                const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
                const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
                
                startDateInput.value = firstDay.toISOString().split('T')[0];
                endDateInput.value = lastDay.toISOString().split('T')[0];
            }
        });
    </script>
</body>
</html>