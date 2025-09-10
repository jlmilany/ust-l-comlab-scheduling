<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Lab Scheduler - Manage laboratory reservations and schedules">
    <title>Lab Scheduler - <?= htmlspecialchars($title ?? 'Home') ?></title>
    
    <!-- Favicon -->
    <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
    
    <!-- CSS -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css' rel='stylesheet' />
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <!-- Preload critical resources -->
    <link rel="preload" href="../assets/css/style.css" as="style">
    <link rel="preload" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" as="style">
    
    <style>
        /* Enhanced Calendar Styles */
        .calendar-container {
            margin: 2rem 0;
        }
        
        #calendar {
            max-width: 100%;
            margin: 0 auto;
            background: white;
            padding: 1.5rem;
            border-radius: 0.5rem;
            box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.1);
        }
        
        .fc-event {
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        .fc-event:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .fc-event.class-schedule {
            background-color: #3498db;
            border-color: #2980b9;
        }
        
        .fc-event.reservation {
            background-color: #2ecc71;
            border-color: #27ae60;
        }
        
        .fc-event.cancelled {
            background-color: #e74c3c;
            border-color: #c0392b;
            text-decoration: line-through;
            opacity: 0.7;
        }
        
        .fc-toolbar-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #2c3e50;
        }
        
        /* Header Styles */
        header {
            background: #007bff; /* Solid color instead of gradient */
            color: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 2rem;
            flex-wrap: wrap;
        }
        
        .header-content h1 {
            margin: 0;
            font-size: 1.8rem;
            font-weight: 700;
        }

        .logo {
            max-height: 50px; /* Adjust logo size */
        }
        
        nav ul {
            display: flex;
            list-style: none;
            margin: 0;
            padding: 0;
            gap: 2rem; /* Increased gap for better spacing */
        }
        
        nav a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            padding: 0.5rem 0;
            position: relative;
            transition: color 0.3s ease, border-bottom 0.3s ease;
            border-bottom: 2px solid transparent; /* Underline effect */
        }
        
        nav a:hover {
            color: #f8f9fa;
            border-bottom: 2px solid #f8f9fa; /* Underline on hover */
        }
        
        /* Responsive adjustments */
        @media (max-width: 992px) {
            .header-content {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
            }
            
            nav ul {
                flex-wrap: wrap;
                justify-content: center;
                gap: 1rem;
            }
        }
        
        @media (max-width: 576px) {
            .header-content h1 {
                font-size: 1.5rem;
            }
            
            nav ul {
                gap: 0.75rem;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container header-content">
            <img src="../assets/images/logo.png" alt="Lab Scheduler Logo" class="logo"> <!-- Logo placement -->
            <nav aria-label="Main navigation">
                <ul>
                    <li><a href="../admin/dashboard.php"><i class="fas fa-tachometer-alt mr-1"></i> Dashboard</a></li>
                    <li><a href="../admin/reservations.php"><i class="fas fa-calendar-check mr-1"></i> Reservations</a></li>
                    <li><a href="../admin/labs.php"><i class="fas fa-microscope mr-1"></i> Labs</a></li>
                    <li><a href="../admin/teachers.php"><i class="fas fa-chalkboard-teacher mr-1"></i> Teachers</a></li>
                    <li><a href="../admin/schedules.php"><i class="fas fa-calendar-alt mr-1"></i> Schedules</a></li>
                    <li><a href="calendar.php"><i class="fas fa-calendar-day mr-1"></i> Calendar</a></li>
                    <li><a href="../logout.php"><i class="fas fa-sign-out-alt mr-1"></i> Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
