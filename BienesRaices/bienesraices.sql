CREATE DATABASE IF NOT EXISTS bienesraices CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bienesraices;
CREATE TABLE IF NOT EXISTS usuarios (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(160) NOT NULL, correo VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, rol ENUM('admin','asistente','agente') NOT NULL DEFAULT 'agente', activo TINYINT(1) NOT NULL DEFAULT 1, creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS agentes (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, usuario_id INT UNSIGNED NULL UNIQUE, nombre VARCHAR(160) NOT NULL, telefono VARCHAR(30), correo VARCHAR(190), activo TINYINT(1) NOT NULL DEFAULT 1, FOREIGN KEY(usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS clientes (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(100) NOT NULL, apellidos VARCHAR(120) NOT NULL, edad TINYINT UNSIGNED NULL, sexo VARCHAR(30), identificacion VARCHAR(60), identificacion_archivo VARCHAR(255) NULL, activo TINYINT(1) NOT NULL DEFAULT 1, profesion VARCHAR(120), empleo VARCHAR(150), telefono VARCHAR(30), correo VARCHAR(190), creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS inmuebles (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, titulo VARCHAR(180) NOT NULL, tipo ENUM('casa','departamento','local','oficina','edificio','terreno','otro') NOT NULL DEFAULT 'casa', modalidad ENUM('venta','renta') NOT NULL, descripcion TEXT, direccion VARCHAR(255) NOT NULL, ciudad VARCHAR(100), precio DECIMAL(12,2) NOT NULL, estado ENUM('disponible','apartado','vendido','rentado') NOT NULL DEFAULT 'disponible', activo TINYINT(1) NOT NULL DEFAULT 1, agente_id INT UNSIGNED NULL, creado_por INT UNSIGNED NULL, creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP, actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY(agente_id) REFERENCES agentes(id) ON DELETE SET NULL, FOREIGN KEY(creado_por) REFERENCES usuarios(id) ON DELETE SET NULL, INDEX(modalidad,estado), INDEX(tipo)) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS fotos_inmuebles (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, inmueble_id INT UNSIGNED NOT NULL, ruta VARCHAR(255) NOT NULL, texto_alt VARCHAR(180), portada TINYINT(1) NOT NULL DEFAULT 0, FOREIGN KEY(inmueble_id) REFERENCES inmuebles(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS citas (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, inmueble_id INT UNSIGNED NULL, cliente_id INT UNSIGNED NULL, agente_id INT UNSIGNED NULL, fecha_hora DATETIME NOT NULL, estado ENUM('pendiente','confirmada','realizada','cancelada') NOT NULL DEFAULT 'pendiente', notas TEXT, FOREIGN KEY(inmueble_id) REFERENCES inmuebles(id) ON DELETE SET NULL, FOREIGN KEY(cliente_id) REFERENCES clientes(id) ON DELETE SET NULL, FOREIGN KEY(agente_id) REFERENCES agentes(id) ON DELETE SET NULL) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS rentas (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, inmueble_id INT UNSIGNED NOT NULL, cliente_id INT UNSIGNED NOT NULL, fecha_inicio DATE NOT NULL, meses SMALLINT UNSIGNED NOT NULL DEFAULT 12, renta_mensual DECIMAL(12,2) NOT NULL, deposito DECIMAL(12,2) NOT NULL DEFAULT 10000.00, notas TEXT, estado ENUM('vigente','finalizada') NOT NULL DEFAULT 'vigente', fecha_fin DATE NULL, contrato_texto TEXT NULL, creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(inmueble_id) REFERENCES inmuebles(id), FOREIGN KEY(cliente_id) REFERENCES clientes(id)) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS documentos_renta (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, renta_id INT UNSIGNED NOT NULL, tipo ENUM('nomina','aval_bancario','contrato_laboral','contrato_renta','otro') NOT NULL, ruta_privada VARCHAR(255) NOT NULL, nombre_original VARCHAR(255) NOT NULL, subido_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(renta_id) REFERENCES rentas(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS ventas (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, inmueble_id INT UNSIGNED NOT NULL, cliente_id INT UNSIGNED NOT NULL, precio_final DECIMAL(12,2) NOT NULL, fecha_compra DATE NOT NULL, referencia_pago VARCHAR(255), ruta_comprobante VARCHAR(255), ruta_contrato VARCHAR(255), notas TEXT, contrato_texto TEXT NULL, creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(inmueble_id) REFERENCES inmuebles(id), FOREIGN KEY(cliente_id) REFERENCES clientes(id)) ENGINE=InnoDB;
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
