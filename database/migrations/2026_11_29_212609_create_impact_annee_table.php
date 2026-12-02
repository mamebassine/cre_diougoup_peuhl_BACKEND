<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Femmes et hommes formés (une seule ligne)
        Schema::create('impact_statistiques', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('femmes')->default(0);
            $table->unsignedInteger('hommes')->default(0);
            $table->timestamps();
        });

        // Évolution année par année
        Schema::create('impact_annees', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('annee')->unique();
            $table->unsignedInteger('nombre_personnes')->nullable();
            $table->string('libelle')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('impact_annees');
        Schema::dropIfExists('impact_statistiques');
    }
};
