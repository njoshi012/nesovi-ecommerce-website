-- Nesovi Accessories — admin/settings additions
-- Run AFTER schema.sql. Safe to re-run.

CREATE TABLE IF NOT EXISTS settings (
    setting_key   VARCHAR(64) PRIMARY KEY,
    setting_value TEXT,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Track Shiprocket push state per order (nullable, additive)
ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS shiprocket_status VARCHAR(32) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS shiprocket_error  VARCHAR(255) DEFAULT NULL;

-- Seed default hero content (only inserts if the key doesn't already exist)
INSERT INTO settings (setting_key, setting_value) VALUES
    ('hero_desktop', ''),
    ('hero_mobile', ''),
    ('hero_headline', 'Where Grace Meets Glam'),
    ('hero_subtext', 'Everyday jewelry, designed to keep its shine — necklaces, bracelets and earrings that pair with anything you wear.'),
    ('hero_cta_text', 'Shop The Collection'),
    ('hero_cta_link', '/shop.php')
ON DUPLICATE KEY UPDATE setting_key = setting_key;
