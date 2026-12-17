# Despliegue en Vercel

El proyecto usa el Container Runtime de Vercel con FrankenPHP. El despliegue compila las dependencias PHP y los recursos Vite desde `Dockerfile`; Caddy publica únicamente `public/` y entrega las rutas Laravel a `public/index.php`.

## Requisitos

- Un proyecto Vercel con el Container Runtime habilitado.
- PostgreSQL externo. El proyecto ya usa `pgsql`; el servicio de base de datos debe aceptar conexiones desde Vercel y ofrecer un pool para la concurrencia de funciones.
- Un bucket S3 o compatible para fotos y respaldos. El sistema guarda estos archivos en el disco `private`; configura `PRIVATE_FILESYSTEM_DRIVER=s3` y las variables AWS del proyecto. El disco local del contenedor es temporal.
- Un proyecto Vercel conectado a este repositorio y con la raíz configurada en la raíz del proyecto Laravel.

## Variables de entorno

Configúralas en **Vercel → Project → Settings → Environment Variables**. No copies secretos a `vercel.json`, al Dockerfile ni al repositorio.

| Variable | Valor/uso |
| --- | --- |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | Clave estable generada una sola vez; mantenla en Vercel y fuera de Git. |
| `APP_URL` | URL HTTPS del dominio configurado en Vercel. |
| `APP_FORCE_HTTPS` | `true` |
| `TRUSTED_PROXIES` | `*`, para reconocer HTTPS y la IP reenviada por el proxy de Vercel. |
| `DB_CONNECTION` | `pgsql` |
| `DB_URL` | URL de conexión PostgreSQL con SSL y, de ser posible, el pooler del proveedor. Guárdala como secreto. También se pueden configurar `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` y `DB_SSLMODE=require`. |
| `SESSION_DRIVER` | `database` para compartir sesiones entre instancias. |
| `SESSION_ENCRYPT` | `true` |
| `SESSION_SECURE_COOKIE` | `true` |
| `CACHE_STORE` | `database` para caché compartido. |
| `QUEUE_CONNECTION` | `sync` si no se ha configurado un worker persistente externo. Los trabajos se ejecutan durante la petición. |
| `LOG_CHANNEL` | `stderr`, para consultar registros en Vercel. |
| `PRIVATE_FILESYSTEM_DRIVER` | `s3` para que las fotos y los respaldos persistan fuera del contenedor. |
| `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET` | Credenciales y bucket privado S3. |
| `AWS_ENDPOINT` | Solo para proveedores S3 compatibles que requieran endpoint propio. |
| `AWS_USE_PATH_STYLE_ENDPOINT` | `true` solo si el proveedor lo requiere; normalmente `false`. |

Genera `APP_KEY` con `php artisan key:generate --show` en un entorno local confiable y guarda el resultado como variable de Vercel. No generes una clave nueva en cada despliegue: cambiarla invalida cookies y respaldos firmados con la clave anterior.

Si se usa PostgreSQL con Neon, permite `pg_trgm` al usuario de migraciones: una migración crea esa extensión para los índices de búsqueda. No ejecutes migraciones al arrancar cada instancia.

## Desplegar

1. Revisa las variables anteriores, añade el dominio y verifica que el proyecto Vercel use el **Container Runtime**. El `vercel.json` limita la función a `iad1`, cerca de la región de base de datos configurada originalmente.
2. Desde un entorno confiable con acceso a la base, aplica una sola vez las migraciones pendientes con `php artisan migrate --force`. Haz y verifica un respaldo antes de actualizar una base existente.
3. Prueba localmente con Docker y Vercel CLI:

   ```bash
   vercel dev --local
   ```

   En otra terminal, comprueba el endpoint de salud de Laravel en `/up` y la página de inicio de sesión.
4. Despliega desde la raíz del proyecto:

   ```bash
   vercel deploy --prod
   ```

Las variables deben estar configuradas en el entorno de producción antes de enviar tráfico. Los despliegues Preview necesitan sus propias variables y claves, y no deberían apuntar a la base de producción.

## Funciones que requieren servicios adicionales

- **Fotos y respaldos:** permanecen en el bucket privado S3 configurado. No uses el almacenamiento local del contenedor para datos que deban sobrevivir a una instancia o despliegue.
- **Colas:** `QUEUE_CONNECTION=sync` no usa un worker; si se necesita procesamiento asíncrono, despliega un worker persistente/Daemon y configura su backend compartido.
- **Planificador:** las tareas de `routes/console.php` no se ejecutan por sí solas en Vercel y este proyecto aún no expone un endpoint HTTP para ejecutarlas. Configura primero un endpoint autenticado y luego un Cron Job o servicio externo antes de depender de esas tareas.
- **Actualizaciones en tiempo real:** Vercel no ejecuta el servidor WebSocket Reverb de esta aplicación. Usa un proveedor Reverb/Pusher externo o `BROADCAST_CONNECTION=log` (sin actualizaciones en vivo).
- **Correo:** configura un proveedor SMTP/API de producción; el mailer `log` no envía mensajes.
