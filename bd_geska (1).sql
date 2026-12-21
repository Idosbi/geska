-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Dec 21, 2026 at 11:42 AM
-- Server version: 8.3.0
-- PHP Version: 8.2.18

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `bd_geska`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_actions`
--

DROP TABLE IF EXISTS `admin_actions`;
CREATE TABLE IF NOT EXISTS `admin_actions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` bigint UNSIGNED DEFAULT NULL,
  `admin_email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `details` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `admin_actions_admin_id_foreign` (`admin_id`),
  KEY `admin_actions_action_index` (`action`),
  KEY `admin_actions_created_at_index` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=153 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_actions`
--

INSERT INTO `admin_actions` (`id`, `admin_id`, `admin_email`, `action`, `subject`, `details`, `created_at`) VALUES
(81, 1, 'admin@geska.test', 'report.message_deleted', 'Message de Issa Sawadogo (trouveur@geska.test)', 'merci beaucoup vous êtes ou ?', '2026-10-01 19:10:38'),
(122, 1, 'admin@geska.test', 'deletion.approved', 'Salif Kaboré (salif.kabore@example.com)', NULL, '2026-10-01 21:04:55');

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('geska-cache-1b6453892473a467d07372d45eb05abc2031647a', 'i:4;', 1790881775),
('geska-cache-1b6453892473a467d07372d45eb05abc2031647a:timer', 'i:1790881775;', 1790881775),
('geska-cache-5c785c036466adea360111aa28563bfd556b5fba', 'i:1;', 1790871801),
('geska-cache-5c785c036466adea360111aa28563bfd556b5fba:timer', 'i:1790871801;', 1790871801),
('geska-cache-8f2320546ec3dfda76ca84d02cb53a812bf3063e', 'i:1;', 1790870326),
('geska-cache-8f2320546ec3dfda76ca84d02cb53a812bf3063e:timer', 'i:1790870326;', 1790870326),
('geska-cache-a503e6ee430d06e5acf8b45cd406318911976a7c', 'i:1;', 1790886437),
('geska-cache-a503e6ee430d06e5acf8b45cd406318911976a7c:timer', 'i:1790886437;', 1790886437),
('geska-cache-ac3478d69a3c81fa62e60f5c3696165a4e5e6ac4', 'i:1;', 1790888838),
('geska-cache-ac3478d69a3c81fa62e60f5c3696165a4e5e6ac4:timer', 'i:1790888838;', 1790888838),
('geska-cache-check-number1b4a364f76e9fa8073516100ed65590c50a6d5e9', 'i:1;', 1791643155),
('geska-cache-check-number1b4a364f76e9fa8073516100ed65590c50a6d5e9:timer', 'i:1791643155;', 1791643155),
('geska-cache-check-numberac3478d69a3c81fa62e60f5c3696165a4e5e6ac4', 'i:5;', 1790890341),
('geska-cache-check-numberac3478d69a3c81fa62e60f5c3696165a4e5e6ac4:timer', 'i:1790890341;', 1790890341),
('geska-cache-contact-declaranta9334987ece78b6fe8bf130ef00b74847c1d3da6', 'i:1;', 1792592496),
('geska-cache-contact-declaranta9334987ece78b6fe8bf130ef00b74847c1d3da6:timer', 'i:1792592496;', 1792592496),
('geska-cache-contact-declarantac3478d69a3c81fa62e60f5c3696165a4e5e6ac4', 'i:1;', 1790890912),
('geska-cache-contact-declarantac3478d69a3c81fa62e60f5c3696165a4e5e6ac4:timer', 'i:1790890912;', 1790890912),
('geska-cache-geoip:838c4c2573848f58e74332341a7ca6bc5cd86a8aec7d644137d53b4d597f10f5', 's:8:\"San Jose\";', 1790962923),
('geska-cache-geoip:913cc07ad080644d53bbbb9caa56d6cb9b5c57a87b255bfd05bbd0ed7c4560ae', 's:8:\"Freetown\";', 1790962922),
('geska-cache-geska.settings', 'a:0:{}', 2106229253),
('geska-cache-nakelsem@geska.test|192.168.1.66', 'i:1;', 1790966993),
('geska-cache-nakelsem@geska.test|192.168.1.66:timer', 'i:1790966993;', 1790966993),
('geska-cache-reply1b6453892473a467d07372d45eb05abc2031647a', 'i:1;', 1790891028),
('geska-cache-reply1b6453892473a467d07372d45eb05abc2031647a:timer', 'i:1790891028;', 1790891028),
('geska-cache-replyac3478d69a3c81fa62e60f5c3696165a4e5e6ac4', 'i:2;', 1790890932),
('geska-cache-replyac3478d69a3c81fa62e60f5c3696165a4e5e6ac4:timer', 'i:1790890932;', 1790890932),
('geska-cache-user@geska.test|192.168.1.76', 'i:1;', 1791642532),
('geska-cache-user@geska.test|192.168.1.76:timer', 'i:1791642532;', 1791642532),
('geska-cache-verify38ba3e8831aefb47753f6b3523f64566f5520302', 'i:1;', 1790940777),
('geska-cache-verify38ba3e8831aefb47753f6b3523f64566f5520302:timer', 'i:1790940777;', 1790940777),
('geska-cache-verify9405b751f7c20dc32105ee7fc080f8e362732dd1', 'i:1;', 1791642737),
('geska-cache-verify9405b751f7c20dc32105ee7fc080f8e362732dd1:timer', 'i:1791642737;', 1791642737);

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

DROP TABLE IF EXISTS `contact_messages`;
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `declaration_id` bigint UNSIGNED DEFAULT NULL,
  `parent_id` bigint UNSIGNED DEFAULT NULL,
  `sender_id` bigint UNSIGNED DEFAULT NULL,
  `sender_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sender_email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `reported_at` timestamp NULL DEFAULT NULL,
  `report_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `report_handled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `contact_messages_declaration_id_foreign` (`declaration_id`),
  KEY `contact_messages_sender_id_foreign` (`sender_id`),
  KEY `contact_messages_reported_at_index` (`reported_at`),
  KEY `contact_messages_parent_id_foreign` (`parent_id`)
) ENGINE=InnoDB AUTO_INCREMENT=113 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`id`, `declaration_id`, `parent_id`, `sender_id`, `sender_name`, `sender_email`, `subject`, `message`, `read_at`, `reported_at`, `report_reason`, `report_handled_at`, `created_at`, `updated_at`) VALUES
(1, 5, NULL, NULL, 'Moussa Traoré', 'moussa.traore@example.com', NULL, 'Bonjour, je pense que c\'est mon ordinateur : il a un autocollant GesKa sur le capot. Comment puis-je le récupérer ?', '2026-10-01 18:53:45', NULL, NULL, NULL, '2026-09-30 20:24:35', '2026-10-01 18:53:45'),
(2, NULL, NULL, NULL, 'Mariam Zongo', 'mariam.zongo@example.com', 'Partenariat avec un marché', 'Bonjour, je gère un point de collecte d\'objets trouvés au marché de Rood Woko. Comment pouvons-nous travailler avec GesKa ?', NULL, NULL, NULL, NULL, '2026-09-30 20:24:36', '2026-09-30 20:24:36'),
(8, 10, NULL, 4, 'Awa Ouédraogo', 'citoyen@geska.test', NULL, 'merci beaucoup', '2026-10-02 11:33:28', NULL, NULL, NULL, '2026-10-01 17:03:13', '2026-10-02 11:33:28'),
(55, 10, 8, 4, 'Awa Ouédraogo', 'citoyen@geska.test', NULL, 'pas de quoi', '2026-10-02 11:33:28', NULL, NULL, NULL, '2026-10-01 18:59:35', '2026-10-02 11:33:28'),
(56, 121, NULL, 4, 'Awa Ouédraogo', 'citoyen@geska.test', NULL, 'J\'ai ce téléphone avec moi actuellement', '2026-10-01 19:01:23', NULL, NULL, NULL, '2026-10-01 19:01:13', '2026-10-01 19:01:23'),
(57, 121, 56, 5, 'Issa Sawadogo', 'trouveur@geska.test', NULL, 'Ehh Dieu merci. Vous êtes dans quel quartier', '2026-10-01 19:01:46', NULL, NULL, NULL, '2026-10-01 19:01:37', '2026-10-01 19:01:46'),
(58, 121, 56, 4, 'Awa Ouédraogo', 'citoyen@geska.test', NULL, 'écrivez moi sur le 777741777', '2026-10-01 19:02:06', NULL, NULL, NULL, '2026-10-01 19:02:01', '2026-10-01 19:02:06'),
(59, 121, NULL, 4, 'Awa Ouédraogo', 'citoyen@geska.test', NULL, 'j\'ai le telephone', '2026-10-01 19:04:24', NULL, NULL, NULL, '2026-10-01 19:04:18', '2026-10-01 19:04:24'),
(108, 1, NULL, 5, 'Issa Sawadogo', 'trouveur@geska.test', NULL, 'c\'est pour moi', '2026-10-01 21:33:35', NULL, NULL, NULL, '2026-10-01 21:31:52', '2026-10-01 21:33:35'),
(109, 1, 108, 5, 'Issa Sawadogo', 'trouveur@geska.test', NULL, 'hello', '2026-10-01 21:33:35', NULL, NULL, NULL, '2026-10-01 21:32:12', '2026-10-01 21:33:35'),
(110, 1, 108, 4, 'Awa Ouédraogo', 'citoyen@geska.test', NULL, 'ah bon tu es sur', '2026-10-01 21:34:03', NULL, NULL, NULL, '2026-10-01 21:33:48', '2026-10-01 21:34:03'),
(111, 1, 108, 5, 'Issa Sawadogo', 'trouveur@geska.test', NULL, 'oui oui', '2026-10-01 21:34:15', NULL, NULL, NULL, '2026-10-01 21:34:11', '2026-10-01 21:34:15'),
(112, 121, NULL, 52, 'Belem NAKELSE', 'nakelsem@geska.bf', NULL, 'hello\r\nj\'ai ton phone en main, on fait comment?', '2026-10-21 14:38:28', NULL, NULL, NULL, '2026-10-21 14:11:36', '2026-10-21 14:38:28');

-- --------------------------------------------------------

--
-- Table structure for table `declarations`
--

DROP TABLE IF EXISTS `declarations`;
CREATE TABLE IF NOT EXISTS `declarations` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint UNSIGNED NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_document_type` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `brand` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `model` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `identifier` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `photo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `location` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `event_date` date DEFAULT NULL,
  `is_official` tinyint(1) NOT NULL DEFAULT '0',
  `mine_declaration_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deletion_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `declarations_mine_declaration_id_foreign` (`mine_declaration_id`),
  KEY `declarations_type_status_index` (`type`,`status`),
  KEY `declarations_user_id_type_index` (`user_id`,`type`),
  KEY `declarations_category_identifier_index` (`category`,`identifier`)
) ENGINE=InnoDB AUTO_INCREMENT=411 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `declarations`
--

INSERT INTO `declarations` (`id`, `user_id`, `type`, `category`, `id_document_type`, `status`, `title`, `brand`, `model`, `identifier`, `description`, `photo_path`, `city`, `location`, `event_date`, `is_official`, `mine_declaration_id`, `created_at`, `updated_at`, `deleted_at`, `deletion_reason`) VALUES
(1, 4, 'mine', 'phone', NULL, 'lost', 'Tecno Camon 40 Pro', 'Tecno', 'Camon 40 Pro', '3562211731845545', 'Dolor quia nulla unde sequi in saepe quae.', 'declarations/exemple-preuve.svg', NULL, NULL, NULL, 0, NULL, '2026-09-30 20:24:35', '2026-10-10 14:30:39', NULL, NULL),
(2, 4, 'mine', 'computer', NULL, 'owned', 'HP ProBook 450', 'HP', 'ProBook 450', '78:5A:E7:22:20:17', 'Quaerat rerum perspiciatis error sed soluta commodi dolorem.', 'declarations/exemple-preuve.svg', NULL, NULL, NULL, 0, NULL, '2026-09-30 20:24:35', '2026-09-30 20:24:35', NULL, NULL),
(3, 4, 'lost', 'phone', NULL, 'returned', 'Apple iPhone 13', 'Apple', 'iPhone 13', '3539225154904361', 'Iure occaecati molestias ipsam non beatae et quibusdam.', NULL, 'Koudougou', 'Université Joseph Ki-Zerbo', '2026-08-20', 0, NULL, '2026-09-30 20:24:35', '2026-10-01 10:11:03', NULL, NULL),
(4, 4, 'lost', 'id_document', 'cnib', 'searching', 'CNIB', NULL, NULL, 'Q018535124', NULL, NULL, 'Koudougou', 'Gare routière', '2026-08-01', 0, NULL, '2026-09-30 20:24:35', '2026-09-30 20:24:35', NULL, NULL),
(5, 4, 'found', 'computer', NULL, 'found', 'Dell Latitude E7470', 'Dell', 'Latitude E7470', 'C9:C2:80:2E:B8:01', 'Veniam illo ut cumque corporis consectetur minima laboriosam dicta.', NULL, 'Kaya', 'Gare routière', '2026-08-30', 0, NULL, '2026-09-30 20:24:35', '2026-09-30 20:24:35', NULL, NULL),
(6, 5, 'found', 'phone', NULL, 'returned', 'Apple', 'Apple', NULL, '3539225154904361', 'Facere sit nulla nesciunt ipsa.', NULL, 'Ouagadougou', 'Marché de Rood Woko', '2026-09-15', 0, NULL, '2026-09-30 20:24:35', '2026-10-01 10:11:03', NULL, NULL),
(7, 2, 'found', 'id_document', 'passport', 'found', 'Passeport', NULL, NULL, 'A261052312', NULL, NULL, 'Tenkodogo', 'Grand Marché', '2026-09-04', 1, NULL, '2026-09-30 20:24:35', '2026-09-30 20:24:35', NULL, NULL),
(8, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'I225072999', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-08-05', 1, NULL, '2026-09-03 08:03:02', '2026-09-30 20:24:35', NULL, NULL),
(9, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'A072523837', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-14', 1, NULL, '2026-09-09 22:14:39', '2026-09-30 20:24:35', NULL, NULL),
(10, 2, 'found', 'id_document', 'cnib', 'returned', 'CNIB', NULL, NULL, 'C094983768', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-11', 1, NULL, '2026-09-29 01:59:02', '2026-10-01 17:03:13', NULL, NULL),
(11, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'L397956855', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-25', 1, NULL, '2026-09-23 08:38:19', '2026-09-30 20:24:35', NULL, NULL),
(12, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'B448232334', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-08-08', 1, NULL, '2026-09-09 22:00:16', '2026-09-30 20:24:35', NULL, NULL),
(13, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'K893860290', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-15', 1, NULL, '2026-09-07 19:28:33', '2026-09-30 20:24:35', NULL, NULL),
(14, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'D789677884', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-08-28', 1, NULL, '2026-09-13 12:38:22', '2026-09-30 20:24:35', NULL, NULL),
(15, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'K490371737', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-08-23', 1, NULL, '2026-09-08 19:54:11', '2026-09-30 20:24:35', NULL, NULL),
(16, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'C752221649', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-14', 1, NULL, '2026-09-10 09:25:18', '2026-09-30 20:24:35', NULL, NULL),
(17, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'R254614175', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-15', 1, NULL, '2026-09-27 13:06:49', '2026-09-30 20:24:35', NULL, NULL),
(18, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'J839667027', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-27', 1, NULL, '2026-09-14 00:38:53', '2026-09-30 20:24:35', NULL, NULL),
(19, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'V854093846', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-08-04', 1, NULL, '2026-09-16 22:56:18', '2026-09-30 20:24:35', NULL, NULL),
(20, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'J906107991', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-16', 1, NULL, '2026-09-28 03:40:13', '2026-09-30 20:24:35', NULL, NULL),
(21, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'M937956845', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-20', 1, NULL, '2026-09-28 11:52:13', '2026-09-30 20:24:35', NULL, NULL),
(22, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'A558213326', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-03', 1, NULL, '2026-09-06 12:49:13', '2026-09-30 20:24:35', NULL, NULL),
(23, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'W106585550', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-11', 1, NULL, '2026-09-28 13:30:32', '2026-09-30 20:24:35', NULL, NULL),
(24, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'B108478235', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-26', 1, NULL, '2026-09-05 05:47:18', '2026-09-30 20:24:35', NULL, NULL),
(25, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'G348725687', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-05', 1, NULL, '2026-09-12 00:32:37', '2026-09-30 20:24:35', NULL, NULL),
(26, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'D445608796', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-08-07', 1, NULL, '2026-09-17 09:50:35', '2026-09-30 20:24:35', NULL, NULL),
(27, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'S161404320', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-08-03', 1, NULL, '2026-09-28 23:34:14', '2026-09-30 20:24:35', NULL, NULL),
(28, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'J104500183', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-02', 1, NULL, '2026-09-19 17:49:48', '2026-09-30 20:24:35', NULL, NULL),
(29, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'J681134039', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-25', 1, NULL, '2026-09-16 09:24:08', '2026-09-30 20:24:35', NULL, NULL),
(30, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'Q472111935', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-30', 1, NULL, '2026-09-02 13:24:53', '2026-09-30 20:24:35', NULL, NULL),
(31, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'I798661686', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-08', 1, NULL, '2026-09-17 16:33:11', '2026-09-30 20:24:35', NULL, NULL),
(32, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'R488760305', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-10', 1, NULL, '2026-09-25 02:25:07', '2026-09-30 20:24:35', NULL, NULL),
(33, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'J365052054', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-08-21', 1, NULL, '2026-09-05 02:49:49', '2026-09-30 20:24:35', NULL, NULL),
(34, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'P094474636', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-08', 1, NULL, '2026-09-21 17:16:43', '2026-09-30 20:24:35', NULL, NULL),
(35, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'Y987134264', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-08', 1, NULL, '2026-09-12 08:00:23', '2026-09-30 20:24:35', NULL, NULL),
(36, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'P435849908', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-09-17', 1, NULL, '2026-09-18 03:18:59', '2026-09-30 20:24:35', NULL, NULL),
(37, 2, 'found', 'id_document', 'cnib', 'found', 'CNIB', NULL, NULL, 'M184516382', NULL, NULL, 'Ouagadougou', 'Commissariat central', '2026-08-27', 1, NULL, '2026-09-19 14:11:10', '2026-09-30 20:24:35', NULL, NULL),
(38, 6, 'lost', 'phone', NULL, 'searching', 'Tecno Spark 10', 'Tecno', 'Spark 10', '3564558461184809', 'Ab voluptatum consequatur et qui quia sapiente aut.', NULL, 'Ziniaré', 'Gare routière', '2026-08-06', 0, NULL, '2026-09-26 04:26:15', '2026-09-30 20:24:35', NULL, NULL),
(39, 7, 'lost', 'phone', NULL, 'searching', 'Tecno Spark 10', 'Tecno', 'Spark 10', '3569005956355842', 'Vel aut numquam provident est perspiciatis dolorum quod.', NULL, 'Dori', 'Université Joseph Ki-Zerbo', '2026-08-28', 0, NULL, '2026-09-13 17:08:59', '2026-09-30 20:24:35', NULL, NULL),
(40, 8, 'lost', 'phone', NULL, 'searching', 'Tecno Spark 10', 'Tecno', 'Spark 10', '3507888071467473', 'Hic expedita sit ut odio dolorem.', NULL, 'Ouahigouya', 'Marché de Sankaryaré', '2026-08-26', 0, NULL, '2026-09-09 13:07:24', '2026-09-30 20:24:35', NULL, NULL),
(41, 9, 'lost', 'phone', NULL, 'searching', 'Apple iPhone 13', 'Apple', 'iPhone 13', '3530285161008483', 'Libero est consequatur architecto atque.', NULL, 'Tenkodogo', 'Université Joseph Ki-Zerbo', '2026-08-07', 0, NULL, '2026-09-10 07:48:35', '2026-09-30 20:24:35', NULL, NULL),
(42, 10, 'lost', 'phone', NULL, 'searching', 'Infinix Hot 30', 'Infinix', 'Hot 30', '3519383911398396', 'Minima quae repellat est quod voluptas quisquam numquam.', NULL, 'Dédougou', 'Marché de Sankaryaré', '2026-09-22', 0, NULL, '2026-09-04 15:53:22', '2026-09-30 20:24:36', NULL, NULL),
(43, 11, 'lost', 'phone', NULL, 'searching', 'Apple iPhone 13', 'Apple', 'iPhone 13', '3530270669845105', 'Praesentium qui omnis dolorem sit.', NULL, 'Tenkodogo', 'Grand Marché', '2026-08-09', 0, NULL, '2026-09-26 14:09:11', '2026-09-30 20:24:36', NULL, NULL),
(44, 12, 'lost', 'phone', NULL, 'searching', 'Apple iPhone 13', 'Apple', 'iPhone 13', '3549862256706263', 'Aut qui tenetur expedita excepturi.', NULL, 'Fada N\'Gourma', 'Marché de Sankaryaré', '2026-09-01', 0, NULL, '2026-09-11 02:34:37', '2026-09-30 20:24:36', NULL, NULL),
(45, 13, 'lost', 'phone', NULL, 'searching', 'Infinix Hot 30', 'Infinix', 'Hot 30', '3517467957319833', 'Modi quam perferendis minus praesentium et.', NULL, 'Fada N\'Gourma', 'Gare routière', '2026-09-05', 0, NULL, '2026-09-27 18:09:58', '2026-09-30 20:24:36', NULL, NULL),
(46, 14, 'found', 'phone', NULL, 'found', 'Samsung Galaxy A14', 'Samsung', 'Galaxy A14', '3535394917998812', 'Nihil rerum placeat culpa repudiandae iure ipsam nihil.', NULL, 'Ouagadougou', 'Marché de Sankaryaré', '2026-09-05', 0, NULL, '2026-09-18 13:34:26', '2026-09-30 20:24:36', NULL, NULL),
(47, 15, 'found', 'phone', NULL, 'found', 'Apple iPhone 13', 'Apple', 'iPhone 13', '3589994397282259', 'Quod dignissimos consequatur natus nihil error.', NULL, 'Kaya', 'Marché de Sankaryaré', '2026-08-02', 0, NULL, '2026-09-25 05:52:50', '2026-09-30 20:24:36', NULL, NULL),
(48, 16, 'found', 'phone', NULL, 'found', 'Apple iPhone 13', 'Apple', 'iPhone 13', '3552532478602019', 'Quia nemo consequatur fuga qui.', NULL, 'Bobo-Dioulasso', 'Grand Marché', '2026-09-02', 0, NULL, '2026-09-11 01:03:59', '2026-09-30 20:24:36', NULL, NULL),
(49, 17, 'found', 'phone', NULL, 'found', 'Samsung Galaxy A14', 'Samsung', 'Galaxy A14', '3540124739621945', 'Culpa itaque voluptatem et nemo quis ratione placeat.', NULL, 'Gaoua', 'Marché de Sankaryaré', '2026-09-21', 0, NULL, '2026-09-25 16:07:36', '2026-09-30 20:24:36', NULL, NULL),
(50, 33, 'lost', 'phone', NULL, 'returned', 'Tecno Spark 10', 'Tecno', 'Spark 10', '359876543210987', 'Ut officia dicta doloribus impedit velit non officia quam.', NULL, 'Ouagadougou', 'Université Joseph Ki-Zerbo', '2026-09-11', 0, NULL, '2026-09-30 20:24:36', '2026-09-30 20:39:14', NULL, NULL),
(51, 34, 'found', 'phone', NULL, 'returned', 'Tecno Spark 10', 'Tecno', 'Spark 10', '359876543210987', 'Sint porro omnis autem a omnis dolore aliquid.', NULL, 'Tenkodogo', 'Gare routière', '2026-09-02', 0, NULL, '2026-09-30 20:24:36', '2026-09-30 20:39:14', NULL, NULL),
(52, 5, 'lost', 'id_document', 'passport', 'searching', 'Passeport', NULL, NULL, 'C094983768', NULL, NULL, 'Ouagadougou', 'Dans la salle du Ciné Burkina', '2026-08-01', 0, NULL, '2026-10-01 10:06:39', '2026-10-01 10:06:39', NULL, NULL),
(74, 52, 'mine', 'phone', NULL, 'owned', 'Redmi Note 13 Pro', 'Redmi', 'Note 13 Pro', '869254075459647', 'Fissuré à la vitre de l\'ecran', 'declarations/tErPMRRkC3kgVVBDfiEkXoMTgmHeAbI9JpxP03Ca.webp', NULL, NULL, NULL, 0, NULL, '2026-10-01 15:54:48', '2026-10-01 15:54:48', NULL, NULL),
(104, 4, 'lost', 'id_document', 'cnib', 'returned', 'CNIB', NULL, NULL, 'C094983768', NULL, NULL, 'Ouagadougou', 'Ipsa irure necessit', '2026-08-11', 0, NULL, '2026-10-01 17:00:30', '2026-10-01 17:03:13', NULL, NULL),
(121, 5, 'lost', 'phone', NULL, 'searching', 'Redmi Note 13 Pro', 'Redmi', 'Note 13 Pro', '869254075459647', 'test', NULL, 'Ouagadougou', 'maison du peuple', '2026-09-30', 0, 229, '2026-10-01 17:32:08', '2026-10-01 19:03:55', NULL, NULL),
(229, 5, 'mine', 'phone', NULL, 'lost', 'Redmi Note 13 Pro', 'Redmi', 'Note 13 Pro', '869254075459647', 'test', 'declarations/z3OqyGRBa5EQo0wmCXK2Ydlt2HTZb44hqkabkiie.png', NULL, NULL, NULL, 0, NULL, '2026-10-01 19:03:13', '2026-10-01 19:03:55', NULL, NULL),
(409, 4, 'lost', 'phone', NULL, 'in_progress', 'Tecno Camon 40 Pro', 'Tecno', 'Camon 40 Pro', '3562211731845545', 'Dolor quia nulla unde sequi in saepe quae.', 'declarations/exemple-preuve.svg', 'Ouagadougou', 'Grand marcé  vers la gare de taxi', '2026-10-02', 0, 1, '2026-10-02 11:35:30', '2026-10-10 14:40:45', NULL, NULL),
(410, 211, 'found', 'phone', NULL, 'in_progress', 'Tecno Camon 40 Pro', 'Tecno', 'Camon 40 Pro', '3562211731845545', 'bleu', NULL, 'Ouagadougou', 'Grand marcé  vers la gare de taxi', '2026-10-10', 0, NULL, '2026-10-10 14:39:14', '2026-10-10 14:40:45', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `declaration_consultations`
--

DROP TABLE IF EXISTS `declaration_consultations`;
CREATE TABLE IF NOT EXISTS `declaration_consultations` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `declaration_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `visitor_key` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `declaration_consultations_user_id_foreign` (`user_id`),
  KEY `consultations_lookup_index` (`declaration_id`,`user_id`,`created_at`),
  KEY `consultations_visitor_index` (`declaration_id`,`visitor_key`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=94 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `declaration_consultations`
--

INSERT INTO `declaration_consultations` (`id`, `declaration_id`, `user_id`, `visitor_key`, `city`, `created_at`) VALUES
(1, 3, NULL, 'ip:ad7c8af40a6a283b5f1520cb36d61e0dc11e9cf301464e3b7974416dd04d1cae', NULL, '2026-09-30 22:03:41'),
(2, 3, NULL, 'ip:ad7c8af40a6a283b5f1520cb36d61e0dc11e9cf301464e3b7974416dd04d1cae', NULL, '2026-09-30 22:08:08'),
(3, 3, NULL, 'ip:ad7c8af40a6a283b5f1520cb36d61e0dc11e9cf301464e3b7974416dd04d1cae', NULL, '2026-10-01 01:25:14'),
(4, 3, NULL, 'ip:ad7c8af40a6a283b5f1520cb36d61e0dc11e9cf301464e3b7974416dd04d1cae', NULL, '2026-10-01 09:55:04'),
(5, 10, 5, 'user:5', NULL, '2026-10-01 10:05:34'),
(6, 4, 53, 'user:53', NULL, '2026-10-01 15:51:42'),
(7, 74, NULL, 'ip:06db3d24f9dd360906b2ae48149699bbb694fbdd2724fbe9b63f11ff355e6338', NULL, '2026-10-01 15:57:46'),
(33, 4, 5, 'user:5', NULL, '2026-10-01 17:45:21'),
(42, 121, 4, 'user:4', NULL, '2026-10-01 19:00:06'),
(43, 121, 4, 'user:4', NULL, '2026-10-01 19:01:14'),
(44, 121, 4, 'user:4', NULL, '2026-10-01 19:04:08'),
(45, 121, 4, 'user:4', NULL, '2026-10-01 19:04:19'),
(46, 1, NULL, 'ip:a335799056449a860fe18d4a6ceb3c2b5e3a2d18be55672bb79e5a9ec77ed23e', NULL, '2026-10-01 20:26:17'),
(61, 1, 5, 'user:5', NULL, '2026-10-01 21:06:18'),
(84, 1, 5, 'user:5', NULL, '2026-10-01 21:28:59'),
(85, 1, 5, 'user:5', NULL, '2026-10-01 21:29:10'),
(86, 1, 5, 'user:5', NULL, '2026-10-01 21:30:03'),
(87, 1, 5, 'user:5', NULL, '2026-10-01 21:30:04'),
(88, 1, 5, 'user:5', NULL, '2026-10-01 21:31:34'),
(89, 1, 5, 'user:5', NULL, '2026-10-01 21:31:34'),
(90, 4, NULL, 'ip:71e78be1a7627f6ebc246d83c98992be5f242672308fb58a2a3b460df4c7877f', NULL, '2026-10-02 11:31:57'),
(91, 409, NULL, 'ip:e13b18e6c74352032610a7ff2295468fe5f2ecf5cf21427f800d4726dd667fb3', NULL, '2026-10-10 14:31:17'),
(92, 121, 52, 'user:52', NULL, '2026-10-21 14:09:10'),
(93, 121, 52, 'user:52', NULL, '2026-10-21 14:11:38');

-- --------------------------------------------------------

--
-- Table structure for table `declaration_events`
--

DROP TABLE IF EXISTS `declaration_events`;
CREATE TABLE IF NOT EXISTS `declaration_events` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `declaration_id` bigint UNSIGNED NOT NULL,
  `type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `actor_id` bigint UNSIGNED DEFAULT NULL,
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `declaration_events_actor_id_foreign` (`actor_id`),
  KEY `declaration_events_declaration_id_created_at_index` (`declaration_id`,`created_at`)
) ;

--
-- Dumping data for table `declaration_events`
--

INSERT INTO `declaration_events` (`id`, `declaration_id`, `type`, `actor_id`, `data`, `created_at`) VALUES
(1, 1, 'declared', 4, '[]', '2026-09-30 20:24:36'),
(2, 2, 'declared', 4, '[]', '2026-09-30 20:24:36'),
(3, 3, 'declared', 4, '{\"city\": \"Koudougou\", \"location\": \"Université Joseph Ki-Zerbo\", \"event_date\": \"2026-08-20\"}', '2026-09-30 20:24:36'),
(4, 4, 'declared', 4, '{\"city\": \"Koudougou\", \"location\": \"Gare routière\", \"event_date\": \"2026-08-01\"}', '2026-09-30 20:24:36'),
(5, 5, 'declared', 4, '{\"city\": \"Kaya\", \"location\": \"Gare routière\", \"event_date\": \"2026-08-30\"}', '2026-09-30 20:24:36'),
(6, 6, 'declared', 5, '{\"city\": \"Ouagadougou\", \"location\": \"Marché de Rood Woko\", \"event_date\": \"2026-09-15\"}', '2026-09-30 20:24:36'),
(7, 7, 'declared', 2, '{\"city\": \"Tenkodogo\", \"location\": \"Grand Marché\", \"event_date\": \"2026-09-04\"}', '2026-09-30 20:24:36'),
(8, 8, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-08-05\"}', '2026-09-30 20:24:36'),
(9, 9, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-14\"}', '2026-09-30 20:24:36'),
(10, 10, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-11\"}', '2026-09-30 20:24:36'),
(11, 11, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-25\"}', '2026-09-30 20:24:36'),
(12, 12, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-08-08\"}', '2026-09-30 20:24:36'),
(13, 13, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-15\"}', '2026-09-30 20:24:36'),
(14, 14, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-08-28\"}', '2026-09-30 20:24:36'),
(15, 15, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-08-23\"}', '2026-09-30 20:24:36'),
(16, 16, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-14\"}', '2026-09-30 20:24:36'),
(17, 17, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-15\"}', '2026-09-30 20:24:36'),
(18, 18, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-27\"}', '2026-09-30 20:24:36'),
(19, 19, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-08-04\"}', '2026-09-30 20:24:36'),
(20, 20, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-16\"}', '2026-09-30 20:24:36'),
(21, 21, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-20\"}', '2026-09-30 20:24:36'),
(22, 22, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-03\"}', '2026-09-30 20:24:36'),
(23, 23, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-11\"}', '2026-09-30 20:24:36'),
(24, 24, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-26\"}', '2026-09-30 20:24:36'),
(25, 25, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-05\"}', '2026-09-30 20:24:36'),
(26, 26, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-08-07\"}', '2026-09-30 20:24:36'),
(27, 27, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-08-03\"}', '2026-09-30 20:24:36'),
(28, 28, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-02\"}', '2026-09-30 20:24:36'),
(29, 29, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-25\"}', '2026-09-30 20:24:36'),
(30, 30, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-30\"}', '2026-09-30 20:24:36'),
(31, 31, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-08\"}', '2026-09-30 20:24:36'),
(32, 32, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-10\"}', '2026-09-30 20:24:36'),
(33, 33, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-08-21\"}', '2026-09-30 20:24:36'),
(34, 34, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-08\"}', '2026-09-30 20:24:36'),
(35, 35, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-08\"}', '2026-09-30 20:24:36'),
(36, 36, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-09-17\"}', '2026-09-30 20:24:36'),
(37, 37, 'declared', 2, '{\"city\": \"Ouagadougou\", \"location\": \"Commissariat central\", \"event_date\": \"2026-08-27\"}', '2026-09-30 20:24:36'),
(38, 38, 'declared', 6, '{\"city\": \"Ziniaré\", \"location\": \"Gare routière\", \"event_date\": \"2026-08-06\"}', '2026-09-30 20:24:36'),
(39, 39, 'declared', 7, '{\"city\": \"Dori\", \"location\": \"Université Joseph Ki-Zerbo\", \"event_date\": \"2026-08-28\"}', '2026-09-30 20:24:36'),
(40, 40, 'declared', 8, '{\"city\": \"Ouahigouya\", \"location\": \"Marché de Sankaryaré\", \"event_date\": \"2026-08-26\"}', '2026-09-30 20:24:36'),
(41, 41, 'declared', 9, '{\"city\": \"Tenkodogo\", \"location\": \"Université Joseph Ki-Zerbo\", \"event_date\": \"2026-08-07\"}', '2026-09-30 20:24:36'),
(42, 42, 'declared', 10, '{\"city\": \"Dédougou\", \"location\": \"Marché de Sankaryaré\", \"event_date\": \"2026-09-22\"}', '2026-09-30 20:24:36'),
(43, 43, 'declared', 11, '{\"city\": \"Tenkodogo\", \"location\": \"Grand Marché\", \"event_date\": \"2026-08-09\"}', '2026-09-30 20:24:36'),
(44, 44, 'declared', 12, '{\"city\": \"Fada N\'Gourma\", \"location\": \"Marché de Sankaryaré\", \"event_date\": \"2026-09-01\"}', '2026-09-30 20:24:36'),
(45, 45, 'declared', 13, '{\"city\": \"Fada N\'Gourma\", \"location\": \"Gare routière\", \"event_date\": \"2026-09-05\"}', '2026-09-30 20:24:36'),
(46, 46, 'declared', 14, '{\"city\": \"Ouagadougou\", \"location\": \"Marché de Sankaryaré\", \"event_date\": \"2026-09-05\"}', '2026-09-30 20:24:36'),
(47, 47, 'declared', 15, '{\"city\": \"Kaya\", \"location\": \"Marché de Sankaryaré\", \"event_date\": \"2026-08-02\"}', '2026-09-30 20:24:36'),
(48, 48, 'declared', 16, '{\"city\": \"Bobo-Dioulasso\", \"location\": \"Grand Marché\", \"event_date\": \"2026-09-02\"}', '2026-09-30 20:24:36'),
(49, 49, 'declared', 17, '{\"city\": \"Gaoua\", \"location\": \"Marché de Sankaryaré\", \"event_date\": \"2026-09-21\"}', '2026-09-30 20:24:36'),
(50, 50, 'restitution_closed_by_admin', 1, '{\"reason\": \"Etant donné que pendant plus de 2 semaines le telephone n\'est plus apparu comme perdu sur Geska, nous estimons que la restitution a été effectuée et que l\'un d\'entre vous a oublié de confirmer la restitution\"}', '2026-09-30 20:39:14'),
(51, 51, 'restitution_closed_by_admin', 1, '{\"reason\": \"Etant donné que pendant plus de 2 semaines le telephone n\'est plus apparu comme perdu sur Geska, nous estimons que la restitution a été effectuée et que l\'un d\'entre vous a oublié de confirmer la restitution\"}', '2026-09-30 20:39:14'),
(52, 50, 'restitution_completed', NULL, NULL, '2026-09-30 20:39:14'),
(53, 51, 'restitution_completed', NULL, NULL, '2026-09-30 20:39:14'),
(54, 52, 'declared', 5, '{\"city\": \"Ouagadougou\", \"location\": \"Dans la salle du Ciné Burkina\", \"event_date\": \"2026-08-01\"}', '2026-10-01 10:06:39'),
(55, 3, 'restitution_started', 4, NULL, '2026-10-01 10:09:50'),
(56, 6, 'restitution_started', 4, NULL, '2026-10-01 10:09:50'),
(57, 3, 'restitution_confirmed', 4, NULL, '2026-10-01 10:10:16'),
(58, 6, 'restitution_confirmed', 5, NULL, '2026-10-01 10:11:03'),
(59, 3, 'restitution_completed', NULL, NULL, '2026-10-01 10:11:03'),
(60, 6, 'restitution_completed', NULL, NULL, '2026-10-01 10:11:03'),
(64, 74, 'declared', 52, '[]', '2026-10-01 15:54:48'),
(97, 104, 'declared', 4, '{\"city\":\"Ouagadougou\",\"location\":\"Ipsa irure necessit\",\"event_date\":\"2026-08-11\"}', '2026-10-01 17:00:30'),
(98, 104, 'match_found', NULL, '{\"with\":\"CNIB\"}', '2026-10-01 17:00:30'),
(99, 10, 'match_found', NULL, '{\"with\":\"CNIB\"}', '2026-10-01 17:00:30'),
(100, 104, 'restitution_confirmed', 4, NULL, '2026-10-01 17:03:13'),
(101, 104, 'restitution_completed', NULL, NULL, '2026-10-01 17:03:13'),
(102, 10, 'restitution_completed', NULL, NULL, '2026-10-01 17:03:13'),
(121, 121, 'declared', 5, '{\"city\":\"Ouagadougou\",\"location\":\"maison du peuple\",\"event_date\":\"2026-09-30\"}', '2026-10-01 17:32:08'),
(160, 4, 'verified', NULL, '[]', '2026-10-01 17:45:21'),
(224, 121, 'verified', NULL, '[]', '2026-10-01 19:00:06'),
(225, 121, 'marked_found', 5, NULL, '2026-10-01 19:03:13'),
(226, 229, 'registered_as_mine', 5, NULL, '2026-10-01 19:03:13'),
(227, 121, 'lost_again', 5, '{\"city\":\"Ouagadougou\",\"location\":\"maison du peuple\",\"event_date\":\"2026-09-30\"}', '2026-10-01 19:03:55'),
(234, 1, 'verified', NULL, '{\"anonymous\":true}', '2026-10-01 20:26:17'),
(318, 1, 'verified', NULL, '[]', '2026-10-01 21:06:18'),
(444, 4, 'verified', NULL, '{\"anonymous\":true}', '2026-10-02 11:31:57'),
(445, 409, 'declared', 4, '{\"city\":\"Ouagadougou\",\"location\":\"Grand marc\\u00e9\",\"event_date\":\"2026-10-02\"}', '2026-10-02 11:35:30'),
(446, 409, 'marked_found', 4, NULL, '2026-10-02 14:02:10'),
(447, 409, 'lost_again', 4, '{\"city\":\"Ouagadougou\",\"location\":\"Grand marc\\u00e9  vers la gare de taxi\",\"event_date\":\"2026-10-02\"}', '2026-10-10 14:30:39'),
(448, 409, 'verified', NULL, '{\"anonymous\":true}', '2026-10-10 14:31:17'),
(449, 410, 'declared', 211, '{\"city\":\"Ouagadougou\",\"location\":\"Grand marc\\u00e9  vers la gare de taxi\",\"event_date\":\"2026-10-10\"}', '2026-10-10 14:39:14'),
(450, 409, 'match_found', NULL, '{\"with\":\"Tecno Camon 40 Pro\"}', '2026-10-10 14:39:14'),
(451, 410, 'match_found', NULL, '{\"with\":\"Tecno Camon 40 Pro\"}', '2026-10-10 14:39:14'),
(452, 409, 'restitution_started', 4, NULL, '2026-10-10 14:40:45'),
(453, 410, 'restitution_started', 4, NULL, '2026-10-10 14:40:45'),
(454, 121, 'verified', NULL, '[]', '2026-10-21 14:09:10');

-- --------------------------------------------------------

--
-- Table structure for table `dismissed_matches`
--

DROP TABLE IF EXISTS `dismissed_matches`;
CREATE TABLE IF NOT EXISTS `dismissed_matches` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `lost_declaration_id` bigint UNSIGNED NOT NULL,
  `found_declaration_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dismissed_matches_pair_unique` (`lost_declaration_id`,`found_declaration_id`),
  KEY `dismissed_matches_found_declaration_id_foreign` (`found_declaration_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint UNSIGNED NOT NULL,
  `reserved_at` int UNSIGNED DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_09_29_000100_create_declarations_table', 1),
(5, '2026_09_29_000200_create_restitutions_table', 1),
(6, '2026_09_29_000300_create_contact_messages_and_testimonials_tables', 1),
(7, '2026_09_29_231443_create_notifications_table', 1),
(8, '2026_09_30_000100_create_declaration_events_table', 1),
(9, '2026_10_01_000100_add_brand_and_model_to_declarations_table', 1),
(10, '2026_10_01_000200_add_subject_to_contact_messages_table', 1),
(11, '2026_10_02_000100_create_declaration_consultations_table', 1),
(12, '2026_10_03_000100_add_suspension_to_users_table', 2),
(13, '2026_10_04_000100_track_anonymous_verifications', 3),
(14, '2026_10_05_000100_add_admin_controls', 4),
(15, '2026_10_06_000100_add_onboarded_at_to_users_table', 5),
(16, '2026_10_07_000100_add_city_to_declaration_consultations_table', 6),
(17, '2026_10_08_000100_add_conversations_and_restitution_reminders', 7);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint UNSIGNED NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `type`, `notifiable_type`, `notifiable_id`, `data`, `read_at`, `created_at`, `updated_at`) VALUES
('00c92c42-c053-4661-88ff-1467406d3fbf', 'App\\Notifications\\ObjectConsulted', 'App\\Models\\User', 2, '{\"title\":\"Un objet que vous avez d\\u00e9clar\\u00e9 a \\u00e9t\\u00e9 v\\u00e9rifi\\u00e9\",\"message\":\"Le num\\u00e9ro de \\u00ab CNIB \\u00bb a \\u00e9t\\u00e9 v\\u00e9rifi\\u00e9 par un utilisateur de GesKa, le 1 octobre 2026 \\u00e0 10h05.\",\"link\":\"\\/autorite\\/objets\\/10\",\"declaration_id\":10}', '2026-10-01 10:12:33', '2026-10-01 10:05:34', '2026-10-01 10:12:33'),
('0504e2cf-c09e-4d3a-bdba-d6b1957fd019', 'App\\Notifications\\RestitutionModerated', 'App\\Models\\User', 33, '{\"title\":\"Restitution cl\\u00f4tur\\u00e9e par l\'\\u00e9quipe GesKa\",\"message\":\"La restitution de \\u00ab Tecno Spark 10 \\u00bb a \\u00e9t\\u00e9 cl\\u00f4tur\\u00e9e. Motif : Etant donn\\u00e9 que pendant plus de 2 semaines le telephone n\'est plus apparu comme perdu sur Geska, nous estimons que la restitution a \\u00e9t\\u00e9 effectu\\u00e9e et que l\'un d\'entre vous a oubli\\u00e9 de confirmer la restitution\",\"link\":\"\\/citoyen\\/declarer?type=mine&from_lost=50\"}', NULL, '2026-09-30 20:39:14', '2026-09-30 20:39:14'),
('127b5b2b-a922-4825-a73b-57af0769871c', 'App\\Notifications\\ObjectConsulted', 'App\\Models\\User', 4, '{\"title\":\"Alerte : votre objet perdu vient d\'\\u00eatre v\\u00e9rifi\\u00e9\",\"message\":\"Le num\\u00e9ro de \\u00ab CNIB \\u00bb a \\u00e9t\\u00e9 v\\u00e9rifi\\u00e9 par un utilisateur de GesKa, le 1 octobre 2026 \\u00e0 17h45.\",\"link\":\"\\/citoyen\\/objets\\/4\",\"declaration_id\":4,\"urgent\":true}', '2026-10-01 17:45:56', '2026-10-01 17:45:21', '2026-10-01 17:45:56'),
('135d23dd-5ba7-470a-8932-22f6b0014660', 'App\\Notifications\\ContactMessageReceived', 'App\\Models\\User', 4, '{\"title\":\"R\\u00e9ponse au sujet de \\u00ab Redmi Note 13 Pro \\u00bb\",\"message\":\"Le d\\u00e9clarant vous a r\\u00e9pondu sur GesKa.\",\"link\":\"\\/citoyen\\/boite-de-reception?ouvrir=m-59\",\"contact_message_id\":59}', '2026-10-01 19:04:54', '2026-10-01 19:04:42', '2026-10-01 19:04:54'),
('264332fc-51ed-4782-a223-6f112dcf31f8', 'App\\Notifications\\ObjectConsulted', 'App\\Models\\User', 4, '{\"title\":\"Alerte : votre objet perdu vient d\'\\u00eatre v\\u00e9rifi\\u00e9\",\"message\":\"Le num\\u00e9ro de \\u00ab CNIB \\u00bb a \\u00e9t\\u00e9 v\\u00e9rifi\\u00e9 par un visiteur non connect\\u00e9, le 2 octobre 2026 \\u00e0 11h31.\",\"link\":\"\\/citoyen\\/objets\\/4\",\"declaration_id\":4,\"urgent\":true}', '2026-10-02 11:34:58', '2026-10-02 11:31:58', '2026-10-02 11:34:58'),
('2c8af856-66b0-408f-b0d8-b159c4ca27a5', 'App\\Notifications\\RestitutionCompleted', 'App\\Models\\User', 4, '{\"title\":\"Restitution confirm\\u00e9e\",\"message\":\"La restitution de \\u00ab Apple iPhone 13 \\u00bb a \\u00e9t\\u00e9 confirm\\u00e9e par les deux parties.\",\"link\":\"\\/citoyen\\/declarer?type=mine&from_lost=3\"}', '2026-10-01 18:34:21', '2026-10-01 10:11:03', '2026-10-01 18:34:21'),
('370dff37-fc98-44f1-922b-b5b7babc3f25', 'App\\Notifications\\ContactMessageReceived', 'App\\Models\\User', 4, '{\"title\":\"Nouveau message au sujet de \\u00ab Tecno Camon 40 Pro \\u00bb\",\"message\":\"Issa Sawadogo vous a \\u00e9crit sur GesKa.\",\"link\":\"\\/citoyen\\/boite-de-reception?ouvrir=m-108\",\"contact_message_id\":108}', '2026-10-01 21:34:15', '2026-10-01 21:34:11', '2026-10-01 21:34:15'),
('3cbe704d-9efb-4129-97f2-39287d1f7240', 'App\\Notifications\\ObjectConsulted', 'App\\Models\\User', 5, '{\"title\":\"Alerte : votre objet perdu vient d\'\\u00eatre v\\u00e9rifi\\u00e9\",\"message\":\"Le num\\u00e9ro de \\u00ab Redmi Note 13 Pro \\u00bb a \\u00e9t\\u00e9 v\\u00e9rifi\\u00e9 par un utilisateur de GesKa, le 1 octobre 2026 \\u00e0 19h00.\",\"link\":\"\\/citoyen\\/objets\\/121\",\"declaration_id\":121,\"urgent\":true}', '2026-10-01 19:00:16', '2026-10-01 19:00:06', '2026-10-01 19:00:16'),
('4ea588c0-326f-4223-b768-c447fbaa3e89', 'App\\Notifications\\ContactMessageReceived', 'App\\Models\\User', 5, '{\"title\":\"Nouveau message au sujet de \\u00ab Redmi Note 13 Pro \\u00bb\",\"message\":\"Awa Ou\\u00e9draogo vous a \\u00e9crit sur GesKa.\",\"link\":\"\\/citoyen\\/boite-de-reception?ouvrir=m-56\",\"contact_message_id\":56}', '2026-10-01 19:02:06', '2026-10-01 19:02:01', '2026-10-01 19:02:06'),
('508ab393-c3ab-4e71-a447-6c779fefb45b', 'App\\Notifications\\MatchFound', 'App\\Models\\User', 4, '{\"title\":\"Votre objet a peut-\\u00eatre \\u00e9t\\u00e9 retrouv\\u00e9\",\"message\":\"Un objet correspondant \\u00e0 votre d\\u00e9claration \\u00ab CNIB \\u00bb a \\u00e9t\\u00e9 d\\u00e9clar\\u00e9 trouv\\u00e9.\",\"link\":\"\\/citoyen\\/objets\\/104\",\"lost_id\":104,\"found_id\":10}', '2026-10-01 18:27:00', '2026-10-01 17:00:30', '2026-10-01 18:27:00'),
('59542762-2938-4d60-bd63-c5aae33e8635', 'App\\Notifications\\ObjectConsulted', 'App\\Models\\User', 4, '{\"title\":\"Votre objet a \\u00e9t\\u00e9 v\\u00e9rifi\\u00e9\",\"message\":\"Le num\\u00e9ro de \\u00ab Apple iPhone 13 \\u00bb a \\u00e9t\\u00e9 v\\u00e9rifi\\u00e9 par un visiteur non connect\\u00e9, le 30 septembre 2026 \\u00e0 22h03.\",\"link\":\"\\/citoyen\\/objets\\/3\",\"declaration_id\":3}', '2026-10-01 09:58:36', '2026-09-30 22:03:41', '2026-10-01 09:58:36'),
('5a1b1ac9-9e97-4aaa-bec3-921ab3a2d6e4', 'App\\Notifications\\ObjectConsulted', 'App\\Models\\User', 4, '{\"title\":\"Alerte : votre objet perdu vient d\'\\u00eatre v\\u00e9rifi\\u00e9\",\"message\":\"Le num\\u00e9ro de \\u00ab Tecno Camon 40 Pro \\u00bb a \\u00e9t\\u00e9 v\\u00e9rifi\\u00e9 par un visiteur non connect\\u00e9, le 10 octobre 2026 \\u00e0 14h31.\",\"link\":\"\\/citoyen\\/objets\\/409\",\"declaration_id\":409,\"urgent\":true}', '2026-10-10 14:32:03', '2026-10-10 14:31:17', '2026-10-10 14:32:03'),
('5fb54b3c-43fa-47dc-8f6b-8d13694e9a75', 'App\\Notifications\\ContactMessageReceived', 'App\\Models\\User', 4, '{\"title\":\"R\\u00e9ponse au sujet de \\u00ab Redmi Note 13 Pro \\u00bb\",\"message\":\"Le d\\u00e9clarant vous a r\\u00e9pondu sur GesKa.\",\"link\":\"\\/citoyen\\/boite-de-reception?ouvrir=m-56\",\"contact_message_id\":56}', '2026-10-01 19:01:46', '2026-10-01 19:01:37', '2026-10-01 19:01:46'),
('8927cc8a-7fba-482d-a3d8-8058d95af92c', 'App\\Notifications\\ContactMessageReceived', 'App\\Models\\User', 4, '{\"title\":\"Nouveau message au sujet de \\u00ab Tecno Camon 40 Pro \\u00bb\",\"message\":\"Issa Sawadogo vous a \\u00e9crit sur GesKa.\",\"link\":\"\\/citoyen\\/boite-de-reception?ouvrir=m-108\",\"contact_message_id\":108}', '2026-10-01 21:33:35', '2026-10-01 21:32:12', '2026-10-01 21:33:35'),
('9c361e2c-da97-4407-8718-b92d4cbc1663', 'App\\Notifications\\ContactMessageReceived', 'App\\Models\\User', 5, '{\"title\":\"Nouveau message au sujet de \\u00ab Redmi Note 13 Pro \\u00bb\",\"message\":\"Awa Ou\\u00e9draogo vous a \\u00e9crit sur GesKa.\",\"link\":\"\\/citoyen\\/boite-de-reception?ouvrir=m-56\",\"contact_message_id\":56}', '2026-10-01 19:01:23', '2026-10-01 19:01:13', '2026-10-01 19:01:23'),
('aa29126f-24c4-49fe-8c32-1d0efd0d27fb', 'App\\Notifications\\ContactMessageReceived', 'App\\Models\\User', 4, '{\"title\":\"Nouveau message au sujet de \\u00ab Tecno Camon 40 Pro \\u00bb\",\"message\":\"Issa Sawadogo vous a \\u00e9crit sur GesKa.\",\"link\":\"\\/citoyen\\/boite-de-reception?ouvrir=m-108\",\"contact_message_id\":108}', '2026-10-01 21:33:35', '2026-10-01 21:31:52', '2026-10-01 21:33:35'),
('b8ffa1ce-0277-4121-9f7a-74ccc1c6aff7', 'App\\Notifications\\ContactMessageReceived', 'App\\Models\\User', 5, '{\"title\":\"R\\u00e9ponse au sujet de \\u00ab Tecno Camon 40 Pro \\u00bb\",\"message\":\"Le d\\u00e9clarant vous a r\\u00e9pondu sur GesKa.\",\"link\":\"\\/citoyen\\/boite-de-reception?ouvrir=m-108\",\"contact_message_id\":108}', '2026-10-01 21:34:03', '2026-10-01 21:33:48', '2026-10-01 21:34:03'),
('becdb7fc-1f0d-4e73-bb7f-9b00dd0b8772', 'App\\Notifications\\RestitutionCompleted', 'App\\Models\\User', 2, '{\"title\":\"Restitution termin\\u00e9e\",\"message\":\"Le propri\\u00e9taire de \\u00ab CNIB \\u00bb a confirm\\u00e9 avoir r\\u00e9cup\\u00e9r\\u00e9 son objet. Merci de l\'avoir rendu ! Il vous a laiss\\u00e9 un message.\",\"link\":\"\\/autorite\\/boite-de-reception?onglet=messages\"}', '2026-10-21 14:40:54', '2026-10-01 17:03:13', '2026-10-21 14:40:54'),
('bef39eb6-a7bd-4021-b6bb-b0df990fb0ba', 'App\\Notifications\\RestitutionStarted', 'App\\Models\\User', 211, '{\"title\":\"Une restitution a \\u00e9t\\u00e9 lanc\\u00e9e pour l\'objet que vous avez trouv\\u00e9\",\"message\":\"Le propri\\u00e9taire de \\u00ab Tecno Camon 40 Pro \\u00bb pense qu\'il s\'agit de l\'objet que vous avez trouv\\u00e9. Convenez d\'un lieu de remise : une fois l\'objet rendu, c\'est lui qui confirmera l\'avoir r\\u00e9cup\\u00e9r\\u00e9.\",\"link\":\"\\/citoyen\\/objets\\/410\",\"restitution_id\":45}', '2026-10-10 14:41:22', '2026-10-10 14:40:45', '2026-10-10 14:41:22'),
('bfa1a337-7d45-43d2-b50c-ac6072236b59', 'App\\Notifications\\RestitutionModerated', 'App\\Models\\User', 34, '{\"title\":\"Restitution cl\\u00f4tur\\u00e9e par l\'\\u00e9quipe GesKa\",\"message\":\"La restitution de \\u00ab Tecno Spark 10 \\u00bb a \\u00e9t\\u00e9 cl\\u00f4tur\\u00e9e. Motif : Etant donn\\u00e9 que pendant plus de 2 semaines le telephone n\'est plus apparu comme perdu sur Geska, nous estimons que la restitution a \\u00e9t\\u00e9 effectu\\u00e9e et que l\'un d\'entre vous a oubli\\u00e9 de confirmer la restitution\",\"link\":\"\\/citoyen\\/objets-restitues\"}', NULL, '2026-09-30 20:39:14', '2026-09-30 20:39:14'),
('ce66fe99-093a-4b63-83bc-3fa2897f5de0', 'App\\Notifications\\RestitutionStarted', 'App\\Models\\User', 5, '{\"title\":\"Une restitution a \\u00e9t\\u00e9 lanc\\u00e9e pour l\'objet que vous avez trouv\\u00e9\",\"message\":\"Le propri\\u00e9taire de \\u00ab Apple iPhone 13 \\u00bb pense qu\'il s\'agit de l\'objet que vous avez trouv\\u00e9. Convenez d\'un lieu de remise, puis confirmez la restitution chacun de votre c\\u00f4t\\u00e9.\",\"link\":\"\\/citoyen\\/objets\\/6\",\"restitution_id\":2}', '2026-10-01 10:11:49', '2026-10-01 10:09:50', '2026-10-01 10:11:49'),
('d354092b-2bd1-453c-a674-48cd381be5ae', 'App\\Notifications\\ContactMessageReceived', 'App\\Models\\User', 5, '{\"title\":\"Nouveau message au sujet de \\u00ab Redmi Note 13 Pro \\u00bb\",\"message\":\"Belem NAKELSE vous a \\u00e9crit sur GesKa.\",\"link\":\"\\/citoyen\\/boite-de-reception?ouvrir=m-112\",\"contact_message_id\":112}', '2026-10-21 14:38:28', '2026-10-21 14:11:37', '2026-10-21 14:38:28'),
('dce37fd8-2720-46cb-a4ea-12a0b76b5985', 'App\\Notifications\\MatchFound', 'App\\Models\\User', 4, '{\"title\":\"Votre objet a peut-\\u00eatre \\u00e9t\\u00e9 retrouv\\u00e9\",\"message\":\"Un objet correspondant \\u00e0 votre d\\u00e9claration \\u00ab Tecno Camon 40 Pro \\u00bb a \\u00e9t\\u00e9 d\\u00e9clar\\u00e9 trouv\\u00e9.\",\"link\":\"\\/citoyen\\/objets\\/409\",\"lost_id\":409,\"found_id\":410}', '2026-10-10 14:39:29', '2026-10-10 14:39:14', '2026-10-10 14:39:29'),
('de5b99ba-5e5c-44d8-9189-1c4373bba7d8', 'App\\Notifications\\ObjectConsulted', 'App\\Models\\User', 52, '{\"title\":\"Votre objet a \\u00e9t\\u00e9 v\\u00e9rifi\\u00e9\",\"message\":\"Le num\\u00e9ro de \\u00ab Redmi Note 13 Pro \\u00bb a \\u00e9t\\u00e9 v\\u00e9rifi\\u00e9 par un visiteur non connect\\u00e9, le 1 octobre 2026 \\u00e0 15h57.\",\"link\":\"\\/citoyen\\/objets\\/74\",\"declaration_id\":74}', '2026-10-01 15:58:24', '2026-10-01 15:57:46', '2026-10-01 15:58:24'),
('e1272fb0-da61-423d-bf89-5e717e46312b', 'App\\Notifications\\ObjectConsulted', 'App\\Models\\User', 4, '{\"title\":\"Votre objet a \\u00e9t\\u00e9 v\\u00e9rifi\\u00e9\",\"message\":\"Le num\\u00e9ro de \\u00ab CNIB \\u00bb a \\u00e9t\\u00e9 v\\u00e9rifi\\u00e9 par un utilisateur de GesKa, le 1 octobre 2026 \\u00e0 15h51.\",\"link\":\"\\/citoyen\\/objets\\/4\",\"declaration_id\":4}', '2026-10-01 16:54:11', '2026-10-01 15:51:42', '2026-10-01 16:54:11'),
('eb00dc69-7696-4e05-a106-d0c530e19ae7', 'App\\Notifications\\ContactMessageReceived', 'App\\Models\\User', 5, '{\"title\":\"Nouveau message au sujet de \\u00ab Redmi Note 13 Pro \\u00bb\",\"message\":\"Awa Ou\\u00e9draogo vous a \\u00e9crit sur GesKa.\",\"link\":\"\\/citoyen\\/boite-de-reception?ouvrir=m-59\",\"contact_message_id\":59}', '2026-10-01 19:04:24', '2026-10-01 19:04:18', '2026-10-01 19:04:24'),
('eef2cc80-df67-4eb8-b6a0-49f88930d416', 'App\\Notifications\\ObjectConsulted', 'App\\Models\\User', 5, '{\"title\":\"Alerte : votre objet perdu vient d\'\\u00eatre v\\u00e9rifi\\u00e9\",\"message\":\"Le num\\u00e9ro de \\u00ab Redmi Note 13 Pro \\u00bb a \\u00e9t\\u00e9 v\\u00e9rifi\\u00e9 par un utilisateur de GesKa, le 21 octobre 2026 \\u00e0 14h09.\",\"link\":\"\\/citoyen\\/objets\\/121\",\"declaration_id\":121,\"urgent\":true}', '2026-10-21 14:37:05', '2026-10-21 14:09:10', '2026-10-21 14:37:05'),
('f0b0d63d-0ebf-4a89-8d5d-943454c9bd49', 'App\\Notifications\\RestitutionCompleted', 'App\\Models\\User', 4, '{\"title\":\"Restitution termin\\u00e9e\",\"message\":\"Vous avez confirm\\u00e9 avoir r\\u00e9cup\\u00e9r\\u00e9 \\u00ab CNIB \\u00bb : la restitution est termin\\u00e9e.\",\"link\":\"\\/citoyen\\/objets\\/104\"}', '2026-10-01 18:26:44', '2026-10-01 17:03:13', '2026-10-01 18:26:44'),
('f51fe3e5-0f1c-40aa-b9ef-838b5ab5456c', 'App\\Notifications\\ContactMessageReceived', 'App\\Models\\User', 2, '{\"title\":\"Nouveau message au sujet de \\u00ab CNIB \\u00bb\",\"message\":\"Awa Ou\\u00e9draogo vous a \\u00e9crit sur GesKa.\",\"link\":\"\\/autorite\\/boite-de-reception?ouvrir=m-8\",\"contact_message_id\":8}', '2026-10-02 11:33:28', '2026-10-01 18:59:35', '2026-10-02 11:33:28'),
('f7f07736-2ce6-45d2-949a-b7bbabe6e75b', 'App\\Notifications\\RestitutionCompleted', 'App\\Models\\User', 5, '{\"title\":\"Restitution confirm\\u00e9e\",\"message\":\"La restitution de \\u00ab Apple \\u00bb a \\u00e9t\\u00e9 confirm\\u00e9e par les deux parties.\",\"link\":\"\\/citoyen\\/objets-restitues\"}', '2026-10-01 10:11:49', '2026-10-01 10:11:03', '2026-10-01 10:11:49');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `restitutions`
--

DROP TABLE IF EXISTS `restitutions`;
CREATE TABLE IF NOT EXISTS `restitutions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `lost_declaration_id` bigint UNSIGNED NOT NULL,
  `found_declaration_id` bigint UNSIGNED NOT NULL,
  `initiated_by` bigint UNSIGNED NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `lost_confirmed_at` timestamp NULL DEFAULT NULL,
  `found_confirmed_at` timestamp NULL DEFAULT NULL,
  `reminders_sent` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `restitutions_lost_declaration_id_foreign` (`lost_declaration_id`),
  KEY `restitutions_found_declaration_id_foreign` (`found_declaration_id`),
  KEY `restitutions_initiated_by_foreign` (`initiated_by`),
  KEY `restitutions_status_index` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=46 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `restitutions`
--

INSERT INTO `restitutions` (`id`, `lost_declaration_id`, `found_declaration_id`, `initiated_by`, `status`, `lost_confirmed_at`, `found_confirmed_at`, `reminders_sent`, `created_at`, `updated_at`) VALUES
(1, 50, 51, 33, 'completed', '2026-09-11 20:24:36', NULL, 0, '2026-09-10 20:24:36', '2026-09-30 20:39:14'),
(2, 3, 6, 4, 'completed', '2026-10-01 10:10:16', '2026-10-01 10:11:03', 0, '2026-10-01 10:09:50', '2026-10-01 10:11:03'),
(10, 104, 10, 4, 'completed', '2026-10-01 17:03:13', NULL, 0, '2026-10-01 17:03:13', '2026-10-01 17:03:13'),
(45, 409, 410, 4, 'pending', NULL, NULL, 0, '2026-10-10 14:40:45', '2026-10-10 14:40:45');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('QfmfPIN5PhxwHhbADMsfpcheV32bpoYa4oBZ351H', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoiRWZ1QlJnRzZVazZkaXZxazd3UmhpckFLTkViSkgySm5aQWVTRFluTSI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czo0MToiaHR0cDovLzEyNy4wLjAuMTo4MDAwL2NpdG95ZW4vYy1lc3QtYS1tb2kiO31zOjk6Il9wcmV2aW91cyI7YToyOntzOjM6InVybCI7czo0MToiaHR0cDovLzEyNy4wLjAuMTo4MDAwL2NpdG95ZW4vYy1lc3QtYS1tb2kiO3M6NToicm91dGUiO3M6MTI6ImNpdGl6ZW4ubWluZSI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1795203108);

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
CREATE TABLE IF NOT EXISTS `settings` (
  `key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `testimonials`
--

DROP TABLE IF EXISTS `testimonials`;
CREATE TABLE IF NOT EXISTS `testimonials` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint UNSIGNED NOT NULL,
  `rating` tinyint UNSIGNED NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'published',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `testimonials_user_id_foreign` (`user_id`),
  KEY `testimonials_status_index` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `testimonials`
--

INSERT INTO `testimonials` (`id`, `user_id`, `rating`, `message`, `status`, `created_at`, `updated_at`) VALUES
(1, 30, 4, 'J\'ai retrouvé mon téléphone en deux jours grâce à GesKa. Merci !', 'published', '2026-09-30 20:24:36', '2026-09-30 20:24:36'),
(2, 31, 5, 'Ma CNIB avait été déposée au commissariat, GesKa m\'a prévenu tout de suite.', 'published', '2026-09-30 20:24:36', '2026-09-30 20:24:36'),
(3, 32, 4, 'Ma CNIB avait été déposée au commissariat, GesKa m\'a prévenu tout de suite.', 'published', '2026-09-30 20:24:36', '2026-09-30 20:24:36');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'citizen',
  `first_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone_is_whatsapp` tinyint(1) NOT NULL DEFAULT '0',
  `avatar_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notify_channel` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'email',
  `authority_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `authority_code` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `onboarded_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `two_factor_secret` text COLLATE utf8mb4_unicode_ci,
  `two_factor_confirmed_at` timestamp NULL DEFAULT NULL,
  `deletion_requested_at` timestamp NULL DEFAULT NULL,
  `suspended_at` timestamp NULL DEFAULT NULL,
  `suspension_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_phone_unique` (`phone`),
  UNIQUE KEY `users_authority_code_unique` (`authority_code`),
  KEY `users_role_index` (`role`)
) ENGINE=InnoDB AUTO_INCREMENT=212 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `role`, `first_name`, `last_name`, `city`, `phone`, `phone_is_whatsapp`, `avatar_path`, `notify_channel`, `authority_name`, `authority_code`, `email`, `email_verified_at`, `onboarded_at`, `password`, `remember_token`, `two_factor_secret`, `two_factor_confirmed_at`, `deletion_requested_at`, `suspended_at`, `suspension_reason`, `created_at`, `updated_at`) VALUES
(1, 'admin', NULL, NULL, 'Gaoua', NULL, 0, NULL, 'email', NULL, NULL, 'admin@geska.test', '2026-09-30 20:24:35', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'uFUD8oS5NkjbOwCaH91mkro7advhElIAnmT0JnxYk7B8s3iGR2gYDDNhHtkE', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:35', '2026-09-30 20:24:35'),
(2, 'authority', NULL, NULL, 'Ouagadougou', '+22625306060', 0, NULL, 'email', 'Police Nationale — Ouagadougou', 'police-ouagadougou', 'police.ouaga@geska.test', '2026-09-30 20:24:35', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'GVkzyRcmu1iAtDCa3kxAio9PZMmwZL2cA1Rxuk9qyKvywRs7Y7EqQ3zGAXlE', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:35', '2026-09-30 20:24:35'),
(3, 'authority', NULL, NULL, 'Bobo-Dioulasso', NULL, 0, NULL, 'email', 'Gendarmerie Nationale — Bobo-Dioulasso', 'gendarmerie-bobo-dioulasso', 'gendarmerie.bobo@geska.test', '2026-09-30 20:24:35', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'JHLcyFuoGu', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:35', '2026-09-30 20:24:35'),
(4, 'citizen', 'Awa', 'Ouédraogo', 'Ouagadougou', '+22670000001', 1, NULL, 'email', NULL, NULL, 'citoyen@geska.test', '2026-09-30 20:24:35', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'ia3KdDUYeFU2TtrbjotVe2w0prS05P4HLboQ9goDQ149bQc0J7SpnPNFWo8T', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:35', '2026-09-30 20:24:35'),
(5, 'citizen', 'Issa', 'Sawadogo', 'Ouagadougou', '+22670000002', 0, NULL, 'email', NULL, NULL, 'trouveur@geska.test', '2026-09-30 20:24:35', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'KIS02t2Uj3mvKef8AhYNx7JPFPhU3wfTcP1nP9VA1ZDXwLyMimvHI3ifS8ez', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:35', '2026-09-30 20:24:35'),
(6, 'citizen', 'Cécile', 'Wagner', 'Tenkodogo', '+22676138787', 1, NULL, 'email', NULL, NULL, 'llouis@example.org', '2026-09-30 20:24:35', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'bfr3n9HQT8', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:35', '2026-09-30 20:24:35'),
(7, 'citizen', 'Laurent', 'Maillet', 'Gaoua', '+22673011537', 1, NULL, 'email', NULL, NULL, 'gerard.voisin@example.com', '2026-09-30 20:24:35', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'q3uVO6MgX0', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:35', '2026-09-30 20:24:35'),
(8, 'citizen', 'Anastasie', 'Texier', 'Manga', '+22675386806', 1, NULL, 'email', NULL, NULL, 'glenoir@example.org', '2026-09-30 20:24:35', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', '43LwQDGI1m', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:35', '2026-09-30 20:24:35'),
(9, 'citizen', 'Denise', 'Martins', 'Bobo-Dioulasso', '+22678767131', 0, NULL, 'email', NULL, NULL, 'garcia.arthur@example.net', '2026-09-30 20:24:35', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'cNCN1XtPOU', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:35', '2026-09-30 20:24:35'),
(10, 'citizen', 'Marcel', 'Rodriguez', 'Bobo-Dioulasso', '+22673244287', 1, NULL, 'email', NULL, NULL, 'blegendre@example.com', '2026-09-30 20:24:35', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'MDTulzBv5Y', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:35', '2026-09-30 20:24:35'),
(11, 'citizen', 'Zoé', 'Pasquier', 'Kaya', '+22677528179', 1, NULL, 'email', NULL, NULL, 'honore55@example.org', '2026-09-30 20:24:35', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'F487qhSHC4', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:35', '2026-09-30 20:24:35'),
(12, 'citizen', 'Franck', 'Hubert', 'Ziniaré', '+22679454893', 1, NULL, 'email', NULL, NULL, 'kroyer@example.net', '2026-09-30 20:24:35', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'cGtqWZCpSb', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:35', '2026-09-30 20:24:35'),
(13, 'citizen', 'Maryse', 'Ribeiro', 'Tenkodogo', '+22677285630', 0, NULL, 'email', NULL, NULL, 'rchauveau@example.com', '2026-09-30 20:24:35', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', '7YoMLRw3qP', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:35', '2026-09-30 20:24:35'),
(14, 'citizen', 'Louis', 'Poirier', 'Bobo-Dioulasso', '+22678585779', 0, NULL, 'email', NULL, NULL, 'rene12@example.net', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'LxYIvK35Dn', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:36', '2026-09-30 20:24:36'),
(15, 'citizen', 'Tristan', 'Garcia', 'Manga', '+22671477637', 1, NULL, 'email', NULL, NULL, 'christiane.lenoir@example.org', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'qwFHvkcw1A', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:36', '2026-09-30 20:24:36'),
(16, 'citizen', 'Brigitte', 'Dupuy', 'Ouagadougou', '+22675902079', 1, NULL, 'email', NULL, NULL, 'ggrondin@example.org', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'uLpKAiPdpJ', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:36', '2026-09-30 20:24:36'),
(17, 'citizen', 'Grégoire', 'Cordier', 'Ouahigouya', '+22679671385', 0, NULL, 'email', NULL, NULL, 'sylvie.joly@example.com', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', '5p0jRvVrUb', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:36', '2026-09-30 20:24:36'),
(18, 'citizen', 'Olivie', 'Lagarde', 'Tenkodogo', '+22678569404', 0, NULL, 'email', NULL, NULL, 'prevost.patrick@example.net', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'KbR0r30Sqn', NULL, NULL, NULL, NULL, NULL, '2026-09-02 12:45:14', '2026-09-30 20:24:36'),
(19, 'citizen', 'Anne', 'Simon', 'Koudougou', '+22679610542', 1, NULL, 'email', NULL, NULL, 'eblanchard@example.net', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'ujZx7n2ygS', NULL, NULL, NULL, NULL, NULL, '2026-09-26 13:45:20', '2026-09-30 20:24:36'),
(20, 'citizen', 'Mathilde', 'Chretien', 'Tenkodogo', '+22678795665', 0, NULL, 'email', NULL, NULL, 'gabrielle.neveu@example.net', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'H4f1VT9w7M', NULL, NULL, NULL, NULL, NULL, '2026-09-21 15:34:16', '2026-09-30 20:24:36'),
(21, 'citizen', 'Christophe', 'Charpentier', 'Banfora', '+22676467128', 1, NULL, 'email', NULL, NULL, 'reynaud.roland@example.net', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'ReztedflHu', NULL, NULL, NULL, NULL, NULL, '2026-09-28 12:26:06', '2026-09-30 20:24:36'),
(22, 'citizen', 'Augustin', 'Marchand', 'Dédougou', '+22673294971', 1, NULL, 'email', NULL, NULL, 'egermain@example.net', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'sc7cxYLKwW', NULL, NULL, NULL, NULL, NULL, '2026-09-05 12:27:19', '2026-09-30 20:24:36'),
(23, 'citizen', 'Susanne', 'Prevost', 'Koudougou', '+22677908911', 1, NULL, 'email', NULL, NULL, 'dominique71@example.com', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'maVKhmWPaO', NULL, NULL, NULL, NULL, NULL, '2026-09-30 02:17:51', '2026-09-30 20:24:36'),
(24, 'citizen', 'Joséphine', 'Torres', 'Koudougou', '+22678793867', 0, NULL, 'email', NULL, NULL, 'odacosta@example.com', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', '837lgjG8bk', NULL, NULL, NULL, NULL, NULL, '2026-09-07 12:47:44', '2026-09-30 20:24:36'),
(25, 'citizen', 'Adrien', 'Bigot', 'Dédougou', '+22676217347', 1, NULL, 'email', NULL, NULL, 'gabriel79@example.com', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'I1uhbu7zUt', NULL, NULL, NULL, NULL, NULL, '2026-09-12 17:08:24', '2026-09-30 20:24:36'),
(26, 'citizen', 'Valérie', 'Georges', 'Banfora', '+22672791269', 1, NULL, 'email', NULL, NULL, 'mary.jacqueline@example.com', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'U4eL5wZSVA', NULL, NULL, NULL, NULL, NULL, '2026-09-09 03:30:09', '2026-09-30 20:24:36'),
(27, 'citizen', 'Jérôme', 'Paris', 'Dédougou', '+22679697262', 1, NULL, 'email', NULL, NULL, 'claude.barthelemy@example.net', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'bYiCNY96Ce', NULL, NULL, NULL, NULL, NULL, '2026-09-24 08:30:16', '2026-09-30 20:24:36'),
(28, 'citizen', 'Michelle', 'Pruvost', 'Manga', '+22675406126', 1, NULL, 'email', NULL, NULL, 'roland.mahe@example.com', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'SbaqbhGizn', NULL, NULL, NULL, NULL, NULL, '2026-09-30 18:04:19', '2026-09-30 20:24:36'),
(29, 'citizen', 'Emmanuel', 'Blondel', 'Ouahigouya', '+22679015931', 0, NULL, 'email', NULL, NULL, 'boyer.arnaude@example.com', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'ONdpT5aTjo', NULL, NULL, NULL, NULL, NULL, '2026-09-30 11:24:40', '2026-09-30 20:24:36'),
(30, 'citizen', 'Raymond', 'Blanchard', 'Ziniaré', '+22678811242', 1, NULL, 'email', NULL, NULL, 'arthur.martins@example.org', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', '3oo2jRSweK', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:36', '2026-09-30 20:24:36'),
(31, 'citizen', 'Christiane', 'Lambert', 'Gaoua', '+22679370946', 1, NULL, 'email', NULL, NULL, 'alain.grenier@example.org', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'NK4Wqolpwx', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:36', '2026-09-30 20:24:36'),
(32, 'citizen', 'Susanne', 'Benard', 'Koudougou', '+22676835783', 0, NULL, 'email', NULL, NULL, 'gerard80@example.net', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'dP6ECg6x4r', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:36', '2026-09-30 20:24:36'),
(33, 'citizen', 'Céline', 'Ollivier', 'Tenkodogo', '+22675230804', 0, NULL, 'email', NULL, NULL, 'thibaut68@example.com', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'FIDQYaDtIq', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:36', '2026-09-30 20:24:36'),
(34, 'citizen', 'Émile', 'Guibert', 'Koudougou', '+22674877082', 0, NULL, 'email', NULL, NULL, 'remy.carlier@example.net', '2026-09-30 20:24:36', '2026-10-01 15:01:46', '$2y$12$zWpVGl2D/wpV2oXI2d6cS.h2Q.HMxgH/bEeA2bo0Q9QMLhoZX4sSG', 'xfjkWAAwzI', NULL, NULL, NULL, NULL, NULL, '2026-09-30 20:24:36', '2026-09-30 20:24:36'),
(51, 'citizen', 'Claver', 'ido', 'Ouagadougou', '+22664282575', 1, NULL, 'email', NULL, NULL, 'belemclaver30@gmail.com', NULL, '2026-10-01 15:01:46', '$2y$12$Pv.XNAxF1oR3/IoV7JSo2OjdnuCBY4.x0hiy.ZpN.crGZoGZE9D5a', NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-01 13:52:55', '2026-10-01 13:52:55'),
(52, 'citizen', 'Belem', 'NAKELSE', 'Dori', '+22601000001', 0, NULL, 'email', NULL, NULL, 'nakelsem@geska.bf', NULL, '2026-10-01 15:01:46', '$2y$12$F1mdezPniC5garEGfJlR3em.xOWUIjaTidiyh/TGex5kM8JQCQ8MG', NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-01 14:23:23', '2026-10-01 14:23:23'),
(53, 'citizen', 'Joel', 'ZABSONRE', 'Ouagadougou', '+22677741888', 1, NULL, 'email', NULL, NULL, 'joelzabsonre@gmail.com', NULL, '2026-10-01 15:01:46', '$2y$12$XPsW3XAKacc7GzOJu9fVeOPHw2VA8uMArDq7WBSUybWy98hpW/FWu', NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-01 14:57:57', '2026-10-01 14:57:57'),
(57, 'citizen', 'Jane', 'Clayton', 'Ouahigouya', '+17362476372', 1, NULL, 'email', NULL, NULL, 'luqopodi@mailinator.com', NULL, '2026-10-01 15:31:23', '$2y$12$ZmzrWPdQpeH9IO0fN7xtWe84ILjyjTTuRUBq6xGs07VDAre/s9sNe', NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-01 15:30:26', '2026-10-01 15:31:23'),
(58, 'citizen', 'Patrick', 'Belem', 'Ouagadougou', '+22664282572', 1, NULL, 'email', NULL, NULL, 'idosbi11uzum@gmail.com', NULL, '2026-10-01 15:57:24', '$2y$12$UXjmNoi.2vIqsiSq4u/AUOs5SyEGV1r028slMiF6ghB496j0eG0eW', NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-01 15:35:50', '2026-10-01 15:57:24'),
(59, 'citizen', 'Beel', 'Viva', 'Tenkodogo', '+22662524152', 0, NULL, 'email', NULL, NULL, 'cvbgbb@gmail.com', NULL, '2026-10-01 16:00:41', '$2y$12$Fu.21Teq3RTDRgLBCmDFFepGi78pFjBeTfHEpbIvntRIwqJnicUOq', NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-01 15:59:15', '2026-10-01 16:00:41'),
(211, 'citizen', 'KABORE', 'AGNES', 'Ouagadougou', '4444444\'', 1, NULL, 'email', NULL, NULL, 'africadreamersagency@gmail.com', NULL, '2026-10-10 14:35:51', '$2y$12$jrhjjPM4CcxtVtbOg617ge42bwuph4qJrbFhI.aB9dTCLxBdPmCB6', NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-10 14:35:23', '2026-10-10 14:35:51');

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_actions`
--
ALTER TABLE `admin_actions`
  ADD CONSTRAINT `admin_actions_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD CONSTRAINT `contact_messages_declaration_id_foreign` FOREIGN KEY (`declaration_id`) REFERENCES `declarations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `contact_messages_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `contact_messages` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `contact_messages_sender_id_foreign` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `declarations`
--
ALTER TABLE `declarations`
  ADD CONSTRAINT `declarations_mine_declaration_id_foreign` FOREIGN KEY (`mine_declaration_id`) REFERENCES `declarations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `declarations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `declaration_consultations`
--
ALTER TABLE `declaration_consultations`
  ADD CONSTRAINT `declaration_consultations_declaration_id_foreign` FOREIGN KEY (`declaration_id`) REFERENCES `declarations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `declaration_consultations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `declaration_events`
--
ALTER TABLE `declaration_events`
  ADD CONSTRAINT `declaration_events_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `declaration_events_declaration_id_foreign` FOREIGN KEY (`declaration_id`) REFERENCES `declarations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `dismissed_matches`
--
ALTER TABLE `dismissed_matches`
  ADD CONSTRAINT `dismissed_matches_found_declaration_id_foreign` FOREIGN KEY (`found_declaration_id`) REFERENCES `declarations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `dismissed_matches_lost_declaration_id_foreign` FOREIGN KEY (`lost_declaration_id`) REFERENCES `declarations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `restitutions`
--
ALTER TABLE `restitutions`
  ADD CONSTRAINT `restitutions_found_declaration_id_foreign` FOREIGN KEY (`found_declaration_id`) REFERENCES `declarations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `restitutions_initiated_by_foreign` FOREIGN KEY (`initiated_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `restitutions_lost_declaration_id_foreign` FOREIGN KEY (`lost_declaration_id`) REFERENCES `declarations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `testimonials`
--
ALTER TABLE `testimonials`
  ADD CONSTRAINT `testimonials_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
