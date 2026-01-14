-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 17, 2025 at 01:22 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `letter_dispatch_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `agency`
--

CREATE TABLE `agency` (
  `id` int(11) NOT NULL,
  `agency_name` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `agency`
--

INSERT INTO `agency` (`id`, `agency_name`) VALUES
(1, '1 MIC'),
(2, '2 MIC'),
(3, '3 (V) MIC'),
(4, '4 MIC'),
(5, '5 MIC'),
(6, '6 (V) MIC'),
(7, '7 MIC'),
(8, '8 MIC'),
(9, 'NID'),
(10, 'MOD');

-- --------------------------------------------------------

--
-- Table structure for table `dispatches`
--

CREATE TABLE `dispatches` (
  `id` int(11) NOT NULL,
  `letter_ref` varchar(100) NOT NULL,
  `letter_date` date NOT NULL,
  `dispatch_date` date NOT NULL,
  `cdr_no` varchar(50) DEFAULT NULL,
  `letter_title` varchar(255) NOT NULL,
  `letter_category` varchar(100) DEFAULT NULL,
  `from_agency` varchar(150) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `entered_by` varchar(100) DEFAULT NULL,
  `entered_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `file_path` varchar(255) DEFAULT NULL,
  `final_disposal` varchar(100) DEFAULT 'Pending',
  `Final_Disposal_datetime` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dispatches`
--

INSERT INTO `dispatches` (`id`, `letter_ref`, `letter_date`, `dispatch_date`, `cdr_no`, `letter_title`, `letter_category`, `from_agency`, `description`, `entered_by`, `entered_date`, `file_path`, `final_disposal`, `Final_Disposal_datetime`) VALUES
(3, 'Sample 2', '2025-10-31', '2025-11-03', '2025/25456', 'Sample Letter 2', 'INFO', '2 MIC', '', 'Madusara', '2025-11-04 16:38:57', '', 'Dispatched', '2025-11-05 22:52:43'),
(6, 'යුහමු/බුඅම/බුද්ධි/200/ඒ/GD/7(01-233)', '2025-11-02', '2025-11-05', '2025/24879', 'දෙමළ ජාතික ජනතා පෙරමුණ සබැඳිව', 'INFO', '7 MIC', 'පක්‍ෂ ක්‍රියාකාරකම් සබැඳිව', 'Madusara', '2025-11-05 11:37:31', '', 'Dispatched', '2025-11-05 23:22:03'),
(7, 'AHQ/DMI/INT/22A(07-870)', '2025-11-02', '2025-11-03', '2025/258789', 'SAMPLE LETTER 3', 'MISR', '7 MIC', 'SAMPLE ONE', 'Madusara', '2025-11-05 12:44:32', '', 'Dispatched', '2025-11-05 23:10:25'),
(8, 'Sample 3', '2025-11-09', '2025-11-09', '2025/001', 'SAMPLE LETTER 4', 'MISR', '4 MIC', '', 'Lahiru', '2025-11-09 06:12:00', '', 'Pending', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `sent_letters`
--

CREATE TABLE `sent_letters` (
  `id` int(11) NOT NULL,
  `letter_ref` varchar(50) NOT NULL,
  `letter_date` date NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `receiver` varchar(255) NOT NULL,
  `comment` text DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `desk` varchar(100) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sent_letters`
--

INSERT INTO `sent_letters` (`id`, `letter_ref`, `letter_date`, `title`, `description`, `receiver`, `comment`, `created_by`, `desk`, `file_path`, `created_at`) VALUES
(1, 'යුහමු/බුඅම/බුද්ධි/200/ඒ/GD/7(01-01)', '2025-11-28', 'About ABC Silva', 'VVVV', 'NID', 'FFFF', 3, 'Golf Desk', 'uploads/sent_letters/1764352010_.pdf', '2025-11-28 17:46:50');

-- --------------------------------------------------------

--
-- Table structure for table `task_letters`
--

CREATE TABLE `task_letters` (
  `id` int(11) NOT NULL,
  `letter_ref` varchar(100) NOT NULL,
  `letter_date` date NOT NULL,
  `request_date` date DEFAULT NULL,
  `Title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `assigned_agencies` text NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `status` enum('Pending','Partially Replied','Completed') DEFAULT 'Pending',
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `task_letters`
--

INSERT INTO `task_letters` (`id`, `letter_ref`, `letter_date`, `request_date`, `Title`, `description`, `assigned_agencies`, `file_path`, `status`, `created_by`, `created_at`) VALUES
(4, 'යුහමු/බුඅම/බුද්ධි/200/ඒ/GD/7(01-01)', '2025-10-17', '2025-11-17', 'About ABC Silva', '', '1,2,4', 'uploads/task_letters/1763057915_RRRPoliticalGeography.pdf', 'Completed', 'Lahiru', '2025-11-13 18:18:35'),
(5, 'යුහමු/බුඅම/බුද්ධි/200/ඒ/GD/7(01-02)', '2025-11-22', '2025-11-15', 'Sample Letter 1', 'xxx', '2,3,4', NULL, 'Completed', 'Lahiru', '2025-11-22 17:19:31'),
(7, 'යුහමු/බුඅම/බුද්ධි/200/ඒ/GD/7(01-233)', '2025-11-26', '2025-11-28', 'CCC', 'CCCCC', '1,2,9', NULL, 'Completed', 'Lahiru', '2025-11-26 16:00:13'),
(8, 'Sample 2', '2025-11-24', '2025-11-28', 'gggh', '', '2,3,5', NULL, 'Pending', 'Lahiru', '2025-11-26 18:00:24'),
(9, 'යුහමු/බුඅම/බුද්ධි/200/ඒ/GD/7(01-233)', '2025-11-27', '2025-11-29', 'DDDDDD', '', '1,2,3,4,5', NULL, 'Pending', 'Madusara', '2025-11-27 18:22:03');

-- --------------------------------------------------------

--
-- Table structure for table `task_replies`
--

CREATE TABLE `task_replies` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `agency_id` int(11) NOT NULL,
  `reply_ref` varchar(100) NOT NULL,
  `reply_date` date NOT NULL,
  `reply_summary` text DEFAULT NULL,
  `marked` enum('Yes','No') DEFAULT 'No',
  `file_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `task_replies`
--

INSERT INTO `task_replies` (`id`, `task_id`, `agency_id`, `reply_ref`, `reply_date`, `reply_summary`, `marked`, `file_path`, `created_at`) VALUES
(20, 5, 2, 'යුහමු/බුඅම/බුද්ධි/200/ඒ/GD/7(01-233)', '2025-11-05', 'පක්‍ෂ ක්‍රියාකාරකම් සබැඳිව', '', '', '2025-11-22 18:42:33'),
(21, 5, 4, 'Sample 2', '2025-11-03', '', '', '', '2025-11-23 11:05:57'),
(24, 7, 1, 'AHQ/DMI/INT/22A(07-870)', '2025-11-03', 'SAMPLE ONE', '', '', '2025-11-26 17:07:54'),
(25, 7, 2, 'AHQ/DMI/INT/22A(07-870)', '2025-11-03', 'SAMPLE ONE', '', '', '2025-11-26 17:08:53'),
(26, 7, 9, 'Sample 3', '2025-11-09', '', '', '', '2025-11-26 17:09:09'),
(27, 5, 3, 'Sample 2', '2025-11-03', '', '', '', '2025-11-26 17:10:05'),
(36, 4, 1, 'AHQ/DMI/INT/22A(07-870)', '2025-11-03', 'SAMPLE ONE', '', '', '2025-11-26 18:00:00'),
(37, 4, 2, 'AHQ/DMI/INT/22A(07-870)', '2025-11-03', 'SAMPLE ONE', '', '', '2025-11-26 18:24:02'),
(38, 4, 4, 'යුහමු/බුඅම/බුද්ධි/200/ඒ/GD/7(01-233)', '2025-11-05', 'පක්‍ෂ ක්‍රියාකාරකම් සබැඳිව', '', '', '2025-11-26 18:24:09'),
(39, 8, 3, 'Sample 3', '2025-11-09', '', '', '', '2025-11-27 17:38:56');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `service_number` varchar(50) NOT NULL,
  `rank` varchar(50) NOT NULL,
  `name_with_initial` varchar(150) NOT NULL,
  `unit` varchar(100) NOT NULL,
  `desk` varchar(100) NOT NULL,
  `desk_number` varchar(20) DEFAULT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) DEFAULT 'user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `service_number`, `rank`, `name_with_initial`, `unit`, `desk`, `desk_number`, `username`, `password`, `role`) VALUES
(3, 'S/778110', 'CPL', 'Perera MLLR', '5 MIC', 'Golf Desk', 'GD-5', 'Lahiru', '$2y$10$SNLtSnYPHD5GfSwJkrWi1upNcGfOgoX6yjYM1SPYnFeicCs7/7EtG', 'admin'),
(4, 'S/780051', 'L/CPL', 'Madusara RMKD', '8 MIC', 'India Desk', 'GD-6', 'Madusara', '$2y$10$P4NRAkrK0KQDohyKQ5jMD.P14QqGxgV7tgLpfyEBeuAYyjADvwHm.', 'user'),
(5, '11', 'CPL', 'ABC Silva', '1 MIC', 'Echo Desk', 'ED1', 'Silva', '$2y$10$n78kawqiEGggNbWb8qVVZup5Pe7Nff3SnmxeTs9g7Eg0F.1tKR.j2', 'user'),
(6, '2', 'CPL', 'Nimal', '5 MIC', 'Echo Desk', 'ED2', 'Nimal', '$2y$10$QmSSLrJ6nLPrkDh6L3BLeOB3EJDO.7U5Tk3/LG0TUdKxxMYzVhFVy', 'user');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `agency`
--
ALTER TABLE `agency`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dispatches`
--
ALTER TABLE `dispatches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sent_letters`
--
ALTER TABLE `sent_letters`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `task_letters`
--
ALTER TABLE `task_letters`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `task_replies`
--
ALTER TABLE `task_replies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `task_id` (`task_id`),
  ADD KEY `agency_id` (`agency_id`);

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
-- AUTO_INCREMENT for table `agency`
--
ALTER TABLE `agency`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `dispatches`
--
ALTER TABLE `dispatches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `sent_letters`
--
ALTER TABLE `sent_letters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `task_letters`
--
ALTER TABLE `task_letters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `task_replies`
--
ALTER TABLE `task_replies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `task_replies`
--
ALTER TABLE `task_replies`
  ADD CONSTRAINT `task_replies_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `task_letters` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `task_replies_ibfk_2` FOREIGN KEY (`agency_id`) REFERENCES `agency` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
