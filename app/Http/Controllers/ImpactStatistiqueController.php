<?php

namespace App\Http\Controllers;

use App\Models\Apprenant;
use App\Models\ImpactAnnee;
use App\Models\ImpactStatistique;
use App\Models\Inscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpactStatistiqueController extends Controller
{
    /**
     * Données de la section "Notre impact" (route publique).
     */
    public function index()
    {
        return response()->json($this->donnees());
    }

    /**
     * Modifier l'historique (femmes et hommes formés avant la plateforme).
     */
    public function update(Request $request)
    {
        $user = Auth::guard('api')->user();

        if (!$user || !in_array($user->role, ['admin', 'gestionnaire'])) {
            return response()->json([
                'message' => 'Accès refusé.'
            ], 403);
        }

        $data = $request->validate([
            'femmes' => 'required|integer|min:0',
            'hommes' => 'required|integer|min:0',
        ]);

        $stats = ImpactStatistique::first() ?? new ImpactStatistique();
        $stats->femmes = $data['femmes'];
        $stats->hommes = $data['hommes'];
        $stats->save();

        return response()->json($this->donnees());
    }

    /**
     * Chiffres = historique + inscriptions validées de la plateforme.
     */
    private function donnees(): array
    {
        // Historique (avant la plateforme)
        $stats = ImpactStatistique::first();
        $femmesHistorique = $stats->femmes ?? 0;
        $hommesHistorique = $stats->hommes ?? 0;

        // Apprenants ayant au moins une inscription validée
        $apprenantsValides = Apprenant::whereHas('inscriptions', function ($query) {
            $query->where('statut', 'Valide');
        });

        $femmesPlateforme = (clone $apprenantsValides)
            ->where('sexe', 'Feminin')
            ->count();

        $hommesPlateforme = (clone $apprenantsValides)
            ->where('sexe', 'Masculin')
            ->count();

        $femmes = $femmesHistorique + $femmesPlateforme;
        $hommes = $hommesHistorique + $hommesPlateforme;
        $total = $femmes + $hommes;

        $pourcentageFemmes = $total > 0
            ? (int) round($femmes * 100 / $total)
            : 0;

        $pourcentageHommes = $total > 0
            ? 100 - $pourcentageFemmes
            : 0;

        // Évolution année par année
        $historiqueAnnees = ImpactAnnee::all()->keyBy('annee');
        $annees = [];

        for ($annee = 2014; $annee <= now()->year; $annee++) {
            $ligne = $historiqueAnnees->get($annee);

            $inscritsDeLAnnee = Inscription::where('statut', 'Valide')
                ->whereYear('date_inscription', $annee)
                ->distinct()
                ->count('apprenant_id');

            $nombre = ($ligne->nombre_personnes ?? 0) + $inscritsDeLAnnee;

            $annees[] = [
                'annee' => $annee,
                'nombre_personnes' => $nombre > 0 ? $nombre : null,
                'libelle' => $ligne->libelle ?? null,
            ];
        }

        return [
            'total' => $total,
            'femmes' => $femmes,
            'hommes' => $hommes,
            'pourcentage_femmes' => $pourcentageFemmes,
            'pourcentage_hommes' => $pourcentageHommes,
            'annees' => $annees,
        ];
    }
}
