CREATE TABLE IF NOT EXISTS solicitudes_cita (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    inmueble_id INT UNSIGNED NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    telefono VARCHAR(30) NOT NULL,
    correo VARCHAR(190) NOT NULL,
    fecha_hora DATETIME NOT NULL,
    mensaje TEXT NULL,
    estado ENUM('pendiente','confirmada','cancelada') NOT NULL DEFAULT 'pendiente',
    cita_id INT UNSIGNED NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (inmueble_id) REFERENCES inmuebles(id),
    FOREIGN KEY (cita_id) REFERENCES citas(id) ON DELETE SET NULL,
    INDEX (estado, fecha_hora)
) ENGINE=InnoDB;
