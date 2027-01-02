-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Jan 02, 2027 at 07:47 PM
-- Server version: 8.4.7
-- PHP Version: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


-- Database: `tanacarrental`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
CREATE TABLE IF NOT EXISTS `bookings` (
  `booking_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `car_id` int NOT NULL,
  `pickup_location_id` int NOT NULL,
  `return_location_id` int NOT NULL,
  `pickup_date` date NOT NULL,
  `return_date` date NOT NULL,
  `rental_days` int NOT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `location_fee` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(10,2) NOT NULL,
  `booking_status` enum('pending','confirmed','rejected','cancelled','completed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `pickup_time` time DEFAULT NULL,
  `return_time` time DEFAULT NULL,
  `rejection_reason` text COLLATE utf8mb4_unicode_ci,
  `cancellation_reason` text COLLATE utf8mb4_unicode_ci,
  `vehicle_condition` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`booking_id`),
  KEY `fk_bookings_users` (`user_id`),
  KEY `fk_bookings_cars` (`car_id`),
  KEY `fk_bookings_pickup` (`pickup_location_id`),
  KEY `fk_bookings_return` (`return_location_id`)
) ENGINE=MyISAM AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`booking_id`, `user_id`, `car_id`, `pickup_location_id`, `return_location_id`, `pickup_date`, `return_date`, `rental_days`, `daily_rate`, `location_fee`, `total_amount`, `booking_status`, `created_at`, `pickup_time`, `return_time`, `rejection_reason`, `cancellation_reason`, `vehicle_condition`) VALUES
(1, 2, 1, 1, 2, '2026-12-29', '2027-01-13', 15, 1800.00, 400.00, 27400.00, 'completed', '2026-12-29 00:33:45', '09:00:00', '09:00:00', NULL, NULL, 'good condition'),
(2, 2, 1, 2, 1, '2026-12-29', '2027-01-01', 3, 1800.00, 400.00, 5800.00, 'cancelled', '2026-12-29 00:40:55', '09:00:00', '09:00:00', NULL, NULL, NULL),
(3, 2, 11, 1, 1, '2026-12-29', '2027-01-01', 3, 4500.00, 0.00, 13500.00, 'pending', '2026-12-29 01:01:19', '09:00:00', '09:00:00', NULL, NULL, NULL),
(4, 2, 1, 2, 1, '2026-12-29', '2027-01-01', 3, 1800.00, 400.00, 5800.00, 'cancelled', '2026-12-29 04:42:42', '09:00:00', '09:00:00', NULL, NULL, NULL),
(5, 2, 19, 2, 1, '2026-12-29', '2027-01-01', 3, 4500.00, 400.00, 13900.00, 'cancelled', '2026-12-29 07:10:23', '09:00:00', '09:00:00', NULL, NULL, NULL),
(6, 2, 11, 1, 1, '2026-12-29', '2027-01-01', 3, 4500.00, 0.00, 13500.00, 'pending', '2026-12-29 08:06:38', '09:00:00', '09:00:00', NULL, NULL, NULL),
(7, 2, 11, 1, 1, '2026-12-29', '2027-01-01', 3, 4500.00, 0.00, 13500.00, 'cancelled', '2026-12-29 08:07:26', '09:00:00', '09:00:00', NULL, NULL, NULL),
(8, 1, 19, 1, 1, '2026-12-29', '2027-01-01', 3, 4500.00, 0.00, 13500.00, 'rejected', '2026-12-29 08:10:26', '09:00:00', '09:00:00', 'rented', NULL, NULL),
(9, 6, 19, 1, 1, '2026-12-29', '2027-01-01', 3, 4500.00, 0.00, 13500.00, 'pending', '2026-12-29 08:33:23', '09:00:00', '09:00:00', NULL, NULL, NULL),
(10, 6, 19, 1, 1, '2026-12-29', '2027-01-01', 3, 4500.00, 0.00, 13500.00, 'confirmed', '2026-12-29 08:44:32', '09:00:00', '09:00:00', NULL, NULL, NULL),
(11, 6, 11, 1, 1, '2026-12-29', '2027-01-01', 3, 4500.00, 0.00, 13500.00, 'confirmed', '2026-12-29 08:45:33', '09:00:00', '09:00:00', NULL, NULL, NULL),
(12, 6, 11, 1, 1, '2026-12-29', '2027-01-01', 3, 4500.00, 0.00, 13500.00, 'confirmed', '2026-12-29 08:45:41', '09:00:00', '09:00:00', NULL, NULL, NULL),
(13, 2, 20, 2, 1, '2026-12-29', '2027-01-01', 3, 4000.00, 400.00, 12400.00, 'cancelled', '2026-12-29 19:10:13', '09:00:00', '09:00:00', NULL, NULL, NULL),
(14, 2, 9, 1, 1, '2026-12-29', '2027-01-01', 3, 5000.00, 0.00, 15000.00, 'cancelled', '2026-12-29 22:55:32', '09:00:00', '09:00:00', NULL, NULL, NULL),
(15, 1, 19, 1, 1, '2026-12-30', '2027-01-02', 3, 4500.00, 0.00, 13500.00, 'completed', '2026-12-30 00:46:46', '09:00:00', '09:00:00', NULL, NULL, 'GOOD'),
(16, 9, 20, 2, 2, '2026-12-31', '2027-01-03', 3, 4000.00, 800.00, 12800.00, 'completed', '2026-12-31 18:23:29', '09:00:00', '09:00:00', NULL, NULL, 'bad condition'),
(17, 1, 11, 1, 1, '2027-01-01', '2027-01-04', 3, 4500.00, 0.00, 13500.00, 'completed', '2027-01-01 23:08:26', '09:00:00', '09:00:00', NULL, NULL, 'good'),
(18, 1, 20, 2, 1, '2027-01-02', '2027-01-05', 3, 4000.00, 400.00, 12400.00, 'confirmed', '2027-01-02 07:25:12', '09:00:00', '09:00:00', NULL, NULL, NULL),
(19, 1, 20, 1, 1, '2027-01-14', '2027-01-22', 8, 4000.00, 0.00, 32000.00, 'confirmed', '2027-01-02 07:53:03', '09:00:00', '09:00:00', NULL, NULL, NULL),
(20, 1, 19, 1, 1, '2027-01-02', '2027-01-05', 3, 4500.00, 0.00, 13500.00, 'cancelled', '2027-01-02 07:58:39', '09:00:00', '09:00:00', NULL, 'long day', NULL),
(21, 1, 15, 1, 1, '2027-01-02', '2027-01-05', 3, 6500.00, 0.00, 19500.00, 'completed', '2027-01-02 08:21:48', '09:00:00', '09:00:00', NULL, NULL, 'good'),
(22, 1, 19, 1, 1, '2027-01-02', '2027-01-05', 3, 4500.00, 0.00, 13500.00, 'pending', '2027-01-02 08:53:36', '09:00:00', '09:00:00', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `cars`
--

DROP TABLE IF EXISTS `cars`;
CREATE TABLE IF NOT EXISTS `cars` (
  `car_id` int NOT NULL AUTO_INCREMENT,
  `brand` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `plate_number` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `year` year NOT NULL,
  `category_id` int NOT NULL,
  `transmission` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fuel_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `seating_capacity` int NOT NULL,
  `price_per_day` decimal(10,2) NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `availability_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'available',
  `featured` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`car_id`),
  UNIQUE KEY `unique_plate_number` (`plate_number`),
  KEY `fk_cars_categories` (`category_id`)
) ENGINE=MyISAM AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cars`
--

INSERT INTO `cars` (`car_id`, `brand`, `model`, `plate_number`, `year`, `category_id`, `transmission`, `fuel_type`, `seating_capacity`, `price_per_day`, `description`, `image`, `availability_status`, `featured`, `created_at`) VALUES
(1, 'Toyota', 'Vitz', 'AA-12345', '2004', 6, 'Automatic', 'Petrol', 5, 1800.00, 'Compact and economical car suitable for everyday city travel.', 'images/cars/toyota-vitz-2004.jpg', 'available', 1, '2026-12-27 07:26:26'),
(2, 'Toyota', 'Yaris', 'AA-23456', '2010', 6, 'Automatic', 'Petrol', 5, 2000.00, 'Fuel-efficient compact car offering comfortable everyday transportation.', 'images/cars/toyota-yaris-2010.jpg', 'available', 0, '2026-12-27 07:26:26'),
(3, 'Toyota', 'Corolla', 'AA-34567', '2007', 1, 'Manual', 'Petrol', 5, 2500.00, 'Reliable sedan suitable for city driving and longer journeys.', 'images/cars/toyota-corolla-2007.jpg', 'available', 0, '2026-12-27 07:26:26'),
(4, 'Toyota', 'Platz', 'AA-45678', '2003', 6, 'Automatic', 'Petrol', 5, 1800.00, 'Practical compact sedan suitable for affordable daily travel.', 'images/cars/toyota-platz-2003.jpg', 'available', 0, '2026-12-27 07:26:26'),
(5, 'Suzuki', 'Dzire', 'AA-56789', '2020', 1, 'Manual', 'Petrol', 5, 2500.00, 'Modern compact sedan offering comfortable and economical transportation.', 'images/cars/suzuki-dzire-2020.jpg', 'available', 0, '2026-12-27 07:26:26'),
(6, 'Suzuki', 'Swift', 'AA-67890', '2015', 6, 'Manual', 'Petrol', 5, 2400.00, 'Compact hatchback suitable for convenient city transportation.', 'images/cars/suzuki-swift-2015.jpg', 'available', 0, '2026-12-27 07:26:26'),
(7, 'Hyundai', 'Accent', 'AA-78901', '2012', 1, 'Manual', 'Petrol', 5, 2300.00, 'Comfortable sedan suitable for everyday transportation.', 'images/cars/hyundai-accent-2012.jpg', 'available', 0, '2026-12-27 07:26:26'),
(8, 'Hyundai', 'Avante', 'AA-89012', '2011', 1, 'Automatic', 'Petrol', 5, 2500.00, 'Stylish sedan offering comfortable passenger transportation.', 'images/cars/hyundai-avante-2011.jpg', 'available', 0, '2026-12-27 07:26:26'),
(9, 'Hyundai', 'Tucson', 'AA-90123', '2020', 2, 'Automatic', 'Petrol', 5, 5000.00, 'Modern SUV suitable for city driving and longer road trips.', 'images/cars/hyundai-tucson-2020.jpg', 'available', 0, '2026-12-27 07:26:26'),
(10, 'Hyundai', 'Creta', 'AA-11234', '2019', 7, 'Automatic', 'Petrol', 5, 4200.00, 'Compact SUV offering a practical combination of comfort and versatility.', 'images/cars/hyundai-creta-2019.jpg', 'available', 0, '2026-12-27 07:26:26'),
(11, 'Toyota', 'RAV4', 'AA-22345', '2013', 2, 'Automatic', 'Petrol', 5, 4500.00, 'Versatile SUV suitable for city travel and different road conditions.', 'images/cars/toyota-rav4-2013.jpg', 'available', 1, '2026-12-27 07:26:26'),
(12, 'Toyota', 'C-HR', 'AA-33456', '2019', 7, 'Automatic', 'Petrol', 5, 4500.00, 'Modern compact SUV with distinctive styling and comfortable seating.', 'images/cars/toyota-chr-2019.jpg', 'available', 0, '2026-12-27 07:26:26'),
(13, 'Toyota', 'Hilux', 'AA-44567', '2014', 4, 'Manual', 'Diesel', 5, 5500.00, 'Durable pickup suitable for transportation and utility purposes.', 'images/cars/toyota-hilux-2014.jpg', 'available', 0, '2026-12-27 07:26:26'),
(14, 'Toyota', 'Land Cruiser Prado', 'AA-55678', '2018', 8, 'Automatic', 'Diesel', 7, 8500.00, 'Premium SUV offering spacious seating and comfortable travel.', 'images/cars/toyota-land-cruiser-prado-2018.jpg', 'available', 1, '2026-12-27 07:26:26'),
(15, 'Toyota', 'Land Cruiser', 'AA-66789', '2005', 8, 'Automatic', 'Diesel', 7, 6500.00, 'Large luxury SUV suitable for comfortable long-distance journeys.', 'images/cars/toyota-land-cruiser-2005.jpg', 'available', 0, '2026-12-27 07:26:26'),
(16, 'Toyota', 'Hiace', 'AA-77890', '2004', 3, 'Manual', 'Diesel', 12, 4500.00, 'Passenger van suitable for group transportation.', 'images/cars/toyota-hiace-2004.jpg', 'rented', 0, '2026-12-27 07:26:26'),
(17, 'Nissan', 'X-Trail', 'AA-88901', '2015', 2, 'Automatic', 'Petrol', 5, 4000.00, 'Practical SUV suitable for family trips and everyday transportation.', 'images/cars/nissan-x-trail-2015.jpg', 'available', 0, '2026-12-27 07:26:26'),
(18, 'Toyota', 'Hiace', 'AA-99012', '2019', 3, 'Manual', 'Diesel', 14, 6000.00, 'Spacious passenger van suitable for group travel.', 'images/cars/toyota-hiace-2019.jpg', 'available', 1, '2026-12-27 07:26:26'),
(19, 'Mitsubishi', 'L200', 'AA-10123', '2002', 4, 'Manual', 'Diesel', 5, 4500.00, 'Utility pickup suitable for cargo transportation and everyday work.', 'images/cars/mitsubishi-l200-2002.jpg', 'available', 0, '2026-12-27 07:26:26'),
(20, 'Toyota', 'Rush', 'AA-21234', '2019', 2, 'Automatic', 'Petrol', 7, 4000.00, 'Compact family SUV offering flexible passenger seating.', 'images/cars/toyota-rush-2019.jpg', 'rented', 0, '2026-12-27 07:26:26');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
CREATE TABLE IF NOT EXISTS `categories` (
  `category_id` int NOT NULL AUTO_INCREMENT,
  `category_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `category_name` (`category_name`)
) ENGINE=MyISAM AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `description`, `created_at`) VALUES
(1, 'Sedan', 'Comfortable passenger cars for everyday travel.', '2026-12-27 06:50:21'),
(2, 'SUV', 'Sport utility vehicles suitable for different road conditions.', '2026-12-27 06:50:21'),
(3, 'Van', 'Vehicles offering flexible passenger and cargo space.', '2026-12-27 06:50:21'),
(4, 'Pickup', 'Vehicles designed for passenger and cargo transportation.', '2026-12-27 06:50:21'),
(5, 'Minibus', 'Vehicles designed to transport multiple passengers.', '2026-12-27 06:50:21'),
(6, 'Economy', 'Affordable and fuel-efficient cars for everyday travel.', '2026-12-27 07:08:45'),
(7, 'Compact SUV', 'Compact sport utility vehicles suitable for city and highway travel.', '2026-12-27 07:08:45'),
(8, 'Luxury SUV', 'Premium sport utility vehicles offering comfort and advanced features.', '2026-12-27 07:08:45');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

DROP TABLE IF EXISTS `contact_messages`;
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `message_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('new','read','replied') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`message_id`),
  KEY `fk_messages_users` (`user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`message_id`, `user_id`, `full_name`, `email`, `subject`, `message`, `status`, `created_at`) VALUES
(1, 2, 'Biniyam Desalegn', 'biniyamd746@gmail.com', 'Other', 'good work', 'read', '2026-12-29 05:28:11'),
(2, 2, 'abebe', 'abebe@gmail.com', 'Payment Questions', 'how to pay', 'read', '2026-12-29 05:43:50'),
(3, NULL, 'selihom', 'selihom@gmail.com', 'Other', 'good work', 'read', '2026-12-31 18:21:45'),
(4, NULL, 'Biniyam Desalegn', 'dbiniyam509@gmail.com', 'Payment Questions', 'how to pay', 'read', '2027-01-02 07:07:52'),
(5, 1, 'Biniyam Desalegn', 'biniyamd746@gmail.com', 'Car Rental Information', 'rented', 'read', '2027-01-02 08:47:45');



---
-- Table structure for table `locations`
--

DROP TABLE IF EXISTS `locations`;
CREATE TABLE IF NOT EXISTS `locations` (
  `location_id` int NOT NULL AUTO_INCREMENT,
  `location_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `additional_fee` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`location_id`),
  UNIQUE KEY `location_name` (`location_name`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `locations`
--

INSERT INTO `locations` (`location_id`, `location_name`, `address`, `additional_fee`, `status`, `created_at`) VALUES
(1, 'Company Office (Poly Road)', 'Poly Road, Bahir Dar, Ethiopia', 0.00, 'active', '2026-12-27 06:54:05'),
(2, 'Bahir Dar Airport', 'Bahir Dar Airport, Bahir Dar, Ethiopia', 400.00, 'active', '2026-12-27 06:54:05');



--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` int NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('customer','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'customer',
  `status` enum('active','blocked') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `phone`, `password`, `role`, `status`, `created_at`) VALUES
(1, 'abebe', 'abebe@gmail.com', '0972058707', '$2y$10$x2pfxWSnPicgK8bEwsdr6uzmdkzIQyxn6WrgLQrk/975cuAXc6tKS', 'customer', 'active', '2026-12-28 23:36:50'),
(2, 'biniyam abel', 'biniyamd746@gmail.com', '0933020099', '$2y$10$7x5GbUycqpMUBOWgMLUwpuYZkch/2duBSgDLeJk7LE8WFMuA6vlqa', 'customer', 'blocked', '2026-12-28 23:50:56'),
(3, 'yirgalem', 'yirga@gmail.com', '0909239837', '$2y$10$5rPYMKkk5LFsxN.mp3lJiektvt1nuyyGOpyz37SZxe.55WMt1XVGa', 'customer', 'active', '2026-12-29 04:44:30'),
(4, 'bereket', 'bereket@gmail.com', '0933020099', '$2y$10$qn7.s/JogIzxnKflMx1kyu8D60fTHGnEW.1h4nJmTZhLSdWCMvuAe', 'customer', 'blocked', '2026-12-29 08:20:08'),
(5, 'abiy', 'abiy@gmail.com', '0933234322', '$2y$10$..mkiLhMRt3bTB1P8Ku1vemlh1Quys01pfdFbMGrKwC.Um3FwG4.2', 'customer', 'active', '2026-12-29 08:26:33'),
(6, 'alemu', 'alemu@gmail.com', '0933020099', '$2y$10$zWgDs6t2n/hep/kvrwVate07lZiPQlH35xWsrQcC2yuAgodJx5O4.', 'customer', 'blocked', '2026-12-29 08:33:10'),
(7, 'kebede', 'kebede@gmail.com', '0978654312', '$2y$10$5iWifQw0sUlWOmMkEK2s5OEFR4fsmkbsL5GvOWh9Db0lAY2h4CP/O', 'customer', 'active', '2026-12-29 08:49:04'),
(8, 'Administrator', 'admin@gmail.com', '0933020099', '$2y$10$qtNiEAPakvqpM7PfWej1x.CbTZ4MLvcUcmzapVoV1S9HwBGJeHn2e', 'admin', 'active', '2026-12-30 19:59:57'),
(9, 'selihom Asefa', 'selihom@gmail.com', '0972058707', '$2y$10$9IH1t8cs5HsHpGjyf6a7A.A0QXFBhb5sxfQtg.AWeqAHd9AArmbcu', 'customer', 'active', '2026-12-31 18:22:46');


--
-- Table structure for table `wishlists`
--

DROP TABLE IF EXISTS `wishlists`;
CREATE TABLE IF NOT EXISTS `wishlists` (
  `wishlist_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `car_id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`wishlist_id`),
  UNIQUE KEY `unique_user_car` (`user_id`,`car_id`),
  KEY `fk_wishlists_cars` (`car_id`)
) ENGINE=MyISAM AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `wishlists`
--

INSERT INTO `wishlists` (`wishlist_id`, `user_id`, `car_id`, `created_at`) VALUES
(48, 9, 21, '2026-12-31 18:23:02');
COMMIT;

