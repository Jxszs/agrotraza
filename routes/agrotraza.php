<?php

use App\Http\Controllers\ActividadController;
use App\Http\Controllers\AreaCultivoController;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\CicloController;
use App\Http\Controllers\CultivoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EstimacionProduccionController;
use App\Http\Controllers\EstimacionRecursoController;
use App\Http\Controllers\HistorialController;
use App\Http\Controllers\LoteController;
use App\Http\Controllers\MapaLoteController;
use App\Http\Controllers\OperarioController;
use App\Http\Controllers\PlanificacionRecursoController;
use App\Http\Controllers\PredioController;
use App\Http\Controllers\ProduccionController;
use App\Http\Controllers\ProduccionRealController;
use App\Http\Controllers\RecursoController;
use App\Http\Controllers\ReglaPlantacionController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\RespaldoController;
use App\Http\Controllers\SectorController;
use App\Http\Controllers\UnidadMedidaController;
use App\Http\Controllers\UsoRecursoController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
 * Módulos del MVP de AgroTraza.
 * Lectura para todos los roles autenticados; escritura sólo para
 * administrador e ingeniero; administración y respaldos sólo administrador.
 */
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Predios
    Route::get('predios', [PredioController::class, 'index'])->name('predios.index');
    Route::get('predios/create', [PredioController::class, 'create'])
        ->middleware('role:administrador')->name('predios.create');
    Route::post('predios', [PredioController::class, 'store'])
        ->middleware('role:administrador')->name('predios.store');
    Route::get('predios/{predio}', [PredioController::class, 'show'])->name('predios.show');
    Route::get('predios/{predio}/edit', [PredioController::class, 'edit'])
        ->middleware('role:administrador,ingeniero')->name('predios.edit');
    Route::patch('predios/{predio}/estado', [PredioController::class, 'cambiarEstado'])
        ->middleware('role:administrador,ingeniero')->name('predios.estado');
    Route::match(['put', 'patch'], 'predios/{predio}', [PredioController::class, 'update'])
        ->middleware('role:administrador,ingeniero')->name('predios.update');
    Route::delete('predios/{predio}', [PredioController::class, 'destroy'])
        ->middleware('role:administrador,ingeniero')->name('predios.destroy');

    // Sectores
    Route::get('sectores', [SectorController::class, 'index'])->name('sectores.index');
    Route::get('sectores/create', [SectorController::class, 'create'])
        ->middleware('role:administrador,ingeniero')->name('sectores.create');
    Route::post('sectores', [SectorController::class, 'store'])
        ->middleware('role:administrador,ingeniero')->name('sectores.store');
    Route::get('sectores/{sector}/edit', [SectorController::class, 'edit'])
        ->middleware('role:administrador,ingeniero')->name('sectores.edit');
    Route::match(['put', 'patch'], 'sectores/{sector}', [SectorController::class, 'update'])
        ->middleware('role:administrador,ingeniero')->name('sectores.update');
    Route::delete('sectores/{sector}', [SectorController::class, 'destroy'])
        ->middleware('role:administrador,ingeniero')->name('sectores.destroy');

    // Lotes
    Route::get('lotes', [LoteController::class, 'index'])->name('lotes.index');
    Route::get('lotes/create', [LoteController::class, 'create'])
        ->middleware('role:administrador,ingeniero')->name('lotes.create');
    Route::post('lotes', [LoteController::class, 'store'])
        ->middleware('role:administrador,ingeniero')->name('lotes.store');
    // Mapa manual del lote: GeoJSON validado, sin modificar la superficie original.
    Route::get('lotes/{lote}/mapa', [MapaLoteController::class, 'index'])->name('lotes.mapa.index');
    Route::match(['put', 'patch'], 'lotes/{lote}/mapa', [MapaLoteController::class, 'guardar'])
        ->middleware('role:administrador,ingeniero')->name('lotes.mapa.guardar');
    Route::delete('lotes/{lote}/mapa', [MapaLoteController::class, 'eliminar'])
        ->middleware('role:administrador,ingeniero')->name('lotes.mapa.eliminar');

    Route::get('lotes/{lote}/edit', [LoteController::class, 'edit'])
        ->middleware('role:administrador,ingeniero')->name('lotes.edit');
    Route::patch('lotes/{lote}/estado', [LoteController::class, 'cambiarEstado'])
        ->middleware('role:administrador,ingeniero')->name('lotes.estado');
    Route::match(['put', 'patch'], 'lotes/{lote}', [LoteController::class, 'update'])
        ->middleware('role:administrador,ingeniero')->name('lotes.update');
    Route::delete('lotes/{lote}', [LoteController::class, 'destroy'])
        ->middleware('role:administrador,ingeniero')->name('lotes.destroy');

    // Cultivos y áreas de cultivo
    Route::get('cultivos', [CultivoController::class, 'index'])->name('cultivos.index');
    Route::get('cultivos/create', [CultivoController::class, 'create'])
        ->middleware('role:administrador,ingeniero')->name('cultivos.create');
    Route::post('cultivos', [CultivoController::class, 'store'])
        ->middleware('role:administrador,ingeniero')->name('cultivos.store');
    Route::get('cultivos/{cultivo}/edit', [CultivoController::class, 'edit'])
        ->middleware('role:administrador,ingeniero')->name('cultivos.edit');
    Route::patch('cultivos/{cultivo}/estado', [CultivoController::class, 'cambiarEstado'])
        ->middleware('role:administrador,ingeniero')->name('cultivos.estado');
    Route::match(['put', 'patch'], 'cultivos/{cultivo}', [CultivoController::class, 'update'])
        ->middleware('role:administrador,ingeniero')->name('cultivos.update');
    Route::delete('cultivos/{cultivo}', [CultivoController::class, 'destroy'])
        ->middleware('role:administrador,ingeniero')->name('cultivos.destroy');

    Route::get('areas-cultivo', [AreaCultivoController::class, 'index'])->name('areas.index');
    Route::get('areas-cultivo/create', [AreaCultivoController::class, 'create'])
        ->middleware('role:administrador,ingeniero')->name('areas.create');
    Route::post('areas-cultivo', [AreaCultivoController::class, 'store'])
        ->middleware('role:administrador,ingeniero')->name('areas.store');
    Route::get('areas-cultivo/{area}/edit', [AreaCultivoController::class, 'edit'])
        ->middleware('role:administrador,ingeniero')->name('areas.edit');
    Route::match(['put', 'patch'], 'areas-cultivo/{area}', [AreaCultivoController::class, 'update'])
        ->middleware('role:administrador,ingeniero')->name('areas.update');
    Route::delete('areas-cultivo/{area}', [AreaCultivoController::class, 'destroy'])
        ->middleware('role:administrador,ingeniero')->name('areas.destroy');

    // Ciclos agrícolas
    Route::get('ciclos', [CicloController::class, 'index'])->name('ciclos.index');
    Route::get('ciclos/create', [CicloController::class, 'create'])
        ->middleware('role:administrador,ingeniero')->name('ciclos.create');
    Route::post('ciclos', [CicloController::class, 'store'])
        ->middleware('role:administrador,ingeniero')->name('ciclos.store');
    Route::get('ciclos/{ciclo}', [CicloController::class, 'show'])->name('ciclos.show');
    Route::get('ciclos/{ciclo}/edit', [CicloController::class, 'edit'])
        ->middleware('role:administrador,ingeniero')->name('ciclos.edit');
    Route::match(['put', 'patch'], 'ciclos/{ciclo}', [CicloController::class, 'update'])
        ->middleware('role:administrador,ingeniero')->name('ciclos.update');
    Route::patch('ciclos/{ciclo}/finalizar', [CicloController::class, 'finalizar'])
        ->middleware('role:administrador,ingeniero')->name('ciclos.finalizar');
    Route::delete('ciclos/{ciclo}', [CicloController::class, 'destroy'])
        ->middleware('role:administrador,ingeniero')->name('ciclos.destroy');

    // Producción: estimaciones, producción real y unidades configurables
    Route::get('produccion', [ProduccionController::class, 'index'])->name('produccion.index');
    Route::get('produccion/estimaciones/create', [EstimacionProduccionController::class, 'create'])
        ->middleware('role:administrador,ingeniero')->name('produccion.estimaciones.create');
    Route::post('produccion/estimaciones', [EstimacionProduccionController::class, 'store'])
        ->middleware('role:administrador,ingeniero')->name('produccion.estimaciones.store');
    Route::get('produccion/reales/create', [ProduccionRealController::class, 'create'])
        ->middleware('role:administrador,ingeniero')->name('produccion.reales.create');
    Route::post('produccion/reales', [ProduccionRealController::class, 'store'])
        ->middleware('role:administrador,ingeniero')->name('produccion.reales.store');
    Route::get('produccion/reales/{real}/edit', [ProduccionRealController::class, 'edit'])
        ->middleware('role:administrador,ingeniero')->name('produccion.reales.edit');
    Route::match(['put', 'patch'], 'produccion/reales/{real}', [ProduccionRealController::class, 'update'])
        ->middleware('role:administrador,ingeniero')->name('produccion.reales.update');
    Route::get('produccion/{ciclo}', [ProduccionController::class, 'show'])->name('produccion.show');

    Route::get('unidades-medida', [UnidadMedidaController::class, 'index'])->name('unidades.index');
    Route::middleware('role:administrador')->group(function () {
        Route::get('unidades-medida/create', [UnidadMedidaController::class, 'create'])->name('unidades.create');
        Route::post('unidades-medida', [UnidadMedidaController::class, 'store'])->name('unidades.store');
        Route::get('unidades-medida/{unidad}/edit', [UnidadMedidaController::class, 'edit'])->name('unidades.edit');
        Route::patch('unidades-medida/{unidad}/estado', [UnidadMedidaController::class, 'cambiarEstado'])->name('unidades.estado');
        Route::match(['put', 'patch'], 'unidades-medida/{unidad}', [UnidadMedidaController::class, 'update'])->name('unidades.update');
        Route::delete('unidades-medida/{unidad}', [UnidadMedidaController::class, 'destroy'])->name('unidades.destroy');
    });

    // Reglas de plantación configurables
    Route::get('reglas-plantacion', [ReglaPlantacionController::class, 'index'])->name('reglas-plantacion.index');
    Route::middleware('role:administrador')->group(function () {
        Route::get('reglas-plantacion/create', [ReglaPlantacionController::class, 'create'])->name('reglas-plantacion.create');
        Route::post('reglas-plantacion', [ReglaPlantacionController::class, 'store'])->name('reglas-plantacion.store');
        Route::get('reglas-plantacion/{regla}/edit', [ReglaPlantacionController::class, 'edit'])->name('reglas-plantacion.edit');
        Route::patch('reglas-plantacion/{regla}/estado', [ReglaPlantacionController::class, 'cambiarEstado'])->name('reglas-plantacion.estado');
        Route::match(['put', 'patch'], 'reglas-plantacion/{regla}', [ReglaPlantacionController::class, 'update'])->name('reglas-plantacion.update');
        Route::delete('reglas-plantacion/{regla}', [ReglaPlantacionController::class, 'destroy'])->name('reglas-plantacion.destroy');
    });

    // Recursos: catálogo y planificación por ciclo
    Route::get('recursos/planificacion', [PlanificacionRecursoController::class, 'index'])->name('recursos.planificacion.index');
    Route::get('recursos/planificacion/estimaciones/create', [EstimacionRecursoController::class, 'create'])
        ->middleware('role:administrador,ingeniero')->name('recursos.planificacion.estimaciones.create');
    Route::post('recursos/planificacion/estimaciones', [EstimacionRecursoController::class, 'store'])
        ->middleware('role:administrador,ingeniero')->name('recursos.planificacion.estimaciones.store');
    Route::get('recursos/planificacion/usos/create', [UsoRecursoController::class, 'create'])
        ->middleware('role:administrador,ingeniero')->name('recursos.planificacion.usos.create');
    Route::post('recursos/planificacion/usos', [UsoRecursoController::class, 'store'])
        ->middleware('role:administrador,ingeniero')->name('recursos.planificacion.usos.store');
    Route::get('recursos/planificacion/usos/{uso}/edit', [UsoRecursoController::class, 'edit'])
        ->middleware('role:administrador,ingeniero')->name('recursos.planificacion.usos.edit');
    Route::match(['put', 'patch'], 'recursos/planificacion/usos/{uso}', [UsoRecursoController::class, 'update'])
        ->middleware('role:administrador,ingeniero')->name('recursos.planificacion.usos.update');
    Route::get('recursos/planificacion/{ciclo}', [PlanificacionRecursoController::class, 'show'])->name('recursos.planificacion.show');

    Route::get('recursos', [RecursoController::class, 'index'])->name('recursos.index');
    Route::middleware('role:administrador')->group(function () {
        Route::get('recursos/create', [RecursoController::class, 'create'])->name('recursos.create');
        Route::post('recursos', [RecursoController::class, 'store'])->name('recursos.store');
        Route::get('recursos/{recurso}/edit', [RecursoController::class, 'edit'])->name('recursos.edit');
        Route::patch('recursos/{recurso}/estado', [RecursoController::class, 'cambiarEstado'])->name('recursos.estado');
        Route::match(['put', 'patch'], 'recursos/{recurso}', [RecursoController::class, 'update'])->name('recursos.update');
        Route::delete('recursos/{recurso}', [RecursoController::class, 'destroy'])->name('recursos.destroy');
    });

    // Actividades
    Route::get('actividades', [ActividadController::class, 'index'])->name('actividades.index');
    Route::get('actividades/create', [ActividadController::class, 'create'])
        ->middleware('role:administrador,ingeniero')->name('actividades.create');
    Route::post('actividades', [ActividadController::class, 'store'])
        ->middleware('role:administrador,ingeniero')->name('actividades.store');
    Route::get('actividades/{actividad}/edit', [ActividadController::class, 'edit'])
        ->middleware('role:administrador,ingeniero')->name('actividades.edit');
    Route::match(['put', 'patch'], 'actividades/{actividad}', [ActividadController::class, 'update'])
        ->middleware('role:administrador,ingeniero')->name('actividades.update');
    Route::delete('actividades/{actividad}', [ActividadController::class, 'destroy'])
        ->middleware('role:administrador,ingeniero')->name('actividades.destroy');
    // Sólo administración puede corregir un ejecutor ya registrado.
    Route::patch('actividades/{actividad}/corregir', [ActividadController::class, 'corregir'])
        ->middleware('role:administrador')->name('actividades.corregir');

    // Padrón de operarios y vigencia por predio.
    Route::get('operarios', [OperarioController::class, 'index'])->name('operarios.index');
    Route::get('operarios/create', [OperarioController::class, 'create'])
        ->middleware('role:administrador,ingeniero')->name('operarios.create');
    Route::post('operarios', [OperarioController::class, 'store'])
        ->middleware('role:administrador,ingeniero')->name('operarios.store');
    Route::get('operarios/{operario}/edit', [OperarioController::class, 'edit'])
        ->middleware('role:administrador,ingeniero')->name('operarios.edit');
    Route::match(['put', 'patch'], 'operarios/{operario}', [OperarioController::class, 'update'])
        ->middleware('role:administrador,ingeniero')->name('operarios.update');
    Route::patch('operarios/{operario}/asignaciones', [OperarioController::class, 'guardarAsignaciones'])
        ->middleware('role:administrador,ingeniero')->name('operarios.asignaciones');

    // Historial, auditoría y reportes
    Route::get('historial', [HistorialController::class, 'index'])->name('historial.index');
    Route::get('auditorias', [AuditoriaController::class, 'index'])
        ->middleware('role:administrador,ingeniero')->name('auditorias.index');
    Route::get('reportes', [ReporteController::class, 'index'])->name('reportes.index');
    Route::get('reportes/exportar-csv', [ReporteController::class, 'exportarCsv'])->name('reportes.csv');
    Route::get('reportes/imprimir', [ReporteController::class, 'imprimir'])->name('reportes.imprimir');

    // Gestión de usuarios y respaldos: privilegio de administrador.
    Route::middleware('role:administrador')->group(function () {
        Route::get('usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::get('usuarios/create', [UsuarioController::class, 'create'])->name('usuarios.create');
        Route::post('usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::get('usuarios/{usuario}/edit', [UsuarioController::class, 'edit'])->name('usuarios.edit');
        Route::patch('usuarios/{usuario}/estado', [UsuarioController::class, 'cambiarEstado'])->name('usuarios.estado');
        Route::match(['put', 'patch'], 'usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
        Route::delete('usuarios/{usuario}', [UsuarioController::class, 'destroy'])->name('usuarios.destroy');

        Route::get('respaldos', [RespaldoController::class, 'index'])->name('respaldos.index');
        Route::post('respaldos', [RespaldoController::class, 'store'])->name('respaldos.store');
        Route::get('respaldos/{respaldo}/descargar', [RespaldoController::class, 'descargar'])->name('respaldos.descargar');
    });
});
