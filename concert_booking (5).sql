-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Nov 29, 2026 at 05:39 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `concert_booking`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `booking_date` date NOT NULL,
  `seat_amount` int NOT NULL,
  `total_amount` int NOT NULL,
  `booking_status` varchar(100) NOT NULL,
  `payment_method` varchar(100) NOT NULL,
  `paid_at` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `booking_date`, `seat_amount`, `total_amount`, `booking_status`, `payment_method`, `paid_at`) VALUES
(1, 3, '2026-10-13', 1, 450000, 'paid', 'BCA', '2026-10-13'),
(2, 3, '2026-10-15', 1, 430000, 'paid', 'BCA', '2026-10-15'),
(3, 2, '2026-10-16', 1, 450000, 'paid', 'BCA', '2026-10-16'),
(4, 2, '2026-10-16', 1, 450000, 'paid', 'BCA', '2026-10-16'),
(5, 3, '2026-10-16', 1, 430000, 'paid', 'BCA', '2026-10-16'),
(6, 3, '2026-10-21', 1, 520000, 'paid', 'BCA', '2026-10-21'),
(7, 2, '2026-10-27', 1, 460000, 'paid', 'Dana', '2026-10-27'),
(8, 2, '2026-10-27', 2, 1040000, 'paid', 'BCA', '2026-10-27'),
(9, 2, '2026-10-30', 1, 520000, 'paid', 'BCA', '2026-10-30'),
(10, 2, '2026-10-30', 1, 520000, 'paid', 'BCA', '2026-10-30'),
(11, 3, '2026-10-30', 1, 460000, 'paid', 'BCA', '2026-10-30'),
(12, 3, '2026-10-30', 1, 520000, 'paid', 'BCA', '2026-10-30'),
(13, 2, '2026-10-31', 1, 520000, 'paid', 'BCA', '2026-10-31'),
(14, 2, '2026-11-02', 1, 460000, 'paid', 'BCA', '2026-11-02'),
(15, 2, '2026-11-05', 1, 450000, 'paid', 'Gopay', '2026-11-05'),
(16, 2, '2026-11-29', 1, 520000, 'paid', 'QRIS', '2026-11-29');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int NOT NULL,
  `category_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `category_name`) VALUES
(1, 'VIP'),
(2, 'Reguler'),
(3, 'Tribune');

-- --------------------------------------------------------

--
-- Table structure for table `concerts`
--

CREATE TABLE `concerts` (
  `id` int NOT NULL,
  `title` varchar(100) NOT NULL,
  `artist` varchar(100) NOT NULL,
  `genre_id` int NOT NULL,
  `venue` varchar(100) NOT NULL,
  `concert_date` date NOT NULL,
  `concert_description` text,
  `concert_status` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `price` int NOT NULL DEFAULT (0),
  `img` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `concerts`
--

INSERT INTO `concerts` (`id`, `title`, `artist`, `genre_id`, `venue`, `concert_date`, `concert_description`, `concert_status`, `price`, `img`) VALUES
(1, 'Best Love', 'Kanye West', 1, 'Jakarta', '2026-10-02', 'location on Monas', 'on going', 250000, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTJzCwM4wfAdk8oMVXyi0BKpdVL3Btv44OntrWo73kf5M4mJkB1mc3tPFw&s=10'),
(2, 'Changes', 'XXXtentacion', 3, 'Pontianak', '2027-10-10', 'location on Kuburaya', 'non-active', 280000, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQ5ed6wiZg__ZAgJJvIxXXmD_PYztMYM-SMn5Vj36JkNg&s'),
(5, 'Baby', 'Bruno Mars', 2, 'Pontianak', '2026-11-08', 'location on Khodam ', 'non-active', 260000, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcShY_31zIAFXcODqJ4TnJKyhs0NWaTZc30_q4sJURtfYA&s=10'),
(6, 'Bad Liar', 'Imagine Dragons', 5, 'Banjarmasin', '2026-12-10', 'location on Banjarmasin', 'active', 320000, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRLnR4PyOB3Ykk6gU1SxAnSuBGeX4IbdhrCaqkkuwgO9w&s=10');

-- --------------------------------------------------------

--
-- Table structure for table `favorites`
--

CREATE TABLE `favorites` (
  `id` int NOT NULL,
  `users_id` int NOT NULL,
  `concerts_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `genres`
--

CREATE TABLE `genres` (
  `id` int NOT NULL,
  `genre_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `genres`
--

INSERT INTO `genres` (`id`, `genre_name`) VALUES
(1, 'Jazz'),
(2, 'Pop'),
(3, 'RnB'),
(4, 'EDM'),
(5, 'Rock'),
(6, 'Hip-hop'),
(7, 'Classical');

-- --------------------------------------------------------

--
-- Table structure for table `seats`
--

CREATE TABLE `seats` (
  `id` int NOT NULL,
  `concert_id` int NOT NULL,
  `seat_number` varchar(50) NOT NULL DEFAULT '',
  `category_id` int NOT NULL,
  `price` int NOT NULL,
  `seat_status` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `seats`
--

INSERT INTO `seats` (`id`, `concert_id`, `seat_number`, `category_id`, `price`, `seat_status`) VALUES
(1, 1, 'A1', 2, 200000, 'Available'),
(2, 1, 'A2', 2, 200000, 'Not Available'),
(3, 1, 'A3', 2, 200000, 'Not Available'),
(4, 1, 'A4', 2, 200000, 'Available'),
(5, 1, 'A5', 3, 180000, 'Not Available'),
(6, 5, 'B1', 2, 200000, 'Available'),
(7, 5, 'B2', 2, 200000, 'Available'),
(8, 5, 'B3', 2, 200000, 'Available'),
(9, 5, 'B4', 2, 200000, 'Available'),
(10, 5, 'B5', 2, 200000, 'Available'),
(11, 5, 'B6', 2, 200000, 'Available'),
(12, 5, 'B7', 2, 200000, 'Available'),
(13, 5, 'B8', 2, 200000, 'Available'),
(14, 5, 'B9', 2, 200000, 'Available'),
(15, 5, 'B10', 2, 200000, 'Available'),
(16, 5, 'B11', 2, 200000, 'Not Available'),
(17, 5, 'B12', 2, 200000, 'Available'),
(18, 5, 'B13', 2, 200000, 'Available'),
(19, 5, 'B14', 2, 200000, 'Available'),
(20, 5, 'B15', 2, 200000, 'Available'),
(21, 6, 'A1', 2, 200000, 'Available'),
(22, 6, 'A2', 2, 200000, 'Not Available'),
(23, 6, 'A3', 2, 200000, 'Available'),
(24, 6, 'A4', 2, 200000, 'Available'),
(25, 6, 'A5', 2, 200000, 'Available'),
(26, 6, 'A6', 2, 200000, 'Available'),
(27, 6, 'A7', 2, 200000, 'Available'),
(28, 6, 'A8', 2, 200000, 'Available'),
(29, 6, 'A9', 2, 200000, 'Available'),
(30, 6, 'A10', 2, 200000, 'Available'),
(31, 6, 'A11', 2, 200000, 'Available'),
(32, 6, 'A12', 2, 200000, 'Available'),
(33, 6, 'A13', 2, 200000, 'Available'),
(34, 6, 'A14', 2, 200000, 'Available'),
(35, 6, 'A15', 2, 200000, 'Available'),
(36, 6, 'A16', 2, 200000, 'Available'),
(37, 6, 'A17', 2, 200000, 'Available'),
(38, 6, 'A18', 2, 200000, 'Available'),
(39, 6, 'A19', 2, 200000, 'Available'),
(40, 6, 'A20', 2, 200000, 'Available'),
(64, 2, 'B1', 2, 200000, 'Available'),
(65, 2, 'B2', 2, 200000, 'Available'),
(66, 2, 'B3', 2, 200000, 'Available'),
(67, 2, 'B4', 2, 200000, 'Available'),
(68, 2, 'B5', 2, 200000, 'Available'),
(69, 2, 'B6', 2, 200000, 'Available'),
(70, 2, 'B7', 2, 200000, 'Available'),
(71, 2, 'B8', 2, 200000, 'Available'),
(72, 2, 'B9', 2, 200000, 'Available'),
(73, 2, 'B10', 2, 200000, 'Disabled'),
(74, 2, 'B11', 2, 200000, 'Available'),
(75, 2, 'B12', 2, 200000, 'Available'),
(76, 2, 'B13', 2, 200000, 'Available'),
(77, 2, 'B14', 2, 200000, 'Available'),
(78, 2, 'B15', 2, 200000, 'Available'),
(79, 2, 'B16', 2, 200000, 'Available'),
(80, 2, 'B17', 2, 200000, 'Available'),
(81, 2, 'B18', 2, 200000, 'Available'),
(82, 2, 'B19', 2, 200000, 'Available'),
(83, 2, 'B20', 2, 200000, 'Available'),
(84, 2, 'C1', 1, 200000, 'Available'),
(85, 2, 'C2', 1, 200000, 'Available'),
(86, 2, 'C3', 1, 200000, 'Available'),
(87, 2, 'C4', 1, 200000, 'Available'),
(88, 2, 'C5', 1, 200000, 'Available'),
(89, 2, 'C6', 1, 200000, 'Available'),
(90, 2, 'C7', 1, 200000, 'Available'),
(91, 2, 'C8', 1, 200000, 'Available'),
(92, 2, 'C9', 1, 200000, 'Available'),
(93, 2, 'C10', 1, 200000, 'Available'),
(94, 2, 'C11', 1, 200000, 'Available'),
(95, 2, 'C12', 1, 200000, 'Available'),
(96, 2, 'C13', 1, 200000, 'Available'),
(97, 2, 'C14', 1, 200000, 'Available'),
(98, 2, 'C15', 1, 200000, 'Available'),
(99, 2, 'C16', 1, 200000, 'Available'),
(100, 2, 'C17', 1, 200000, 'Available'),
(101, 2, 'C18', 1, 200000, 'Available'),
(102, 2, 'C19', 1, 200000, 'Available'),
(103, 2, 'C20', 1, 200000, 'Available');

-- --------------------------------------------------------

--
-- Table structure for table `tickets`
--

CREATE TABLE `tickets` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `concert_id` int NOT NULL,
  `seat_id` int NOT NULL,
  `qr_token` char(64) NOT NULL,
  `status` enum('valid','used','expired','cancelled') NOT NULL DEFAULT 'valid',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tickets`
--

INSERT INTO `tickets` (`id`, `user_id`, `concert_id`, `seat_id`, `qr_token`, `status`, `created_at`) VALUES
(11, 3, 1, 5, 'da639591d68827b79234249282b5a22458c2f87c8f9b3fe7c83ec67b2ac89033', 'valid', '2026-10-16 23:26:56'),
(12, 3, 6, 22, '7a578ec21e4de2dc1c1a5181feacb46b080fb115031fb61b773c4b74d9185bd0', 'valid', '2026-10-21 12:32:42'),
(18, 3, 5, 16, '644aa5fe6fd8b1bb75e9f0d83aa1b82d9029b63170b3b713e1ad5d0dc99771b8', 'used', '2026-10-30 13:39:47');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `email` varchar(50) NOT NULL,
  `passwords` varchar(50) NOT NULL,
  `role` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `passwords`, `role`) VALUES
(1, 'vinvin11@gmail.com', 'kantong', 'admin'),
(2, 'blabla@gmail.com', 'kan', 'user'),
(3, 'vin123@gmail.com', 'lp1', 'user');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_user` (`user_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `concerts`
--
ALTER TABLE `concerts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_concerts_genres` (`genre_id`);

--
-- Indexes for table `favorites`
--
ALTER TABLE `favorites`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_users` (`users_id`),
  ADD KEY `fk_concerts` (`concerts_id`);

--
-- Indexes for table `genres`
--
ALTER TABLE `genres`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `seats`
--
ALTER TABLE `seats`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_concert_seat` (`concert_id`,`seat_number`),
  ADD KEY `fk_category` (`category_id`);

--
-- Indexes for table `tickets`
--
ALTER TABLE `tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `qr_token` (`qr_token`),
  ADD UNIQUE KEY `uniq_kursi` (`concert_id`,`seat_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `concerts`
--
ALTER TABLE `concerts`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `favorites`
--
ALTER TABLE `favorites`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `genres`
--
ALTER TABLE `genres`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `seats`
--
ALTER TABLE `seats`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=104;

--
-- AUTO_INCREMENT for table `tickets`
--
ALTER TABLE `tickets`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `concerts`
--
ALTER TABLE `concerts`
  ADD CONSTRAINT `fk_concerts_genres` FOREIGN KEY (`genre_id`) REFERENCES `genres` (`id`);

--
-- Constraints for table `favorites`
--
ALTER TABLE `favorites`
  ADD CONSTRAINT `fk_concerts` FOREIGN KEY (`concerts_id`) REFERENCES `concerts` (`id`),
  ADD CONSTRAINT `fk_users` FOREIGN KEY (`users_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `seats`
--
ALTER TABLE `seats`
  ADD CONSTRAINT `fk_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  ADD CONSTRAINT `fk_concert` FOREIGN KEY (`concert_id`) REFERENCES `concerts` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
