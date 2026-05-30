-- Create Database if not exists and use it
CREATE DATABASE IF NOT EXISTS crosscoin_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE crosscoin_shop;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    status ENUM('active', 'suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Admins Table
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'operator') DEFAULT 'operator',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Wallets Table
CREATE TABLE IF NOT EXISTS wallets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    balance DECIMAL(10, 2) DEFAULT 0.00,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Wallet Transactions Table (Deposits, manual top-ups, etc.)
CREATE TABLE IF NOT EXISTS wallet_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    wallet_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    type ENUM('deposit', 'purchase', 'refund', 'admin_adjust') NOT NULL,
    reference_code VARCHAR(30) NOT NULL UNIQUE,
    description TEXT,
    status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    receipt_path VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (wallet_id) REFERENCES wallets(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Promotions Table (Currency Packages)
CREATE TABLE IF NOT EXISTS promotions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    ecoins INT NOT NULL,
    bonus_ecoins INT DEFAULT 0,
    price DECIMAL(10, 2) NOT NULL,
    description TEXT,
    is_active TINYINT(1) DEFAULT 1,
    is_featured TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 6. Topup Orders Table (Garena shell / Topup flow)
CREATE TABLE IF NOT EXISTS topup_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    package_id INT NOT NULL,
    amount_ecoins INT NOT NULL,
    bonus_ecoins INT DEFAULT 0,
    price DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'paid', 'processing', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    uid VARCHAR(30) NOT NULL,
    game_nickname VARCHAR(100) DEFAULT NULL,
    reference_code VARCHAR(30) NOT NULL UNIQUE,
    receipt_path VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (package_id) REFERENCES promotions(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 7. Saved Game Accounts Table
CREATE TABLE IF NOT EXISTS game_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    game_uid VARCHAR(30) NOT NULL,
    nickname VARCHAR(100) NOT NULL,
    label VARCHAR(50) DEFAULT 'Main Account',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_uid (user_id, game_uid)
) ENGINE=InnoDB;

-- 8. Announcements Table (News & events & patch notes)
CREATE TABLE IF NOT EXISTS announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    content TEXT NOT NULL,
    type ENUM('news', 'event', 'patch') DEFAULT 'news',
    image_path VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 9. Transaction Logs Table (Audit trail)
CREATE TABLE IF NOT EXISTS transaction_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    admin_id INT DEFAULT NULL,
    action VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 10. Notifications Table
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 11. Seeding Initial Packages (Promotions)
INSERT INTO promotions (name, ecoins, bonus_ecoins, price, description, is_active, is_featured) VALUES
('Recruit Special Bundle', 100, 10, 10.00, 'Perfect starter pack for new soldiers. Quick top-up.', 1, 0),
('Tactical Soldier Package', 500, 60, 50.00, 'Highly popular package for standard cosmetic upgrades and seasonal crates.', 1, 0),
('Elite Commander Chest', 1000, 150, 100.00, 'Most value-for-money. Earn massive bonus eCoins to dominate the server.', 1, 1),
('Vanguard Champion Stock', 5000, 1000, 500.00, 'Ultimate stockpile for competitive clans and legendary weapons.', 1, 1);

-- 12. Seeding Default Administrator Account
-- Password 'Admin123!' hashed using PHP's password_hash() with PASSWORD_DEFAULT:
-- '$2y$10$78cZzvxe1kYh3a.lqD7Mi.P7JxULLtR6OETm/zGxJ5cWxBQ.oMD.e' -> Admin123!
INSERT INTO admins (username, email, password, role) VALUES
('SuperAdmin', 'admin@crosscoin.com', '$2y$10$78cZzvxe1kYh3a.lqD7Mi.P7JxULLtR6OETm/zGxJ5cWxBQ.oMD.e', 'super_admin');

-- 13. Seeding Sample Announcement for Gaming Atmosphere
INSERT INTO announcements (title, content, type, image_path) VALUES
('Crossfire Pro League 2026 Finals Top-up Special!', 'Top up 1000+ eCoins today during the CFPL 2026 Finals and receive an exclusive neon elite badge and an extra 5% bonus coins credited directly to your wallet! Tournament runs from May 18th to May 25th.', 'event', 'assets/images/cfpl_event.jpg'),
('Patch Notes V2.5: Rise of the Titanium Soldiers', 'New weaponry, updated competitive ranked map pool, and full support for direct instant wallet top-ups in CrossCoin Shop. Bug fixes for inventory syncing have also been deployed.', 'patch', 'assets/images/patch_notes.jpg');
