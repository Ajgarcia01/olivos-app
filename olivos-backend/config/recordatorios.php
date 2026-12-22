<?php

return [
    // La hora que elige el usuario se interpreta en esta zona (la app guarda en UTC)
    'zona_horaria' => env('RECORDATORIOS_ZONA_HORARIA', 'Europe/Madrid'),

    // Un recordatorio con más días de atraso ya no se envía
    'max_dias_atraso' => 3,

    // Dirección de la web para el enlace del correo
    'url_web' => env('FRONTEND_URL', env('APP_URL')),
];
