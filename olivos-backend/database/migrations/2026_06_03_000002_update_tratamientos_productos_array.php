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
            $table->json('productos')->nullable()->after('tipos');
        });

        // Solo hay algo que convertir si ya existen datos (las funciones son de MySQL)
        if (DB::table('tratamientos')->exists()) {
            // Migra producto+dosis al nuevo array JSON
            DB::statement("
                UPDATE tratamientos
                SET productos = IF(
                    producto IS NOT NULL,
                    JSON_ARRAY(JSON_OBJECT('nombre', producto, 'dosis', dosis)),
                    '[]'
                )
            ");
        }

        Schema::table('tratamientos', function (Blueprint $table) {
            $table->dropColumn(['producto', 'dosis']);
        });
    }

    public function down(): void
    {
        Schema::table('tratamientos', function (Blueprint $table) {
            $table->string('producto', 150)->nullable()->after('tipos');
            $table->string('dosis', 100)->nullable()->after('producto');
        });

        DB::statement("
            UPDATE tratamientos
            SET
                producto = JSON_UNQUOTE(JSON_EXTRACT(productos, '\$[0].nombre')),
                dosis    = JSON_UNQUOTE(JSON_EXTRACT(productos, '\$[0].dosis'))
            WHERE JSON_LENGTH(productos) > 0
        ");

        Schema::table('tratamientos', function (Blueprint $table) {
            $table->dropColumn('productos');
        });
    }
};
