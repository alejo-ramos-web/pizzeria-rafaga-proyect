<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Precio de cada pizza en cada tamaño (depende de los dos: por eso es una tabla intermedia). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pizza_tamano', function (Blueprint $table) {
            $table->foreignId('id_pizza')->constrained('pizzas', 'id_pizza')->cascadeOnDelete();
            $table->foreignId('id_tamano')->constrained('tamanos', 'id_tamano');
            $table->decimal('precio', 10, 2);
            $table->primary(['id_pizza', 'id_tamano']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pizza_tamano');
    }
};
