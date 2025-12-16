-- Agregar campo de persona responsable a la tabla equipos
ALTER TABLE equipos
ADD COLUMN persona_responsable VARCHAR(255) NULL AFTER ubicacion;

-- Comentario del campo
ALTER TABLE equipos
MODIFY COLUMN persona_responsable VARCHAR(255) NULL COMMENT 'Nombre de la persona responsable o encargada del equipo';