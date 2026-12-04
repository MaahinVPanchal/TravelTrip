CREATE DATABASE IF NOT EXISTS roamwell CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE roamwell;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer','admin') NOT NULL DEFAULT 'customer'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS destinations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    region VARCHAR(100) NOT NULL,
    latitude DECIMAL(8,5) NOT NULL,
    longitude DECIMAL(8,5) NOT NULL,
    image_url VARCHAR(500) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tour_packages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    destination_id INT UNSIGNED NOT NULL,
    title VARCHAR(120) NOT NULL UNIQUE,
    description TEXT NOT NULL,
    trip_type ENUM('Beach','Adventure','Culture','Nature') NOT NULL,
    price INT UNSIGNED NOT NULL,
    days TINYINT UNSIGNED NOT NULL,
    active BOOLEAN NOT NULL DEFAULT TRUE,
    FOREIGN KEY (destination_id) REFERENCES destinations(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS services (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    package_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    UNIQUE (package_id, name),
    FOREIGN KEY (package_id) REFERENCES tour_packages(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bookings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    package_id INT UNSIGNED NOT NULL,
    departure DATE NOT NULL,
    travelers TINYINT UNSIGNED NOT NULL,
    total INT UNSIGNED NOT NULL,
    status ENUM('pending','confirmed','declined') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    request_token CHAR(64) NOT NULL UNIQUE,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (package_id) REFERENCES tour_packages(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS packing_checklists (
    user_id INT UNSIGNED NOT NULL,
    package_id INT UNSIGNED NOT NULL,
    checked_items TEXT NOT NULL,
    PRIMARY KEY (user_id, package_id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (package_id) REFERENCES tour_packages(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS surprise_destinations (
    destination_id INT UNSIGNED PRIMARY KEY,
    FOREIGN KEY (destination_id) REFERENCES destinations(id)
) ENGINE=InnoDB;

INSERT IGNORE INTO destinations (name,region,latitude,longitude,image_url) VALUES
('Manali','Himachal Pradesh',32.23963,77.18872,'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=1200&q=80'),
('Goa','Goa',15.49093,73.82785,'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=1200&q=80'),
('Jaipur','Rajasthan',26.91243,75.78727,'https://images.unsplash.com/photo-1599661046289-e31897846e41?auto=format&fit=crop&w=1200&q=80'),
('Munnar','Kerala',10.08893,77.05952,'https://images.unsplash.com/photo-1470252649378-9c29740c9fa8?auto=format&fit=crop&w=1200&q=80');

INSERT IGNORE INTO tour_packages (destination_id,title,description,trip_type,price,days)
SELECT id,'Himalayan Escape','Spend a few days exploring mountain villages, forest trails, and the views around Solang Valley.','Adventure',14900,5 FROM destinations WHERE name='Manali'
UNION ALL SELECT id,'A Slow Weekend in Goa','Explore coastal villages, try local seafood, and leave a whole afternoon free for the beach.','Beach',10900,4 FROM destinations WHERE name='Goa'
UNION ALL SELECT id,'The Jaipur Heritage Trail','Explore Amber Fort, the old city bazaars, and Jaipur’s traditional crafts with a local guide.','Culture',8900,3 FROM destinations WHERE name='Jaipur'
UNION ALL SELECT id,'Tea Country Retreat','Walk through tea estates and take in the forest and waterfalls of the Western Ghats.','Nature',12900,4 FROM destinations WHERE name='Munnar';

INSERT IGNORE INTO services (package_id,name)
SELECT tour_packages.id, inclusions.name FROM tour_packages
CROSS JOIN (SELECT 'Accommodation' AS name UNION ALL SELECT 'Daily breakfast' UNION ALL SELECT 'Guided sightseeing') AS inclusions
WHERE title IN ('Himalayan Escape','A Slow Weekend in Goa','The Jaipur Heritage Trail','Tea Country Retreat');

INSERT IGNORE INTO surprise_destinations (destination_id)
SELECT id FROM destinations WHERE name IN ('Manali','Goa','Jaipur','Munnar');
