<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SEO de la cabecera (fallback de la portada) y del pie (fallback del contacto).
     */
    public function up(): void
    {
        foreach (['headers', 'footers'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->string('seo_title', 70)->nullable();
                $table->string('seo_description', 160)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['headers', 'footers'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->dropColumn(['seo_title', 'seo_description']);
            });
        }
    }
};
