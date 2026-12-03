-- =====================================================================================================================
-- Party master Email (02/12/2026): run once in phpMyAdmin on the live / test database, BEFORE uploading the code.
-- Migration: 2026_12_02_000001_add_email_to_parties
-- CHECK FIRST:  select `migration` from `migrations` where `migration` = '2026_12_02_000001_add_email_to_parties';
--               If it returns a row, the change is already there: do not run this file.
-- What it does: adds an empty (NULL) `email` column to `parties`. The tax invoice page's Email button sends the invoice
--               to it by default (the address can be changed in the pop-up). No other table is changed.
-- AFTER: open the app's clear-cache page (/admin/clear-cache).
-- =====================================================================================================================
SET NAMES utf8mb4;

alter table `parties` add `email` varchar(191) null after `payment_terms`;
insert into `migrations` (`migration`, `batch`) select '2026_12_02_000001_add_email_to_parties', coalesce(max(`batch`), 0) + 1 from `migrations`;
