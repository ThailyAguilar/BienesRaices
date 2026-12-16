CREATE TABLE IF NOT EXISTS renovaciones_renta (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    renta_id INT UNSIGNED NOT NULL,
    numero INT UNSIGNED NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    contrato_texto TEXT NOT NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY renta_numero (renta_id, numero),
    FOREIGN KEY (renta_id) REFERENCES rentas(id)
) ENGINE=InnoDB;
