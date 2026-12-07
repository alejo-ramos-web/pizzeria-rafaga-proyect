<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Compras / reposiciones de stock: cada vez que entra un ingrediente queda registrado
 * dónde se compró (un proveedor o "el mercado u otro lugar"), cuánto costó y quién lo registró.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reposiciones', function (Blueprint $table) {
            $table->id('id_reposicion');
            $table->foreignId('id_ingrediente')->constrained('ingredientes', 'id_ingrediente');
            $table->decimal('cantidad', 10, 3);
            $table->foreignId('id_proveedor')->nullable()->constrained('proveedores', 'id_proveedor');   // vacío = mercado u otro lugar
            $table->string('lugar', 100)->nullable();                                                     // p. ej. "Mercado Yapacaní"
            $table->decimal('costo', 10, 2)->nullable();                                                  // total pagado (opcional)
            $table->foreignId('id_empleado')->constrained('empleados', 'id_empleado');                    // quién lo registró
            $table->dateTime('fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reposiciones');
    }
};
