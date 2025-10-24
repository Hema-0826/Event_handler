-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 13, 2025 at 06:34 AM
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
-- Database: `web2`
--

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int(6) UNSIGNED NOT NULL,
  `student_name` varchar(255) NOT NULL,
  `event_title` varchar(255) NOT NULL,
  `event_type` varchar(50) NOT NULL,
  `description` text NOT NULL,
  `tags` varchar(255) DEFAULT NULL,
  `start_datetime` datetime NOT NULL,
  `end_datetime` datetime NOT NULL,
  `venue` varchar(255) NOT NULL,
  `reg_date` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `student` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `student_name`, `event_title`, `event_type`, `description`, `tags`, `start_datetime`, `end_datetime`, `venue`, `reg_date`, `student`) VALUES
(1, '', 'world hackathon', 'Hackathon', 'sdfghjuytrfgnnhgtbvg', 'blockchain,machain learning,ai', '2025-10-11 14:35:00', '2025-10-11 13:35:00', 'vijayawada', '2025-10-11 07:05:44', NULL),
(2, '', 'world hackathon', 'Hackathon', 'sdfghjuytrfgnnhgtbvg', 'blockchain,machain learning,ai', '2025-10-11 14:35:00', '2025-10-11 13:35:00', 'vijayawada', '2025-10-11 07:07:04', NULL),
(3, 'sreya', 'seminar', 'Seminar', 'dfghjerghjmnbvcsert', 'blockchain,machain learning,ai', '2025-10-11 15:55:00', '2025-10-11 18:52:00', 'hyd', '2025-10-11 10:23:40', NULL),
(4, 'nandini', 'seminar', 'Tech Fest', 'hi hello', 'blockchain,machain learning,ai', '2025-10-30 17:05:00', '2025-10-31 17:05:00', 'vijayawada', '2025-10-11 11:36:00', NULL),
(5, 'nandini', 'seminar', 'Tech Fest', 'hi hello', 'blockchain,machain learning,ai', '2025-10-30 17:05:00', '2025-10-31 17:05:00', 'vijayawada', '2025-10-11 11:36:25', NULL),
(6, 'hema', 'workshop', 'Workshop', 'hello', 'blockchain,machine learning', '2025-10-11 17:38:00', '2025-10-11 20:38:00', 'yerraguntla', '2025-10-11 12:08:27', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(6) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
