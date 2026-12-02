<?php

namespace App\Http\Controllers;

use App\Models\ImpactAnnee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpactAnneeController extends Controller
{
    /**
     * Liste des années (administration).
     */
    public function index()
    {
        return response()->json(
            ImpactAnnee::orderBy('annee')->get()
        );
    }

    /**
     * Ajouter ou modifier une ou plusieurs années (administration).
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
            'annees' => 'required|array',
            'annees.*.annee' => 'required|integer|min:2000|max:2100',
            'annees.*.nombre_personnes' => 'nullable|integer|min:0',
            'annees.*.libelle' => 'nullable|string|max:255',
        ]);

        foreach ($data['annees'] as $ligne) {
            ImpactAnnee::updateOrCreate(
                ['annee' => $ligne['annee']],
                [
                    'nombre_personnes' => $ligne['nombre_personnes'] ?? null,
                    'libelle' => $ligne['libelle'] ?? null,
                ]
            );
        }

        return response()->json([
            'message' => 'Années mises à jour.',
            'annees' => ImpactAnnee::orderBy('annee')
                ->get(['annee', 'nombre_personnes', 'libelle']),
        ]);
    }
}
