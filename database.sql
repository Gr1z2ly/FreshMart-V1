-- ==========================================================
-- FreshMart (WinMart-Inspired Mini Mart) Database Schema
-- Compatible with XAMPP (MariaDB / MySQL)
-- Currency: VND | Language: Vietnamese | Timezone: +07:00
-- ==========================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `FreshMart`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `FreshMart`;

-- ----------------------------------------------------------
-- 1. Tài khoản (Thành viên WinX & Quản trị viên)
-- ----------------------------------------------------------
DROP TABLE IF EXISTS `chitietdonhang`;
DROP TABLE IF EXISTS `donhang`;
DROP TABLE IF EXISTS `vouchers`;
DROP TABLE IF EXISTS `sanpham`;
DROP TABLE IF EXISTS `danhmuc`;
DROP TABLE IF EXISTS `taikhoan`;

CREATE TABLE `taikhoan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `phone` VARCHAR(20) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `date_of_birth` DATE NOT NULL,
  `gender` ENUM('male', 'female') NOT NULL DEFAULT 'male',
  `role` ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
  `referral_code` VARCHAR(50) DEFAULT NULL,
  `points` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_taikhoan_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 2. Danh mục sản phẩm
-- ----------------------------------------------------------
CREATE TABLE `danhmuc` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(50) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_danhmuc_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 3. Sản phẩm (giá VND)
-- ----------------------------------------------------------
CREATE TABLE `sanpham` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(50) NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `brand` VARCHAR(100) NOT NULL,
  `unit` VARCHAR(60) NOT NULL,
  `price` DECIMAL(12, 0) NOT NULL,
  `old_price` DECIMAL(12, 0) DEFAULT NULL,
  `badge` VARCHAR(50) DEFAULT NULL,
  `badge_type` ENUM('success', 'warning') NOT NULL DEFAULT 'success',
  `image_url` TEXT NOT NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `stock_qty` INT NOT NULL DEFAULT 100,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_sanpham_slug` (`slug`),
  KEY `idx_sanpham_category` (`category_id`),
  CONSTRAINT `fk_sanpham_danhmuc`
    FOREIGN KEY (`category_id`) REFERENCES `danhmuc` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 4. Mã giảm giá (Vouchers)
-- ----------------------------------------------------------
CREATE TABLE `vouchers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(30) NOT NULL,
  `title` VARCHAR(100) NOT NULL,
  `description` VARCHAR(200) NOT NULL,
  `discount_type` ENUM('fixed', 'free_delivery', 'percent_category') NOT NULL,
  `discount_value` DECIMAL(12, 0) NOT NULL DEFAULT 0,
  `min_subtotal` DECIMAL(12, 0) NOT NULL DEFAULT 0,
  `target_category_slug` VARCHAR(50) DEFAULT NULL,
  `icon_name` VARCHAR(50) NOT NULL DEFAULT 'confirmation_number',
  `badge_style` ENUM('primary', 'secondary', 'tertiary') NOT NULL DEFAULT 'primary',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vouchers_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 5. Đơn hàng
-- ----------------------------------------------------------
CREATE TABLE `donhang` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_code` VARCHAR(30) NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `customer_name` VARCHAR(100) NOT NULL,
  `customer_phone` VARCHAR(20) NOT NULL,
  `delivery_address` VARCHAR(255) NOT NULL DEFAULT 'Quận 1, TP.HCM',
  `delivery_slot` VARCHAR(100) NOT NULL DEFAULT 'Giao nhanh 2 giờ · Hôm nay, 14:00 – 16:00',
  `voucher_code` VARCHAR(30) DEFAULT NULL,
  `subtotal` DECIMAL(12, 0) NOT NULL,
  `deal_savings` DECIMAL(12, 0) NOT NULL DEFAULT 0,
  `voucher_discount` DECIMAL(12, 0) NOT NULL DEFAULT 0,
  `delivery_fee` DECIMAL(12, 0) NOT NULL DEFAULT 0,
  `total_amount` DECIMAL(12, 0) NOT NULL,
  `status` ENUM('confirmed', 'packing', 'delivering', 'completed', 'cancelled') NOT NULL DEFAULT 'confirmed',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_donhang_code` (`order_code`),
  KEY `idx_donhang_user` (`user_id`),
  CONSTRAINT `fk_donhang_taikhoan`
    FOREIGN KEY (`user_id`) REFERENCES `taikhoan` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 6. Chi tiết đơn hàng
-- ----------------------------------------------------------
CREATE TABLE `chitietdonhang` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `product_name` VARCHAR(150) NOT NULL,
  `unit_price` DECIMAL(12, 0) NOT NULL,
  `quantity` INT NOT NULL,
  `line_total` DECIMAL(12, 0) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_chitiet_order` (`order_id`),
  KEY `idx_chitiet_product` (`product_id`),
  CONSTRAINT `fk_chitiet_donhang`
    FOREIGN KEY (`order_id`) REFERENCES `donhang` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_chitiet_sanpham`
    FOREIGN KEY (`product_id`) REFERENCES `sanpham` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ==========================================================
-- Dữ liệu mẫu (Seed Data)
-- ==========================================================

-- Tài khoản mẫu:
-- 1) Khách hàng: SĐT 0901234567 | Mật khẩu: password123
-- 2) Khách hàng: SĐT 0889911504 | Mật khẩu: 582366
-- 3) Quản trị viên (admin): SĐT 0909999999 | Mật khẩu: password123
INSERT INTO `taikhoan` (`id`, `phone`, `password_hash`, `full_name`, `date_of_birth`, `gender`, `role`, `referral_code`, `points`) VALUES
(1, '0901234567', '$2y$10$H7jrbCkH65un4PwQLR2nL.YZdrSMhhaE6YASnro.Wos7C2bxxZS2K', 'Nguyễn Văn An', '1999-05-15', 'male', 'customer', 'WINX2026', 250),
(2, '0889911504', '$2y$10$8JBWCPJABVdOLJGllIgrYOkHzRIgBBkAAAvV8O/Tbp6cElapo/3zO', 'Bun Hin Thăm Ma Vị Chai', '2004-04-15', 'male', 'customer', NULL, 50),
(3, '0909999999', '$2y$10$H7jrbCkH65un4PwQLR2nL.YZdrSMhhaE6YASnro.Wos7C2bxxZS2K', 'Trần Thị Quản Lý', '1995-08-20', 'female', 'admin', NULL, 0);

-- Danh mục
INSERT INTO `danhmuc` (`id`, `slug`, `name`, `sort_order`) VALUES
(1, 'produce', 'Rau củ & Trái cây tươi', 1),
(2, 'meat', 'Thịt mát MeatDeli', 2),
(3, 'dairy', 'Sữa & Trứng', 3),
(4, 'pantry', 'Cà phê & Tạp hóa', 4);

-- Sản phẩm (VND)
INSERT INTO `sanpham` (`id`, `slug`, `category_id`, `name`, `brand`, `unit`, `price`, `old_price`, `badge`, `badge_type`, `image_url`, `is_featured`, `stock_qty`) VALUES
(1, 'spinach', 1, 'Cải bó xôi hữu cơ', 'WinEco Tươi Sạch', 'Gói 250g', 25000, 32000, 'Tươi hôm nay', 'success', 'https://lh3.googleusercontent.com/aida/ALJJyrBQAEJcJ0-qR35-GnGB_ONf40ka_eEmqJ87ZfXuqBEbPF3peQfxhJv2gyVUghTSiYSnv1_CronT4u0puVnyRKgM9Hxmx9Y5egW_vPKKKqqYSpIXp8HlEH-AeAicESfPhpe5koAs3GWMyRVxtrqcCzqKBm4Ne_i1eg5Un7yMyoKckj_YbeCgVguqoQabV2yhPFoxLDYrnlqKbGa8D-moi3QkjtvzXtwvh6b1rzHhVm_0HbVIc5TROw', 1, 120),
(2, 'pork', 2, 'Thịt ba rọi heo MeatDeli', 'MeatDeli Thịt Mát', 'Khay 500g', 79000, 92000, '-14%', 'warning', 'https://lh3.googleusercontent.com/aida/ALJJyrDdrMuLN1nS--BiENhJX8RTHx8PU2sTAzZ98nwOW5IJCL3IRm2PV-Nde71mvABFe1ayTR7qHuzQQahphJfkBe07l4k5-DszPRsVoLG28n7y3cvxgqfJV7FBGiGlmAk3PXKzs2nW8Ig3Eo9fJmpSn5lMF_CQYdtrML-saj4LKLtrJ2cwiCbd__QtPMDQQPaexTmmu4cagJbGfWR31v2n_HDm88aGwCcnUKQsbhDPPxWpbEqCcQFOadjIskA', 1, 80),
(3, 'milk', 3, 'Sữa tươi nguyên chất', 'WinMart Dairy', 'Hộp 1L', 34000, NULL, 'Thiết yếu', 'success', 'https://lh3.googleusercontent.com/aida/ALJJyrBktZVd1li7HPBLfV9dw4xbZRfDeenMXcn-k4AHzhTJoDE-w8lBth3umGGHPyit18_zezdFk21o7BOnD40LrBqTawRzOg4oJWL4y5-Gy2fxEf7Q09fYNhExxTF18PDX88vlp0MFjV2XvT6opOQjKcUu7mvEsBJI_kpJHiT000BXOGRqYTgVlARwZoGktxJahyhePh2hKbivHue4SrEBZxcYxJrELWJ_nxhwbtKgrlA4qyCp3A', 1, 150),
(4, 'apples', 1, 'Táo Envy giòn ngọt', 'Trái cây nhập khẩu', 'Hộp 4 quả (680g)', 89000, 105000, '-15%', 'warning', 'https://lh3.googleusercontent.com/aida/ALJJyrBdhzEv_nAii7i7taEyTWTMpett97M7tSCKFL-ceeSb4wTK659kuSEGq5VIhqabWKtHG1bbkDEa3W2XezXNEmVQqzwJ5q7ZZ-PBXIW80eRRB-XflUcguTkhUSOUVk9_98oZflh6-qKv3EmUGVZM7TCYKBW7Sv-Ltc5mRvMJJ4qXzaKJ3wgxzU4IAuNdcgAVa638ses6JbYZKSxfzQepNDJoPIiY0cNSftevfm-PaNzhKYMxrLsU', 1, 90),
(5, 'eggs', 3, 'Trứng gà ta tươi', 'WinMart Farm', 'Hộp 10 quả', 38000, NULL, 'Tươi hôm nay', 'success', 'https://lh3.googleusercontent.com/aida/ALJJyrD01ieD0rg0qwjhCZ5riIOR72PjfIrO4m_Iwrzuu4CmL66ItkesJYvBsdcjxOU0AAovm8onhI0MZk-ESats4p010SSbySoNGI_h34RQFdutYUMkfaI0L0NPsPnd3hjuwdLgVhrSl5glWEiR2AwQLMVKuJ0F8wnNWcZ3CVCBtmfwLP-kAHJrPOPzqNXXx_FORUlNluiFXwJnu48AQUd-v1CaNdq4fm9mDV_A0qgp7b9Zkwff', 0, 110),
(6, 'coffee', 4, 'Cà phê rang xay Việt Nam', 'Phúc Long Blend', 'Gói 250g', 65000, 75000, '-13%', 'warning', 'https://lh3.googleusercontent.com/aida/ALJJyrBg444G0XCBzYHkyz40l4AzOJ4SwJE6itmOd-ktWPVe4AaqQ_51iSvMWotbYb_IIaWzGJ3LHQkC7e_5OQz1HMG1o9-cdhF_8wWVzwjjkIAhWlaP4zvO2owIFKClyCjlMh5gUDC99yaJejjsDgJl5dPrn4ip1WAhsyfZW9mAWRM-9PKNevq5gm8H41BrFPOiFMPb0vVUeksFtaGAvIrhI5o_5dwRfQqVs34PgPbe4X7sajmYnQs', 0, 70),
(7, 'mango', 1, 'Xoài cát mật vàng', 'WinEco Tươi Sạch', 'Túi 2 quả (900g)', 52000, NULL, 'Theo mùa', 'success', 'https://lh3.googleusercontent.com/aida/ALJJyrAeVesuTTGIvXrAA04rplzQgvassvE1bdRZP9i9WmdLQIi9L8LhauvmZl2OK-wWHd1XICNDnl27JOgqAE31c01Qz2fvm_3eg_rrDVipWnjZaeqRbKa6cbw6WB3ypDDofNLIxShBLVYc2KpAcmkgryyoz7X_A0SErZE4c-YSO_Fg2xMW3SMlpbKyn29ufp34Rn-JeKI1ucCwGE5V-zzHpKeeLJn-8ny_2V6paAq-4Rw71aeVu8g', 0, 65);

-- Mã giảm giá
INSERT INTO `vouchers` (`id`, `code`, `title`, `description`, `discount_type`, `discount_value`, `min_subtotal`, `target_category_slug`, `icon_name`, `badge_style`) VALUES
(1, 'FRESH20K', 'Giảm 20.000₫', 'Đơn tối thiểu 150.000₫ · Rau củ tươi', 'fixed', 20000, 150000, 'produce', 'confirmation_number', 'primary'),
(2, 'FREE2H', 'Miễn phí giao nhanh 2h', 'Đơn từ 100.000₫ · Toàn cửa hàng', 'free_delivery', 20000, 100000, NULL, 'local_shipping', 'secondary'),
(3, 'MEATDELI15', 'Giảm 15% MeatDeli', 'Thành viên WinX · Thịt mát', 'percent_category', 15, 0, 'meat', 'redeem', 'tertiary');
