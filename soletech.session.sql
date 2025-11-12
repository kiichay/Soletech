UPDATE checkout SET status = 'pending' WHERE checkout_id = 2;

ALTER TABLE stock_in_out
ADD COLUMN sale_price DECIMAL(10,2) DEFAULT NULL;

ALTER TABLE `seller`
MODIFY COLUMN `seller_contactnumber` VARCHAR(50) COLLATE utf8mb4_general_ci NOT NULL;


ALTER TABLE `buyer`
MODIFY COLUMN `buyer_contactnumber` VARCHAR(50) COLLATE utf8mb4_general_ci NOT NULL;

SELECT * FROM checkout;