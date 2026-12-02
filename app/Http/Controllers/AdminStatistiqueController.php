<?php

namespace App\Http\Controllers;

use App\Models\Apprenant;
use App\Models\DiplomeAttestation;
use App\Models\Formation;
use App\Models\Inscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdminStatistiqueController extends Controller
{
    public function index()
    {
        // =========================================
        // 1. INDICATEURS PRINCIPAUX
        // =========================================

        $totalApprenants = Apprenant::count();

        $totalInscriptions = Inscription::count();

        $inscriptionsValidees = Inscription::where('statut', 'Valide')
            ->count();

        $inscriptionsEnAttente = Inscription::where('statut', 'En attente')
            ->count();

        $apprenantsEnFormation = Inscription::where('statut', 'Valide')
            ->where('etat_formation', 'En cours')
            ->distinct()
            ->count('apprenant_id');

        $totalFormations = Formation::where('is_active', true)
            ->count();

        $totalDocumentsDelivres = DiplomeAttestation::whereIn(
            'statut',
            ['valide', 'retire']
        )->count();

        $totalUtilisateurs = User::count();

        $utilisateursActifs = User::where('is_active', true)
            ->count();

        $utilisateursInactifs = User::where('is_active', false)
            ->count();


        // =========================================
        // 2. RÉPARTITION HOMMES / FEMMES
        // =========================================

        $repartitionSexe = [
            [
                'sexe' => 'Femmes',
                'total' => Apprenant::where('sexe', 'Feminin')->count(),
            ],
            [
                'sexe' => 'Hommes',
                'total' => Apprenant::where('sexe', 'Masculin')->count(),
            ],
        ];


        // =========================================
        // 3. INSCRIPTIONS PAR FORMATION
        // =========================================

        $inscriptionsParFormation = Formation::withCount('inscriptions')
            ->orderBy('nom')
            ->get()
            ->map(function ($formation) {
                return [
                    'formation' => $formation->nom,
                    'total' => $formation->inscriptions_count,
                ];
            });


        // =========================================
        // 4. INSCRIPTIONS PAR MOIS
        // 6 DERNIERS MOIS
        // =========================================

        $debut = now()->subMonths(5)->startOfMonth();

        $inscriptionsParMois = Inscription::select(
                DB::raw("DATE_FORMAT(date_inscription, '%Y-%m') as mois"),
                DB::raw('COUNT(*) as total')
            )
            ->whereNotNull('date_inscription')
            ->where('date_inscription', '>=', $debut)
            ->groupBy('mois')
            ->orderBy('mois')
            ->get();


        // =========================================
        // 5. RÉPARTITION DES STATUTS
        // =========================================

        $repartitionStatuts = Inscription::select(
                'statut',
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('statut')
            ->get();


        // =========================================
        // 6. RÉSULTAT JSON
        // =========================================

        return response()->json([
            'indicateurs' => [
                'total_apprenants' => $totalApprenants,
                'total_inscriptions' => $totalInscriptions,
                'inscriptions_validees' => $inscriptionsValidees,
                'inscriptions_en_attente' => $inscriptionsEnAttente,
                'apprenants_en_formation' => $apprenantsEnFormation,
                'total_formations' => $totalFormations,
                'total_documents_delivres' => $totalDocumentsDelivres,
                'total_utilisateurs' => $totalUtilisateurs,
                'utilisateurs_actifs' => $utilisateursActifs,
                'utilisateurs_inactifs' => $utilisateursInactifs,
            ],

            'repartition_sexe' => $repartitionSexe,

            'inscriptions_par_formation' => $inscriptionsParFormation,

            'inscriptions_par_mois' => $inscriptionsParMois,

            'repartition_statuts' => $repartitionStatuts,
        ]);
    }
}
