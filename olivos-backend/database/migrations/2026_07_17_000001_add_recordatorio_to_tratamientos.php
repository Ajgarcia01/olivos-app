<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tratamientos', function (Blueprint $table) {
            $table->boolean('recordatorio_activo')->default(false)->after('notas');
            $table->string('frecuencia')->nullable()->after('recordatorio_activo');
            $table->date('proxima_fecha')->nullable()->after('frecuencia');
            $table->boolean('avisar_dia_antes')->default(true)->after('proxima_fecha');
        });
    }

    public function down(): void
    {
        Schema::table('tratamientos', function (Blueprint $table) {
            $table->dropColumn(['recordatorio_activo', 'frecuencia', 'proxima_fecha', 'avisar_dia_antes']);
        });
    }
};
