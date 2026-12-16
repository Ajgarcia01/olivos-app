<?php

namespace Database\Seeders;

use App\Models\TipoTratamiento;
use Illuminate\Database\Seeder;

class TipoTratamientoSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['fitosanitario', 'fertilizante', 'poda', 'riego'] as $nombre) {
            TipoTratamiento::firstOrCreate(['nombre' => $nombre]);
        }
    }
}
