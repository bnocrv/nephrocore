-- NephroCore - Migration do modulo de estoque.
-- Execute este arquivo no banco nephrocore pelo phpMyAdmin ou terminal.

CREATE TABLE IF NOT EXISTS stock_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    category ENUM('medicamento','material','insumo','equipamento','outro') NOT NULL,
    unit VARCHAR(30) NOT NULL,
    minimum_quantity DECIMAL(10,2) NOT NULL DEFAULT 0,
    current_quantity DECIMAL(10,2) NOT NULL DEFAULT 0,
    batch_number VARCHAR(80) NULL,
    expiration_date DATE NULL,
    supplier VARCHAR(150) NULL,
    status ENUM('ativo','inativo') NOT NULL DEFAULT 'ativo',
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX stock_items_name_index (name),
    INDEX stock_items_category_index (category),
    INDEX stock_items_status_index (status),
    INDEX stock_items_expiration_date_index (expiration_date),
    CONSTRAINT stock_items_created_by_foreign
        FOREIGN KEY (created_by) REFERENCES users(id)
        ON DELETE SET NULL,
    CONSTRAINT stock_items_updated_by_foreign
        FOREIGN KEY (updated_by) REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_movements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stock_item_id BIGINT UNSIGNED NOT NULL,
    movement_type ENUM('entrada','saida','ajuste') NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    reason VARCHAR(180) NOT NULL,
    reference_type VARCHAR(80) NULL,
    reference_id BIGINT UNSIGNED NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX stock_movements_stock_item_id_index (stock_item_id),
    INDEX stock_movements_movement_type_index (movement_type),
    CONSTRAINT stock_movements_stock_item_id_foreign
        FOREIGN KEY (stock_item_id) REFERENCES stock_items(id)
        ON DELETE CASCADE,
    CONSTRAINT stock_movements_created_by_foreign
        FOREIGN KEY (created_by) REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;