-- ZENIT · SOLO DESARROLLO
-- DESTRUCTIVO: borra todas las tablas de la base seleccionada.
-- No ejecutar jamás sobre una base con información que se deba conservar.

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS sesiones;
DROP TABLE IF EXISTS intentos_login;
DROP TABLE IF EXISTS favoritos;
DROP TABLE IF EXISTS frases;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS usuarios;
SET FOREIGN_KEY_CHECKS = 1;
