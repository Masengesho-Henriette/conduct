-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: May 20, 2025 at 09:36 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.0.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `student_discipline`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `RemoveMistake` (IN `p_student_mistake_id` INT, IN `p_student_id` VARCHAR(50))   BEGIN
  DECLARE v_marks_deducted INT;
  DECLARE v_internal_student_id INT;

  -- Start transaction
  START TRANSACTION;

  -- Get internal student_id and verify student exists
  SELECT id INTO v_internal_student_id
  FROM students
  WHERE student_id = p_student_id
  LIMIT 1;

  IF v_internal_student_id IS NULL THEN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Student not found';
  END IF;

  -- Get marks_deducted for the mistake
  SELECT m.marks_deducted INTO v_marks_deducted
  FROM student_mistakes sm
  JOIN mistakes m ON sm.mistake_id = m.id
  WHERE sm.id = p_student_mistake_id
  AND sm.student_id = v_internal_student_id
  AND sm.status = 1
  LIMIT 1;

  IF v_marks_deducted IS NULL THEN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Active mistake not found';
  END IF;

  -- Update student marks
  UPDATE students
  SET marks = marks + v_marks_deducted
  WHERE id = v_internal_student_id;

  -- Mark mistake as removed
  UPDATE student_mistakes
  SET status = 0
  WHERE id = p_student_mistake_id
  AND student_id = v_internal_student_id;

  -- Commit transaction
  COMMIT;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `id` int(11) NOT NULL,
  `class` varchar(50) NOT NULL,
  `user_id` int(11) DEFAULT NULL
) ;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`id`, `class`, `user_id`) VALUES
(6, 'l3csa', 1),
(3, 'L3ETE', 1),
(1, 'L4SOD', 1),
(2, 'S2A', 1);

-- --------------------------------------------------------

--
-- Table structure for table `mistakes`
--

CREATE TABLE `mistakes` (
  `id` int(11) NOT NULL,
  `description` varchar(255) NOT NULL,
  `marks_deducted` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `mistakes`
--

INSERT INTO `mistakes` (`id`, `description`, `marks_deducted`) VALUES
(1, 'gusakuza', 5),
(2, 'gutoroka', 20),
(3, 'gukamoa', 30);

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `second_name` varchar(255) NOT NULL,
  `student_id` varchar(50) NOT NULL,
  `parent_name` varchar(255) NOT NULL,
  `parent_contact` varchar(50) NOT NULL,
  `class` varchar(50) NOT NULL,
  `marks` int(11) DEFAULT 40
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `first_name`, `second_name`, `student_id`, `parent_name`, `parent_contact`, `class`, `marks`) VALUES
(1, 'gatham', 'marb', '1', 'immacullee', '0795909669', 'L4SOD', 0),
(2, 'benjamin', 'manzi', '2', 'merci', '0798452955', 'L4SOD', 25),
(3, 'fabrice', 'niyogisubizo', '3', 'bizimana', '0791219732', 'L4SOD', 15),
(4, 'sacha', 'hary', '4', 'ishimwe', '0727218071', 'S2A', 0),
(5, 'oscar', 'shema', '5', 'celestin', '0788836404', 'L3ETE', 5),
(6, 'boris', 'manzi', '6', 'jonathan', '0794756568', 'l4sod', 20),
(7, 'hashimwe', 'Dorreen', '7', 'kalisa', '0798364306', 'L4SOD', 10),
(8, 'caliste', 'twahirwa', '8', 'caliste', '0793260582', 'l3csa', 35);

-- --------------------------------------------------------

--
-- Table structure for table `student_mistakes`
--

CREATE TABLE `student_mistakes` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `mistake_id` int(11) DEFAULT NULL,
  `date_assigned` datetime DEFAULT current_timestamp(),
  `status` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_mistakes`
--

INSERT INTO `student_mistakes` (`id`, `student_id`, `mistake_id`, `date_assigned`, `status`) VALUES
(1, 1, 1, '2025-05-18 08:08:35', 1),
(2, 5, 1, '2025-05-18 08:16:57', 1),
(3, 5, 1, '2025-05-18 08:21:09', 1),
(4, 5, 1, '2025-05-18 08:21:21', 1),
(5, 5, 1, '2025-05-18 08:21:38', 1),
(6, 5, 1, '2025-05-18 08:22:58', 1),
(7, 1, 1, '2025-05-18 08:27:22', 1),
(8, 2, 1, '2025-05-18 08:27:52', 1),
(9, 5, 1, '2025-05-18 08:31:28', 1),
(10, 5, 1, '2025-05-18 08:31:36', 1),
(11, 3, 1, '2025-05-18 08:33:38', 1),
(12, 1, 1, '2025-05-18 08:36:34', 1),
(13, 1, 1, '2025-05-18 12:28:47', 1),
(14, 4, 1, '2025-05-18 12:29:02', 1),
(15, 4, 1, '2025-05-18 13:06:52', 1),
(16, 1, 2, '2025-05-18 13:33:55', 1),
(17, 3, 2, '2025-05-18 20:32:09', 1),
(18, 6, 2, '2025-05-18 20:41:55', 1),
(19, 4, 2, '2025-05-19 04:55:00', 1),
(20, 4, 1, '2025-05-19 04:55:08', 1),
(21, 4, 1, '2025-05-19 04:55:14', 1),
(22, 7, 3, '2025-05-19 05:11:53', 1),
(23, 2, 1, '2025-05-19 05:34:19', 1),
(24, 2, 1, '2025-05-19 05:34:27', 1),
(25, 8, 1, '2025-05-19 08:03:40', 1);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','staff') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`) VALUES
(1, 'admin', '$2y$10$gjQLEx.YoaPXqxJFSXa5Q.zfl7Y5CmbwUwAS8mr3agid8J32v2qLm', 'admin'),
(4, 'sacha', '$2y$10$CoY3zk408Epvd2ROuwD7TuaViCHqjwcku3DgIMyDLcUVtU2JEt13m', 'staff');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `class_user` (`class`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `mistakes`
--
ALTER TABLE `mistakes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`);

--
-- Indexes for table `student_mistakes`
--
ALTER TABLE `student_mistakes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `mistake_id` (`mistake_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mistakes`
--
ALTER TABLE `mistakes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `student_mistakes`
--
ALTER TABLE `student_mistakes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `classes`
--
ALTER TABLE `classes`
  ADD CONSTRAINT `classes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `student_mistakes`
--
ALTER TABLE `student_mistakes`
  ADD CONSTRAINT `student_mistakes_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`),
  ADD CONSTRAINT `student_mistakes_ibfk_2` FOREIGN KEY (`mistake_id`) REFERENCES `mistakes` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
