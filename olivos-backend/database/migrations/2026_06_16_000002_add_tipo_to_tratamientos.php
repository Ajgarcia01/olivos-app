<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tratamientos', function (Blueprint $table) {
            $table->string('tipo', 50)->nullable()->after('parcela_id');
        });

        // Migrar datos existentes: tomar el primer elemento del array tipos
        foreach (DB::table('tratamientos')->get() as $row) {
            $tipos = json_decode($row->tipos ?? '[]', true);
            $tipo  = $tipos[0] ?? null;
            if ($tipo) {
                DB::table('tratamientos')
                    ->where('id', $row->id)
                    ->update(['tipo' => $tipo]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('tratamientos', function (Blueprint $table) {
            $table->dropColumn('tipo');
        });
    }
};
