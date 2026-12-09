-- GengTindahan Sales Monitor: database (fictional store, BI final project)
-- Fresh install: import this file, then tindahan_products.sql, then tindahan_sales_data.sql
CREATE DATABASE IF NOT EXISTS tindahan_bi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tindahan_bi;

DROP TABLE IF EXISTS sale_items;
DROP TABLE IF EXISTS sales;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS notebook_sales_raw;
DROP TABLE IF EXISTS stock_ins;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS categories;

CREATE TABLE categories (
  category_id   INT AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE suppliers (
  supplier_id   INT AUTO_INCREMENT PRIMARY KEY,
  supplier_name VARCHAR(80) NOT NULL,
  contact_no    VARCHAR(20) NULL
) ENGINE=InnoDB;

CREATE TABLE products (
  product_id    INT AUTO_INCREMENT PRIMARY KEY,
  product_code  VARCHAR(10)  NOT NULL UNIQUE,
  product_name  VARCHAR(80)  NOT NULL,
  category_id   INT          NOT NULL,
  supplier_id   INT          NOT NULL,
  unit          VARCHAR(15)  NOT NULL,
  cost_price    DECIMAL(10,2) NOT NULL CHECK (cost_price >= 0),
  selling_price DECIMAL(10,2) NOT NULL CHECK (selling_price >= 0),
  stock         INT          NOT NULL DEFAULT 0,   -- items on hand; goes down with each sale
  reorder_level INT          NOT NULL DEFAULT 10,  -- restock when stock is at or below this
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  FOREIGN KEY (category_id) REFERENCES categories(category_id),
  FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id)
) ENGINE=InnoDB;

-- Stock received from suppliers (each restock adds to products.stock)
CREATE TABLE stock_ins (
  stock_in_id INT AUTO_INCREMENT PRIMARY KEY,
  product_id  INT          NOT NULL,
  quantity    INT          NOT NULL CHECK (quantity > 0),
  stocked_at  DATETIME     NOT NULL,
  note        VARCHAR(100) NULL,
  FOREIGN KEY (product_id) REFERENCES products(product_id)
) ENGINE=InnoDB;

CREATE TABLE sales (
  sale_id        INT AUTO_INCREMENT PRIMARY KEY,
  sale_datetime  DATETIME    NOT NULL,
  customer_type  VARCHAR(10) NOT NULL,          -- Walk-in, Suki, Reseller
  payment_method VARCHAR(10) NOT NULL,          -- Cash or GCash
  created_at     TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE sale_items (
  sale_item_id INT AUTO_INCREMENT PRIMARY KEY,
  sale_id      INT           NOT NULL,
  product_id   INT           NOT NULL,
  quantity     INT           NOT NULL CHECK (quantity > 0),
  unit_price   DECIMAL(10,2) NOT NULL,       -- price at the time of sale
  discount     DECIMAL(10,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (sale_id)    REFERENCES sales(sale_id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(product_id)
) ENGINE=InnoDB;

-- Records copied from the store's handwritten notebook (Jan-Feb 2026), before the system.
-- Kept as text on purpose; cleaned in Power Query.
CREATE TABLE notebook_sales_raw (
  row_id     INT AUTO_INCREMENT PRIMARY KEY,
  entry_date VARCHAR(30),
  item       VARCHAR(100),
  qty        VARCHAR(20),
  price      VARCHAR(20),
  notes      VARCHAR(100)
) ENGINE=InnoDB;
