<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parcelas', function (Blueprint $table) {
            $table->decimal('hectareas', 6, 2)->nullable()->after('descripcion');
            $table->decimal('fanegas', 6, 2)->nullable()->after('hectareas');
            $table->string('tipo_tierra')->nullable()->after('fanegas');
            $table->unsignedSmallInteger('anio_plantacion')->nullable()->after('tipo_tierra');
            $table->decimal('latitud', 10, 7)->nullable()->after('anio_plantacion');
            $table->decimal('longitud', 10, 7)->nullable()->after('latitud');
        });
    }

    public function down(): void
    {
        Schema::table('parcelas', function (Blueprint $table) {
            $table->dropColumn(['hectareas', 'fanegas', 'tipo_tierra', 'anio_plantacion', 'latitud', 'longitud']);
        });
    }
};
