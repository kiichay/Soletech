use capstone;

drop table if exists items;
drop table if exists shoes;
drop table if exists cart;
drop table if exists order_items;
drop table if exists shoes_order;
drop table if exists messages;
drop table if exists feedbacks;
drop table if exists stock_in_out;
drop table if exists shoes_order;
drop table if exists chats;
drop table if exists buyer;

CREATE TABLE seller(
SELLER_ID INT PRIMARY KEY AUTO_INCREMENT,
SELLER_USERNAME VARCHAR(100) NOT NULL,
SELLER_PASSWORD VARCHAR(100) NOT NULL,
SELLER_FIRSTNAME VARCHAR(100) NOT NULL,
SELLER_LASTNAME VARCHAR(100) NOT NULL,
SELLER_MIDDLEINITIAL CHAR(1),
SELLER_CONTACTNUMBER VARCHAR(11),
SELLER_ADDRESS VARCHAR(100),
SELLER_PROFILEIMAGE TEXT,
SELLER_LEGITIMACY LONGBLOB
);


CREATE TABLE buyer(
BUYER_ID INT PRIMARY KEY AUTO_INCREMENT,
BUYER_USERNAME VARCHAR(100) NOT NULL,
BUYER_PASSWORD VARCHAR(100) NOT NULL,
BUYER_FIRSTNAME VARCHAR(100) NOT NULL,
BUYER_LASTNAME VARCHAR(100) NOT NULL,
BUYER_MIDDLEINITIAL CHAR(1),
BUYER_CONTACTNUMBER VARCHAR(11),
BUYER_ADDRESS VARCHAR(100),
BUYER_PROFILEIMAGE TEXT,
BUYER_EMAIL VARCHAR(100)
);

drop table if exists order_items;
CREATE TABLE IF NOT EXISTS items (
    shoe_id INT AUTO_INCREMENT PRIMARY KEY NOT NULL,
    shoe_name VARCHAR(255) NOT NULL,
    shoe_description TEXT,
	shoe_material  TEXT,
    shoe_category VARCHAR(100) NOT NULL,
    shoe_type VARCHAR(100) NOT NULL,
    shoe_price DECIMAL(10, 2) NOT NULL,
    shoe_stock INT NOT NULL,
    shoe_color TEXT NOT NULL, 
    shoe_size TEXT NOT NULL,  
    shoe_sale DECIMAL(5, 2),
    shoe_image TEXT NOT NULL,   
	shoe_status ENUM('Active', 'Inactive') NOT NULL,
    wholesale_price DECIMAL(10, 2),
    seller_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES seller (seller_id) ON DELETE CASCADE
);

CREATE TABLE feedbacks (
    feedback_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,    
    buyer_id INT NOT NULL,                                   
    shoe_id INT NOT NULL,                                    
    rating DECIMAL(3,2) NOT NULL,                            
    review TEXT,                                             
    feedback_date DATETIME NOT NULL,                         
    created_at DATETIME NOT NULL,                            
    updated_at DATETIME NOT NULL,                            
    FOREIGN KEY (buyer_id) REFERENCES buyer (buyer_id),      
    FOREIGN KEY (shoe_id) REFERENCES items (shoe_id)        
);

-- Create cart table (one cart per buyer)
CREATE TABLE cart (
    cart_id INT PRIMARY KEY AUTO_INCREMENT,
    buyer_id VARCHAR(100) NOT NULL,                       -- Using VARCHAR to match your login system
    cart_created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    cart_updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    cart_status ENUM('Active', 'Saved', 'Abandoned') DEFAULT 'Active',
    total_items INT DEFAULT 0,
    total_amount DECIMAL(10, 2) DEFAULT 0.00,
    
    UNIQUE KEY unique_buyer_cart (buyer_id),              -- One cart per buyer
    INDEX idx_buyer_cart (buyer_id),
    INDEX idx_cart_status (cart_status)
);




-- updated table:
CREATE TABLE cart_items (
    cart_item_id INT PRIMARY KEY AUTO_INCREMENT,
    cart_id INT NOT NULL,
    shoe_id INT NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    product_price DECIMAL(10, 2) NOT NULL,
    selected_color VARCHAR(100),
    is_custom_color BOOLEAN DEFAULT 0,
    custom_color_details TEXT,
    general_customization TEXT,
    selected_size VARCHAR(50) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    item_status ENUM('Active', 'Ordered', 'Removed', 'Cancelled', 'Pending') DEFAULT 'Active',
    
    FOREIGN KEY (cart_id) REFERENCES cart(cart_id) ON DELETE CASCADE,
    FOREIGN KEY (shoe_id) REFERENCES items(shoe_id) ON DELETE CASCADE,
    
    INDEX idx_cart_items (cart_id),
    INDEX idx_shoe_items (shoe_id)
);




-- Add new column for general customization
ALTER TABLE cart_items 
ADD COLUMN general_customization TEXT AFTER custom_color_details;

CREATE TABLE SHOES_ORDER (
    order_id INT AUTO_INCREMENT PRIMARY KEY,              -- Unique identifier for each order
    buyer_id INT NOT NULL,                         -- Foreign Key to BUYER table
    total_price DECIMAL(10,2) NOT NULL,                    -- Total price of the order
    order_date DATETIME DEFAULT CURRENT_TIMESTAMP,         -- Date when the order was placed
    order_status ENUM('Pending', 'Shipped', 'Delivered', 'Cancelled') DEFAULT 'Pending', -- Order status
    payment_status ENUM('Pending', 'Completed', 'Failed') DEFAULT 'Pending', -- Payment status
    shipping_address VARCHAR(255) NOT NULL,                -- Shipping address for the order
    FOREIGN KEY (buyer_id) REFERENCES BUYER(buyer_id) ON DELETE CASCADE  -- Foreign Key to BUYER table
);

CREATE TABLE wholesale_tiers (
    tiers_id INT AUTO_INCREMENT PRIMARY KEY,
    shoe_id INT NOT NULL,
    min_quantity INT NOT NULL,
    max_quantity INT NOT NULL,
    wholesale_discount DECIMAL(5,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (shoe_id) REFERENCES items(shoe_id) ON DELETE CASCADE
);


CREATE TABLE ORDER_ITEMS (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,         -- Unique identifier for each item in the order
    order_id INT NOT NULL,                                -- Foreign Key to ORDER table
    shoe_id int NOT NULL,                         -- Foreign Key to SHOES table
    quantity INT DEFAULT 1,                               -- Number of shoes ordered
    shoe_size VARCHAR(20),                                -- Size of the shoe selected
    shoe_color VARCHAR(50),                               -- Color of the shoe selected
    item_price DECIMAL(10,2) NOT NULL,                    -- Price of the shoe at the time of the order
    FOREIGN KEY (order_id) REFERENCES SHOES_ORDER(order_id) ON DELETE CASCADE,  -- Foreign Key to ORDER table
    FOREIGN KEY (shoe_id) REFERENCES items(shoe_id) ON DELETE CASCADE    -- Foreign Key to SHOES table
);


-- Stock Movements (Logs both Stock In and Stock Out)
CREATE TABLE stock_in_out (
    restock_id INT AUTO_INCREMENT PRIMARY KEY,
    shoe_id INT NOT NULL,
    seller_id INT NOT NULL,
    movement_type ENUM('IN','OUT') NOT NULL,
    restock_quantity INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (shoe_id) REFERENCES items(shoe_id)
);

CREATE TABLE checkout (
    checkout_id INT AUTO_INCREMENT PRIMARY KEY,
    buyer_id VARCHAR(100) NOT NULL,
    cart_id INT NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone_number VARCHAR(20) NOT NULL,
    region VARCHAR(50) NOT NULL,
    province VARCHAR(50) NOT NULL,
    city VARCHAR(50) NOT NULL,
    barangay VARCHAR(50) NOT NULL,
    postal_code VARCHAR(10) NOT NULL,
    street_address VARCHAR(255) NOT NULL,
    address_label VARCHAR(20) DEFAULT 'Home',
    payment_method ENUM('gcash', 'cod', 'cop') NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    shipping DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    status VARCHAR(30) DEFAULT 'Pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE checkout_items (
    checkout_item_id INT AUTO_INCREMENT PRIMARY KEY,
    checkout_id INT NOT NULL,              -- FK to checkout table
    product_id INT NOT NULL,               -- FK to products/items table
    product_name VARCHAR(255) NOT NULL,
    product_price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    selected_size VARCHAR(20),
    selected_color VARCHAR(50),
    is_custom_color BOOLEAN DEFAULT FALSE,
    custom_color_details VARCHAR(100),
    general_customization VARCHAR(255),
    item_subtotal DECIMAL(10,2) NOT NULL,
    item_status VARCHAR(30) DEFAULT 'Active',
    added_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (checkout_id) REFERENCES checkout(checkout_id)
);

SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE buyer;
TRUNCATE TABLE seller;
TRUNCATE TABLE cart;
TRUNCATE TABLE cart_items;
TRUNCATE TABLE checkout;
TRUNCATE TABLE checkout_items;


SET FOREIGN_KEY_CHECKS = 1;

select* from checkout_items;