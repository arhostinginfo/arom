-- =====================================================================================================================
-- Nursery app: FRESH, COMPLETE database (03/12/2026). All 72 tables, empty of business data.
-- Built from every migration (39, up to 2026_12_02_000001_add_email_to_parties) plus the standard seeder:
--   units (2), currencies (INR, USD, EUR), financial years, GST tax structures (0/5/12/18/28%), UOMs and other
--   migration defaults, 4 roles, 118 permissions, and ONE Admin user: admin@nursery.local with the default password
--   from database/seeders/DatabaseSeeder.php. CHANGE THAT PASSWORD right after the first login.
-- No customers, enquiries, quotations, POs, sales orders, invoices, AMC data or company details: enter them fresh.
--
-- HOW TO USE (phpMyAdmin), this REPLACES everything in the database:
--   1. Take a backup (Export) of the current database first.
--   2. Select the app's database (the DB_DATABASE of the server's .env), Import this file. It drops and recreates
--      every table; it has no CREATE DATABASE / USE line, so it goes into the database you selected.
--      (Or: drop all tables first, then import.)
--   3. On the server, empty storage/app/private/documents (old uploads would belong to records that no longer exist).
--   4. Upload the latest code, open /admin/clear-cache, log in as Admin, change the password, then fill in
--      Admin > Masters > Company (name, GSTIN, address, logo, Bill from).
-- Do NOT also run the step files (amc-live-server.sql, crm-live-server-*.sql, tax-invoice-bill-from.sql, party-email.sql): this file
-- already contains all their changes, and running them again fails with "duplicate column".
-- =====================================================================================================================


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `activities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `enquiry_id` bigint(20) unsigned NOT NULL,
  `activity_type` enum('Call','Email','WhatsApp') NOT NULL,
  `activity_date` date NOT NULL,
  `details` text NOT NULL,
  `next_action` varchar(255) DEFAULT NULL,
  `target_date` date DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activities_created_by_foreign` (`created_by`),
  KEY `activities_enquiry_id_id_index` (`enquiry_id`,`id`),
  KEY `activities_enquiry_date_index` (`enquiry_id`,`activity_date`),
  CONSTRAINT `activities_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `activities_enquiry_id_foreign` FOREIGN KEY (`enquiry_id`) REFERENCES `enquiries` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `activities` DISABLE KEYS */;
/*!40000 ALTER TABLE `activities` ENABLE KEYS */;
DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `user_name` varchar(100) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `subject_type` varchar(255) DEFAULT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `subject_label` varchar(191) DEFAULT NULL,
  `description` varchar(500) NOT NULL,
  `changes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`changes`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `activity_logs_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  KEY `activity_logs_action_index` (`action`),
  KEY `activity_logs_created_at_index` (`created_at`),
  KEY `activity_logs_action_id_index` (`action`,`id`),
  KEY `activity_logs_user_created_index` (`user_id`,`created_at`),
  CONSTRAINT `activity_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
DROP TABLE IF EXISTS `amc_client_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `amc_client_lines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `amc_client_id` bigint(20) unsigned NOT NULL,
  `line_no` smallint(5) unsigned NOT NULL,
  `location_1` varchar(150) DEFAULT NULL,
  `location_2` varchar(150) DEFAULT NULL,
  `amc_planter_id` bigint(20) unsigned DEFAULT NULL,
  `planter_qty` int(10) unsigned DEFAULT NULL,
  `amc_plant_id` bigint(20) unsigned DEFAULT NULL,
  `plant_qty` int(10) unsigned DEFAULT NULL,
  `rate` decimal(12,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `amc_client_lines_amc_planter_id_foreign` (`amc_planter_id`),
  KEY `amc_client_lines_amc_plant_id_foreign` (`amc_plant_id`),
  KEY `amc_client_lines_amc_client_id_line_no_index` (`amc_client_id`,`line_no`),
  CONSTRAINT `amc_client_lines_amc_client_id_foreign` FOREIGN KEY (`amc_client_id`) REFERENCES `amc_clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `amc_client_lines_amc_plant_id_foreign` FOREIGN KEY (`amc_plant_id`) REFERENCES `amc_plants` (`id`),
  CONSTRAINT `amc_client_lines_amc_planter_id_foreign` FOREIGN KEY (`amc_planter_id`) REFERENCES `amc_planters` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `amc_client_lines` DISABLE KEYS */;
/*!40000 ALTER TABLE `amc_client_lines` ENABLE KEYS */;
DROP TABLE IF EXISTS `amc_clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `amc_clients` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `party_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `amc_vertical_id` bigint(20) unsigned NOT NULL,
  `gardener_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `amc_clients_name_unique` (`name`),
  UNIQUE KEY `amc_clients_party_id_unique` (`party_id`),
  KEY `amc_clients_amc_vertical_id_foreign` (`amc_vertical_id`),
  KEY `amc_clients_created_by_foreign` (`created_by`),
  KEY `amc_clients_updated_by_foreign` (`updated_by`),
  KEY `amc_clients_gardener_id_foreign` (`gardener_id`),
  CONSTRAINT `amc_clients_amc_vertical_id_foreign` FOREIGN KEY (`amc_vertical_id`) REFERENCES `amc_verticals` (`id`),
  CONSTRAINT `amc_clients_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `amc_clients_gardener_id_foreign` FOREIGN KEY (`gardener_id`) REFERENCES `amc_employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `amc_clients_party_id_foreign` FOREIGN KEY (`party_id`) REFERENCES `parties` (`id`) ON DELETE SET NULL,
  CONSTRAINT `amc_clients_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `amc_clients` DISABLE KEYS */;
/*!40000 ALTER TABLE `amc_clients` ENABLE KEYS */;
DROP TABLE IF EXISTS `amc_contracts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `amc_contracts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `amc_client_id` bigint(20) unsigned NOT NULL,
  `amc_type_id` bigint(20) unsigned NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `billing_cycle` enum('Monthly','Quarterly','Half-yearly','Yearly') NOT NULL,
  `visit_plan` varchar(255) DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `operation_manager_id` bigint(20) unsigned DEFAULT NULL,
  `gardener_id` bigint(20) unsigned DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `amc_contracts_amc_type_id_foreign` (`amc_type_id`),
  KEY `amc_contracts_operation_manager_id_foreign` (`operation_manager_id`),
  KEY `amc_contracts_gardener_id_foreign` (`gardener_id`),
  KEY `amc_contracts_created_by_foreign` (`created_by`),
  KEY `amc_contracts_updated_by_foreign` (`updated_by`),
  KEY `amc_contracts_status_end_date_index` (`status`,`end_date`),
  KEY `amc_contracts_amc_client_id_status_end_date_index` (`amc_client_id`,`status`,`end_date`),
  KEY `amc_contracts_created_at_index` (`created_at`),
  CONSTRAINT `amc_contracts_amc_client_id_foreign` FOREIGN KEY (`amc_client_id`) REFERENCES `amc_clients` (`id`),
  CONSTRAINT `amc_contracts_amc_type_id_foreign` FOREIGN KEY (`amc_type_id`) REFERENCES `amc_types` (`id`),
  CONSTRAINT `amc_contracts_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `amc_contracts_gardener_id_foreign` FOREIGN KEY (`gardener_id`) REFERENCES `amc_employees` (`id`),
  CONSTRAINT `amc_contracts_operation_manager_id_foreign` FOREIGN KEY (`operation_manager_id`) REFERENCES `amc_employees` (`id`),
  CONSTRAINT `amc_contracts_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `amc_contracts` DISABLE KEYS */;
/*!40000 ALTER TABLE `amc_contracts` ENABLE KEYS */;
DROP TABLE IF EXISTS `amc_employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `amc_employees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `role` enum('Operation Manager','Gardener','Other') NOT NULL,
  `mobile` varchar(10) DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `amc_employees_code_unique` (`code`),
  UNIQUE KEY `amc_employees_name_unique` (`name`),
  KEY `amc_employees_created_by_foreign` (`created_by`),
  KEY `amc_employees_updated_by_foreign` (`updated_by`),
  KEY `amc_employees_status_role_name_index` (`status`,`role`,`name`),
  CONSTRAINT `amc_employees_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `amc_employees_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `amc_employees` DISABLE KEYS */;
/*!40000 ALTER TABLE `amc_employees` ENABLE KEYS */;
DROP TABLE IF EXISTS `amc_files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `amc_files` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `amc_contract_id` bigint(20) unsigned NOT NULL,
  `category` varchar(20) NOT NULL,
  `path` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `mime` varchar(100) DEFAULT NULL,
  `size` bigint(20) unsigned NOT NULL DEFAULT 0,
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `amc_files_uploaded_by_foreign` (`uploaded_by`),
  KEY `amc_files_amc_contract_id_category_index` (`amc_contract_id`,`category`),
  KEY `amc_files_category_created_at_index` (`category`,`created_at`),
  CONSTRAINT `amc_files_amc_contract_id_foreign` FOREIGN KEY (`amc_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `amc_files_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `amc_files` DISABLE KEYS */;
/*!40000 ALTER TABLE `amc_files` ENABLE KEYS */;
DROP TABLE IF EXISTS `amc_planters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `amc_planters` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `amc_planters_name_unique` (`name`),
  KEY `amc_planters_created_by_foreign` (`created_by`),
  KEY `amc_planters_updated_by_foreign` (`updated_by`),
  KEY `amc_planters_is_active_name_index` (`is_active`,`name`),
  CONSTRAINT `amc_planters_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `amc_planters_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `amc_planters` DISABLE KEYS */;
/*!40000 ALTER TABLE `amc_planters` ENABLE KEYS */;
DROP TABLE IF EXISTS `amc_plants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `amc_plants` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `size` varchar(50) DEFAULT NULL,
  `rate` decimal(15,2) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `amc_plants_name_unique` (`name`),
  KEY `amc_plants_created_by_foreign` (`created_by`),
  KEY `amc_plants_updated_by_foreign` (`updated_by`),
  KEY `amc_plants_is_active_name_index` (`is_active`,`name`),
  CONSTRAINT `amc_plants_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `amc_plants_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `amc_plants` DISABLE KEYS */;
/*!40000 ALTER TABLE `amc_plants` ENABLE KEYS */;
DROP TABLE IF EXISTS `amc_return_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `amc_return_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `amc_return_id` bigint(20) unsigned NOT NULL,
  `line_no` smallint(5) unsigned NOT NULL,
  `amc_client_line_id` bigint(20) unsigned DEFAULT NULL,
  `location_2` varchar(150) DEFAULT NULL,
  `amc_planter_id` bigint(20) unsigned DEFAULT NULL,
  `planter_qty` int(10) unsigned DEFAULT NULL,
  `amc_plant_id` bigint(20) unsigned DEFAULT NULL,
  `plant_size` varchar(50) DEFAULT NULL,
  `plant_qty` int(10) unsigned DEFAULT NULL,
  `rate` decimal(15,2) DEFAULT NULL,
  `quality` enum('Reusable','Needs Treatment','Repairable','Dead') DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `amc_return_items_amc_client_line_id_foreign` (`amc_client_line_id`),
  KEY `amc_return_items_amc_planter_id_foreign` (`amc_planter_id`),
  KEY `amc_return_items_amc_plant_id_foreign` (`amc_plant_id`),
  KEY `amc_return_items_amc_return_id_line_no_index` (`amc_return_id`,`line_no`),
  CONSTRAINT `amc_return_items_amc_client_line_id_foreign` FOREIGN KEY (`amc_client_line_id`) REFERENCES `amc_client_lines` (`id`) ON DELETE SET NULL,
  CONSTRAINT `amc_return_items_amc_plant_id_foreign` FOREIGN KEY (`amc_plant_id`) REFERENCES `amc_plants` (`id`),
  CONSTRAINT `amc_return_items_amc_planter_id_foreign` FOREIGN KEY (`amc_planter_id`) REFERENCES `amc_planters` (`id`),
  CONSTRAINT `amc_return_items_amc_return_id_foreign` FOREIGN KEY (`amc_return_id`) REFERENCES `amc_returns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `amc_return_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `amc_return_items` ENABLE KEYS */;
DROP TABLE IF EXISTS `amc_returns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `amc_returns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `amc_client_id` bigint(20) unsigned NOT NULL,
  `amc_client_line_id` bigint(20) unsigned DEFAULT NULL,
  `location_1` varchar(150) DEFAULT NULL,
  `location_2` varchar(150) DEFAULT NULL,
  `request_date` date NOT NULL,
  `replace_date` date DEFAULT NULL,
  `reported_by_id` bigint(20) unsigned DEFAULT NULL,
  `amc_type_id` bigint(20) unsigned DEFAULT NULL,
  `amc_plant_id` bigint(20) unsigned DEFAULT NULL,
  `plant_size` varchar(50) DEFAULT NULL,
  `qty` int(10) unsigned DEFAULT NULL,
  `rate` decimal(15,2) DEFAULT NULL,
  `gardener_id` bigint(20) unsigned DEFAULT NULL,
  `return_remark` varchar(500) DEFAULT NULL,
  `quality` enum('Reusable','Needs Treatment','Repairable','Dead') DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `amc_returns_amc_client_line_id_foreign` (`amc_client_line_id`),
  KEY `amc_returns_reported_by_id_foreign` (`reported_by_id`),
  KEY `amc_returns_amc_type_id_foreign` (`amc_type_id`),
  KEY `amc_returns_amc_plant_id_foreign` (`amc_plant_id`),
  KEY `amc_returns_gardener_id_foreign` (`gardener_id`),
  KEY `amc_returns_created_by_foreign` (`created_by`),
  KEY `amc_returns_updated_by_foreign` (`updated_by`),
  KEY `amc_returns_request_date_id_index` (`request_date`,`id`),
  KEY `amc_returns_amc_client_id_request_date_index` (`amc_client_id`,`request_date`),
  CONSTRAINT `amc_returns_amc_client_id_foreign` FOREIGN KEY (`amc_client_id`) REFERENCES `amc_clients` (`id`),
  CONSTRAINT `amc_returns_amc_client_line_id_foreign` FOREIGN KEY (`amc_client_line_id`) REFERENCES `amc_client_lines` (`id`) ON DELETE SET NULL,
  CONSTRAINT `amc_returns_amc_plant_id_foreign` FOREIGN KEY (`amc_plant_id`) REFERENCES `amc_plants` (`id`),
  CONSTRAINT `amc_returns_amc_type_id_foreign` FOREIGN KEY (`amc_type_id`) REFERENCES `amc_types` (`id`),
  CONSTRAINT `amc_returns_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `amc_returns_gardener_id_foreign` FOREIGN KEY (`gardener_id`) REFERENCES `amc_employees` (`id`),
  CONSTRAINT `amc_returns_reported_by_id_foreign` FOREIGN KEY (`reported_by_id`) REFERENCES `amc_employees` (`id`),
  CONSTRAINT `amc_returns_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `amc_returns` DISABLE KEYS */;
/*!40000 ALTER TABLE `amc_returns` ENABLE KEYS */;
DROP TABLE IF EXISTS `amc_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `amc_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `amc_types_name_unique` (`name`),
  KEY `amc_types_created_by_foreign` (`created_by`),
  KEY `amc_types_updated_by_foreign` (`updated_by`),
  KEY `amc_types_is_active_name_index` (`is_active`,`name`),
  CONSTRAINT `amc_types_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `amc_types_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `amc_types` DISABLE KEYS */;
/*!40000 ALTER TABLE `amc_types` ENABLE KEYS */;
DROP TABLE IF EXISTS `amc_verticals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `amc_verticals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `amc_verticals_name_unique` (`name`),
  KEY `amc_verticals_created_by_foreign` (`created_by`),
  KEY `amc_verticals_updated_by_foreign` (`updated_by`),
  KEY `amc_verticals_is_active_name_index` (`is_active`,`name`),
  CONSTRAINT `amc_verticals_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `amc_verticals_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `amc_verticals` DISABLE KEYS */;
/*!40000 ALTER TABLE `amc_verticals` ENABLE KEYS */;
DROP TABLE IF EXISTS `app_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `app_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(60) NOT NULL,
  `value` varchar(255) DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `app_settings_key_unique` (`key`),
  KEY `app_settings_updated_by_foreign` (`updated_by`),
  CONSTRAINT `app_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `app_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `app_settings` ENABLE KEYS */;
DROP TABLE IF EXISTS `approval_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `approval_rules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `document_type` varchar(30) NOT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT 1,
  `approve_above_amount` decimal(15,2) DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `approval_rules_document_type_unique` (`document_type`),
  KEY `approval_rules_updated_by_foreign` (`updated_by`),
  CONSTRAINT `approval_rules_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `approval_rules` DISABLE KEYS */;
INSERT INTO `approval_rules` VALUES (1,'quotation',1,100000.00,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(2,'sales_order',1,NULL,NULL,'2026-12-03 01:59:46','2026-12-03 01:59:46'),(3,'purchase_order',1,100000.00,NULL,'2026-12-03 01:59:47','2026-12-03 01:59:47'),(4,'stock_transfer',1,NULL,NULL,'2026-12-03 01:59:47','2026-12-03 01:59:47');
/*!40000 ALTER TABLE `approval_rules` ENABLE KEYS */;
DROP TABLE IF EXISTS `approvals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `approvals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `approvable_type` varchar(40) NOT NULL,
  `approvable_id` bigint(20) unsigned NOT NULL,
  `action` enum('Submitted','Approved','Rejected','Approved automatically') NOT NULL,
  `amount` decimal(15,2) DEFAULT NULL,
  `remarks` varchar(500) DEFAULT NULL,
  `acted_by` bigint(20) unsigned DEFAULT NULL,
  `acted_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `approvals_acted_by_foreign` (`acted_by`),
  KEY `approvals_subject_index` (`approvable_type`,`approvable_id`,`id`),
  CONSTRAINT `approvals_acted_by_foreign` FOREIGN KEY (`acted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `approvals` DISABLE KEYS */;
/*!40000 ALTER TABLE `approvals` ENABLE KEYS */;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
DROP TABLE IF EXISTS `cities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cities_name_unique` (`name`),
  KEY `cities_created_by_foreign` (`created_by`),
  KEY `cities_updated_by_foreign` (`updated_by`),
  KEY `cities_is_active_sort_order_name_index` (`is_active`,`sort_order`,`name`),
  KEY `cities_active_name_index` (`is_active`,`name`),
  CONSTRAINT `cities_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cities_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `cities` DISABLE KEYS */;
INSERT INTO `cities` VALUES (1,'Pune',1,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(2,'Mumbai',2,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(3,'Thane',3,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(4,'Navi Mumbai',4,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(5,'Nashik',5,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(6,'Nagpur',6,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(7,'Aurangabad',7,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(8,'Kolhapur',8,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(9,'Bengaluru',9,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(10,'Hyderabad',10,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(11,'Chennai',11,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(12,'Delhi',12,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(13,'Gurugram',13,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(14,'Noida',14,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(15,'Ahmedabad',15,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(16,'Kolkata',16,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(17,'Goa',17,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42');
/*!40000 ALTER TABLE `cities` ENABLE KEYS */;
DROP TABLE IF EXISTS `companies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `companies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `gstin` varchar(15) DEFAULT NULL,
  `pan` varchar(10) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(191) DEFAULT NULL,
  `bill_from_name` varchar(150) DEFAULT NULL,
  `bill_from_address` text DEFAULT NULL,
  `bill_from_gstin` varchar(15) DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `companies_updated_by_foreign` (`updated_by`),
  CONSTRAINT `companies_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `companies` DISABLE KEYS */;
/*!40000 ALTER TABLE `companies` ENABLE KEYS */;
DROP TABLE IF EXISTS `contacts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contacts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `contact_no` varchar(20) DEFAULT NULL,
  `party_id` bigint(20) unsigned DEFAULT NULL,
  `prospect_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `mobile_digits` varchar(20) DEFAULT NULL,
  `whatsapp` varchar(20) DEFAULT NULL,
  `email` varchar(191) DEFAULT NULL,
  `alternate_no` varchar(20) DEFAULT NULL,
  `preferred_communication` varchar(20) DEFAULT NULL,
  `is_decision_maker` tinyint(1) NOT NULL DEFAULT 0,
  `is_influencer` tinyint(1) NOT NULL DEFAULT 0,
  `is_purchase_contact` tinyint(1) NOT NULL DEFAULT 0,
  `is_facility_contact` tinyint(1) NOT NULL DEFAULT 0,
  `is_billing_contact` tinyint(1) NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `contacts_contact_no_unique` (`contact_no`),
  KEY `contacts_created_by_foreign` (`created_by`),
  KEY `contacts_updated_by_foreign` (`updated_by`),
  KEY `contacts_prospect_name_index` (`prospect_id`,`deleted_at`,`name`),
  KEY `contacts_party_name_index` (`party_id`,`deleted_at`,`name`),
  KEY `contacts_name_index` (`deleted_at`,`name`),
  KEY `contacts_mobile_digits_index` (`mobile_digits`),
  CONSTRAINT `contacts_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `contacts_party_id_foreign` FOREIGN KEY (`party_id`) REFERENCES `parties` (`id`),
  CONSTRAINT `contacts_prospect_id_foreign` FOREIGN KEY (`prospect_id`) REFERENCES `prospects` (`id`),
  CONSTRAINT `contacts_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `contacts` DISABLE KEYS */;
/*!40000 ALTER TABLE `contacts` ENABLE KEYS */;
DROP TABLE IF EXISTS `currencies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `currencies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `country` varchar(100) NOT NULL,
  `code` varchar(3) NOT NULL,
  `symbol` varchar(5) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `currencies_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `currencies` DISABLE KEYS */;
INSERT INTO `currencies` VALUES (1,'India','INR','₹','2026-12-03 01:59:55','2026-12-03 01:59:55'),(2,'United States','USD','$','2026-12-03 01:59:55','2026-12-03 01:59:55'),(3,'Euro area','EUR','€','2026-12-03 01:59:55','2026-12-03 01:59:55');
/*!40000 ALTER TABLE `currencies` ENABLE KEYS */;
DROP TABLE IF EXISTS `customer_po_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customer_po_lines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_po_id` bigint(20) unsigned NOT NULL,
  `line_no` smallint(5) unsigned NOT NULL,
  `item_id` bigint(20) unsigned NOT NULL,
  `description` varchar(255) NOT NULL,
  `uom_id` bigint(20) unsigned DEFAULT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `rate` decimal(15,4) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_po_lines_item_id_foreign` (`item_id`),
  KEY `customer_po_lines_uom_id_foreign` (`uom_id`),
  KEY `customer_po_lines_po_index` (`customer_po_id`,`line_no`),
  CONSTRAINT `customer_po_lines_customer_po_id_foreign` FOREIGN KEY (`customer_po_id`) REFERENCES `customer_pos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_po_lines_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  CONSTRAINT `customer_po_lines_uom_id_foreign` FOREIGN KEY (`uom_id`) REFERENCES `uoms` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `customer_po_lines` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_po_lines` ENABLE KEYS */;
DROP TABLE IF EXISTS `customer_pos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customer_pos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `unit_id` bigint(20) unsigned NOT NULL,
  `financial_year_id` bigint(20) unsigned NOT NULL,
  `source` varchar(10) NOT NULL DEFAULT 'crm',
  `enquiry_id` bigint(20) unsigned DEFAULT NULL,
  `quotation_id` bigint(20) unsigned DEFAULT NULL,
  `po_no` varchar(60) NOT NULL,
  `po_date` date NOT NULL,
  `party_id` bigint(20) unsigned DEFAULT NULL,
  `prospect_id` bigint(20) unsigned DEFAULT NULL,
  `site` varchar(255) DEFAULT NULL,
  `po_value` decimal(15,2) NOT NULL,
  `po_quantity` decimal(15,3) DEFAULT NULL,
  `valid_from` date DEFAULT NULL,
  `valid_to` date DEFAULT NULL,
  `target_delivery_date` date DEFAULT NULL,
  `revised_delivery_date` date DEFAULT NULL,
  `revised_reason` varchar(255) DEFAULT NULL,
  `delivered_on` date DEFAULT NULL,
  `payment_terms` varchar(255) DEFAULT NULL,
  `tax_terms` varchar(150) DEFAULT NULL,
  `contact_name` varchar(150) DEFAULT NULL,
  `received_by` bigint(20) unsigned DEFAULT NULL,
  `received_date` date NOT NULL,
  `remarks` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_pos_financial_year_id_foreign` (`financial_year_id`),
  KEY `customer_pos_quotation_id_foreign` (`quotation_id`),
  KEY `customer_pos_prospect_id_foreign` (`prospect_id`),
  KEY `customer_pos_received_by_foreign` (`received_by`),
  KEY `customer_pos_created_by_foreign` (`created_by`),
  KEY `customer_pos_updated_by_foreign` (`updated_by`),
  KEY `customer_pos_unit_date_index` (`unit_id`,`po_date`),
  KEY `customer_pos_enquiry_deleted_index` (`enquiry_id`,`deleted_at`),
  KEY `customer_pos_unit_number_index` (`unit_id`,`po_no`),
  KEY `customer_pos_party_po_index` (`party_id`,`po_no`),
  KEY `customer_pos_unit_delivery_index` (`unit_id`,`delivered_on`,`target_delivery_date`),
  CONSTRAINT `customer_pos_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `customer_pos_enquiry_id_foreign` FOREIGN KEY (`enquiry_id`) REFERENCES `enquiries` (`id`),
  CONSTRAINT `customer_pos_financial_year_id_foreign` FOREIGN KEY (`financial_year_id`) REFERENCES `financial_years` (`id`),
  CONSTRAINT `customer_pos_party_id_foreign` FOREIGN KEY (`party_id`) REFERENCES `parties` (`id`),
  CONSTRAINT `customer_pos_prospect_id_foreign` FOREIGN KEY (`prospect_id`) REFERENCES `prospects` (`id`),
  CONSTRAINT `customer_pos_quotation_id_foreign` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`),
  CONSTRAINT `customer_pos_received_by_foreign` FOREIGN KEY (`received_by`) REFERENCES `employees` (`id`),
  CONSTRAINT `customer_pos_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`),
  CONSTRAINT `customer_pos_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `customer_pos` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_pos` ENABLE KEYS */;
DROP TABLE IF EXISTS `documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `documentable_type` varchar(40) NOT NULL,
  `documentable_id` bigint(20) unsigned NOT NULL,
  `category` varchar(40) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `path` varchar(255) NOT NULL,
  `mime` varchar(120) DEFAULT NULL,
  `size` int(10) unsigned NOT NULL,
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `documents_uploaded_by_foreign` (`uploaded_by`),
  KEY `documents_subject_index` (`documentable_type`,`documentable_id`,`id`),
  CONSTRAINT `documents_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `documents` ENABLE KEYS */;
DROP TABLE IF EXISTS `employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `email` varchar(191) DEFAULT NULL,
  `joining_date` date DEFAULT NULL,
  `address` text DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employees_code_unique` (`code`),
  UNIQUE KEY `employees_user_id_unique` (`user_id`),
  KEY `employees_created_by_foreign` (`created_by`),
  KEY `employees_updated_by_foreign` (`updated_by`),
  KEY `employees_status_name_index` (`status`,`name`),
  KEY `employees_name_index` (`name`),
  KEY `employees_status_deleted_name_index` (`status`,`deleted_at`,`name`),
  CONSTRAINT `employees_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employees_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employees_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `employees` DISABLE KEYS */;
/*!40000 ALTER TABLE `employees` ENABLE KEYS */;
DROP TABLE IF EXISTS `enquiries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `enquiries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `unit_id` bigint(20) unsigned NOT NULL,
  `financial_year_id` bigint(20) unsigned NOT NULL,
  `enquiry_no` varchar(30) NOT NULL,
  `enquiry_date` date NOT NULL,
  `lead_source_id` bigint(20) unsigned DEFAULT NULL,
  `sub_source` varchar(150) DEFAULT NULL,
  `competitor_details` varchar(255) DEFAULT NULL,
  `prospect_type` enum('New','Existing Client','Referral') DEFAULT NULL,
  `party_id` bigint(20) unsigned DEFAULT NULL,
  `prospect_id` bigint(20) unsigned DEFAULT NULL,
  `industry` varchar(100) DEFAULT NULL,
  `industry_type_id` bigint(20) unsigned DEFAULT NULL,
  `city_id` bigint(20) unsigned DEFAULT NULL,
  `address` text DEFAULT NULL,
  `website` varchar(191) DEFAULT NULL,
  `contact_name` varchar(100) DEFAULT NULL,
  `contact_no` varchar(20) DEFAULT NULL,
  `contact_no_digits` varchar(20) DEFAULT NULL,
  `service_category_id` bigint(20) unsigned DEFAULT NULL,
  `approx_requirement` varchar(255) DEFAULT NULL,
  `estimated_value` decimal(15,2) DEFAULT NULL,
  `expected_closing_date` date DEFAULT NULL,
  `lead_rating` enum('Hot','Warm','Cold') DEFAULT NULL,
  `assigned_to` bigint(20) unsigned DEFAULT NULL,
  `next_action` varchar(255) DEFAULT NULL,
  `next_action_date` date DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `status` enum('Open','PO received','Lost') NOT NULL DEFAULT 'Open',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `enquiries_number_unique` (`unit_id`,`financial_year_id`,`enquiry_no`),
  KEY `enquiries_financial_year_id_foreign` (`financial_year_id`),
  KEY `enquiries_lead_source_id_foreign` (`lead_source_id`),
  KEY `enquiries_party_id_foreign` (`party_id`),
  KEY `enquiries_prospect_id_foreign` (`prospect_id`),
  KEY `enquiries_industry_type_id_foreign` (`industry_type_id`),
  KEY `enquiries_city_id_foreign` (`city_id`),
  KEY `enquiries_service_category_id_foreign` (`service_category_id`),
  KEY `enquiries_created_by_foreign` (`created_by`),
  KEY `enquiries_updated_by_foreign` (`updated_by`),
  KEY `enquiries_unit_date_index` (`unit_id`,`enquiry_date`),
  KEY `enquiries_unit_due_index` (`unit_id`,`status`,`next_action_date`),
  KEY `enquiries_unit_rating_index` (`unit_id`,`status`,`lead_rating`),
  KEY `enquiries_unit_closing_index` (`unit_id`,`status`,`expected_closing_date`),
  KEY `enquiries_assignee_due_index` (`assigned_to`,`status`,`next_action_date`),
  KEY `enquiries_unit_open_date_index` (`unit_id`,`deleted_at`,`status`,`enquiry_date`),
  KEY `enquiries_unit_figures_index` (`unit_id`,`deleted_at`,`enquiry_date`,`lead_source_id`,`service_category_id`),
  KEY `enquiries_unit_next_index` (`unit_id`,`next_action_date`),
  KEY `enquiries_unit_expected_index` (`unit_id`,`expected_closing_date`),
  KEY `enquiries_unit_contact_index` (`unit_id`,`contact_no`),
  KEY `enquiries_unit_number_index` (`unit_id`,`enquiry_no`),
  KEY `enquiries_unit_contact_digits_index` (`unit_id`,`contact_no_digits`),
  CONSTRAINT `enquiries_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `employees` (`id`),
  CONSTRAINT `enquiries_city_id_foreign` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`),
  CONSTRAINT `enquiries_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `enquiries_financial_year_id_foreign` FOREIGN KEY (`financial_year_id`) REFERENCES `financial_years` (`id`),
  CONSTRAINT `enquiries_industry_type_id_foreign` FOREIGN KEY (`industry_type_id`) REFERENCES `industry_types` (`id`),
  CONSTRAINT `enquiries_lead_source_id_foreign` FOREIGN KEY (`lead_source_id`) REFERENCES `lead_sources` (`id`),
  CONSTRAINT `enquiries_party_id_foreign` FOREIGN KEY (`party_id`) REFERENCES `parties` (`id`),
  CONSTRAINT `enquiries_prospect_id_foreign` FOREIGN KEY (`prospect_id`) REFERENCES `prospects` (`id`),
  CONSTRAINT `enquiries_service_category_id_foreign` FOREIGN KEY (`service_category_id`) REFERENCES `service_categories` (`id`),
  CONSTRAINT `enquiries_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`),
  CONSTRAINT `enquiries_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `enquiries` DISABLE KEYS */;
/*!40000 ALTER TABLE `enquiries` ENABLE KEYS */;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
DROP TABLE IF EXISTS `financial_years`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `financial_years` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(5) NOT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date NOT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `financial_years_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `financial_years` DISABLE KEYS */;
INSERT INTO `financial_years` VALUES (1,'26-27','2026-04-01','2027-03-31',1,'2026-12-03 01:59:55','2026-12-03 01:59:55'),(2,'27-28','2027-04-01','2028-03-31',0,'2026-12-03 01:59:55','2026-12-03 01:59:55');
/*!40000 ALTER TABLE `financial_years` ENABLE KEYS */;
DROP TABLE IF EXISTS `grn_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `grn_lines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `grn_id` bigint(20) unsigned NOT NULL,
  `line_no` smallint(5) unsigned NOT NULL,
  `purchase_order_id` bigint(20) unsigned DEFAULT NULL,
  `purchase_order_line_id` bigint(20) unsigned DEFAULT NULL,
  `item_id` bigint(20) unsigned NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `hsn_code` varchar(10) DEFAULT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `accepted_quantity` decimal(15,3) NOT NULL DEFAULT 0.000,
  `rejected_quantity` decimal(15,3) NOT NULL DEFAULT 0.000,
  `uom_id` bigint(20) unsigned DEFAULT NULL,
  `rate` decimal(15,4) NOT NULL,
  `taxable_value` decimal(15,2) NOT NULL,
  `tax_structure_id` bigint(20) unsigned DEFAULT NULL,
  `cgst_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `sgst_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `igst_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `cgst_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `sgst_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `igst_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `grn_lines_purchase_order_id_foreign` (`purchase_order_id`),
  KEY `grn_lines_uom_id_foreign` (`uom_id`),
  KEY `grn_lines_tax_structure_id_foreign` (`tax_structure_id`),
  KEY `grn_lines_grn_id_line_no_index` (`grn_id`,`line_no`),
  KEY `grn_lines_purchase_order_line_id_index` (`purchase_order_line_id`),
  KEY `grn_lines_item_id_index` (`item_id`),
  CONSTRAINT `grn_lines_grn_id_foreign` FOREIGN KEY (`grn_id`) REFERENCES `grns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `grn_lines_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  CONSTRAINT `grn_lines_purchase_order_id_foreign` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`),
  CONSTRAINT `grn_lines_purchase_order_line_id_foreign` FOREIGN KEY (`purchase_order_line_id`) REFERENCES `purchase_order_lines` (`id`),
  CONSTRAINT `grn_lines_tax_structure_id_foreign` FOREIGN KEY (`tax_structure_id`) REFERENCES `tax_structures` (`id`),
  CONSTRAINT `grn_lines_uom_id_foreign` FOREIGN KEY (`uom_id`) REFERENCES `uoms` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `grn_lines` DISABLE KEYS */;
/*!40000 ALTER TABLE `grn_lines` ENABLE KEYS */;
DROP TABLE IF EXISTS `grns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `grns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `unit_id` bigint(20) unsigned NOT NULL,
  `financial_year_id` bigint(20) unsigned NOT NULL,
  `grn_no` varchar(30) DEFAULT NULL,
  `grn_date` date DEFAULT NULL,
  `invoice_type` varchar(10) NOT NULL DEFAULT 'Purchase',
  `party_id` bigint(20) unsigned NOT NULL,
  `currency_id` bigint(20) unsigned DEFAULT NULL,
  `invoice_no` varchar(40) NOT NULL,
  `active_invoice_no` varchar(40) DEFAULT NULL,
  `invoice_date` date NOT NULL,
  `invoice_amount` decimal(15,2) NOT NULL,
  `transporter_id` bigint(20) unsigned DEFAULT NULL,
  `vehicle_no` varchar(20) DEFAULT NULL,
  `eway_bill_no` varchar(20) DEFAULT NULL,
  `eway_bill_date` date DEFAULT NULL,
  `customer_id` bigint(20) unsigned DEFAULT NULL,
  `sales_order_id` bigint(20) unsigned DEFAULT NULL,
  `remarks` varchar(1000) DEFAULT NULL,
  `supply_type` varchar(20) NOT NULL,
  `taxable_value` decimal(15,2) NOT NULL DEFAULT 0.00,
  `cgst_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `sgst_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `igst_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `grand_total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `match_status` varchar(20) NOT NULL DEFAULT 'Pending match',
  `matched_by` bigint(20) unsigned DEFAULT NULL,
  `matched_at` timestamp NULL DEFAULT NULL,
  `quality_status` varchar(20) NOT NULL DEFAULT 'Pending',
  `quality_by` bigint(20) unsigned DEFAULT NULL,
  `quality_at` timestamp NULL DEFAULT NULL,
  `quality_remarks` varchar(500) DEFAULT NULL,
  `stock_posted` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'Saved',
  `status_reason` varchar(500) DEFAULT NULL,
  `cancelled_by` bigint(20) unsigned DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `grns_number_unique` (`unit_id`,`financial_year_id`,`grn_no`),
  UNIQUE KEY `grns_supplier_invoice_unique` (`party_id`,`financial_year_id`,`active_invoice_no`),
  KEY `grns_financial_year_id_foreign` (`financial_year_id`),
  KEY `grns_currency_id_foreign` (`currency_id`),
  KEY `grns_transporter_id_foreign` (`transporter_id`),
  KEY `grns_customer_id_foreign` (`customer_id`),
  KEY `grns_matched_by_foreign` (`matched_by`),
  KEY `grns_quality_by_foreign` (`quality_by`),
  KEY `grns_cancelled_by_foreign` (`cancelled_by`),
  KEY `grns_created_by_foreign` (`created_by`),
  KEY `grns_updated_by_foreign` (`updated_by`),
  KEY `grns_unit_match_index` (`unit_id`,`financial_year_id`,`match_status`),
  KEY `grns_unit_quality_index` (`unit_id`,`financial_year_id`,`quality_status`),
  KEY `grns_unit_date_index` (`unit_id`,`financial_year_id`,`invoice_date`),
  KEY `grns_sales_order_id_index` (`sales_order_id`),
  CONSTRAINT `grns_cancelled_by_foreign` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `grns_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `grns_currency_id_foreign` FOREIGN KEY (`currency_id`) REFERENCES `currencies` (`id`),
  CONSTRAINT `grns_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `parties` (`id`),
  CONSTRAINT `grns_financial_year_id_foreign` FOREIGN KEY (`financial_year_id`) REFERENCES `financial_years` (`id`),
  CONSTRAINT `grns_matched_by_foreign` FOREIGN KEY (`matched_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `grns_party_id_foreign` FOREIGN KEY (`party_id`) REFERENCES `parties` (`id`),
  CONSTRAINT `grns_quality_by_foreign` FOREIGN KEY (`quality_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `grns_sales_order_id_foreign` FOREIGN KEY (`sales_order_id`) REFERENCES `sales_orders` (`id`),
  CONSTRAINT `grns_transporter_id_foreign` FOREIGN KEY (`transporter_id`) REFERENCES `transporters` (`id`),
  CONSTRAINT `grns_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`),
  CONSTRAINT `grns_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `grns` DISABLE KEYS */;
/*!40000 ALTER TABLE `grns` ENABLE KEYS */;
DROP TABLE IF EXISTS `hsn_sac_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hsn_sac_codes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(10) NOT NULL,
  `type` enum('HSN','SAC') NOT NULL DEFAULT 'HSN',
  `description` varchar(255) DEFAULT NULL,
  `tax_structure_id` bigint(20) unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hsn_sac_codes_code_type_unique` (`code`,`type`),
  KEY `hsn_sac_codes_tax_structure_id_foreign` (`tax_structure_id`),
  KEY `hsn_sac_codes_created_by_foreign` (`created_by`),
  KEY `hsn_sac_codes_updated_by_foreign` (`updated_by`),
  CONSTRAINT `hsn_sac_codes_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hsn_sac_codes_tax_structure_id_foreign` FOREIGN KEY (`tax_structure_id`) REFERENCES `tax_structures` (`id`),
  CONSTRAINT `hsn_sac_codes_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `hsn_sac_codes` DISABLE KEYS */;
/*!40000 ALTER TABLE `hsn_sac_codes` ENABLE KEYS */;
DROP TABLE IF EXISTS `industry_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `industry_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `industry_types_name_unique` (`name`),
  KEY `industry_types_created_by_foreign` (`created_by`),
  KEY `industry_types_updated_by_foreign` (`updated_by`),
  KEY `industry_types_is_active_sort_order_name_index` (`is_active`,`sort_order`,`name`),
  CONSTRAINT `industry_types_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `industry_types_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `industry_types` DISABLE KEYS */;
INSERT INTO `industry_types` VALUES (1,'Corporate',1,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(2,'Mall',2,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(3,'Hotel',3,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(4,'Hospital',4,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(5,'Builder',5,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(6,'Other',6,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42');
/*!40000 ALTER TABLE `industry_types` ENABLE KEYS */;
DROP TABLE IF EXISTS `item_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `item_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `type` enum('Sales','Purchase','Both') NOT NULL DEFAULT 'Both',
  `item_no_prefix` varchar(10) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `item_categories_name_unique` (`name`),
  KEY `item_categories_created_by_foreign` (`created_by`),
  KEY `item_categories_updated_by_foreign` (`updated_by`),
  CONSTRAINT `item_categories_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `item_categories_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `item_categories` DISABLE KEYS */;
/*!40000 ALTER TABLE `item_categories` ENABLE KEYS */;
DROP TABLE IF EXISTS `items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `party_id` bigint(20) unsigned DEFAULT NULL,
  `item_category_id` bigint(20) unsigned DEFAULT NULL,
  `description` varchar(255) NOT NULL,
  `item_no` varchar(50) NOT NULL,
  `internal_item_no` varchar(50) DEFAULT NULL,
  `type` enum('Sales','Purchase','Both') NOT NULL,
  `hsn_sac_code_id` bigint(20) unsigned NOT NULL,
  `uom_id` bigint(20) unsigned NOT NULL,
  `tax_structure_id` bigint(20) unsigned NOT NULL,
  `price` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `currency_id` bigint(20) unsigned DEFAULT NULL,
  `min_stock` decimal(15,3) DEFAULT NULL,
  `max_stock` decimal(15,3) DEFAULT NULL,
  `weight_per_piece` decimal(15,3) DEFAULT NULL,
  `packaging_qty` decimal(15,3) DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `items_item_no_unique` (`item_no`),
  KEY `items_item_category_id_foreign` (`item_category_id`),
  KEY `items_hsn_sac_code_id_foreign` (`hsn_sac_code_id`),
  KEY `items_uom_id_foreign` (`uom_id`),
  KEY `items_tax_structure_id_foreign` (`tax_structure_id`),
  KEY `items_currency_id_foreign` (`currency_id`),
  KEY `items_created_by_foreign` (`created_by`),
  KEY `items_updated_by_foreign` (`updated_by`),
  KEY `items_party_status_index` (`party_id`,`status`,`type`,`item_no`),
  KEY `items_description_index` (`deleted_at`,`description`),
  KEY `items_internal_no_index` (`internal_item_no`),
  CONSTRAINT `items_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `items_currency_id_foreign` FOREIGN KEY (`currency_id`) REFERENCES `currencies` (`id`),
  CONSTRAINT `items_hsn_sac_code_id_foreign` FOREIGN KEY (`hsn_sac_code_id`) REFERENCES `hsn_sac_codes` (`id`),
  CONSTRAINT `items_item_category_id_foreign` FOREIGN KEY (`item_category_id`) REFERENCES `item_categories` (`id`),
  CONSTRAINT `items_party_id_foreign` FOREIGN KEY (`party_id`) REFERENCES `parties` (`id`),
  CONSTRAINT `items_tax_structure_id_foreign` FOREIGN KEY (`tax_structure_id`) REFERENCES `tax_structures` (`id`),
  CONSTRAINT `items_uom_id_foreign` FOREIGN KEY (`uom_id`) REFERENCES `uoms` (`id`),
  CONSTRAINT `items_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `items` DISABLE KEYS */;
/*!40000 ALTER TABLE `items` ENABLE KEYS */;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
DROP TABLE IF EXISTS `lead_sources`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lead_sources` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lead_sources_name_unique` (`name`),
  KEY `lead_sources_created_by_foreign` (`created_by`),
  KEY `lead_sources_updated_by_foreign` (`updated_by`),
  KEY `lead_sources_is_active_sort_order_name_index` (`is_active`,`sort_order`,`name`),
  CONSTRAINT `lead_sources_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lead_sources_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `lead_sources` DISABLE KEYS */;
INSERT INTO `lead_sources` VALUES (1,'Website',1,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(2,'Google',2,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(3,'Instagram',3,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(4,'Facebook',4,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(5,'LinkedIn',5,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(6,'WhatsApp',6,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(7,'Phone Call',7,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(8,'Email',8,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(9,'Existing Client',9,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(10,'Referral',10,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(11,'BNI',11,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(12,'Event/Exhibition',12,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(13,'Architect',13,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(14,'Interior Designer',14,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(15,'Facility Management Company',15,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(16,'Builder',16,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(17,'Direct Visit',17,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(18,'Other',18,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42');
/*!40000 ALTER TABLE `lead_sources` ENABLE KEYS */;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_10_07_000001_add_admin_fields_to_users_table',1),(5,'2026_10_07_000002_create_units_tables',1),(6,'2026_10_07_000003_create_activity_logs_table',1),(7,'2026_10_07_220903_create_permission_tables',1),(8,'2026_10_08_000001_create_financial_years_and_number_series_tables',1),(9,'2026_10_08_000002_create_currencies_and_parties_tables',1),(10,'2026_10_08_000003_create_prospects_table',1),(11,'2026_10_08_000004_create_quotations_tables',1),(12,'2026_10_08_000005_add_list_and_report_indexes',1),(13,'2026_10_13_000001_create_crm_masters_tables',1),(14,'2026_10_13_000002_create_enquiries_site_visits_activities_tables',1),(15,'2026_10_13_000003_add_crm_quotation_fields',1),(16,'2026_10_13_000004_create_customer_pos_and_documents_tables',1),(17,'2026_10_14_000001_add_crm_list_and_dashboard_indexes',1),(18,'2026_10_14_000002_add_contact_no_digits_to_enquiries',1),(19,'2026_10_14_000003_create_module_settings_and_contacts_tables',1),(20,'2026_10_15_000001_create_sales_tables',1),(21,'2026_10_18_000001_add_picker_indexes',1),(22,'2026_10_18_000002_sales_review_fixes',1),(23,'2026_10_22_000001_create_app_settings_table',1),(24,'2026_10_23_000001_add_tax_structure_to_quotations',1),(25,'2026_10_23_100001_add_logo_path_to_companies',1),(26,'2026_10_27_100001_create_purchase_orders_tables',1),(27,'2026_10_27_200001_create_stock_transfers_tables',1),(28,'2026_10_27_300001_create_grns_tables',1),(29,'2026_10_29_000001_add_direct_customer_pos',1),(30,'2026_11_02_000001_add_customer_po_id_to_sales_orders',1),(31,'2026_11_21_000001_create_amc_tables',1),(32,'2026_11_22_000001_add_gardener_to_amc_clients',1),(33,'2026_11_22_000002_add_party_to_amc_clients',1),(34,'2026_11_23_000001_create_amc_return_items',1),(35,'2026_11_23_000002_add_rate_and_row_quality_to_amc',1),(36,'2026_11_26_000001_add_delivery_dates_to_customer_pos',1),(37,'2026_11_28_000001_add_rate_to_amc_lines',1),(38,'2026_11_29_000001_add_bill_from_to_companies',1),(39,'2026_12_02_000001_add_email_to_parties',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
DROP TABLE IF EXISTS `model_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `model_has_permissions` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `model_has_permissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `model_has_permissions` ENABLE KEYS */;
DROP TABLE IF EXISTS `model_has_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `model_has_roles` (
  `role_id` bigint(20) unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `model_has_roles` DISABLE KEYS */;
INSERT INTO `model_has_roles` VALUES (1,'user',1);
/*!40000 ALTER TABLE `model_has_roles` ENABLE KEYS */;
DROP TABLE IF EXISTS `module_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `module_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `module` varchar(40) NOT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `module_settings_module_unique` (`module`),
  KEY `module_settings_updated_by_foreign` (`updated_by`),
  CONSTRAINT `module_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `module_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `module_settings` ENABLE KEYS */;
DROP TABLE IF EXISTS `number_series`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `number_series` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `document_type` varchar(30) NOT NULL,
  `prefix` varchar(10) NOT NULL,
  `next_number` int(10) unsigned NOT NULL DEFAULT 1,
  `unit_id` bigint(20) unsigned NOT NULL,
  `financial_year_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `number_series_document_type_unit_id_financial_year_id_unique` (`document_type`,`unit_id`,`financial_year_id`),
  KEY `number_series_unit_id_foreign` (`unit_id`),
  KEY `number_series_financial_year_id_foreign` (`financial_year_id`),
  CONSTRAINT `number_series_financial_year_id_foreign` FOREIGN KEY (`financial_year_id`) REFERENCES `financial_years` (`id`),
  CONSTRAINT `number_series_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `number_series` DISABLE KEYS */;
/*!40000 ALTER TABLE `number_series` ENABLE KEYS */;
DROP TABLE IF EXISTS `page_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `page_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `page` varchar(40) NOT NULL,
  `field` varchar(60) NOT NULL,
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  `is_required` tinyint(1) NOT NULL DEFAULT 0,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `page_settings_page_field_unique` (`page`,`field`),
  KEY `page_settings_updated_by_foreign` (`updated_by`),
  CONSTRAINT `page_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `page_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `page_settings` ENABLE KEYS */;
DROP TABLE IF EXISTS `parties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `parties` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `gstin` varchar(15) DEFAULT NULL,
  `type` enum('Customer','Supplier','Both') NOT NULL,
  `billing_address` text DEFAULT NULL,
  `shipping_address` text DEFAULT NULL,
  `payment_terms` varchar(100) DEFAULT NULL,
  `email` varchar(191) DEFAULT NULL,
  `opening_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `opening_balance_type` enum('DR','CR') NOT NULL DEFAULT 'DR',
  `currency_id` bigint(20) unsigned DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `parties_gstin_unique` (`gstin`),
  KEY `parties_currency_id_foreign` (`currency_id`),
  KEY `parties_created_by_foreign` (`created_by`),
  KEY `parties_updated_by_foreign` (`updated_by`),
  KEY `parties_type_status_index` (`type`,`status`),
  KEY `parties_name_index` (`name`),
  KEY `parties_status_name_index` (`status`,`deleted_at`,`name`),
  CONSTRAINT `parties_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `parties_currency_id_foreign` FOREIGN KEY (`currency_id`) REFERENCES `currencies` (`id`),
  CONSTRAINT `parties_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `parties` DISABLE KEYS */;
/*!40000 ALTER TABLE `parties` ENABLE KEYS */;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB AUTO_INCREMENT=119 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'quotation-approval.view','web','2026-12-03 01:59:43','2026-12-03 01:59:43'),(2,'quotation-approval.edit','web','2026-12-03 01:59:43','2026-12-03 01:59:43'),(3,'enquiry.view','web','2026-12-03 01:59:43','2026-12-03 01:59:43'),(4,'enquiry.add','web','2026-12-03 01:59:44','2026-12-03 01:59:44'),(5,'enquiry.edit','web','2026-12-03 01:59:44','2026-12-03 01:59:44'),(6,'enquiry.delete','web','2026-12-03 01:59:44','2026-12-03 01:59:44'),(7,'site-visit.view','web','2026-12-03 01:59:44','2026-12-03 01:59:44'),(8,'site-visit.add','web','2026-12-03 01:59:44','2026-12-03 01:59:44'),(9,'site-visit.edit','web','2026-12-03 01:59:44','2026-12-03 01:59:44'),(10,'site-visit.delete','web','2026-12-03 01:59:44','2026-12-03 01:59:44'),(11,'customer-po.view','web','2026-12-03 01:59:44','2026-12-03 01:59:44'),(12,'customer-po.add','web','2026-12-03 01:59:44','2026-12-03 01:59:44'),(13,'customer-po.edit','web','2026-12-03 01:59:44','2026-12-03 01:59:44'),(14,'customer-po.delete','web','2026-12-03 01:59:44','2026-12-03 01:59:44'),(15,'contact.view','web','2026-12-03 01:59:44','2026-12-03 01:59:44'),(16,'contact.add','web','2026-12-03 01:59:44','2026-12-03 01:59:44'),(17,'contact.edit','web','2026-12-03 01:59:44','2026-12-03 01:59:44'),(18,'contact.delete','web','2026-12-03 01:59:44','2026-12-03 01:59:44'),(19,'sales-order-approval.view','web','2026-12-03 01:59:46','2026-12-03 01:59:46'),(20,'sales-order-approval.edit','web','2026-12-03 01:59:46','2026-12-03 01:59:46'),(21,'purchase-order.view','web','2026-12-03 01:59:47','2026-12-03 01:59:47'),(22,'purchase-order.add','web','2026-12-03 01:59:47','2026-12-03 01:59:47'),(23,'purchase-order.edit','web','2026-12-03 01:59:47','2026-12-03 01:59:47'),(24,'purchase-order.delete','web','2026-12-03 01:59:47','2026-12-03 01:59:47'),(25,'purchase-order-approval.view','web','2026-12-03 01:59:47','2026-12-03 01:59:47'),(26,'purchase-order-approval.edit','web','2026-12-03 01:59:47','2026-12-03 01:59:47'),(27,'stock-transfer-approval.view','web','2026-12-03 01:59:47','2026-12-03 01:59:47'),(28,'stock-transfer-approval.edit','web','2026-12-03 01:59:47','2026-12-03 01:59:47'),(29,'grn.view','web','2026-12-03 01:59:49','2026-12-03 01:59:49'),(30,'grn.add','web','2026-12-03 01:59:49','2026-12-03 01:59:49'),(31,'grn.edit','web','2026-12-03 01:59:49','2026-12-03 01:59:49'),(32,'grn.delete','web','2026-12-03 01:59:49','2026-12-03 01:59:49'),(33,'grn-quality.view','web','2026-12-03 01:59:49','2026-12-03 01:59:49'),(34,'grn-quality.edit','web','2026-12-03 01:59:49','2026-12-03 01:59:49'),(35,'amc-dashboard.view','web','2026-12-03 01:59:53','2026-12-03 01:59:53'),(36,'amc-client.view','web','2026-12-03 01:59:53','2026-12-03 01:59:53'),(37,'amc-client.add','web','2026-12-03 01:59:53','2026-12-03 01:59:53'),(38,'amc-client.edit','web','2026-12-03 01:59:53','2026-12-03 01:59:53'),(39,'amc-client-import.add','web','2026-12-03 01:59:53','2026-12-03 01:59:53'),(40,'amc-contract.view','web','2026-12-03 01:59:53','2026-12-03 01:59:53'),(41,'amc-contract.add','web','2026-12-03 01:59:53','2026-12-03 01:59:53'),(42,'amc-contract.edit','web','2026-12-03 01:59:53','2026-12-03 01:59:53'),(43,'amc-contract.delete','web','2026-12-03 01:59:53','2026-12-03 01:59:53'),(44,'amc-return.view','web','2026-12-03 01:59:53','2026-12-03 01:59:53'),(45,'amc-return.add','web','2026-12-03 01:59:53','2026-12-03 01:59:53'),(46,'amc-return.edit','web','2026-12-03 01:59:53','2026-12-03 01:59:53'),(47,'amc-return.delete','web','2026-12-03 01:59:53','2026-12-03 01:59:53'),(48,'amc-vertical.view','web','2026-12-03 01:59:53','2026-12-03 01:59:53'),(49,'amc-vertical.add','web','2026-12-03 01:59:54','2026-12-03 01:59:54'),(50,'amc-vertical.edit','web','2026-12-03 01:59:54','2026-12-03 01:59:54'),(51,'amc-vertical.delete','web','2026-12-03 01:59:54','2026-12-03 01:59:54'),(52,'amc-planter.view','web','2026-12-03 01:59:54','2026-12-03 01:59:54'),(53,'amc-planter.add','web','2026-12-03 01:59:54','2026-12-03 01:59:54'),(54,'amc-planter.edit','web','2026-12-03 01:59:54','2026-12-03 01:59:54'),(55,'amc-planter.delete','web','2026-12-03 01:59:54','2026-12-03 01:59:54'),(56,'amc-plant.view','web','2026-12-03 01:59:54','2026-12-03 01:59:54'),(57,'amc-plant.add','web','2026-12-03 01:59:54','2026-12-03 01:59:54'),(58,'amc-plant.edit','web','2026-12-03 01:59:54','2026-12-03 01:59:54'),(59,'amc-plant.delete','web','2026-12-03 01:59:54','2026-12-03 01:59:54'),(60,'amc-type.view','web','2026-12-03 01:59:54','2026-12-03 01:59:54'),(61,'amc-type.add','web','2026-12-03 01:59:54','2026-12-03 01:59:54'),(62,'amc-type.edit','web','2026-12-03 01:59:54','2026-12-03 01:59:54'),(63,'amc-type.delete','web','2026-12-03 01:59:54','2026-12-03 01:59:54'),(64,'amc-employee.view','web','2026-12-03 01:59:54','2026-12-03 01:59:54'),(65,'amc-employee.add','web','2026-12-03 01:59:54','2026-12-03 01:59:54'),(66,'amc-employee.edit','web','2026-12-03 01:59:54','2026-12-03 01:59:54'),(67,'amc-employee.delete','web','2026-12-03 01:59:54','2026-12-03 01:59:54'),(68,'dashboard.view','web','2026-12-03 01:59:55','2026-12-03 01:59:55'),(69,'quotation.view','web','2026-12-03 01:59:55','2026-12-03 01:59:55'),(70,'quotation.add','web','2026-12-03 01:59:55','2026-12-03 01:59:55'),(71,'quotation.edit','web','2026-12-03 01:59:55','2026-12-03 01:59:55'),(72,'quotation.delete','web','2026-12-03 01:59:55','2026-12-03 01:59:55'),(73,'prospect.view','web','2026-12-03 01:59:55','2026-12-03 01:59:55'),(74,'prospect.add','web','2026-12-03 01:59:55','2026-12-03 01:59:55'),(75,'prospect.edit','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(76,'prospect.delete','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(77,'tax-invoice.view','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(78,'tax-invoice.add','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(79,'tax-invoice.edit','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(80,'tax-invoice.delete','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(81,'sales-order.view','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(82,'sales-order.add','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(83,'sales-order.edit','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(84,'sales-order.delete','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(85,'stock-transfer.view','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(86,'stock-transfer.add','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(87,'stock-transfer.edit','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(88,'stock-transfer.delete','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(89,'party-ledger.view','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(90,'accounts-entry.view','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(91,'accounts-entry.add','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(92,'accounts-entry.edit','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(93,'accounts-entry.delete','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(94,'users.view','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(95,'users.add','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(96,'users.edit','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(97,'users.delete','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(98,'access-rights.view','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(99,'access-rights.add','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(100,'access-rights.edit','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(101,'access-rights.delete','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(102,'approval.view','web','2026-12-03 01:59:56','2026-12-03 01:59:56'),(103,'approval.edit','web','2026-12-03 01:59:57','2026-12-03 01:59:57'),(104,'dashboard-config.view','web','2026-12-03 01:59:57','2026-12-03 01:59:57'),(105,'dashboard-config.edit','web','2026-12-03 01:59:57','2026-12-03 01:59:57'),(106,'config.view','web','2026-12-03 01:59:57','2026-12-03 01:59:57'),(107,'config.edit','web','2026-12-03 01:59:57','2026-12-03 01:59:57'),(108,'page-setup.view','web','2026-12-03 01:59:57','2026-12-03 01:59:57'),(109,'page-setup.edit','web','2026-12-03 01:59:57','2026-12-03 01:59:57'),(110,'masters.view','web','2026-12-03 01:59:57','2026-12-03 01:59:57'),(111,'masters.add','web','2026-12-03 01:59:57','2026-12-03 01:59:57'),(112,'masters.edit','web','2026-12-03 01:59:57','2026-12-03 01:59:57'),(113,'masters.delete','web','2026-12-03 01:59:57','2026-12-03 01:59:57'),(114,'activity-log.view','web','2026-12-03 01:59:57','2026-12-03 01:59:57'),(115,'reports-crm.view','web','2026-12-03 01:59:57','2026-12-03 01:59:57'),(116,'reports-sales.view','web','2026-12-03 01:59:57','2026-12-03 01:59:57'),(117,'reports-purchase.view','web','2026-12-03 01:59:57','2026-12-03 01:59:57'),(118,'reports-accounts.view','web','2026-12-03 01:59:57','2026-12-03 01:59:57');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
DROP TABLE IF EXISTS `prospects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `prospects` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `market` enum('Domestic','Export') NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `position` varchar(100) DEFAULT NULL,
  `phone_1` varchar(20) NOT NULL,
  `phone_2` varchar(20) DEFAULT NULL,
  `email` varchar(191) DEFAULT NULL,
  `gstin` varchar(15) DEFAULT NULL,
  `industry_type` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `unit_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `prospects_created_by_foreign` (`created_by`),
  KEY `prospects_updated_by_foreign` (`updated_by`),
  KEY `prospects_created_at_index` (`created_at`),
  KEY `prospects_name_index` (`name`),
  KEY `prospects_market_index` (`market`),
  KEY `prospects_unit_created_index` (`unit_id`,`created_at`),
  KEY `prospects_phone_1_index` (`phone_1`),
  KEY `prospects_deleted_name_index` (`deleted_at`,`name`),
  CONSTRAINT `prospects_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `prospects_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE SET NULL,
  CONSTRAINT `prospects_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `prospects` DISABLE KEYS */;
/*!40000 ALTER TABLE `prospects` ENABLE KEYS */;
DROP TABLE IF EXISTS `purchase_order_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `purchase_order_lines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `purchase_order_id` bigint(20) unsigned NOT NULL,
  `line_no` smallint(5) unsigned NOT NULL,
  `item_id` bigint(20) unsigned NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `hsn_code` varchar(10) DEFAULT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `uom_id` bigint(20) unsigned NOT NULL,
  `rate` decimal(15,4) NOT NULL,
  `discount_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `taxable_value` decimal(15,2) NOT NULL,
  `tax_structure_id` bigint(20) unsigned NOT NULL,
  `cgst_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `sgst_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `igst_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `cgst_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `sgst_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `igst_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL,
  `delivery_date` date DEFAULT NULL,
  `received_quantity` decimal(15,3) NOT NULL DEFAULT 0.000,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `purchase_order_lines_uom_id_foreign` (`uom_id`),
  KEY `purchase_order_lines_tax_structure_id_foreign` (`tax_structure_id`),
  KEY `purchase_order_lines_purchase_order_id_line_no_index` (`purchase_order_id`,`line_no`),
  KEY `purchase_order_lines_item_id_index` (`item_id`),
  CONSTRAINT `purchase_order_lines_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  CONSTRAINT `purchase_order_lines_purchase_order_id_foreign` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_order_lines_tax_structure_id_foreign` FOREIGN KEY (`tax_structure_id`) REFERENCES `tax_structures` (`id`),
  CONSTRAINT `purchase_order_lines_uom_id_foreign` FOREIGN KEY (`uom_id`) REFERENCES `uoms` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `purchase_order_lines` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_order_lines` ENABLE KEYS */;
DROP TABLE IF EXISTS `purchase_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `purchase_orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `unit_id` bigint(20) unsigned NOT NULL,
  `financial_year_id` bigint(20) unsigned NOT NULL,
  `po_no` varchar(30) NOT NULL,
  `po_date` date NOT NULL,
  `party_id` bigint(20) unsigned NOT NULL,
  `currency_id` bigint(20) unsigned DEFAULT NULL,
  `delivery_date` date DEFAULT NULL,
  `payment_terms` varchar(255) DEFAULT NULL,
  `transporter_id` bigint(20) unsigned DEFAULT NULL,
  `billing_address` text DEFAULT NULL,
  `shipping_address` text DEFAULT NULL,
  `remarks` varchar(1000) DEFAULT NULL,
  `supply_type` varchar(20) NOT NULL,
  `taxable_value` decimal(15,2) NOT NULL DEFAULT 0.00,
  `cgst_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `sgst_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `igst_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `grand_total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` varchar(30) NOT NULL DEFAULT 'Draft',
  `status_reason` varchar(500) DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `purchase_orders_unit_id_financial_year_id_po_no_unique` (`unit_id`,`financial_year_id`,`po_no`),
  KEY `purchase_orders_financial_year_id_foreign` (`financial_year_id`),
  KEY `purchase_orders_currency_id_foreign` (`currency_id`),
  KEY `purchase_orders_transporter_id_foreign` (`transporter_id`),
  KEY `purchase_orders_approved_by_foreign` (`approved_by`),
  KEY `purchase_orders_created_by_foreign` (`created_by`),
  KEY `purchase_orders_updated_by_foreign` (`updated_by`),
  KEY `purchase_orders_unit_date_index` (`unit_id`,`financial_year_id`,`po_date`),
  KEY `purchase_orders_unit_status_index` (`unit_id`,`status`),
  KEY `purchase_orders_party_status_index` (`party_id`,`status`,`deleted_at`),
  CONSTRAINT `purchase_orders_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `purchase_orders_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `purchase_orders_currency_id_foreign` FOREIGN KEY (`currency_id`) REFERENCES `currencies` (`id`),
  CONSTRAINT `purchase_orders_financial_year_id_foreign` FOREIGN KEY (`financial_year_id`) REFERENCES `financial_years` (`id`),
  CONSTRAINT `purchase_orders_party_id_foreign` FOREIGN KEY (`party_id`) REFERENCES `parties` (`id`),
  CONSTRAINT `purchase_orders_transporter_id_foreign` FOREIGN KEY (`transporter_id`) REFERENCES `transporters` (`id`),
  CONSTRAINT `purchase_orders_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`),
  CONSTRAINT `purchase_orders_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `purchase_orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_orders` ENABLE KEYS */;
DROP TABLE IF EXISTS `quotation_costs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quotation_costs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `quotation_id` bigint(20) unsigned NOT NULL,
  `material_cost` decimal(15,2) NOT NULL DEFAULT 0.00,
  `plant_production_cost` decimal(15,2) NOT NULL DEFAULT 0.00,
  `planter_cost` decimal(15,2) NOT NULL DEFAULT 0.00,
  `labour_cost` decimal(15,2) NOT NULL DEFAULT 0.00,
  `transportation_cost` decimal(15,2) NOT NULL DEFAULT 0.00,
  `installation_cost` decimal(15,2) NOT NULL DEFAULT 0.00,
  `maintenance_cost` decimal(15,2) NOT NULL DEFAULT 0.00,
  `other_cost` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_cost` decimal(15,2) NOT NULL DEFAULT 0.00,
  `margin_percent` decimal(7,2) NOT NULL DEFAULT 0.00,
  `margin_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `proposed_selling_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `quotation_costs_quotation_id_unique` (`quotation_id`),
  CONSTRAINT `quotation_costs_quotation_id_foreign` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `quotation_costs` DISABLE KEYS */;
/*!40000 ALTER TABLE `quotation_costs` ENABLE KEYS */;
DROP TABLE IF EXISTS `quotation_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quotation_lines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `quotation_id` bigint(20) unsigned NOT NULL,
  `line_no` smallint(5) unsigned NOT NULL,
  `item_no` varchar(50) DEFAULT NULL,
  `description` varchar(255) NOT NULL,
  `qty` decimal(15,3) DEFAULT NULL,
  `uom` varchar(20) DEFAULT NULL,
  `annual_volume` decimal(15,3) DEFAULT NULL,
  `rate` decimal(15,4) DEFAULT NULL,
  `discount_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tax_structure_id` bigint(20) unsigned DEFAULT NULL,
  `tax_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `sample_target_date` date DEFAULT NULL,
  `production_target_date` date DEFAULT NULL,
  `technical_details` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `quotation_lines_quotation_id_line_no_unique` (`quotation_id`,`line_no`),
  KEY `quotation_lines_tax_structure_id_foreign` (`tax_structure_id`),
  CONSTRAINT `quotation_lines_quotation_id_foreign` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `quotation_lines_tax_structure_id_foreign` FOREIGN KEY (`tax_structure_id`) REFERENCES `tax_structures` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `quotation_lines` DISABLE KEYS */;
/*!40000 ALTER TABLE `quotation_lines` ENABLE KEYS */;
DROP TABLE IF EXISTS `quotations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quotations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `unit_id` bigint(20) unsigned NOT NULL,
  `financial_year_id` bigint(20) unsigned NOT NULL,
  `enquiry_id` bigint(20) unsigned DEFAULT NULL,
  `enquiry_no` varchar(30) NOT NULL,
  `quotation_no` varchar(30) NOT NULL,
  `revision_no` smallint(5) unsigned NOT NULL DEFAULT 0,
  `quotation_date` date DEFAULT NULL,
  `valid_until` date DEFAULT NULL,
  `previous_revision_id` bigint(20) unsigned DEFAULT NULL,
  `is_latest` tinyint(1) NOT NULL DEFAULT 1,
  `party_id` bigint(20) unsigned DEFAULT NULL,
  `prospect_id` bigint(20) unsigned DEFAULT NULL,
  `contact_name` varchar(150) DEFAULT NULL,
  `site` varchar(255) DEFAULT NULL,
  `source_of_enquiry` varchar(100) DEFAULT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `project_name` varchar(150) DEFAULT NULL,
  `sales_person_id` bigint(20) unsigned NOT NULL,
  `prepared_by` bigint(20) unsigned DEFAULT NULL,
  `enquiry_receipt_date` date NOT NULL,
  `currency_id` bigint(20) unsigned NOT NULL,
  `followup_status` enum('New','Contacted','Quotation sent','Negotiation','Won','Lost') NOT NULL DEFAULT 'New',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `payment_terms` varchar(255) DEFAULT NULL,
  `delivery_terms` varchar(255) DEFAULT NULL,
  `tax_terms` varchar(150) DEFAULT NULL,
  `tax_structure_id` bigint(20) unsigned DEFAULT NULL,
  `discount_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `subtotal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `grand_total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` enum('Draft','Internal Approval','Approved','Sent','Customer Viewed/Feedback','Negotiation','Accepted','Rejected','Expired','Hold') NOT NULL DEFAULT 'Draft',
  `status_reason` varchar(255) DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `quotations_number_revision_unique` (`unit_id`,`financial_year_id`,`quotation_no`,`revision_no`),
  KEY `quotations_financial_year_id_foreign` (`financial_year_id`),
  KEY `quotations_previous_revision_id_foreign` (`previous_revision_id`),
  KEY `quotations_party_id_foreign` (`party_id`),
  KEY `quotations_prospect_id_foreign` (`prospect_id`),
  KEY `quotations_sales_person_id_foreign` (`sales_person_id`),
  KEY `quotations_currency_id_foreign` (`currency_id`),
  KEY `quotations_created_by_foreign` (`created_by`),
  KEY `quotations_updated_by_foreign` (`updated_by`),
  KEY `quotations_unit_year_latest_index` (`unit_id`,`financial_year_id`,`is_latest`),
  KEY `quotations_enquiry_receipt_date_index` (`enquiry_receipt_date`),
  KEY `quotations_followup_status_index` (`followup_status`),
  KEY `quotations_latest_unit_date_index` (`is_latest`,`unit_id`,`enquiry_receipt_date`),
  KEY `quotations_enquiry_id_foreign` (`enquiry_id`),
  KEY `quotations_prepared_by_foreign` (`prepared_by`),
  KEY `quotations_unit_latest_status_index` (`unit_id`,`is_latest`,`status`),
  KEY `quotations_unit_latest_date_index` (`unit_id`,`is_latest`,`quotation_date`),
  KEY `quotations_tax_structure_id_foreign` (`tax_structure_id`),
  CONSTRAINT `quotations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `quotations_currency_id_foreign` FOREIGN KEY (`currency_id`) REFERENCES `currencies` (`id`),
  CONSTRAINT `quotations_enquiry_id_foreign` FOREIGN KEY (`enquiry_id`) REFERENCES `enquiries` (`id`),
  CONSTRAINT `quotations_financial_year_id_foreign` FOREIGN KEY (`financial_year_id`) REFERENCES `financial_years` (`id`),
  CONSTRAINT `quotations_party_id_foreign` FOREIGN KEY (`party_id`) REFERENCES `parties` (`id`),
  CONSTRAINT `quotations_prepared_by_foreign` FOREIGN KEY (`prepared_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `quotations_previous_revision_id_foreign` FOREIGN KEY (`previous_revision_id`) REFERENCES `quotations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `quotations_prospect_id_foreign` FOREIGN KEY (`prospect_id`) REFERENCES `prospects` (`id`),
  CONSTRAINT `quotations_sales_person_id_foreign` FOREIGN KEY (`sales_person_id`) REFERENCES `users` (`id`),
  CONSTRAINT `quotations_tax_structure_id_foreign` FOREIGN KEY (`tax_structure_id`) REFERENCES `tax_structures` (`id`) ON DELETE SET NULL,
  CONSTRAINT `quotations_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`),
  CONSTRAINT `quotations_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `quotations` DISABLE KEYS */;
/*!40000 ALTER TABLE `quotations` ENABLE KEYS */;
DROP TABLE IF EXISTS `role_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_has_permissions` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `role_has_permissions` DISABLE KEYS */;
INSERT INTO `role_has_permissions` VALUES (1,1),(2,1),(3,1),(3,2),(4,1),(4,2),(5,1),(5,2),(6,1),(6,2),(7,1),(7,2),(8,1),(8,2),(9,1),(9,2),(10,1),(10,2),(11,1),(11,2),(12,1),(12,2),(13,1),(13,2),(14,1),(14,2),(15,1),(15,2),(16,1),(16,2),(17,1),(17,2),(18,1),(18,2),(19,1),(20,1),(21,1),(21,3),(22,1),(22,3),(23,1),(23,3),(24,1),(24,3),(25,1),(26,1),(27,1),(28,1),(29,1),(29,3),(30,1),(30,3),(31,1),(31,3),(32,1),(32,3),(33,1),(34,1),(35,1),(36,1),(37,1),(38,1),(39,1),(40,1),(41,1),(42,1),(43,1),(44,1),(45,1),(46,1),(47,1),(48,1),(49,1),(50,1),(51,1),(52,1),(53,1),(54,1),(55,1),(56,1),(57,1),(58,1),(59,1),(60,1),(61,1),(62,1),(63,1),(64,1),(65,1),(66,1),(67,1),(68,1),(68,2),(68,3),(68,4),(69,1),(69,2),(70,1),(70,2),(71,1),(71,2),(72,1),(72,2),(73,1),(73,2),(74,1),(74,2),(75,1),(75,2),(76,1),(76,2),(77,1),(77,2),(78,1),(78,2),(79,1),(79,2),(80,1),(80,2),(81,1),(81,2),(82,1),(82,2),(83,1),(83,2),(84,1),(84,2),(85,1),(85,3),(86,1),(86,3),(87,1),(87,3),(88,1),(88,3),(89,1),(89,4),(90,1),(90,4),(91,1),(91,4),(92,1),(92,4),(93,1),(93,4),(94,1),(95,1),(96,1),(97,1),(98,1),(99,1),(100,1),(101,1),(102,1),(103,1),(104,1),(105,1),(106,1),(107,1),(108,1),(109,1),(110,1),(111,1),(112,1),(113,1),(114,1),(115,1),(115,2),(116,1),(116,2),(117,1),(117,3),(118,1),(118,4);
/*!40000 ALTER TABLE `role_has_permissions` ENABLE KEYS */;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Admin','web','2026-12-03 01:59:57','2026-12-03 01:59:57'),(2,'Sales','web','2026-12-03 01:59:57','2026-12-03 01:59:57'),(3,'Purchase','web','2026-12-03 01:59:57','2026-12-03 01:59:57'),(4,'Accounts','web','2026-12-03 01:59:58','2026-12-03 01:59:58');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
DROP TABLE IF EXISTS `sales_invoice_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sales_invoice_lines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sales_invoice_id` bigint(20) unsigned NOT NULL,
  `line_no` smallint(5) unsigned NOT NULL,
  `sales_order_line_id` bigint(20) unsigned DEFAULT NULL,
  `item_id` bigint(20) unsigned NOT NULL,
  `hsn_code` varchar(10) DEFAULT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `rate` decimal(15,4) NOT NULL,
  `taxable_value` decimal(15,2) NOT NULL,
  `cgst_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `sgst_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `igst_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `cgst_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `sgst_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `igst_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sales_invoice_lines_sales_invoice_id_line_no_index` (`sales_invoice_id`,`line_no`),
  KEY `sales_invoice_lines_sales_order_line_id_index` (`sales_order_line_id`),
  KEY `sales_invoice_lines_item_id_index` (`item_id`),
  CONSTRAINT `sales_invoice_lines_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  CONSTRAINT `sales_invoice_lines_sales_invoice_id_foreign` FOREIGN KEY (`sales_invoice_id`) REFERENCES `sales_invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sales_invoice_lines_sales_order_line_id_foreign` FOREIGN KEY (`sales_order_line_id`) REFERENCES `sales_order_lines` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `sales_invoice_lines` DISABLE KEYS */;
/*!40000 ALTER TABLE `sales_invoice_lines` ENABLE KEYS */;
DROP TABLE IF EXISTS `sales_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sales_invoices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `unit_id` bigint(20) unsigned NOT NULL,
  `financial_year_id` bigint(20) unsigned NOT NULL,
  `invoice_type` enum('Sales','Credit','Debit') NOT NULL,
  `invoice_no` varchar(30) NOT NULL,
  `invoice_date` date NOT NULL,
  `party_id` bigint(20) unsigned NOT NULL,
  `sales_order_id` bigint(20) unsigned DEFAULT NULL,
  `currency_id` bigint(20) unsigned DEFAULT NULL,
  `shipping_address` text NOT NULL,
  `mode_of_transport` enum('Road','Rail','Air','Ship') DEFAULT NULL,
  `transporter_id` bigint(20) unsigned DEFAULT NULL,
  `vehicle_no` varchar(20) DEFAULT NULL,
  `distance_km` decimal(8,1) DEFAULT NULL,
  `pf_charges` decimal(15,2) NOT NULL DEFAULT 0.00,
  `supply_type` enum('Intra-state','Inter-state','Export') NOT NULL,
  `taxable_value` decimal(15,2) NOT NULL DEFAULT 0.00,
  `cgst_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `sgst_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `igst_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `grand_total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` enum('Active','Cancelled') NOT NULL DEFAULT 'Active',
  `cancel_reason` varchar(500) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sales_invoices_number_unique` (`unit_id`,`financial_year_id`,`invoice_type`,`invoice_no`),
  KEY `sales_invoices_financial_year_id_foreign` (`financial_year_id`),
  KEY `sales_invoices_currency_id_foreign` (`currency_id`),
  KEY `sales_invoices_transporter_id_foreign` (`transporter_id`),
  KEY `sales_invoices_created_by_foreign` (`created_by`),
  KEY `sales_invoices_updated_by_foreign` (`updated_by`),
  KEY `sales_invoices_unit_date_index` (`unit_id`,`financial_year_id`,`invoice_date`),
  KEY `sales_invoices_party_date_index` (`party_id`,`invoice_date`),
  KEY `sales_invoices_order_index` (`sales_order_id`,`status`),
  KEY `sales_invoices_unit_type_date_index` (`unit_id`,`invoice_type`,`invoice_date`),
  CONSTRAINT `sales_invoices_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_invoices_currency_id_foreign` FOREIGN KEY (`currency_id`) REFERENCES `currencies` (`id`),
  CONSTRAINT `sales_invoices_financial_year_id_foreign` FOREIGN KEY (`financial_year_id`) REFERENCES `financial_years` (`id`),
  CONSTRAINT `sales_invoices_party_id_foreign` FOREIGN KEY (`party_id`) REFERENCES `parties` (`id`),
  CONSTRAINT `sales_invoices_sales_order_id_foreign` FOREIGN KEY (`sales_order_id`) REFERENCES `sales_orders` (`id`),
  CONSTRAINT `sales_invoices_transporter_id_foreign` FOREIGN KEY (`transporter_id`) REFERENCES `transporters` (`id`),
  CONSTRAINT `sales_invoices_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`),
  CONSTRAINT `sales_invoices_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `sales_invoices` DISABLE KEYS */;
/*!40000 ALTER TABLE `sales_invoices` ENABLE KEYS */;
DROP TABLE IF EXISTS `sales_order_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sales_order_lines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sales_order_id` bigint(20) unsigned NOT NULL,
  `line_no` smallint(5) unsigned NOT NULL,
  `item_id` bigint(20) unsigned NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `rate` decimal(15,4) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `delivery_date` date NOT NULL,
  `invoiced_quantity` decimal(15,3) NOT NULL DEFAULT 0.000,
  `credited_quantity` decimal(15,3) NOT NULL DEFAULT 0.000,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sales_order_lines_item_id_foreign` (`item_id`),
  KEY `sales_order_lines_sales_order_id_line_no_index` (`sales_order_id`,`line_no`),
  CONSTRAINT `sales_order_lines_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  CONSTRAINT `sales_order_lines_sales_order_id_foreign` FOREIGN KEY (`sales_order_id`) REFERENCES `sales_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `sales_order_lines` DISABLE KEYS */;
/*!40000 ALTER TABLE `sales_order_lines` ENABLE KEYS */;
DROP TABLE IF EXISTS `sales_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sales_orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `unit_id` bigint(20) unsigned NOT NULL,
  `financial_year_id` bigint(20) unsigned NOT NULL,
  `so_no` varchar(30) NOT NULL,
  `party_id` bigint(20) unsigned NOT NULL,
  `customer_po_id` bigint(20) unsigned DEFAULT NULL,
  `po_number` varchar(60) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `revision_no` varchar(10) DEFAULT NULL,
  `revision_date` date DEFAULT NULL,
  `status` enum('Draft','Pending approval','Approved','Rejected') NOT NULL DEFAULT 'Draft',
  `status_reason` varchar(500) DEFAULT NULL,
  `total_value` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sales_orders_unit_id_financial_year_id_so_no_unique` (`unit_id`,`financial_year_id`,`so_no`),
  KEY `sales_orders_financial_year_id_foreign` (`financial_year_id`),
  KEY `sales_orders_created_by_foreign` (`created_by`),
  KEY `sales_orders_updated_by_foreign` (`updated_by`),
  KEY `sales_orders_unit_date_index` (`unit_id`,`financial_year_id`,`start_date`),
  KEY `sales_orders_party_status_index` (`party_id`,`status`,`deleted_at`),
  KEY `sales_orders_unit_status_index` (`unit_id`,`status`),
  KEY `sales_orders_unit_po_index` (`unit_id`,`po_number`),
  KEY `sales_orders_party_po_index` (`party_id`,`po_number`),
  KEY `sales_orders_customer_po_id_foreign` (`customer_po_id`),
  CONSTRAINT `sales_orders_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_orders_customer_po_id_foreign` FOREIGN KEY (`customer_po_id`) REFERENCES `customer_pos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_orders_financial_year_id_foreign` FOREIGN KEY (`financial_year_id`) REFERENCES `financial_years` (`id`),
  CONSTRAINT `sales_orders_party_id_foreign` FOREIGN KEY (`party_id`) REFERENCES `parties` (`id`),
  CONSTRAINT `sales_orders_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`),
  CONSTRAINT `sales_orders_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `sales_orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `sales_orders` ENABLE KEYS */;
DROP TABLE IF EXISTS `service_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `service_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_categories_name_unique` (`name`),
  KEY `service_categories_created_by_foreign` (`created_by`),
  KEY `service_categories_updated_by_foreign` (`updated_by`),
  KEY `service_categories_is_active_sort_order_name_index` (`is_active`,`sort_order`,`name`),
  CONSTRAINT `service_categories_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `service_categories_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `service_categories` DISABLE KEYS */;
INSERT INTO `service_categories` VALUES (1,'Plant Rental',1,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(2,'Plant AMC',2,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(3,'Landscape Design',3,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(4,'Landscape Development',4,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(5,'Garden Maintenance',5,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(6,'Vertical Garden / Green Wall',6,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(7,'Terrace Garden',7,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(8,'GD DECO',8,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(9,'Plant Sale',9,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(10,'Planters',10,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(11,'Corporate Plantation',11,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42'),(12,'Other',12,1,NULL,NULL,'2026-12-03 01:59:42','2026-12-03 01:59:42');
/*!40000 ALTER TABLE `service_categories` ENABLE KEYS */;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
DROP TABLE IF EXISTS `site_visits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `site_visits` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `unit_id` bigint(20) unsigned NOT NULL,
  `enquiry_id` bigint(20) unsigned NOT NULL,
  `visit_at` datetime NOT NULL,
  `poc` varchar(150) DEFAULT NULL,
  `technical_employee_id` bigint(20) unsigned DEFAULT NULL,
  `site_address` text DEFAULT NULL,
  `area_measurements` varchar(255) DEFAULT NULL,
  `floors` varchar(100) DEFAULT NULL,
  `indoor_outdoor_area` varchar(255) DEFAULT NULL,
  `existing_plants` text DEFAULT NULL,
  `existing_planters` text DEFAULT NULL,
  `lighting_condition` varchar(150) DEFAULT NULL,
  `water_availability` varchar(150) DEFAULT NULL,
  `access_restrictions` varchar(255) DEFAULT NULL,
  `customer_requirement` text DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `next_action` varchar(255) DEFAULT NULL,
  `status` enum('Planned','Done') NOT NULL DEFAULT 'Planned',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `site_visits_technical_employee_id_foreign` (`technical_employee_id`),
  KEY `site_visits_created_by_foreign` (`created_by`),
  KEY `site_visits_updated_by_foreign` (`updated_by`),
  KEY `site_visits_unit_due_index` (`unit_id`,`status`,`visit_at`),
  KEY `site_visits_unit_visit_index` (`unit_id`,`visit_at`),
  KEY `site_visits_enquiry_visit_index` (`enquiry_id`,`visit_at`),
  CONSTRAINT `site_visits_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `site_visits_enquiry_id_foreign` FOREIGN KEY (`enquiry_id`) REFERENCES `enquiries` (`id`),
  CONSTRAINT `site_visits_technical_employee_id_foreign` FOREIGN KEY (`technical_employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `site_visits_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`),
  CONSTRAINT `site_visits_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `site_visits` DISABLE KEYS */;
/*!40000 ALTER TABLE `site_visits` ENABLE KEYS */;
DROP TABLE IF EXISTS `stock_balances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_balances` (
  `unit_id` bigint(20) unsigned NOT NULL,
  `item_id` bigint(20) unsigned NOT NULL,
  `quantity` decimal(15,3) NOT NULL DEFAULT 0.000,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`unit_id`,`item_id`),
  KEY `stock_balances_item_index` (`item_id`),
  CONSTRAINT `stock_balances_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  CONSTRAINT `stock_balances_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `stock_balances` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_balances` ENABLE KEYS */;
DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_movements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `unit_id` bigint(20) unsigned NOT NULL,
  `item_id` bigint(20) unsigned NOT NULL,
  `movement_date` date NOT NULL,
  `quantity_in` decimal(15,3) NOT NULL DEFAULT 0.000,
  `quantity_out` decimal(15,3) NOT NULL DEFAULT 0.000,
  `source_type` varchar(40) NOT NULL,
  `source_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_movements_item_id_foreign` (`item_id`),
  KEY `stock_movements_unit_item_date_index` (`unit_id`,`item_id`,`movement_date`),
  KEY `stock_movements_source_index` (`source_type`,`source_id`),
  CONSTRAINT `stock_movements_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  CONSTRAINT `stock_movements_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_movements` ENABLE KEYS */;
DROP TABLE IF EXISTS `stock_transfer_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_transfer_lines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `stock_transfer_id` bigint(20) unsigned NOT NULL,
  `line_no` smallint(5) unsigned NOT NULL,
  `item_id` bigint(20) unsigned NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `uom_id` bigint(20) unsigned DEFAULT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_transfer_lines_uom_id_foreign` (`uom_id`),
  KEY `stock_transfer_lines_stock_transfer_id_line_no_index` (`stock_transfer_id`,`line_no`),
  KEY `stock_transfer_lines_item_id_index` (`item_id`),
  CONSTRAINT `stock_transfer_lines_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  CONSTRAINT `stock_transfer_lines_stock_transfer_id_foreign` FOREIGN KEY (`stock_transfer_id`) REFERENCES `stock_transfers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_transfer_lines_uom_id_foreign` FOREIGN KEY (`uom_id`) REFERENCES `uoms` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `stock_transfer_lines` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_transfer_lines` ENABLE KEYS */;
DROP TABLE IF EXISTS `stock_transfers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_transfers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `financial_year_id` bigint(20) unsigned NOT NULL,
  `transfer_no` varchar(30) NOT NULL,
  `transfer_date` date NOT NULL,
  `from_unit_id` bigint(20) unsigned NOT NULL,
  `to_unit_id` bigint(20) unsigned NOT NULL,
  `source_type` varchar(20) DEFAULT NULL,
  `remarks` varchar(1000) DEFAULT NULL,
  `status` enum('Draft','Pending approval','Approved','Rejected','Cancelled') NOT NULL DEFAULT 'Draft',
  `status_reason` varchar(500) DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `cancelled_by` bigint(20) unsigned DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stock_transfers_number_unique` (`from_unit_id`,`financial_year_id`,`transfer_no`),
  KEY `stock_transfers_approved_by_foreign` (`approved_by`),
  KEY `stock_transfers_cancelled_by_foreign` (`cancelled_by`),
  KEY `stock_transfers_created_by_foreign` (`created_by`),
  KEY `stock_transfers_updated_by_foreign` (`updated_by`),
  KEY `stock_transfers_from_index` (`from_unit_id`,`financial_year_id`,`status`),
  KEY `stock_transfers_to_index` (`to_unit_id`,`financial_year_id`,`status`),
  KEY `stock_transfers_date_index` (`financial_year_id`,`transfer_date`),
  CONSTRAINT `stock_transfers_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_transfers_cancelled_by_foreign` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_transfers_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_transfers_financial_year_id_foreign` FOREIGN KEY (`financial_year_id`) REFERENCES `financial_years` (`id`),
  CONSTRAINT `stock_transfers_from_unit_id_foreign` FOREIGN KEY (`from_unit_id`) REFERENCES `units` (`id`),
  CONSTRAINT `stock_transfers_to_unit_id_foreign` FOREIGN KEY (`to_unit_id`) REFERENCES `units` (`id`),
  CONSTRAINT `stock_transfers_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `stock_transfers` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_transfers` ENABLE KEYS */;
DROP TABLE IF EXISTS `tax_structures`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tax_structures` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `cgst_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `sgst_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `igst_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tax_structures_name_unique` (`name`),
  KEY `tax_structures_created_by_foreign` (`created_by`),
  KEY `tax_structures_updated_by_foreign` (`updated_by`),
  CONSTRAINT `tax_structures_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tax_structures_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `tax_structures` DISABLE KEYS */;
INSERT INTO `tax_structures` VALUES (1,'GST 0%',0.00,0.00,0.00,1,NULL,NULL,'2026-12-03 01:59:46','2026-12-03 01:59:46'),(2,'GST 5%',2.50,2.50,5.00,1,NULL,NULL,'2026-12-03 01:59:46','2026-12-03 01:59:46'),(3,'GST 12%',6.00,6.00,12.00,1,NULL,NULL,'2026-12-03 01:59:46','2026-12-03 01:59:46'),(4,'GST 18%',9.00,9.00,18.00,1,NULL,NULL,'2026-12-03 01:59:46','2026-12-03 01:59:46'),(5,'GST 28%',14.00,14.00,28.00,1,NULL,NULL,'2026-12-03 01:59:46','2026-12-03 01:59:46');
/*!40000 ALTER TABLE `tax_structures` ENABLE KEYS */;
DROP TABLE IF EXISTS `transporters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transporters` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `gstin` varchar(15) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transporters_name_unique` (`name`),
  KEY `transporters_created_by_foreign` (`created_by`),
  KEY `transporters_updated_by_foreign` (`updated_by`),
  CONSTRAINT `transporters_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transporters_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `transporters` DISABLE KEYS */;
/*!40000 ALTER TABLE `transporters` ENABLE KEYS */;
DROP TABLE IF EXISTS `unit_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `unit_user` (
  `unit_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`unit_id`,`user_id`),
  KEY `unit_user_user_id_index` (`user_id`),
  CONSTRAINT `unit_user_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE CASCADE,
  CONSTRAINT `unit_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `unit_user` DISABLE KEYS */;
INSERT INTO `unit_user` VALUES (1,1),(2,1);
/*!40000 ALTER TABLE `unit_user` ENABLE KEYS */;
DROP TABLE IF EXISTS `units`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `units` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(10) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `units_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `units` DISABLE KEYS */;
INSERT INTO `units` VALUES (1,'U1','Unit 1 · Chakan','2026-12-03 01:59:55','2026-12-03 01:59:55'),(2,'U2','Unit 2 · Bhosari','2026-12-03 01:59:55','2026-12-03 01:59:55');
/*!40000 ALTER TABLE `units` ENABLE KEYS */;
DROP TABLE IF EXISTS `uoms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `uoms` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(10) NOT NULL,
  `description` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uoms_code_unique` (`code`),
  KEY `uoms_created_by_foreign` (`created_by`),
  KEY `uoms_updated_by_foreign` (`updated_by`),
  CONSTRAINT `uoms_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `uoms_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `uoms` DISABLE KEYS */;
INSERT INTO `uoms` VALUES (1,'NOS','Numbers',1,NULL,NULL,'2026-12-03 01:59:46','2026-12-03 01:59:46'),(2,'KG','Kilogram',1,NULL,NULL,'2026-12-03 01:59:46','2026-12-03 01:59:46'),(3,'MTR','Metre',1,NULL,NULL,'2026-12-03 01:59:46','2026-12-03 01:59:46'),(4,'SET','Set',1,NULL,NULL,'2026-12-03 01:59:46','2026-12-03 01:59:46'),(5,'LTR','Litre',1,NULL,NULL,'2026-12-03 01:59:46','2026-12-03 01:59:46'),(6,'SQM','Square metre',1,NULL,NULL,'2026-12-03 01:59:46','2026-12-03 01:59:46');
/*!40000 ALTER TABLE `uoms` ENABLE KEYS */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `mobile` varchar(10) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_mobile_unique` (`mobile`),
  KEY `users_created_by_foreign` (`created_by`),
  KEY `users_updated_by_foreign` (`updated_by`),
  KEY `users_status_index` (`status`),
  KEY `users_name_index` (`name`),
  KEY `users_last_login_at_index` (`last_login_at`),
  CONSTRAINT `users_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Administrator','admin@nursery.local','9800000000',NULL,'$2y$12$G6dMygCcvYxrRemO8pIiTucg0zSc.nuok2EB3jetSkGWQw3OOwQvu','Active',NULL,NULL,NULL,NULL,'2026-12-03 01:59:58','2026-12-03 01:59:58',NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

