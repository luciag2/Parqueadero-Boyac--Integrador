-- ============================================================
-- PARQUEADERO BOYACÁ — Script de configuración BD
-- Ejecutar en phpMyAdmin o MySQL Workbench
-- ============================================================

CREATE DATABASE IF NOT EXISTS parqueadero_boyaca
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_spanish_ci;

USE parqueadero_boyaca;

-- ── Tabla de vehículos ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS vehiculos (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  placa       VARCHAR(10)  NOT NULL UNIQUE,
  tipo        ENUM('CARRO','MOTO','CAMION') NOT NULL,
  propietario VARCHAR(100) NOT NULL,
  telefono    VARCHAR(15)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

-- ── Tabla de registros de entrada/salida ───────────────────
CREATE TABLE IF NOT EXISTS registros (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  vehiculo_id INT NOT NULL,
  entrada     DATETIME NOT NULL DEFAULT NOW(),
  salida      DATETIME,                          -- NULL mientras esté ACTIVO
  tarifa      DECIMAL(10,2) DEFAULT 0.00,
  estado      ENUM('ACTIVO','FINALIZADO') DEFAULT 'ACTIVO',
  FOREIGN KEY (vehiculo_id) REFERENCES vehiculos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

-- ── Índices para mejorar rendimiento ───────────────────────
CREATE INDEX IF NOT EXISTS idx_registros_estado     ON registros(estado);
CREATE INDEX IF NOT EXISTS idx_registros_vehiculo   ON registros(vehiculo_id);
CREATE INDEX IF NOT EXISTS idx_registros_salida     ON registros(salida);
CREATE INDEX IF NOT EXISTS idx_vehiculos_placa      ON vehiculos(placa);

-- ── Datos de prueba ────────────────────────────────────────
INSERT IGNORE INTO vehiculos (placa, tipo, propietario, telefono) VALUES
  ('BOY001', 'CARRO',  'Carlos Pérez',    '3101234567'),
  ('BOY002', 'MOTO',   'María López',     '3209876543'),
  ('BOY003', 'CAMION', 'Pedro Ruiz',      '3157654321'),
  ('BOY004', 'CARRO',  'Ana Rodríguez',   '3001112233'),
  ('BOY005', 'MOTO',   'Luis Gómez',      '3154445566');

-- ── Registros de ejemplo ya finalizados ────────────────────
INSERT IGNORE INTO registros (vehiculo_id, entrada, salida, tarifa, estado) VALUES
  (1, DATE_SUB(NOW(), INTERVAL 3 HOUR),  DATE_SUB(NOW(), INTERVAL 1 HOUR),  6000.00, 'FINALIZADO'),
  (2, DATE_SUB(NOW(), INTERVAL 5 HOUR),  DATE_SUB(NOW(), INTERVAL 2 HOUR),  4500.00, 'FINALIZADO'),
  (3, DATE_SUB(NOW(), INTERVAL 8 HOUR),  DATE_SUB(NOW(), INTERVAL 3 HOUR),  25000.00,'FINALIZADO'),
  (4, DATE_SUB(NOW(), INTERVAL 2 HOUR),  DATE_SUB(NOW(), INTERVAL 30 MINUTE),3000.00,'FINALIZADO');

-- ── Verificación ───────────────────────────────────────────
SELECT 'vehiculos' AS tabla, COUNT(*) AS registros FROM vehiculos
UNION ALL
SELECT 'registros', COUNT(*) FROM registros;
