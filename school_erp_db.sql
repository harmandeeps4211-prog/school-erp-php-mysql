-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 19, 2026 at 03:27 PM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.3.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `school_erp_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `att_id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `att_date` date NOT NULL,
  `status` enum('Present','Absent','Leave') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`att_id`, `student_id`, `att_date`, `status`) VALUES
(1, 1, '2026-12-12', 'Present'),
(2, 1, '2026-12-12', 'Absent'),
(3, 2, '2026-12-12', 'Present'),
(4, 2, '2026-12-12', 'Present');

-- --------------------------------------------------------

--
-- Table structure for table `datesheet`
--

CREATE TABLE `datesheet` (
  `exam_id` int(11) NOT NULL,
  `exam_title` varchar(100) NOT NULL,
  `class_name` varchar(20) NOT NULL,
  `subject` varchar(50) NOT NULL,
  `exam_date` date NOT NULL,
  `timing` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fees`
--

CREATE TABLE `fees` (
  `fee_id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `fee_title` varchar(120) DEFAULT 'School Fee',
  `fee_month` varchar(20) DEFAULT '',
  `month_name` varchar(30) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('Paid','Pending') DEFAULT 'Pending',
  `paid_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `fees`
--

INSERT INTO `fees` (`fee_id`, `student_id`, `fee_title`, `fee_month`, `month_name`, `amount`, `status`, `paid_date`) VALUES
(1, 1, 'School Fee', '', 'december', 100.00, 'Paid', '2026-12-12'),
(2, 1, 'School Fee', '', 'december', 100.00, 'Paid', '2026-12-12'),
(3, 1, 'School Fee', '', 'december', 233.00, 'Paid', '2026-12-12'),
(4, 1, 'December Fee', 'December', '', 455.00, 'Paid', '2026-12-12'),
(5, 1, 'December Fee', 'December', '', 500.00, 'Paid', '2026-12-15');

-- --------------------------------------------------------

--
-- Table structure for table `inventory`
--

CREATE TABLE `inventory` (
  `item_id` int(11) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `category` varchar(60) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `item_condition` varchar(40) DEFAULT 'Good',
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `leave_requests`
--

CREATE TABLE `leave_requests` (
  `leave_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `applicant_name` varchar(100) NOT NULL,
  `role` varchar(20) NOT NULL,
  `from_date` date NOT NULL,
  `to_date` date NOT NULL,
  `reason` text NOT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `library_issues`
--

CREATE TABLE `library_issues` (
  `issue_id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `class_name` varchar(20) DEFAULT '',
  `book_name` varchar(100) NOT NULL,
  `barcode` varchar(60) DEFAULT '',
  `issue_date` date NOT NULL,
  `status` varchar(20) DEFAULT 'Issued',
  `due_date` date NOT NULL,
  `return_date` date DEFAULT NULL,
  `fine_amount` decimal(10,2) DEFAULT 0.00,
  `fine_status` varchar(20) DEFAULT 'No Fine'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `library_issues`
--

INSERT INTO `library_issues` (`issue_id`, `student_id`, `class_name`, `book_name`, `barcode`, `issue_date`, `status`, `due_date`, `return_date`, `fine_amount`, `fine_status`) VALUES
(1, 2, '', 'hello', '', '2026-12-12', 'Returned', '2026-12-12', '2026-12-12', 0.00, 'No Fine'),
(2, 1, '10th', 'Math', '645455', '2026-12-12', 'Returned', '0000-00-00', '2026-12-12', 0.00, 'No Fine'),
(3, 1, '10th', 'Math', '565666', '2026-12-15', 'Returned', '2026-12-22', '2026-12-15', 12.00, 'Paid');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notif_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `target_role` enum('all','student','staff') DEFAULT 'all',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `results`
--

CREATE TABLE `results` (
  `result_id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `exam_title` varchar(100) NOT NULL,
  `subject` varchar(50) NOT NULL,
  `marks_obtained` int(11) NOT NULL,
  `total_marks` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `student_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `roll_no` varchar(20) NOT NULL,
  `class_name` varchar(20) NOT NULL,
  `father_name` varchar(100) DEFAULT '',
  `mother_name` varchar(100) DEFAULT '',
  `aadhaar_no` varchar(20) DEFAULT '',
  `parent_phone` varchar(15) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `status` enum('Active','Detained') DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`student_id`, `user_id`, `roll_no`, `class_name`, `father_name`, `mother_name`, `aadhaar_no`, `parent_phone`, `address`, `status`) VALUES
(1, 3, '101', '10th', 'demo', 'memo', '28832932939932', '9876543210', 'demo city', 'Active'),
(2, 13, '1', '12th', '', '', '', '9041421211', NULL, 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `subject_id` int(11) NOT NULL,
  `class_name` varchar(20) NOT NULL,
  `subject_name` varchar(100) NOT NULL,
  `subject_code` varchar(30) DEFAULT '',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`subject_id`, `class_name`, `subject_name`, `subject_code`, `created_at`) VALUES
(1, 'LKG', 'English & Rhymes', 'LKG-ENG', '2026-12-12 10:17:03'),
(2, 'LKG', 'Number Work (Maths)', 'LKG-MTH', '2026-12-12 10:17:03'),
(3, 'LKG', 'Punjabi / Hindi Basics', 'LKG-LNG', '2026-12-12 10:17:03'),
(4, 'LKG', 'Drawing & Coloring', 'LKG-ART', '2026-12-12 10:17:03'),
(5, 'LKG', 'General Awareness / EVS', 'LKG-EVS', '2026-12-12 10:17:03'),
(6, 'UKG', 'English Reading & Phonics', 'UKG-ENG', '2026-12-12 10:17:03'),
(7, 'UKG', 'Mathematics', 'UKG-MTH', '2026-12-12 10:17:03'),
(8, 'UKG', 'Punjabi', 'UKG-PNB', '2026-12-12 10:17:03'),
(9, 'UKG', 'Hindi', 'UKG-HIN', '2026-12-12 10:17:03'),
(10, 'UKG', 'Environmental Studies (EVS)', 'UKG-EVS', '2026-12-12 10:17:03'),
(11, 'UKG', 'Art & Craft', 'UKG-ART', '2026-12-12 10:17:03'),
(12, '1st', 'English', '1-ENG', '2026-12-12 10:17:03'),
(13, '1st', 'Mathematics', '1-MTH', '2026-12-12 10:17:03'),
(14, '1st', 'Punjabi', '1-PNB', '2026-12-12 10:17:03'),
(15, '1st', 'Hindi', '1-HIN', '2026-12-12 10:17:03'),
(16, '1st', 'Environmental Studies (EVS)', '1-EVS', '2026-12-12 10:17:03'),
(17, '2nd', 'English', '2-ENG', '2026-12-12 10:17:03'),
(18, '2nd', 'Mathematics', '2-MTH', '2026-12-12 10:17:03'),
(19, '2nd', 'Punjabi', '2-PNB', '2026-12-12 10:17:03'),
(20, '2nd', 'Hindi', '2-HIN', '2026-12-12 10:17:03'),
(21, '2nd', 'Environmental Studies (EVS)', '2-EVS', '2026-12-12 10:17:03'),
(22, '3rd', 'English', '3-ENG', '2026-12-12 10:17:03'),
(23, '3rd', 'Mathematics', '3-MTH', '2026-12-12 10:17:03'),
(24, '3rd', 'Punjabi', '3-PNB', '2026-12-12 10:17:03'),
(25, '3rd', 'Hindi', '3-HIN', '2026-12-12 10:17:03'),
(26, '3rd', 'Environmental Studies (EVS)', '3-EVS', '2026-12-12 10:17:03'),
(27, '4th', 'English', '4-ENG', '2026-12-12 10:17:03'),
(28, '4th', 'Mathematics', '4-MTH', '2026-12-12 10:17:03'),
(29, '4th', 'Punjabi', '4-PNB', '2026-12-12 10:17:03'),
(30, '4th', 'Hindi', '4-HIN', '2026-12-12 10:17:03'),
(31, '4th', 'Environmental Studies (EVS)', '4-EVS', '2026-12-12 10:17:03'),
(32, '5th', 'English', '5-ENG', '2026-12-12 10:17:03'),
(33, '5th', 'Mathematics', '5-MTH', '2026-12-12 10:17:03'),
(34, '5th', 'Punjabi', '5-PNB', '2026-12-12 10:17:03'),
(35, '5th', 'Hindi', '5-HIN', '2026-12-12 10:17:03'),
(36, '5th', 'Environmental Studies (EVS)', '5-EVS', '2026-12-12 10:17:03'),
(37, '6th', 'English', '6-ENG', '2026-12-12 10:17:03'),
(38, '6th', 'Mathematics', '6-MTH', '2026-12-12 10:17:03'),
(39, '6th', 'Science', '6-SCI', '2026-12-12 10:17:03'),
(40, '6th', 'Social Science (SST)', '6-SST', '2026-12-12 10:17:03'),
(41, '6th', 'Punjabi', '6-PNB', '2026-12-12 10:17:03'),
(42, '6th', 'Hindi', '6-HIN', '2026-12-12 10:17:03'),
(43, '6th', 'Computer Science', '6-CS', '2026-12-12 10:17:03'),
(44, '7th', 'English', '7-ENG', '2026-12-12 10:17:03'),
(45, '7th', 'Mathematics', '7-MTH', '2026-12-12 10:17:03'),
(46, '7th', 'Science', '7-SCI', '2026-12-12 10:17:03'),
(47, '7th', 'Social Science (SST)', '7-SST', '2026-12-12 10:17:03'),
(48, '7th', 'Punjabi', '7-PNB', '2026-12-12 10:17:03'),
(49, '7th', 'Hindi', '7-HIN', '2026-12-12 10:17:03'),
(50, '7th', 'Computer Science', '7-CS', '2026-12-12 10:17:03'),
(51, '8th', 'English', '8-ENG', '2026-12-12 10:17:03'),
(52, '8th', 'Mathematics', '8-MTH', '2026-12-12 10:17:03'),
(53, '8th', 'Science', '8-SCI', '2026-12-12 10:17:03'),
(54, '8th', 'Social Science (SST)', '8-SST', '2026-12-12 10:17:03'),
(55, '8th', 'Punjabi', '8-PNB', '2026-12-12 10:17:03'),
(56, '8th', 'Hindi', '8-HIN', '2026-12-12 10:17:03'),
(57, '8th', 'Computer Science', '8-CS', '2026-12-12 10:17:03'),
(58, '9th', 'English', '9-ENG', '2026-12-12 10:17:03'),
(59, '9th', 'Mathematics', '9-MTH', '2026-12-12 10:17:03'),
(60, '9th', 'Science', '9-SCI', '2026-12-12 10:17:03'),
(61, '9th', 'Social Science (SST)', '9-SST', '2026-12-12 10:17:03'),
(62, '9th', 'Punjabi', '9-PNB', '2026-12-12 10:17:03'),
(63, '9th', 'Hindi', '9-HIN', '2026-12-12 10:17:03'),
(64, '9th', 'Computer Science', '9-CS', '2026-12-12 10:17:03'),
(65, '10th', 'English', '10-ENG', '2026-12-12 10:17:03'),
(66, '10th', 'Mathematics', '10-MTH', '2026-12-12 10:17:03'),
(67, '10th', 'Science', '10-SCI', '2026-12-12 10:17:03'),
(68, '10th', 'Social Science (SST)', '10-SST', '2026-12-12 10:17:03'),
(69, '10th', 'Punjabi', '10-PNB', '2026-12-12 10:17:03'),
(70, '10th', 'Hindi', '10-HIN', '2026-12-12 10:17:03'),
(71, '10th', 'Computer Science', '10-CS', '2026-12-12 10:17:03'),
(72, '11th', 'English Core', '11-ENG', '2026-12-12 10:17:03'),
(73, '11th', 'Punjabi', '11-PNB', '2026-12-12 10:17:03'),
(74, '11th', 'Physics', '11-PHY', '2026-12-12 10:17:03'),
(75, '11th', 'Chemistry', '11-CHE', '2026-12-12 10:17:03'),
(76, '11th', 'Mathematics', '11-MTH', '2026-12-12 10:17:03'),
(77, '11th', 'Biology', '11-BIO', '2026-12-12 10:17:03'),
(78, '11th', 'Accountancy', '11-ACC', '2026-12-12 10:17:03'),
(79, '11th', 'Business Studies', '11-BST', '2026-12-12 10:17:03'),
(80, '11th', 'Economics', '11-ECO', '2026-12-12 10:17:03'),
(81, '11th', 'History / Political Science', '11-HUM', '2026-12-12 10:17:03'),
(82, '11th', 'Computer Science', '11-CS', '2026-12-12 10:17:03'),
(83, '12th', 'English Core', '12-ENG', '2026-12-12 10:17:03'),
(84, '12th', 'Punjabi', '12-PNB', '2026-12-12 10:17:03'),
(85, '12th', 'Physics', '12-PHY', '2026-12-12 10:17:03'),
(86, '12th', 'Chemistry', '12-CHE', '2026-12-12 10:17:03'),
(87, '12th', 'Mathematics', '12-MTH', '2026-12-12 10:17:03'),
(88, '12th', 'Biology', '12-BIO', '2026-12-12 10:17:03'),
(89, '12th', 'Accountancy', '12-ACC', '2026-12-12 10:17:03'),
(90, '12th', 'Business Studies', '12-BST', '2026-12-12 10:17:03'),
(91, '12th', 'Economics', '12-ECO', '2026-12-12 10:17:03'),
(92, '12th', 'History / Political Science', '12-HUM', '2026-12-12 10:17:03'),
(93, '12th', 'Computer Science', '12-CS', '2026-12-12 10:17:03');

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

CREATE TABLE `teachers` (
  `teacher_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `subject` varchar(100) NOT NULL,
  `assigned_class` varchar(20) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `qualification` varchar(100) DEFAULT 'B.Ed / M.A.'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teachers`
--

INSERT INTO `teachers` (`teacher_id`, `user_id`, `subject`, `assigned_class`, `phone`, `qualification`) VALUES
(1, 8, 'All Subjects', 'LKG', '9814000001', 'B.Ed / M.A.'),
(2, 9, 'Mathematics', '5th', '9814000002', 'B.Ed / M.A.'),
(3, 10, 'Science', '10th', '9814000003', 'B.Ed / M.A.'),
(4, 11, 'Computer Science', '12th', '9814000004', 'B.Ed / M.A.'),
(8, 14, 'Science', '12th', '9888994933', 'B.Ed / M.A.');

-- --------------------------------------------------------

--
-- Table structure for table `teacher_attendance`
--

CREATE TABLE `teacher_attendance` (
  `t_att_id` int(11) NOT NULL,
  `teacher_user_id` int(11) NOT NULL,
  `teacher_name` varchar(100) NOT NULL,
  `att_date` date NOT NULL,
  `status` enum('Present','Absent','Leave') DEFAULT 'Present',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `timetable`
--

CREATE TABLE `timetable` (
  `tt_id` int(11) NOT NULL,
  `class_name` varchar(20) NOT NULL,
  `day_name` varchar(20) NOT NULL,
  `period_no` int(11) NOT NULL,
  `subject` varchar(80) NOT NULL,
  `teacher_name` varchar(100) NOT NULL,
  `timing` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transport`
--

CREATE TABLE `transport` (
  `bus_id` int(11) NOT NULL,
  `bus_no` varchar(30) NOT NULL,
  `route_name` varchar(120) NOT NULL,
  `driver_name` varchar(100) NOT NULL,
  `driver_phone` varchar(15) NOT NULL,
  `monthly_fee` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('principal','clerk','teacher','staff','librarian','accountant','student') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password`, `full_name`, `role`) VALUES
(1, 'admin', '1234', 'Principal Office', 'principal'),
(2, 'teacher1', '1234', 'Subject Teacher', 'staff'),
(3, 'stu101', '1234', 'Demo Student', 'student'),
(4, 'lib1', '1234', 'Library Incharge', 'librarian'),
(5, 'teach1', '1234', 'Class Teacher', 'teacher'),
(6, 'staff1', '1234', 'Office Staff', 'staff'),
(7, 'fee1', '1234', 'Fee Department / Accountant', 'accountant'),
(8, 'teach_lkg', '1234', 'Gurpreet Kaur', 'teacher'),
(9, 'teach_5', '1234', 'Harpreet Singh', 'teacher'),
(10, 'teach_10', '1234', 'Navdeep Sharma', 'teacher'),
(11, 'teach_12', '1234', 'Amandeep Kaur', 'teacher'),
(12, 'office1', '1234', 'Admission & Admin Office', 'clerk'),
(13, '12001', 'harman1', 'Harmandeep Singh', 'student'),
(14, 'parminder', '1234', 'Parminder', 'teacher');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`att_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `datesheet`
--
ALTER TABLE `datesheet`
  ADD PRIMARY KEY (`exam_id`);

--
-- Indexes for table `fees`
--
ALTER TABLE `fees`
  ADD PRIMARY KEY (`fee_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `inventory`
--
ALTER TABLE `inventory`
  ADD PRIMARY KEY (`item_id`);

--
-- Indexes for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD PRIMARY KEY (`leave_id`);

--
-- Indexes for table `library_issues`
--
ALTER TABLE `library_issues`
  ADD PRIMARY KEY (`issue_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notif_id`);

--
-- Indexes for table `results`
--
ALTER TABLE `results`
  ADD PRIMARY KEY (`result_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`),
  ADD UNIQUE KEY `roll_no` (`roll_no`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`subject_id`);

--
-- Indexes for table `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`teacher_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `teacher_attendance`
--
ALTER TABLE `teacher_attendance`
  ADD PRIMARY KEY (`t_att_id`);

--
-- Indexes for table `timetable`
--
ALTER TABLE `timetable`
  ADD PRIMARY KEY (`tt_id`);

--
-- Indexes for table `transport`
--
ALTER TABLE `transport`
  ADD PRIMARY KEY (`bus_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `att_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `datesheet`
--
ALTER TABLE `datesheet`
  MODIFY `exam_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fees`
--
ALTER TABLE `fees`
  MODIFY `fee_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `inventory`
--
ALTER TABLE `inventory`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `leave_requests`
--
ALTER TABLE `leave_requests`
  MODIFY `leave_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `library_issues`
--
ALTER TABLE `library_issues`
  MODIFY `issue_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notif_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `results`
--
ALTER TABLE `results`
  MODIFY `result_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `student_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `subject_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=94;

--
-- AUTO_INCREMENT for table `teachers`
--
ALTER TABLE `teachers`
  MODIFY `teacher_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `teacher_attendance`
--
ALTER TABLE `teacher_attendance`
  MODIFY `t_att_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `timetable`
--
ALTER TABLE `timetable`
  MODIFY `tt_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `transport`
--
ALTER TABLE `transport`
  MODIFY `bus_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE;

--
-- Constraints for table `fees`
--
ALTER TABLE `fees`
  ADD CONSTRAINT `fees_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE;

--
-- Constraints for table `library_issues`
--
ALTER TABLE `library_issues`
  ADD CONSTRAINT `library_issues_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE;

--
-- Constraints for table `results`
--
ALTER TABLE `results`
  ADD CONSTRAINT `results_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `teachers`
--
ALTER TABLE `teachers`
  ADD CONSTRAINT `teachers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
