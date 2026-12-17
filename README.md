# Inventario de Herramientas – Alcaldía de Carrizal

Aplicación Laravel para gestionar herramientas, préstamos, incidencias y solicitudes del inventario municipal.

## Requisitos

- PHP 8.3 o superior y Composer.
- Extensiones PHP habituales de Laravel, incluyendo `pdo_sqlite` y `pcntl` para ejecutar Reverb. Para usar PostgreSQL, instala también `pdo_pgsql` (y `pgsql` si la aplicación necesita la API nativa de PostgreSQL).

## Preparar el proyecto

Desde la raíz del repositorio:

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan reverb:install
npm run build
```

La aplicación usa SQLite de forma predeterminada. Las migraciones preparan la base de datos y el seeder agrega categorías y almacenes; no crea usuarios ni contraseñas predeterminadas.

Los roles y permisos se almacenan en la base de datos. La migración crea los roles iniciales y conserva la asignación de los usuarios existentes; después de iniciar sesión con un usuario que tenga permiso de administración, gestiona los roles desde **Administración → Roles y permisos** (`/inventario/admin/roles`). Los permisos disponibles corresponden a funciones incorporadas en el sistema y se asignan a cada rol desde esa pantalla.

La migración inicial crea el esquema para instalaciones nuevas y pruebas. Si ya existe una base de datos con tablas creadas manualmente, haz primero un respaldo y verifica su esquema antes de ejecutar `php artisan migrate`; no la ejecutes a ciegas sobre datos existentes.

Para crear un administrador local, ejecuta `php artisan tinker` y luego:

```php
\App\Models\User::create([
    'name' => 'Administrador',
    'email' => 'admin@example.com',
    'password' => 'cambia-esta-clave',
    'role' => 'administrador',
    'is_active' => true,
]);
```

Inicia el servidor de desarrollo:

```bash
php artisan serve
```

Abre <http://127.0.0.1:8000> e inicia sesión con la cuenta local que creaste. Cambia la contraseña de ejemplo y no uses credenciales de desarrollo en producción.

Para las actualizaciones en tiempo real, deja Reverb ejecutándose en otro proceso:

```bash
php artisan reverb:start
```

El ejemplo local usa Reverb en `127.0.0.1:8080`. `php artisan reverb:install` configura las credenciales de la aplicación en `.env`; vuelve a ejecutar `npm run build` si cambias las variables `REVERB_*` o `VITE_REVERB_*`. La CLI de PHP debe incluir la extensión `pcntl` para iniciar Reverb.

En producción, configura `REVERB_HOST`, `REVERB_PORT` y `REVERB_SCHEME` con el host público HTTPS/WSS; deja `REVERB_SERVER_HOST=127.0.0.1` y `REVERB_SERVER_PORT=8080` detrás del proxy TLS. Supervisa `php artisan reverb:start --host=127.0.0.1 --port=8080` con el supervisor de procesos del servidor y permite el tráfico WSS del navegador al proxy.

En producción con Reverb, utiliza Redis para compartir sesiones, caché y colas entre procesos: `SESSION_DRIVER=redis`, `CACHE_STORE=redis` y `QUEUE_CONNECTION=redis`; instala y configura PhpRedis y supervisa `php artisan queue:work redis`. El ejemplo conserva los drivers `database` para desarrollo. Las sesiones vencen tras 120 minutos de inactividad; su registro independiente mantiene disponibles la lista y el cierre remoto desde el perfil.

Los recursos de interfaz se mantienen en `resources/js` y `resources/css` y se sirven mediante Vite; ejecuta `npm run build` en cada despliegue. Para PostgreSQL, la migración de búsqueda crea índices GIN con `pg_trgm`; el usuario de migraciones debe poder habilitar esa extensión.

El planificador debe ejecutarse cada minuto, por ejemplo con cron:

```cron
* * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

Los cambios guardados actualizan la vista activa de otros usuarios sin recargar la página; una edición local abierta se conserva hasta que se guarde o se cierre. Si el planificador completo deja de ejecutarse, se necesita monitoreo externo para alertar sobre esa interrupción.

## Despliegue en Apache o XAMPP

### Apache en servidor

1. Instala PHP 8.3 o superior, Composer, Node.js para compilar, las extensiones PHP requeridas por Laravel y el controlador de base de datos elegido. Configura Apache con `mod_rewrite` y `AllowOverride All`.
2. Clona/copia el proyecto fuera del directorio público de Apache. El único `DocumentRoot` debe ser la carpeta `public`, nunca la raíz del proyecto:

   ```apache
   DocumentRoot /var/www/inventario_carrizal/public
   <Directory /var/www/inventario_carrizal/public>
       AllowOverride All
       Require all granted
   </Directory>
   ```

3. En la raíz del proyecto, instala dependencias, prepara `.env` con HTTPS, base de datos, correo, Redis y credenciales Reverb, y genera una clave nueva. No reutilices la clave de otro entorno:

   ```bash
   composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
   npm ci
   npm run build
   cp .env.example .env
   php artisan key:generate
   php artisan migrate --force
   php artisan storage:link
   php artisan config:cache
   php artisan route:cache
   ```

   Edita `.env` antes de servir tráfico y confirma `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `APP_FORCE_HTTPS=true`, `SESSION_ENCRYPT=true` y `SESSION_SECURE_COOKIE=true`. El usuario de migraciones debe poder crear `pg_trgm` al usar PostgreSQL.
4. Da al usuario de PHP-FPM/Apache escritura únicamente en `storage` y `bootstrap/cache`; no uses permisos `777`. En Linux, por ejemplo:

   ```bash
   sudo chown -R www-data:www-data storage bootstrap/cache
   sudo chmod -R ug+rwX storage bootstrap/cache
   ```

5. Habilita HTTPS y los módulos Apache `mod_proxy`, `mod_proxy_http` y `mod_proxy_wstunnel`. En el VirtualHost TLS, reenvía los endpoints de Reverb antes de las reglas generales de la aplicación:

   ```apache
   ProxyPreserveHost On
   ProxyPass /apps http://127.0.0.1:8080/apps
   ProxyPassReverse /apps http://127.0.0.1:8080/apps
   ProxyPass /app ws://127.0.0.1:8080/app
   ProxyPassReverse /app ws://127.0.0.1:8080/app
   ```

   El cliente debe conectar por `wss://` al host público; el servidor Reverb puede escuchar en `127.0.0.1:8080`. Mantén respaldos fuera del `DocumentRoot` y restringe el acceso al archivo `.env`.

### XAMPP para pruebas locales

Configura un VirtualHost cuyo `DocumentRoot` apunte a `C:/xampp/htdocs/inventario_carrizal/public` (o la ruta local equivalente), activa `mod_rewrite` y permite `.htaccess` en ese directorio. Mantén `.env` fuera de `public`, usa `APP_ENV=local` y no expongas el servidor de desarrollo a Internet. Para uso municipal real, despliega en un servidor mantenido con HTTPS, respaldos y procesos supervisados; XAMPP no sustituye esos controles.

### Procesos persistentes

En Linux, configura el planificador con cron y usa Supervisor o systemd para mantener un worker de colas y Reverb activos. Ejemplo de cron:

```cron
* * * * * cd /var/www/inventario_carrizal && php artisan schedule:run >> /dev/null 2>&1
```

Ejemplo de comandos para los servicios supervisados:

```bash
php artisan queue:work redis --sleep=3 --tries=3 --timeout=90
php artisan reverb:start --host=127.0.0.1 --port=8080
```

Configura el supervisor para reiniciarlos al arrancar el servidor y después de fallos; tras cada despliegue ejecuta `php artisan queue:restart`. En XAMPP local puedes usar `php artisan schedule:work`, `php artisan queue:work` y `php artisan reverb:start` en terminales separadas, pero no cierres esas terminales mientras pruebes las funciones asociadas. Revisa logs y alertas después del despliegue.

Las excepciones HTTP de servidor, los trabajos de cola fallidos y los fallos de respaldo generan una alerta administrativa y quedan en el log; las alertas repetidas se agrupan durante un intervalo para evitar ruido. Configura `LOG_CHANNEL` y la rotación/retención de logs del servidor, y revisa la cola fallida con `php artisan queue:failed`. Para una notificación fuera del sistema, configura `MAIL_MAILER` y sus credenciales en `.env`; no registres contraseñas ni datos sensibles en el contenido de alertas.

### Recuperar desde un respaldo

1. Activa mantenimiento o bloquea temporalmente escrituras y conserva una copia del estado actual antes de restaurar.
2. Ubica el respaldo fuera del directorio público. Comprueba que pertenece a este sistema y conserva la misma `APP_KEY`; la firma del respaldo impide restaurarlo con otra clave.
3. Desde la raíz del proyecto ejecuta `php artisan inventory:restore /ruta/privada/respaldo-AAAAMMDD-HHMMSS.json --force`. El comando valida firma y estructura antes de sustituir los datos operativos; las cuentas de usuario y la configuración `.env` se conservan.
4. Verifica los conteos de tablas, inicia sesión con una cuenta autorizada y revisa inventario, préstamos, incidencias y auditoría. Reactiva el tráfico y confirma que scheduler, worker y Reverb estén activos.
5. Si la validación falla, conserva los logs y restaura la copia previa mediante el mismo procedimiento. No sobrescribas el único respaldo disponible ni copies archivos de respaldo al `DocumentRoot`.

## Verificación rápida

```bash
php artisan route:list
php artisan test
npm run build
```

GitHub Actions ejecuta las pruebas, el build del frontend, Pint sobre los archivos PHP modificados y Larastan en cada push y pull request. Para ejecutar el análisis localmente, usa `composer analyse`; el nivel inicial es 1 para incorporar el análisis gradualmente sin ocultar errores con un baseline. Para verificar formato, ejecuta `vendor/bin/pint --test` con los archivos cambiados. Los flujos principales de activos, préstamos, stock, conteos e incidencias validan entradas con Form Requests y autorizan acciones por Policies. La CSP usa nonce para scripts y estilos inline y bloquea los atributos `style`; las rutas de restablecimiento de contraseña, exportaciones y respaldos tienen límites de solicitudes.

Para despliegues reales, configura una base de datos y correo adecuados, HTTPS, respaldos, permisos de almacenamiento y credenciales seguras.

La fecha prevista de devolución se estima a los 7 días de registrar el préstamo: el sistema avisa el día anterior y, si sigue abierto, notifica el vencimiento diariamente. El sistema también crea un respaldo diario a la 01:00, conserva 30 días y verifica a las 02:00 que se haya generado. Localmente puedes ejecutar el planificador con `php artisan schedule:work`.

La asistente recibe avisos de conteos abiertos y con diferencias; préstamos, devoluciones, incidencias, cambios de mantenimiento, entradas de stock, traslados entre almacenes y cambios de atenciones o trabajos locales. Administración recibe alertas de respaldos y restauraciones, cambios de usuarios y configuración, accesos denegados repetidos y errores críticos del sistema.
#   I n v e n t a r i o _ s e r v i c i o s G  
 