CREATE DATABASE IF NOT EXISTS roamwell CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE roamwell;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer','admin') NOT NULL DEFAULT 'customer'
) ENGINE=InnoDB;

ALTER TABLE users MODIFY role ENUM('customer','admin','agent') NOT NULL DEFAULT 'customer';

CREATE TABLE IF NOT EXISTS customer_profiles (
    user_id INT UNSIGNED PRIMARY KEY,
    phone VARCHAR(40) NOT NULL DEFAULT '',
    address VARCHAR(500) NOT NULL DEFAULT '',
    active BOOLEAN NOT NULL DEFAULT TRUE,
    session_version INT UNSIGNED NOT NULL DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS destinations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    region VARCHAR(100) NOT NULL,
    latitude DECIMAL(8,5) NOT NULL,
    longitude DECIMAL(8,5) NOT NULL,
    image_url VARCHAR(500) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts (
    address_hash CHAR(64) PRIMARY KEY,
    attempts TINYINT UNSIGNED NOT NULL,
    expires_at INT UNSIGNED NOT NULL,
    INDEX (expires_at)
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
    status ENUM('pending','confirmed','declined','cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    request_token CHAR(64) NOT NULL UNIQUE,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (package_id) REFERENCES tour_packages(id)
) ENGINE=InnoDB;

ALTER TABLE bookings MODIFY status ENUM('pending','confirmed','declined','cancelled') NOT NULL DEFAULT 'pending';

CREATE TABLE IF NOT EXISTS booking_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    actor_id INT UNSIGNED NULL,
    action ENUM('recorded','requested','updated','confirmed','declined','cancelled') NOT NULL,
    status ENUM('pending','confirmed','declined','cancelled') NOT NULL,
    departure DATE NOT NULL,
    travelers TINYINT UNSIGNED NOT NULL,
    total INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (booking_id, id),
    FOREIGN KEY (booking_id) REFERENCES bookings(id),
    FOREIGN KEY (actor_id) REFERENCES users(id)
) ENGINE=InnoDB;

INSERT INTO booking_events (booking_id, action, status, departure, travelers, total)
SELECT b.id, 'recorded', b.status, b.departure, b.travelers, b.total FROM bookings b
WHERE NOT EXISTS (SELECT 1 FROM booking_events e WHERE e.booking_id = b.id);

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

CREATE TABLE IF NOT EXISTS membership_plans (
    code VARCHAR(20) PRIMARY KEY,
    name VARCHAR(40) NOT NULL,
    fee INT UNSIGNED NOT NULL,
    duration_days SMALLINT UNSIGNED NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO membership_plans VALUES ('standard', 'Standard', 0, NULL), ('pro', 'Pro', 499, 30);

CREATE TABLE IF NOT EXISTS membership_payments (
    reference CHAR(64) PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    plan_code VARCHAR(20) NOT NULL,
    amount INT UNSIGNED NOT NULL,
    status ENUM('succeeded','failed') NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NULL,
    INDEX (user_id, expires_at),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (plan_code) REFERENCES membership_plans(code)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS agent_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    agent_id INT UNSIGNED NULL,
    booking_id INT UNSIGNED NULL,
    topic ENUM('booking','services','surprise') NOT NULL,
    details VARCHAR(2000) NOT NULL,
    response VARCHAR(2000) NOT NULL DEFAULT '',
    status ENUM('open','resolved') NOT NULL DEFAULT 'open',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (agent_id) REFERENCES users(id),
    FOREIGN KEY (booking_id) REFERENCES bookings(id),
    INDEX (booking_id, agent_id, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS braintree_payments (
    reference CHAR(32) PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    transaction_id VARCHAR(64) UNIQUE,
    amount DECIMAL(10,2) NOT NULL,
    currency CHAR(3) NOT NULL,
    status ENUM('processing','succeeded','failed') NOT NULL DEFAULT 'processing',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NULL,
    INDEX (user_id, status, expires_at),
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS surprise_rewards (
    source_booking_id INT UNSIGNED PRIMARY KEY,
    prize_package_id INT UNSIGNED NOT NULL,
    reward_booking_id INT UNSIGNED UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (source_booking_id) REFERENCES bookings(id),
    FOREIGN KEY (prize_package_id) REFERENCES tour_packages(id),
    FOREIGN KEY (reward_booking_id) REFERENCES bookings(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tour_payments (
    reference CHAR(32) PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    transaction_id VARCHAR(64) UNIQUE,
    amount DECIMAL(10,2) NOT NULL,
    currency CHAR(3) NOT NULL,
    status ENUM('processing','succeeded','failed') NOT NULL DEFAULT 'processing',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (booking_id, status, created_at),
    FOREIGN KEY (booking_id) REFERENCES bookings(id)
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

-- Original demo itineraries inspired by India's Ministry of Tourism destination guides.
-- Prices and inclusions are sample data for the local booking workflow.
START TRANSACTION;

INSERT IGNORE INTO destinations (name,region,latitude,longitude,image_url) VALUES
('Udaipur','Rajasthan',24.58545,73.71248,''),
('Jaisalmer','Rajasthan',26.91575,70.90834,''),
('Jodhpur','Rajasthan',26.23895,73.02431,''),
('Rishikesh','Uttarakhand',30.08693,78.26761,''),
('Varanasi','Uttar Pradesh',25.31764,82.97391,''),
('Hampi','Karnataka',15.33500,76.46000,''),
('Mysuru','Karnataka',12.29581,76.63938,''),
('Darjeeling','West Bengal',27.04162,88.26632,''),
('Shillong','Meghalaya',25.57877,91.89325,''),
('Puducherry','Puducherry',11.94159,79.80831,''),
('Amritsar','Punjab',31.63400,74.87226,''),
('Srinagar','Jammu and Kashmir',34.08367,74.79728,'');

INSERT IGNORE INTO tour_packages (destination_id,title,description,trip_type,price,days)
SELECT id,'Udaipur Lakes and Courtyards','Walk the old city lanes and explore the City Palace and Lake Pichola. Leave an evening free for a lakeside stroll.','Culture',9600,3 FROM destinations WHERE name='Udaipur'
UNION ALL SELECT id,'Jaisalmer Fort and Desert Evening','Explore the sandstone lanes of Jaisalmer Fort and end the day near the Thar dunes. Bring an extra layer for the evening.','Adventure',13400,4 FROM destinations WHERE name='Jaisalmer'
UNION ALL SELECT id,'Jodhpur Fort and Blue Lanes','Visit Mehrangarh Fort and explore the old city markets on foot. Wear shoes with good grip for the sloping lanes.','Culture',9200,3 FROM destinations WHERE name='Jodhpur'
UNION ALL SELECT id,'Rishikesh River and Forest Walks','Spend time by the Ganges, visit the old ashram grounds, and explore nearby trails. Pack shoes suited to uneven surfaces.','Adventure',9900,3 FROM destinations WHERE name='Rishikesh'
UNION ALL SELECT id,'Varanasi Ghats and Old City','Explore the riverfront ghats and old-city lanes, with time to visit Sarnath. Start early for a quieter walk.','Culture',10900,3 FROM destinations WHERE name='Varanasi'
UNION ALL SELECT id,'Hampi Ruins and Riverside','Explore temple complexes and the rocky landscape around the Tungabhadra. Carry water and sun protection for exposed stretches.','Culture',11900,4 FROM destinations WHERE name='Hampi'
UNION ALL SELECT id,'Mysuru Palace and Markets','Spend a weekend around Mysuru Palace, Devaraja Market, and garden walks. Leave time to explore the market at your own pace.','Culture',8400,3 FROM destinations WHERE name='Mysuru'
UNION ALL SELECT id,'Darjeeling Tea Hills','Visit tea-growing hills and lookout points around Darjeeling. Pack a warm layer for early mornings.','Nature',14900,4 FROM destinations WHERE name='Darjeeling'
UNION ALL SELECT id,'Shillong Hills and Waterfalls','Explore parks, waterfalls, and the viewpoints near Shillong. Pack a rain layer for outdoor stops.','Nature',15900,5 FROM destinations WHERE name='Shillong'
UNION ALL SELECT id,'Puducherry Promenade and Coast','Walk the old quarter and make time for the seafront and a beach afternoon. Choose early morning for longer coastal walks.','Beach',8900,3 FROM destinations WHERE name='Puducherry'
UNION ALL SELECT id,'Amritsar Heritage Weekend','Visit the Golden Temple area and explore the city markets. Carry a head covering for the temple visit.','Culture',7900,2 FROM destinations WHERE name='Amritsar'
UNION ALL SELECT id,'Srinagar Lake and Garden Escape','Explore the lakeside and Mughal gardens, with an optional day outside the city. Leave room for weather-related changes.','Nature',16900,4 FROM destinations WHERE name='Srinagar';

INSERT IGNORE INTO services (package_id,name)
SELECT p.id, included.name FROM tour_packages p
CROSS JOIN (SELECT 'Accommodation' AS name UNION ALL SELECT 'Daily breakfast' UNION ALL SELECT 'Guided sightseeing') AS included
WHERE p.title IN ('Udaipur Lakes and Courtyards','Jaisalmer Fort and Desert Evening','Jodhpur Fort and Blue Lanes',
    'Rishikesh River and Forest Walks','Varanasi Ghats and Old City','Hampi Ruins and Riverside',
    'Mysuru Palace and Markets','Darjeeling Tea Hills','Shillong Hills and Waterfalls',
    'Puducherry Promenade and Coast','Amritsar Heritage Weekend','Srinagar Lake and Garden Escape');


-- Fill in destination photos on fresh installs and existing demo databases.
UPDATE destinations d
JOIN (
    SELECT 'Udaipur' AS destination_name,
        'https://thumb.wikimedia.org/wikipedia/commons/thumb/c/c2/City_Palace_by_lake_Pichola%2C_Udaipur.jpg/960px-City_Palace_by_lake_Pichola%2C_Udaipur.jpg' AS image_url
    UNION ALL SELECT 'Jaisalmer',
        'https://thumb.wikimedia.org/wikipedia/commons/thumb/4/47/Jaisalmer_forteresse.jpg/960px-Jaisalmer_forteresse.jpg'
    UNION ALL SELECT 'Jodhpur',
        'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/f4/The_Mehrangarh_fort.jpg/960px-The_Mehrangarh_fort.jpg'
    UNION ALL SELECT 'Rishikesh',
        'https://thumb.wikimedia.org/wikipedia/commons/thumb/0/02/Rishikesh_Ghat_and_Ram_Jhulla.jpg/960px-Rishikesh_Ghat_and_Ram_Jhulla.jpg'
    UNION ALL SELECT 'Varanasi',
        'https://thumb.wikimedia.org/wikipedia/commons/thumb/e/ee/View_of_the_ghats_at_Varanasi.jpg/960px-View_of_the_ghats_at_Varanasi.jpg'
    UNION ALL SELECT 'Hampi',
        'https://upload.wikimedia.org/wikipedia/commons/a/a2/Stone_Chariot_at_Vittala_Temple_Complex%2C_Hampi.jpg'
    UNION ALL SELECT 'Mysuru',
        'https://thumb.wikimedia.org/wikipedia/commons/thumb/5/5a/Mysore_Palace_-_Front_view.jpg/960px-Mysore_Palace_-_Front_view.jpg'
    UNION ALL SELECT 'Darjeeling',
        'https://thumb.wikimedia.org/wikipedia/commons/thumb/b/b8/The_tea_garden_of_Darjeeling.jpg/960px-The_tea_garden_of_Darjeeling.jpg'
    UNION ALL SELECT 'Shillong',
        'https://thumb.wikimedia.org/wikipedia/commons/thumb/3/3d/Ward%27s_Lake%2C_Shillong.jpg/960px-Ward%27s_Lake%2C_Shillong.jpg'
    UNION ALL SELECT 'Puducherry',
        'https://upload.wikimedia.org/wikipedia/commons/6/61/Rock_Beach_in_Puducherry.jpg'
    UNION ALL SELECT 'Amritsar',
        'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/13/The_Golden_Temple_in_Amritsar.jpg/960px-The_Golden_Temple_in_Amritsar.jpg'
    UNION ALL SELECT 'Srinagar',
        'https://thumb.wikimedia.org/wikipedia/commons/thumb/d/de/SrinagarLake1.jpg/960px-SrinagarLake1.jpg'
) photos ON photos.destination_name = d.name
SET d.image_url = photos.image_url
WHERE d.image_url = '';

COMMIT;
