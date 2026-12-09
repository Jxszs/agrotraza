# Manual de despliegue de AgroTraza en Railway

## 1. Prerrequisitos

Acceso al repositorio y a un proyecto de Railway. Para preparar una clave nueva desde una copia local, instala las dependencias con Composer. El ambiente requiere un servicio web con Railpack y un servicio MySQL con almacenamiento persistente.

## 2. Crear y conectar los servicios

1. En Railway, crea un servicio desde `Jxszs/agrotraza`, conectado a la rama `main`. Deja la raíz del repositorio y el arranque de Railpack como valores predeterminados. Railpack reconoce Laravel y compila los recursos front-end.
2. En Arquitectura, agrega MySQL. Comprueba que tiene almacenamiento persistente y utiliza las referencias internas en las variables del servicio web.
3. En Redes públicas del servicio web, genera el dominio HTTPS. Si Railway habilita ese botón después del primer arranque, usa el dominio definitivo en las variables del paso siguiente y vuelve a desplegar.

## 3. Variables del servicio web

| Variable      | Valor                                                                     |
| ------------- | ------------------------------------------------------------------------- |
| APP_ENV       | `production`                                                              |
| APP_DEBUG     | `false`                                                                   |
| APP_KEY       | Clave propia del ambiente, generada con `php artisan key:generate --show` |
| APP_URL       | URL pública HTTPS del servicio                                            |
| ASSET_URL     | La misma URL pública HTTPS                                                |
| DB_CONNECTION | `mysql`                                                                   |
| DB_HOST       | `${{MySQL.MYSQLHOST}}`                                                    |
| DB_PORT       | `${{MySQL.MYSQLPORT}}`                                                    |
| DB_DATABASE   | `${{MySQL.MYSQLDATABASE}}`                                                |
| DB_USERNAME   | `${{MySQL.MYSQLUSER}}`                                                    |
| DB_PASSWORD   | `${{MySQL.MYSQLPASSWORD}}`                                                |

Ajusta el prefijo `MySQL` si el servicio tiene otro nombre. Guarda claves y contraseñas en Variables y conserva la misma `APP_KEY` en los despliegues del ambiente. El archivo `.env.example` es una plantilla.

## 4. Migraciones y datos iniciales

1. Aplica los cambios y revisa el registro del despliegue. Railpack ejecuta las migraciones de Laravel al iniciar por defecto. Si se decide usar un paso previo al despliegue, configura `php artisan migrate --force` y `RAILPACK_SKIP_MIGRATIONS=true` para evitar duplicar el paso.
2. En una **base vacía de demostración**, configura temporalmente `DEMO_PASSWORD` y ejecuta `php artisan db:seed --force` en la consola del servicio web. Quita la variable cuando termines de crear las cuentas. El seeder carga ejemplos y puede actualizar cuentas demo ya existentes.
3. En el ambiente de evaluación ya preparado, conserva los registros creados a mano. Para cargar solo catálogos, usa `php artisan db:seed --class=UnidadMedidaSeeder --force` y `php artisan db:seed --class=ReglaPlantacionSeeder --force`. Evita `migrate:fresh`, que elimina tablas y datos.
4. Facilita por privado las credenciales de evaluación. La cuenta del docente corresponde al rol administrador. Si se van a comprobar restricciones de acceso, prepara también cuentas de ingeniero y propietario.

## 5. Correo y verificación

Si el ambiente usa Resend, configura `MAIL_MAILER=resend`, `RESEND_API_KEY`, `MAIL_FROM_ADDRESS` y `MAIL_FROM_NAME=AgroTraza`. El remitente de prueba `onboarding@resend.dev` está limitado a la dirección asociada a la cuenta de Resend. Para enviar a otros destinatarios, verifica un dominio remitente. Las cuentas de evaluación pueden quedar verificadas por el equipo tras confirmar la dirección de cada usuario. Con `MAIL_MAILER=log` el correo solo queda registrado.

## 6. Verificación posterior

1. Confirma que el despliegue activo coincide con el commit declarado.
2. Abre el dominio desde otro equipo y comprueba que la portada y `/up` responden. Inicia y cierra sesión.
3. Registra un riego con un operario asignado y vigente. Comprueba la consulta como propietario autorizado y la corrección con motivo como administrador.
4. Reinicia solo el servicio web y comprueba que el registro sigue en el historial. Ejecuta esta prueba antes de la ventana de evaluación.

## 7. Qué revisar si falla

| Síntoma                               | Comprobación                                                                                                     |
| ------------------------------------- | ---------------------------------------------------------------------------------------------------------------- |
| CI falla                              | Abre el paso fallido del commit en GitHub Actions y revisa la primera anotación.                                 |
| Error 500 o clave ausente             | Revisa `APP_KEY` y los registros del servicio web.                                                               |
| Pantalla en blanco o contenido mixto  | Comprueba que `APP_URL` y `ASSET_URL` usen el dominio HTTPS.                                                     |
| Error de conexión o tabla inexistente | Comprueba el servicio MySQL, sus referencias y el registro de migraciones.                                       |
| El correo no llega o el enlace da 403 | Revisa el envío en Resend, el remitente y la URL HTTPS. Solicita un enlace nuevo tras corregir la configuración. |

Referencias: [Railpack para PHP y Laravel](https://railpack.com/languages/php/), [Railway: paso previo al despliegue](https://docs.railway.com/deployments/pre-deploy-command).
