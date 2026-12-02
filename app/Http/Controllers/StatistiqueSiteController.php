<?php

namespace App\Http\Controllers;

use App\Models\DiplomeAttestation;
use App\Models\Formation;
use App\Models\Inscription;

class StatistiqueSiteController extends Controller
{
    /**
     * Statistiques de la page d'accueil (route publique).
     */
    public function index()
    {
        // Formations actives
        $formationsProposees = Formation::where('is_active', true)->count();

        // Places restantes : capacité moins inscriptions validées
        $placesDisponibles = Formation::where('is_active', true)
            ->whereNotNull('capacite')
            ->get()
            ->sum(function ($formation) {
                $inscrits = Inscription::where('formation_id', $formation->id)
                    ->where('statut', 'Valide')
                    ->count();

                return max($formation->capacite - $inscrits, 0);
            });

        // Apprenants actuellement en formation
        $enFormation = Inscription::where('statut', 'Valide')
            ->where('etat_formation', 'En cours')
            ->distinct()
            ->count('apprenant_id');

        // Diplômes et attestations délivrés
        $documents = DiplomeAttestation::whereIn('statut', ['valide', 'retire'])
            ->count();

        return response()->json([
            ['cle' => 'formations', 'libelle' => 'Formations proposées', 'valeur' => $formationsProposees],
            ['cle' => 'places', 'libelle' => 'Places disponibles', 'valeur' => $placesDisponibles],
            ['cle' => 'en_formation', 'libelle' => 'En formation actuellement', 'valeur' => $enFormation],
            ['cle' => 'documents', 'libelle' => 'Diplômes et attestations délivrés', 'valeur' => $documents],
        ]);
    }
}
