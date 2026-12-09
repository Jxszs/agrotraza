<?php

namespace App\Actions\Fortify;

use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\AttemptToAuthenticate as FortifyAttemptToAuthenticate;
use Laravel\Fortify\Fortify;

/**
 * El middleware "throttle:login" ya contabiliza cada intento fallido.
 * Fortify no debe incrementar un segundo contador: sólo debe informar el error
 * y, cuando el ingreso es exitoso, limpiar la clave compartida.
 */
final class AttemptToAuthenticate extends FortifyAttemptToAuthenticate
{
    /** @return void */
    protected function throwFailedAuthenticationException($request)
    {
        throw ValidationException::withMessages([
            Fortify::username() => [trans('auth.failed')],
        ]);
    }
}
