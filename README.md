# ZENIT — PHP + MySQL

Sitio de frases construido con PHP 8, PDO, MySQL/MariaDB, Bootstrap, AJAX, SweetAlert2 y Quill. Esta versión conserva el diseño y las funciones originales, y añade configuración segura para XAMPP y hosting mediante Docker.

## Requisitos

- PHP 8.2 o superior con `pdo_mysql`, `mbstring`, `dom`, `fileinfo` y `exif`.
- MySQL 8 o MariaDB 10.4 o superior.
- Apache con `mod_rewrite`/`mod_headers`, o una configuración Nginx equivalente.
- HTTPS obligatorio en producción.

## Inicio local con XAMPP

1. Copia el proyecto a `C:\xampp\htdocs\zenit`.
2. Inicia Apache y MySQL desde XAMPP.
3. En una base vacía, importa `database/zenit.sql` desde phpMyAdmin.
4. Solo para desarrollo, importa después `database/seed_demo.sql` si necesitas las cuentas de la rúbrica.
5. Abre `http://localhost/zenit/`.

Los valores locales predeterminados son `127.0.0.1:3307`, base `zenit`, usuario `root` y contraseña vacía. Si tu XAMPP usa otros valores, define las variables indicadas abajo en Apache; no edites credenciales dentro de `config/conexion.php`.

Las cuentas demo son:

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | `admin@zenit.com` | `Admin123!` |
| Usuario | `usuario@zenit.com` | `Usuario123!` |

Estas direcciones quedan bloqueadas automáticamente cuando `APP_ENV=production`, incluso si alguien conserva o cambia su contraseña.

### Reiniciar una base local

`database/dev_reset.sql` es el único archivo destructivo y está marcado como exclusivo de desarrollo. Para reiniciar una base desechable:

1. Verifica que seleccionaste la base local correcta y que no contiene datos que debas conservar.
2. Importa `database/dev_reset.sql`.
3. Importa `database/zenit.sql`.
4. Opcionalmente importa `database/seed_demo.sql`.

Nunca ejecutes `dev_reset.sql` en producción.

## Variables de entorno

| Variable | Producción | Descripción |
|---|---:|---|
| `APP_ENV` | obligatoria | Usa exactamente `production`. |
| `DB_HOST` | obligatoria | Host MySQL/MariaDB. |
| `DB_PORT` | obligatoria | Puerto, normalmente `3306`. |
| `DB_NAME` | obligatoria | Nombre de la base. |
| `DB_USER` | obligatoria | Usuario con privilegios solo sobre esa base. |
| `DB_PASSWORD` | obligatoria | Secreto; nunca se guarda en Git. |
| `DB_SSL_CA` | recomendada si el proveedor la ofrece | Ruta al certificado CA para verificar TLS de MySQL. |
| `SESSION_DRIVER` | recomendada | `database` en hosting; `files` en XAMPP. |
| `SESSION_IDLE_TIMEOUT` | opcional | Segundos de inactividad, entre 300 y 86400; predeterminado 1800. |
| `TRUST_PROXY` | según hosting | `1` en Render; `0` si no existe proxy confiable. |
| `UPLOADS_DIR` | obligatoria en Render | Ruta absoluta persistente, por ejemplo `/var/data/uploads`. |
| `PORT` | Render la define | Puerto HTTP que abre el contenedor. |

`.env.example` es solo una referencia. El proyecto no carga archivos `.env` automáticamente: configura las variables en Apache, Docker Compose o el panel del proveedor.

## Migrar una base existente sin perder datos

1. Haz una copia consistente con `mysqldump` y comprueba que el archivo no esté vacío.
2. Prueba la restauración en una base temporal.
3. Ejecuta únicamente `database/migrations/001_security.sql` sobre la base existente.
4. Comprueba que existen `intentos_login` y `sesiones`.
5. Configura `SESSION_DRIVER=database` después de aplicar la migración.
6. Conserva `database/zenit.sql` para instalaciones nuevas; no lo uses como migración.

La migración usa exclusivamente `CREATE TABLE IF NOT EXISTS`: no borra ni modifica usuarios, categorías, frases o favoritos.

Para crear el primer administrador sin una contraseña conocida en Git, define temporalmente `ADMIN_NAME`, `ADMIN_EMAIL` y `ADMIN_PASSWORD`, y ejecuta:

```powershell
C:\xampp\php\php.exe scripts\create_admin.php
```

La contraseña debe tener al menos 12 caracteres, mayúscula, minúscula y número. El script no reemplaza cuentas existentes.

## Docker local

La imagen instala Apache, PHP y las extensiones requeridas. Necesita una base MySQL accesible y las cinco variables `DB_*`.

```powershell
docker build -t zenit-php .
docker run --rm -p 10000:10000 `
  -e APP_ENV=production `
  -e DB_HOST=host.docker.internal `
  -e DB_PORT=3307 `
  -e DB_NAME=zenit `
  -e DB_USER=zenit_app `
  -e DB_PASSWORD=CAMBIAR `
  -v zenit_uploads:/var/data `
  zenit-php
```

El health check está en `/health.php` y comprueba `SELECT 1` contra MySQL. El volumen debe montarse en `/var/data`; sin volumen, los uploads del contenedor son efímeros.

## Render

Render puede [ejecutar PHP mediante Docker](https://render.com/docs/docker) y [termina TLS automáticamente](https://render.com/docs/web-services). `render.yaml` prepara un Web Service, health check, variables secretas y un disco de 1 GB.

Despliegue:

1. Sube esta rama a GitHub y crea un Blueprint desde `render.yaml`.
2. Usa un servicio web de pago: los [discos persistentes](https://render.com/docs/disks) no están disponibles en el plan gratuito.
3. Conecta un MySQL/MariaDB externo administrado, o sigue la guía para [desplegar MySQL como servicio privado](https://render.com/docs/deploy-mysql) con su propio disco y copias `mysqldump`. Render no ofrece MySQL administrado; su base administrada es PostgreSQL, y ZENIT no cambia de motor.
4. Define todos los secretos `DB_*`; añade `DB_SSL_CA` si corresponde.
5. Antes del primer arranque, importa `database/zenit.sql` en una base vacía. Para una base existente, aplica solo la migración.
6. Mantén el disco en `/var/data`. Los archivos se escriben en `/var/data/uploads`.
7. Crea una cuenta administradora propia con `scripts/create_admin.php`; no importes `seed_demo.sql`.
8. Configura copias periódicas de MySQL y prueba su restauración.

Render es técnicamente viable, pero para un proyecto pequeño PHP/MySQL no suele ser la alternativa más económica: requiere como mínimo web service pagado + disco, además de MySQL externo o un segundo servicio pagado. Un hosting PHP compartido con MySQL, HTTPS y backups incluidos puede ser más sencillo y barato. En ese caso define las mismas variables, apunta el document root al proyecto, aplica la migración y usa un directorio persistente para `uploads/`.

Los discos de Render solo pueden conectarse a una instancia, impiden escalar horizontalmente y ocasionan unos segundos de indisponibilidad al desplegar. Para crecer a varias instancias, mueve los uploads a almacenamiento de objetos y conserva las sesiones en MySQL o Redis.

## Seguridad de uploads

- Máximo 2 MB y nombres aleatorios de 128 bits.
- Validación con `fileinfo`, firma real de imagen y estructura mínima de PDF.
- Los PDF con JavaScript, acciones automáticas o adjuntos embebidos se rechazan y se descargan como archivo.
- `.htaccess` desactiva handlers ejecutables y añade `nosniff`/CSP.
- `deploy/nginx-uploads.conf` ofrece reglas equivalentes para Nginx.
- `UPLOADS_DIR` separa la ruta física persistente de la URL pública `uploads/...`.

## Pruebas

Ejecuta las pruebas sin tocar una base real:

```powershell
C:\xampp\php\php.exe tests\security_test.php
C:\xampp\php\php.exe tests\production_config_test.php
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { C:\xampp\php\php.exe -l $_.FullName }
```

Para pruebas integrales usa una base temporal, aplica `zenit.sql` y `seed_demo.sql`, inicia la aplicación contra esa base y ejecuta `tests/http_integration_test.php`. El script usa `TEST_BASE_URL`; si además defines `TEST_DB_DSN`, `TEST_DB_USER` y `TEST_DB_PASSWORD`, también valida la persistencia y expiración de sesiones. No apuntes estas pruebas a producción.

## Protecciones principales

- Consultas PDO preparadas y emulación desactivada.
- Cookies `HttpOnly`, `Secure` en producción y `SameSite=Lax`; sesiones con expiración y rotación de ID.
- Sesiones persistentes en MySQL para contenedores.
- CSRF en toda mutación, incluido logout por POST.
- Bloqueo de login persistente por combinación IP/correo y mensajes genéricos.
- Rol revalidado en MySQL en cada petición; permisos de propiedad y moderación comprobados en backend.
- Sanitización por lista blanca del HTML de Quill.
- Archivos de configuración, migraciones y scripts bloqueados desde el servidor web.
