
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('galeries', function (Blueprint $table) {
            $table->id();

            // Informations générales
            $table->string('titre');
            $table->text('description')->nullable();

            // Catégorie du contenu
            $table->enum('type', [
                'photo',
                'video',
                'activite'
            ])->default('photo');

            // Fichiers multimédias
            $table->string('image')->nullable();
            $table->string('video')->nullable();

            // Lien vidéo externe (YouTube, etc.)
            $table->string('video_url')->nullable();

            // Ordre d'affichage
            $table->unsignedSmallInteger('ordre')->default(0);

            // Publication
            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('galeries');
    }
};
