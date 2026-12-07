<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingredientes', function (Blueprint $table) {
            $table->id('id_ingrediente');
            $table->string('nombre', 100);
            $table->string('unidad_medida', 20);
            $table->decimal('stock', 10, 3)->default(0);
            $table->decimal('stock_minimo', 10, 3)->default(0);
            $table->foreignId('id_proveedor')->nullable()->constrained('proveedores', 'id_proveedor')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingredientes');
    }
};
