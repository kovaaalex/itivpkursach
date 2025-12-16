-- SQL скрипт для создания таблиц medical_clearances и injuries
-- Выполните этот скрипт в вашей базе данных, если таблицы еще не созданы

-- Таблица медицинских разрешений
CREATE TABLE IF NOT EXISTS medical_clearances (
    clearance_id INT AUTO_INCREMENT PRIMARY KEY,
    player_id INT NOT NULL,
    medic_id INT NOT NULL,
    is_cleared TINYINT(1) NOT NULL DEFAULT 0,
    cleared_date DATETIME NOT NULL,
    expiry_date DATE NULL,
    notes TEXT NULL,
    FOREIGN KEY (player_id) REFERENCES players(player_id) ON DELETE CASCADE,
    FOREIGN KEY (medic_id) REFERENCES persons(person_id) ON DELETE CASCADE,
    INDEX idx_player_id (player_id),
    INDEX idx_medic_id (medic_id),
    INDEX idx_cleared_date (cleared_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Таблица истории травм
CREATE TABLE IF NOT EXISTS injuries (
    injury_id INT AUTO_INCREMENT PRIMARY KEY,
    player_id INT NOT NULL,
    injury_type VARCHAR(255) NOT NULL,
    injury_date DATE NOT NULL,
    recovery_date DATE NULL,
    description TEXT NULL,
    severity ENUM('mild', 'moderate', 'severe') DEFAULT 'moderate',
    FOREIGN KEY (player_id) REFERENCES players(player_id) ON DELETE CASCADE,
    INDEX idx_player_id (player_id),
    INDEX idx_injury_date (injury_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
