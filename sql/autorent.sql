-- ============================================
-- AutoRent - Sistema de Alquiler de Carros
-- Base de datos: autorent
-- ============================================

CREATE DATABASE IF NOT EXISTS autorent
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE autorent;

-- ----------------------------
-- Tabla: usuarios
-- ----------------------------
CREATE TABLE usuarios (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  nombre        VARCHAR(100) NOT NULL,
  correo        VARCHAR(100) NOT NULL UNIQUE,
  contrasena    VARCHAR(255) NOT NULL,
  rol           ENUM('admin','cliente') DEFAULT 'cliente',
  fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ----------------------------
-- Tabla: vehiculos
-- ----------------------------
CREATE TABLE vehiculos (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  placa       VARCHAR(10) NOT NULL UNIQUE,
  marca       VARCHAR(50) NOT NULL,
  modelo      VARCHAR(50) NOT NULL,
  anio        INT NOT NULL,
  color       VARCHAR(30),
  tipo        ENUM('Sedan','SUV','Pickup','Deportivo','Van') DEFAULT 'Sedan',
  precio_dia  DECIMAL(10,2) NOT NULL,
  disponible  TINYINT(1) DEFAULT 1
);

-- ----------------------------
-- Tabla: reservas
-- ----------------------------
CREATE TABLE reservas (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id   INT NOT NULL,
  vehiculo_id  INT NOT NULL,
  fecha_inicio DATE NOT NULL,
  fecha_fin    DATE NOT NULL,
  estado       ENUM('activa','finalizada','cancelada') DEFAULT 'activa',
  fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_fechas CHECK (fecha_fin > fecha_inicio),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (vehiculo_id) REFERENCES vehiculos(id) ON DELETE CASCADE
);

-- ----------------------------
-- Tabla: pagos
-- ----------------------------
CREATE TABLE pagos (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  reserva_id   INT NOT NULL,
  monto        DECIMAL(10,2) NOT NULL,
  metodo_pago  ENUM('tarjeta','efectivo','transferencia') NOT NULL,
  fecha_pago   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (reserva_id) REFERENCES reservas(id) ON DELETE CASCADE
);

-- ----------------------------
-- Datos de prueba
-- ----------------------------

-- Usuarios (contraseña: 123456)
INSERT INTO usuarios (nombre, correo, contrasena, rol) VALUES
  ('Admin',   'admin@autorent.com',  SHA2('123456', 256), 'admin'),
  ('Juan',    'juan@gmail.com',      SHA2('123456', 256), 'cliente'),
  ('Maria',   'maria@gmail.com',     SHA2('123456', 256), 'cliente');

-- Vehículos
INSERT INTO vehiculos (placa, marca, modelo, anio, color, tipo, precio_dia) VALUES
  ('ABC001', 'Toyota',  'Corolla',  2022, 'Blanco',  'Sedan',     150000),
  ('ABC002', 'Mazda',   'CX-5',     2023, 'Rojo',    'SUV',       200000),
  ('ABC003', 'BMW',     'X6',       2024, 'Negro',   'SUV',       350000),
  ('ABC004', 'Chevrolet','Spark',   2022, 'Azul',    'Sedan',      90000),
  ('ABC005', 'Ford',    'Ranger',   2023, 'Gris',    'Pickup',    220000);

-- Reserva de ejemplo
INSERT INTO reservas (usuario_id, vehiculo_id, fecha_inicio, fecha_fin, estado) VALUES
  (2, 1, '2026-06-01', '2026-06-05', 'finalizada'),
  (3, 2, '2026-06-10', '2026-06-15', 'activa');

-- Pagos de ejemplo
INSERT INTO pagos (reserva_id, monto, metodo_pago) VALUES
  (1, 600000,  'tarjeta'),
  (2, 1000000, 'transferencia');
