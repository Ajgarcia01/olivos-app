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
            $table->json('tipos')->nullable()->after('tipo');
            $table->string('responsable', 100)->nullable()->after('notas');
            $table->decimal('duracion', 5, 2)->nullable()->after('responsable');
            $table->decimal('tiempo_dedicado', 5, 2)->nullable()->after('duracion');
        });

        // Solo hay algo que convertir si ya existen datos (las funciones son de MySQL)
        if (DB::table('tratamientos')->exists()) {
            DB::statement('UPDATE tratamientos SET tipos = JSON_ARRAY(tipo)');
        }

        Schema::table('tratamientos', function (Blueprint $table) {
            $table->dropColumn('tipo');
        });
    }

    public function down(): void
    {
        Schema::table('tratamientos', function (Blueprint $table) {
            $table->enum('tipo', ['fitosanitario', 'fertilizante', 'poda', 'riego'])->nullable()->after('parcela_id');
        });

        DB::statement("UPDATE tratamientos SET tipo = JSON_UNQUOTE(JSON_EXTRACT(tipos, '\$[0]'))");

        Schema::table('tratamientos', function (Blueprint $table) {
            $table->dropColumn(['tipos', 'responsable', 'duracion', 'tiempo_dedicado']);
        });
    }
};
