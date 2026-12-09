<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AuditService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAccessAuditing();
    }

    /**
     * Registro de accesos: ingresos, cierres de sesión e intentos fallidos.
     */
    protected function configureAccessAuditing(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            if (! $event->user instanceof User) {
                return;
            }

            AuditService::registrar(
                'Inicio de sesión',
                'Autenticación',
                $event->user->id,
                null,
                ['email' => $event->user->email],
            );
        });

        Event::listen(Logout::class, function (Logout $event): void {
            $usuario = $event->user instanceof User ? $event->user : null;

            AuditService::registrar(
                'Cierre de sesión',
                'Autenticación',
                $usuario?->id,
                null,
                ['email' => $usuario?->email],
            );
        });

        Event::listen(Failed::class, function (Failed $event): void {
            $usuario = $event->user instanceof User ? $event->user : null;

            AuditService::registrar(
                'Intento de acceso fallido',
                'Autenticación',
                $usuario?->id,
                null,
                ['credencial' => $event->credentials['email'] ?? null],
            );
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        if (app()->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
