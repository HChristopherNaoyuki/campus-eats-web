/*
FILE NAME: db_main.sql
DATE MODIFIED: 2026-12-26

PURPOSE: Centralised MySQL/MariaDB schema and
supporting statements for Campus Eats. Defines
all tables, indexes, constraints, and seed
helpers required by the application. Contains
pure SQL only.

CHANGES: Duplicate indexes removed and the
MariaDB-only ADD INDEX IF NOT EXISTS syntax
replaced with a portable form (CE-15). The
cascade on financial records is restricted so
deleting a user does not erase orders and
payments (CE-15).

ISSUES: Target engine must be confirmed.
This script is written to run on MariaDB 10.11
and Oracle MySQL 8.0. The CREATE DATABASE line
is commented out because the engine choice
affects the statement that follows. Uncomment
the matching block for the chosen engine.
*/

-- MariaDB 10.11:
-- CREATE DATABASE IF NOT EXISTS campus_eats
--   CHARACTER SET utf8mb4
--   COLLATE utf8mb4_unicode_ci;

-- Oracle MySQL 8.0:
-- CREATE DATABASE IF NOT EXISTS campus_eats
--   CHARACTER SET utf8mb4
--   COLLATE utf8mb4_0900_ai_ci;

USE campus_eats;

SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS users
(
    user_id       INT AUTO_INCREMENT PRIMARY KEY,
    unique_id     VARCHAR(16) NOT NULL UNIQUE,
    full_name     VARCHAR(100) NOT NULL,
    username      VARCHAR(50) NOT NULL UNIQUE,
    email         VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    account_type  ENUM('admin', 'vendor', 'student',
                       'standard') NOT NULL,
    is_active     TINYINT(1) DEFAULT 1,
    is_verified   TINYINT(1) DEFAULT 0,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                  ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_account_type (account_type),
    INDEX idx_is_active (is_active),
    INDEX idx_is_verified (is_verified),
    INDEX idx_role_active (account_type, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vendors
(
    vendor_id       INT AUTO_INCREMENT PRIMARY KEY,
    vendor_user_id  INT NOT NULL UNIQUE,
    vendor_name     VARCHAR(100) NOT NULL,
    business_name   VARCHAR(100) NULL,
    description     TEXT NULL,
    operating_hours VARCHAR(100) NULL,
    contact_phone   VARCHAR(20) NULL,
    contact_email   VARCHAR(100) NULL,
    address         TEXT NULL,
    is_open         TINYINT(1) DEFAULT 1,
    is_approved     TINYINT(1) DEFAULT 0,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_vendors_user
        FOREIGN KEY (vendor_user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE,
    INDEX idx_is_open (is_open),
    INDEX idx_is_approved (is_approved),
    INDEX idx_vendor_name (vendor_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS menu_items
(
    item_id            INT AUTO_INCREMENT PRIMARY KEY,
    vendor_id          INT NOT NULL,
    item_name          VARCHAR(100) NOT NULL,
    description        TEXT NULL,
    price              DECIMAL(10,2) NOT NULL,
    quantity_available INT NOT NULL DEFAULT 0,
    category           VARCHAR(50) NULL,
    is_available       TINYINT(1) DEFAULT 1,
    created_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                       ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_menu_items_vendor
        FOREIGN KEY (vendor_id)
        REFERENCES vendors(vendor_id)
        ON DELETE CASCADE,
    CONSTRAINT chk_menu_items_price
        CHECK (price >= 0),
    CONSTRAINT chk_menu_items_quantity
        CHECK (quantity_available >= 0),
    INDEX idx_menu_vendor_id (vendor_id),
    INDEX idx_category (category),
    INDEX idx_price (price),
    INDEX idx_vendor_available
        (vendor_id, is_available)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders
(
    order_id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id             INT NOT NULL,
    vendor_id           INT NOT NULL,
    order_number        VARCHAR(50) UNIQUE NOT NULL,
    transaction_id      VARCHAR(50) UNIQUE NULL,
    total_amount        DECIMAL(10,2) NOT NULL,
    subtotal            DECIMAL(10,2) DEFAULT 0.00,
    service_fee         DECIMAL(10,2) DEFAULT 0.00,
    student_discount    DECIMAL(10,2) DEFAULT 0.00,
    tax                 DECIMAL(10,2) DEFAULT 0.00,
    rounding_adjustment DECIMAL(10,2) DEFAULT 0.00,
    order_status        ENUM('pending', 'accepted',
                             'preparing', 'ready',
                             'completed', 'cancelled')
                        DEFAULT 'pending',
    pickup_time         VARCHAR(50) NULL,
    special_requests    TEXT NULL,
    order_placed_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                        ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_orders_vendor
        FOREIGN KEY (vendor_id)
        REFERENCES vendors(vendor_id)
        ON DELETE RESTRICT,
    CONSTRAINT chk_orders_total
        CHECK (total_amount >= 0),
    INDEX idx_order_status (order_status),
    INDEX idx_order_placed_at (order_placed_at),
    INDEX idx_pickup_time (pickup_time),
    INDEX idx_user_vendor (user_id, vendor_id),
    INDEX idx_vendor_status (vendor_id, order_status),
    INDEX idx_transaction_id (transaction_id),
    INDEX idx_total_amount (total_amount),
    INDEX idx_user_vendor_status
        (user_id, vendor_id, order_status),
    INDEX idx_status_created
        (order_status, order_placed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items
(
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id      INT NOT NULL,
    item_id       INT NOT NULL,
    quantity      INT NOT NULL DEFAULT 1,
    unit_price    DECIMAL(10,2) NOT NULL,
    subtotal      DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_order_items_order
        FOREIGN KEY (order_id)
        REFERENCES orders(order_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_order_items_menu_item
        FOREIGN KEY (item_id)
        REFERENCES menu_items(item_id),
    CONSTRAINT chk_order_items_quantity
        CHECK (quantity > 0),
    CONSTRAINT chk_order_items_unit_price
        CHECK (unit_price >= 0),
    CONSTRAINT chk_order_items_subtotal
        CHECK (subtotal >= 0),
    INDEX idx_order_id (order_id),
    INDEX idx_item_id (item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments
(
    payment_id            INT AUTO_INCREMENT PRIMARY KEY,
    order_id              INT NOT NULL UNIQUE,
    payment_method        VARCHAR(50) NOT NULL,
    payment_status        ENUM('pending', 'completed',
                               'failed', 'refunded')
                          DEFAULT 'pending',
    transaction_reference VARCHAR(100) NOT NULL UNIQUE,
    amount                DECIMAL(10,2) NOT NULL,
    payment_date          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_order
        FOREIGN KEY (order_id)
        REFERENCES orders(order_id)
        ON DELETE CASCADE,
    CONSTRAINT chk_payments_amount
        CHECK (amount >= 0),
    INDEX idx_payment_status (payment_status),
    INDEX idx_payment_date (payment_date),
    INDEX idx_payment_method (payment_method),
    INDEX idx_order_status
        (order_id, payment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS complaints_compliments
(
    entry_id    INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    entry_type  ENUM('complaint', 'compliment') NOT NULL,
    subject     VARCHAR(200) NOT NULL,
    message     TEXT NOT NULL,
    is_resolved TINYINT(1) DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_feedback_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE,
    INDEX idx_feedback_user_id (user_id),
    INDEX idx_entry_type (entry_type),
    INDEX idx_is_resolved (is_resolved),
    INDEX idx_feedback_created_at (created_at),
    INDEX idx_type_resolved
        (entry_type, is_resolved, created_at),
    INDEX idx_user_resolved
        (user_id, is_resolved)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts
(
    attempt_id   INT AUTO_INCREMENT PRIMARY KEY,
    ip_address   VARCHAR(45) NOT NULL,
    username     VARCHAR(100) NOT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip_time (ip_address, attempted_at),
    INDEX idx_attempted_at (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_reset_attempts
(
    attempt_id   INT AUTO_INCREMENT PRIMARY KEY,
    ip_address   VARCHAR(45) NOT NULL,
    email        VARCHAR(100) NOT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip_email_time
        (ip_address, email, attempted_at),
    INDEX idx_reset_attempted_at (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_sessions
(
    session_id    VARCHAR(128) NOT NULL PRIMARY KEY,
    user_id       INT NOT NULL,
    ip_address    VARCHAR(45) NOT NULL,
    user_agent    TEXT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                  ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_user_sessions_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE,
    INDEX idx_sessions_user_id (user_id),
    INDEX idx_last_activity (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS firebase_sync_state
(
    sync_id      INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    node         VARCHAR(64) NOT NULL,
    record_key   VARCHAR(64) NOT NULL,
    payload_hash VARCHAR(64) NOT NULL,
    synced_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                 ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_node_record
        (user_id, node, record_key),
    INDEX idx_sync_synced_at (synced_at),
    CONSTRAINT fk_sync_state_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

/*
The ADD INDEX IF NOT EXISTS statements that
previously appeared here are MariaDB-only and
failing on Oracle MySQL. The performance
indexes they created are now declared inline in
the CREATE TABLE statements above, so the
ALTER statements are no longer required.
*/