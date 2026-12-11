-- =====================================================================
-- Betcamp Kost - Database Schema & Initial Data (MySQL / MariaDB)
-- Siap diimpor langsung melalui phpMyAdmin atau HeidiSQL (Laragon)
-- Akun Demo (Password semua akun demo: Betcamp#2026)
--   Admin / Pengelola : admin@betcamp.kost
--   Penghuni 1        : nadia.putri@gmail.com
--   Penghuni 2        : rina.sihombing@email.com
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `betcamp_kost`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `betcamp_kost`;

DROP TABLE IF EXISTS `announcements`;
DROP TABLE IF EXISTS `guest_permits`;
DROP TABLE IF EXISTS `damage_reports`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `bills`;
DROP TABLE IF EXISTS `tenancy_audit_logs`;
DROP TABLE IF EXISTS `tenancies`;
DROP TABLE IF EXISTS `tenants`;
DROP TABLE IF EXISTS `rooms`;
DROP TABLE IF EXISTS `kost_settings`;
DROP TABLE IF EXISTS `users`;

-- ---------------------------------------------------------------------
-- 1. users
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(32) NULL DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `display_name` VARCHAR(120) NOT NULL,
  `role` ENUM('admin','tenant') NOT NULL DEFAULT 'tenant',
  `created_at` DATETIME NULL DEFAULT NULL,
  `updated_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. kost_settings
-- ---------------------------------------------------------------------
CREATE TABLE `kost_settings` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `kost_name` VARCHAR(120) NOT NULL,
  `address` VARCHAR(240) NOT NULL,
  `manager_display_name` VARCHAR(100) NOT NULL,
  `panjar_percent` TINYINT UNSIGNED NOT NULL DEFAULT 10,
  `rules_json` TEXT NOT NULL,
  `bank_name` VARCHAR(80) NOT NULL,
  `account_number` VARCHAR(40) NOT NULL,
  `account_holder` VARCHAR(120) NOT NULL,
  `whatsapp_number` VARCHAR(32) NOT NULL,
  `default_monthly_rate` INT UNSIGNED NOT NULL DEFAULT 420000,
  `updated_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. rooms
-- ---------------------------------------------------------------------
CREATE TABLE `rooms` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_number` VARCHAR(40) NOT NULL,
  `floor` VARCHAR(30) NOT NULL,
  `monthly_rate` INT UNSIGNED NOT NULL,
  `facilities` TEXT NULL DEFAULT NULL,
  `photos_json` TEXT NULL DEFAULT NULL,
  `is_public` TINYINT(1) NOT NULL DEFAULT 1,
  `status` ENUM('available','occupied') NOT NULL DEFAULT 'available',
  `current_tenancy_id` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` DATETIME NULL DEFAULT NULL,
  `updated_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. tenants
-- ---------------------------------------------------------------------
CREATE TABLE `tenants` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL DEFAULT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(32) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `occupation` VARCHAR(80) NULL DEFAULT NULL,
  `emergency_name` VARCHAR(120) NULL DEFAULT NULL,
  `emergency_phone` VARCHAR(32) NULL DEFAULT NULL,
  `emergency_relation` VARCHAR(60) NULL DEFAULT NULL,
  `current_room_id` INT UNSIGNED NULL DEFAULT NULL,
  `current_tenancy_id` INT UNSIGNED NULL DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL DEFAULT NULL,
  `updated_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenants_user_id` (`user_id`),
  CONSTRAINT `fk_tenants_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. tenancies
-- ---------------------------------------------------------------------
CREATE TABLE `tenancies` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `room_id` INT UNSIGNED NOT NULL,
  `monthly_rate` INT UNSIGNED NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `duration_months` INT UNSIGNED NOT NULL,
  `due_day_of_month` TINYINT UNSIGNED NOT NULL DEFAULT 25,
  `initial_deposit` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('active','ended') NOT NULL DEFAULT 'active',
  `lease_type` ENUM('monthly','annual') NOT NULL DEFAULT 'monthly',
  `created_at` DATETIME NULL DEFAULT NULL,
  `updated_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenancies_tenant_id` (`tenant_id`),
  KEY `idx_tenancies_room_id` (`room_id`),
  CONSTRAINT `fk_tenancies_tenant_id` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tenancies_room_id` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. tenancy_audit_logs
-- ---------------------------------------------------------------------
CREATE TABLE `tenancy_audit_logs` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenancy_id` INT UNSIGNED NOT NULL,
  `action_type` ENUM('initial','extension','correction','ended') NOT NULL,
  `actor_user_id` INT UNSIGNED NULL DEFAULT NULL,
  `actor_name` VARCHAR(120) NOT NULL,
  `months_added` INT NULL DEFAULT NULL,
  `previous_start_date` DATE NULL DEFAULT NULL,
  `new_start_date` DATE NULL DEFAULT NULL,
  `previous_end_date` DATE NULL DEFAULT NULL,
  `new_end_date` DATE NULL DEFAULT NULL,
  `previous_duration_months` INT NULL DEFAULT NULL,
  `new_duration_months` INT NULL DEFAULT NULL,
  `previous_monthly_rate` INT NULL DEFAULT NULL,
  `new_monthly_rate` INT NULL DEFAULT NULL,
  `added_cost` INT NULL DEFAULT NULL,
  `reason` VARCHAR(500) NOT NULL,
  `created_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_audit_tenancy_id` (`tenancy_id`),
  CONSTRAINT `fk_audit_tenancy_id` FOREIGN KEY (`tenancy_id`) REFERENCES `tenancies` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. bills
-- ---------------------------------------------------------------------
CREATE TABLE `bills` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_number` VARCHAR(40) NOT NULL,
  `tenancy_id` INT UNSIGNED NOT NULL,
  `tenant_id` INT UNSIGNED NOT NULL,
  `room_id` INT UNSIGNED NOT NULL,
  `period_label` VARCHAR(120) NOT NULL,
  `period_month` VARCHAR(20) NOT NULL,
  `total_amount` INT UNSIGNED NOT NULL,
  `paid_amount` INT UNSIGNED NOT NULL DEFAULT 0,
  `remaining_amount` INT UNSIGNED NOT NULL,
  `due_date` DATE NOT NULL,
  `paid_at` DATE NULL DEFAULT NULL,
  `status` ENUM('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid',
  `installment_label` VARCHAR(60) NULL DEFAULT NULL,
  `created_at` DATETIME NULL DEFAULT NULL,
  `updated_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_bills_tenancy_id` (`tenancy_id`),
  CONSTRAINT `fk_bills_tenancy_id` FOREIGN KEY (`tenancy_id`) REFERENCES `tenancies` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. payments
-- ---------------------------------------------------------------------
CREATE TABLE `payments` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `receipt_number` VARCHAR(40) NULL DEFAULT NULL,
  `bill_id` INT UNSIGNED NOT NULL,
  `tenancy_id` INT UNSIGNED NOT NULL,
  `tenant_id` INT UNSIGNED NOT NULL,
  `amount` INT UNSIGNED NOT NULL,
  `method` ENUM('transfer','cash') NOT NULL DEFAULT 'transfer',
  `channel` VARCHAR(80) NOT NULL,
  `proof_path` VARCHAR(255) NULL DEFAULT NULL,
  `note` VARCHAR(400) NULL DEFAULT NULL,
  `status` ENUM('pending','confirmed','rejected') NOT NULL DEFAULT 'pending',
  `rejection_reason` VARCHAR(300) NULL DEFAULT NULL,
  `submitted_at` DATETIME NULL DEFAULT NULL,
  `confirmed_at` DATETIME NULL DEFAULT NULL,
  `confirmed_by_name` VARCHAR(120) NULL DEFAULT NULL,
  `created_at` DATETIME NULL DEFAULT NULL,
  `updated_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_payments_bill_id` (`bill_id`),
  CONSTRAINT `fk_payments_bill_id` FOREIGN KEY (`bill_id`) REFERENCES `bills` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. damage_reports
-- ---------------------------------------------------------------------
CREATE TABLE `damage_reports` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_number` VARCHAR(40) NOT NULL,
  `tenant_id` INT UNSIGNED NOT NULL,
  `room_id` INT UNSIGNED NULL DEFAULT NULL,
  `location_type` ENUM('room','shared') NOT NULL DEFAULT 'room',
  `location_label` VARCHAR(120) NOT NULL,
  `title` VARCHAR(140) NOT NULL,
  `description` TEXT NOT NULL,
  `photos_json` TEXT NULL DEFAULT NULL,
  `status` ENUM('pending','in_progress','resolved') NOT NULL DEFAULT 'pending',
  `admin_note` VARCHAR(500) NULL DEFAULT NULL,
  `visit_schedule` VARCHAR(100) NULL DEFAULT NULL,
  `reported_at` DATETIME NULL DEFAULT NULL,
  `in_progress_at` DATETIME NULL DEFAULT NULL,
  `resolved_at` DATETIME NULL DEFAULT NULL,
  `created_at` DATETIME NULL DEFAULT NULL,
  `updated_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 10. guest_permits
-- ---------------------------------------------------------------------
CREATE TABLE `guest_permits` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `room_number` VARCHAR(40) NOT NULL,
  `guest_name` VARCHAR(120) NOT NULL,
  `relationship` VARCHAR(80) NOT NULL,
  `check_in_date` DATE NOT NULL,
  `check_out_date` DATE NOT NULL,
  `nights_count` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `purpose` VARCHAR(400) NOT NULL,
  `id_photo_path` VARCHAR(255) NULL DEFAULT NULL,
  `status` ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `reviewed_by_name` VARCHAR(120) NULL DEFAULT NULL,
  `reviewed_at` DATETIME NULL DEFAULT NULL,
  `created_at` DATETIME NULL DEFAULT NULL,
  `updated_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 11. announcements
-- ---------------------------------------------------------------------
CREATE TABLE `announcements` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(160) NOT NULL,
  `body` TEXT NOT NULL,
  `category` ENUM('Penting','Info Kos','Keamanan','Lingkungan') NOT NULL DEFAULT 'Info Kos',
  `affected_scope` VARCHAR(100) NULL DEFAULT NULL,
  `estimated_duration` VARCHAR(80) NULL DEFAULT NULL,
  `author_name` VARCHAR(100) NOT NULL,
  `published_date` DATE NOT NULL,
  `created_at` DATETIME NULL DEFAULT NULL,
  `updated_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DATA AWAL (SEED)
-- =====================================================================

INSERT INTO `kost_settings` (`id`, `kost_name`, `address`, `manager_display_name`, `panjar_percent`, `rules_json`, `bank_name`, `account_number`, `account_holder`, `whatsapp_number`, `default_monthly_rate`, `updated_at`) VALUES
(1, 'Betcamp Kost', 'Gg. Susuk 5 No.46, Padang Bulan, Medan', 'Bik Alvaro', 10, '["Parkir motor gratis di dalam gerbang berpagar & CCTV 24 jam.","Batas jam bertamu maksimal pukul 22.00 WIB demi kenyamanan bersama.","Tamu menginap wajib konfirmasi melalui menu Izin Tamu di aplikasi (maks. 3 malam beruntun)."]', 'BANK BCA', '7210 8829 10', 'Alvaro Surbakti', '6281234567890', 420000, '2026-12-01 08:00:00');

INSERT INTO `users` (`id`, `email`, `phone`, `password_hash`, `display_name`, `role`, `created_at`, `updated_at`) VALUES
(1, 'admin@betcamp.kost', '081234567890', '$2y$12$PJ/Ulq2lmL7yGMGUH3M23uF6l3r0xhdYO2dn/nVJgYQCRt18.VL.6', 'Bik Alvaro', 'admin', '2026-12-01 08:00:00', '2026-12-01 08:00:00'),
(2, 'nadia.putri@gmail.com', '081277449900', '$2y$12$PJ/Ulq2lmL7yGMGUH3M23uF6l3r0xhdYO2dn/nVJgYQCRt18.VL.6', 'Nadia Putri', 'tenant', '2026-12-01 08:00:00', '2026-12-01 08:00:00'),
(3, 'rina.sihombing@email.com', '081234567890', '$2y$12$PJ/Ulq2lmL7yGMGUH3M23uF6l3r0xhdYO2dn/nVJgYQCRt18.VL.6', 'Rina Sihombing', 'tenant', '2026-12-01 08:00:00', '2026-12-01 08:00:00');

INSERT INTO `rooms` (`id`, `room_number`, `floor`, `monthly_rate`, `facilities`, `photos_json`, `is_public`, `status`, `current_tenancy_id`, `created_at`, `updated_at`) VALUES
(1, 'Kamar 01', 'Lantai 1', 420000, 'AC 1/2 PK, springbed 120x200, lemari 2 pintu, meja belajar, kamar mandi dalam, WiFi 100 Mbps.', '[]', 1, 'occupied', 1, '2026-12-01 08:00:00', '2026-12-01 08:00:00'),
(2, 'Kamar 03', 'Lantai 1', 420000, 'Lantai 1 dekat dapur & parkir, AC dingin, kasur springbed, lemari kayu 2 pintu, meja kerja, kamar mandi dalam.', '[]', 1, 'available', NULL, '2026-12-01 08:00:00', '2026-12-01 08:00:00'),
(3, 'Kamar 07', 'Lantai 2', 450000, 'AC 1/2 PK, kasur queen, lemari 2 pintu, meja belajar, kamar mandi dalam water heater, WiFi 100 Mbps.', '[]', 0, 'occupied', 2, '2026-12-01 08:00:00', '2026-12-01 08:00:00'),
(4, 'Kamar 09', 'Lantai 2', 420000, 'Lantai 2 pojok tenang, lemari cermin besar, meja belajar, AC dingin, balkon pribadi, WiFi 100 Mbps.', '[]', 1, 'available', NULL, '2026-12-01 08:00:00', '2026-12-01 08:00:00');

INSERT INTO `tenants` (`id`, `user_id`, `full_name`, `phone`, `email`, `occupation`, `emergency_name`, `emergency_phone`, `emergency_relation`, `current_room_id`, `current_tenancy_id`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 3, 'Rina Sihombing', '0812-3456-7890', 'rina.sihombing@email.com', 'Karyawan Swasta', 'Budi Sihombing', '0813-8822-1904', 'Kakak Kandung', 1, 1, 1, '2026-12-01 08:00:00', '2026-12-01 08:00:00'),
(2, 2, 'Nadia Putri', '0812-7744-9900', 'nadia.putri@gmail.com', 'Analis Keuangan', 'Siti Rahma', '0812-9000-4411', 'Orang Tua / Ibu', 3, 2, 1, '2026-12-01 08:00:00', '2026-12-01 08:00:00'),
(3, NULL, 'Budi Santoso', '0813-2200-1144', 'budi.santoso@email.com', 'Mahasiswa', 'Slamet Santoso', '0812-3344-5566', 'Orang Tua / Ayah', NULL, NULL, 1, '2026-12-01 08:00:00', '2026-12-01 08:00:00');

INSERT INTO `tenancies` (`id`, `tenant_id`, `room_id`, `monthly_rate`, `start_date`, `end_date`, `duration_months`, `due_day_of_month`, `initial_deposit`, `status`, `lease_type`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 420000, '2026-10-18', '2027-01-18', 3, 18, 420000, 'active', 'monthly', '2026-12-01 08:00:00', '2026-12-01 08:00:00'),
(2, 2, 3, 450000, '2026-01-01', '2026-12-31', 12, 28, 500000, 'active', 'annual', '2026-12-01 08:00:00', '2026-12-01 08:00:00');

INSERT INTO `tenancy_audit_logs` (`id`, `tenancy_id`, `action_type`, `actor_user_id`, `actor_name`, `months_added`, `previous_start_date`, `new_start_date`, `previous_end_date`, `new_end_date`, `previous_duration_months`, `new_duration_months`, `previous_monthly_rate`, `new_monthly_rate`, `added_cost`, `reason`, `created_at`) VALUES
(1, 1, 'initial', 1, 'Bik Alvaro', 2, NULL, '2026-10-18', NULL, '2026-12-18', NULL, 2, NULL, 420000, 840000, 'Pendaftaran sewa awal penghuni (2 bulan).', '2026-10-18 09:00:00'),
(2, 1, 'extension', 1, 'Bik Alvaro', 1, NULL, NULL, '2026-12-18', '2027-01-18', 2, 3, 420000, 420000, 420000, 'Perpanjangan durasi sewa 1 bulan atas konfirmasi penghuni.', '2026-11-28 10:15:00'),
(3, 2, 'initial', 1, 'Bik Alvaro', 12, NULL, '2026-01-01', NULL, '2026-12-31', NULL, 12, NULL, 450000, 5400000, 'Kontrak sewa tahunan Kamar 07.', '2026-01-01 08:00:00');

INSERT INTO `bills` (`id`, `invoice_number`, `tenancy_id`, `tenant_id`, `room_id`, `period_label`, `period_month`, `total_amount`, `paid_amount`, `remaining_amount`, `due_date`, `paid_at`, `status`, `installment_label`, `created_at`, `updated_at`) VALUES
(1, '#INV-2026-0012', 1, 1, 1, 'Desember 2026', '2026-12', 1500000, 500000, 1000000, '2026-12-28', NULL, 'partial', 'Cicilan Aktif', '2026-12-01 08:00:00', '2026-12-01 08:00:00'),
(2, '#INV-2026-0007', 2, 2, 3, 'Sewa 12 Bulan (1 Jan 2026 - 31 Des 2026)', '2026-12', 5000000, 2500000, 2500000, '2026-12-30', NULL, 'partial', 'Termin 1/2', '2026-12-01 08:00:00', '2026-12-01 08:00:00');

INSERT INTO `payments` (`id`, `receipt_number`, `bill_id`, `tenancy_id`, `tenant_id`, `amount`, `method`, `channel`, `proof_path`, `note`, `status`, `rejection_reason`, `submitted_at`, `confirmed_at`, `confirmed_by_name`, `created_at`, `updated_at`) VALUES
(1, 'KW-2026-0012', 1, 1, 1, 500000, 'cash', 'Tunai (Cash)', NULL, 'Diterima langsung di ruang pengelola.', 'confirmed', NULL, '2026-12-01 09:30:00', '2026-12-01 09:30:00', 'Bik Alvaro', '2026-12-01 08:00:00', '2026-12-01 08:00:00'),
(2, NULL, 1, 1, 1, 500000, 'transfer', 'BCA Mobile', NULL, 'Transfer cicilan ke-2 via BCA Mobile.', 'pending', NULL, '2026-12-10 14:22:00', NULL, NULL, '2026-12-01 08:00:00', '2026-12-01 08:00:00'),
(3, 'KW-2026-0001', 2, 2, 2, 2500000, 'transfer', 'Bank BCA Transfer', NULL, 'Panjar & Cicilan 1 Sewa Tahunan', 'confirmed', NULL, '2026-01-02 14:15:00', '2026-01-02 16:30:00', 'Bik Alvaro', '2026-12-01 08:00:00', '2026-12-01 08:00:00');

INSERT INTO `damage_reports` (`id`, `ticket_number`, `tenant_id`, `room_id`, `location_type`, `location_label`, `title`, `description`, `photos_json`, `status`, `admin_note`, `visit_schedule`, `reported_at`, `in_progress_at`, `resolved_at`, `created_at`, `updated_at`) VALUES
(1, '#LPR-2026-0042', 1, 1, 'room', 'Kamar 01', 'AC tidak dingin keluar angin saja', 'AC mengeluarkan angin biasa sejak kemarin malam. Mohon dicek freon atau filternya.', '[]', 'in_progress', 'Teknisi AC dijadwalkan besok pukul 09:00 WIB.', 'Besok, 09:00 WIB', '2026-11-20 08:30:00', '2026-11-20 14:15:00', NULL, '2026-12-01 08:00:00', '2026-12-01 08:00:00');

INSERT INTO `guest_permits` (`id`, `tenant_id`, `room_number`, `guest_name`, `relationship`, `check_in_date`, `check_out_date`, `nights_count`, `purpose`, `id_photo_path`, `status`, `reviewed_by_name`, `reviewed_at`, `created_at`, `updated_at`) VALUES
(1, 2, 'Kamar 07', 'Siti Aisyah', 'Sepupu', '2026-12-18', '2026-12-19', 1, 'Menghadiri wisuda kampus di dekat lokasi kos.', NULL, 'pending', NULL, NULL, '2026-12-01 08:00:00', '2026-12-01 08:00:00');

INSERT INTO `announcements` (`id`, `title`, `body`, `category`, `affected_scope`, `estimated_duration`, `author_name`, `published_date`, `created_at`, `updated_at`) VALUES
(1, 'Jadwal Pengurasan Toren Air', 'Pengurasan toren air lantai 2 akan dilakukan hari Sabtu pkl 09:00 - 12:00 WIB. Mohon tampung air secukupnya.', 'Penting', 'Lantai 2', '3 Jam', 'Pengelola', '2026-12-10', '2026-12-01 08:00:00', '2026-12-01 08:00:00');

SET FOREIGN_KEY_CHECKS = 1;
