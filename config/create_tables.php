<?php
// Create tables if they don't exist
$tables = [
    "CREATE TABLE IF NOT EXISTS `admin_users` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `username` varchar(50) NOT NULL,
        `password_hash` varchar(255) NOT NULL,
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        `last_login` timestamp NULL DEFAULT NULL,
        `is_active` tinyint(1) DEFAULT 1,
        PRIMARY KEY (`id`),
        UNIQUE KEY `username` (`username`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",
    
    "CREATE TABLE IF NOT EXISTS `labs` (
        `lab_id` int(11) NOT NULL AUTO_INCREMENT,
        `lab_name` varchar(100) NOT NULL,
        `location` varchar(100) DEFAULT NULL,
        `capacity` int(11) DEFAULT NULL,
        `description` text DEFAULT NULL,
        PRIMARY KEY (`lab_id`),
        UNIQUE KEY `uk_lab_name` (`lab_name`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",
    
    "CREATE TABLE IF NOT EXISTS `teachers` (
        `teacher_id` int(11) NOT NULL AUTO_INCREMENT,
        `teacher_name` varchar(100) NOT NULL,
        `email` varchar(150) DEFAULT NULL,
        `department` varchar(100) DEFAULT NULL,
        PRIMARY KEY (`teacher_id`),
        UNIQUE KEY `uk_teacher_name` (`teacher_name`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",
    
    "CREATE TABLE IF NOT EXISTS `class_schedules` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday') NOT NULL,
        `start_time` time NOT NULL,
        `end_time` time NOT NULL,
        `section` varchar(100) NOT NULL,
        `teacher_id` int(11) NOT NULL,
        `lab_id` int(11) NOT NULL,
        `valid_from` date DEFAULT NULL COMMENT 'When this schedule becomes active',
        `valid_until` date DEFAULT NULL COMMENT 'When this schedule expires',
        PRIMARY KEY (`id`),
        KEY `idx_class_day` (`day_of_week`),
        KEY `idx_class_time` (`start_time`,`end_time`),
        KEY `idx_class_teacher` (`teacher_id`),
        KEY `idx_class_lab` (`lab_id`),
        CONSTRAINT `fk_class_lab` FOREIGN KEY (`lab_id`) REFERENCES `labs` (`lab_id`) ON UPDATE CASCADE,
        CONSTRAINT `fk_class_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`teacher_id`) ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",
    
    "CREATE TABLE IF NOT EXISTS `lab_reservations` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `lab_id` int(11) NOT NULL,
        `day_of_week` varchar(255) NOT NULL,
        `reservation_date` varchar(255) NOT NULL,
        `start_time` time NOT NULL,
        `end_time` time NOT NULL,
        `reserved_by` varchar(100) NOT NULL,
        `purpose` text NOT NULL,
        `status` varchar(255) NOT NULL DEFAULT 'Pending',
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        `admin_notes` varchar(255) NOT NULL DEFAULT '',
        PRIMARY KEY (`id`),
        KEY `idx_res_time` (`start_time`,`end_time`),
        KEY `idx_res_lab` (`lab_id`),
        CONSTRAINT `fk_res_lab` FOREIGN KEY (`lab_id`) REFERENCES `labs` (`lab_id`) ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",
    
    "CREATE TABLE IF NOT EXISTS `lab_schedules` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `lab_id` int(11) NOT NULL,
        `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
        `open_time` time NOT NULL,
        `close_time` time NOT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_lab_day` (`lab_id`,`day_of_week`),
        KEY `idx_lab_day` (`day_of_week`),
        CONSTRAINT `fk_lab_sched_lab` FOREIGN KEY (`lab_id`) REFERENCES `labs` (`lab_id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;"
];

foreach ($tables as $table) {
    $pdo->exec($table);
}

// Create initial admin user if none exists
$stmt = $pdo->query("SELECT COUNT(*) FROM admin_users");
if ($stmt->fetchColumn() == 0) {
    $password = password_hash('admin123', PASSWORD_BCRYPT);
    $pdo->prepare("INSERT INTO admin_users (username, password_hash) VALUES (?, ?)")
        ->execute(['admin', $password]);
}

// Insert sample labs if none exist
$stmt = $pdo->query("SELECT COUNT(*) FROM labs");
if ($stmt->fetchColumn() == 0) {
    $labs = [
        ['Computer Lab 1', 'Building A, Room 101', 30, 'Main computer lab with Windows PCs'],
        ['Computer Lab 2', 'Building A, Room 102', 25, 'Secondary lab with Mac computers'],
        ['Multimedia Lab', 'Building B, Room 201', 20, 'Lab with video editing stations']
    ];
    
    $stmt = $pdo->prepare("INSERT INTO labs (lab_name, location, capacity, description) VALUES (?, ?, ?, ?)");
    foreach ($labs as $lab) {
        $stmt->execute($lab);
    }
}

// Insert sample teachers if none exist
$stmt = $pdo->query("SELECT COUNT(*) FROM teachers");
if ($stmt->fetchColumn() == 0) {
    $teachers = [
        ['Mr. Smith', 'smith@school.edu', 'Computer Science'],
        ['Ms. Johnson', 'johnson@school.edu', 'Mathematics'],
        ['Dr. Williams', 'williams@school.edu', 'Engineering']
    ];
    
    $stmt = $pdo->prepare("INSERT INTO teachers (teacher_name, email, department) VALUES (?, ?, ?)");
    foreach ($teachers as $teacher) {
        $stmt->execute($teacher);
    }
}
?>