-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 10, 2025 at 07:51 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `schedule_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `role` enum('ADMIN','DEAN','PROGRAM_CHAIRPERSON','TEACHER') NOT NULL DEFAULT 'ADMIN',
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `department_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_users`
--

INSERT INTO `admin_users` (`id`, `username`, `role`, `password_hash`, `created_at`, `last_login`, `is_active`, `department_id`) VALUES
(1, 'admin', 'ADMIN', '$2y$10$NoxS1rlU.8XM5SFTa.2HkOKMv1v9EFBHUA6nrY73F7TaGNZty/eje', '2025-08-14 02:12:50', '2025-09-10 05:43:37', 1, NULL),
(12, 'dean_preschool', 'DEAN', '$2y$10$jnkGjMdu0s3MDby.vEn4muwUWy..G/Eh9D.aF2a.jDSEpuDPsA13C', '2025-08-27 01:49:01', '2025-08-28 01:22:47', 1, NULL),
(13, 'chair', 'PROGRAM_CHAIRPERSON', '$2y$10$TsFGzYbcIO/l2Wm//rM1peIvpUtQO8WKLUQM37R1Z/eHTKi8cO0Fu', '2025-08-27 02:01:12', '2025-08-28 07:17:20', 1, 1),
(21, 'teacher-pse', 'TEACHER', '$2y$10$RQPNVFONgTs7Gxo9iET7PeswTG7P3xoeIpE5NOiGEiU.OSPxpEcJm', '2025-08-29 01:31:17', '2025-09-10 05:44:40', 1, 7),
(23, 'preschool', 'PROGRAM_CHAIRPERSON', '$2y$10$lpmkm0W.1iiPMDVaz96o8uP/YmoknkysA8E3rrLUnamzurA2GblyW', '2025-08-29 07:59:17', '2025-09-10 05:42:55', 1, 7);

-- --------------------------------------------------------

--
-- Table structure for table `class_schedules`
--

CREATE TABLE `class_schedules` (
  `id` int(11) NOT NULL,
  `department_id` tinyint(4) NOT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `section` varchar(100) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `lab_id` int(11) NOT NULL,
  `valid_from` date DEFAULT NULL COMMENT 'When this schedule becomes active',
  `valid_until` date DEFAULT NULL COMMENT 'When this schedule expires'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `class_schedules`
--

INSERT INTO `class_schedules` (`id`, `department_id`, `day_of_week`, `start_time`, `end_time`, `section`, `teacher_id`, `lab_id`, `valid_from`, `valid_until`) VALUES
(1, 7, 'Monday', '08:40:00', '09:20:00', 'Grade 2 - St. Vincent Ferrer', 22, 1, '2025-08-29', '2025-09-30'),
(2, 7, 'Monday', '10:20:00', '11:30:00', 'Grade 2 - St. John Macias', 23, 1, '2025-08-29', '2025-10-29'),
(3, 7, 'Monday', '15:00:00', '16:00:00', 'Grade 6 - St. Dominic de Guzman', 24, 1, '2025-08-29', '2025-08-29'),
(4, 7, 'Monday', '16:00:00', '17:00:00', 'Grade 4 - St. Peter of Verona', 25, 1, '2025-08-29', '2025-09-29'),
(5, 7, 'Tuesday', '08:00:00', '09:00:00', 'Grade 6 - St. Thomas Aquinas', 25, 1, '2025-08-29', '2025-08-29'),
(6, 7, 'Tuesday', '09:00:00', '10:00:00', 'Grade 4 - St. Peter of Verona', 23, 3, '2025-08-29', '2025-09-29'),
(7, 7, 'Tuesday', '10:20:00', '11:35:00', 'Grade 6 - St. Thomas Aquinas', 24, 3, '2025-08-29', '2025-08-29'),
(8, 7, 'Tuesday', '14:00:00', '15:00:00', 'Grade 3 - St. Margaret of Hungary', 23, 3, '2025-08-29', '2025-08-29'),
(9, 7, 'Wednesday', '08:00:00', '08:40:00', 'Grade 2 - St. Catherine of Siena', 22, 4, '2025-08-29', '2025-09-29'),
(10, 7, 'Wednesday', '08:40:00', '09:20:00', 'Grade 1 - St. Hyacinth', 23, 4, '2025-08-29', '2025-09-29'),
(11, 7, 'Wednesday', '13:00:00', '14:00:00', 'Grade 5 - St. Antoninus', 24, 4, '2025-08-29', '2025-08-29'),
(12, 7, 'Thursday', '08:00:00', '08:40:00', 'Grade 1 - St. Martin de Porres', 23, 3, '2025-08-29', '2025-08-29'),
(13, 7, 'Thursday', '09:00:00', '10:00:00', 'Grade 4- St. John Macias', 25, 3, '2025-08-29', '2025-08-29'),
(14, 7, 'Wednesday', '16:00:00', '17:00:00', 'Grade 6 - St. Dominic de Guzman', 29, 3, '2025-08-29', '2025-09-29'),
(15, 7, 'Thursday', '13:00:00', '13:40:00', 'Grade 6 - St. Thomas Aquinas', 26, 4, '2025-08-29', '2025-09-29'),
(16, 7, 'Thursday', '14:00:00', '15:00:00', 'Grade 6 - St. Dominic de Guzman', 25, 4, '2025-08-29', '2025-09-29'),
(17, 7, 'Thursday', '15:00:00', '16:00:00', 'Grade 3 - St. Louis Bertrand', 23, 4, '2025-08-29', '2025-09-29'),
(18, 7, 'Friday', '08:00:00', '09:00:00', 'Grade 6 - St. Dominic de Guzman', 26, 6, '2025-08-29', '2025-09-29'),
(19, 7, 'Friday', '09:00:00', '10:20:00', 'Grade 6 - St. Thomas Aquinas', 29, 6, '2025-08-29', '2025-09-29'),
(20, 7, 'Friday', '11:00:00', '12:00:00', 'Grade 5 - St. Antoninus', 28, 6, '2025-08-29', '2025-08-29'),
(31, 2, 'Monday', '10:00:00', '12:00:00', 'SAMPLE-SECTION', 23, 6, NULL, NULL),
(32, 2, 'Monday', '13:00:00', '14:00:00', 'SAMPLE-SECTION', 23, 6, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `department_id` int(11) NOT NULL,
  `department_name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`department_id`, `department_name`) VALUES
(2, 'CEAFA'),
(1, 'Computer Science'),
(7, 'PRESCHOOL AND ELEMENTARY');

-- --------------------------------------------------------

--
-- Table structure for table `labs`
--

CREATE TABLE `labs` (
  `lab_id` int(11) NOT NULL,
  `lab_name` varchar(100) NOT NULL,
  `location` varchar(100) DEFAULT NULL,
  `capacity` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `labs`
--

INSERT INTO `labs` (`lab_id`, `lab_name`, `location`, `capacity`, `description`) VALUES
(1, 'ETC LAB B', 'bajsbhjbda', 50, ''),
(3, 'ETC LAB C', NULL, 50, ''),
(4, 'ETC LAB D', 'bajsbhjbda', 50, ''),
(6, 'ETC LAB A', NULL, 50, '');

-- --------------------------------------------------------

--
-- Table structure for table `lab_reservations`
--

CREATE TABLE `lab_reservations` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `department` varchar(255) NOT NULL,
  `lab_id` int(11) NOT NULL,
  `day_of_week` varchar(255) NOT NULL,
  `reservation_date` varchar(255) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `reserved_by` varchar(100) NOT NULL,
  `purpose` text NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `admin_notes` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lab_reservations`
--

INSERT INTO `lab_reservations` (`id`, `email`, `department`, `lab_id`, `day_of_week`, `reservation_date`, `start_time`, `end_time`, `reserved_by`, `purpose`, `status`, `created_at`, `admin_notes`) VALUES
(0, 'example@gmail.com', '2', 1, 'Monday', '2025-09-08', '15:00:00', '16:00:00', 'JOHN DOE', 'test-purpose', 'Pending', '2025-09-04 01:43:19', ''),
(0, 'example@gmail.com', '2', 4, 'Monday', '2025-09-08', '13:00:00', '14:00:00', 'JOHN DOE', 'test-purpose', 'Approved', '2025-09-04 01:43:51', '');

-- --------------------------------------------------------

--
-- Table structure for table `lab_schedules`
--

CREATE TABLE `lab_schedules` (
  `id` int(11) NOT NULL,
  `lab_id` int(11) NOT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  `open_time` time NOT NULL,
  `close_time` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lab_schedules`
--

INSERT INTO `lab_schedules` (`id`, `lab_id`, `day_of_week`, `open_time`, `close_time`) VALUES
(20, 3, 'Monday', '08:00:00', '17:00:00'),
(21, 3, 'Tuesday', '09:00:00', '17:00:00'),
(22, 3, 'Wednesday', '09:00:00', '17:00:00'),
(23, 3, 'Thursday', '09:00:00', '17:00:00'),
(24, 3, 'Friday', '09:00:00', '17:00:00'),
(27, 1, 'Monday', '08:00:00', '17:00:00'),
(28, 1, 'Tuesday', '09:00:00', '17:00:00'),
(29, 1, 'Wednesday', '09:00:00', '17:00:00'),
(30, 1, 'Thursday', '09:00:00', '17:00:00'),
(31, 1, 'Friday', '09:00:00', '17:00:00'),
(41, 3, 'Sunday', '08:00:00', '17:00:00'),
(0, 4, 'Monday', '09:00:00', '17:00:00'),
(0, 6, 'Monday', '09:00:00', '17:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `schedule_uploads`
--

CREATE TABLE `schedule_uploads` (
  `id` int(11) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `original_filename` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `uploaded_by` int(11) NOT NULL,
  `upload_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('PENDING','PROCESSING','COMPLETED','FAILED') NOT NULL DEFAULT 'PENDING',
  `error_message` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `schedule_uploads`
--

INSERT INTO `schedule_uploads` (`id`, `filename`, `original_filename`, `file_path`, `uploaded_by`, `upload_date`, `status`, `error_message`) VALUES
(1, 'schedule_68b167a10202a1.28269777.xlsx', 'Book1.xlsx', '../uploads/schedule_68b167a10202a1.28269777.xlsx', 23, '2025-08-29 08:41:05', 'PROCESSING', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

CREATE TABLE `teachers` (
  `teacher_id` int(11) NOT NULL,
  `teacher_name` varchar(100) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teachers`
--

INSERT INTO `teachers` (`teacher_id`, `teacher_name`, `email`, `department`, `department_id`) VALUES
(22, 'Teacher Jaybee Samuya', 'example@gmail.com', 'PRESCHOOL AND ELEMENTARY', 7),
(23, 'Teacher Cyril Castante', 'example@gmail.com', 'PRESCHOOL AND ELEMENTARY', 7),
(24, 'Teacher Jenny Marinda', 'example@gmail.com', 'PRESCHOOL AND ELEMENTARY', 7),
(25, 'Teacher Lea Beldad', 'example@gmail.com', 'PRESCHOOL AND ELEMENTARY', 7),
(26, 'Teacher Kris Galang', 'example@gmail.com', 'PRESCHOOL AND ELEMENTARY', 7),
(28, 'Teacher Gizelle Millete', 'example@gmail.com', 'PRESCHOOL AND ELEMENTARY', 7),
(29, 'Teacher Cristina Galang', 'example@gmail.com', 'PRESCHOOL AND ELEMENTARY', 7);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_class_schedules_verbose`
-- (See below for the actual view)
--
CREATE TABLE `v_class_schedules_verbose` (
`id` int(11)
,`day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday')
,`start_time` time
,`end_time` time
,`section` varchar(100)
,`teacher` varchar(100)
,`computer_lab_name` varchar(100)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_lab_reservations_verbose`
-- (See below for the actual view)
--
CREATE TABLE `v_lab_reservations_verbose` (
`id` int(11)
,`lab_name` varchar(100)
,`day_of_week` varchar(255)
,`start_time` time
,`end_time` time
,`reserved_by` varchar(100)
,`purpose` text
,`created_at` timestamp
);

-- --------------------------------------------------------

--
-- Structure for view `v_class_schedules_verbose`
--
DROP TABLE IF EXISTS `v_class_schedules_verbose`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_class_schedules_verbose`  AS SELECT `cs`.`id` AS `id`, `cs`.`day_of_week` AS `day_of_week`, `cs`.`start_time` AS `start_time`, `cs`.`end_time` AS `end_time`, `cs`.`section` AS `section`, `t`.`teacher_name` AS `teacher`, `l`.`lab_name` AS `computer_lab_name` FROM ((`class_schedules` `cs` join `teachers` `t` on(`cs`.`teacher_id` = `t`.`teacher_id`)) join `labs` `l` on(`cs`.`lab_id` = `l`.`lab_id`)) ;

-- --------------------------------------------------------

--
-- Structure for view `v_lab_reservations_verbose`
--
DROP TABLE IF EXISTS `v_lab_reservations_verbose`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_lab_reservations_verbose`  AS SELECT `lr`.`id` AS `id`, `l`.`lab_name` AS `lab_name`, `lr`.`day_of_week` AS `day_of_week`, `lr`.`start_time` AS `start_time`, `lr`.`end_time` AS `end_time`, `lr`.`reserved_by` AS `reserved_by`, `lr`.`purpose` AS `purpose`, `lr`.`created_at` AS `created_at` FROM (`lab_reservations` `lr` join `labs` `l` on(`lr`.`lab_id` = `l`.`lab_id`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `class_schedules`
--
ALTER TABLE `class_schedules`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`department_id`),
  ADD UNIQUE KEY `department_name` (`department_name`);

--
-- Indexes for table `labs`
--
ALTER TABLE `labs`
  ADD PRIMARY KEY (`lab_id`);

--
-- Indexes for table `schedule_uploads`
--
ALTER TABLE `schedule_uploads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `uploaded_by` (`uploaded_by`);

--
-- Indexes for table `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`teacher_id`),
  ADD KEY `department_id` (`department_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `class_schedules`
--
ALTER TABLE `class_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `department_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `labs`
--
ALTER TABLE `labs`
  MODIFY `lab_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `schedule_uploads`
--
ALTER TABLE `schedule_uploads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `teachers`
--
ALTER TABLE `teachers`
  MODIFY `teacher_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_users`
--
ALTER TABLE `admin_users`
  ADD CONSTRAINT `admin_users_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`);

--
-- Constraints for table `schedule_uploads`
--
ALTER TABLE `schedule_uploads`
  ADD CONSTRAINT `schedule_uploads_ibfk_1` FOREIGN KEY (`uploaded_by`) REFERENCES `admin_users` (`id`);

--
-- Constraints for table `teachers`
--
ALTER TABLE `teachers`
  ADD CONSTRAINT `teachers_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_10` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_11` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_12` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_13` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_14` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_15` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_16` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_17` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_18` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_19` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_20` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_21` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_22` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_23` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_24` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_25` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_26` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_27` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_28` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_3` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_4` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_5` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_6` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_7` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_8` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `teachers_ibfk_9` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
