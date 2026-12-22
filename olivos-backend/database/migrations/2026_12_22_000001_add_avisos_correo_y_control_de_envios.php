<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('avisos_correo')->default(false);
            $table->unsignedTinyInteger('correo_dias_antes')->default(0);
        });

        // Qué recordatorio se ha avisado ya, a quién y por qué canal: evita repetir
        // y, si se cambia la fecha del recordatorio, se vuelve a avisar.
        Schema::create('avisos_enviados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tratamiento_id')->constrained('tratamientos')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('canal', 10);
            $table->date('fecha');
            $table->timestamps();
            $table->unique(['tratamiento_id', 'user_id', 'canal']);
        });

        Schema::table('push_subscriptions', function (Blueprint $table) {
            // Las direcciones de Apple y Windows pueden superar los 255 caracteres
            $table->string('endpoint', 700)->change();
            // Las ya existentes se asignan al abrir la app en cada dispositivo
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('push_subscriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
        Schema::dropIfExists('avisos_enviados');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['avisos_correo', 'correo_dias_antes']);
        });
    }
};
