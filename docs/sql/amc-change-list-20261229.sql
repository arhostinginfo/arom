-- =====================================================================================================================
-- Client change list of 29/12/2026: run once in phpMyAdmin on the live / test database, BEFORE uploading the code.
-- Migration: 2026_12_29_000001_amc_change_list_fields
-- BEFORE:       take a backup (phpMyAdmin > Export).
-- CHECK FIRST:  select `migration` from `migrations` where `migration` = '2026_12_29_000001_amc_change_list_fields';
--               If it returns a row, the change is already there: do not run this file.
-- What it does: adds empty (NULL) columns only: planter size / colour / rate, plant ID / colour / category, planter and
--               plant size on the AMC client's rows, planter size on the return's rows, operation manager on a return,
--               Client POC Name and Number on the AMC contract and on the Party master. Adds the rights
--               "Sales dashboard" and "Purchase dashboard". No existing value is changed or deleted.
-- AFTER: open the app's clear-cache page (/admin/clear-cache). Then tick "Sales dashboard" / "Purchase dashboard" in
--        Admin > Access rights for the roles that should see them (Admin sees them already).
-- =====================================================================================================================
SET NAMES utf8mb4;

alter table `amc_planters` add `size` varchar(50) null after `name`, add `colour` varchar(50) null after `size`, add `rate` decimal(15, 2) null after `colour`;
alter table `amc_plants` add `plant_code` varchar(50) null after `name`, add `colour` varchar(50) null after `size`, add `category` varchar(100) null after `colour`;
alter table `amc_client_lines` add `planter_size` varchar(50) null after `amc_planter_id`, add `plant_size` varchar(50) null after `amc_plant_id`;
alter table `amc_return_items` add `planter_size` varchar(50) null after `amc_planter_id`;
alter table `amc_contracts` add `client_poc_name` varchar(150) null after `amc_client_id`, add `client_poc_number` varchar(20) null after `client_poc_name`;
alter table `parties` add `client_poc_name` varchar(150) null after `email`, add `client_poc_number` varchar(20) null after `client_poc_name`;
alter table `amc_returns` add `operation_manager_id` bigint unsigned null after `amc_type_id`;
alter table `amc_returns` add constraint `amc_returns_operation_manager_id_foreign` foreign key (`operation_manager_id`) references `amc_employees` (`id`) on delete restrict;
insert ignore into `permissions` (`guard_name`, `name`, `updated_at`, `created_at`) values ('web', 'sales-dashboard.view', now(), now()), ('web', 'purchase-dashboard.view', now(), now());
insert into `migrations` (`migration`, `batch`) select '2026_12_29_000001_amc_change_list_fields', coalesce(max(`batch`), 0) + 1 from `migrations`;
