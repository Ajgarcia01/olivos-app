<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tratamientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parcela_id')->constrained()->cascadeOnDelete();
            $table->enum('tipo', ['fitosanitario', 'fertilizante', 'poda', 'riego']);
            $table->string('producto')->nullable();
            $table->date('fecha');
            $table->string('dosis')->nullable();
            $table->decimal('coste', 8, 2)->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tratamientos');
    }
};
