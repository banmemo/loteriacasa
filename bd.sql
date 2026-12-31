-- Marcador de la Lotería Mexicana.
-- Con SQLite (lo normal) no hace falta: api.php crea la tabla sola en datos/loteria.sqlite.
-- Con MySQL: crea la base, corre este archivo y pon BD_DSN, BD_USUARIO y BD_CLAVE en api.php.
CREATE DATABASE IF NOT EXISTS loteria CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE loteria;

-- Una fila por ronda ganada. El marcador de una sala es contar las filas por nombre.
CREATE TABLE IF NOT EXISTS victorias (
  sala   CHAR(6)     NOT NULL,  -- código de la sala
  ronda  INT         NOT NULL,  -- número de partida dentro de la sala
  nombre VARCHAR(24) NOT NULL,  -- quién gritó ¡Lotería!
  cartas VARCHAR(64) NOT NULL,  -- su tabla, las 16 cartas separadas por coma
  fecha  INT         NOT NULL,  -- hora Unix en que ganó
  PRIMARY KEY (sala, ronda)
);
