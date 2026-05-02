-- NephroCore - Migration do modulo de prontuario eletronico.
-- Execute este arquivo no banco nephrocore apos criar patients.sql.

CREATE TABLE IF NOT EXISTS medical_records (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id BIGINT UNSIGNED NOT NULL,
    record_type ENUM('evolucao_medica','evolucao_enfermagem','observacao','prescricao') NOT NULL,
    description TEXT NOT NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX medical_records_patient_id_index (patient_id),
    INDEX medical_records_record_type_index (record_type),
    INDEX medical_records_created_by_index (created_by),
    CONSTRAINT medical_records_patient_id_foreign
        FOREIGN KEY (patient_id) REFERENCES patients(id)
        ON DELETE CASCADE,
    CONSTRAINT medical_records_created_by_foreign
        FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;