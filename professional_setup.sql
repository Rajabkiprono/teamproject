-- Use your existing database
USE casmss;

-- Add missing columns for better functionality
ALTER TABLE `users` 
ADD COLUMN `last_login` DATETIME NULL AFTER `updated_at`,
ADD COLUMN `login_count` INT DEFAULT 0 AFTER `last_login`,
ADD COLUMN `email_verified` BOOLEAN DEFAULT FALSE AFTER `login_count`,
ADD COLUMN `verification_token` VARCHAR(100) NULL AFTER `email_verified`,
ADD COLUMN `reset_token` VARCHAR(100) NULL AFTER `verification_token`,
ADD COLUMN `reset_expires` DATETIME NULL AFTER `reset_token`;

-- Add service categories table
CREATE TABLE IF NOT EXISTS `service_categories` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `name` VARCHAR(50) NOT NULL,
    `description` TEXT,
    `icon` VARCHAR(50),
    `sort_order` INT DEFAULT 0,
    `is_active` BOOLEAN DEFAULT TRUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add reviews/ratings table
CREATE TABLE IF NOT EXISTS `service_reviews` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `booking_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `rating` INT CHECK (rating >= 1 AND rating <= 5),
    `comment` TEXT,
    `mechanic_response` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add payments table
CREATE TABLE IF NOT EXISTS `payments` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `invoice_id` INT NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `payment_method` ENUM('cash', 'card', 'mpesa', 'bank_transfer') NOT NULL,
    `transaction_code` VARCHAR(100),
    `status` ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    `payment_date` DATETIME,
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`invoice_id`) REFERENCES `invoices`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add notifications settings table
CREATE TABLE IF NOT EXISTS `notification_settings` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `email_notifications` BOOLEAN DEFAULT TRUE,
    `sms_notifications` BOOLEAN DEFAULT FALSE,
    `push_notifications` BOOLEAN DEFAULT TRUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `unique_user_settings` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add system settings table
CREATE TABLE IF NOT EXISTS `system_settings` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `setting_key` VARCHAR(100) UNIQUE NOT NULL,
    `setting_value` TEXT,
    `description` TEXT,
    `updated_by` INT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default system settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`) VALUES
('company_name', 'CASMS', 'Company/System Name'),
('company_email', 'info@casms.com', 'Company Email'),
('company_phone', '+254 700 000000', 'Company Phone'),
('company_address', 'Nairobi, Kenya', 'Company Address'),
('tax_rate', '16', 'VAT/Tax Rate (%)'),
('currency', 'KES', 'Currency Code'),
('booking_buffer', '30', 'Minutes between bookings'),
('max_advance_booking', '30', 'Max days in advance for booking'),
('maintenance_interval', '180', 'Days between service reminders'),
('smtp_host', '', 'SMTP Host'),
('smtp_port', '587', 'SMTP Port'),
('smtp_user', '', 'SMTP Username'),
('smtp_pass', '', 'SMTP Password'),
('mpesa_consumer_key', '', 'M-Pesa Consumer Key'),
('mpesa_consumer_secret', '', 'M-Pesa Consumer Secret'),
('mpesa_passkey', '', 'M-Pesa Passkey'),
('mpesa_shortcode', '', 'M-Pesa Shortcode');

-- Add activity log enhancements
ALTER TABLE `activity_logs` 
ADD COLUMN `browser` VARCHAR(255) AFTER `user_agent`,
ADD COLUMN `platform` VARCHAR(100) AFTER `browser`,
ADD COLUMN `duration` FLOAT AFTER `platform`;

-- Create indexes for better performance
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_bookings_user ON bookings(user_id);
CREATE INDEX idx_bookings_date ON bookings(appointment_date);
CREATE INDEX idx_bookings_status ON bookings(status);
CREATE INDEX idx_vehicles_user ON vehicles(user_id);
CREATE INDEX idx_vehicles_plate ON vehicles(license_plate);
CREATE INDEX idx_invoices_user ON invoices(user_id);
CREATE INDEX idx_invoices_status ON invoices(status);
CREATE INDEX idx_transactions_date ON transactions(transaction_date);