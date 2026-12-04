-- معرض الصور والفيديو للمنتجات — شغّل الملف مرة واحدة بعد أخذ نسخة احتياطية.
CREATE TABLE IF NOT EXISTS `product_media` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` int(10) UNSIGNED NOT NULL,
  `media_type` enum('image','video') NOT NULL,
  `file_name` varchar(100) NOT NULL,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_product_media_product_order` (`product_id`, `media_type`, `sort_order`, `id`),
  CONSTRAINT `fk_product_media_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
