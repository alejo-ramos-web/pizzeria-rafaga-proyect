<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pizzas', function (Blueprint $table) {
            $table->id('id_pizza');
            $table->string('nombre', 100);
            $table->foreignId('id_categoria')->constrained('categorias', 'id_categoria');
            $table->string('imagen', 150)->nullable();      // archivo en public/img/pizzas
            $table->boolean('activa')->default(true);       // se muestra en el menú (lo decide el admin)
            $table->date('agotada_el')->nullable();         // "agotada hoy" (la marca el cajero; vale solo ese día)
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pizzas');
    }
};
