-- Base de datos para Sistema de Inventario y Mantenimiento
CREATE DATABASE IF NOT EXISTS inventario_mantenimiento;
USE inventario_mantenimiento;

-- Tabla de usuarios
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de equipos
CREATE TABLE equipos (
    id VARCHAR(20) PRIMARY KEY,
    tipo_equipo ENUM('tablet', 'laptop', 'cpu', 'impresora', 'monitor') NOT NULL,
    modelo VARCHAR(100) NOT NULL,
    marca VARCHAR(100) NOT NULL,
    qr_code VARCHAR(255) NOT NULL UNIQUE,
    foto VARCHAR(255),
    estado ENUM('activo', 'mantenimiento', 'dado_de_baja') DEFAULT 'activo',
    ubicacion VARCHAR(100),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabla de accesorios
CREATE TABLE accesorios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipo_id VARCHAR(20),
    tipo_accesorio ENUM('mouse', 'teclado', 'usb', 'adaptador', 'cable_ethernet', 'otro') NOT NULL,
    marca VARCHAR(100),
    modelo VARCHAR(100),
    descripcion TEXT,
    numero_serie VARCHAR(100),
    estado ENUM('asignado', 'disponible', 'dañado') DEFAULT 'asignado',
    fecha_asignacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (equipo_id) REFERENCES equipos(id) ON DELETE SET NULL
);

-- Tabla de mantenimientos
CREATE TABLE mantenimientos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipo_id VARCHAR(20) NOT NULL,
    tipo_mantenimiento ENUM('preventivo', 'correctivo', 'predictivo') NOT NULL,
    descripcion TEXT NOT NULL,
    tecnico_responsable VARCHAR(100) NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE,
    estado ENUM('programado', 'en_proceso', 'completado', 'cancelado') DEFAULT 'programado',
    observaciones TEXT,
    carta_conformidad VARCHAR(255),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (equipo_id) REFERENCES equipos(id) ON DELETE CASCADE
);

-- Tabla de historial de equipos
CREATE TABLE historial_equipos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipo_id VARCHAR(20) NOT NULL,
    accion VARCHAR(50) NOT NULL,
    descripcion TEXT,
    usuario_id INT,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (equipo_id) REFERENCES equipos(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- Insertar usuario administrador por defecto (password: password)
INSERT INTO usuarios (username, password, nombre, email)
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrador', 'admin@sistema.com');

-- Índices para mejorar rendimiento
CREATE INDEX idx_equipos_tipo ON equipos(tipo_equipo);
CREATE INDEX idx_equipos_marca ON equipos(marca);
CREATE INDEX idx_mantenimientos_fecha ON mantenimientos(fecha_inicio);
CREATE INDEX idx_mantenimientos_estado ON mantenimientos(estado);