-- NephroCore - Migration do modulo financeiro.
-- Execute este arquivo no banco nephrocore pelo phpMyAdmin ou terminal.

CREATE TABLE IF NOT EXISTS health_insurances (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    registration_code VARCHAR(80) NULL,
    contact_phone VARCHAR(30) NULL,
    contact_email VARCHAR(160) NULL,
    status ENUM('ativo','inativo') NOT NULL DEFAULT 'ativo',
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX health_insurances_name_index (name),
    INDEX health_insurances_status_index (status),
    CONSTRAINT health_insurances_created_by_foreign
        FOREIGN KEY (created_by) REFERENCES users(id)
        ON DELETE SET NULL,
    CONSTRAINT health_insurances_updated_by_foreign
        FOREIGN KEY (updated_by) REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS patient_health_insurances (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id BIGINT UNSIGNED NOT NULL,
    health_insurance_id BIGINT UNSIGNED NOT NULL,
    card_number VARCHAR(100) NULL,
    valid_until DATE NULL,
    status ENUM('ativo','inativo') NOT NULL DEFAULT 'ativo',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX phi_patient_id_index (patient_id),
    INDEX phi_health_insurance_id_index (health_insurance_id),
    CONSTRAINT phi_patient_id_foreign
        FOREIGN KEY (patient_id) REFERENCES patients(id)
        ON DELETE CASCADE,
    CONSTRAINT phi_health_insurance_id_foreign
        FOREIGN KEY (health_insurance_id) REFERENCES health_insurances(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS financial_accounts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type ENUM('pagar','receber') NOT NULL,
    description VARCHAR(180) NOT NULL,
    category VARCHAR(100) NULL,
    amount DECIMAL(10,2) NOT NULL,
    due_date DATE NOT NULL,
    payment_date DATE NULL,
    status ENUM('aberto','pago','cancelado','vencido') NOT NULL DEFAULT 'aberto',
    patient_id BIGINT UNSIGNED NULL,
    health_insurance_id BIGINT UNSIGNED NULL,
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX financial_accounts_type_index (type),
    INDEX financial_accounts_status_index (status),
    INDEX financial_accounts_due_date_index (due_date),
    CONSTRAINT financial_accounts_patient_id_foreign
        FOREIGN KEY (patient_id) REFERENCES patients(id)
        ON DELETE SET NULL,
    CONSTRAINT financial_accounts_health_insurance_id_foreign
        FOREIGN KEY (health_insurance_id) REFERENCES health_insurances(id)
        ON DELETE SET NULL,
    CONSTRAINT financial_accounts_created_by_foreign
        FOREIGN KEY (created_by) REFERENCES users(id)
        ON DELETE SET NULL,
    CONSTRAINT financial_accounts_updated_by_foreign
        FOREIGN KEY (updated_by) REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;