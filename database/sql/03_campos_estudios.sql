-- Campos nuevos para Laboratorio, Banco de sangre, Patología e Imagen (lo mismo que hace la migración 2026_02_01_000003).
SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION';
ALTER TABLE notificaciones_labo   ADD COLUMN resultado_texto TEXT NULL, ADD COLUMN prioridad VARCHAR(10) NOT NULL DEFAULT 'normal', ADD COLUMN motivo_cancelado VARCHAR(255) NULL;
ALTER TABLE notificaciones_imagen ADD COLUMN prioridad VARCHAR(10) NOT NULL DEFAULT 'normal', ADD COLUMN motivo_cancelado VARCHAR(255) NULL;
ALTER TABLE notificaciones_sangre ADD COLUMN resultado_texto TEXT NULL, ADD COLUMN prioridad VARCHAR(10) NOT NULL DEFAULT 'normal', ADD COLUMN motivo_cancelado VARCHAR(255) NULL, ADD COLUMN activo VARCHAR(2) NOT NULL DEFAULT 'SI';
ALTER TABLE notificaciones_pato   ADD COLUMN resultado_texto TEXT NULL, ADD COLUMN prioridad VARCHAR(10) NOT NULL DEFAULT 'normal', ADD COLUMN motivo_cancelado VARCHAR(255) NULL, ADD COLUMN activo VARCHAR(2) NOT NULL DEFAULT 'SI';
