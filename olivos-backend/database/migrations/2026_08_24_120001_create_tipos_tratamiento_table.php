<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipos_tratamiento', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 50)->unique();
            $table->timestamps();
        });

        // Los 4 tipos que ya existían antes de hacerse configurables. Se insertan
        // aquí (y no en un Seeder aparte) porque un despliegue normal ejecuta
        // `migrate` pero no siempre `db:seed`, y estos 4 tienen que existir sí o sí.
        $ahora = now();
        DB::table('tipos_tratamiento')->insert([
            ['nombre' => 'fitosanitario', 'created_at' => $ahora, 'updated_at' => $ahora],
            ['nombre' => 'fertilizante',  'created_at' => $ahora, 'updated_at' => $ahora],
            ['nombre' => 'poda',          'created_at' => $ahora, 'updated_at' => $ahora],
            ['nombre' => 'riego',         'created_at' => $ahora, 'updated_at' => $ahora],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tipos_tratamiento');
    }
};
