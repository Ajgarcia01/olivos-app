<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// La hora exacta la decide el usuario (User::hora_recordatorios); el comando
// comprueba en cada ejecución si toca enviar, así que basta con correr a
// menudo — no dailyAt(), que quedaría fijo en el código.
Schedule::command('app:enviar-recordatorios')->everyFifteenMinutes();
