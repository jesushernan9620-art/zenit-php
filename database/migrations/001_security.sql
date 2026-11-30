-- ZENIT · Migración no destructiva de seguridad
-- Aplicar una sola vez sobre una base existente. No elimina ni reemplaza datos.

CREATE TABLE IF NOT EXISTS intentos_login (
  clave CHAR(64) NOT NULL,
  intentos SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  ventana_inicio INT UNSIGNED NOT NULL,
  bloqueado_hasta INT UNSIGNED NOT NULL DEFAULT 0,
  actualizado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (clave),
  KEY idx_intentos_actualizado (actualizado)
) ENGINE=InnoDB DEFAULT CHARSET=ascii COLLATE=ascii_bin;

CREATE TABLE IF NOT EXISTS sesiones (
  id VARCHAR(128) NOT NULL,
  datos MEDIUMBLOB NOT NULL,
  expira INT UNSIGNED NOT NULL,
  actualizado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_sesiones_expira (expira)
) ENGINE=InnoDB DEFAULT CHARSET=ascii COLLATE=ascii_bin;
