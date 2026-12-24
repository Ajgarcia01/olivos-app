<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tratamiento que se repite cada X días en una parcela
        Schema::create('recurrentes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parcela_id')->constrained('parcelas')->cascadeOnDelete();
            $table->unsignedSmallInteger('cada_dias');
            $table->boolean('activo')->default(true);
            $table->date('proxima_fecha');   // cuándo toca
            $table->date('aviso_desde');     // desde cuándo se avisa (distinta si se aplaza)
            $table->json('plantilla');       // datos que se copian al marcarlo como hecho
            $table->timestamps();
        });

        // Los tratamientos existentes quedan sin vincular
        Schema::table('tratamientos', function (Blueprint $table) {
            $table->foreignId('recurrente_id')->nullable()->constrained('recurrentes')->nullOnDelete();
            $table->date('fecha_prevista')->nullable();
        });

        Schema::create('avisos_recurrentes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recurrente_id')->constrained('recurrentes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('canal', 10);
            $table->tinyInteger('paso');     // días respecto a aviso_desde
            $table->timestamps();
            $table->unique(['recurrente_id', 'user_id', 'canal', 'paso']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avisos_recurrentes');
        Schema::table('tratamientos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recurrente_id');
            $table->dropColumn('fecha_prevista');
        });
        Schema::dropIfExists('recurrentes');
    }
};
