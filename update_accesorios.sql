-- Actualización de la tabla accesorios para vincular con equipos
-- Ejecutar estos comandos en orden:

-- 1. Agregar columna equipo_id
ALTER TABLE accesorios
ADD COLUMN equipo_id VARCHAR(20) NULL AFTER id;

-- 2. Agregar columna numero_serie
ALTER TABLE accesorios
ADD COLUMN numero_serie VARCHAR(100) NULL AFTER descripcion;

-- 3. Agregar columna fecha_asignacion
ALTER TABLE accesorios
ADD COLUMN fecha_asignacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER estado;

-- 4. Modificar columna estado para nuevos valores
ALTER TABLE accesorios
MODIFY COLUMN estado ENUM('asignado', 'disponible', 'dañado') DEFAULT 'asignado';

-- 5. Eliminar columna cantidad (ya no es necesaria)
ALTER TABLE accesorios
DROP COLUMN cantidad;

-- 6. Agregar foreign key constraint
ALTER TABLE accesorios
ADD CONSTRAINT fk_accesorios_equipo
FOREIGN KEY (equipo_id) REFERENCES equipos(id) ON DELETE SET NULL;

-- 7. Actualizar datos existentes (opcional - cambiar estados)
UPDATE accesorios SET estado = 'disponible' WHERE estado = 'en_uso';
UPDATE accesorios SET estado = 'dañado' WHERE estado = 'dañado';
UPDATE accesorios SET estado = 'disponible' WHERE estado NOT IN ('asignado', 'disponible', 'dañado');