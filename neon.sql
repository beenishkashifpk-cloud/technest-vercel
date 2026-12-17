-- Run this in Neon > SQL Editor
DROP TABLE IF EXISTS admins;
DROP TABLE IF EXISTS products;

CREATE TABLE admins (
  id SERIAL PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password CHAR(64) NOT NULL
);
-- Hardcoded admin: username = admin , password = admin123
INSERT INTO admins (username, password) VALUES ('admin', encode(sha256('admin123'::bytea), 'hex'));

CREATE TABLE products (
  id SERIAL PRIMARY KEY,
  sku VARCHAR(30) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  category VARCHAR(50) NOT NULL,
  brand VARCHAR(50) NOT NULL,
  price NUMERIC(10,2) NOT NULL,
  stock INT NOT NULL,
  rating NUMERIC(2,1) NOT NULL DEFAULT 0,
  image_url TEXT NOT NULL DEFAULT '',
  description TEXT NOT NULL DEFAULT '',
  status VARCHAR(10) NOT NULL DEFAULT 'Active' CHECK (status IN ('Active','Inactive')),
  created_at TIMESTAMP DEFAULT now()
);

INSERT INTO products (sku,name,category,brand,price,stock,rating,image_url,description,status) VALUES
('TN-AUD-101','AeroSound ANC Pro','Audio','SoundCore',199.99,25,4.8,'https://picsum.photos/seed/aerosound/400/400','Noise-canceling over-ear headphones with 40-hour battery life.','Active'),
('TN-WEA-102','PulseFit Smart Watch','Wearables','TimeFit',89.00,12,4.2,'https://picsum.photos/seed/pulsefit/400/400','Heart rate, sleep tracking and 7-day battery.','Active'),
('TN-PER-103','KeyMaster Mechanical Keyboard','Peripherals','KeyPro',79.50,40,4.7,'https://picsum.photos/seed/keymaster/400/400','RGB backlit keyboard with hot-swappable switches.','Active'),
('TN-AUD-104','BoomBox Portable Speaker','Audio','SoundMax',35.00,0,4.0,'https://picsum.photos/seed/boombox/400/400','Waterproof Bluetooth speaker with deep bass.','Active'),
('TN-POW-105','VoltMax 20000mAh Power Bank','Power','ChargeUp',42.99,60,4.5,'https://picsum.photos/seed/voltmax/400/400','Fast-charging power bank with dual USB-C ports.','Active'),
('TN-ACC-106','FlexStand Laptop Stand','Accessories','DeskPro',29.99,35,4.3,'https://picsum.photos/seed/flexstand/400/400','Adjustable aluminum laptop stand for better posture.','Active'),
('TN-PER-107','GlidePro Wireless Mouse','Peripherals','KeyPro',24.99,50,4.4,'https://picsum.photos/seed/glidepro/400/400','Ergonomic silent-click wireless mouse.','Active'),
('TN-WEA-108','BandLite Fitness Tracker','Wearables','TimeFit',49.00,18,4.1,'https://picsum.photos/seed/bandlite/400/400','Slim fitness band with step and calorie tracking.','Active');
