<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('actualites', function (Blueprint $table) {
            $table->id();

            // Titre et texte
            $table->string('titre');
            $table->string('resume', 500);
            $table->longText('contenu');

            // Photo : chemin dans le stockage ou adresse complète
            $table->string('image')->nullable();

            // Publication
            $table->date('date_publication');
            $table->boolean('is_published')->default(true);

            // Admin ou gestionnaire qui a écrit l'article
            $table->foreignId('created_by')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('actualites');
    }
};
