-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Jun 11, 2026 at 06:49 PM
-- Server version: 11.8.6-MariaDB-log
-- PHP Version: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `u456895615_bot`
--

-- --------------------------------------------------------

--
-- Table structure for table `api_keys`
--

CREATE TABLE `api_keys` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `key` varchar(64) NOT NULL,
  `name` varchar(255) NOT NULL DEFAULT 'Default Key',
  `wait_minutes` int(10) UNSIGNED NOT NULL DEFAULT 3,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `api_keys`
--

INSERT INTO `api_keys` (`id`, `user_id`, `key`, `name`, `wait_minutes`, `is_active`, `last_used_at`, `created_at`, `updated_at`) VALUES
(1, 2, 'sb_kMNI7gu3upul0z0Sv09nfo9jDsrgAKdc3QEWUlFZieVBrpsus7N4wFQld5RT', 'Default Key', 3, 0, '2026-06-03 00:13:32', '2026-06-01 18:23:08', '2026-06-03 00:14:26'),
(2, 2, 'sb_jYg9neZgk5SXzIYKxQnIDKBQP1f1oGnm3283WTh2n8RdBsSdJWqimsWsRcRU', 'new', 1, 1, '2026-06-11 00:03:48', '2026-06-03 00:14:26', '2026-06-11 00:03:48');

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lens_uploads`
--

CREATE TABLE `lens_uploads` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `subscription_id` bigint(20) UNSIGNED NOT NULL,
  `lens_name` varchar(255) DEFAULT NULL,
  `lens_url` varchar(255) DEFAULT NULL,
  `category` varchar(255) DEFAULT NULL,
  `success` tinyint(1) NOT NULL DEFAULT 1,
  `ip_address` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lens_uploads`
--

INSERT INTO `lens_uploads` (`id`, `user_id`, `subscription_id`, `lens_name`, `lens_url`, `category`, `success`, `ip_address`, `created_at`, `updated_at`) VALUES
(1, 2, 1, 'Test Lens', 'https://example.com/lens', 'testing', 1, '127.0.0.1', '2026-06-01 19:21:36', '2026-06-01 19:21:36'),
(2, 2, 1, 'Add a snow dance', 'https://easylens.snapchat.com/chat/06a1ee43-ef29-76a7-8000-be36e8c11e28/publish/submitting', 'video', 1, '127.0.0.1', '2026-06-02 09:11:30', '2026-06-02 09:11:30'),
(3, 2, 1, 'Turn into a demon 😈', 'https://easylens.snapchat.com/chat/06a1ee64-79f6-761f-8000-478e3641c0f5/publish/submitting', 'top_reacted', 1, '127.0.0.1', '2026-06-02 09:20:05', '2026-06-02 09:20:05'),
(4, 2, 1, 'Drop into lava land', 'https://easylens.snapchat.com/chat/06a1f1da-5a89-787c-8000-e62f6ce73002/publish/submitting', 'top', 1, '127.0.0.1', '2026-06-02 13:16:04', '2026-06-02 13:16:04'),
(5, 2, 1, 'Make it dungeon loot', 'https://easylens.snapchat.com/chat/06a1f670-e7d1-7e00-8000-6444c1e2756b/publish/submitting', 'games', 1, '2401:ba80:ac93:260d:803:5736:7506:be08', '2026-06-02 23:29:27', '2026-06-02 23:29:27'),
(6, 2, 1, 'Add a snow dance', 'https://easylens.snapchat.com/chat/06a1f686-6f65-791d-8000-15df0976b668/publish/submitting', 'video', 1, '2401:ba80:ac93:260d:803:5736:7506:be08', '2026-06-02 23:34:46', '2026-06-02 23:34:46'),
(7, 2, 1, '🧁 Add candy bow', 'https://easylens.snapchat.com/chat/06a1f6a8-508c-71b0-8000-8688361139ac/publish/submitting', 'trending', 1, '2401:ba80:ac93:260d:803:5736:7506:be08', '2026-06-02 23:44:12', '2026-06-02 23:44:12'),
(8, 2, 1, 'Turn board into stone', 'https://easylens.snapchat.com/chat/06a1f6de-ec71-77a2-8000-7f06f897bc81/publish/submitting', 'games', 1, '2401:ba80:ac93:260d:803:5736:7506:be08', '2026-06-02 23:58:57', '2026-06-02 23:58:57'),
(9, 2, 1, '🏜️ Switch to desert sunset', 'https://easylens.snapchat.com/chat/06a1f6f5-2ad1-7f9e-8000-e3150b1af58f/publish/submitting', 'video', 1, '2401:ba80:ac93:260d:803:5736:7506:be08', '2026-06-03 00:04:40', '2026-06-03 00:04:40'),
(10, 2, 1, '✨ Turn it into dream rooms', 'https://easylens.snapchat.com/chat/06a1f707-11e1-7e6e-8000-0704c614a61f/publish/submitting', 'top', 1, '2401:ba80:ac93:260d:803:5736:7506:be08', '2026-06-03 00:09:13', '2026-06-03 00:09:13'),
(11, 2, 1, '🌸 Fill with flower field', 'https://easylens.snapchat.com/chat/06a1f717-48fc-7fbf-8000-855724d2949d/publish/submitting', 'video', 1, '2401:ba80:ac93:260d:803:5736:7506:be08', '2026-06-03 00:13:32', '2026-06-03 00:13:32'),
(12, 2, 1, '🧸 Make toys race room', 'https://easylens.snapchat.com/chat/06a1f726-6e80-7a30-8000-2d71a211aa4b/publish/submitting', 'home', 1, '2401:ba80:ac93:260d:803:5736:7506:be08', '2026-06-03 00:17:48', '2026-06-03 00:17:48'),
(13, 2, 1, '🌊 Turn coral into sea', 'https://easylens.snapchat.com/chat/06a1f72f-dd70-763e-8000-268e4734a913/publish/submitting', 'trending', 1, '2401:ba80:ac93:260d:803:5736:7506:be08', '2026-06-03 00:20:07', '2026-06-03 00:20:07'),
(14, 2, 1, 'Show a beach dance', 'https://easylens.snapchat.com/chat/06a1f73c-984b-7e14-8000-630bc3504d72/publish/submitting', 'video', 1, '2401:ba80:ac93:260d:803:5736:7506:be08', '2026-06-03 00:23:27', '2026-06-03 00:23:27');

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2024_01_01_000002_create_packages_table', 1),
(5, '2024_01_01_000003_create_subscriptions_table', 1),
(6, '2024_01_01_000004_create_api_keys_table', 1),
(7, '2024_01_01_000005_create_lens_uploads_table', 1);

-- --------------------------------------------------------

--
-- Table structure for table `packages`
--

CREATE TABLE `packages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `lens_limit` int(11) NOT NULL,
  `duration_days` int(11) NOT NULL DEFAULT 30,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `color` varchar(255) NOT NULL DEFAULT '#6366f1',
  `features` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`features`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `packages`
--

INSERT INTO `packages` (`id`, `name`, `description`, `price`, `lens_limit`, `duration_days`, `is_active`, `color`, `features`, `created_at`, `updated_at`) VALUES
(1, 'Starter', 'Perfect for getting started with Snapchat lens automation.', 9.99, 100, 30, 1, '#6366f1', '[\"100 lenses\\/month\",\"API access\",\"Email support\"]', '2026-06-01 18:10:55', '2026-06-01 18:10:55'),
(2, 'Pro', 'For serious lens creators who want more volume.', 24.99, 300, 30, 1, '#10b981', '[\"300 lenses\\/month\",\"API access\",\"Priority support\",\"Usage analytics\"]', '2026-06-01 18:10:55', '2026-06-01 18:10:55'),
(3, 'Business', 'Unlimited power for agencies and power users.', 59.99, 1000, 30, 1, '#f59e0b', '[\"1000 lenses\\/month\",\"API access\",\"Dedicated support\",\"Advanced analytics\",\"Multi-key access\"]', '2026-06-01 18:10:55', '2026-06-01 18:10:55');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('1sJ7oNWOt7x2l0Ue1OvUv0iMNrMkXb7uXnR0SAZT', NULL, '46.17.174.172', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:98.0) Gecko/20100101 Firefox/98.0', 'eyJfdG9rZW4iOiJQa2pKRVhIRmZ1YkFvdWtqeXhyRVVJQTN1ZkZHMTVLWVVCTXRRcUVNIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9ib3QuZXRlY2gub3JnLnBrXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1780729803),
('2w3nhjsduOgSWeW5tAVmD7vAlmkzYmyluvVpkW02', NULL, '34.10.101.204', 'Mozilla/5.0 (X11; OpenBSD i386) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/36.0.1985.125 Safari/537.36', 'eyJfdG9rZW4iOiJDWXdXYU5kdzczRnllNnZBZkV1MXJJb2FKUzRuNUhKdWRIRlVidW5SIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC93d3cuYm90LmV0ZWNoLm9yZy5wa1wvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=', 1781179730),
('2ZMfoP2rnmVVnUJhVilvfF1i55co9wO3NaRhalUe', NULL, '2a02:4780:11:c0de::e', 'Go-http-client/2.0', 'eyJfdG9rZW4iOiJickZ6ZnB5Sm9hRlM3aEhWTDdnc1duYVg3T05PcGhkMWtYT2lqNzVkIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1781158752),
('61Plr4cV4OznprngQwGLTQKrGsbUeELnsWUl8gZq', NULL, '2a02:4780:11:c0de::e', 'Go-http-client/2.0', 'eyJfdG9rZW4iOiJ1ZVhGTXdyZ0laNU50ZUVxOVpIY28zZFpldEJuTjNiTGE5MGI4VkZlIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1780709007),
('6bMh61arLt7CjMN8AWxTTqJgzHVAkrh9DjZj5Sl4', NULL, '43.246.224.8', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_4_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4.1 Mobile/15E148 Safari/604.1', 'eyJfdG9rZW4iOiJrQUxISExndmZ0N2tFeGFRR0JFZ1paZlZTdVVYVXRRdWdzYkF4dHV0IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9ib3QuZXRlY2gub3JnLnBrXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1780748351),
('87KIOGRFRRgc4HN8vXzl9fc2qGSDZKipZ2pYylDU', NULL, '2a02:4780:11:c0de::e', 'Go-http-client/2.0', 'eyJfdG9rZW4iOiJHVWIzQ2ZCdXhycnZJTWpMY1F4bUc2eHFYOWJGZUdxalhhcVdKSkFCIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1781058134),
('A8mEvojeryhYJ4bi3bQeGCsau8dBSAfL2IBRX9eZ', NULL, '52.2.130.179', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0 ;Build/0220;', 'eyJfdG9rZW4iOiJEcVhLakhmNG8yNGRaTmh6MkVEUmFnTHlqa29EZzBiOWhueW9tREdqIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9ib3QuZXRlY2gub3JnLnBrXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1780679887),
('AjdexSspwqwoyzDDB1DNeASP6JiXdzXjrZr6YQYO', NULL, '2a02:4780:11:c0de::e', 'Go-http-client/2.0', 'eyJfdG9rZW4iOiIzY29haTVEREVVeVJOd0lHT0ZQVDdtT096ME5yczJON3FsSnV4dGF5IiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1781158752),
('AllPUfBZhSbikKAx1NpvsfaK9bAraCAhhQ2wgL7U', NULL, '149.57.180.38', 'Mozilla/5.0 (X11; Linux i686; rv:109.0) Gecko/20100101 Firefox/120.0', 'eyJfdG9rZW4iOiJvT0YxSmJBdk85UWJEbmtHYThxbWp2bEZqMzdLZmd0M090RWlKYjZCIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC93d3cuYm90LmV0ZWNoLm9yZy5wa1wvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=', 1781042518),
('aRia5qVqSTYiyrcIcCFRGCGt1LCZ6TUn2kBoNOZX', NULL, '52.2.130.179', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0', 'eyJfdG9rZW4iOiIxWmdaSWtHUm0wdWJza2NGR0tMbXRLQnRQS0FNQmFzM1dmSU5lUDF6IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC93d3cuYm90LmV0ZWNoLm9yZy5wayIsInJvdXRlIjpudWxsfSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1780679887),
('B6xt95gXyJQSd0tUzpWaUdWAhw4rNgWObPRp8aYh', NULL, '204.48.25.212', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJFdXhPVHJ4ZXo2cGc4NzBZZVdiSUFOQ2M5eWRGckx2QUp4Tm9MS0xyIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC93d3cuYm90LmV0ZWNoLm9yZy5wa1wvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=', 1780750191),
('BJeDPcNaGE7JY4b62t5N48EgT5S6vZMNu69SJG4j', NULL, '52.2.130.179', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_13_6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/67.0.3396.99 Safari/537.36', 'eyJfdG9rZW4iOiJ6M0VqRWRYMGtvSTMwazlGMlBwOHdjeUd1YnptWHBHWmFHWFAwY0dDIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC93d3cuYm90LmV0ZWNoLm9yZy5wayIsInJvdXRlIjpudWxsfSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1780679553),
('c2Y7TyovhQCUfUtbfW1TMp3YAb7NkPYIWY8wlLx8', NULL, '52.2.130.179', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiI4TGlXQ3JCa3FLNTY0bTdoMVRlc0p4QXdha3dsaUxCUkx4SGdCMEpoIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9ib3QuZXRlY2gub3JnLnBrXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1780679554),
('cIl32nWtkh9gmtmUTPaYPeZzWxVbMIYEQqIYeUCc', NULL, '2602:80d:1003::15', 'Mozilla/5.0 (compatible; CensysInspect/1.1; +https://about.censys.io/)', 'eyJfdG9rZW4iOiI4eTJxTkFmTTh2bnFGMG5mZjJTNVBCaVRWSHJpbHo0bzJHeDFBQjNOIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9ib3QuZXRlY2gub3JnLnBrIiwicm91dGUiOm51bGx9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19', 1781049839),
('cUSwrK7qkkmb6VGmlZ1Kub8ohnHbuQ2Hi11fDOWe', NULL, '2a02:4780:11:c0de::e', 'Go-http-client/2.0', 'eyJfdG9rZW4iOiJWT1hKTlUwcGxmd2Jua21QUGhMTTZMU2txemdJWjA3UGFkaDZZTGtEIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1780808718),
('CUvrqW0PWrcW5rorRMmILHDyBz0gsbBTVnWXee5g', NULL, '2a02:4780:11:c0de::e', 'Go-http-client/2.0', 'eyJfdG9rZW4iOiJYUGZBRXBydUFOdEgwQ2JxOWpuOWhMaWx0NXJ6WG9TWVo3UXFwaFdyIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1780709007),
('FaQy73bklgwDrFKRlh77E20BGeI2G9eQnOzctC22', NULL, '149.57.180.171', 'Mozilla/5.0 (X11; Linux i686; rv:109.0) Gecko/20100101 Firefox/120.0', 'eyJfdG9rZW4iOiIyUUt1bDJDeGlqME9pQlhPV2JKbEF4bmJlenpiSXlMRzQzdHdsRFo2IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC93d3cuYm90LmV0ZWNoLm9yZy5wa1wvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=', 1780812997),
('GdCX5OB4IOxUftZBJhPhM9r2ORsdh1KC2bNRnyiq', NULL, '2a02:4780:11:c0de::e', 'Go-http-client/2.0', 'eyJfdG9rZW4iOiJJNEljV2lFenRCZ3BueDRVTDZrdzJKU2pXWU1haXJNM0FZcEJWcEFHIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1780925005),
('htMWYKf8yxAWYudTMvTmMLfUJJQsku9UYx5lZzmx', NULL, '149.57.180.183', 'Mozilla/5.0 (X11; Linux i686; rv:109.0) Gecko/20100101 Firefox/120.0', 'eyJfdG9rZW4iOiJ6dHYzRGM3aW8yU3lKVDE0VG92ODRheEk0aHJQUnlydGI2RGpHanVLIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC93d3cuYm90LmV0ZWNoLm9yZy5wayIsInJvdXRlIjpudWxsfSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1780783421),
('IP3HnFjPekYcCDMXbyZo62wFPyxb0qDWkysVVHla', 2, '103.196.161.128', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_4_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4.1 Mobile/15E148 Safari/604.1', 'eyJfdG9rZW4iOiI4dmNCTmdwd0ZTNmNyRWFIT2plYm9Pam1KQ2ZyT2d1RE1oQTdqdzRNIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9ib3QuZXRlY2gub3JnLnBrXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6Mn0=', 1781178132),
('JAAM3xLpav9NQuZRqy9zGTyEwsnoNejQvRZnIj2r', NULL, '2602:80d:1003::15', 'Mozilla/5.0 (compatible; CensysInspect/1.1; +https://about.censys.io/)', 'eyJfdG9rZW4iOiJFUjRGVUpOSmN6eWxRZ3J6dXc1bUcwbU9TRkNCbVpaa2h4TFRuZ05CIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9ib3QuZXRlY2gub3JnLnBrXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1781049846),
('KLZi1XFNNpmKMGiQt4BB2hzLoRprLBsDhBA84EI3', NULL, '52.2.130.179', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0 ;Build/0220;', 'eyJfdG9rZW4iOiJBUUZCRUpBZ28xMWEydG1VeGlWOVBUckVRZkxod0NLdklweE5PUVk0IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9ib3QuZXRlY2gub3JnLnBrIiwicm91dGUiOm51bGx9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19', 1780679887),
('KRb6hLW8ZIbJOVJxCFcDedWh64N0umRFT3plZa7o', NULL, '2a02:4780:11:c0de::e', 'Go-http-client/2.0', 'eyJfdG9rZW4iOiIzdEU3UVNFcDNUV29kY3B1M2hIRWFDM0hiMVYyUjRCWTFyaEF2OGd0IiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1780968873),
('Kx0fm9fZdX6p8t0Vh8pDtZkfofiRkdf0jtdYj1ey', NULL, '2a02:4780:11:c0de::e', 'Go-http-client/2.0', 'eyJfdG9rZW4iOiJ1RkppUXROcGg5TzREcjhqNU1KQm1RUXdZOTI3WHdVMXhzOXZxYkN2IiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1780808718),
('NdvnU72ouHgPY8qkq7BBUgJEqJu1nNlLGSX8QuqV', NULL, '2a02:4780:11:c0de::e', 'Go-http-client/2.0', 'eyJfdG9rZW4iOiJYNWFiVm01QVJxaUhRcmtJdERta2t3TW55TFRTZHg1eXp4cmJlV2dhIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1780925005),
('NFSThbhgXxAyH7zN2AQWll51AQx9PEJi1ItcBOKh', NULL, '2a02:4780:11:c0de::e', 'Go-http-client/2.0', 'eyJfdG9rZW4iOiJzWmtvTEF4M3Fkd1p1VmtkTlVsdXNTUUx4WWxPMGR4ZGFiTGNRbFhaIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1781058134),
('R1UiJmDXQ4y9ZzVovMZiHXa7XNshEpuwNs54xQ4J', NULL, '46.17.174.172', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:98.0) Gecko/20100101 Firefox/98.0', 'eyJfdG9rZW4iOiJOd2J2RzU5eVI2Z3owakE5VENPdkhXRTlNM3BSaFJLMENoT0lwenRCIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9ib3QuZXRlY2gub3JnLnBrIiwicm91dGUiOm51bGx9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19', 1780729803),
('sM3NVMs3lpzUe6o2RAUc95Vdi85JS6XDAcY9fgGN', NULL, '52.2.130.179', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_13_6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/67.0.3396.99 Safari/537.36', 'eyJfdG9rZW4iOiJlVnp1YWRvUnJxSzdJa3pRb2VJQ21PWFU1NkF6SWpjcldGOFRHZU9tIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC93d3cuYm90LmV0ZWNoLm9yZy5wa1wvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=', 1780679554),
('tYjGFrEqBFTUHDt3w0fFtQ6hbEPxlmUgyewfIapA', 2, '2401:ba80:aa91:6470:48a3:82e0:a470:9864', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.6 Safari/605.1.15', 'eyJfdG9rZW4iOiJTaFZPRkZvTUJjbmFMc1dvZVlKWGZrcFZqOHBTbUR6bEg2N0lSWFV4IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9ib3QuZXRlY2gub3JnLnBrXC9kYXNoYm9hcmQiLCJyb3V0ZSI6InVzZXIuZGFzaGJvYXJkIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjJ9', 1781201813),
('U4H9DkDnGB4CAXSc4ziR3kd3rIh34vR0gWrL9JaF', NULL, '52.2.130.179', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJrdFdsZFJzOUg0WTk0MzQ1SWZLSE1UUERCUkZZWE56T3B2WmdUVHptIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9ib3QuZXRlY2gub3JnLnBrIiwicm91dGUiOm51bGx9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19', 1780679553),
('Uf1YttxeA9bxVEZfdxUctMT0rwIrFpYfUSQ8jU0O', 2, '116.71.165.247', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.6 Safari/605.1.15', 'eyJfdG9rZW4iOiJQRkFCSDdLa1N2RXdaYTFWU2VGUkR0Qno1RlFsQzNXWDBDc2JKVTk5IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9ib3QuZXRlY2gub3JnLnBrXC9kYXNoYm9hcmRcL2FwaS1rZXlzIiwicm91dGUiOiJ1c2VyLmFwaS1rZXlzIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjJ9', 1781048284),
('wuFMYg1H91l4gghdvLLftPPbTZw7hkSYbaMGdqYc', NULL, '2a02:4780:11:c0de::e', 'Go-http-client/2.0', 'eyJfdG9rZW4iOiJHYVNEU0RUR2g5R000U1I5YTZxNFQxekxibnJmZkh5eUJuZ0ZlVFJzIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1780968873),
('xMaGCbBHXHBY5ggBfLZfti4t4sX1FOcCTNfy8YI3', NULL, '34.59.173.132', 'Mozilla/5.0 (Windows NT 5.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/31.0.1650.16 Safari/537.36', 'eyJfdG9rZW4iOiJvMFBacTdBazJ4a09KbUlnWWJnTEo5dEpJT2lmNlVmQTM4NUdkYUpqIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9ib3QuZXRlY2gub3JnLnBrXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1781179734),
('YeNE0UX2jWvf4oz0ABWDPI1nYOgL4trBXuJ6Ghlf', NULL, '52.2.130.179', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0', 'eyJfdG9rZW4iOiJGVUFkM3F5bHdMaGhMRnVVT3pYb2VyQ3ppOTBkdWoydTVWUGJ4VjNMIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC93d3cuYm90LmV0ZWNoLm9yZy5wa1wvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=', 1780679887),
('yqQGYf0IaiZnfZ8O0omMl2on6NQinj0oSH7Xqvtw', NULL, '178.128.32.245', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJmN3NyRmhRMGdNV1kxTDV6UUloUExEQ3JaUGZKdzFwUElqZU53V0FFIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9ib3QuZXRlY2gub3JnLnBrXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1780730173),
('zTlXx9AtZF0pq0iNHzaC3ItlEPcE0wkHUoaqlxag', NULL, '178.128.227.49', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJ4NUZveExkMlhnc1pzbFhSTlZ3ZW05eUg0S2RQYWt6SGdiQVJUQ2ZJIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC93d3cuYm90LmV0ZWNoLm9yZy5wa1wvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=', 1781099109);

-- --------------------------------------------------------

--
-- Table structure for table `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `package_id` bigint(20) UNSIGNED NOT NULL,
  `status` enum('active','expired','cancelled','pending') NOT NULL DEFAULT 'pending',
  `starts_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `expires_at` datetime NOT NULL,
  `lens_limit` int(11) NOT NULL,
  `lenses_used` int(11) NOT NULL DEFAULT 0,
  `payment_reference` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscriptions`
--

INSERT INTO `subscriptions` (`id`, `user_id`, `package_id`, `status`, `starts_at`, `expires_at`, `lens_limit`, `lenses_used`, `payment_reference`, `created_at`, `updated_at`) VALUES
(1, 2, 3, 'active', '2026-06-03 00:23:27', '2026-07-01 23:20:51', 1000, 15, 'MANUAL-6A1E13D3381C8', '2026-06-01 18:20:51', '2026-06-03 00:23:27'),
(2, 3, 3, 'active', '2026-06-03 20:16:53', '2026-07-03 20:16:53', 1000, 0, 'MANUAL-6A208BB557EB4', '2026-06-03 20:16:53', '2026-06-03 20:16:53');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `is_admin` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `is_admin`, `is_active`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Admin', 'admin@gmail.com', '$2y$12$zxFY2DO2t2CzH1ZcSRbwfOmfzPNG6sdjLG8ECUG8yM9tJ9C6ckAUq', 1, 1, 'OZIb3xGhnLDTqw8zLctw9VmAwwx07m05Wo7wKsP0AfY4GyekH0aD77AjPzVq', '2026-06-01 18:10:55', '2026-06-02 22:02:17'),
(2, 'test', 'user@gmail.com', '$2y$12$TtDEPuflxe.AP7vuoidtneqj60C6zRxsdIqAK01LNKPIYfeE3vl8W', 0, 1, 'qer1qrsaAbRUA4UrSSYoq0uK0ds3dIulZBVMbWmpmXMMy4TnI0q1CleFecQ8', '2026-06-01 18:20:14', '2026-06-02 21:27:37'),
(3, 'hidayet', 'hidayet@gmail.com', '$2y$12$8kfrLC/A9FzdoucmwX70tePfl0uPi8nCpVqwfPzsmxWWQcnBvCSp.', 0, 1, NULL, '2026-06-03 20:16:41', '2026-06-03 20:16:41');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `api_keys`
--
ALTER TABLE `api_keys`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `api_keys_key_unique` (`key`),
  ADD KEY `api_keys_user_id_foreign` (`user_id`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  ADD KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `lens_uploads`
--
ALTER TABLE `lens_uploads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `lens_uploads_user_id_foreign` (`user_id`),
  ADD KEY `lens_uploads_subscription_id_foreign` (`subscription_id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `packages`
--
ALTER TABLE `packages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `subscriptions_user_id_foreign` (`user_id`),
  ADD KEY `subscriptions_package_id_foreign` (`package_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `api_keys`
--
ALTER TABLE `api_keys`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lens_uploads`
--
ALTER TABLE `lens_uploads`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `packages`
--
ALTER TABLE `packages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `api_keys`
--
ALTER TABLE `api_keys`
  ADD CONSTRAINT `api_keys_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lens_uploads`
--
ALTER TABLE `lens_uploads`
  ADD CONSTRAINT `lens_uploads_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lens_uploads_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD CONSTRAINT `subscriptions_package_id_foreign` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `subscriptions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
