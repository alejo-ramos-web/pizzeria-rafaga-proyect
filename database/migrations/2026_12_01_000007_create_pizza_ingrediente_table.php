<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tabla intermedia N:M: la receta de cada pizza. */
    public function up(): void
    {
        Schema::create('pizza_ingrediente', function (Blueprint $table) {
            $table->foreignId('id_pizza')->constrained('pizzas', 'id_pizza')->cascadeOnDelete();
            $table->foreignId('id_ingrediente')->constrained('ingredientes', 'id_ingrediente');
            $table->decimal('cantidad', 10, 3);
            $table->primary(['id_pizza', 'id_ingrediente']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pizza_ingrediente');
    }
};
