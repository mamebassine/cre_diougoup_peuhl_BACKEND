<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Actualite extends Model
{
    protected $table = 'actualites';

    protected $fillable = [
        'titre',
        'resume',
        'contenu',
        'image',
        'date_publication',
        'is_published',
        'created_by',
    ];

    protected $casts = [
        'date_publication' => 'date:Y-m-d',
        'is_published' => 'boolean',
    ];

    /**
     * L'admin ou le gestionnaire qui a écrit l'article.
     */
    public function auteur()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
