# AgroTraza

Sistema web de trazabilidad agrícola para registrar labores y consultar el historial de cada lote. El administrador delimita predios y gestiona cuentas, el ingeniero subdivide predios autorizados y registra actividades, y el propietario consulta los datos de sus predios.

- [Ambiente de evaluación](https://agrotraza-production.up.railway.app)
- [Manual de despliegue](docs/DESPLIEGUE.md)
- [Documentación técnica](docs/IMPLEMENTACION.md)

## Puesta en marcha local

Requisitos: PHP compatible con Composer y su archivo de bloqueo (PHP 8.5 es la versión de CI), Composer 2, Node.js 22, npm y la extensión PHP PDO SQLite. El despliegue documentado usa MySQL.

```bash
git clone https://github.com/Jxszs/agrotraza.git
cd agrotraza
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
composer setup
php artisan serve
```

Abre http://127.0.0.1:8000. Para generar enlaces locales desde la consola, ajusta también APP_URL en tu .env a esa dirección. `composer setup` instala las dependencias, prepara la configuración de una copia nueva, genera la clave, aplica migraciones y compila la interfaz.

## Datos de demostración

En una base local de prueba, asigna una contraseña privada a `DEMO_PASSWORD` en `.env` y ejecuta `php artisan db:seed`. El seeder crea cuentas en `admin@agrotraza.test`, `ingeniero@agrotraza.test` y `propietario@agrotraza.test`. Si `DEMO_PASSWORD` está vacía, solo carga catálogos. Las cuentas de evaluación de Railway se facilitan por privado.

## Comprobación rápida

Como administrador, crea un predio geográfico y prepara su acceso y operarios. Como ingeniero, guarda un sector y un lote, y registra un riego con cantidad, unidad y un operario asignado al predio y vigente en la fecha del riego. Como propietario asignado, busca ese registro en Historial. Como administrador, comprueba la corrección con motivo en Auditoría.

Ejecuta `composer ci:check` para las comprobaciones del repositorio. Para la evaluación, usa el commit indicado en la entrega y verifica que coincide con el despliegue activo.

