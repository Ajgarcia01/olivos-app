<?php

namespace Database\Seeders;

use App\Models\Parcela;
use App\Models\Produccion;
use Illuminate\Database\Seeder;

class ProduccionSeeder extends Seeder
{
    public function run(): void
    {
        $alta  = Parcela::where('nombre', 'Parcela Alta')->first();
        $baja  = Parcela::where('nombre', 'Parcela Baja')->first();
        $cerro = Parcela::where('nombre', 'El Cerro')->first();

        $producciones = [
            // Campaña 2022-2023
            ['parcela_id' => $alta->id,  'campana' => '2022-2023', 'kg' => 168.00, 'fecha_recogida' => '2022-12-05', 'notas' => null],
            ['parcela_id' => $baja->id,  'campana' => '2022-2023', 'kg' => 195.50, 'fecha_recogida' => '2022-12-10', 'notas' => null],
            ['parcela_id' => $cerro->id, 'campana' => '2022-2023', 'kg' => 210.00, 'fecha_recogida' => '2022-12-17', 'notas' => 'Año de mucha vecería en los centenarios.'],

            // Campaña 2023-2024
            ['parcela_id' => $alta->id,  'campana' => '2023-2024', 'kg' => 185.75, 'fecha_recogida' => '2023-12-04', 'notas' => null],
            ['parcela_id' => $baja->id,  'campana' => '2023-2024', 'kg' => 178.00, 'fecha_recogida' => '2023-12-10', 'notas' => 'B-03 bajó por estrés hídrico.'],
            ['parcela_id' => $cerro->id, 'campana' => '2023-2024', 'kg' => 223.25, 'fecha_recogida' => '2023-12-17', 'notas' => null],

            // Campaña 2024-2025
            ['parcela_id' => $alta->id,  'campana' => '2024-2025', 'kg' => 202.00, 'fecha_recogida' => '2024-12-01', 'notas' => 'Buena recuperación tras poda de enero.'],
            ['parcela_id' => $baja->id,  'campana' => '2024-2025', 'kg' => 199.75, 'fecha_recogida' => '2024-12-08', 'notas' => null],
            ['parcela_id' => $cerro->id, 'campana' => '2024-2025', 'kg' => 229.50, 'fecha_recogida' => '2024-12-15', 'notas' => 'Mejor campaña de los centenarios en 5 años.'],
        ];

        foreach ($producciones as $data) {
            Produccion::create($data);
        }
    }
}
