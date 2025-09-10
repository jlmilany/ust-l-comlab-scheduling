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
// Get teachers based on class schedules in the user's department
$teacherOptionsQuery = "SELECT DISTINCT t.teacher_id, t.teacher_name 
                       FROM teachers t
                       JOIN class_schedules cs ON t.teacher_id = cs.teacher_id";
if ($_SESSION['role'] !== 'ADMIN' && $userDepartmentId) {
    $teacherOptionsQuery .= " WHERE cs.department_id = " . intval($userDepartmentId);
}
$teacherOptionsQuery .= " ORDER BY t.teacher_name";
$teacherOptions = $pdo->query($teacherOptionsQuery)->fetchAll();
// Include header
require_once __DIR__ . '/header.php';
?>
<style>
    .content{
       padding-top: 20px;
    }
     .department-header {
            background: linear-gradient(135deg, #D19A00 0%, #C77B00 50%, #A65E2E 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
</style>
<!-- Include Sidebar -->
<?php require_once __DIR__ . '/sidebar.php'; ?>
<!-- Main Content -->
<div class="content">
    <div class="department-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="mb-1">Lab Management Calendar</h1>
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
                                    <h5 class="fw-bold mb-3">Filter by Teacher:</h5>
                                    <select class="form-select form-select-sm mb-3" id="teacher-filter">
                                        <option value="">All Teachers</option>
                                        <?php foreach ($teacherOptions as $teacher): ?>
                                            <option value="<?= $teacher['teacher_id'] ?>"><?= htmlspecialchars($teacher['teacher_name']) ?></option>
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
                                        <button class="btn btn-outline-primary btn-sm" onclick="goToToday()">
                                            <i class="bi bi-calendar-day me-1"></i> Go to Today
                                        </button>
                                        <button class="btn btn-outline-primary btn-sm" onclick="toggleWeekends()">
                                            <i class="bi bi-calendar-week me-1"></i> Toggle Weekends
                                        </button>
                                        <button class="btn btn-outline-primary btn-sm" onclick="showStatistics()">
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
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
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
<style>
    /* Custom styles for closed lab indicators */
    .event-closed {
        opacity: 0.7;
        border: 2px dashed #c0392b !important;
        background-image: repeating-linear-gradient(45deg, rgba(231, 76, 60, 0.3), rgba(231, 76, 60, 0.3) 10px, rgba(192, 57, 43, 0.3) 10px, rgba(192, 57, 43, 0.3) 20px) !important;
    }
    
    /* Ensure other events are visible over closed indicators */
    .fc-event {
        z-index: 10;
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
</style>
<script>
    document.addEventListener('DOMContentLoaded', function () {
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
                } else if (event.extendedProps.type === 'closed') {
                     content = `
                    <div class="mb-3 text-center">
                        <i class="bi bi-x-circle text-danger" style="font-size:2rem;"></i>
                    </div>
                    <h5 class="fw-bold text-danger">Lab Closed</h5>
                    <p><strong>Lab:</strong> ${event.extendedProps.lab}</p>
                    <p><strong>Day:</strong> ${event.extendedProps.day}</p>
                    <p><strong>Reason:</strong> ${event.extendedProps.reason}</p>
                    <p><strong>Time:</strong> ${formatTime(event.startTime.toTimeString().split(' ')[0])} - ${formatTime(event.endTime.toTimeString().split(' ')[0])}</p>
                `;
                }
                document.getElementById('eventModalContent').innerHTML = content;
                new bootstrap.Modal(document.getElementById('eventModal')).show();
            },
            eventDidMount: function (info) {
                info.el.classList.add('fc-event-hoverable');
            }
        });
        calendar.render();
        
        function applyFilters() {
            const labFilter = document.getElementById('lab-filter').value;
            const teacherFilter = document.getElementById('teacher-filter').value;
            
            const events = calendar.getEvents();
            events.forEach(event => {
                let shouldShow = true;
                
                // Apply lab filter - show events for selected lab only if it's in the user's department
                if (labFilter && event.extendedProps.labId) {
                    // Check if the lab is in the user's department
                    const labIdsInDepartment = <?= json_encode($labIdsInDepartment) ?>;
                    const isLabInDepartment = labIdsInDepartment.includes(event.extendedProps.labId);
                    
                    // If lab is selected and it's either not the selected lab or not in user's department
                    if (event.extendedProps.labId != labFilter || !isLabInDepartment) {
                        shouldShow = false;
                    }
                }
                
                // Apply teacher filter
                if (teacherFilter && event.extendedProps.teacherId && event.extendedProps.teacherId != teacherFilter) {
                    shouldShow = false;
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
            return 'class';
        }
        // Event listeners for filters
        document.getElementById('lab-filter').addEventListener('change', applyFilters);
        document.getElementById('teacher-filter').addEventListener('change', applyFilters);
        
        document.querySelectorAll('.filter-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', applyFilters);
        });
        window.exportCalendar = function() {
            // Simple export functionality
            const events = calendar.getEvents().filter(e => e.getProp('display') !== 'none');
            const exportData = events.map(event => ({
                title: event.title,
                start: event.start,
                end: event.end,
                type: event.extendedProps.type,
                lab: event.extendedProps.lab
            }));
            
            const dataStr = JSON.stringify(exportData, null, 2);
            const dataBlob = new Blob([dataStr], {type: 'application/json'});
            const url = URL.createObjectURL(dataBlob);
            const link = document.createElement('a');
            link.href = url;
            link.download = 'calendar-export.json';
            link.click();
        };
        
        window.printCalendar = function() {
            window.print();
        };
        
        window.refreshCalendar = function() {
            location.reload();
        };
        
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
                totalClosed: events.filter(e => e.extendedProps.type === 'closed').length
            };
            
            alert(`Calendar Statistics:\n\nTotal Classes: ${stats.totalClasses}\nLab Closed Periods: ${stats.totalClosed}`);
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
                        if (!shouldShow && event.extendedProps.type === 'class') {
                            event.setProp('display', 'none');
                        }
                    }
                });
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
<?php
// Include footer
require_once __DIR__ . '/footer.php';
?>