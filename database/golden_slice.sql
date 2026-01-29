-- Golden Slice Cake Shop Database
-- ================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

-- Create Database
CREATE DATABASE IF NOT EXISTS `golden_slice` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `golden_slice`;

-- --------------------------------------------------------
-- Table: users (ลูกค้า)
-- --------------------------------------------------------
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: admins (ผู้ดูแลระบบ)
-- --------------------------------------------------------
CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: products (สินค้าเค้ก)
-- --------------------------------------------------------
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: user_addresses (ที่อยู่จัดส่ง)
-- --------------------------------------------------------
CREATE TABLE `user_addresses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text NOT NULL,
  `is_default` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: cart (ตะกร้าสินค้า)
-- --------------------------------------------------------
CREATE TABLE `cart` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_product` (`user_id`, `product_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: orders (คำสั่งซื้อ)
-- --------------------------------------------------------
CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `shipping_cost` decimal(10,2) DEFAULT 0.00,
  `grand_total` decimal(10,2) NOT NULL,
  `payment_method` enum('transfer','promptpay','cod') NOT NULL,
  `shipping_method` varchar(50) DEFAULT NULL,
  `shipping_address` text NOT NULL,
  `recipient_name` varchar(100) NOT NULL,
  `recipient_phone` varchar(20) NOT NULL,
  `status` enum('pending','confirmed','preparing','shipping','delivered','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: order_items (รายการสินค้าในคำสั่งซื้อ)
-- --------------------------------------------------------
CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(100) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: payments (การชำระเงิน)
-- --------------------------------------------------------
CREATE TABLE `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `payment_method` enum('transfer','promptpay','cod') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('pending','completed','failed') DEFAULT 'pending',
  `payment_proof` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ========================================================
-- Sample Data
-- ========================================================

-- Insert sample admin (password: 123456)
INSERT INTO `admins` (`username`, `password`, `name`) VALUES
('admin1', '123456', 'Administrator');

-- Insert sample user (password: 12345)
INSERT INTO `users` (`username`, `password`, `name`, `phone`, `email`) VALUES
('User1', '12345', 'คุณสมชาย ใจดี', '0891234567', 'user1@example.com');

-- Insert sample address for user
INSERT INTO `user_addresses` (`user_id`, `name`, `phone`, `address`, `is_default`) VALUES
(1, 'คุณสมชาย ใจดี', '0891234567', '123/45 ซอยสุขใจ ถนนสุขสวัสดิ์ แขวงบางปะกอก เขตราษฎร์บูรณะ กรุงเทพฯ 10140', 1);

-- Insert sample products (cakes)
INSERT INTO `products` (`name`, `description`, `price`, `image`, `stock`) VALUES
('Chocolate Truffle Cake', 'เค้กช็อคโกแลตทรัฟเฟิลเข้มข้น เคลือบด้วยกานาชช็อคโกแลตเบลเยี่ยมแท้ รสชาติหอมมัน ละมุนลิ้น', 590.00, 'chocolate_truffle.jpg', 15),
('Strawberry Cheesecake', 'ชีสเค้กสตรอว์เบอร์รีนุ่มละมุน ครีมชีสเนื้อเนียน ท็อปปิ้งสตรอว์เบอร์รีสดใหม่', 520.00, 'strawberry_cheesecake.jpg', 12),
('Red Velvet Cake', 'เค้กเรดเวลเวทสีแดงสดใส ครีมชีสฟรอสติ้งนุ่มนวล รสชาติหวานละมุน', 550.00, 'red_velvet.jpg', 10),
('Tiramisu Cake', 'ทีรามิสุเค้กสไตล์อิตาเลียน กลิ่นกาแฟเอสเพรสโซ่หอมกรุ่น มาสคาโปเน่ครีมเข้มข้น', 620.00, 'tiramisu.jpg', 8),
('Mango Passion Cake', 'เค้กมะม่วงเสาวรสสดชื่น ครีมสดนุ่มละมุน ท็อปปิ้งมะม่วงสุกหวานฉ่ำ', 480.00, 'mango_passion.jpg', 14),
('Matcha Green Tea Cake', 'เค้กชาเขียวมัทฉะพรีเมียม จากเกียวโต ครีมชาเขียวเข้มข้น หอมละมุน', 540.00, 'matcha.jpg', 11),
('Caramel Butterscotch Cake', 'เค้กคาราเมลบัตเตอร์สก็อตช์หอมหวาน ซอสคาราเมลทำสดใหม่ เนื้อเค้กนุ่มชุ่มฉ่ำ', 510.00, 'caramel.jpg', 9),
('Lemon Blueberry Cake', 'เค้กเลมอนบลูเบอร์รี่สดชื่น รสเปรี้ยวหวานลงตัว ท็อปปิ้งบลูเบอร์รี่สดแน่น', 490.00, 'lemon_blueberry.jpg', 13);

COMMIT;
