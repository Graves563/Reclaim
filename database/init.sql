-- =====================================================================
-- ReClaim: Lost & Found System. Database setup.
-- Runs automatically the FIRST time the MySQL container starts
-- (mounted into /docker-entrypoint-initdb.d/ by docker-compose.yml).
-- =====================================================================

CREATE TABLE IF NOT EXISTS users (
    user_id     INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,                 -- bcrypt hash (password_hash)
    phone       VARCHAR(30)  DEFAULT NULL,
    role        ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- A reported lost OR found item
CREATE TABLE IF NOT EXISTS items (
    item_id        INT AUTO_INCREMENT PRIMARY KEY,
    user_id        INT NOT NULL,                       -- who reported it
    type           ENUM('lost','found') NOT NULL,
    title          VARCHAR(120) NOT NULL,
    category       VARCHAR(50)  NOT NULL,
    description    TEXT NOT NULL,
    location       VARCHAR(120) NOT NULL,
    date_occurred  DATE NOT NULL,                      -- date lost / date found
    image          VARCHAR(255) DEFAULT NULL,          -- file name inside /uploads
    status         ENUM('open','resolved','archived') NOT NULL DEFAULT 'open',
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_items_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_items_browse (status, type, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- A response to an item:
--   on a FOUND item -> "This is mine" (ownership claim)
--   on a LOST item  -> "I found it"
CREATE TABLE IF NOT EXISTS claims (
    claim_id    INT AUTO_INCREMENT PRIMARY KEY,
    item_id     INT NOT NULL,
    user_id     INT NOT NULL,                          -- who sent the claim
    message     TEXT NOT NULL,                         -- proof / details
    contact     VARCHAR(120) NOT NULL,
    status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_claims_item FOREIGN KEY (item_id) REFERENCES items(item_id) ON DELETE CASCADE,
    CONSTRAINT fk_claims_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS password_resets (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    token_hash  CHAR(64) NOT NULL,                     -- SHA-256 of the emailed token
    expires_at  DATETIME NOT NULL,
    used        TINYINT(1) NOT NULL DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_reset_token (token_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS contact_messages (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL,
    subject     VARCHAR(150) DEFAULT NULL,
    message     TEXT NOT NULL,
    is_read     TINYINT(1) NOT NULL DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Demo accounts
--   admin@reclaim.local / admin123     (Administrator)
--   juan@reclaim.local  / password123  (Student)
--   maria@reclaim.local / password123  (Student)
-- ---------------------------------------------------------------------
INSERT INTO users (user_id, username, full_name, email, password, phone, role) VALUES
(1, 'admin', 'ReClaim Admin', 'admin@reclaim.local', '$2y$10$cqgrAe0kKQO.p5gFLj1qvuoWOZ3bDDQAJa4cav7c55.4gAAwHZyHC', '0917-000-0000', 'admin'),
(2, 'juan',  'Juan Dela Cruz', 'juan@reclaim.local',  '$2y$10$vcjwm5xehT.9O0VRLIrSseSrKkXkZklX5qhemB0FGpxCz4F4.YTx6', '0918-111-2222', 'user'),
(3, 'maria', 'Maria Santos',   'maria@reclaim.local', '$2y$10$vcjwm5xehT.9O0VRLIrSseSrKkXkZklX5qhemB0FGpxCz4F4.YTx6', '0919-333-4444', 'user');

-- Sample reports (dates relative to today so the demo always looks recent)
INSERT INTO items (item_id, user_id, type, title, category, description, location, date_occurred, status, created_at) VALUES
(1, 2, 'lost',  'Black Samsung phone',          'Electronics',          'Samsung Galaxy A15 in a clear case with a sticker of a cat at the back. Lock screen is a beach photo.', 'Library 2nd Floor',  DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'open', NOW() - INTERVAL 1 DAY),
(2, 3, 'found', 'Blue umbrella',                'Umbrellas',            'Foldable navy blue umbrella with a white handle. Left beside the canteen sink.',                        'Canteen',            DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'open', NOW() - INTERVAL 2 DAY),
(3, 3, 'found', 'Student ID - BSIT',            'IDs & Documents',      'School ID with a red lanyard. Name starts with "R". Surrendered to the guard house.',                  'Main Gate',          DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'open', NOW() - INTERVAL 3 DAY),
(4, 2, 'found', 'Scientific calculator',        'Books & School Supplies', 'Casio fx-991ES Plus with initials written in marker on the cover.',                                 'IT Building Rm 203', DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'open', NOW() - INTERVAL 4 DAY),
(5, 3, 'lost',  'Brown leather wallet',         'Wallets & Bags',       'Small brown bi-fold wallet. Contains a valid ID and some receipts. Reward offered!',                    'Gymnasium',          DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'open', NOW() - INTERVAL 5 DAY),
(6, 2, 'lost',  'Motorcycle key with keychain', 'Keys',                 'Honda key with a small green dinosaur rubber keychain.',                                              'Parking Area',       DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'open', NOW() - INTERVAL 6 DAY),
(7, 3, 'found', 'Gray hoodie',                  'Clothing',             'Plain gray pullover hoodie, size M. Found on a bench.',                                                'Covered Court',      DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'resolved', NOW() - INTERVAL 8 DAY),
(8, 2, 'found', 'Wireless earbuds case',        'Electronics',          'White earbuds charging case (no earbuds inside).',                                                     'CBA Building Lobby', DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'open', NOW() - INTERVAL 2 DAY);

INSERT INTO claims (item_id, user_id, message, contact, status, created_at) VALUES
(4, 3, 'I think this is mine. My initials "MS" are written in black marker on the cover and there is a crack on the solar panel.', '0919-333-4444', 'pending',  NOW() - INTERVAL 1 DAY),
(7, 2, 'That is my hoodie, I left it after PE class. There is a small ink stain on the left sleeve.',                                '0918-111-2222', 'approved', NOW() - INTERVAL 7 DAY),
(1, 3, 'I saw a phone like this surrendered at the library counter yesterday afternoon.',                                         'maria@reclaim.local', 'pending',  NOW() - INTERVAL 10 HOUR);

INSERT INTO contact_messages (name, email, subject, message) VALUES
('Pedro Reyes', 'pedro@example.com', 'Surrendering an item', 'Hello, I found a bag near the chapel. Can I bring it to the admin office?');
