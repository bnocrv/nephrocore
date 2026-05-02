-- NephroCore - Migration do modulo de pacientes.
-- Execute este arquivo no banco nephrocore pelo phpMyAdmin ou terminal.

CREATE TABLE IF NOT EXISTS patients (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    cpf VARCHAR(14) UNIQUE NULL,
    cns VARCHAR(20) UNIQUE NULL,
    birth_date DATE NOT NULL,
    gender ENUM('masculino','feminino','outro') NOT NULL,
    phone VARCHAR(20) NULL,
    email VARCHAR(160) NULL,
    mother_name VARCHAR(150) NULL,
    emergency_contact_name VARCHAR(150) NULL,
    emergency_contact_phone VARCHAR(20) NULL,
    zip_code VARCHAR(10) NULL,
    address VARCHAR(180) NULL,
    number VARCHAR(20) NULL,
    complement VARCHAR(100) NULL,
    neighborhood VARCHAR(100) NULL,
    city VARCHAR(100) NULL,
    state CHAR(2) NULL,
    status ENUM('ativo','inativo','obito','transferido') NOT NULL DEFAULT 'ativo',
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX patients_full_name_index (full_name),
    INDEX patients_status_index (status),
    INDEX patients_created_by_index (created_by),
    INDEX patients_updated_by_index (updated_by),
    CONSTRAINT patients_created_by_foreign
        FOREIGN KEY (created_by) REFERENCES users(id)
        ON DELETE SET NULL,
    CONSTRAINT patients_updated_by_foreign
        FOREIGN KEY (updated_by) REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;