UPDATE checkout SET status = 'pending' WHERE checkout_id = 2;

ALTER TABLE stock_in_out
ADD COLUMN sale_price DECIMAL(10,2) DEFAULT NULL;

ALTER TABLE `seller`
MODIFY COLUMN `seller_contactnumber` VARCHAR(50) COLLATE utf8mb4_general_ci NOT NULL;


ALTER TABLE `buyer`
MODIFY COLUMN `buyer_contactnumber` VARCHAR(50) COLLATE utf8mb4_general_ci NOT NULL;

SELECT * FROM checkout;

ALTER TABLE deliveries ADD COLUMN retrieved TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE feedbacks 
ADD COLUMN feedback_media TEXT NULL COMMENT 'JSON array of uploaded images/videos' AFTER review;

-- Add last_edited_at column to feedbacks table
ALTER TABLE feedbacks
ADD COLUMN last_edited_at DATETIME NULL COMMENT 'Timestamp of last edit' AFTER updated_at,
ADD INDEX idx_buyer_shoe (buyer_id, shoe_id);

ALTER TABLE feedbacks 
MODIFY COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- Create coupons table
CREATE TABLE IF NOT EXISTS coupons (
    coupon_id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT NOT NULL,
    coupon_code VARCHAR(50) UNIQUE NOT NULL,
    coupon_type ENUM('shipping_discount', 'pay_later', 'item_discount') NOT NULL,
    discount_value DECIMAL(10, 2) NOT NULL,
    discount_unit ENUM('percentage', 'fixed') NOT NULL DEFAULT 'fixed',
    max_uses INT DEFAULT 1,
    used_count INT DEFAULT 0,
    expiry_date DATE,
    status ENUM('active', 'inactive', 'expired') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES seller(seller_id),
    INDEX (seller_id),
    INDEX (coupon_code),
    INDEX (status)
);

-- Create coupon_assignments table (track which customers get which coupons)
CREATE TABLE IF NOT EXISTS coupon_assignments (
    assignment_id INT AUTO_INCREMENT PRIMARY KEY,
    coupon_id INT NOT NULL,
    buyer_id INT NOT NULL,
    seller_id INT NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_used BOOLEAN DEFAULT FALSE,
    used_at TIMESTAMP NULL,
    FOREIGN KEY (coupon_id) REFERENCES coupons(coupon_id) ON DELETE CASCADE,
    FOREIGN KEY (buyer_id) REFERENCES buyer(buyer_id) ON DELETE CASCADE,
    FOREIGN KEY (seller_id) REFERENCES seller(seller_id) ON DELETE CASCADE,
    INDEX (seller_id),
    INDEX (buyer_id),
    INDEX (coupon_id),
    UNIQUE KEY (coupon_id, buyer_id)
);

-- Create coupon_usage table (track usage history)
CREATE TABLE IF NOT EXISTS coupon_usage (
    usage_id INT AUTO_INCREMENT PRIMARY KEY,
    coupon_id INT NOT NULL,
    buyer_id INT NOT NULL,
    seller_id INT NOT NULL,
    order_id INT,
    used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    discount_amount DECIMAL(10, 2),
    FOREIGN KEY (coupon_id) REFERENCES coupons(coupon_id) ON DELETE CASCADE,
    FOREIGN KEY (buyer_id) REFERENCES buyer(buyer_id) ON DELETE CASCADE,
    FOREIGN KEY (seller_id) REFERENCES seller(seller_id) ON DELETE CASCADE,
    INDEX (seller_id),
    INDEX (buyer_id),
    INDEX (coupon_id)
);

ALTER TABLE notifications 
ADD COLUMN checkout_id INT NULL AFTER shoe_id,
ADD INDEX idx_checkout_id (checkout_id),
ADD CONSTRAINT fk_notifications_checkout 
    FOREIGN KEY (checkout_id) 
    REFERENCES checkout (checkout_id) ON DELETE CASCADE;

ALTER TABLE coupon_usage
ADD FOREIGN KEY (order_id) 
REFERENCES checkout (checkout_id) 
ON DELETE SET NULL;

ALTER TABLE coupon_usage
ADD COLUMN due_date DATE NULL AFTER used_at,
ADD COLUMN status ENUM('paid', 'unpaid') NOT NULL DEFAULT 'unpaid' AFTER due_date;