<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('statistiques_site', function (Blueprint $table) {
            $table->id();
            $table->string('libelle');
            $table->unsignedInteger('valeur')->default(0);
            $table->string('suffixe', 10)->nullable()->default('+');
            $table->unsignedTinyInteger('ordre')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('statistiques_site');
    }
};
