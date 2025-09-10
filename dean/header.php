<?php
$pageTitle = $pageTitle ?? 'Lab Scheduler';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title><?= $pageTitle ?> - Lab Scheduler</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
  <style>
    :root {
      --sidebar-width: 280px;
      --primary-black: #1a1a1a;
      --secondary-black: #2d2d2d;
      --accent-yellow: #FFD700;
      --light-yellow: #FFED4E;
      --text-light: #e0e0e0;
      --text-muted: #a0a0a0;
      --bg-light: #f5f5f5;
      --card-bg: #ffffff;
      --border-color: #eaeaea;
      --shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
      --shadow-hover: 0 8px 30px rgba(0, 0, 0, 0.12);
    }
    
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    
    body {
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
      background-color: var(--bg-light);
      color: var(--primary-black);
      line-height: 1.6;
    }
    
    .sidebar {
      height: 100vh;
      width: var(--sidebar-width);
      position: fixed;
      top: 0;
      left: 0;
      background-color: var(--primary-black);
      display: flex;
      flex-direction: column;
      z-index: 1000;
      box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
    }
    
    .logo-container {
      padding: 2rem 1.5rem;
      text-align: center;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .logo {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--accent-yellow);
      margin-bottom: 0.25rem;
    }
    
    .logo-subtitle {
      font-size: 0.875rem;
      color: var(--text-muted);
      font-weight: 500;
    }
    
    .user-profile {
      display: flex;
      align-items: center;
      padding: 1.5rem;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .user-avatar {
      width: 50px;
      height: 50px;
      border-radius: 50%;
      background-color: var(--accent-yellow);
      color: var(--primary-black);
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
      font-size: 1.25rem;
      margin-right: 1rem;
      flex-shrink: 0;
    }
    
    .user-info {
      overflow: hidden;
    }
    
    .user-name {
      font-weight: 600;
      color: var(--text-light);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    
    .user-role {
      font-size: 0.875rem;
      color: var(--text-muted);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    
    .sidebar-nav {
      flex-grow: 1;
      padding: 1rem 0;
      overflow-y: auto;
    }
    
    .sidebar-nav a {
      display: flex;
      align-items: center;
      padding: 0.875rem 1.5rem;
      color: var(--text-light);
      text-decoration: none;
      transition: all 0.2s ease;
      position: relative;
      overflow: hidden;
    }
    
    .sidebar-nav a::before {
      content: '';
      position: absolute;
      left: 0;
      top: 0;
      height: 100%;
      width: 3px;
      background-color: var(--accent-yellow);
      transform: translateX(-100%);
      transition: transform 0.2s ease;
    }
    
    .sidebar-nav a:hover {
      background-color: rgba(255, 215, 0, 0.1);
    }
    
    .sidebar-nav a.active {
      background-color: rgba(255, 215, 0, 0.15);
      color: var(--accent-yellow);
    }
    
    .sidebar-nav a.active::before {
      transform: translateX(0);
    }
    
    .sidebar-nav i {
      font-size: 1.25rem;
      margin-right: 0.75rem;
      width: 24px;
      text-align: center;
    }
    
    .sidebar-nav span {
      font-weight: 500;
    }
    
    .sidebar-footer {
      padding: 1.5rem;
      border-top: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .logout-btn {
      display: flex;
      align-items: center;
      padding: 0.75rem 1rem;
      color: var(--text-light);
      background-color: rgba(255, 255, 255, 0.05);
      border-radius: 6px;
      text-decoration: none;
      transition: all 0.2s ease;
    }
    
    .logout-btn:hover {
      background-color: rgba(255, 215, 0, 0.1);
      color: var(--accent-yellow);
    }
    
    .logout-btn i {
      margin-right: 0.75rem;
    }
    
    .content {
      margin-left: var(--sidebar-width);
      min-height: 100vh;
      transition: all 0.3s;
    }
    
    .header {
      background-color: var(--card-bg);
      padding: 1.5rem 2rem;
      box-shadow: var(--shadow);
      margin-bottom: 2rem;
      border-radius: 0;
    }
    
    .header-content {
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    
    .page-title {
      font-size: 1.75rem;
      font-weight: 700;
      color: var(--primary-black);
      margin: 0;
    }
    
    .header-actions {
      display: flex;
      align-items: center;
      gap: 1rem;
    }
    
    .btn-primary {
      background-color: var(--primary-black);
      border-color: var(--primary-black);
      color: var(--accent-yellow);
      font-weight: 500;
      padding: 0.5rem 1.25rem;
      border-radius: 6px;
      transition: all 0.2s ease;
    }
    
    .btn-primary:hover {
      background-color: var(--secondary-black);
      border-color: var(--secondary-black);
      color: var(--light-yellow);
    }
    
    .btn-outline-primary {
      color: var(--primary-black);
      border-color: var(--primary-black);
      font-weight: 500;
      padding: 0.5rem 1.25rem;
      border-radius: 6px;
      transition: all 0.2s ease;
    }
    
    .btn-outline-primary:hover {
      background-color: var(--primary-black);
      color: var(--accent-yellow);
    }
    
    .btn-success {
      background-color: var(--accent-yellow);
      border-color: var(--accent-yellow);
      color: var(--primary-black);
      font-weight: 500;
      padding: 0.5rem 1.25rem;
      border-radius: 6px;
      transition: all 0.2s ease;
    }
    
    .btn-success:hover {
      background-color: var(--light-yellow);
      border-color: var(--light-yellow);
    }
    
    .btn-info {
      background-color: var(--primary-black);
      border-color: var(--primary-black);
      color: var(--accent-yellow);
      font-weight: 500;
      padding: 0.5rem 1.25rem;
      border-radius: 6px;
      transition: all 0.2s ease;
    }
    
    .btn-info:hover {
      background-color: var(--secondary-black);
      border-color: var(--secondary-black);
    }
    
    .btn-warning {
      background-color: var(--primary-black);
      border-color: var(--primary-black);
      color: var(--accent-yellow);
      font-weight: 500;
      padding: 0.5rem 1.25rem;
      border-radius: 6px;
      transition: all 0.2s ease;
    }
    
    .btn-warning:hover {
      background-color: var(--secondary-black);
      border-color: var(--secondary-black);
    }
    
    .btn-sm {
      padding: 0.375rem 0.875rem;
      font-size: 0.875rem;
    }
    
    .card {
      border: none;
      border-radius: 12px;
      background-color: var(--card-bg);
      box-shadow: var(--shadow);
      transition: all 0.3s ease;
      margin-bottom: 1.5rem;
    }
    
    .card:hover {
      box-shadow: var(--shadow-hover);
    }
    
    .card-header {
      background-color: transparent;
      border-bottom: 1px solid var(--border-color);
      padding: 1.25rem 1.5rem;
    }
    
    .card-body {
      padding: 1.5rem;
    }
    
    .form-select, .form-control {
      border-radius: 6px;
      border: 1px solid var(--border-color);
      padding: 0.625rem 0.875rem;
      font-weight: 500;
      transition: all 0.2s ease;
    }
    
    .form-select:focus, .form-control:focus {
      border-color: var(--accent-yellow);
      box-shadow: 0 0 0 0.25rem rgba(255, 215, 0, 0.25);
    }
    
    .form-check-input:checked {
      background-color: var(--accent-yellow);
      border-color: var(--accent-yellow);
    }
    
    .form-check-input:focus {
      border-color: var(--accent-yellow);
      box-shadow: 0 0 0 0.25rem rgba(255, 215, 0, 0.25);
    }
    
    .badge {
      padding: 0.5rem 0.75rem;
      font-weight: 600;
      border-radius: 6px;
    }
    
    .badge.bg-primary {
      background-color: var(--primary-black) !important;
    }
    
    /* Calendar specific styles */
    .calendar-card {
        border: 1px solid var(--border-color);
        border-radius: 12px;
        background: var(--card-bg);
        box-shadow: var(--shadow);
    }

    .legend-card {
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: 12px;
        box-shadow: var(--shadow);
    }

    .color-box {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        margin-right: 12px;
        border-radius: 8px;
        font-size: 1.1rem;
        box-shadow: 0 1px 3px rgba(0,0,0,0.12);
        border: 1px solid rgba(255,255,255,0.2);
    }

    #calendar {
        background: var(--card-bg);
        border-radius: 12px;
        box-shadow: none;
        padding: 24px;
        font-size: 0.95rem;
        min-width: 100%;
        border: none;
    }

    .fc .fc-toolbar-title {
        font-size: 1.5rem;
        font-weight: 600;
        color: var(--primary-black);
        letter-spacing: -0.025em;
    }

    .fc .fc-button-primary {
        background-color: var(--primary-black);
        border-color: var(--primary-black);
        color: var(--accent-yellow);
        font-weight: 500;
    }

    .fc .fc-button-primary:hover {
        background-color: var(--secondary-black);
        border-color: var(--secondary-black);
    }

    .fc-event-background.event-closed {
        background-color: #ef4444 !important;
        opacity: 0.15 !important;
        z-index: 1 !important;
        position: relative !important;
    }

    .fc-timegrid-col {
        position: relative;
    }

    .fc-timegrid-col .fc-event-background {
        position: absolute !important;
        width: calc(100% - 2px) !important;
        left: 1px !important;
    }

    .fc-timegrid-col .fc-event-background:nth-of-type(1) {
        z-index: 1;
        background-color: rgba(239, 68, 68, 0.15) !important;
    }

    .fc-timegrid-col .fc-event-background:nth-of-type(2) {
        z-index: 2;
        background-color: rgba(239, 68, 68, 0.12) !important;
        width: calc(100% - 4px) !important;
        left: 2px !important;
        border-left: 2px solid #ef4444;
    }

    .fc-timegrid-col .fc-event-background:nth-of-type(3) {
        z-index: 3;
        background-color: rgba(239, 68, 68, 0.10) !important;
        width: calc(100% - 6px) !important;
        left: 3px !important;
        border-left: 3px solid #ef4444;
    }

    .fc-timegrid-col .fc-event-background:nth-of-type(4) {
        z-index: 4;
        background-color: rgba(239, 68, 68, 0.08) !important;
        width: calc(100% - 8px) !important;
        left: 4px !important;
        border-left: 4px solid #ef4444;
    }

    .fc-event-hoverable {
        transition: all 0.2s ease-in-out;
        cursor: pointer;
        border-radius: 6px !important;
        font-weight: 500;
    }

    .fc-event-hoverable:hover {
        z-index: 10 !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        transform: translateY(-1px);
        filter: brightness(1.05);
    }

    .fc-timegrid-slot:hover {
        background: rgba(255, 215, 0, 0.05) !important;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .fc-timegrid-slot {
        border-bottom: 1px solid var(--border-color) !important;
        transition: background-color 0.15s ease;
    }

    .event-closed {
        border-left: 4px solid #ef4444 !important;
    }

    .event-class {
        border-left: 4px solid #3b82f6 !important;
    }

    .event-approved {
        border-left: 4px solid #10b981 !important;
    }

    .event-pending {
        border-left: 4px solid #f59e0b !important;
    }
    
    .calendar-scroll-x {
        overflow-x: auto;
        min-width: 0;
        border-radius: 12px;
    }

    #calendar {
        min-width: 900px;
    }

    @media (max-width: 991.98px) {
        .legend-card {
            margin-top: 1.5rem !important;
        }
        .management-tools {
            justify-content: flex-start;
            margin-top: 1rem;
        }
    }

    @media (max-width: 768px) {
        #calendar {
            font-size: 0.8rem;
            padding: 16px;
            min-width: 700px;
        }
        
        .fc .fc-toolbar-title {
            font-size: 1.25rem;
        }
        
        .management-tools {
            flex-direction: column;
            align-items: stretch;
            gap: 0.5rem;
        }
        
        .management-tools .btn {
            width: 100%;
        }
    }
  </style>
</head>
<body>