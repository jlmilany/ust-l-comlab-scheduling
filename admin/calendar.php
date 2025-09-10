<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAuth();
// Set page title
$pageTitle = "Lab Calendar";
// Allow access for ADMIN, DEAN, and PROGRAM_CHAIRPERSON roles
$allowedRoles = ['ADMIN', 'DEAN', 'PROGRAM_CHAIRPERSON'];
if (!in_array($_SESSION['role'], $allowedRoles)) {
    header("Location: ../unauthorized.php");
    exit();
}
$dayMap = [
    'Monday' => 1,
    'Tuesday' => 2,
    'Wednesday' => 3,
    'Thursday' => 4,
    'Friday' => 5,
    'Saturday' => 6,
    'Sunday' => 0 // Sunday is 0 in FullCalendar's daysOfWeek
];
// Get user's department_id from session or database
$userDepartmentId = $_SESSION['department_id'] ?? null;
// If department_id is not in session, fetch it from the database
if (!$userDepartmentId && isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
    $userQuery = "SELECT department_id FROM admin_users WHERE id = " . intval($userId);
    $userResult = $pdo->query($userQuery)->fetch();
    $userDepartmentId = $userResult['department_id'] ?? null;
    
    // Store it in session for future requests
    $_SESSION['department_id'] = $userDepartmentId;
}
// Get lab IDs associated with the user's department from class schedules
$labIdsInDepartment = [];
if ($_SESSION['role'] !== 'ADMIN' && $userDepartmentId) {
    $labIdsQuery = "SELECT DISTINCT lab_id FROM class_schedules WHERE department_id = " . intval($userDepartmentId);
    $labIdsResult = $pdo->query($labIdsQuery)->fetchAll();
    $labIdsInDepartment = array_column($labIdsResult, 'lab_id');
}
// Get teacher IDs associated with the user's department from class schedules
$teacherIdsInDepartment = [];
if ($_SESSION['role'] !== 'ADMIN' && $userDepartmentId) {
    $teacherIdsQuery = "SELECT DISTINCT teacher_id FROM class_schedules WHERE department_id = " . intval($userDepartmentId);
    $teacherIdsResult = $pdo->query($teacherIdsQuery)->fetchAll();
    $teacherIdsInDepartment = array_column($teacherIdsResult, 'teacher_id');
}
// Modify class schedules query to filter by department if user is not ADMIN
$classSchedulesQuery = "SELECT cs.*, t.teacher_name, l.lab_name, d.department_name 
                       FROM class_schedules cs 
                       JOIN teachers t ON cs.teacher_id = t.teacher_id 
                       JOIN labs l ON cs.lab_id = l.lab_id 
                       JOIN departments d ON cs.department_id = d.department_id";
if ($_SESSION['role'] !== 'ADMIN' && $userDepartmentId) {
    $classSchedulesQuery .= " WHERE cs.department_id = " . intval($userDepartmentId);
}
$classSchedulesQuery .= " ORDER BY cs.day_of_week, cs.start_time";
$classSchedules = $pdo->query($classSchedulesQuery)->fetchAll();
// Modify reservations query - REMOVED DEPARTMENT FILTERING
$reservationsQuery = "SELECT lr.*, l.lab_name 
                     FROM lab_reservations lr 
                     JOIN labs l ON lr.lab_id = l.lab_id 
                     WHERE lr.status IN ('Approved', 'Pending')
                     ORDER BY lr.reservation_date, lr.start_time";
$reservations = $pdo->query($reservationsQuery)->fetchAll();
// Fetch lab schedules (open/close times for each lab and day)
$labSchedulesQuery = "SELECT ls.*, l.lab_name 
                     FROM lab_schedules ls 
                     JOIN labs l ON ls.lab_id = l.lab_id";
if ($_SESSION['role'] !== 'ADMIN' && !empty($labIdsInDepartment)) {
    $labSchedulesQuery .= " WHERE ls.lab_id IN (" . implode(',', $labIdsInDepartment) . ")";
}
$labSchedules = $pdo->query($labSchedulesQuery)->fetchAll();
$organizedLabSchedules = [];
foreach ($labSchedules as $schedule) {
    $organizedLabSchedules[$schedule['lab_id']][$schedule['day_of_week']] = [
        'open_time' => $schedule['open_time'],
        'close_time' => $schedule['close_time']
    ];
}
// Fetch all labs (for lab filter dropdown - not filtered by department)
$allLabsQuery = "SELECT lab_id, lab_name FROM labs ORDER BY lab_name";
$allLabs = $pdo->query($allLabsQuery)->fetchAll();
// Fetch labs for filtering calendar events (filtered by department)
$filteredLabsQuery = "SELECT lab_id, lab_name FROM labs";
if ($_SESSION['role'] !== 'ADMIN' && !empty($labIdsInDepartment)) {
    $filteredLabsQuery .= " WHERE lab_id IN (" . implode(',', $labIdsInDepartment) . ")";
}
$filteredLabsQuery .= " ORDER BY lab_name";
$filteredLabs = $pdo->query($filteredLabsQuery)->fetchAll();
// Fetch all departments for department filter dropdown
$allDepartmentsQuery = "SELECT department_id, department_name FROM departments ORDER BY department_name";
$allDepartments = $pdo->query($allDepartmentsQuery)->fetchAll();
// Get teachers based on class schedules in the user's department
$teacherOptionsQuery = "SELECT DISTINCT t.teacher_id, t.teacher_name 
                       FROM teachers t
                       JOIN class_schedules cs ON t.teacher_id = cs.teacher_id";
if ($_SESSION['role'] !== 'ADMIN' && $userDepartmentId) {
    $teacherOptionsQuery .= " WHERE cs.department_id = " . intval($userDepartmentId);
}
$teacherOptionsQuery .= " ORDER BY t.teacher_name";
$teacherOptions = $pdo->query($teacherOptionsQuery)->fetchAll();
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
        
        h5{
            color: #000;
            font-weight: 1;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            transition: transform 0.3s, box-shadow 0.3s;
            margin-bottom: 25px;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }
        
        .calendar-card {
            min-height: 600px;
        }
        
        .legend-card {
            height: 100%;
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
        
        .form-select, .form-control {
            border-radius: 10px;
            border: 1px solid #ddd;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        
        .form-select:focus, .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(209, 154, 0, 0.25);
        }
        
        .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .color-box {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 24px;
            height: 24px;
            border-radius: 5px;
            color: white;
            font-size: 14px;
        }
        
        /* Custom styles for closed lab indicators */
        .event-closed {
            opacity: 0.7;
            border: 2px dashed var(--danger-color) !important;
            background-image: repeating-linear-gradient(45deg, rgba(231, 76, 60, 0.3), rgba(231, 76, 60, 0.3) 10px, rgba(192, 57, 43, 0.3) 10px, rgba(192, 57, 43, 0.3) 20px) !important;
        }
        
        /* Ensure other events are visible over closed indicators */
        .fc-event {
            z-index: 10;
            border-radius: 8px;
            font-weight: 500;
            padding: 4px 8px;
            margin: 1px 0;
        }
        
        .fc-bg-event {
            z-index: 1;
        }
        
        /* Adjust event hover for better visibility */
        .fc-event-hoverable:hover {
            opacity: 0.9;
            transform: scale(1.02);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            z-index: 20 !important;
        }
        
        .fc-theme-standard .fc-scrollgrid {
            border-radius: 10px;
            overflow: hidden;
        }
        
        .fc-theme-standard td, .fc-theme-standard th {
            border-color: #e9ecef;
        }
        
        .fc-col-header-cell {
            background-color: var(--light-bg);
            font-weight: 600;
        }
        
        .fc-timegrid-slot {
            height: 30px;
        }
        
        .fc-daygrid-event {
            margin: 2px 0;
        }
        
        .fc-event-title {
            font-weight: 500;
        }
        
        .fc-day-today {
            background-color: rgba(209, 154, 0, 0.1) !important;
        }
        
        .fc-button-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .fc-button-primary:hover {
            background-color: #b08800;
            border-color: #b08800;
        }
        
        .fc-button-primary:not(:disabled):active, .fc-button-primary:not(:disabled).fc-button-active {
            background-color: #a65e2e;
            border-color: #a65e2e;
        }
        
        .modal-header {
            background-color: var(--primary-gradient);
            color: white;
            border-radius: 15px 15px 0 0;
        }
        
        .modal-title {
            font-weight: 200;
            color: black;
        }
        
        .modal-content {
            border-radius: 15px;
            border: none;
        }
        
        .modal-body {
            padding: 25px;
        }
        
        .modal-body p {
            margin-bottom: 12px;
        }
        
        .modal-body strong {
            color: #333;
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
        }
        
        /* Loading spinner */
        .spinner-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(255, 255, 255, 0.8);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        
        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid rgba(209, 154, 0, 0.3);
            border-radius: 50%;
            border-top-color: var(--primary-color);
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Statistics Modal */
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
        
        /* Tooltips */
        .tooltip {
            font-size: 0.875rem;
        }
        
        /* Print styles */
        @media print {
            body {
                background-color: white;
            }
            
            .main-content {
                margin-left: 0;
                padding: 0;
            }
            
            .card {
                box-shadow: none;
                border: 1px solid #ddd;
                page-break-inside: avoid;
            }
            
            .btn, .sidebar, .legend-card {
                display: none !important;
            }
            
            .calendar-card {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Loading Spinner -->
    <div class="spinner-container" id="loadingSpinner">
        <div class="spinner"></div>
    </div>

    <!-- Include Sidebar -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="department-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="mb-1"><i class="bi bi-calendar3 me-2"></i>Lab Availability Calendar</h1>
                    <p class="mb-0">Welcome, <?= htmlspecialchars($_SESSION['username']) ?></p>
                </div>
            </div>
        </div>
        
        <!-- Main Content Area -->
        <div class="container-fluid px-4">
            <div class="row">
                <div class="col-12">
                    <div class="row g-4">
                        <div class="col-lg-8">
                            <div class="card calendar-card">
                                <div class="card-body p-4">
                                    <div class="calendar-scroll-x">
                                        <div id="calendar"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="card legend-card">
                                <div class="card-body">
                                    <h4 class="mb-4"><i class="bi bi-funnel-fill text-warning me-2"></i> Advanced Filters</h4>
                                    <div class="mb-4">
                                        <h5 class="fw-bold mb-3">Filter by Lab:</h5>
                                        <select class="form-select form-select-sm mb-3" id="lab-filter">
                                            <option value="">All Labs</option>
                                            <?php foreach ($allLabs as $lab): ?>
                                                <option value="<?= $lab['lab_id'] ?>"><?= htmlspecialchars($lab['lab_name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <h5 class="fw-bold mb-3">Filter by Department:</h5>
                                        <select class="form-select form-select-sm mb-3" id="department-filter">
                                            <option value="">All Departments</option>
                                            <?php foreach ($allDepartments as $department): ?>
                                                <option value="<?= $department['department_id'] ?>"><?= htmlspecialchars($department['department_name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <h5 class="fw-bold mb-3">Filter by Date Range:</h5>
                                        <div class="row g-2 mb-3">
                                            <div class="col-6">
                                                <input type="date" class="form-control form-control-sm" id="date-from" placeholder="From">
                                            </div>
                                            <div class="col-6">
                                                <input type="date" class="form-control form-control-sm" id="date-to" placeholder="To">
                                            </div>
                                        </div>
                                        <button class="btn btn-primary btn-sm w-100" onclick="applyDateFilter()">Apply Date Filter</button>
                                    </div>
                                    <div class="mb-4">
                                        <h5 class="fw-bold mb-3">Event Types:</h5>
                                        <div class="d-flex flex-column gap-2">
                                            <div class="form-check">
                                                <input class="form-check-input filter-checkbox" type="checkbox" id="filter-class" checked data-type="class">
                                                <label class="form-check-label d-flex align-items-center" for="filter-class">
                                                    <span class="color-box me-2" style="background-color:#3498db;"><i class="bi bi-book"></i></span>
                                                    Regular Classes
                                                </label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input filter-checkbox" type="checkbox" id="filter-approved" checked data-type="approved">
                                                <label class="form-check-label d-flex align-items-center" for="filter-approved">
                                                    <span class="color-box me-2" style="background-color:#2ecc71;"><i class="bi bi-check-circle"></i></span>
                                                    Approved Reservations
                                                </label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input filter-checkbox" type="checkbox" id="filter-pending" checked data-type="pending">
                                                <label class="form-check-label d-flex align-items-center" for="filter-pending">
                                                    <span class="color-box me-2" style="background-color:#f39c12;"><i class="bi bi-hourglass-split"></i></span>
                                                    Pending Reservations
                                                </label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input filter-checkbox" type="checkbox" id="filter-closed" checked data-type="closed">
                                                <label class="form-check-label d-flex align-items-center" for="filter-closed">
                                                    <span class="color-box me-2" style="background:repeating-linear-gradient(45deg, #e74c3c, #e74c3c 10px, #c0392b 10px, #c0392b 20px);"><i class="bi bi-x-circle"></i></span>
                                                    Lab Closed
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-4">
                                        <h5 class="fw-bold mb-3">Quick Actions:</h5>
                                        <div class="d-grid gap-2">
                                            <button class="btn btn-outline-primary btn-sm" onclick="goToToday()" title="Go to Today">
                                                <i class="bi bi-calendar-day me-1"></i> Go to Today
                                            </button>
                                            <button class="btn btn-outline-primary btn-sm" onclick="toggleWeekends()" title="Toggle Weekends">
                                                <i class="bi bi-calendar-week me-1"></i> Toggle Weekends
                                            </button>
                                            <button class="btn btn-outline-primary btn-sm" onclick="showStatistics()" title="Show Statistics">
                                                <i class="bi bi-graph-up me-1"></i> Show Statistics
                                            </button>
                                        </div>
                                    </div>
                                    <div>
                                        <h5 class="fw-bold mb-3">Color Legend:</h5>
                                        <ul class="list-unstyled d-flex flex-column gap-2">
                                            <li class="d-flex align-items-center">
                                                <span class="color-box me-2" style="background-color:#3498db;"><i class="bi bi-book"></i></span>
                                                Regular Classes
                                            </li>
                                            <li class="d-flex align-items-center">
                                                <span class="color-box me-2" style="background-color:#2ecc71;"><i class="bi bi-check-circle"></i></span>
                                                Approved Reservations
                                            </li>
                                            <li class="d-flex align-items-center">
                                                <span class="color-box me-2" style="background-color:#f39c12;"><i class="bi bi-hourglass-split"></i></span>
                                                Pending Reservations
                                            </li>
                                            <li class="d-flex align-items-center">
                                                <span class="color-box me-2" style="background:repeating-linear-gradient(45deg, #e74c3c, #e74c3c 10px, #c0392b 10px, #c0392b 20px);"><i class="bi bi-x-circle"></i></span>
                                                Lab Closed
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Event Modal -->
    <div class="modal fade" id="eventModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Event Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="eventModalContent">
                    <!-- Event details will be inserted here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistics Modal -->
    <div class="modal fade" id="statsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Calendar Statistics</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-3 col-sm-6">
                            <div class="stats-card">
                                <div class="stats-number" id="totalClasses">0</div>
                                <div class="stats-label">Total Classes</div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="stats-card">
                                <div class="stats-number" id="totalReservations">0</div>
                                <div class="stats-label">Total Reservations</div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="stats-card">
                                <div class="stats-number" id="pendingReservations">0</div>
                                <div class="stats-label">Pending Reservations</div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="stats-card">
                                <div class="stats-number" id="approvedReservations">0</div>
                                <div class="stats-label">Approved Reservations</div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4">
                        <h6>Lab Utilization</h6>
                        <div class="progress mb-3" style="height: 25px;">
                            <div class="progress-bar bg-primary" role="progressbar" id="labUtilization" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Hide loading spinner when page is loaded
            window.addEventListener('load', function() {
                setTimeout(function() {
                    document.getElementById('loadingSpinner').style.display = 'none';
                }, 500);
            });
            
            // Store user role and department info for filtering
            const userRole = <?= json_encode($_SESSION['role']) ?>;
            const userDepartmentId = <?= json_encode($userDepartmentId) ?>;
            const labIdsInDepartment = <?= json_encode($labIdsInDepartment) ?>;
            
            // Store lab schedules data for closed events
            const labSchedules = <?= json_encode($organizedLabSchedules) ?>;
            
            const calendarEl = document.getElementById('calendar');
            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'timeGridWeek',
                timeZone: 'Asia/Manila',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                slotMinTime: '07:00:00',
                slotMaxTime: '20:00:00',
                slotDuration: '00:30:00',
                slotLabelFormat: {
                    hour: 'numeric',
                    minute: '2-digit',
                    hour12: true
                },
                dayHeaderFormat: { weekday: 'short', month: 'numeric', day: 'numeric' },
                height: "auto",
                contentHeight: "auto",
                aspectRatio: 2.2,
                nowIndicator: true,
                events: [
                    // Class schedules as recurring weekly events
                    <?php foreach ($classSchedules as $schedule): ?>
                    {
                        title: <?= json_encode($schedule['lab_name'] . ' - ' . $schedule['section']) ?>,
                        daysOfWeek: [<?= $dayMap[$schedule['day_of_week']] ?? 1 ?>],
                        startTime: '<?= $schedule['start_time'] ?>',
                        endTime: '<?= $schedule['end_time'] ?>',
                        startRecur: '2024-01-01',
                        color: '#3498db',
                        extendedProps: {
                            type: 'class',
                            lab: <?= json_encode($schedule['lab_name']) ?>,
                            labId: <?= $schedule['lab_id'] ?>,
                            teacher: <?= json_encode($schedule['teacher_name']) ?>,
                            teacherId: <?= $schedule['teacher_id'] ?>,
                            section: <?= json_encode($schedule['section']) ?>,
                            day: <?= json_encode($schedule['day_of_week']) ?>,
                            dbStartTime: '<?= $schedule['start_time'] ?>',
                            dbEndTime: '<?= $schedule['end_time'] ?>',
                            department: <?= json_encode($schedule['department_name']) ?>,
                            departmentId: <?= $schedule['department_id'] ?>
                        },
                        className: 'event-class'
                    },
                    <?php endforeach; ?>
                    // One-time reservations
                    <?php foreach ($reservations as $res): ?>
                    {
                        title: <?= json_encode($res['lab_name'] . ' - ' . $res['reserved_by']) ?>,
                        start: '<?= $res['reservation_date'] ?>T<?= $res['start_time'] ?>',
                        end: '<?= $res['reservation_date'] ?>T<?= $res['end_time'] ?>',
                        color: '<?= $res['status'] === 'Pending' ? '#f39c12' : '#2ecc71' ?>',
                        extendedProps: {
                            type: 'reservation',
                            lab: <?= json_encode($res['lab_name']) ?>,
                            labId: <?= $res['lab_id'] ?>,
                            reservedBy: <?= json_encode($res['reserved_by']) ?>,
                            purpose: <?= json_encode($res['purpose']) ?>,
                            status: <?= json_encode($res['status']) ?>,
                            dbStartTime: '<?= $res['start_time'] ?>',
                            dbEndTime: '<?= $res['end_time'] ?>',
                            dbDate: '<?= $res['reservation_date'] ?>'
                        },
                        className: 'event-<?= strtolower($res['status']) ?>'
                    },
                    <?php endforeach; ?>
                    <?php
                    $closedEvents = [];
                    foreach ($filteredLabs as $lab) {
                        foreach ($dayMap as $dayName => $dayNum) {
                            $labId = $lab['lab_id'];
                            $labName = $lab['lab_name'];
                            $schedule = $organizedLabSchedules[$labId][$dayName] ?? null;
                            if ($schedule) {
                                // Only create closed periods if there are actual gaps
                                $openTime = $schedule['open_time'];
                                $closeTime = $schedule['close_time'];
                                
                                // Before opening hours (only if lab doesn't open at midnight)
                                if ($openTime !== '00:00:00') {
                                    $closedEvents[] = [
                                        'title' => $labName . ' - Closed',
                                        'daysOfWeek' => [$dayNum],
                                        'startTime' => '00:00:00',
                                        'endTime' => $openTime,
                                        'lab' => $labName,
                                        'labId' => $labId,
                                        'reason' => 'Before opening hours',
                                        'day' => $dayName
                                    ];
                                }
                                
                                // After closing hours (only if lab doesn't close at midnight)
                                if ($closeTime !== '23:59:59' && $closeTime !== '00:00:00') {
                                    $closedEvents[] = [
                                        'title' => $labName . ' - Closed',
                                        'daysOfWeek' => [$dayNum],
                                        'startTime' => $closeTime,
                                        'endTime' => '23:59:59',
                                        'lab' => $labName,
                                        'labId' => $labId,
                                        'reason' => 'After closing hours',
                                        'day' => $dayName
                                    ];
                                }
                            } else {
                                // Lab has no schedule for this day
                                $closedEvents[] = [
                                    'title' => $labName . ' - Closed All Day',
                                    'daysOfWeek' => [$dayNum],
                                    'startTime' => '00:00:00',
                                    'endTime' => '23:59:59',
                                    'lab' => $labName,
                                    'labId' => $labId,
                                    'reason' => 'No schedule for this day',
                                    'day' => $dayName
                                ];
                            }
                        }
                    }
                    
                    // Output unique closed events with enhanced styling
                    foreach ($closedEvents as $event) {
                        echo "{
                            title: " . json_encode($event['title']) . ",
                            daysOfWeek: [" . $event['daysOfWeek'][0] . "],
                            startTime: '" . $event['startTime'] . "',
                            endTime: '" . $event['endTime'] . "',
                            startRecur: '2024-01-01',
                            color: 'rgba(231, 76, 60, 0.3)',
                            display: 'background',
                            extendedProps: {
                                type: 'closed',
                                lab: " . json_encode($event['lab']) . ",
                                labId: " . $event['labId'] . ",
                                reason: " . json_encode($event['reason']) . ",
                                day: " . json_encode($event['day']) . "
                            },
                            className: 'event-closed'
                        },\n";
                    }
                    ?>
                ],
                eventClick: function (info) {
                    const event = info.event;
                    let content = '';
                    // Format time directly from database (24-hour format)
                    const formatTime = (timeStr) => {
                        if (!timeStr) return '';
                        const [hours, minutes] = timeStr.split(':');
                        const hourNum = parseInt(hours);
                        const period = hourNum >= 12 ? 'PM' : 'AM';
                        const displayHour = hourNum % 12 === 0 ? 12 : hourNum % 12;
                        return `${displayHour}:${minutes.padStart(2, '0')} ${period}`;
                    };
                    if (event.extendedProps.type === 'class') {
                        content = `
                        <div class="mb-3 text-center">
                            <i class="bi bi-book text-primary" style="font-size:2rem;"></i>
                        </div>
                        <h5 class="fw-bold text-primary">Class Schedule</h5>
                        <p><strong>Lab:</strong> ${event.extendedProps.lab}</p>
                        <p><strong>Section:</strong> ${event.extendedProps.section}</p>
                        <p><strong>Teacher:</strong> ${event.extendedProps.teacher}</p>
                        <p><strong>Department:</strong> ${event.extendedProps.department}</p>
                        <p><strong>Department ID:</strong> ${event.extendedProps.departmentId}</p>
                        <p><strong>Time:</strong> ${formatTime(event.extendedProps.dbStartTime)} - ${formatTime(event.extendedProps.dbEndTime)}</p>
                        <p><strong>Day:</strong> ${event.extendedProps.day}</p>
                    `;
                    } else if (event.extendedProps.type === 'reservation') {
                        // Format date from database value (YYYY-MM-DD)
                        const formatDate = (dateStr) => {
                            if (!dateStr) return '';
                            const options = {
                                weekday: 'long',
                                year: 'numeric',
                                month: 'long',
                                day: 'numeric'
                            };
                            return new Date(dateStr).toLocaleDateString('en-US', options);
                        };
                        content = `
                        <div class="mb-3 text-center">
                            <i class="bi bi-calendar-check text-success" style="font-size:2rem;"></i>
                        </div>
                        <h5 class="fw-bold text-success">Lab Reservation</h5>
                        <p><strong>Lab:</strong> ${event.extendedProps.lab}</p>
                        <p><strong>Reserved By:</strong> ${event.extendedProps.reservedBy}</p>
                        <p><strong>Purpose:</strong> ${event.extendedProps.purpose}</p>
                        <p><strong>Status:</strong> <span class="badge ${event.extendedProps.status === 'Pending' ? 'bg-warning text-dark' : 'bg-success'}">${event.extendedProps.status}</span></p>
                        <p><strong>Date:</strong> ${formatDate(event.extendedProps.dbDate)}</p>
                        <p><strong>Time:</strong> ${formatTime(event.extendedProps.dbStartTime)} - ${formatTime(event.extendedProps.dbEndTime)}</p>
                    `;
                    } else if (event.extendedProps.type === 'closed') {
                        // Get the current date from the calendar view
                        const currentDate = calendar.getDate();
                        const currentDayName = currentDate.toLocaleDateString('en-US', { weekday: 'long' });
                        
                        // Check if this closed event is for the current day
                        const eventDay = event.extendedProps.day;
                        const isCurrentDay = eventDay === currentDayName;
                        
                        // Get lab schedule for this lab and day
                        const labId = event.extendedProps.labId;
                        const labSchedule = labSchedules[labId] && labSchedules[labId][eventDay];
                        
                        // Format the time from the event object
                        const startTime = formatTime(event.start.toTimeString().split(' ')[0]);
                        const endTime = formatTime(event.end.toTimeString().split(' ')[0]);
                        
                        content = `
                        <div class="mb-3 text-center">
                            <i class="bi bi-x-circle text-danger" style="font-size:2rem;"></i>
                        </div>
                        <h5 class="fw-bold text-danger">Lab Closed</h5>
                        <p><strong>Lab:</strong> ${event.extendedProps.lab}</p>
                        <p><strong>Day:</strong> ${event.extendedProps.day}</p>
                        <p><strong>Reason:</strong> ${event.extendedProps.reason}</p>
                        <p><strong>Time:</strong> ${startTime} - ${endTime}</p>
                        ${labSchedule ? `
                        <div class="mt-3 p-3 bg-light rounded">
                            <p class="mb-1"><strong>Lab Hours:</strong></p>
                            <p class="mb-0">${formatTime(labSchedule.open_time)} - ${formatTime(labSchedule.close_time)}</p>
                        </div>
                        ` : ''}
                        ${!isCurrentDay ? `
                        <div class="alert alert-info mt-3 mb-0">
                            <i class="bi bi-info-circle me-2"></i>
                            This is the regular closing schedule for ${event.extendedProps.day}s.
                        </div>
                        ` : ''}
                    `;
                    }
                    document.getElementById('eventModalContent').innerHTML = content;
                    new bootstrap.Modal(document.getElementById('eventModal')).show();
                },
                eventDidMount: function (info) {
                    info.el.classList.add('fc-event-hoverable');
                    
                    // Add tooltips to events
                    new bootstrap.Tooltip(info.el, {
                        title: info.event.title,
                        placement: 'top',
                        trigger: 'hover'
                    });
                },
                loading: function(isLoading) {
                    if (isLoading) {
                        document.getElementById('loadingSpinner').style.display = 'flex';
                    } else {
                        setTimeout(function() {
                            document.getElementById('loadingSpinner').style.display = 'none';
                        }, 300);
                    }
                }
            });
            calendar.render();
            
            function applyFilters() {
                const labFilter = document.getElementById('lab-filter').value;
                const departmentFilter = document.getElementById('department-filter').value;
                
                const events = calendar.getEvents();
                events.forEach(event => {
                    let shouldShow = true;
                    
                    // Apply lab filter
                    if (labFilter && event.extendedProps.labId) {
                        // For admin, show any selected lab
                        if (userRole === 'ADMIN') {
                            if (event.extendedProps.labId != labFilter) {
                                shouldShow = false;
                            }
                        } 
                        // For non-admin, only show labs in their department
                        else {
                            // Check if the lab is in the user's department
                            const isLabInDepartment = labIdsInDepartment.includes(event.extendedProps.labId);
                            
                            // If lab is selected and it's either not the selected lab or not in user's department
                            if (event.extendedProps.labId != labFilter || !isLabInDepartment) {
                                shouldShow = false;
                            }
                        }
                    } else if (!labFilter && event.extendedProps.labId) {
                        // If "All Labs" is selected
                        // For admin, show all labs
                        if (userRole !== 'ADMIN') {
                            // For non-admin, only show labs in their department
                            const isLabInDepartment = labIdsInDepartment.includes(event.extendedProps.labId);
                            if (!isLabInDepartment) {
                                shouldShow = false;
                            }
                        }
                    }
                    
                    // Apply department filter
                    if (departmentFilter && event.extendedProps.departmentId) {
                        if (event.extendedProps.departmentId != departmentFilter) {
                            shouldShow = false;
                        }
                    }
                    
                    // Apply event type filters
                    const eventType = getEventTypeForFilter(event);
                    const checkbox = document.getElementById(`filter-${eventType}`);
                    if (checkbox && !checkbox.checked) {
                        shouldShow = false;
                    }
                    
                    event.setProp('display', shouldShow ? (event.extendedProps.type === 'closed' ? 'background' : 'auto') : 'none');
                });
            }
            
            function getEventTypeForFilter(event) {
                if (event.extendedProps.type === 'class') return 'class';
                if (event.extendedProps.type === 'closed') return 'closed';
                if (event.extendedProps.status === 'Approved') return 'approved';
                if (event.extendedProps.status === 'Pending') return 'pending';
                return 'class';
            }
            
            // Event listeners for filters
            document.getElementById('lab-filter').addEventListener('change', applyFilters);
            document.getElementById('department-filter').addEventListener('change', applyFilters);
            
            document.querySelectorAll('.filter-checkbox').forEach(checkbox => {
                checkbox.addEventListener('change', applyFilters);
            });
            
            window.goToToday = function() {
                calendar.today();
            };
            
            window.toggleWeekends = function() {
                calendar.setOption('weekends', !calendar.getOption('weekends'));
            };
            
            window.showStatistics = function() {
                const events = calendar.getEvents();
                const stats = {
                    totalClasses: events.filter(e => e.extendedProps.type === 'class').length,
                    totalReservations: events.filter(e => e.extendedProps.type === 'reservation').length,
                    pendingReservations: events.filter(e => e.extendedProps.status === 'Pending').length,
                    approvedReservations: events.filter(e => e.extendedProps.status === 'Approved').length
                };
                
                // Calculate lab utilization (simplified calculation)
                const totalSlots = 13 * 5 * <?= count($filteredLabs) ?>; // 13 hours * 5 days * number of labs
                const utilizedSlots = stats.totalClasses + stats.approvedReservations;
                const utilization = totalSlots > 0 ? Math.round((utilizedSlots / totalSlots) * 100) : 0;
                
                // Update statistics modal
                document.getElementById('totalClasses').textContent = stats.totalClasses;
                document.getElementById('totalReservations').textContent = stats.totalReservations;
                document.getElementById('pendingReservations').textContent = stats.pendingReservations;
                document.getElementById('approvedReservations').textContent = stats.approvedReservations;
                
                const progressBar = document.getElementById('labUtilization');
                progressBar.style.width = utilization + '%';
                progressBar.setAttribute('aria-valuenow', utilization);
                progressBar.textContent = utilization + '%';
                
                new bootstrap.Modal(document.getElementById('statsModal')).show();
            };
            
            window.applyDateFilter = function() {
                const fromDate = document.getElementById('date-from').value;
                const toDate = document.getElementById('date-to').value;
                
                if (fromDate) {
                    calendar.gotoDate(fromDate);
                }
                
                if (fromDate && toDate) {
                    // Filter events by date range
                    const events = calendar.getEvents();
                    events.forEach(event => {
                        const eventDate = event.start;
                        if (eventDate) {
                            const eventDateStr = eventDate.toISOString().split('T')[0];
                            const shouldShow = eventDateStr >= fromDate && eventDateStr <= toDate;
                            if (!shouldShow) {
                                event.setProp('display', 'none');
                            } else {
                                // Only show if not filtered by other criteria
                                const eventType = getEventTypeForFilter(event);
                                const checkbox = document.getElementById(`filter-${eventType}`);
                                if (checkbox && checkbox.checked) {
                                    event.setProp('display', event.extendedProps.type === 'closed' ? 'background' : 'auto');
                                }
                            }
                        }
                    });
                } else {
                    // Reset date filter
                    applyFilters();
                }
            };
            
            // Enhance slot hover (visual feedback)
            document.addEventListener('mouseover', function (e) {
                const slot = e.target.closest('.fc-timegrid-slot');
                if (slot) {
                    slot.style.background = 'rgba(255, 215, 0, 0.05)';
                    // Tooltip logic
                    if (window.slotTooltip) {
                        window.slotTooltip.dispose();
                        window.slotTooltip = null;
                    }
                    let slotTime = slot.getAttribute('data-time');
                    if (!slotTime && slot.parentElement) {
                        slotTime = slot.parentElement.getAttribute('data-time');
                    }
                    let colIndex = -1;
                    let parentRow = slot.parentElement;
                    if (parentRow && parentRow.classList.contains('fc-timegrid-slots')) {
                        parentRow = slot;
                    }
                    if (parentRow && parentRow.children) {
                        for (let i = 0; i < parentRow.children.length; i++) {
                            if (parentRow.children[i] === slot) {
                                colIndex = i;
                                break;
                            }
                        }
                    }
                    if (slot.cellIndex !== undefined) {
                        colIndex = slot.cellIndex;
                    }
                    if (slotTime && colIndex >= 0) {
                        const dayHeaders = document.querySelectorAll('.fc-col-header-cell');
                        if (dayHeaders && dayHeaders[colIndex]) {
                            const dayName = dayHeaders[colIndex].textContent;
                            const tooltipText = `${dayName} at ${slotTime}`;
                            window.slotTooltip = new bootstrap.Tooltip(slot, {
                                title: tooltipText,
                                placement: 'top',
                                trigger: 'manual'
                            });
                            window.slotTooltip.show();
                        }
                    }
                }
            });
            
            document.addEventListener('mouseout', function (e) {
                const slot = e.target.closest('.fc-timegrid-slot');
                if (slot) {
                    slot.style.background = '';
                    if (window.slotTooltip) {
                        window.slotTooltip.dispose();
                        window.slotTooltip = null;
                    }
                }
            });
        });
    </script>
</body>
</html>