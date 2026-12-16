<?php

namespace Database\Seeders;

use App\Models\Parcela;
use App\Models\Tratamiento;
use Illuminate\Database\Seeder;

class TratamientoSeeder extends Seeder
{
    public function run(): void
    {
        $alta  = Parcela::where('nombre', 'Parcela Alta')->first();
        $baja  = Parcela::where('nombre', 'Parcela Baja')->first();
        $cerro = Parcela::where('nombre', 'El Cerro')->first();

        $tratamientos = [
            // --- Parcela Alta ---
            ['parcela_id' => $alta->id, 'tipo' => 'fitosanitario', 'producto' => 'Caldo Bordelés',       'fecha' => '2023-03-10', 'dosis' => '1% solución',   'coste' => 45.00,  'notas' => 'Tratamiento preventivo contra repilo.'],
            ['parcela_id' => $alta->id, 'tipo' => 'fertilizante',  'producto' => 'Abono NPK 15-15-15',   'fecha' => '2023-04-05', 'dosis' => '300 g/árbol',   'coste' => 78.50,  'notas' => null],
            ['parcela_id' => $alta->id, 'tipo' => 'riego',         'producto' => null,                   'fecha' => '2023-07-15', 'dosis' => '20 L/árbol',    'coste' => 12.00,  'notas' => 'Riego de apoyo en verano.'],
            ['parcela_id' => $alta->id, 'tipo' => 'riego',         'producto' => null,                   'fecha' => '2023-08-10', 'dosis' => '20 L/árbol',    'coste' => 12.00,  'notas' => null],
            ['parcela_id' => $alta->id, 'tipo' => 'poda',          'producto' => null,                   'fecha' => '2024-01-20', 'dosis' => null,             'coste' => 120.00, 'notas' => 'Poda de formación y apertura de copa.'],
            ['parcela_id' => $alta->id, 'tipo' => 'fitosanitario', 'producto' => 'Aceite de verano',     'fecha' => '2024-06-18', 'dosis' => '1.5% solución', 'coste' => 38.00,  'notas' => 'Control de cochinilla.'],
            ['parcela_id' => $alta->id, 'tipo' => 'fertilizante',  'producto' => 'Sulfato de potasio',   'fecha' => '2024-09-01', 'dosis' => '200 g/árbol',   'coste' => 55.00,  'notas' => 'Abonado pre-cosecha.'],

            // --- Parcela Baja ---
            ['parcela_id' => $baja->id, 'tipo' => 'fitosanitario', 'producto' => 'Caldo Bordelés',       'fecha' => '2023-03-12', 'dosis' => '1% solución',   'coste' => 38.00,  'notas' => 'Preventivo repilo.'],
            ['parcela_id' => $baja->id, 'tipo' => 'fertilizante',  'producto' => 'Abono NPK 15-15-15',   'fecha' => '2023-04-08', 'dosis' => '300 g/árbol',   'coste' => 65.00,  'notas' => null],
            ['parcela_id' => $baja->id, 'tipo' => 'riego',         'producto' => null,                   'fecha' => '2023-07-20', 'dosis' => '25 L/árbol',    'coste' => 15.00,  'notas' => 'Suelo más seco que el año pasado.'],
            ['parcela_id' => $baja->id, 'tipo' => 'fitosanitario', 'producto' => 'Kaolin',               'fecha' => '2023-08-05', 'dosis' => '3 kg/100L',     'coste' => 52.00,  'notas' => 'Barrera física contra mosca del olivo.'],
            ['parcela_id' => $baja->id, 'tipo' => 'poda',          'producto' => null,                   'fecha' => '2024-02-05', 'dosis' => null,             'coste' => 95.00,  'notas' => 'Poda bienal.'],
            ['parcela_id' => $baja->id, 'tipo' => 'fertilizante',  'producto' => 'Humus de lombriz',     'fecha' => '2024-03-15', 'dosis' => '2 kg/árbol',    'coste' => 48.00,  'notas' => 'Enmienda orgánica.'],

            // --- El Cerro ---
            ['parcela_id' => $cerro->id, 'tipo' => 'poda',         'producto' => null,                   'fecha' => '2023-02-10', 'dosis' => null,             'coste' => 200.00, 'notas' => 'Poda de rejuvenecimiento en centenarios.'],
            ['parcela_id' => $cerro->id, 'tipo' => 'fitosanitario', 'producto' => 'Caldo Bordelés',      'fecha' => '2023-03-15', 'dosis' => '1% solución',   'coste' => 25.00,  'notas' => null],
            ['parcela_id' => $cerro->id, 'tipo' => 'fertilizante',  'producto' => 'Compost propio',      'fecha' => '2023-05-10', 'dosis' => '5 kg/árbol',    'coste' => 0.00,   'notas' => 'Compost elaborado en la propia finca.'],
            ['parcela_id' => $cerro->id, 'tipo' => 'riego',         'producto' => null,                  'fecha' => '2024-07-25', 'dosis' => '30 L/árbol',    'coste' => 18.00,  'notas' => 'Primer riego en años, verano muy seco.'],
            ['parcela_id' => $cerro->id, 'tipo' => 'fertilizante',  'producto' => 'Abono NPK 15-15-15',  'fecha' => '2024-04-02', 'dosis' => '250 g/árbol',   'coste' => 42.00,  'notas' => null],
        ];

        $responsables = ['Ana', 'Luis', 'Marta', null];

        foreach ($tratamientos as $i => $data) {
            Tratamiento::create([
                'parcela_id'      => $data['parcela_id'],
                'tipo'            => $data['tipo'],
                'productos'       => $data['producto']
                    ? [['nombre' => $data['producto'], 'dosis' => $data['dosis']]]
                    : [],
                'fecha'           => $data['fecha'],
                'coste'           => $data['coste'],
                'notas'           => $data['notas'],
                'responsable'     => $responsables[$i % count($responsables)],
                'tiempo_dedicado' => [2.5, 3, 3.5, 1, 4.5][$i % 5],
            ]);
        }
    }
}
