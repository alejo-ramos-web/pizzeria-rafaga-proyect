<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tamaños: cada uno escala la receta con un factor y usa su propia masa preparada. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tamanos', function (Blueprint $table) {
            $table->id('id_tamano');
            $table->string('nombre', 30);
            $table->unsignedSmallInteger('diametro_cm');
            $table->decimal('factor', 4, 2);   // personal 0.60 · mediana 1.00 · familiar 1.50
            $table->foreignId('id_ingrediente_masa')->constrained('ingredientes', 'id_ingrediente');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tamanos');
    }
};
