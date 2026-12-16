-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Dec 16, 2026 at 01:05 AM
-- Server version: 8.4.7
-- PHP Version: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `night_out`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
CREATE TABLE IF NOT EXISTS `categories` (
  `category_id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `name`) VALUES
(2, 'Club Night'),
(3, 'Comedy'),
(4, 'DJ Night'),
(1, 'Live Music'),
(5, 'Student Events');

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

DROP TABLE IF EXISTS `events`;
CREATE TABLE IF NOT EXISTS `events` (
  `event_id` int NOT NULL AUTO_INCREMENT,
  `venue_id` int NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `event_date` datetime NOT NULL,
  `price` decimal(6,2) DEFAULT '0.00',
  `category_id` int NOT NULL,
  PRIMARY KEY (`event_id`),
  KEY `fk_events_venue` (`venue_id`),
  KEY `fk_events_category` (`category_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`event_id`, `venue_id`, `title`, `event_date`, `price`, `category_id`) VALUES
(1, 1, 'Friday Live Music', '2026-11-06 21:00:00', 0.00, 1),
(2, 2, 'Indie Music Night', '2026-11-07 20:00:00', 15.00, 1),
(3, 3, 'Saturday Live Gig', '2026-11-14 20:30:00', 12.00, 1),
(4, 4, 'Student DJ Night', '2026-11-19 22:00:00', 8.00, 4),
(5, 2, 'Comedy Evening', '2026-11-21 19:30:00', 10.00, 3);

-- --------------------------------------------------------

--
-- Table structure for table `favourites`
--

DROP TABLE IF EXISTS `favourites`;
CREATE TABLE IF NOT EXISTS `favourites` (
  `user_id` int NOT NULL,
  `event_id` int NOT NULL,
  `saved_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`,`event_id`),
  KEY `fk_favourites_event` (`event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `favourites`
--

INSERT INTO `favourites` (`user_id`, `event_id`, `saved_at`) VALUES
(1, 2, '2026-10-21 15:57:27'),
(2, 1, '2026-12-16 00:39:08'),
(2, 4, '2026-12-16 00:39:46'),
(8, 1, '2026-12-16 00:57:17');

-- --------------------------------------------------------

--
-- Table structure for table `plans`
--

DROP TABLE IF EXISTS `plans`;
CREATE TABLE IF NOT EXISTS `plans` (
  `plan_id` int NOT NULL AUTO_INCREMENT,
  `owner_id` int NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `plan_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`plan_id`),
  KEY `fk_plans_owner` (`owner_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `plans`
--

INSERT INTO `plans` (`plan_id`, `owner_id`, `title`, `plan_date`, `created_at`) VALUES
(1, 1, 'Saturday Night in Galway', '2026-11-07', '2026-10-21 16:50:53'),
(2, 2, 'Friday Night Crew', '2026-12-25', '2026-12-16 00:21:26');

-- --------------------------------------------------------

--
-- Table structure for table `plan_invitations`
--

DROP TABLE IF EXISTS `plan_invitations`;
CREATE TABLE IF NOT EXISTS `plan_invitations` (
  `invitation_id` int NOT NULL AUTO_INCREMENT,
  `plan_id` int NOT NULL,
  `invited_user_id` int NOT NULL,
  `invited_by` int NOT NULL,
  `status` enum('pending','accepted','declined') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `responded_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`invitation_id`),
  UNIQUE KEY `uq_plan_invited_user` (`plan_id`,`invited_user_id`),
  KEY `idx_invited_user_status` (`invited_user_id`,`status`),
  KEY `idx_invited_by` (`invited_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `plan_members`
--

DROP TABLE IF EXISTS `plan_members`;
CREATE TABLE IF NOT EXISTS `plan_members` (
  `plan_id` int NOT NULL,
  `user_id` int NOT NULL,
  `joined_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`plan_id`,`user_id`),
  KEY `fk_members_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `plan_members`
--

INSERT INTO `plan_members` (`plan_id`, `user_id`, `joined_at`) VALUES
(1, 1, '2026-10-21 17:04:39'),
(1, 2, '2026-10-21 17:04:39'),
(2, 2, '2026-12-16 00:21:26');

-- --------------------------------------------------------

--
-- Table structure for table `plan_options`
--

DROP TABLE IF EXISTS `plan_options`;
CREATE TABLE IF NOT EXISTS `plan_options` (
  `option_id` int NOT NULL AUTO_INCREMENT,
  `plan_id` int NOT NULL,
  `event_id` int NOT NULL,
  PRIMARY KEY (`option_id`),
  UNIQUE KEY `plan_id` (`plan_id`,`event_id`),
  UNIQUE KEY `uq_plan_option` (`plan_id`,`option_id`),
  KEY `fk_options_event` (`event_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `plan_options`
--

INSERT INTO `plan_options` (`option_id`, `plan_id`, `event_id`) VALUES
(1, 1, 1),
(2, 1, 2),
(3, 1, 3);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_admin` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `email`, `password_hash`, `is_admin`, `created_at`) VALUES
(1, 'testuser', 'testuser@example.com', '$2y$10$UlNssIzwJXwUD027zU', 0, '2026-10-21 15:57:13'),
(2, 'friend1', 'friend1@example.com', '$2y$10$UlNssIzwJXwUD027zU', 0, '2026-10-21 17:04:27'),
(3, 'Johnny_Lawrence', 'Johnny@outlook.com', '$2y$10$h5K9zLNfut2GQWOS43', 0, '2026-11-05 15:21:21'),
(4, 'Alex_', 'alex_1@outlook.com', '$2y$10$Zt5q/MuCdtBntiFeR7', 0, '2026-11-05 15:26:19'),
(5, 'nightouttester', 'nightouttester@example.com', '$2y$10$XMa4DZ1hJqHjcCnGxW', 0, '2026-11-05 15:30:30'),
(6, 'Michael1', 'Michael@example.com', '$2y$10$M2lQ2DvfxmHLeNv5Bc', 0, '2026-11-05 15:48:14'),
(7, 'Oskar1', 'Oskar@example1.com', '$2y$10$/G/93gJRVp2YK43GFUtiFezT9jI2omIQ1vmFA3e.SbHoQOkYd3owG', 0, '2026-11-05 15:59:09'),
(8, 'Alex11', 'alexoloughlin492@gmail.com', '$2y$10$ePPJUoLYwTBK2wuVUVIkX.khWRfssynmOFlaNHRAPIS0RECE7f2Ba', 1, '2026-12-16 00:51:34');

-- --------------------------------------------------------

--
-- Table structure for table `venues`
--

DROP TABLE IF EXISTS `venues`;
CREATE TABLE IF NOT EXISTS `venues` (
  `venue_id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `location` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`venue_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `venues`
--

INSERT INTO `venues` (`venue_id`, `name`, `location`, `description`) VALUES
(1, 'The Quays', 'Quay Street, Galway', 'Popular Galway pub with live music.'),
(2, 'Roisin Dubh', 'Dominick Street, Galway', 'Live music and entertainment venue.'),
(3, 'Monroes', 'Dominick Street, Galway', 'Popular venue for gigs and nightlife.'),
(4, 'Electric', 'Abbeygate Street, Galway', 'Nightclub and late-night entertainment.');

-- --------------------------------------------------------

--
-- Table structure for table `votes`
--

DROP TABLE IF EXISTS `votes`;
CREATE TABLE IF NOT EXISTS `votes` (
  `vote_id` int NOT NULL AUTO_INCREMENT,
  `plan_id` int NOT NULL,
  `user_id` int NOT NULL,
  `option_id` int NOT NULL,
  `voted_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`vote_id`),
  UNIQUE KEY `plan_id` (`plan_id`,`user_id`),
  KEY `option_id` (`option_id`),
  KEY `fk_votes_option` (`plan_id`,`option_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `votes`
--

INSERT INTO `votes` (`vote_id`, `plan_id`, `user_id`, `option_id`, `voted_at`) VALUES
(1, 1, 2, 3, '2026-10-21 17:17:04'),
(2, 1, 1, 2, '2026-10-21 17:17:04');

--
-- Constraints for dumped tables
--

--
-- Constraints for table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `fk_events_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`),
  ADD CONSTRAINT `fk_events_venue` FOREIGN KEY (`venue_id`) REFERENCES `venues` (`venue_id`);

--
-- Constraints for table `favourites`
--
ALTER TABLE `favourites`
  ADD CONSTRAINT `fk_favourites_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_favourites_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `plans`
--
ALTER TABLE `plans`
  ADD CONSTRAINT `fk_plans_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `plan_invitations`
--
ALTER TABLE `plan_invitations`
  ADD CONSTRAINT `fk_invitations_inviter` FOREIGN KEY (`invited_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_invitations_plan` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`plan_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_invitations_user` FOREIGN KEY (`invited_user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `plan_members`
--
ALTER TABLE `plan_members`
  ADD CONSTRAINT `fk_members_plan` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`plan_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_members_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `plan_options`
--
ALTER TABLE `plan_options`
  ADD CONSTRAINT `fk_options_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_options_plan` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`plan_id`) ON DELETE CASCADE;

--
-- Constraints for table `votes`
--
ALTER TABLE `votes`
  ADD CONSTRAINT `fk_votes_member` FOREIGN KEY (`plan_id`,`user_id`) REFERENCES `plan_members` (`plan_id`, `user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_votes_option` FOREIGN KEY (`plan_id`,`option_id`) REFERENCES `plan_options` (`plan_id`, `option_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
