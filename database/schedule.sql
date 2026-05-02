-- NephroCore - Migration do modulo Agenda Inteligente.
CREATE TABLE IF NOT EXISTS schedules (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id BIGINT UNSIGNED NOT NULL,
    session_date DATE NOT NULL,
    shift ENUM('manha','tarde','noite') NOT NULL,
    chair_number VARCHAR(30) NOT NULL,
    machine_number VARCHAR(30) NULL,
    status ENUM('agendado','confirmado','cancelado','realizado') NOT NULL DEFAULT 'agendado',
    notes TEXT NULL,
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX schedules_patient_id_index (patient_id),
    INDEX schedules_date_shift_index (session_date, shift),
    INDEX schedules_status_index (status),
    CONSTRAINT schedules_patient_id_foreign
        FOREIGN KEY (patient_id) REFERENCES patients(id)
        ON DELETE CASCADE,
    CONSTRAINT schedules_created_by_foreign
        FOREIGN KEY (created_by) REFERENCES users(id)
        ON DELETE SET NULL,
    CONSTRAINT schedules_updated_by_foreign
        FOREIGN KEY (updated_by) REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;