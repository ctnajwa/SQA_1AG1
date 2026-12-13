-- Select the existing SweetBites database before importing this file.
CREATE TABLE IF NOT EXISTS ingredient_wastage (
  wastage_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ingredient_id INT UNSIGNED NULL,
  ingredient_name VARCHAR(100) NOT NULL,
  quantity_disposed DECIMAL(10,2) NOT NULL,
  unit VARCHAR(10) NOT NULL,
  expiry_date DATE NOT NULL,
  disposal_date DATE NOT NULL,
  reason VARCHAR(100) NOT NULL DEFAULT 'Expired',
  remarks VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (wastage_id),
  CONSTRAINT fk_wastage_ingredient FOREIGN KEY (ingredient_id)
    REFERENCES ingredients (ingredient_id) ON DELETE SET NULL
) ENGINE=InnoDB;
