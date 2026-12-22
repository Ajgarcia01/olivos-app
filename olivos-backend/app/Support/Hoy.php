<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** El día actual donde está la finca: la app guarda en UTC. */
class Hoy
{
    public static function fecha(): string
    {
        return CarbonImmutable::now(config('recordatorios.zona_horaria'))->toDateString();
    }

    /** Días desde $desde hasta $hasta (negativo si $hasta es anterior). */
    public static function dias(string $desde, string $hasta): int
    {
        return (int) CarbonImmutable::parse($desde)->diffInDays(CarbonImmutable::parse($hasta));
    }
}
