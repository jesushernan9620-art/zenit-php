-- ZENIT · Esquema inicial para una BASE VACÍA (MySQL / MariaDB)
-- Este archivo no elimina tablas ni crea cuentas de demostración.
-- NO se usa para actualizar una base existente: para eso están migrations/.
-- En un hosting que ya crea la base, omite CREATE DATABASE y USE.

CREATE DATABASE IF NOT EXISTS zenit CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE zenit;

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(60) NOT NULL,
  correo VARCHAR(120) NOT NULL,
  clave VARCHAR(255) NOT NULL,
  rol ENUM('admin','usuario') NOT NULL DEFAULT 'usuario',
  creado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_correo (correo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categorias (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  clave VARCHAR(20) NOT NULL,
  nombre VARCHAR(40) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categorias_clave (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS frases (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  categoria_id INT UNSIGNED NOT NULL,
  usuario_id INT UNSIGNED NULL,
  tema VARCHAR(80) NOT NULL DEFAULT '',
  texto VARCHAR(240) NOT NULL,
  autor VARCHAR(30) NOT NULL DEFAULT '',
  reflexion TEXT NULL,
  archivo VARCHAR(120) NULL,
  archivo_tipo ENUM('imagen','pdf') NULL,
  estado ENUM('aprobada','pendiente') NOT NULL DEFAULT 'pendiente',
  creado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_frases_categoria (categoria_id),
  KEY idx_frases_usuario (usuario_id),
  KEY idx_frases_estado (estado),
  CONSTRAINT fk_frases_categoria FOREIGN KEY (categoria_id) REFERENCES categorias (id),
  CONSTRAINT fk_frases_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS favoritos (
  usuario_id INT UNSIGNED NOT NULL,
  frase_id INT UNSIGNED NOT NULL,
  creado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (usuario_id, frase_id),
  CONSTRAINT fk_fav_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
  CONSTRAINT fk_fav_frase FOREIGN KEY (frase_id) REFERENCES frases (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

INSERT INTO categorias (id, clave, nombre) VALUES
  (1, 'amor', 'Amor'),
  (2, 'orgullo', 'Ego y orgullo'),
  (3, 'renacer', 'Renacer');

-- Catálogo original de ZENIT (antes estaba en js/frases.js)
INSERT INTO frases (categoria_id, tema, texto, autor, estado) VALUES
  (1, 'Amor propio', 'No tienes que ganarte el descanso: también mereces cuidado en los días en que no produces nada.', '', 'aprobada'),
  (1, 'Enamoramiento', 'Qué bonito coincidir con alguien sin dejar de encontrarte contigo.', '', 'aprobada'),
  (1, 'Desamor', 'Hay despedidas que no cierran una historia; abren espacio para volver a escucharte.', '', 'aprobada'),
  (1, 'Nostalgia', 'Extrañar también es aceptar que algo fue importante, aunque ya no tenga que volver.', '', 'aprobada'),
  (1, 'Aprender a soltar', 'Soltar no borra lo vivido; solo deja de pedirle al pasado que cambie.', '', 'aprobada'),
  (1, 'Amor propio', 'Tu compañía no es un premio de consolación: puede ser un lugar seguro.', '', 'aprobada'),
  (1, 'Despedidas', 'A veces querer también significa despedirse sin convertir el cariño en una cadena.', '', 'aprobada'),
  (1, 'Enamoramiento', 'El amor que te hace bien no te pide desaparecer para demostrar que estás.', '', 'aprobada'),
  (1, 'Nostalgia', 'Puedes guardar una canción sin regresar a la persona que te la enseñó.', '', 'aprobada'),
  (1, 'Aprender a soltar', 'No todo lo que termina fue un error; algunas cosas solo cumplieron su tiempo.', '', 'aprobada'),
  (1, 'Amor propio', 'Háblate como le hablarías a alguien que quieres ver florecer.', '', 'aprobada'),
  (1, 'Despedidas', 'Cerrar la puerta con calma también es una forma de cuidar lo que quedó de ti.', '', 'aprobada'),
  (1, 'Tristeza', 'No tienes que encontrarle sentido a todo hoy; a veces basta con dejar que el día termine.', '', 'aprobada'),
  (1, 'Tristeza', 'Estar triste no borra las cosas buenas que todavía pueden encontrarte.', '', 'aprobada'),
  (1, 'Tristeza', 'Puedes ir despacio: incluso los días grises siguen siendo parte de tu camino.', '', 'aprobada'),
  (1, 'Desamor', 'Que alguien no supiera quedarse no significa que fueras difícil de querer.', '', 'aprobada'),
  (1, 'Desamor', 'A veces el corazón entiende el final mucho después de que la historia termina.', '', 'aprobada'),
  (1, 'Desamor', 'Puedes querer lo que vivieron y, aun así, elegir no volver a lo que te dolía.', '', 'aprobada'),
  (1, 'Sentimentalismo', 'Llorar por algo que amaste no te hace débil; habla de lo mucho que significó.', '', 'aprobada'),
  (1, 'Sentimentalismo', 'Hay recuerdos que llegan sin avisar; puedes recibirlos sin tener que quedarte en ellos.', '', 'aprobada'),
  (1, 'Sentimentalismo', 'Sentir profundamente también es una forma de estar presente en tu propia vida.', '', 'aprobada'),
  (1, 'Pérdida', 'No existe una manera correcta de extrañar; existe la manera que hoy puedes sostener.', '', 'aprobada'),
  (1, 'Pérdida', 'Lo que alguien dejó en ti puede acompañarte sin impedirte seguir adelante.', '', 'aprobada'),
  (1, 'Pérdida', 'Algunas ausencias no se llenan; aprendemos a hacerles un lugar con ternura.', '', 'aprobada'),
  (2, 'Dignidad', 'No necesitas elevar la voz para que tus límites sean reales.', '', 'aprobada'),
  (2, 'Confianza', 'No llegaste hasta aquí por casualidad: también hubo decisiones tuyas sosteniéndote.', '', 'aprobada'),
  (2, 'Límites personales', 'Un no a tiempo puede ser un sí a la vida que estás intentando construir.', '', 'aprobada'),
  (2, 'Ambición', 'Querer más para ti no le quita nada a nadie; solo te invita a moverte.', '', 'aprobada'),
  (2, 'Seguridad', 'No todas las miradas van a entender tu camino, y aun así puedes caminarlo.', '', 'aprobada'),
  (2, 'Orgullo personal', 'Celebra también a quien fuiste cuando nadie vio el esfuerzo.', '', 'aprobada'),
  (2, 'Dignidad', 'Tu valor no entra en una negociación donde siempre eres tú quien cede.', '', 'aprobada'),
  (2, 'Confianza', 'Puedes dudar y seguir adelante; la confianza no siempre llega primero.', '', 'aprobada'),
  (2, 'Límites personales', 'Proteger tu calma no te vuelve distante: te vuelve responsable de ti.', '', 'aprobada'),
  (2, 'Ambición', 'No achiques tu horizonte para que otros se sientan cómodos mirando.', '', 'aprobada'),
  (2, 'Seguridad', 'Tu ritmo no necesita parecerse al de nadie para ser legítimo.', '', 'aprobada'),
  (2, 'Orgullo personal', 'Hay una fuerza tranquila en dejar de explicarte ante quien ya decidió no escuchar.', '', 'aprobada'),
  (2, 'Enojo', 'Tu enojo puede señalar un límite; tú decides cómo cuidarlo sin hacerte daño.', '', 'aprobada'),
  (2, 'Enojo', 'Antes de responder desde la herida, date el tiempo de escuchar qué necesitas.', '', 'aprobada'),
  (2, 'Enojo', 'No tienes que negar lo que te enfurece para elegir una respuesta que te cuide.', '', 'aprobada'),
  (2, 'Odio y resentimiento', 'No tienes que convertir el daño en perdón inmediato; puedes empezar por tomar distancia.', '', 'aprobada'),
  (2, 'Odio y resentimiento', 'Soltar el resentimiento no justifica lo que pasó: puede devolverte espacio para ti.', '', 'aprobada'),
  (2, 'Odio y resentimiento', 'Puedes reconocer cuánto te dolió algo sin dejar que ese dolor decida quién serás.', '', 'aprobada'),
  (3, 'Disciplina', 'La constancia no siempre se siente épica; a veces solo se parece a volver mañana.', '', 'aprobada'),
  (3, 'Metas', 'Un paso pequeño también cambia la distancia entre tú y lo que sueñas.', '', 'aprobada'),
  (3, 'Aprender del fracaso', 'Fallaste en un intento, no en la posibilidad de aprender algo nuevo.', '', 'aprobada'),
  (3, 'Crecimiento personal', 'Cambiar de idea también puede ser una señal de que estás creciendo.', '', 'aprobada'),
  (3, 'Motivación', 'No esperes sentirte invencible: empieza con lo que tienes y desde donde estás.', '', 'aprobada'),
  (3, 'Disciplina', 'Descansar no rompe tu progreso; también forma parte de poder continuar.', '', 'aprobada'),
  (3, 'Metas', 'Tu futuro no necesita una versión perfecta de ti, solo una que siga presente.', '', 'aprobada'),
  (3, 'Aprender del fracaso', 'Lo que no salió como esperabas todavía puede enseñarte por dónde no volver.', '', 'aprobada'),
  (3, 'Crecimiento personal', 'No eres la misma persona que empezó, y eso también cuenta como avance.', '', 'aprobada'),
  (3, 'Motivación', 'Si hoy solo puedes dar un paso, deja que ese paso sea suficiente por ahora.', '', 'aprobada'),
  (3, 'Disciplina', 'La versión que admiras de ti se construye con decisiones que casi nadie aplaude.', '', 'aprobada'),
  (3, 'Metas', 'No vas tarde: estás aprendiendo a llegar de una manera que también te cuide.', '', 'aprobada'),
  (3, 'Motivación después de un momento difícil', 'No tienes que volver siendo la misma persona: puedes comenzar desde quien eres ahora.', '', 'aprobada'),
  (3, 'Motivación después de un momento difícil', 'Sobrevivir a una etapa difícil también cuenta como avanzar, aunque todavía no lo sientas.', '', 'aprobada'),
  (3, 'Motivación después de un momento difícil', 'Después de una pausa, un paso pequeño sigue siendo un comienzo.', '', 'aprobada');
