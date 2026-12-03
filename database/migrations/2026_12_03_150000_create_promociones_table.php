<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Composición guardada de la tarjeta promocional de un taller o una actividad
 * (editor en Contenido → Talleres/Actividades → "Crear tarjeta").
 * Una fila por taller/actividad; "estado" guarda textos, colores, plantilla y
 * las posiciones de cada pieza por formato.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promociones', function (Blueprint $table) {
            $table->id();
            $table->morphs('promocionable');
            $table->json('estado')->nullable();
            $table->timestamps();

            $table->unique(['promocionable_type', 'promocionable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promociones');
    }
};
