<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImpactStatistique extends Model
{
    protected $table = 'impact_statistiques';

    protected $fillable = ['femmes', 'hommes'];
}
