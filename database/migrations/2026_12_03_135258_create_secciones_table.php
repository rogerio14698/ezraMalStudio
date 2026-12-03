<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Textos e imagen de cada sección de la portada (visita, talleres, galería,
 * manifiesto, contacto). Una fila por sección, identificada por su clave.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('secciones', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 40)->unique();
            $table->string('etiqueta')->nullable();
            $table->string('titulo')->nullable();
            $table->text('texto')->nullable();
            $table->string('imagen')->nullable();
            $table->json('imagen_variants')->nullable();
            $table->string('imagen_alt')->nullable();
            // Lista de {valor, texto}: datos 2×2 de la sección "visita".
            $table->json('datos')->nullable();
            // Lista de textos cortos: etiquetas del manifiesto.
            $table->json('etiquetas')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('secciones');
    }
};
