<?php

namespace App\Services;

use App\Models\Parcela;
use App\Models\Produccion;
use App\Models\Tratamiento;
use Illuminate\Support\Facades\DB;

class ResumenService
{
    public function general(): array
    {
        return [
            'total_parcelas'        => Parcela::count(),
            'total_tratamientos'    => Tratamiento::count(),
            'campanas'              => Produccion::distinct()->orderByDesc('campana')->pluck('campana'),
            'kg_por_campana' => Produccion::select('campana', DB::raw('SUM(kg) as total_kg'))
                ->groupBy('campana')
                ->orderByDesc('campana')
                ->get(),
            'coste_total'           => Tratamiento::sum('coste'),
            'total_horas_dedicadas' => (float) Tratamiento::sum('tiempo_dedicado'),
        ];
    }

    public function porCampana(string $campana): array
    {
        $producciones = Produccion::with('parcela')
            ->where('campana', $campana)
            ->get();

        return [
            'campana'      => $campana,
            'total_kg'     => $producciones->sum('kg'),
            'total_parcelas' => $producciones->count(),
            'detalle'      => $producciones->map(fn ($p) => [
                'parcela' => $p->parcela->nombre,
                'kg'      => $p->kg,
            ])->sortByDesc('kg')->values(),
        ];
    }

    public function porParcela(Parcela $parcela): array
    {
        $tratamientos = Tratamiento::where('parcela_id', $parcela->id)->get();

        // Agrupa coste y cantidad por tipo de tratamiento
        $porTipo = [];
        foreach ($tratamientos as $t) {
            if (! $t->tipo) {
                continue;
            }
            if (! isset($porTipo[$t->tipo])) {
                $porTipo[$t->tipo] = ['tipo' => $t->tipo, 'total' => 0.0, 'cantidad' => 0];
            }
            $porTipo[$t->tipo]['total']    += (float) $t->coste;
            $porTipo[$t->tipo]['cantidad'] += 1;
        }

        $kgPorCampana = Produccion::where('parcela_id', $parcela->id)
            ->select('campana', DB::raw('SUM(kg) as total_kg'))
            ->groupBy('campana')
            ->orderByDesc('campana')
            ->get();

        return [
            'parcela'               => $parcela->nombre,
            'total_tratamientos'    => $tratamientos->count(),
            'total_horas_dedicadas' => (float) $tratamientos->sum('tiempo_dedicado'),
            'coste_total'           => $tratamientos->sum('coste'),
            'costes_por_tipo'       => array_values($porTipo),
            'kg_por_campana'        => $kgPorCampana,
        ];
    }
}
