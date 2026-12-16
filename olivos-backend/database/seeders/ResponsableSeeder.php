<?php

namespace Database\Seeders;

use App\Models\Responsable;
use Illuminate\Database\Seeder;

class ResponsableSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Ana', 'Luis', 'Marta'] as $nombre) {
            Responsable::firstOrCreate(['nombre' => $nombre]);
        }
    }
}
