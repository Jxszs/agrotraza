# AgroTraza — implementación del MVP

Este documento describe el alcance, la puesta en marcha y las decisiones técnicas del MVP de trazabilidad agrícola construido sobre el starter kit Laravel + Vue (Inertia, TypeScript, Tailwind 4 y Fortify). Sobre ese MVP se incorporan etapas funcionales incrementales: la Etapa 1 (cultivos y ciclos) se detalla en la sección 11, las Etapas 2 a 5 en las secciones 12 a 15, la Etapa 7 (asistente de trazado del predio) en la sección 16, las dos modalidades de trazado en la sección 17 y el cierre del MVP (permisos por predio, padrón de operarios, corrección auditada y trazabilidad unificada) en la sección 19. La Etapa 6 (PWA/offline) continúa diferida; el modo plano 2D funciona sin servicios cartográficos externos.

## 1. Alcance implementado

- **Panel de control**: indicadores de predios, sectores, lotes y actividades, actividad reciente, distribución por tipo de actividad y estado del último respaldo.
- **Predios**: crear (sólo administrador), editar (administrador e ingeniero), consultar, desactivar (`DELETE` lógico), filtrar por nombre/propietario/ubicación y por estado. El propietario consulta y descarga la información de sus predios. La baja no elimina el historial.
- **Sectores**: crear, editar, eliminar (sólo sin lotes asociados), filtrar por predio.
- **Lotes**: crear, editar, cambiar estado (`disponible`, `en_produccion`, `mantenimiento`, `inactivo`), eliminar (sólo sin actividades), filtrar por predio, sector, estado y texto.
- **Actividades**: labores, tratamientos, inspecciones, cosechas y control de calidad, con responsable, operario, fecha, estado y observaciones.
- **Historial por lote**: cronología filtrable por lote, rango de fechas y tipo de actividad.
- **Auditoría**: registro centralizado de creación, edición, cambio de estado, eliminación, accesos, cierres de sesión e intentos fallidos, con usuario, fecha, IP y valores anteriores/nuevos.
- **Usuarios y roles**: `administrador`, `ingeniero` y `propietario`, con activación/desactivación de cuentas.
- **Respaldos**: copia física de la base SQLite en `storage/app/backups`, registro de fecha/responsable/estado, descarga del archivo y comando programable.
- **Reportes de trazabilidad**: filtros por lote, fechas y tipo, visualización paginada, exportación CSV compatible con Excel y vista imprimible para guardar como PDF.

Quedan fuera del MVP: IA, predicciones, machine learning, IoT, drones, cartografía avanzada, integraciones ERP, facturación, nómina, contabilidad y aplicaciones nativas.

## 2. Puesta en marcha

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed --force
npm run build
php artisan serve
```

En el entorno de desarrollo se usa Herd con el dominio `http://agrotraza.test/`. El `.env` y `.env.example` ya incluyen `APP_NAME="AgroTraza"` y `APP_URL=http://agrotraza.test`.

Para reiniciar la demostración desde cero:

```bash
php artisan migrate:fresh --seed --force
```

> Advertencia: `migrate:fresh` elimina y recrea la base; ejecutarlo en producción destruiría los datos reales.

### Usuarios de demostración

Para crear las cuentas de demostración, define `DEMO_PASSWORD` en el entorno antes de ejecutar el seeder. Si está vacía, se cargan únicamente los catálogos. Al ejecutar de nuevo el seeder con una contraseña configurada, se actualizan las credenciales de las cuentas de demostración.

| Correo                       | Rol                | Uso sugerido                                             |
| ---------------------------- | ------------------ | -------------------------------------------------------- |
| `admin@agrotraza.test`       | Administrador      | Gestión completa, usuarios, respaldos y auditoría        |
| `ingeniero@agrotraza.test`   | Ingeniero Agrónomo | Gestión operativa, auditoría y reportes                  |
| `propietario@agrotraza.test` | Propietario        | Sólo lectura de predios asignados (`Finca La Esperanza`) |

El registro público nuevo crea cuentas con rol `ingeniero`, para permitir la evaluación operativa. Posteriormente un administrador puede cambiar el rol desde **Usuarios**.

## 3. Roles y permisos

| Módulo                          | Administrador             | Ingeniero                        | Propietario                                |
| ------------------------------- | ------------------------- | -------------------------------- | ------------------------------------------ |
| Predios                         | Crear, editar, desactivar | Editar y desactivar los visibles | Ver y descargar CSV/impresión de los suyos |
| Sectores, lotes y actividades   | Lectura/escritura         | Lectura/escritura                | Sólo lectura de predios asignados          |
| Historial y reportes            | Sí                        | Sí                               | Sí, limitado a sus predios                 |
| Auditoría                       | Sí                        | Sí                               | No                                         |
| Usuarios y respaldos            | Sí                        | No                               | No                                         |
| Producción, recursos y reglas   | Lectura/escritura         | Lectura/escritura                | Sólo lectura                               |
| Mapa 2D de lotes                | Lectura/escritura         | Lectura/escritura                | Sólo lectura de lotes asignados            |
| Asistente de trazado del predio | Lectura/escritura         | Lectura/escritura                | Sólo lectura de predios asignados          |

La seguridad se aplica en servidor mediante el middleware `role` (`app/Http/Middleware/EnsureRole.php`) y los scopes `visiblesPara()` de los modelos. La interfaz oculta las acciones no permitidas, pero no es la única barrera.

Un propietario ve los predios donde `user_id` coincide con su cuenta o donde figura en `predio_usuario`. El campo `propietario` es informativo: nunca autoriza, porque dos cuentas pueden tener el mismo nombre. El detalle de predio vuelve a validar esa condición antes de renderizarse. El backfill histórico sólo creó asignaciones cuando el nombre del propietario era único; los casos ambiguos requieren asignación explícita desde el formulario de predio.

Las cuentas inactivas no pueden iniciar sesión: `FortifyServiceProvider::authenticateUsing()` bloquea el acceso y registra el evento como intento fallido. El contador de intentos lo maneja únicamente el middleware `throttle:login`; las acciones personalizadas de Fortify no duplican el conteo y un ingreso exitoso limpia la misma clave.

El padrón de `operarios` no crea cuentas de usuario: administra a quienes ejecutan las labores y su vigencia por predio y fecha. El registrador sigue siendo el usuario autenticado (`actividades.user_id`) y el responsable técnico se conserva en `responsable_id`.

## 4. Estructura jerárquica y trazabilidad

```text
Predio → Sector → Lote → Actividad
Predio → Sector → Lote → Área de cultivo → Ciclo de cultivo → Actividad (Etapa 1)
```

Cada actividad conserva tipo, fecha, responsable (usuario del sistema), operario, estado y observaciones. El historial y los reportes se ordenan cronológicamente y respetan el alcance del rol. La eliminación de sectores o lotes se bloquea cuando existen dependencias, para no romper la trazabilidad.

## 5. Auditoría

`App\Services\AuditService::registrar()` es el punto único de registro. Cada evento guarda:

- usuario (o `Sistema` para procesos automáticos),
- acción y entidad afectada con su identificador,
- valores anteriores y nuevos,
- dirección IP y fecha.

Los eventos de autenticación se registran desde `AppServiceProvider` usando los eventos `Login`, `Logout` y `Failed` de Laravel/Fortify. Las correcciones administrativas usan `AuditService::registrarCorreccion()`: guardan autor, motivo, lote, actividad y valores anterior/nuevo en la misma transacción que la modificación, de modo que no quede una corrección sin su auditoría.

## 6. Respaldos

`App\Services\BackupService` copia el archivo SQLite a `storage/app/private/backups/agrotraza_YYYY_MM_DD_HHMMSS.sqlite` (disco `local`) y crea un registro en la tabla `respaldos`.

- Generación manual: botón **Generar respaldo** en la pantalla de respaldos, o:

    ```bash
    php artisan agrotraza:backup
    ```

- Generación automática: `routes/console.php` programa el comando todos los días a las 02:00 con `withoutOverlapping()`. Para que se ejecute se requiere el cron del servidor:

    ```cron
    * * * * * cd /ruta/a/agrotraza && php artisan schedule:run >> /dev/null 2>&1
    ```

Cada intento, exitoso o fallido, queda auditado. Los archivos se pueden descargar desde la interfaz.

## 7. Reportes

- **Pantalla**: `GET /reportes` con filtros y paginación.
- **PDF**: `GET /reportes/imprimir` abre una vista Blade optimizada para impresión; el navegador permite **Guardar como PDF**. No se instaló una librería PDF externa.
- **Excel**: `GET /reportes/exportar-csv` genera un CSV con BOM UTF-8 y delimitador `;`, de modo que Excel abra los acentos correctamente. No se instaló una librería de hojas de cálculo.

Los filtros se conservan al exportar. Historial, reporte pantalla, CSV e impresión comparten `TrazabilidadService::consultar()`, por lo que usan los mismos filtros (predio, lote, ciclo, tipo, estado, rango de fechas, registrador y ejecutor), orden y visibilidad. Las columnas incluyen fecha/hora, ciclo, responsable, registrador, ejecutor, cantidad, unidad, resultado, estado y observaciones.

## 8. Decisiones técnicas

1. **Roles como cadenas exactas** (`administrador`, `ingeniero`, `propietario`) centralizados en `App\Support\Catalogos::ROLES`. Evitan migraciones adicionales para un catálogo estable.
2. **Respuestas Inertia uniformes**: los listados usan `{ data, links, meta }`, con `Presenters` para convertir modelos en arreglos livianos y `Selectores` para reutilizar listas de formularios.
3. **Notificaciones** mediante `Inertia::flash('toast', ...)`, ya soportado por el starter kit.
4. **Baja lógica de predios** mediante `activo = false`; sectores y lotes sí se eliminan físicamente cuando no tienen dependencias.
5. **CSV en lugar de XLSX** y **impresión del navegador en lugar de PDF nativo**: cubren el requisito sin agregar dependencias al MVP.
6. **Auditoría centralizada** para evitar lógica duplicada en cada controlador.
7. **Interfaz Vue con componentes compartidos** (`PageHeader`, `FormField`, `StatusBadge`, `Pagination`, `StatCard`, `EmptyState`) y estilos utilitarios `agro-*` en `resources/css/app.css`.

## 9. Validaciones ejecutadas

- `php artisan migrate --force` (migraciones incrementales `000001`–`000026`, sin `migrate:fresh`)
- `php artisan db:seed --class=UnidadMedidaSeeder --force`
- `php artisan db:seed --class=ReglaPlantacionSeeder --force`
- `php artisan route:list --except-vendor`
- `php artisan agrotraza:backup`
- `php artisan test` (139 pruebas, 982 aserciones tras el cierre del MVP de trazabilidad)
- `composer lint:check` (Pint)
- `php -d memory_limit=1G vendor/bin/phpstan analyse --memory-limit=1G --no-progress`
- `npm run types:check` (vue-tsc)
- `npm run build`

El comando `migrate:fresh --seed --force` continúa disponible en la sección 2 sólo como reinicio de demostración; **no se ejecutó** para incorporar las etapas 2 a 5 ni la 7. Las comprobaciones de migración se hicieron con `migrate --force` sobre la base existente, conservando los datos previos. La memo de PHPStan se eleva explícitamente a 1G porque el límite por defecto de 128M es insuficiente para el análisis completo.

## 10. Archivos principales

| Área                     | Archivos                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       |
| ------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Migraciones              | `database/migrations/2026_11_20_00000{1..7}_*.php`, `0000{8..11}_*.php` (Etapa 1), `0000{12..17}_*.php` (Etapas 2–3), `0000{18..19}_*.php` (Etapa 4), `0000{20..21}_*.php` (Etapa 5), `0000{22..26}_*.php` (Etapa 7), `2026_11_24_00000{1..7}_*.php` (cierre del MVP)                                                                                                                                                                                                                                                                                                          |
| Modelos                  | `app/Models/{Predio,Sector,Lote,Actividad,Auditoria,Respaldo,User}.php`, `app/Models/{Cultivo,AreaCultivo,CicloCultivo}.php` (Etapa 1), `app/Models/{UnidadMedida,EstimacionProduccion,ProduccionReal,Recurso,EstimacionRecurso,UsoRecurso}.php` (Etapas 2–3), `app/Models/{ReglaPlantacion,ReglaPlantacionAplicada}.php` (Etapa 4), `app/Models/{MapaLote,VersionMapaLote}.php` (Etapa 5), `app/Models/{MapaPredio,VersionMapaPredio,MapaSector,VersionMapaSector}.php` (Etapa 7), `app/Models/{Operario,OperarioPredio,ActividadArchivo,PredioUsuario}.php` (cierre del MVP) |
| Servicios                | `app/Services/{AuditService,BackupService,CicloCultivoService}.php`, `app/Services/{ProduccionService,RecursoService}.php`, `app/Services/ReglasPlantacionService.php`, `app/Services/{GeoJsonService,MapaLoteService,MapaEntidadService,TrazadoPredioService}.php` (Etapas 5 y 7), `app/Services/{TrazabilidadService,OperarioService,SuperficieService}.php` (cierre del MVP)                                                                                                                                                                                                |
| Controladores            | `app/Http/Controllers/*Controller.php`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         |
| Rutas                    | `routes/agrotraza.php`, `routes/web.php`, `routes/console.php`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                 |
| Catálogos y presentación | `app/Support/{Catalogos,Presenters,Selectores}.php`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            |
| Páginas Vue              | `resources/js/pages/agrotraza/**`, `resources/js/pages/Dashboard.vue`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                          |
| Navegación               | `resources/js/components/AppSidebar.vue`, `resources/js/components/NavMain.vue`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                |
| Reporte imprimible       | `resources/views/reportes/trazabilidad.blade.php`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                              |
| Datos demo               | `database/seeders/DatabaseSeeder.php`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                          |

## 11. Etapa 1 — cultivos, áreas y ciclos agrícolas

### Alcance incorporado

1. **Cultivos**: catálogo propio (nombre, nombre científico, variedad, descripción, estado y `informacion_adicional` en JSON). No se provee un catálogo agrícola universal ni se prescriben parámetros técnicos.
2. **Áreas de cultivo**: subdivisiones opcionales de un lote, con nombre único por lote y superficie opcional en hectáreas.
3. **Ciclos de cultivo**: cultivo + lote + área opcional + responsable + fechas + superficie + estado. Listado con filtros, alta, edición, detalle con actividades vinculadas, finalización y eliminación protegida.
4. **Actividades**: nuevo campo opcional `ciclo_id`, con selector filtrado por lote y enlace directo desde el detalle del ciclo.

### Migraciones incrementales

| Migración                                                 | Cambio                                                                   | Reversibilidad                                   |
| --------------------------------------------------------- | ------------------------------------------------------------------------ | ------------------------------------------------ |
| `2026_11_20_000008_create_cultivos_table.php`             | Crea `cultivos`                                                          | `dropIfExists('cultivos')`                       |
| `2026_11_20_000009_create_areas_cultivo_table.php`        | Crea `areas_cultivo` (FK a `lotes` con `restrictOnDelete`)               | `dropIfExists('areas_cultivo')`                  |
| `2026_11_20_000010_create_ciclos_cultivo_table.php`       | Crea `ciclos_cultivo` (FK a cultivos, lotes, áreas y usuarios)           | `dropIfExists('ciclos_cultivo')`                 |
| `2026_11_20_000011_add_ciclo_id_to_actividades_table.php` | Añade `actividades.ciclo_id` nullable con FK `restrictOnDelete` e índice | Elimina la clave foránea, el índice y la columna |

Antes de migrar se creó el respaldo de seguridad `backups/agrotraza_2026_11_20_144153.sqlite`. El `up` y el `down` de las cuatro migraciones se probaron sobre una copia de la base real: las 6 actividades existentes se conservaron y las tablas nuevas desaparecieron al revertir. No se ejecutó `migrate:fresh`, no se eliminaron tablas existentes ni se modificaron datos previos.

### Reglas de negocio centralizadas

`App\Services\CicloCultivoService` concentra la validación y las operaciones multitabla en transacciones:

- Las fechas de plantación, cosecha estimada y finalización no pueden ser anteriores al inicio; la cosecha estimada no puede ser anterior a la plantación.
- Sólo se pueden iniciar ciclos con cultivos en estado `activo`.
- Un ciclo pertenece a un lote y, si se indica un área, ésta debe pertenecer a ese lote.
- Estado `planificado`/`en_curso` = ciclo activo. Los ciclos `finalizado`, `cancelado` y `cosechado` conservan el historial pero dejan de ocupar superficie.
- Para periodos solapados, la superficie disponible es el mínimo entre la libre en el lote y la libre en el área; el ciclo debe caber en ese mínimo. Un ciclo sin fecha de finalización se considera abierto y solapa con cualquier periodo posterior.
- Si el lote y el área no tienen superficie registrada no hay restricción numérica: **limitación documentada**, se recomienda cargar la superficie antes de planificar cultivos simultáneos.
- Finalizar un ciclo asigna la fecha de finalización y libera la superficie; no se puede finalizar dos veces.
- No se elimina un ciclo con actividades, ni un área con ciclos, ni un cultivo con ciclos, ni un lote con áreas o ciclos. Estas protecciones preservan la trazabilidad.

### Roles, visibilidad y auditoría

- `administrador` e `ingeniero`: gestión completa de cultivos, áreas y ciclos (middleware `role` en servidor).
- `propietario`: sólo lectura, limitada por los scopes `visiblesPara()` de `AreaCultivo`, `CicloCultivo`, `Actividad` y los modelos existentes. Se añadieron comprobaciones de scope en editar/actualizar/eliminar actividad.
- La navegación incorpora el grupo **Cultivos** con Cultivos, Áreas de cultivo y Ciclos de cultivo; los botones de escritura se ocultan según el rol.
- Toda escritura relevante pasa por `AuditService::registrar()`, usando las entidades `Cultivo`, `AreaCultivo` y `Ciclo`.

### Supuestos y etapas pendientes

- La unidad de superficie es la hectárea, coherente con predios y lotes del MVP.
- Los cultivos y sus datos adicionales se introducen manualmente; el JSON de `informacion_adicional` permite configuraciones propias sin imponer valores universales.
- Esta etapa se validó primero; sobre ella se construyeron las Etapas 2 a 5 descritas más abajo.
- La Etapa 6 (PWA/offline y sincronización) queda para el final.

## 12. Etapa 2 — producción estimada y real

### Alcance incorporado

1. **Unidades configurables**: catálogo `unidades_medida` con `nombre`, `simbolo`, `tipo` (`masa`, `volumen`, `unidad`), `factor_base` y `activo`. Las unidades base son `kg`, `L` y `und`. `UnidadMedidaSeeder` carga esas definiciones; el usuario puede crear otras sin alterar el código.
2. **Estimaciones de producción**: para cada ciclo se registra superficie (ha), rendimiento esperado, unidad, factor de conversión, producción estimada y producción normalizada a la unidad base. La operación es `superficie × rendimiento`, centralizada en `ProduccionService`.
3. **Producción real**: se permiten cosechas parciales por ciclo con fecha, unidad, cantidad y valor normalizado. No se sobrescribe ningún registro: cada entrega es un registro nuevo.
4. **Comparación segura**: estimado y real se comparan sólo cuando pertenecen al mismo tipo de unidad. Si un ciclo mezcla `kg` con `L` u `und`, la pantalla marca la comparación como no comparable en lugar de sumar valores.
5. **Historial inmutable**: una nueva estimación crea una fila nueva y nunca modifica una anterior. Cada estimación conserva el `factor_base` vigente al momento del cálculo, de modo que cambiar una unidad no reescribe el pasado.
6. **Auditoría**: creación de estimaciones y producciones reales se registra con `AuditService`.

### Migraciones incrementales

| Migración                                                    | Cambio                                   | Reversibilidad                            |
| ------------------------------------------------------------ | ---------------------------------------- | ----------------------------------------- |
| `2026_11_20_000012_create_unidades_medida_table.php`         | Crea `unidades_medida` con símbolo único | `dropIfExists('unidades_medida')`         |
| `2026_11_20_000013_create_estimaciones_produccion_table.php` | Crea snapshots de estimación por ciclo   | `dropIfExists('estimaciones_produccion')` |
| `2026_11_20_000014_create_producciones_reales_table.php`     | Crea cosechas parciales por ciclo        | `dropIfExists('producciones_reales')`     |

No se ejecutó `migrate:fresh`; las tres migraciones se aplicaron con `php artisan migrate --force`.

### Decisiones y límites

- No hay modelos predictivos, tendencias, aprendizaje automático ni recomendaciones de rendimiento. El usuario introduce el rendimiento esperado.
- No se convierten unidades de tipos distintos: la validación exige que la unidad elegida sea del mismo tipo que la del recurso o la comparación implicada.
- Las conversiones se calculan en Laravel, nunca en Vue, para que API, formularios y reportes usen la misma regla.

## 13. Etapa 3 — estimación y uso de recursos

### Alcance incorporado

1. **Catálogo de recursos**: `recursos` con categoría configurable (`semilla`, `fertilizante`, `agroquímico`, `mano de obra`, `agua`, `maquinaria`, `otro`), unidad de medida y dosis opcional introducida por el usuario. La dosis no se presenta como recomendación agronómica certificada.
2. **Estimación por ciclo**: `RecursoService` calcula `cantidad estimada = superficie × dosis`, conservando superficie, dosis, unidad, factor y cantidad base en `estimaciones_recurso`.
3. **Uso real**: `usos_recurso` registra consumos parciales por ciclo y recurso con fecha y cantidad normalizada.
4. **Estimado vs. usado**: la planificación muestra ambas cantidades, el porcentaje de uso y la diferencia, siempre dentro del mismo tipo de unidad. Un cambio de unidad posterior no altera los snapshots históricos.
5. **Interfaz**: catálogo en **Recursos**, planificación por ciclo en **Recursos → Planificación**, con formularios separados para estimar y registrar uso.

### Migraciones incrementales

| Migración                                                 | Cambio                                           | Reversibilidad                         |
| --------------------------------------------------------- | ------------------------------------------------ | -------------------------------------- |
| `2026_11_20_000015_create_recursos_table.php`             | Crea catálogo de recursos                        | `dropIfExists('recursos')`             |
| `2026_11_20_000016_create_estimaciones_recurso_table.php` | Crea snapshots de estimación por ciclo y recurso | `dropIfExists('estimaciones_recurso')` |
| `2026_11_20_000017_create_usos_recurso_table.php`         | Crea consumos reales por ciclo y recurso         | `dropIfExists('usos_recurso')`         |

### Decisiones y límites

- `RecursoService` concentra cálculo, validación de tipo de unidad, normalización y comparación. Los controladores sólo validan la entrada y presentan resultados.
- No se sugieren dosis ni se validan prácticas agronómicas. El campo `dosis_referencia` es una referencia cargada por el usuario, no un valor del sistema.
- No se permite mezclar masa y volumen; cada comparación usa la unidad base correspondiente (`kg`, `L` o `und`).

## 14. Etapa 4 — reglas de plantación configurables

### Alcance incorporado

1. **Catálogo de reglas**: `reglas_plantacion` con tipo, nombre, descripción, severidad, parámetros JSON y estado activo/inactivo.
2. **Tipos implementados**: `cronologia`, `superficie_minima`, `superficie_maxima`, `duracion_minima`, `duracion_maxima` y `requiere_responsable`.
3. **Severidades**: `error` bloquea el guardado del ciclo y devuelve el mensaje en el campo correspondiente; `advertencia` permite guardar y muestra un toast de advertencia con todos los mensajes.
4. **Validación centralizada**: `ReglasPlantacionService::validar()` se ejecuta en `CicloCultivoService` tanto al crear como al actualizar un ciclo. Las comprobaciones dependen de los datos que el usuario reporta; el servicio no inventa fechas ni superficies.
5. **Historial de aplicación**: `reglas_plantacion_aplicadas` guarda, por cada guardado de ciclo, tipo, nombre, severidad, resultado, mensaje, parámetros, valores evaluados, usuario y fecha. La configuración se snapshot, de modo que editar una regla después no cambia lo registrado en ciclos anteriores.
6. **Protecciones**: no se elimina una regla que ya fue aplicada; se desactiva en su lugar. Tampoco se elimina un ciclo con reglas aplicadas.
7. **Interfaz**: catálogo en **Cultivos → Reglas de plantación**, panel de reglas activas en el formulario de ciclo e historial en el detalle del ciclo.

### Migraciones y semilla

| Migración                                                        | Cambio                       | Reversibilidad                                |
| ---------------------------------------------------------------- | ---------------------------- | --------------------------------------------- |
| `2026_11_20_000018_create_reglas_plantacion_table.php`           | Crea catálogo de reglas      | `dropIfExists('reglas_plantacion')`           |
| `2026_11_20_000019_create_reglas_plantacion_aplicadas_table.php` | Crea historial de aplicación | `dropIfExists('reglas_plantacion_aplicadas')` |

`ReglaPlantacionSeeder` cargó únicamente dos reglas estructurales: `cronologia` como error y `requiere_responsable` como advertencia. **No se cargan umbrales numéricos predeterminados**; el administrador decide si crea reglas de superficie o duración y qué valores usar. El seeder se ejecuta desde `DatabaseSeeder` y también puede ejecutarse de forma aislada.

### Decisiones y límites

- Las reglas son comprobaciones operativas definidas por la organización, no certificaciones agronómicas.
- Una regla sin parámetro numérico se marca como `omitida` en vez de aplicar un valor implícito.
- Los errores se registran en auditoría como `Rechazó ciclo por reglas de plantación`; los guardados correctos registran `Aplicó reglas de plantación`.

## 15. Etapa 5 — mapa 2D manual por lote

### Alcance incorporado

1. **Editor manual**: ruta `GET /lotes/{lote}/mapa`, accesible desde la acción **Mapa manual** del listado de lotes. Usa Leaflet y Leaflet.draw para dibujar polígonos, rectángulos, líneas y puntos sobre mapa base de OpenStreetMap.
2. **Persistencia validada**: el dibujo se serializa a GeoJSON y se envía como texto. `MapaLoteService` valida que sea una `FeatureCollection`, que cada elemento sea una `Feature` y que las geometrías sean `Polygon`, `LineString` o `Point` con coordenadas dentro de rangos válidos. Se guarda tanto el JSON validado en columna `json` como el texto original en `geojson_crudo`.
3. **Historial de geometría**: cada cambio de geometría crea una versión inmutable con el GeoJSON anterior, número de versión, motivo y usuario. Al eliminar el mapa, las versiones conservan el GeoJSON con `mapa_lote_id = null`.
4. **Sin efecto sobre superficie**: el módulo sólo lectura la superficie registrada del lote para mostrarla como referencia. Nunca calcula área a partir del dibujo ni modifica `lotes.superficie`.
5. **Roles**: administrador e ingeniero pueden dibujar, editar y eliminar; propietario puede consultar el mapa de sus lotes visibles.
6. **Auditoría**: registro, actualización y eliminación del mapa pasan por `AuditService`.

### Migraciones

| Migración                                                | Cambio                                     | Reversibilidad                        |
| -------------------------------------------------------- | ------------------------------------------ | ------------------------------------- |
| `2026_11_20_000020_create_mapas_lote_table.php`          | Crea `mapas_lote`, un mapa por lote        | `dropIfExists('mapas_lote')`          |
| `2026_11_20_000021_create_versiones_mapa_lote_table.php` | Crea `versiones_mapa_lote` con FK nullable | `dropIfExists('versiones_mapa_lote')` |

Se instalaron las dependencias `leaflet`, `leaflet-draw`, `@types/leaflet` y `@types/leaflet-draw`. No se agregaron extensiones espaciales a PHP ni a la base de datos: no hay columnas `geometry`, índices GiST ni funciones PostGIS.

### Decisiones y límites

- El dibujo es una referencia visual manual; no es una medición catastral ni certificada. Los tooltips de área de Leaflet.draw se desactivan (`showArea: false`) porque `leaflet-draw@1.0.4` tiene una asignación a `type` sin declarar en `readableArea()` que falla bajo los módulos ES estrictos de Vite, y porque el sistema no debe mostrar áreas calculadas automáticamente.
- El mapa base requiere conexión a OpenStreetMap. El trabajo offline queda para la Etapa 6 y, cuando se implemente, deberá cachear teselas o prever una alternativa local.
- La jerarquía no cambia: `Predio → Sector → Lote → Área de cultivo → Ciclo de cultivo → Actividades`.

## 16. Etapa 7 — asistente integrado de trazado del predio

### Alcance incorporado

1. **Alta y edición con un solo asistente**: `GET /predios/create` y `GET /predios/{predio}/edit` renderizan `agrotraza/Predios/Form` con datos generales, perímetro, sectores, lotes, vista previa e historial de geometrías.
2. **Perímetro manual**: el usuario dibuja el límite del predio sobre OpenStreetMap con Leaflet.draw. Su superficie declarada se conserva tal como se captura; el dibujo nunca la sobrescribe.
3. **Subdivisión calculada**: sectores y lotes se dibujan como polígonos y sus superficies en hectáreas se estiman desde la geometría con `GeoJsonService`. Son valores de referencia, no mediciones catastrales ni certificadas.
4. **Contención estricta en servidor**: cada sector debe quedar dentro del perímetro; cada lote dentro de su sector y del perímetro. `GeoJsonService::contienePoligono()` comprueba vértices y puntos medios de los lados. La validación del navegador es sólo una ayuda visual; la autoridad es Laravel.
5. **Guardado atómico**: `TrazadoPredioService` ejecuta predio, geometrías, sectores, lotes, superficies estimadas y auditoría en una sola transacción. Cualquier error deja la base sin cambios.
6. **Historial de geometrías**: `mapas_predio`, `mapas_sector` y `mapas_lote` guardan la geometría vigente; `versiones_mapa_predio`, `versiones_mapa_sector` y `versiones_mapa_lote` conservan versiones inmutables con motivo y usuario. Las versiones se crean cuando cambia la geometría, no cuando cambian nombres u otros metadatos.
7. **Protección del historial**: al editar, las entidades existentes se identifican por `id`. El asistente nunca elimina sectores ni lotes: los que no aparecen en el trazado conservan su registro y se gestionan en los módulos originales. Si se omite un lote con actividades, áreas de cultivo o ciclos —o un sector que los contiene— el guardado se bloquea. Las geometrías anteriores siguen disponibles en el historial.
8. **Reutilización del editor de lotes**: el asistente usa `mapas_lote` y `MapaLoteService` con versión inicial activada. El editor manual independiente (`/lotes/{lote}/mapa`) mantiene su comportamiento original: no crea versión al registrar la primera geometría y nunca modifica `lotes.superficie`.

### Migraciones incrementales

| Migración                                                  | Cambio                               | Reversibilidad                          |
| ---------------------------------------------------------- | ------------------------------------ | --------------------------------------- |
| `2026_11_20_000022_add_superficie_to_sectores_table.php`   | Añade `sectores.superficie` nullable | Elimina la columna                      |
| `2026_11_20_000023_create_mapas_predio_table.php`          | Crea geometría vigente del predio    | `dropIfExists('mapas_predio')`          |
| `2026_11_20_000024_create_versiones_mapa_predio_table.php` | Crea historial del perímetro         | `dropIfExists('versiones_mapa_predio')` |
| `2026_11_20_000025_create_mapas_sector_table.php`          | Crea geometría vigente del sector    | `dropIfExists('mapas_sector')`          |
| `2026_11_20_000026_create_versiones_mapa_sector_table.php` | Crea historial del sector            | `dropIfExists('versiones_mapa_sector')` |

Se aplicaron con `php artisan migrate --force` sobre la base existente, sin `migrate:fresh`, sin borrar tablas ni datos previos.

### Decisiones y límites

- La superficie del predio sigue siendo un dato manual del usuario; sólo las subdivisiones obtienen superficies estimadas desde sus polígonos.
- El asistente no da de baja entidades por omisión: alta, edición y baja de sectores y lotes siguen en sus módulos existentes. Así se evita perder registros que aún no tienen geometría dibujada.
- Las estimaciones usan un cálculo esférico simple en PHP. No se agregaron PostGIS, columnas `geometry` ni índices espaciales.
- Se exigen identificadores/claves únicos por geometría y nombres únicos de sectores por predio y de lotes por sector; un `id` referenciado debe pertenecer al predio que se edita.
- El asistente sólo admite polígonos. Se mantiene `showArea: false` en Leaflet.draw por el fallo conocido de `leaflet-draw@1.0.4` con módulos ES estrictos y para no presentar áreas como mediciones oficiales.
- Administrador e ingeniero pueden usar el asistente; el propietario conserva acceso de sólo lectura. No se creó el rol `Operario agrícola`.
- Las superficies estimadas calculadas por el asistente se guardan en `sectores.superficie` y `lotes.superficie` con auditoría. El editor manual de mapas de lotes no realiza esa mutación.

## 17. Modalidades geográfica y plano 2D

### Contrato único

Ambas modalidades producen el mismo `FeatureCollection`. La metadata del sobre describe el sistema de coordenadas:

```json
{
    "type": "FeatureCollection",
    "metadata": {
        "modalidad": "plano",
        "crs": "local-m",
        "unidad": "m",
        "proveedor": null,
        "escala_visual": { "px_por_m": 2 }
    },
    "features": []
}
```

- `modalidad`: `geografico` o `plano`; `crs`: `CRS84` o `local-m`.
- Un GeoJSON sin metadata se interpreta como `geografico`/`CRS84` para conservar los trazados históricos.
- Todas las geometrías del sobre comparten un único CRS; un `crs` distinto en una Feature se rechaza en servidor.
- `escala_visual` es estado de vista: no altera coordenadas y no genera versiones. La huella incluye `modalidad` y `crs`, pero no la escala.
- `area_ha` enviado por el cliente es informativo: `GeoJsonService` recalcula y sobrescribe el valor en servidor.

### Modo geográfico

`SuperficieGeografica.vue` carga Leaflet y Leaflet.draw de forma diferida, dibuja sobre teselas (OSM por defecto, URL configurable) y permite editar y eliminar polígonos. Mantiene `showArea: false` y el _shim_ `leaflet-draw-compat.ts` antes de la importación de `leaflet-draw`. El cálculo de área sigue siendo esférico sobre `CRS84`.

### Modo plano 2D

`SuperficiePlano2D.vue` trabaja en coordenadas métricas (`[x_m, y_m]`) sin servicios externos: cuadrícula en metros, escala real, zoom centrado en el cursor, pan, selección, arrastre de vértices, longitudes de lados (el lado de cierre se calcula), deshacer/rehacer y área calculada con la fórmula del zapato. No inventa rumbos: para cambiar una longitud se mueve el vértice siguiente conservando la dirección; para ajustar ángulos se arrastran vértices.

### Cambio de modalidad

Antes del primer guardado se puede alternar libremente entre modos (se descarta el dibujo actual previa confirmación porque las unidades son incompatibles). Después de guardar, la modalidad queda fijada: cambiarla exige un reinicio explícito con confirmación; sectores, lotes y su historial se conservan y el asistente exige dibujar un nuevo perímetro antes de guardar.

### Protecciones

- `geojsonActual()` reconstruye todas las Features almacenadas, incluidos mapas de lotes del editor clásico con más de una geometría, asignando claves sufijadas para evitar colisiones.
- Las capas GeoJSON se aplanan y se reconstruyen desde la geometría viva antes de serializar, evitando la pérdida de trazados al reabrir o editar.
- "Sin trazado" envía `geojson: ''`, que es el único valor que el backend acepta para guardar sin geometría.
- `/lotes/{lote}/mapa` detecta geometrías `local-m`: no inicializa Leaflet, desactiva el guardado y enlaza al asistente del predio, para no interpretar metros como latitud/longitud.
- El editor independiente conserva su regla original de no crear versión en la primera geometría.

No se crearon tablas ni migraciones nuevas: la metadata vive en el JSON existente de `mapas_*` y `versiones_mapa_*`.

## 18. Estado actual y pendientes

- Etapas 1 a 5, 7 y cierre del MVP de trazabilidad implementadas y verificadas sobre la base existente con migraciones incrementales reversibles.
- No se ejecutó `migrate:fresh`, no se eliminaron tablas existentes y no se reemplazó la base de datos. Las siete migraciones nuevas se aplicaron con `php artisan migrate --force`.
- No se creó una cuenta con rol `Operario agrícola`: los roles vigentes siguen siendo `administrador`, `ingeniero` y `propietario`. Quien ejecuta la labor se registra en el padrón de `operarios`, sin credenciales de acceso.
- No hay predicciones, modelos de IA ni recomendaciones agronómicas certificadas. La superficie del predio se captura manualmente; las superficies de sectores y lotes del asistente son estimaciones calculadas desde los polígonos dibujados.
- La Etapa 6 (PWA/offline, caché y sincronización) queda diferida hasta nueva validación.
- `npm run check` reporta diferencias de formato en 49 archivos del repositorio, la mayoría ajenos a este cierre. No se aplicó `npm run check --fix` para no reescribir trabajo existente sin relación con el MVP.
- Verificación final: `composer test` pasa completo (Pint, PHPStan con `--memory-limit=1G` y 139 pruebas / 982 aserciones). También pasaron `npm run types:check` y `npm run build`.

## 19. Cierre del MVP — trazabilidad operativa

### Alcance incorporado

1. **Roles y visibilidad por predio**: sólo `administrador` crea predios; `ingeniero` edita, cambia estado y desactiva los predios visibles; `propietario` sólo consulta y descarga CSV/impresión de los suyos. La interfaz oculta "Nuevo predio" y las acciones de escritura según el rol, y el servidor aplica la misma regla con middleware `role`, `Predio::visiblesPara()` y `Actividad::visiblesPara()`. El propietario ve sus predios por `user_id` o por asignación en `predio_usuario`; la coincidencia de texto en `propietario` no autoriza, para evitar que dos cuentas homónimas accedan al mismo terreno.
2. **Padrón de operarios**: `/operarios` administra ejecutores sin cuenta. Cada operario tiene vigencia por predio y rango de fechas en `operario_predio`; no se puede seleccionar un ejecutor inactivo ni fuera de vigencia en la fecha del evento.
3. **Registro de labores**: el formulario de actividades captura hora, ciclo, ejecutor, cantidad, unidad y resultado. El riego exige cantidad y unidad; `operario` conserva la etiqueta histórica y `operario_id` referencia al padrón.
4. **Corrección administrativa**: `PATCH /actividades/{actividad}/corregir` está restringido a `administrador`, exige motivo y guarda `evaluado_por_id`. `TrazabilidadService::corregir()` ejecuta cambio y auditoría en una sola transacción.
5. **Auditoría trazable**: `AuditService::registrarCorreccion()` registra autor, motivo, actividad, lote y valores anteriores/nuevos. El registrador original (`user_id`) no se sobrescribe.
6. **Consulta única**: historial, reporte de pantalla, CSV e impresión usan `TrazabilidadService::consultar()` con los mismos filtros, orden y reglas de visibilidad.
7. **Exportación**: CSV con BOM UTF-8 y separador `;` para Excel; PDF es una vista Blade imprimible. No se agregaron librerías de PDF/XLSX.
8. **Ciclos por temporada**: `temporada` permite repetir el mismo cultivo en años distintos sin borrar el ciclo anterior.
9. **Superficies**: `SuperficieService` impide que la suma de sectores supere la del predio y que la suma de lotes supere la de su sector.
10. **Autenticación**: `throttle:login` es el único contador de intentos fallidos. Las acciones personalizadas de Fortify no duplican el conteo y un ingreso exitoso limpia la misma clave de rate limiting.

### Migraciones incrementales

| Migración                                                        | Cambio                                                              | Reversibilidad                       |
| ---------------------------------------------------------------- | ------------------------------------------------------------------- | ------------------------------------ |
| `2026_11_24_000001_create_operarios_table.php`                   | Padrón de ejecutores sin cuenta                                     | `dropIfExists('operarios')`          |
| `2026_11_24_000002_create_operario_predio_table.php`             | Vigencia por predio y fecha                                         | `dropIfExists('operario_predio')`    |
| `2026_11_24_000003_add_evento_fields_to_actividades_table.php`   | Hora, ejecutor, cantidad, unidad, resultado y evaluador             | Elimina las columnas                 |
| `2026_11_24_000004_create_actividad_archivos_table.php`          | Adjuntos de actividades                                             | `dropIfExists('actividad_archivos')` |
| `2026_11_24_000005_add_contexto_to_auditorias_table.php`         | Autor de corrección, lote, actividad, motivo y valores              | Elimina las columnas                 |
| `2026_11_24_000006_create_predio_usuario_table.php`              | Asignación opcional de propietarios a predios                       | `dropIfExists('predio_usuario')`     |
| `2026_11_24_000007_add_temporada_to_ciclos_cultivo_table.php`    | Temporada por ciclo                                                 | Elimina la columna                   |
| `2026_11_24_000008_backfill_predio_usuario_from_propietario.php` | Pasa a `predio_usuario` sólo los dueños históricos con nombre único | Elimina esas asignaciones            |

### Prueba integral

`tests/Feature/Agrotraza/MvpTrazabilidadTest.php` cubre el recorrido completo con dos predios y dos dueños:

- el ingeniero registra un riego con ejecutor vigente;
- cada dueño ve y exporta únicamente las actividades de su predio en historial, CSV e impresión;
- un administrador corrige el ejecutor con motivo, sin cambiar el registrador original;
- la auditoría conserva valor anterior, valor nuevo, autor, lote y actividad;
- el historial refleja la corrección;
- se rechazan correcciones sin motivo, ejecutores fuera de vigencia, riegos sin cantidad/unidad y superficies que exceden el predio o el sector;
- un login exitoso limpia el contador compartido de intentos fallidos;
- un mismo cultivo puede repetirse en otra temporada;
- dos propietarios homónimos no comparten acceso: el predio de uno es invisible para el otro en detalle, historial y CSV, aunque el texto de `propietario` sea idéntico;
- la matriz de roles de predios: el administrador crea, el ingeniero gestiona predios existentes (y sólo los asignados si tiene asignaciones), y el propietario ve, descarga CSV e imprime reportes de sus predios sin poder crear, editar ni desactivar.

### Demostración guiada

1. Ingresar como `administrador` y crear un predio desde `/predios` con el botón "Nuevo predio".
2. Ingresar como `ingeniero`: verificar que no aparece "Nuevo predio", pero sí Editar, cambiar estado y desactivar en los predios visibles.
3. Ingresar como `propietario`: verificar que sólo aparecen Ver, Descargar CSV, Ver reporte e Imprimir para sus predios.
4. Como `ingeniero`, abrir `/actividades/create`; elegir predio/lote, fecha, hora, operario vigente, cantidad, unidad y tipo `riego`.
5. Como propietario, revisar `/historial`; verificar que no aparecen actividades del otro predio.
6. Desde `/predios/{id}` o `/reportes`, exportar CSV y usar "Imprimir"; comprobar que las columnas y los filtros coinciden con el historial.
7. Como `administrador`, abrir la actividad desde el historial y corregir el ejecutor indicando el motivo.
8. Revisar `/auditorias`: la corrección debe mostrar autor, motivo, lote, actividad y valores anterior/nuevo.
9. Volver a `/historial`: el ejecutor corregido debe aparecer sin que cambie "Registrado por".
10. Opcional: en `/operarios` crear un ejecutor y asignar su vigencia; en `/ciclos` registrar el mismo cultivo en otra temporada.
