<?php

namespace Database\Seeders;

use App\Models\Parcela;
use Illuminate\Database\Seeder;

class ParcelaSeeder extends Seeder
{
    public function run(): void
    {
        $parcelas = [
            [
                'nombre'          => 'Parcela Alta',
                'descripcion'     => 'Zona norte de la finca, terreno en ladera con buena exposición solar.',
                'hectareas'       => 2.50,
                'fanegas'         => 4.17,
                'tipo_tierra'     => 'Arcillosa',
                'anio_plantacion' => 1965,
                'latitud'         => 39.5012,
                'longitud'        => -3.0021,
                'via'             => 'Camino de Ejemplo',
                'localidad'       => 'Villaejemplo',
                'municipio'       => 'Villaejemplo',
                'provincia'       => 'Ejemplo',
                'codigo_postal'   => '00000',
            ],
            [
                'nombre'          => 'Parcela Baja',
                'descripcion'     => 'Zona sur junto al camino, suelo más profundo y húmedo.',
                'hectareas'       => 1.80,
                'fanegas'         => 3.00,
                'tipo_tierra'     => 'Franca',
                'anio_plantacion' => 1978,
                'latitud'         => 39.4996,
                'longitud'        => -3.0040,
                'via'             => 'Carretera de Ejemplo, km 4',
                'localidad'       => 'Villaejemplo',
                'municipio'       => 'Villaejemplo',
                'provincia'       => 'Ejemplo',
                'codigo_postal'   => '00000',
            ],
            [
                'nombre'          => 'El Cerro',
                'descripcion'     => 'Parcela en lo alto del cerro, olivos centenarios de gran porte.',
                'hectareas'       => 3.20,
                'fanegas'         => 5.33,
                'tipo_tierra'     => 'Calcárea',
                'anio_plantacion' => 1910,
                'latitud'         => 39.5037,
                'longitud'        => -2.9994,
                'via'             => 'Paraje El Cerro',
                'localidad'       => 'Villaejemplo',
                'municipio'       => 'Villaejemplo',
                'provincia'       => 'Ejemplo',
                'codigo_postal'   => '00000',
            ],
        ];

        foreach ($parcelas as $data) {
            Parcela::create($data);
        }
    }
}
