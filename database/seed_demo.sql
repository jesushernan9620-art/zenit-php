-- ZENIT · SOLO DESARROLLO
-- Ejecutar después de zenit.sql si se desean las cuentas de la rúbrica.
-- La aplicación bloquea estas dos direcciones cuando APP_ENV=production.

INSERT INTO usuarios (nombre, correo, clave, rol) VALUES
  ('Administrador', 'admin@zenit.com', '$2y$10$jehH3Krjlx.o68IdjJqik.yDxWuI4Wp81tao4J67EpxVmnMjXRJUy', 'admin'),
  ('Usuario de prueba', 'usuario@zenit.com', '$2y$10$LjFE.I7gdN80MaoIipeFhewX5Sn3Lg1mkZPjKn2y5qlydyAMBLlOO', 'usuario');
