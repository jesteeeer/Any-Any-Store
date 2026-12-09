-- Run ONCE on your current database (phpMyAdmin > tindahan_bi > Import).
-- Adds stock tracking. Keeps your products and sales.
--   products.stock : items on hand (goes down with each sale, up with each restock)
--   stock_ins      : history of stock received
USE tindahan_bi;
ALTER TABLE products ADD COLUMN stock INT NOT NULL DEFAULT 0 AFTER selling_price;

CREATE TABLE IF NOT EXISTS stock_ins (
  stock_in_id INT AUTO_INCREMENT PRIMARY KEY,
  product_id  INT          NOT NULL,
  quantity    INT          NOT NULL CHECK (quantity > 0),
  stocked_at  DATETIME     NOT NULL,
  note        VARCHAR(100) NULL,
  FOREIGN KEY (product_id) REFERENCES products(product_id)
) ENGINE=InnoDB;

-- Opening stock for the original 43 products (products you added yourself start at 0)
UPDATE products SET stock = CASE product_code
    WHEN 'BEV001' THEN 30
    WHEN 'BEV002' THEN 72
    WHEN 'BEV003' THEN 24
    WHEN 'BEV004' THEN 72
    WHEN 'BEV005' THEN 150
    WHEN 'BEV006' THEN 90
    WHEN 'BEV007' THEN 72
    WHEN 'SNK001' THEN 36
    WHEN 'SNK002' THEN 60
    WHEN 'SNK003' THEN 36
    WHEN 'SNK004' THEN 90
    WHEN 'SNK005' THEN 90
    WHEN 'SNK006' THEN 18
    WHEN 'NDL001' THEN 120
    WHEN 'NDL002' THEN 90
    WHEN 'NDL003' THEN 120
    WHEN 'NDL004' THEN 90
    WHEN 'NDL005' THEN 10
    WHEN 'CAN001' THEN 72
    WHEN 'CAN002' THEN 8
    WHEN 'CAN003' THEN 36
    WHEN 'CAN004' THEN 36
    WHEN 'CAN005' THEN 36
    WHEN 'RIC001' THEN 75
    WHEN 'RIC002' THEN 45
    WHEN 'RIC003' THEN 45
    WHEN 'CON001' THEN 36
    WHEN 'CON002' THEN 36
    WHEN 'CON003' THEN 36
    WHEN 'CON004' THEN 24
    WHEN 'CON005' THEN 30
    WHEN 'CON006' THEN 150
    WHEN 'PER001' THEN 180
    WHEN 'PER002' THEN 36
    WHEN 'PER003' THEN 24
    WHEN 'HOU001' THEN 120
    WHEN 'HOU002' THEN 120
    WHEN 'HOU003' THEN 30
    WHEN 'HOU004' THEN 60
    WHEN 'BRD001' THEN 30
    WHEN 'BRD002' THEN 4
    WHEN 'ICE001' THEN 0
    WHEN 'ICE002' THEN 90
    ELSE 0 END;
INSERT INTO stock_ins (product_id, quantity, stocked_at, note)
SELECT product_id, stock, '2026-12-01 07:00:00', 'Opening stock' FROM products WHERE stock > 0;
