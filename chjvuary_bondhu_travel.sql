-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Jun 07, 2026 at 12:46 AM
-- Server version: 11.4.11-MariaDB
-- PHP Version: 8.4.21

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `chjvuary_bondhu_travel`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'staff'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `email`, `password`, `role`) VALUES
(1, 'alistu987@gmail.com', '$2y$10$bq8uYxuM9X0H1mHemDyRkeXeMLD2JPkD0.A57FL4Vf2Ug6bW0/5d.', 'superadmin'),
(2, 'khairulkobir360@gmail.com', '$2y$10$d5xvwFh7ui.TYQ5X/pJiNuLR48U68AOjt7AtDDvzPmx08vDk8evxO', 'superadmin'),
(3, 'nkfishing.tek@gmail.com', '$2y$10$1U8M9NMtrD4ki7ZyK1OxIezzbUsY3lpC6t3wI8ZvKRALDa2Fkmwfq', 'superadmin'),
(4, 'demo@gmail.com', '$2y$10$nwtvTU8ldByySjSvi.Z2FupS.swmqg4Vl4Lz36kjd4kyiwtfH9JQG', 'staff');

-- --------------------------------------------------------

--
-- Table structure for table `blogs`
--

CREATE TABLE `blogs` (
  `id` int(11) NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `author` varchar(100) DEFAULT NULL,
  `created_at` date DEFAULT NULL,
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `blogs`
--

INSERT INTO `blogs` (`id`, `title`, `image`, `author`, `created_at`, `content`, `status`) VALUES
(11, 'হুট করেই বান্দরবান এক ঝর্ণার অভিযান', 'blog1.jpg', 'Imranul Alam', '2026-04-01', NULL, 'active'),
(12, 'সাজেক মানেই এক অন্যরকম অনুভূতি', 'blog2.jpg', 'Md Soliman Sohag', '2026-04-02', NULL, 'active'),
(13, 'সেন্ট মার্টিন ভ্রমণ গাইড', 'blog3.jpg', 'Imranul Alam', '2026-04-03', NULL, 'active'),
(14, 'হুট করেই বান্দরবান এক ঝর্ণার অভিযান', 'blog1.jpg', 'Imranul Alam', '2026-04-01', NULL, 'active'),
(15, 'সাজেক মানেই এক অন্যরকম অনুভূতি', 'blog2.jpg', 'Md Soliman Sohag', '2026-04-02', NULL, 'active'),
(16, 'সেন্ট মার্টিন ভ্রমণ গাইড', 'blog3.jpg', 'Imranul Alam', '2026-04-03', NULL, 'active'),
(25, '', '1780706619_', '', '2026-06-06', '', 'active'),
(26, '', '1780707123_', '', '2026-06-06', '', 'active'),
(27, '', '1780764087_', '', '2026-06-06', '', 'active'),
(28, '', '1780764102_', '', '2026-06-06', '', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `boat_booking`
--

CREATE TABLE `boat_booking` (
  `id` int(11) NOT NULL,
  `boat_id` int(11) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `persons` int(11) DEFAULT NULL,
  `checkin` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `boat_booking`
--

INSERT INTO `boat_booking` (`id`, `boat_id`, `name`, `phone`, `persons`, `checkin`, `created_at`) VALUES
(1, 1, 'Nur', '01850211813', 2, '2026-05-01', '2026-05-01 12:54:53'),
(2, 1, 'Nur', '01818838383', 2, '2026-05-01', '2026-05-01 13:09:36'),
(3, 1, 'Empire Nafiz', '01850211813', 2, '2026-05-02', '2026-05-01 13:18:35'),
(4, 1, 'Empire Nafiz', '01850211813', 2, '2026-05-01', '2026-05-01 13:18:51'),
(5, 1, 'Empire Nafiz', '01850211813', 2, '2026-05-01', '2026-05-01 13:21:14'),
(6, 1, 'Empire Nafiz', '01850211813', 2, '2026-05-01', '2026-05-01 13:21:15'),
(7, 1, 'Empire Nafiz', '01850211813', 2, '2026-05-01', '2026-05-01 13:21:17'),
(8, 1, 'Empire Nafiz', '01850211813', 2, '2026-05-01', '2026-05-01 13:21:18'),
(9, 1, 'Empire Nafiz', '01850211813', 2, '2026-05-01', '2026-05-01 13:21:20'),
(10, 2, 'Empire Nafiz', '01850211813', 2, '2026-05-01', '2026-05-01 13:22:43');

-- --------------------------------------------------------

--
-- Table structure for table `boat_bookings`
--

CREATE TABLE `boat_bookings` (
  `id` int(11) NOT NULL,
  `room_no` int(11) NOT NULL,
  `room_name` varchar(100) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `destination` varchar(100) DEFAULT NULL,
  `checkin` date DEFAULT NULL,
  `person` int(11) DEFAULT NULL,
  `price` int(11) DEFAULT NULL,
  `total` int(11) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'Pending',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `agent_code` varchar(100) DEFAULT NULL,
  `advance` varchar(50) DEFAULT NULL,
  `due` varchar(50) DEFAULT NULL,
  `discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_method` varchar(50) DEFAULT NULL,
  `confirmed_by` varchar(100) DEFAULT NULL,
  `note` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `boat_bookings`
--

INSERT INTO `boat_bookings` (`id`, `room_no`, `room_name`, `name`, `phone`, `destination`, `checkin`, `person`, `price`, `total`, `status`, `created_at`, `agent_code`, `advance`, `due`, `discount`, `payment_method`, `confirmed_by`, `note`) VALUES
(1, 1, 'তিলোত্তমা', 'Nur', '01850211813', 'TANGUAR HAOR', '2026-05-02', 2, 11000, 22000, 'Confirmed', '2026-05-02 15:38:44', NULL, NULL, NULL, 0.00, NULL, NULL, NULL),
(2, 2, 'চন্দ্রিমা', 'Nur', '01850211813', 'TANGUAR HAOR', '2026-05-02', 2, 11000, 22000, 'Confirmed', '2026-05-02 15:49:26', NULL, NULL, NULL, 0.00, NULL, NULL, NULL),
(3, 3, 'শেহজাদি', 'Rika', '01850211813', 'TANGUAR HAOR', '2026-05-02', 3, 9000, 27000, 'Cancelled', '2026-05-02 16:02:51', NULL, NULL, NULL, 0.00, NULL, NULL, NULL),
(4, 1, 'তিলোত্তমা', 'টেস্ট', '01724898090', 'TANGUAR HAOR', '2026-05-05', 2, 11000, 22000, 'Confirmed', '2026-05-05 10:48:29', NULL, NULL, NULL, 0.00, NULL, NULL, NULL),
(5, 5, 'জাহানারা', 'testng booking', '01818838383', 'PODMA', '2026-05-05', 3, 9000, 27000, 'Confirmed', '2026-05-05 13:31:57', NULL, NULL, NULL, 0.00, NULL, NULL, NULL),
(6, 1, 'তিলোত্তমা', 'Md.Emon', '01968460001', 'TANGUAR HAOR', '2026-05-20', 2, 11000, 22000, 'Confirmed', '2026-05-07 06:39:43', NULL, NULL, NULL, 0.00, NULL, NULL, NULL),
(7, 7, 'সুলেমান', 'Md.Emon', '01968460001', 'TANGUAR HAOR', '2026-05-09', 4, 8000, 32000, 'Confirmed', '2026-05-07 06:52:45', NULL, NULL, NULL, 0.00, NULL, NULL, NULL),
(8, 8, 'বাহাদুর', 'Md.Emon', '01968460001', 'TANGUAR HAOR', '2026-05-07', 4, 8000, 32000, 'Confirmed', '2026-05-07 06:53:41', NULL, '25000', '7000', 0.00, NULL, NULL, NULL),
(9, 3, 'শেহজাদি', 'Sirat Hossain ', '01327401241', 'TANGUAR HAOR', '2026-05-07', 3, 9000, 27000, 'Confirmed', '2026-05-07 06:58:23', NULL, NULL, NULL, 0.00, NULL, NULL, NULL),
(10, 1, 'তিলোত্তমা', 'testing', '01700000', 'TANGUAR HAOR', '2026-05-14', 2, 11000, 22000, 'Confirmed', '2026-05-07 16:47:11', '123', NULL, NULL, 0.00, NULL, NULL, NULL),
(11, 1, 'তিলোত্তমা', 'Demo', '1', 'TANGUAR HAOR', '2026-05-10', 2, 11000, 22000, 'Confirmed', '2026-05-10 07:09:31', '', '20000', '2000', 0.00, NULL, NULL, NULL),
(12, 7, 'সুলেমান', 'মুহাম্মাদ এনামুল হক সিয়াম ', '01746463009', 'TANGUAR HAOR', '2026-05-19', 4, 8000, 32000, 'Pending', '2026-05-19 13:36:27', 'Siyam', NULL, NULL, 0.00, NULL, NULL, NULL),
(13, 2, 'চন্দ্রিমা', 'Sami', '01915159661', 'TANGUAR HAOR', '2026-05-22', 2, 11000, 22000, 'Confirmed', '2026-05-22 04:05:40', '909', '500', '21400', 100.00, NULL, NULL, NULL),
(14, 6, 'হুররাম', 'Sami', '01915159661', 'TANGUAR HAOR', '2026-05-31', 3, 9000, 27000, 'Confirmed', '2026-05-25 12:29:49', '01', '25000', '2000', 0.00, 'Bkash', 'testuser@gmail.com', 'dnjabjbadhsjfjhsdhsdchsd  ok'),
(15, 1, 'তিলোত্তমা', 'Khairul', '01915159661', 'TANGUAR HAOR', '2026-06-02', 2, 11000, 22000, 'Confirmed', '2026-06-02 18:49:52', '', '5000', '4800', 12200.00, 'Bank', 'khairulkobir360@gmail.com', NULL),
(16, 2, 'চন্দ্রিমা', 'মোঃ অভি খাঁন', '01409259896', 'TANGUAR HAOR', '2026-06-02', 2, 11000, 22000, 'Pending', '2026-06-02 19:03:30', 'Ovi Khan ', NULL, NULL, 0.00, NULL, NULL, NULL),
(17, 2, 'চন্দ্রিমা', 'Ovi', '01409259896', 'TANGUAR HAOR', '2026-06-02', 2, 11000, 22000, 'Pending', '2026-06-02 19:03:54', 'Ovi Khan ', NULL, NULL, 0.00, NULL, NULL, NULL),
(18, 1, 'তিলোত্তমা', 'মোঃ অভি খাঁন', '01409259896', 'TANGUAR HAOR', '2026-06-02', 2, 11000, 22000, 'Confirmed', '2026-06-02 19:12:56', 'Admin', '7000', '12000', 3000.00, 'Bank', 'khairulkobir360@gmail.com', NULL),
(19, 5, 'জাহানারা', 'A B M  Nashrif', '01794-342067', 'TANGUAR HAOR', '2026-06-03', 3, 9000, 27000, 'Pending', '2026-06-03 05:42:23', 'Emon', NULL, NULL, 0.00, NULL, NULL, NULL),
(20, 9, 'সম্রাট', 'A B M  Nashrif', '01794-342067', 'TANGUAR HAOR', '2026-06-03', 4, 8000, 32000, 'Pending', '2026-06-03 05:43:03', 'Emon', NULL, NULL, 0.00, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `boat_packages`
--

CREATE TABLE `boat_packages` (
  `id` int(11) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `price` int(11) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` tinyint(4) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `available_seats` int(11) DEFAULT 10,
  `video_url` varchar(255) DEFAULT NULL,
  `gallery` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `boat_packages`
--

INSERT INTO `boat_packages` (`id`, `name`, `location`, `price`, `image`, `status`, `created_at`, `available_seats`, `video_url`, `gallery`) VALUES
(1, 'Musafir', 'Tanguar Haor', 7500, 'musafir.jpg', 1, '2026-04-22 08:40:46', 8, NULL, NULL),
(2, 'Musafir', 'Podma River', 7500, 'musafir.jpg', 1, '2026-04-22 08:40:46', 10, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `boat_review`
--

CREATE TABLE `boat_review` (
  `id` int(11) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `review` text DEFAULT NULL,
  `travel_images` text DEFAULT NULL,
  `status` tinyint(4) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `boat_review`
--

INSERT INTO `boat_review` (`id`, `name`, `image`, `review`, `travel_images`, `status`, `created_at`) VALUES
(1, 'Davidspita', '', 'Hey there! bondhutravel.com, \r\nWhile checking websites I noticed bondhutravel.com. \r\nOur platform enables automated website outreach. \r\nBusinesses use this method to promote their services. \r\n  \r\nIf you would like, you can see how the platform works. \r\nIf you are interested, just contact us for details. \r\n \r\nHave a wonderful day. \r\nContact us. \r\nTelegram - https://t.me/FeedbackFormEU \r\nWhatsApp - +375259112693 \r\nWhatsApp  https://wa.me/+375259112693', '[]', 0, '2026-06-05 16:07:07');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `package_id` int(11) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `persons` int(11) DEFAULT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `status` varchar(20) DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `package_id`, `name`, `persons`, `mobile`, `created_at`, `status`) VALUES
(1, 6, 'Nur', 20, '01724898090', '2026-04-26 18:15:26', 'Pending'),
(2, 4, 'Nur', 1, '01819018438', '2026-04-26 18:42:18', 'Pending'),
(3, 4, 'Rika', 2, '01700000000', '2026-04-26 18:58:17', 'Pending'),
(4, 5, 'Nur Hossan', 18, '01850211813', '2026-04-27 06:51:50', 'Pending');

-- --------------------------------------------------------

--
-- Table structure for table `destinations`
--

CREATE TABLE `destinations` (
  `id` int(11) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `destinations`
--

INSERT INTO `destinations` (`id`, `name`, `image`) VALUES
(1, 'Bandarban', 'bandarban.jpg'),
(2, 'Cox\'s Bazar', 'cox.jpg'),
(3, 'Saint Martin', 'saintmartin.jpg'),
(4, 'Sajek', 'sajek.jpg'),
(5, 'Sreemangal', 'sreemangal.jpg'),
(6, 'Sundarban', 'sundarban.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `full_day_blocks`
--

CREATE TABLE `full_day_blocks` (
  `id` int(11) NOT NULL,
  `destination` varchar(100) DEFAULT NULL,
  `block_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `full_day_blocks`
--

INSERT INTO `full_day_blocks` (`id`, `destination`, `block_date`, `created_at`) VALUES
(1, 'TANGUAR HAOR', '2026-05-15', '2026-05-08 09:43:35'),
(2, 'TANGUAR HAOR', '2026-05-22', '2026-05-22 03:59:21'),
(3, 'TANGUAR HAOR', '2026-05-23', '2026-05-22 04:00:02'),
(4, 'TANGUAR HAOR', '2026-05-25', '2026-05-22 04:00:36'),
(5, 'TANGUAR HAOR', '2026-06-05', '2026-06-02 18:48:43');

-- --------------------------------------------------------

--
-- Table structure for table `packages`
--

CREATE TABLE `packages` (
  `id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `duration` varchar(50) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `description` mediumtext DEFAULT NULL,
  `group_size` varchar(50) DEFAULT NULL,
  `arrival_on` varchar(100) DEFAULT NULL,
  `arrival_from` varchar(100) DEFAULT NULL,
  `transport` varchar(100) DEFAULT NULL,
  `destination` varchar(100) DEFAULT NULL,
  `accommodation` varchar(100) DEFAULT NULL,
  `total_seats` int(11) DEFAULT 20
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `packages`
--

INSERT INTO `packages` (`id`, `title`, `location`, `price`, `duration`, `image`, `status`, `created_at`, `description`, `group_size`, `arrival_on`, `arrival_from`, `transport`, `destination`, `accommodation`, `total_seats`) VALUES
(1, 'Sajek Valley Premium Tour', 'Sajek Valley', 6500.00, '3 Days 2 Nights', 'sajek.jpg', 'active', '2026-04-25 11:18:46', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 20),
(2, 'Nafakhum Waterfall Adventure', 'Bandarban', 8500.00, '4 Days 3 Nights', 'nafakhum.jpg', 'active', '2026-04-25 11:18:46', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 20),
(3, 'Saint Martin Island Escape', 'Saint Martin', 5500.00, '2 Days 1 Night', 'saintmartin.jpg', 'active', '2026-04-25 11:18:46', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 20),
(4, 'Sundarbans Wildlife Expedition', 'Sundarbans', 12000.00, '3 Days 2 Nights', 'sundarbans.jpg', 'active', '2026-04-25 11:18:46', 'The Sundarbans is the largest contiguous block of mangrove forest in the world. It is a playground of heavenly beauty bestowed by nature. In Bangladesh tourism, Sundarbans play the most vital role. A large number of foreigners come to Bangladesh every year only to visit this unique mangrove forest. Beside, local tourist also goes to visit Sundarbans every year. It is located on the south-west part along the Bay of Bengal of Bangladesh. The Sundarbans is the single mangrove forest in the world. The area of Sundarbans is approximately 6017 sq. km. The exciting events in the Sundarbans tour are hiking in the deep forest, country boat cruising, bird watching, night safari and campfires and also staying on vessel at wild jungle atmosphere which will definitely add to your adventure experience.', '20', 'মিরপুর, ঢাকা।', 'Mirpur, Dhaka', 'Ac Bus', 'Sundarban', 'House Boat', 19),
(5, 'Bandarban Luxury Trip', 'Bandarban Hills', 9500.00, '3 Days 2 Nights', 'bandarban.jpg', 'active', '2026-04-25 11:18:46', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 20),
(6, 'Cox’s Bazar Beach Holiday', 'Cox’s Bazar', 7000.00, '3 Days 2 Nights', 'coxsbazar.jpg', 'active', '2026-04-25 11:18:46', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 20);

-- --------------------------------------------------------

--
-- Table structure for table `promotions`
--

CREATE TABLE `promotions` (
  `id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `resorts`
--

CREATE TABLE `resorts` (
  `id` int(11) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `discount` int(11) DEFAULT 0,
  `price` int(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `resorts`
--

INSERT INTO `resorts` (`id`, `name`, `description`, `location`, `image`, `discount`, `price`) VALUES
(1, 'Beach Bindu Resort', 'Beautiful beach resort with Sea view and luxury stay', 'Saint Martin', 'resort-1.webp', 10, 0),
(2, 'Beach Bindu Resort', 'Choose Luxury and Premium Rooms for your stay in Saintmartin Island', 'Saint Martin', 'resort-2.webp', 15, 0),
(3, 'Beach Bindu Resort', 'Book Your Rooms Today from the luxurious Resort in Saint Martin Island ', 'Saint Martin', 'resort-3.webp', 10, 0),
(4, 'Beach Bindu Resort ', 'Choose Your Own Room for your stay from Beach Bindu Resort\r\n', 'Saint Martin', 'resort-4.webp', 25, 0),
(5, 'Beach Bindu Resort ', 'EASY BOOKING SOLUTION\r\nBook your resort instantly', 'Saint Martin', 'resort-5.webp', 18, 0);

-- --------------------------------------------------------

--
-- Table structure for table `resort_booking`
--

CREATE TABLE `resort_booking` (
  `id` int(11) NOT NULL,
  `booking_id` varchar(20) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `guests` int(11) NOT NULL,
  `checkin` date NOT NULL,
  `checkout` date NOT NULL,
  `rooms` text NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `status` varchar(20) DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `advance` decimal(10,2) DEFAULT 0.00,
  `due` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `resort_booking`
--

INSERT INTO `resort_booking` (`id`, `booking_id`, `name`, `phone`, `guests`, `checkin`, `checkout`, `rooms`, `total`, `status`, `created_at`, `advance`, `due`) VALUES
(1, NULL, 'Rika', '01817838383', 1, '2026-05-01', '2026-05-02', 'Bamboo Family Cottage\r\nTk 5500\r\n🗑', 5500.00, 'cancelled', '2026-04-30 20:19:11', 0.00, 0.00),
(2, NULL, 'Nuro', '01850211813', 2, '2026-05-01', '2026-05-02', 'Bamboo Family Cottage\r\nTk 5500\r\n🗑', 5500.00, 'cancelled', '2026-04-30 20:23:25', 0.00, 0.00),
(3, NULL, 'test', '01817838383', 2, '2026-05-01', '2026-05-02', 'Bamboo Family Cottage\r\nTk 5500\r\n🗑', 5500.00, 'cancelled', '2026-04-30 20:24:17', 0.00, 0.00),
(4, NULL, 'Nuro', '01850211813', 2, '2026-05-01', '2026-05-02', 'Bamboo Family Cottage\r\nTk 5500\r\n🗑', 5500.00, 'cancelled', '2026-04-30 20:25:11', 0.00, 0.00),
(5, NULL, 'Nur testing', '01850211813', 5, '2026-05-07', '2026-05-09', 'Bamboo Family Cottage\r\nTk 11000\r\n🗑\r\nCouple Deluxe Room\r\nTk 7000\r\n🗑\r\nSea View Premium Room\r\nTk 14000\r\n🗑', 32000.00, 'confirmed', '2026-05-05 06:22:15', 0.00, 0.00),
(6, NULL, 'nur hossan', '010000000000', 2, '2026-05-07', '2026-05-09', '', 11000.00, 'confirmed', '2026-05-06 12:16:19', 0.00, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `resort_booking_rooms`
--

CREATE TABLE `resort_booking_rooms` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `resort_booking_rooms`
--

INSERT INTO `resort_booking_rooms` (`id`, `booking_id`, `room_id`) VALUES
(1, 6, 1),
(2, 5, 1),
(3, 5, 2),
(4, 6, 1);

-- --------------------------------------------------------

--
-- Table structure for table `resort_review`
--

CREATE TABLE `resort_review` (
  `id` int(11) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `review` text DEFAULT NULL,
  `travel_images` text DEFAULT NULL,
  `status` tinyint(4) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `role` varchar(100) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `review` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `name`, `role`, `image`, `review`, `status`, `created_at`) VALUES
(3, 'Sarah Ahmed', 'Tourist', 'review3.jpg', 'Saint Martin trip was absolutely relaxing. The sea view, fresh food and comfortable arrangements made it perfect. Everything was well organized and smooth.', 'active', '2026-04-25 12:36:02'),
(4, 'Jordan Rahman', 'Student Traveler', 'review4.jpg', 'বন্ধুদের সাথে এই ট্রিপটা ছিল একদম দারুণ। বাজেটের মধ্যে এত ভালো সার্ভিস আশা করিনি। গাইড খুবই ফ্রেন্ডলি ছিল এবং সবকিছু সুন্দরভাবে ম্যানেজ করেছে।', 'active', '2026-04-25 12:36:02'),
(5, 'Michael Hasan', 'Explorer', 'review5.jpg', 'Sundarbans tour was a unique experience. Wildlife, river cruise and the peaceful environment made it unforgettable. Truly a lifetime memory!', 'active', '2026-04-25 12:36:02'),
(17, '', NULL, '', '', 'active', '2026-06-02 22:28:50'),
(18, '', '', '1780706623_', '', 'active', '2026-06-06 00:43:43'),
(19, '', '', '1780707130_', '', 'active', '2026-06-06 00:52:10'),
(20, '', '', '1780764092_', '', 'active', '2026-06-06 16:41:32'),
(21, '', '', '1780764106_', '', 'active', '2026-06-06 16:41:46');

-- --------------------------------------------------------

--
-- Table structure for table `review_images`
--

CREATE TABLE `review_images` (
  `id` int(11) NOT NULL,
  `image` varchar(255) NOT NULL,
  `status` tinyint(4) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `review_images`
--

INSERT INTO `review_images` (`id`, `image`, `status`, `created_at`) VALUES
(1, 'Trade Mark Attorneys Melbourne _ Registration & Protection Services.jpg', 1, '2026-05-02 16:40:54'),
(2, 'Words of Wisdom for My Sons.jpg', 1, '2026-05-02 16:41:57'),
(4, 'banner-2.jpg', 1, '2026-05-02 16:44:44'),
(5, 'u2.webp', 1, '2026-05-02 16:45:27'),
(6, 'test.jpg', 1, '2026-05-02 16:46:23');

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(11) NOT NULL,
  `resort_id` int(11) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `price` int(11) DEFAULT NULL,
  `max_guest` int(11) DEFAULT NULL,
  `bed_type` varchar(100) DEFAULT NULL,
  `facilities` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` tinyint(4) DEFAULT 1,
  `available` tinyint(4) DEFAULT 1,
  `description` text DEFAULT NULL,
  `size` varchar(50) DEFAULT NULL,
  `smoking` varchar(50) DEFAULT NULL,
  `amenities` text DEFAULT NULL,
  `services` text DEFAULT NULL,
  `food` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `resort_id`, `name`, `price`, `max_guest`, `bed_type`, `facilities`, `image`, `status`, `available`, `description`, `size`, `smoking`, `amenities`, `services`, `food`) VALUES
(1, 1, 'Bamboo Family Cottage', 5500, 4, 'Double bed x2', 'Sea View, Electric kettle, Bath', 'room1.jpg', 1, 1, 'Where nature meets family comfort...', '220 sq ft', 'Non-smoking', 'Shampoo,Shower,Slippers,Toilet', 'Towels,Blanket,Pillow', 'Tea,Coffee,Water'),
(2, 1, 'Couple Deluxe Room', 3500, 2, 'Queen Bed', 'AC, WiFi, Balcony', 'room2.jpg', 1, 1, NULL, NULL, NULL, NULL, NULL, NULL),
(3, 1, 'Sea View Premium Room', 7000, 3, 'King Bed', 'Sea View, AC, Breakfast', 'room3.jpg', 1, 1, NULL, NULL, NULL, NULL, NULL, NULL),
(4, 1, 'Ocean Breeze Suite', 8500, 2, 'King Bed', 'Sea View, AC, WiFi', 'room4.jpg', 1, 1, 'Luxury sea view suite', '320 sq ft', 'Non-smoking', 'Shampoo,Toilet', 'Blanket,Pillow', 'Breakfast'),
(5, 1, 'Royal Couple Suite', 9200, 2, 'Queen Bed', 'Jacuzzi, AC, WiFi', 'room5.jpg', 1, 1, 'Romantic premium suite', '350 sq ft', 'Non-smoking', 'Shampoo,Slippers', 'Tea,Coffee', 'Breakfast'),
(6, 1, 'Garden Deluxe Room', 4800, 3, 'Double Bed', 'Garden View, Balcony', 'room6.jpg', 1, 1, 'Nature friendly room', '250 sq ft', 'Non-smoking', 'Soap,Shower', 'Blanket', 'Breakfast'),
(7, 1, 'Premium Family Villa', 12500, 6, '3 Double Beds', 'Private Pool, AC', 'room7.jpg', 1, 1, 'Luxury family villa', '600 sq ft', 'Non-smoking', 'Shampoo,Toilet', 'Pillow,Blanket', 'All Meals'),
(8, 1, 'Hill View Room', 5300, 2, 'Queen Bed', 'Mountain View, WiFi', 'room8.jpg', 1, 1, 'Beautiful hill side room', '260 sq ft', 'Non-smoking', 'Soap', 'Tea', 'Breakfast'),
(9, 1, 'Executive Suite', 9800, 2, 'King Bed', 'AC, Mini Bar', 'room9.jpg', 1, 1, 'Business class suite', '340 sq ft', 'Non-smoking', 'Shampoo,Toilet', 'Coffee', 'Breakfast'),
(10, 1, 'Luxury Honeymoon Suite', 14500, 2, 'King Bed', 'Private Jacuzzi', 'room10.jpg', 1, 1, 'Premium honeymoon suite', '420 sq ft', 'Non-smoking', 'Slippers,Soap', 'Pillow', 'Dinner'),
(11, 1, 'Sunset Deluxe Room', 6200, 3, 'Double Bed', 'Sunset View, Balcony', 'room11.jpg', 1, 1, 'Sunset facing deluxe room', '280 sq ft', 'Non-smoking', 'Toilet,Soap', 'Blanket', 'Breakfast'),
(12, 1, 'Presidential Villa', 25000, 8, '4 King Beds', 'Pool, Garden, WiFi', 'room12.jpg', 1, 1, 'Top luxury villa', '1200 sq ft', 'Non-smoking', 'Full Amenities', 'VIP Service', 'All Meals');

-- --------------------------------------------------------

--
-- Table structure for table `room_gallery`
--

CREATE TABLE `room_gallery` (
  `id` int(11) NOT NULL,
  `room_id` int(11) DEFAULT NULL,
  `type` enum('image','video') DEFAULT NULL,
  `file` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `room_gallery`
--

INSERT INTO `room_gallery` (`id`, `room_id`, `type`, `file`) VALUES
(1, 1, 'image', 'room1.jpg'),
(2, 1, 'image', 'room2.jpg'),
(3, 1, 'image', 'room3.jpg'),
(4, 1, 'video', 'room-video.mp4');

-- --------------------------------------------------------

--
-- Table structure for table `trips`
--

CREATE TABLE `trips` (
  `id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `trip_date` date DEFAULT NULL,
  `duration` varchar(50) DEFAULT NULL,
  `total_seats` int(11) DEFAULT NULL,
  `booked_seats` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `location` varchar(255) DEFAULT NULL,
  `price` int(11) DEFAULT NULL,
  `group_size` varchar(50) DEFAULT NULL,
  `transport` varchar(100) DEFAULT NULL,
  `arrival_from` varchar(100) DEFAULT NULL,
  `accommodation` varchar(150) DEFAULT NULL,
  `itinerary` text DEFAULT NULL,
  `cost_include` text DEFAULT NULL,
  `cost_exclude` text DEFAULT NULL,
  `payment_method` text DEFAULT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `trips`
--

INSERT INTO `trips` (`id`, `title`, `image`, `trip_date`, `duration`, `total_seats`, `booked_seats`, `created_at`, `location`, `price`, `group_size`, `transport`, `arrival_from`, `accommodation`, `itinerary`, `cost_include`, `cost_exclude`, `payment_method`, `description`) VALUES
(1, 'Bogalake - Keokradong Trip 30 April', 'bogalake.jpg', '2026-04-30', '3 Days', 20, 15, '2026-04-24 17:01:30', 'Bogalekh', 5000, '12', 'AC Bus', 'Mirpur', 'Village or Hotel', 'testing', '5000 per person', '2000 enough', 'bkash and nagad or bank transfer', 'testing'),
(2, 'Nafakhum Waterfall Adventure', 'nafakhum.jpg', '2026-05-05', '4 Days', 15, 15, '2026-04-24 17:01:30', 'Nafakhum', 5000, '12', 'Non Ac Bus', 'Jatrabari', 'Five Star Hotel', 'sdfhasdf adhfah dfhadf adfadfhadfk adf', 'dfdjfhajkdhfljah dfadf ', 'dfasdfadfhjkasdhfiaf', 'Bkash personal(01850211813)\r\nNagad personal(01850211813)\r\nBank AC 0000000000 IBBL Chittagong branch', 'dfhsdjkfhajdhfjahdf afadjfhahfadhf adfa dfadf af '),
(3, 'Sajek Valley Clouds Tour', 'sajek.jpg', '2026-05-10', '3 Days', 25, 13, '2026-04-24 17:01:30', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(4, 'Saint Martin Island Beach Trip', 'saintmartin.jpg', '2026-05-15', '2 Days', 20, 10, '2026-04-24 17:01:30', 'Saintmartin', 0, '', '', '', '', '', '', '', '', ''),
(5, 'Bandarban Premium Adventure', 'bandarban.jpg', '2026-05-20', '3 Days', 18, 16, '2026-04-24 17:01:30', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `trip_bookings`
--

CREATE TABLE `trip_bookings` (
  `id` int(11) NOT NULL,
  `trip_id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `persons` int(11) DEFAULT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `advance` decimal(10,2) DEFAULT 0.00,
  `due` decimal(10,2) DEFAULT 0.00,
  `discount` decimal(10,2) DEFAULT 0.00,
  `payment_method` varchar(50) DEFAULT NULL,
  `confirmed_by` varchar(150) DEFAULT NULL,
  `note` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `trip_bookings`
--

INSERT INTO `trip_bookings` (`id`, `trip_id`, `name`, `persons`, `mobile`, `created_at`, `status`, `advance`, `due`, `discount`, `payment_method`, `confirmed_by`, `note`) VALUES
(1, 1, 'Nuro', 2, ' 01800000000', '2026-04-27 10:14:57', 'Pending', 0.00, 0.00, 0.00, NULL, NULL, NULL),
(2, 1, 'Empire Nafiz', 2, '01819018438', '2026-04-27 10:15:32', 'Approved', 6000.00, 3300.00, 700.00, 'Cash', 'alistu987@gmail.com', 'testing note'),
(3, 1, 'test', 2, '01858053579', '2026-04-27 10:21:21', 'Approved', 0.00, 0.00, 0.00, NULL, NULL, NULL),
(4, 1, 'test', 2, '01858053579', '2026-04-27 10:21:22', 'Approved', 0.00, 0.00, 0.00, NULL, NULL, NULL),
(5, 5, 'Ovi', 1, '01423456786', '2026-05-07 05:50:32', 'Approved', 700.00, 0.00, 200.00, 'Bank', 'khairulkobir360@gmail.com', 'দুজন কাপল একটা রুমে থাকবে এসি'),
(6, 5, 'Ovi', 1, '01423456786', '2026-05-07 05:50:32', 'Pending', 0.00, 0.00, 0.00, NULL, NULL, NULL),
(7, 4, 'Nur', 5, '01850211813', '2026-05-07 17:12:13', 'Pending', 0.00, 0.00, 0.00, NULL, NULL, NULL),
(8, 4, 'Nur', 5, '01850211813', '2026-05-07 17:12:13', 'Approved', 100.00, 0.00, 0.00, NULL, NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `blogs`
--
ALTER TABLE `blogs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `boat_booking`
--
ALTER TABLE `boat_booking`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `boat_bookings`
--
ALTER TABLE `boat_bookings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `boat_packages`
--
ALTER TABLE `boat_packages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `boat_review`
--
ALTER TABLE `boat_review`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `destinations`
--
ALTER TABLE `destinations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `full_day_blocks`
--
ALTER TABLE `full_day_blocks`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `packages`
--
ALTER TABLE `packages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `promotions`
--
ALTER TABLE `promotions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `resorts`
--
ALTER TABLE `resorts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `resort_booking`
--
ALTER TABLE `resort_booking`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `resort_booking_rooms`
--
ALTER TABLE `resort_booking_rooms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `resort_review`
--
ALTER TABLE `resort_review`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `review_images`
--
ALTER TABLE `review_images`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `room_gallery`
--
ALTER TABLE `room_gallery`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `trips`
--
ALTER TABLE `trips`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `trip_bookings`
--
ALTER TABLE `trip_bookings`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `blogs`
--
ALTER TABLE `blogs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `boat_booking`
--
ALTER TABLE `boat_booking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `boat_bookings`
--
ALTER TABLE `boat_bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `boat_packages`
--
ALTER TABLE `boat_packages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `boat_review`
--
ALTER TABLE `boat_review`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `destinations`
--
ALTER TABLE `destinations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `full_day_blocks`
--
ALTER TABLE `full_day_blocks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `packages`
--
ALTER TABLE `packages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `promotions`
--
ALTER TABLE `promotions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `resorts`
--
ALTER TABLE `resorts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `resort_booking`
--
ALTER TABLE `resort_booking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `resort_booking_rooms`
--
ALTER TABLE `resort_booking_rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `resort_review`
--
ALTER TABLE `resort_review`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `review_images`
--
ALTER TABLE `review_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `room_gallery`
--
ALTER TABLE `room_gallery`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `trips`
--
ALTER TABLE `trips`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `trip_bookings`
--
ALTER TABLE `trip_bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
