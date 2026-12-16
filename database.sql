-- ============================================================
--  X-Mas Tech Store  -  database.sql
--  Import this file in phpMyAdmin (Import tab). It creates the
--  database 'tech_store', all tables and sample data.
--  Admin login:    admin@Xi-Mas.test    / admin123
--  Customer login: customer@Xi-Mas.test / customer123
-- ============================================================
CREATE DATABASE IF NOT EXISTS tech_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tech_store;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS order_items, orders, product_variants, products, categories, contact_messages, newsletter_subscribers, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(255) DEFAULT NULL,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  description TEXT,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,          -- base price (iPhones: price of the cheapest storage)
  stock INT NOT NULL DEFAULT 0,                    -- not used when has_storage = 1 (stock lives in product_variants)
  image_url VARCHAR(500) DEFAULT NULL,             -- paste any image link here
  product_type VARCHAR(30) NOT NULL DEFAULT 'accessory',
  specs TEXT,                                      -- one spec per line, format  Label: value
  has_storage TINYINT(1) NOT NULL DEFAULT 0,       -- 1 = iPhone with storage options
  discount_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
  rating DECIMAL(2,1) NOT NULL DEFAULT 4.5,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  is_best_seller TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE product_variants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  storage VARCHAR(10) NOT NULL,                    -- 128GB, 256GB, 512GB, 1TB, 2TB
  price DECIMAL(10,2) NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  sort_order TINYINT NOT NULL DEFAULT 0,
  UNIQUE KEY uniq_product_storage (product_id, storage),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED DEFAULT NULL,
  customer_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  address TEXT NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  status ENUM('Pending','Processing','Shipped','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED DEFAULT NULL,
  variant_id INT UNSIGNED DEFAULT NULL,
  product_name VARCHAR(150) NOT NULL,
  storage VARCHAR(10) DEFAULT NULL,
  price DECIMAL(10,2) NOT NULL,
  quantity INT NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  subject VARCHAR(200) NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE newsletter_subscribers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- sample data ----------

INSERT INTO users (id,name,email,password,role) VALUES
(1,'Store Admin','admin@X-Mas.test','$2y$10$6BWkRt5aWb/CZreu31EGQ.Upo9VEWROc8ATYLUZ2SF1mslbbj6uh.','admin'),
(2,'Demo Customer','customer@X-Mas.test','$2y$10$kY2dcFumZBr9amTX3qAx7O4ZIGifBmd2YKuA3BqWSraoYlMqp2vMu','customer');

INSERT INTO categories (id,name,slug,description,sort_order) VALUES
(1,'iOS Products','ios','iPhone, iPad, Apple Watch and AirPods',1),
(2,'Android Products','android','Android phones, tablets, watches and audio',2),
(3,'Windows Products','windows','Windows laptops, keyboards and mice',3),
(4,'Mac Products','mac','MacBook, iMac and Mac accessories',4);

INSERT INTO products (id,category_id,name,description,price,stock,image_url,product_type,specs,has_storage,discount_percent,rating,is_featured,is_best_seller) VALUES
(1,1,'iPhone 16 Pro Max','The biggest Pro display ever, a titanium design and the powerful A18 Pro chip. Built for pro-level photos, video and all-day battery life.',1199,0,'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?auto=format&fit=crop&w=800&q=80','phone','Display: 6.9-inch Super Retina XDR
Chip: A18 Pro
Camera: 48MP Fusion + 48MP Ultra Wide + 12MP 5x Telephoto
Battery: Up to 33 hours video playback
Connectivity: 5G, Wi-Fi 7, USB-C',1,0,4.9,1,1),
(2,1,'iPhone 16 Pro','Compact titanium Pro with a 6.3-inch display, Camera Control and Apple Intelligence.',999,0,'https://images.unsplash.com/photo-1510557880182-3d4d3cba35a5?auto=format&fit=crop&w=800&q=80','phone','Display: 6.3-inch Super Retina XDR
Chip: A18 Pro
Camera: 48MP Fusion + 48MP Ultra Wide + 12MP 5x Telephoto
Battery: Up to 27 hours video playback
Connectivity: 5G, Wi-Fi 7, USB-C',1,0,4.8,1,0),
(3,1,'iPhone 16','A18 chip, a new Camera Control button and all-day battery in vibrant colors.',799,0,'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?auto=format&fit=crop&w=800&q=80','phone','Display: 6.1-inch Super Retina XDR
Chip: A18
Camera: 48MP Fusion + 12MP Ultra Wide
Battery: Up to 22 hours video playback
Connectivity: 5G, Wi-Fi 7, USB-C',1,0,4.7,1,1),
(4,1,'iPhone 15','Dynamic Island, a 48MP main camera and USB-C. Great value at its new price.',699,0,'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?auto=format&fit=crop&w=800&q=80','phone','Display: 6.1-inch Super Retina XDR
Chip: A16 Bionic
Camera: 48MP Main + 12MP Ultra Wide
Battery: Up to 20 hours video playback
Connectivity: 5G, Wi-Fi 6, USB-C',1,10,4.6,0,0),
(5,1,'iPad Air 11-inch (M2)','Light, fast and colorful. The M2 chip makes iPad Air ready for creative work and everyday tasks.',599,18,'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?auto=format&fit=crop&w=800&q=80','tablet','Display: 11-inch Liquid Retina
Chip: Apple M2
Storage: 128GB
Camera: 12MP Wide
Connectivity: Wi-Fi 6E, USB-C',0,0,4.7,0,0),
(6,1,'AirPods Pro (2nd generation)','Active Noise Cancellation, Adaptive Audio and a USB-C charging case.',249,40,'https://images.unsplash.com/photo-1572569511254-d8f925fe2cbb?auto=format&fit=crop&w=800&q=80','headphones','Noise control: Active Noise Cancellation, Transparency
Chip: Apple H2
Battery: Up to 6 hours (30 with case)
Charging: USB-C, MagSafe
Resistance: IP54',0,8,4.8,1,1),
(7,1,'Apple Watch Series 10','The thinnest Apple Watch yet with the largest display and fast charging.',399,22,'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=800&q=80','smartwatch','Display: Always-On Retina LTPO3
Chip: S10 SiP
Sensors: ECG, blood oxygen, temperature
Battery: Up to 18 hours
Resistance: Water resistant 50m',0,0,4.7,0,0),
(8,2,'Samsung Galaxy S24 Ultra','Titanium frame, built-in S Pen and a 200MP camera with Galaxy AI features.',1199,14,'https://images.unsplash.com/photo-1598327105666-5b89351aff97?auto=format&fit=crop&w=800&q=80','phone','Display: 6.8-inch Dynamic AMOLED 2X, 120Hz
Chip: Snapdragon 8 Gen 3
Camera: 200MP + 50MP + 12MP + 10MP
Battery: 5000mAh, 45W charging
Storage: 256GB',0,10,4.8,1,1),
(9,2,'Google Pixel 9 Pro','Google''s smartest phone with Gemini AI, a pro-level camera and 7 years of updates.',999,11,'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?auto=format&fit=crop&w=800&q=80','phone','Display: 6.3-inch LTPO OLED, 120Hz
Chip: Google Tensor G4
Camera: 50MP + 48MP + 48MP
Battery: 4700mAh
Storage: 128GB',0,0,4.6,1,0),
(10,2,'OnePlus 12','Flagship speed with Hasselblad camera tuning and 100W SUPERVOOC charging.',799,20,'https://images.unsplash.com/photo-1598327105666-5b89351aff97?auto=format&fit=crop&w=800&q=80','phone','Display: 6.82-inch LTPO AMOLED, 120Hz
Chip: Snapdragon 8 Gen 3
Camera: 50MP + 48MP + 64MP
Battery: 5400mAh, 100W charging
Storage: 256GB',0,5,4.5,0,0),
(11,2,'Samsung Galaxy Tab S9','A premium AMOLED tablet with S Pen included, water resistance and a powerful chip.',749,9,'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?auto=format&fit=crop&w=800&q=80','tablet','Display: 11-inch Dynamic AMOLED 2X, 120Hz
Chip: Snapdragon 8 Gen 2
Storage: 128GB
Battery: 8400mAh
Resistance: IP68',0,0,4.5,0,0),
(12,2,'Sony WH-1000XM5','Industry-leading noise cancelling headphones with 30-hour battery and crystal-clear calls.',399,30,'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=800&q=80','headphones','Noise control: Industry-leading ANC
Battery: Up to 30 hours
Connectivity: Bluetooth 5.2, multipoint
Charging: USB-C, 3 min = 3 hours
Weight: 250g',0,15,4.9,1,1),
(13,2,'Samsung Galaxy Watch 7','Advanced health tracking, sleep coaching and a bright sapphire crystal display.',299,17,'https://images.unsplash.com/photo-1546868871-7041f2a55e12?auto=format&fit=crop&w=800&q=80','smartwatch','Display: 1.5-inch Super AMOLED
Chip: Exynos W1000
Sensors: BioActive, ECG, body composition
Battery: Up to 40 hours
Resistance: 5ATM + IP68',0,0,4.4,0,0),
(14,3,'Dell XPS 15','A stunning InfinityEdge OLED display in a compact aluminum body for creators.',1599,8,'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?auto=format&fit=crop&w=800&q=80','laptop','Display: 15.6-inch 3.5K OLED touch
Processor: Intel Core Ultra 7
Memory: 32GB DDR5
Storage: 1TB NVMe SSD
Graphics: NVIDIA RTX 4050',0,0,4.6,1,0),
(15,3,'Lenovo ThinkPad X1 Carbon','The legendary business ultrabook: ultra-light, durable and with a best-in-class keyboard.',1649,12,'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?auto=format&fit=crop&w=800&q=80','laptop','Display: 14-inch 2.8K OLED
Processor: Intel Core Ultra 7
Memory: 32GB LPDDR5x
Storage: 1TB SSD
Weight: 1.09 kg',0,0,4.7,0,1),
(16,3,'ASUS ROG Zephyrus G14','Powerful gaming in a portable 14-inch frame with a fast 120Hz OLED display.',1599,6,'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?auto=format&fit=crop&w=800&q=80','laptop','Display: 14-inch 3K OLED, 120Hz
Processor: AMD Ryzen 9 8945HS
Memory: 32GB
Storage: 1TB SSD
Graphics: NVIDIA RTX 4070',0,5,4.7,1,0),
(17,3,'HP Spectre x360 14','A 2-in-1 convertible with a gorgeous OLED touchscreen and a gem-cut design.',1399,10,'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?auto=format&fit=crop&w=800&q=80','laptop','Display: 14-inch 2.8K OLED touch
Processor: Intel Core Ultra 7
Memory: 16GB
Storage: 1TB SSD
Battery: Up to 17 hours',0,0,4.5,0,0),
(18,3,'Logitech MX Keys S','A smart, backlit wireless keyboard with perfect-stroke keys for faster, quieter typing.',109,35,'https://images.unsplash.com/photo-1587829741301-dc798b83add3?auto=format&fit=crop&w=800&q=80','keyboard','Connectivity: Bluetooth / Logi Bolt
Backlight: Smart illumination
Battery: Up to 10 days (5 months no backlight)
Charging: USB-C
Compatible: Windows, macOS, Linux',0,0,4.7,0,0),
(19,3,'Logitech MX Master 3S','The ergonomic performance mouse with an 8K DPI sensor and silent clicks.',99,28,'https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?auto=format&fit=crop&w=800&q=80','mouse','Sensor: 8000 DPI Darkfield
Buttons: 7, MagSpeed scroll wheel
Battery: Up to 70 days
Charging: USB-C
Connectivity: Bluetooth / Logi Bolt',0,10,4.8,0,1),
(20,4,'MacBook Air 13-inch (M3)','Strikingly thin and fast, with up to 18 hours of battery life and no fan.',1099,16,'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?auto=format&fit=crop&w=800&q=80','laptop','Display: 13.6-inch Liquid Retina
Chip: Apple M3
Memory: 8GB unified
Storage: 256GB SSD
Battery: Up to 18 hours',0,0,4.8,1,1),
(21,4,'MacBook Pro 14-inch (M3 Pro)','Pro performance with a stunning Liquid Retina XDR display and all-day battery.',1999,9,'https://images.unsplash.com/photo-1525547719571-a2d4ac8945e2?auto=format&fit=crop&w=800&q=80','laptop','Display: 14.2-inch Liquid Retina XDR
Chip: Apple M3 Pro
Memory: 18GB unified
Storage: 512GB SSD
Battery: Up to 18 hours',0,0,4.9,1,0),
(22,4,'MacBook Pro 16-inch (M3 Max)','The most powerful MacBook Pro for demanding creative and engineering workflows.',3499,4,'https://images.unsplash.com/photo-1525547719571-a2d4ac8945e2?auto=format&fit=crop&w=800&q=80','laptop','Display: 16.2-inch Liquid Retina XDR
Chip: Apple M3 Max
Memory: 36GB unified
Storage: 1TB SSD
Battery: Up to 22 hours',0,5,4.9,0,0),
(23,4,'iMac 24-inch (M3)','A 4.5K Retina all-in-one in seven colors with studio-quality camera and speakers.',1299,7,'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?auto=format&fit=crop&w=800&q=80','laptop','Display: 24-inch 4.5K Retina
Chip: Apple M3
Memory: 8GB unified
Storage: 256GB SSD
Ports: 2x Thunderbolt/USB 4',0,0,4.6,0,0),
(24,4,'Apple Magic Keyboard','Wireless, rechargeable and comfortable, with a low-profile design that pairs with Mac.',99,25,'https://images.unsplash.com/photo-1587829741301-dc798b83add3?auto=format&fit=crop&w=800&q=80','keyboard','Connectivity: Bluetooth
Battery: About a month per charge
Charging: Lightning to USB-C
Layout: Full-size with Touch ID option
Compatible: Mac, iPad, iPhone',0,0,4.5,0,0),
(25,4,'Apple Magic Mouse','A multi-touch surface and rechargeable battery in a sleek design.',79,31,'https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?auto=format&fit=crop&w=800&q=80','mouse','Connectivity: Bluetooth
Battery: About a month per charge
Charging: USB-C
Surface: Multi-Touch
Compatible: Mac',0,0,4.2,0,0);

INSERT INTO product_variants (product_id,storage,price,stock,sort_order) VALUES
(1,'128GB',1199,4,1),
(1,'256GB',1299,10,2),
(1,'512GB',1499,8,3),
(1,'1TB',1699,3,4),
(1,'2TB',1999,0,5),
(2,'128GB',999,6,1),
(2,'256GB',1099,12,2),
(2,'512GB',1299,7,3),
(2,'1TB',1499,2,4),
(2,'2TB',1799,1,5),
(3,'128GB',799,15,1),
(3,'256GB',899,20,2),
(3,'512GB',1099,10,3),
(3,'1TB',1299,4,4),
(3,'2TB',1599,2,5),
(4,'128GB',699,9,1),
(4,'256GB',799,14,2),
(4,'512GB',999,6,3),
(4,'1TB',1199,0,4),
(4,'2TB',1499,0,5);
