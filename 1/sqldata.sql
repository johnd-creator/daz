-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.0.30 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.1.0.6537
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

-- Dumping structure for table cems.config
CREATE TABLE IF NOT EXISTS `config` (
  `config_id` int NOT NULL AUTO_INCREMENT,
  `config_name` varchar(255) NOT NULL,
  `config_value` varchar(255) NOT NULL,
  PRIMARY KEY (`config_id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=latin1;

-- Dumping data for table cems.config: ~19 rows (approximately)
INSERT INTO `config` (`config_id`, `config_name`, `config_value`) VALUES
	(1, 'client_id', '660af438e7a849ef66f58a9ffe9046c0'),
	(2, 'secret_id', 'a023c3326dad9548261d06434f693dc5df6a19a6d6d3d1b55130712bdf365d73'),
	(3, 'verification_url', 'http://cemsadmin.mwsolusi.com/verification.php'),
	(4, 'company', 'PT. Indonesia Power Banten 1 Suralaya OMU'),
	(5, 'phone', '0254 601252'),
	(6, 'province', '16'),
	(7, 'country', 'Indonesia'),
	(8, 'lt', '-5.8889154'),
	(9, 'lg', '106.0337805'),
	(10, 'logo', 'ip.png'),
	(11, 'address', 'Jl. Yos Sudarso PLTU Banten 1 Suralaya OMU Kel. Suralaya Kec. Pulomerak KOTA CILEGON - PULOMERAK'),
	(12, 'interval', '5'),
	(13, 'klhk_url', 'https://ditppu.menlhk.go.id/sispekv2/api/v2/'),
	(14, 'klhk_get_token', 'token'),
	(15, 'klhk_get_cerobong', 'cerobong'),
	(16, 'klhk_get_parameter', 'parameter'),
	(17, 'klhk_submit', 'submit'),
	(18, 'isKirim', '0'),
	(19, 'telegram', '2117533667:AAGyJCz86_DfrBSkLZUpFccJwU6UhmN0rLE');

-- Dumping structure for table cems.parameter
CREATE TABLE IF NOT EXISTS `parameter` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cerobong_id` int NOT NULL DEFAULT '1',
  `parameter_code` varchar(110) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `parameter_name` varchar(110) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `parameter_type` varchar(110) NOT NULL,
  `parameter_threshold` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `parameter_unit` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `parameter_color` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `parameter_status` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `parameter_adjust` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `parameter_normalize` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `parameter_correction` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `parameter_constant` varchar(50) DEFAULT '0',
  `parameter_modbus_address` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `parameter_modbus_datatype` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `parameter_modbus_registertype` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=latin1;

-- Dumping data for table cems.parameter: ~12 rows (approximately)
INSERT INTO `parameter` (`id`, `cerobong_id`, `parameter_code`, `parameter_name`, `parameter_type`, `parameter_threshold`, `parameter_unit`, `parameter_color`, `parameter_status`, `parameter_adjust`, `parameter_normalize`, `parameter_correction`, `parameter_constant`, `parameter_modbus_address`, `parameter_modbus_datatype`, `parameter_modbus_registertype`) VALUES
	(1, 1, 'NOx', 'Nitrogen Oksida (NOx)', 'analog', '700', 'mg/Nm3', '#7367f0', 'active', '0', '0', '7', '8.4', '3112', 'float32', 'holding'),
	(2, 1, 'SO2', 'Sulfur Dioksida (SO2)', 'analog', '550', 'mg/Nm3', '#28c76f', 'active', '0', '0', '7', '8.4', '3150', 'float32', 'holding'),
	(3, 1, 'PM', 'Partikulat (PM)', 'analog', '100', 'mg/Nm3', '#ff9f43', 'active', '0', '0', '7', '8.4', '3100', 'float32', 'holding'),
	(4, 1, 'CO2', 'Karbondioksida (CO2)', 'analog', '25', '%', '#00cfe8', 'active', '0', '0', '7', '8.4', '3124', 'float32', 'holding'),
	(5, 1, 'Hg', 'Merkuri (Hg)', 'analog', '0.03', 'mg/Nm3', '#ff0000', 'active', '0', '0', '7', '8.4', '3106', 'float32', 'holding'),
	(6, 1, 'O2', 'Oksigen', 'analog', '30', '%', '#ffff00', 'active', '0', '0', '0', '0', '3114', 'float32', 'holding'),
	(7, 1, 'Flow', 'Flow', 'analog', '30', 'm/s', '#ff29a6', 'active', '0', '0', '0', '0', '3102', 'float32', 'holding'),
	(8, 1, 'Laju_alir', 'Laju Alir', 'analog', '400', 'm3/s', '#ff29b6', 'active', '44.15625', '0', '0', '0', '3102', 'float32', 'holding'),
	(9, 1, 'CO', 'Carbon Monoksida (CO)', 'analog', '400', 'mg/Nm3', '#ff29b6', 'active', '0', '0', '0', '0', '3126', 'float32', 'holding'),
	(10, 1, 'humidity', 'Humidity', 'analog', '400', '%', '#765fb4', 'active', '0', '0', '0', '0', '3104', 'float32', 'holding'),
	(11, 1, 'pressure', 'Pressure', 'analog', '400', 'kPa', '#ff29b6', 'active', '0', '0', '0', '0', '3118', 'float32', 'holding'),
	(12, 1, 'temperature', 'Temperature', 'analog', '400', 'c', '#ff29b6', 'active', '0', '0', '0', '0', '3122', 'float32', 'holding');

-- Dumping structure for table cems.roles
CREATE TABLE IF NOT EXISTS `roles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC;

-- Dumping data for table cems.roles: ~3 rows (approximately)
INSERT INTO `roles` (`id`, `name`) VALUES
	(1, 'Admin'),
	(2, 'Engineer'),
	(3, 'Operator');

-- Dumping structure for table cems.stack
CREATE TABLE IF NOT EXISTS `stack` (
  `id` int NOT NULL AUTO_INCREMENT,
  `stack_name` varchar(110) DEFAULT NULL,
  `status` int DEFAULT '1',
  `modbus_ip` varchar(50) DEFAULT NULL,
  `modbus_port` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `created_by` varchar(50) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `updated_by` varchar(50) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table cems.stack: ~0 rows (approximately)
INSERT INTO `stack` (`id`, `stack_name`, `status`, `modbus_ip`, `modbus_port`, `created_at`, `created_by`, `updated_at`, `updated_by`, `deleted_at`, `deleted_by`) VALUES
	(1, 'Stack 1', 1, '172.16.201.132', '502', '2024-04-25 08:09:13', 'Admin', '2024-04-25 08:09:14', 'Admin', NULL, NULL);

-- Dumping structure for table cems.user
CREATE TABLE IF NOT EXISTS `user` (
  `user_id` int NOT NULL AUTO_INCREMENT,
  `user_email` varchar(255) NOT NULL,
  `user_pass` varchar(255) NOT NULL,
  `user_full` varchar(255) NOT NULL,
  `user_role` varchar(255) NOT NULL,
  `user_status` varchar(255) NOT NULL,
  `user_notif` varchar(255) NOT NULL,
  `user_telegram` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=latin1;

-- Dumping data for table cems.user: ~4 rows (approximately)
INSERT INTO `user` (`user_id`, `user_email`, `user_pass`, `user_full`, `user_role`, `user_status`, `user_notif`, `user_telegram`) VALUES
	(1, 'admin@cems.co.id', '$2y$10$FGd6MTeihSm0.Xb/PMUfbuauK7qSX/P5SgZRz7qLUQL1MAkMMk5ji', 'Administrator', 'Administrator', '', '1', NULL),
	(2, 'andika.ruslan@gmail.com', '$2y$10$CHKXL8kjP9ysWyk4nkFjp.2mitfwhQqAIUu.e1siLilKDI8rjGn9O', 'Ruslan Andika', 'Admin', '', '1', '5006859312'),
	(3, 'mochamadnasrulajaib@gmail.com', '$2y$10$ddmbgbCqyMjdP3eO/Z.VJOYTJThbYt0rixiYJGSwXFFnpNVl8oHdW', 'Mochamad Nasrul', 'Admin', '', '1', ''),
	(4, 'hanung.wisnu@indonesiapower.co.id', '$2y$10$3nu0dEoK1N8jWZknaQuLOuRMyiBS36wvir46qv2IZ5n.JqLEvoh2W', 'Hanung Wisnu Pratama', 'Admin', '', '1', '5023852680');

-- Dumping structure for table cems.users
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(110) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `email` varchar(110) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `password` varchar(110) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `role_id` int DEFAULT NULL,
  `isEmail` int DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC;

-- Dumping data for table cems.users: ~3 rows (approximately)
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role_id`, `isEmail`, `created_at`, `updated_at`, `deleted_at`) VALUES
	(1, 'Ruslan Andika', 'andika.ruslan@gmail.com', '$2a$10$wp0ZIDB7dbwSJHT/1v02AOGiCd6x.woIlqy369czBTnzVEg9Qj7Wi', 1, 1, '2021-05-23 08:14:18', '2021-05-26 06:48:06', NULL),
	(2, 'Ade', 'ade@gmail.com', '$2a$10$wp0ZIDB7dbwSJHT/1v02AOGiCd6x.woIlqy369czBTnzVEg9Qj7Wi', 2, 1, '2021-05-25 01:42:36', '2021-06-20 07:52:55', '2021-06-20 07:52:55'),
	(3, 'Ilham O', 'ilham@gmail.com', '$2a$10$wp0ZIDB7dbwSJHT/1v02AOGiCd6x.woIlqy369czBTnzVEg9Qj7Wi', 2, 1, '2021-05-26 07:22:58', '2021-06-27 08:58:48', NULL);

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
