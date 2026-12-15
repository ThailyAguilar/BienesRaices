-- Ejecutar una sola vez en la base existente de BienesRaices.
ALTER TABLE inmuebles ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE clientes ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1, ADD COLUMN identificacion_archivo VARCHAR(255) NULL;
ALTER TABLE rentas ADD COLUMN estado ENUM('vigente','finalizada') NOT NULL DEFAULT 'vigente', ADD COLUMN fecha_fin DATE NULL, ADD COLUMN contrato_texto TEXT NULL;
ALTER TABLE ventas ADD COLUMN contrato_texto TEXT NULL;
