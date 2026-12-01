-- Parking places and parking reservations (event reservations use separate tables).
USE parkshare;

CREATE TABLE IF NOT EXISTS parking_places (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    owner_id        INT NOT NULL,
    title           VARCHAR(100) NOT NULL,
    description     TEXT NOT NULL,
    address         VARCHAR(255) NOT NULL,
    city            VARCHAR(100) NOT NULL,
    hourly_rate     DECIMAL(8,3) NOT NULL,
    status          ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_parking_places_status_city (status, city),
    INDEX idx_parking_places_owner (owner_id),
    CONSTRAINT fk_parking_places_owner
        FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS parking_reservations (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    place_id        INT NOT NULL,
    user_id         INT NOT NULL,
    starts_at       DATETIME NOT NULL,
    ends_at         DATETIME NOT NULL,
    total_price     DECIMAL(10,3) NOT NULL,
    status          ENUM('confirmed', 'cancelled') NOT NULL DEFAULT 'confirmed',
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_parking_reservations_place_time (place_id, status, starts_at, ends_at),
    INDEX idx_parking_reservations_user_time (user_id, starts_at),
    CONSTRAINT fk_parking_reservations_place
        FOREIGN KEY (place_id) REFERENCES parking_places (id) ON DELETE CASCADE,
    CONSTRAINT fk_parking_reservations_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
