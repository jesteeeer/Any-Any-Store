-- Run ONCE on an existing tindahan_bi database (phpMyAdmin > tindahan_bi > SQL tab)
-- Adds a readable receipt number to every sale: GT-YYYYMMDD-NNN
USE tindahan_bi;
ALTER TABLE sales ADD COLUMN receipt_no VARCHAR(20) NULL AFTER sale_id;
UPDATE sales s
JOIN (SELECT sale_id,
             ROW_NUMBER() OVER (PARTITION BY DATE(sale_datetime) ORDER BY sale_datetime, sale_id) AS rn
      FROM sales) x ON x.sale_id = s.sale_id
SET s.receipt_no = CONCAT('GT-', DATE_FORMAT(s.sale_datetime, '%Y%m%d'), '-', LPAD(x.rn, 3, '0'));
ALTER TABLE sales MODIFY receipt_no VARCHAR(20) NOT NULL, ADD UNIQUE KEY uq_receipt_no (receipt_no);
