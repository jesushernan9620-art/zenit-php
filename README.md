# ZENIT — versión PHP + MySQL (XAMPP)

Sitio de frases sobre amor, orgullo y renacer, ahora con **PHP (PDO) y MySQL**. Se conservó el HTML, las clases CSS y el diseño de las páginas originales.

## Cómo ejecutarlo en XAMPP

1. Copia la carpeta `zenit` dentro de `C:\xampp\htdocs\` (queda `C:\xampp\htdocs\zenit`).
2. Abre el **XAMPP Control Panel** y enciende **Apache** y **MySQL**.
3. Entra a <http://localhost/phpmyadmin> → pestaña **Importar** → elige `database/zenit.sql` → **Importar**. Esto crea la base `zenit` con tablas y datos.
4. Abre <http://localhost/zenit/>.

Si tu MySQL tiene contraseña o usuario distinto, edita `config/conexion.php`.

## Cuentas de prueba

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | admin@zenit.com | Admin123! |
| Usuario | usuario@zenit.com | Usuario123! |

Cualquier persona puede registrarse en `registro.php` (siempre entra como *usuario*).

## Qué pide la rúbrica y dónde está

| Criterio | Dónde |
|---|---|
| Sesiones, login, roles, logout | `includes/sesion.php`, `api/auth.php`, `login.php`, `registro.php`, `logout.php`. Páginas protegidas: `panel.php` (login) y `usuarios.php` (solo admin). El menú cambia según el rol (`includes/menu.php`). |
| CRUD con PDO, try-catch, validaciones | `api/frases.php` (crear, leer, actualizar, eliminar, aprobar), `api/usuarios.php`, `api/favorito.php`. Sentencias preparadas y validación en servidor y navegador. |
| Archivos y texto enriquecido | Imagen JPG/PNG/WEBP o PDF (máx. 2 MB, se valida el contenido real) guardada en `uploads/` con su ruta en MySQL. Editor **Quill** en `panel.php` (el HTML se limpia con lista blanca en `limpiar_html()`). |
| Diseño, Bootstrap 5, AJAX, SweetAlert2 | Mismo diseño de ZENIT; todo el CRUD, login y favoritos funcionan por AJAX con alertas SweetAlert2. |
| Hosting remoto | Ver sección siguiente. |

## Roles

- **Visitante**: ve las frases aprobadas y guarda favoritas en su navegador.
- **Usuario**: además guarda favoritas en MySQL, propone frases y edita/elimina solo las suyas. Lo que envía queda "En revisión".
- **Administrador**: ve y modifica todas las frases, aprueba las pendientes y gestiona usuarios (cambiar rol, eliminar).

## Cambios respecto al sitio estático

- Las páginas pasaron de `.html` a `.php` (enlaces actualizados). El contenido HTML es el mismo.
- `js/frases.js` ahora es `js/frases.php`: entrega las frases desde MySQL (y los datos de sesión) con el mismo formato.
- El menú tiene elementos extra: Mi panel, Usuarios (admin), Ingresar/Salir.
- En `constelacion.php` el formulario ya no usa `localStorage`: guarda en MySQL y requiere sesión. Cambiaron dos textos para reflejarlo.
- `app.js` y `formulario.js` se adaptaron para usar la base de datos; se agregó `css` al final de `styles.css`.

## Estructura

```
zenit/
├── index.php, amor.php, orgullo.php, renacer.php, constelacion.php, acerca.php
├── login.php, registro.php, logout.php, panel.php, usuarios.php
├── api/        auth.php, frases.php, favorito.php, usuarios.php
├── includes/   sesion.php, menu.php
├── config/     conexion.php
├── database/   zenit.sql
├── js/         app.js, formulario.js, frases.php, auth.js, panel.js, usuarios.js
├── css/        styles.css
├── assets/     imágenes e iconos
└── uploads/    archivos subidos (con .htaccess que bloquea ejecutar PHP)
```

Bootstrap, SweetAlert2, Quill y las fuentes de Google se cargan por CDN, así que necesitas internet.
