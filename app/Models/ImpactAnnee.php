<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImpactAnnee extends Model
{
    protected $table = 'impact_annees';

    protected $fillable = ['annee', 'nombre_personnes', 'libelle'];
}
