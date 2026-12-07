<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empleados', function (Blueprint $table) {
            $table->id('id_empleado');
            $table->string('nombre', 100);
            $table->string('cargo', 50);
            $table->string('telefono', 20)->nullable();
            $table->date('fecha_contratacion')->nullable();
            $table->string('usuario', 50)->unique();
            $table->string('password', 255);
            $table->enum('rol', ['admin', 'cajero', 'cocina']);
            $table->boolean('activo')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empleados');
    }
};
