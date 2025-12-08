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

CREATE TABLE IF NOT EXISTS xendit_invoices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  external_id VARCHAR(255) NOT NULL UNIQUE,
  invoice_id VARCHAR(255) NOT NULL UNIQUE,
  checkout_id INT NOT NULL,
  buyer_id INT NOT NULL,
  amount DECIMAL(10, 2) NOT NULL,
  invoice_url TEXT NOT NULL,
  status VARCHAR(50) DEFAULT 'PENDING',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  INDEX idx_checkout (checkout_id),
  INDEX idx_buyer (buyer_id),
  INDEX idx_status (status),
  INDEX idx_external (external_id),

  CONSTRAINT fk_xi_checkout
    FOREIGN KEY (checkout_id) REFERENCES `checkout` (`checkout_id`) ON DELETE CASCADE,

  CONSTRAINT fk_xi_buyer
    FOREIGN KEY (buyer_id) REFERENCES `buyer` (`buyer_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Add indexes for better performance
CREATE INDEX idx_invoice_id ON xendit_invoices(invoice_id);
CREATE INDEX idx_created_at ON xendit_invoices(created_at);        
        
CREATE TABLE gcash_payment (
    gcash_payment_id INT AUTO_INCREMENT PRIMARY KEY,
    checkout_id INT,
    payment_status ENUM('Pending', 'Paid', 'Expired', 'Failed') DEFAULT 'Pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (checkout_id) REFERENCES checkout(checkout_id)
);

        
        -- Create payment_transactions table
CREATE TABLE IF NOT EXISTS payment_transactions (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id VARCHAR(100) NOT NULL,
    xendit_invoice_id VARCHAR(255) UNIQUE NOT NULL,
    invoice_url TEXT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    status ENUM('PENDING', 'PAID', 'EXPIRED', 'FAILED') DEFAULT 'PENDING',
    payment_method VARCHAR(50) NULL,
    payment_channel VARCHAR(50) NULL,
    paid_at DATETIME NULL,
    expiry_date DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_order_id (order_id),
    INDEX idx_xendit_invoice_id (xendit_invoice_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SHOW CREATE TABLE checkout

SHOW CREATE TABLE buyer;

ALTER TABLE checkout 
MODIFY buyer_id INT NOT NULL;

ALTER TABLE checkout
    MODIFY full_name VARCHAR(100) DEFAULT NULL,
    MODIFY phone_number VARCHAR(20) DEFAULT NULL,
    MODIFY region VARCHAR(50) DEFAULT NULL,
    MODIFY province VARCHAR(50) DEFAULT NULL,
    MODIFY city VARCHAR(50) DEFAULT NULL,
    MODIFY barangay VARCHAR(50) DEFAULT NULL,
    MODIFY street_address VARCHAR(255) DEFAULT NULL,

    DROP COLUMN address_label,

    ADD KEY fk_checkout_buyer (buyer_id),

    ADD CONSTRAINT fk_checkout_buyer
        FOREIGN KEY (buyer_id) REFERENCES buyer(buyer_id)
        ON DELETE CASCADE;


