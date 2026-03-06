-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 19, 2025 at 04:35 AM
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
-- Database: `pregcare`
--

-- --------------------------------------------------------

--
-- Table structure for table `patient_details`
--

CREATE TABLE `patient_details` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT '""',
  `age` int(11) DEFAULT 0,
  `blood_group` varchar(10) DEFAULT '""',
  `contact` varchar(15) DEFAULT '""',
  `height_cm` float DEFAULT 0,
  `weight_kg` float DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `patient_details`
--

INSERT INTO `patient_details` (`id`, `user_id`, `name`, `age`, `blood_group`, `contact`, `height_cm`, `weight_kg`) VALUES
(1, 3, 'Lavanya', 24, 'O+', '9876543210', 158, 54),
(2, 1, 'Lavanya', 24, 'O+', '9876543210', 158, 54),
(3, 4, 'Lavanya', 24, 'O+', '9876543210', 158, 54);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `role` varchar(20) DEFAULT '""',
  `full_name` varchar(100) DEFAULT '""',
  `email` varchar(100) DEFAULT '""',
  `phone` varchar(15) DEFAULT '""',
  `password` varchar(255) DEFAULT '""'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `role`, `full_name`, `email`, `phone`, `password`) VALUES
(1, 'doctor', 'divya', 'div@gmail.com', '9876543456', '$2y$10$yO9r2ViWyMA/MnfgMapt7OcN9IR8I3hfLv6cO/CQ0FQNtuN8IYoZu'),
(2, 'doctor', 'lav', 'lav@gmail.com', '9876543456', '$2y$10$41Zu8hy0HS9boezJWLz2oe6QLVoY43yA73Qdto7nb5QA/Z7Bqme1O'),
(3, 'Patient', 'lav', 'lav12@gmail.com', '9876543456', '$2y$10$qI6WDCQXisPydiOjSuwmYeb8glf3F4qwcMj/7WqLFUUBFmvtLlgqy'),
(4, 'Patient', 'lav', 'lav123@gmail.com', '9876543456', '$2y$10$/nPC8xnnBPl79N.pclo4Q.te5sNPByQ7EuGWKsw.FQAoYcct.fJbu'),
(5, 'Patient', 'lav', 'lav124@gmail.com', '9876543456', '$2y$10$z2I2q4wAUdGoO0P/Hg4aCujj0YRPFh.QUo.CZl98lm5gese1euo/S'),
(6, 'Doctor', 'divya', 'lav125@gmail.com', '9876543456', '$2y$10$RbP0inAoD86/YWlEUVT16OGG9g7hxLSwVyKWLHZ20tIv.KN.EMM22'),
(7, 'Patient', 'test', 'test@gmail.com', '8072945908', '$2y$10$dnxLNeNaaAysAZ6.TvzZK.TpdyZ0QLxoQpeODJLXe.eC3T3lK.jF2');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `patient_details`
--
ALTER TABLE `patient_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `patient_details`
--
ALTER TABLE `patient_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `patient_details`
--
ALTER TABLE `patient_details`
  ADD CONSTRAINT `patient_details_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
