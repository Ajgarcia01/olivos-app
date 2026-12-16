<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parcelas', function (Blueprint $table) {
            $table->string('via')->nullable()->after('longitud');
            $table->string('localidad')->nullable()->after('via');
            $table->string('municipio')->nullable()->after('localidad');
            $table->string('provincia')->nullable()->after('municipio');
            $table->string('codigo_postal', 10)->nullable()->after('provincia');
        });
    }

    public function down(): void
    {
        Schema::table('parcelas', function (Blueprint $table) {
            $table->dropColumn(['via', 'localidad', 'municipio', 'provincia', 'codigo_postal']);
        });
    }
};
