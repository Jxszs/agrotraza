<?php

namespace App\Actions\Fortify;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter as FortifyLoginRateLimiter;

/**
 * Unifica el contador de Fortify con la clave que usa el middleware
 * "throttle:login". Así un intento cuenta una sola vez y un inicio de sesión
 * exitoso limpia el mismo contador que ocasionó el bloqueo.
 */
final class LoginRateLimiter extends FortifyLoginRateLimiter
{
    /** @return string */
    protected function throttleKey(Request $request)
    {
        $credencial = Str::transliterate(
            Str::lower((string) $request->input(Fortify::username())).'|'.$request->ip(),
        );

        return md5('login'.$credencial);
    }
}
