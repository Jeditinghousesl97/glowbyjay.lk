-- Migration: Product Display Orders for custom ordering across Home Trending, Home Special Offers, Shop, and Category pages
-- Safe to run multiple times (idempotent)

CREATE TABLE IF NOT EXISTS `product_display_orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `context_key` VARCHAR(40) NOT NULL COMMENT 'home_trending, home_special_offers, shop, category',
    `context_ref_id` INT NOT NULL DEFAULT 0 COMMENT '0 for global contexts, category_id for category',
    `product_id` INT NOT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uniq_context_product` (`context_key`, `context_ref_id`, `product_id`),
    KEY `idx_context_sort` (`context_key`, `context_ref_id`, `sort_order`),
    KEY `idx_product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
