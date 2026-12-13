CREATE TABLE IF NOT EXISTS purchase_orders (
    po_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    supplier_id INT NOT NULL,
    order_date DATE NOT NULL,
    expected_date DATE NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    remarks TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (po_id),
    KEY idx_purchase_orders_supplier (supplier_id),
    KEY idx_purchase_orders_date (order_date),
    CONSTRAINT fk_purchase_orders_supplier
        FOREIGN KEY (supplier_id) REFERENCES supplier (supplier_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS purchase_order_items (
    item_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    po_id INT UNSIGNED NOT NULL,
    ingredient_name VARCHAR(120) NOT NULL,
    quantity DECIMAL(12, 3) NOT NULL,
    unit VARCHAR(20) NOT NULL,
    unit_price DECIMAL(12, 2) NOT NULL,
    PRIMARY KEY (item_id),
    KEY idx_purchase_order_items_po (po_id),
    CONSTRAINT fk_purchase_order_items_order
        FOREIGN KEY (po_id) REFERENCES purchase_orders (po_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
