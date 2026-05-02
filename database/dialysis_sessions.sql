-- NephroCore - Migration do modulo de sessoes de dialise.
-- Execute este arquivo no banco nephrocore apos criar patients.sql.

CREATE TABLE IF NOT EXISTS dialysis_sessions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id BIGINT UNSIGNED NOT NULL,
    session_date DATE NOT NULL,
    shift ENUM('manha','tarde','noite') NOT NULL,
    status ENUM('agendada','em_andamento','concluida','cancelada') NOT NULL DEFAULT 'agendada',
    machine_number VARCHAR(30) NULL,
    chair_number VARCHAR(30) NULL,
    start_time TIME NULL,
    end_time TIME NULL,
    pre_weight DECIMAL(5,2) NULL,
    post_weight DECIMAL(5,2) NULL,
    dry_weight DECIMAL(5,2) NULL,
    systolic_pressure_start INT NULL,
    diastolic_pressure_start INT NULL,
    systolic_pressure_end INT NULL,
    diastolic_pressure_end INT NULL,
    heart_rate_start INT NULL,
    heart_rate_end INT NULL,
    temperature_start DECIMAL(4,1) NULL,
    temperature_end DECIMAL(4,1) NULL,
    ultrafiltration_goal DECIMAL(5,2) NULL,
    ultrafiltration_achieved DECIMAL(5,2) NULL,
    heparin_dose VARCHAR(80) NULL,
    dialyzer VARCHAR(100) NULL,
    access_type ENUM('fistula','cateter','enxerto','outro') NULL,
    access_location VARCHAR(100) NULL,
    complications TEXT NULL,
    nursing_notes TEXT NULL,
    medical_notes TEXT NULL,
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX dialysis_sessions_patient_id_index (patient_id),
    INDEX dialysis_sessions_date_index (session_date),
    INDEX dialysis_sessions_shift_index (shift),
    INDEX dialysis_sessions_status_index (status),
    CONSTRAINT dialysis_sessions_patient_id_foreign
        FOREIGN KEY (patient_id) REFERENCES patients(id)
        ON DELETE CASCADE,
    CONSTRAINT dialysis_sessions_created_by_foreign
        FOREIGN KEY (created_by) REFERENCES users(id)
        ON DELETE SET NULL,
    CONSTRAINT dialysis_sessions_updated_by_foreign
        FOREIGN KEY (updated_by) REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;