<?php

namespace Database\Seeders;

use App\Models\Actividad;
use App\Models\Lote;
use App\Models\Predio;
use App\Models\Sector;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Datos de demostración para validación académica del MVP.
     */
    public function run(): void
    {
        $this->call(UnidadMedidaSeeder::class);
        $this->call(ReglaPlantacionSeeder::class);

        $password = config('services.demo_password');

        if (! is_string($password) || $password === '') {
            return;
        }

        $admin = $this->usuario('Administrador AgroTraza', 'admin@agrotraza.test', User::ROL_ADMINISTRADOR, $password);
        $ingeniero = $this->usuario('Ingeniera María Pérez', 'ingeniero@agrotraza.test', User::ROL_INGENIERO, $password);
        $propietario = $this->usuario('Propietario Demo', 'propietario@agrotraza.test', User::ROL_PROPIETARIO, $password);

        $esperanza = Predio::updateOrCreate(
            ['nombre' => 'Finca La Esperanza'],
            [
                'propietario' => $propietario->name,
                'ubicacion' => 'Vereda El Cedral, Córdoba - Antioquia',
                'superficie' => 240.50,
                'user_id' => $propietario->id,
                'activo' => true,
            ],
        );

        $olivos = Predio::updateOrCreate(
            ['nombre' => 'Finca Los Olivos'],
            [
                'propietario' => 'Inversiones La Vega S.A.S.',
                'ubicacion' => 'Vereda La Mesa, Medellín - Antioquia',
                'superficie' => 120,
                'user_id' => null,
                'activo' => true,
            ],
        );

        $norte = Sector::updateOrCreate(
            ['predio_id' => $esperanza->id, 'nombre' => 'Sector Norte'],
            ['descripcion' => 'Lotes de cultivo principal'],
        );
        $sur = Sector::updateOrCreate(
            ['predio_id' => $esperanza->id, 'nombre' => 'Sector Sur'],
            ['descripcion' => 'Zona de rotación de pastos'],
        );
        $alto = Sector::updateOrCreate(
            ['predio_id' => $olivos->id, 'nombre' => 'Sector Alto'],
            ['descripcion' => 'Café en sombrío'],
        );

        $lotes = [
            ['sector_id' => $norte->id, 'nombre' => 'Lote 01', 'superficie' => 45.5, 'estado' => 'en_produccion'],
            ['sector_id' => $norte->id, 'nombre' => 'Lote 02', 'superficie' => 38, 'estado' => 'mantenimiento'],
            ['sector_id' => $sur->id, 'nombre' => 'Lote 03', 'superficie' => 60, 'estado' => 'disponible'],
            ['sector_id' => $alto->id, 'nombre' => 'Lote 04', 'superficie' => 30, 'estado' => 'en_produccion'],
        ];

        foreach ($lotes as $lote) {
            Lote::updateOrCreate(
                ['sector_id' => $lote['sector_id'], 'nombre' => $lote['nombre']],
                $lote,
            );
        }

        $actividades = [
            ['lote' => 'Lote 01', 'tipo' => 'labor', 'fecha' => '2026-10-04', 'operario' => 'Juan Rodríguez', 'estado' => 'finalizada', 'observaciones' => 'Preparación de suelo y surcado.'],
            ['lote' => 'Lote 01', 'tipo' => 'tratamiento', 'fecha' => '2026-10-12', 'operario' => 'Ana López', 'estado' => 'finalizada', 'observaciones' => 'Aplicación de enmienda orgánica. Dosis 180 kg/ha.'],
            ['lote' => 'Lote 01', 'tipo' => 'inspeccion', 'fecha' => '2026-10-25', 'operario' => 'María Pérez', 'estado' => 'finalizada', 'observaciones' => 'Revisión de plagas, sin hallazgos relevantes.'],
            ['lote' => 'Lote 02', 'tipo' => 'control_calidad', 'fecha' => '2026-11-02', 'operario' => 'Ana López', 'estado' => 'en_proceso', 'observaciones' => 'Análisis de humedad en muestra de suelo.'],
            ['lote' => 'Lote 03', 'tipo' => 'labor', 'fecha' => '2026-11-08', 'operario' => 'Pedro Sánchez', 'estado' => 'registrada', 'observaciones' => 'Siembra de pasto guinea.'],
            ['lote' => 'Lote 04', 'tipo' => 'cosecha', 'fecha' => '2026-11-14', 'operario' => 'Juan Rodríguez', 'estado' => 'finalizada', 'observaciones' => 'Cosecha de café, 12 sacos de 60 kg.'],
        ];

        foreach ($actividades as $actividad) {
            $lote = Lote::query()->where('nombre', $actividad['lote'])->firstOrFail();

            Actividad::updateOrCreate(
                [
                    'lote_id' => $lote->id,
                    'fecha' => $actividad['fecha'],
                    'tipo' => $actividad['tipo'],
                    'operario' => $actividad['operario'],
                ],
                [
                    'responsable_id' => $ingeniero->id,
                    'user_id' => $admin->id,
                    'estado' => $actividad['estado'],
                    'observaciones' => $actividad['observaciones'],
                ],
            );
        }

        AuditService::registrar('Cargó datos de demostración', 'Sistema');
    }

    private function usuario(string $nombre, string $email, string $rol, string $password): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $nombre,
                'password' => $password,
                'role' => $rol,
                'activo' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}
