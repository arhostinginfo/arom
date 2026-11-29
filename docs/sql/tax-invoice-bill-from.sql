-- =====================================================================================================================
-- Tax invoice PDF "Bill from" (29/11/2026): run once in phpMyAdmin on the live / test database, BEFORE uploading the code.
-- Migration: 2026_11_29_000001_add_bill_from_to_companies
-- CHECK FIRST:  select `migration` from `migrations` where `migration` = '2026_11_29_000001_add_bill_from_to_companies';
--               If it returns a row, the change is already there: do not run this file.
-- What it does: adds three empty (NULL) columns to `companies`. Blank prints the company's own name / address / GSTIN,
--               so existing invoices print the same seller details as before. No other table is changed.
-- AFTER: open the app's clear-cache page (/admin/clear-cache).
-- =====================================================================================================================
SET NAMES utf8mb4;

alter table `companies`
  add `bill_from_name` varchar(150) null after `email`,
  add `bill_from_address` text null after `bill_from_name`,
  add `bill_from_gstin` varchar(15) null after `bill_from_address`;
insert into `migrations` (`migration`, `batch`) select '2026_11_29_000001_add_bill_from_to_companies', coalesce(max(`batch`), 0) + 1 from `migrations`;
