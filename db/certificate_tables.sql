-- Add new tables for certificate management
CREATE TABLE certificates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    certificate_number VARCHAR(50) UNIQUE NOT NULL,
    certificate_type ENUM('birth', 'death', 'marriage', 'divorce') NOT NULL,
    issue_date DATETIME NOT NULL,
    expiry_date DATETIME,
    digital_signature TEXT NOT NULL,
    certificate_data JSON NOT NULL,
    status ENUM('active', 'revoked', 'expired') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_cert_number (certificate_number),
    INDEX idx_cert_type (certificate_type),
    INDEX idx_status (status)
);

CREATE TABLE certificate_verification_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    certificate_id INT,
    verification_date DATETIME NOT NULL,
    verification_result BOOLEAN NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    FOREIGN KEY (certificate_id) REFERENCES certificates(id)
);