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

// Get teachers in the department
$teachers = [];
if ($userDepartmentId) {
    $teachersQuery = "SELECT DISTINCT t.teacher_id, t.teacher_name, t.email, t.department
                      FROM teachers t
                      JOIN class_schedules cs ON t.teacher_id = cs.teacher_id
                      WHERE cs.department_id = " . intval($userDepartmentId) . "
                      ORDER BY t.teacher_name";
    $teachers = $pdo->query($teachersQuery)->fetchAll();
}

// Get teacher schedules for a specific teacher if requested
$teacherSchedules = [];
$selectedTeacher = null;
if (isset($_GET['teacher_id']) && !empty($_GET['teacher_id'])) {
    $teacherId = intval($_GET['teacher_id']);
    $teacherQuery = "SELECT * FROM teachers WHERE teacher_id = " . $teacherId;
    $selectedTeacher = $pdo->query($teacherQuery)->fetch();
    
    if ($selectedTeacher) {
        $schedulesQuery = "SELECT cs.*, l.lab_name, l.location
                           FROM class_schedules cs
                           JOIN labs l ON cs.lab_id = l.lab_id
                           WHERE cs.teacher_id = " . $teacherId . "
                           AND cs.department_id = " . intval($userDepartmentId) . "
                           ORDER BY cs.day_of_week, cs.start_time";
        $teacherSchedules = $pdo->query($schedulesQuery)->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teachers Management - <?= htmlspecialchars($departmentInfo['department_name'] ?? 'Department') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body{
            padding-top: 20px;
        }
        .teacher-card {
            border-radius: 10px;
            transition: all 0.3s;
            cursor: pointer;
            height: 100%;
        }
        .teacher-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
        }
        .teacher-card.active {
            border: 2px solid #6a11cb;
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
         .department-header {
            background: linear-gradient(135deg, #D19A00 0%, #C77B00 50%, #A65E2E 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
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
                        <h1 class="mb-1">Teachers Management</h1>
                        <p class="mb-0"><?= htmlspecialchars($departmentInfo['department_name'] ?? 'Department') ?></p>
                    </div>
                    <div class="text-end">
                        <p class="mb-0">Welcome, <?= htmlspecialchars($_SESSION['username']) ?></p>
                        <p class="mb-0">Role: <b><?= $_SESSION['role'] ?></b></p>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <!-- Teachers List -->
                <div class="col-lg-4 mb-4">
                    <div class="card shadow">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="bi bi-people me-2"></i>Teachers in Department
                            </h6>
                        </div>
                        <div class="card-body">
                            <?php if (empty($teachers)): ?>
                                <div class="text-center py-4">
                                    <i class="bi bi-person-x text-muted" style="font-size: 3rem;"></i>
                                    <p class="text-muted mt-2">No teachers found in your department</p>
                                </div>
                            <?php else: ?>
                                <div class="list-group">
                                    <?php foreach ($teachers as $teacher): ?>
                                        <a href="?teacher_id=<?= $teacher['teacher_id'] ?>" 
                                           class="list-group-item list-group-item-action teacher-card <?= (isset($_GET['teacher_id']) && $_GET['teacher_id'] == $teacher['teacher_id']) ? 'active' : '' ?>">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h5 class="mb-1"><?= htmlspecialchars($teacher['teacher_name']) ?></h5>
                                                <small><i class="bi bi-envelope"></i></small>
                                            </div>
                                            <p class="mb-1"><?= htmlspecialchars($teacher['email']) ?></p>
                                            <small><?= htmlspecialchars($teacher['department']) ?></small>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Teacher Details and Schedules -->
                <div class="col-lg-8">
                    <?php if ($selectedTeacher): ?>
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">
                                    <i class="bi bi-person-badge me-2"></i><?= htmlspecialchars($selectedTeacher['teacher_name']) ?>'s Schedule
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <p><strong>Email:</strong> <?= htmlspecialchars($selectedTeacher['email']) ?></p>
                                        <p><strong>Department:</strong> <?= htmlspecialchars($selectedTeacher['department']) ?></p>
                                    </div>
                                </div>
                                
                                <?php if (empty($teacherSchedules)): ?>
                                    <div class="text-center py-4">
                                        <i class="bi bi-calendar-x text-muted" style="font-size: 3rem;"></i>
                                        <p class="text-muted mt-2">No schedules found for this teacher</p>
                                    </div>
                                <?php else: ?>
                                    <div class="row">
                                        <?php 
                                        $daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
                                        $schedulesByDay = [];
                                        
                                        foreach ($daysOfWeek as $day) {
                                            $schedulesByDay[$day] = [];
                                        }
                                        
                                        foreach ($teacherSchedules as $schedule) {
                                            $schedulesByDay[$schedule['day_of_week']][] = $schedule;
                                        }
                                        
                                        foreach ($daysOfWeek as $day): ?>
                                            <div class="col-md-6 mb-3">
                                                <div class="day-schedule">
                                                    <h6><?= $day ?></h6>
                                                    <?php if (empty($schedulesByDay[$day])): ?>
                                                        <p class="text-muted small">No classes</p>
                                                    <?php else: ?>
                                                        <?php foreach ($schedulesByDay[$day] as $schedule): ?>
                                                            <div class="schedule-card card">
                                                                <div class="card-body p-2">
                                                                    <div class="d-flex justify-content-between">
                                                                        <div>
                                                                            <strong><?= date('h:i A', strtotime($schedule['start_time'])) ?> - <?= date('h:i A', strtotime($schedule['end_time'])) ?></strong>
                                                                            <small class="text-muted d-block"><?= htmlspecialchars($schedule['section']) ?></small>
                                                                        </div>
                                                                        <div class="text-end">
                                                                            <small class="text-muted"><?= htmlspecialchars($schedule['lab_name']) ?></small>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="card shadow">
                            <div class="card-body text-center py-5">
                                <i class="bi bi-person-circle text-muted" style="font-size: 4rem;"></i>
                                <h4 class="mt-3">Select a Teacher</h4>
                                <p class="text-muted">Choose a teacher from the list to view their schedule</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>