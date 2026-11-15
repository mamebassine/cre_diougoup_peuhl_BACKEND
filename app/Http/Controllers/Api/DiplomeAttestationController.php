<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DiplomeAttestation;
use App\Models\Apprenant;
use App\Models\Inscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Barryvdh\DomPDF\Facade\Pdf;

class DiplomeAttestationController extends Controller
{
    /**
     * Liste des demandes pour l'administration.
     */
    public function index()
    {
        $demandes = DiplomeAttestation::with('apprenant')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $demandes
        ]);
    }

    /**
     * Informations pour préremplir le formulaire de demande.
     * Utilisé par l'apprenant connecté.
     *
     * Seules les formations TERMINÉES sont proposées.
     */
    public function preRemplissage()
    {
        $user = auth()->guard('api')->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Utilisateur non authentifié.'
            ], 401);
        }

        $apprenant = Apprenant::where('user_id', $user->id)->first();

        if (!$apprenant) {
            return response()->json([
                'success' => false,
                'message' => 'Profil apprenant introuvable.'
            ], 404);
        }

        // Dernière demande : permet de reprendre le lieu de naissance
        // déjà saisi (il n'existe pas dans le dossier apprenant).
        $derniereDemande = DiplomeAttestation::where('apprenant_id', $apprenant->id)
            ->latest()
            ->first();

        // Formations validées ET terminées.
        $formations = $this->inscriptionsTerminees($apprenant)
            ->map(fn ($inscription) => [
                'inscription_id' => $inscription->id,
                'formation' => $inscription->formation->nom,
                'duree' => $inscription->formation->duree,
                'etat_formation' => $inscription->etat_formation,
                'date_inscription' => optional($inscription->date_inscription)->format('Y-m-d'),
            ])
            ->values();

        $raison = $this->raisonBlocage($apprenant);

        return response()->json([
            'success' => true,
            'data' => [
                'peut_faire_demande' => $raison === null,
                'raison_blocage' => $raison,
                'prenom' => $user->prenom,
                'nom' => $user->nom,
                'date_naissance' => optional($apprenant->date_naissance)->format('Y-m-d'),
                'lieu_naissance' => $derniereDemande->lieu_naissance ?? '',
                'telephone' => $apprenant->telephone ?: $user->telephone,
                'adresse' => $apprenant->adresse,
                'fonction' => $apprenant->fonction,
                'formations' => $formations,
            ]
        ]);
    }

    /**
     * Un apprenant soumet une demande de diplôme ou d'attestation.
     * La lettre de demande PDF est générée automatiquement.
     *
     * Règles :
     * - la formation doit être terminée ;
     * - une seule demande par apprenant (il peut en refaire une
     *   uniquement si ses demandes précédentes ont été refusées).
     */
    public function demande(Request $request)
    {
        $validated = $request->validate([
            'type_document' => 'required|in:Diplome,Attestation',
            'prenom' => 'required|string|max:255',
            'nom' => 'required|string|max:255',
            'date_naissance' => 'required|date|before:today',
            'lieu_naissance' => 'required|string|max:255',
            'telephone' => 'required|string|max:20',
            'adresse' => 'required|string|max:255',
            'fonction' => 'nullable|string|max:255',
            'formation' => 'required|string|max:255',
            'duree_formation' => 'nullable|string|max:255',
            'periode_formation' => 'nullable|string|max:255',
            'module_suivi' => 'nullable|string|max:255',
            'annee_academique' => 'nullable|string|max:255',
            'lieu_demande' => 'nullable|string|max:255',
        ]);

        $user = auth()->guard('api')->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Utilisateur non authentifié.'
            ], 401);
        }

        $apprenant = Apprenant::where('user_id', $user->id)->first();

        if (!$apprenant) {
            return response()->json([
                'success' => false,
                'message' => 'Profil apprenant introuvable.'
            ], 404);
        }

        $raison = $this->raisonBlocage($apprenant);

        // Une seule demande par apprenant
        if ($raison === 'demande_existante') {
            return response()->json([
                'success' => false,
                'message' => "Vous avez déjà effectué une demande. Vous ne pouvez pas en envoyer une autre, mais vous pouvez télécharger votre document dès qu'il est validé."
            ], 422);
        }

        // La formation doit être terminée
        if ($raison === 'formation_non_terminee') {
            return response()->json([
                'success' => false,
                'message' => "Votre formation n'est pas encore terminée. Vous pourrez demander votre diplôme dès que l'administration l'aura marquée comme terminée."
            ], 422);
        }

        // La formation choisie doit être l'une des formations terminées
        $formationTerminee = $this->inscriptionsTerminees($apprenant)
            ->contains(fn ($inscription) => $inscription->formation->nom === $validated['formation']);

        if (!$formationTerminee) {
            return response()->json([
                'success' => false,
                'message' => "La formation choisie n'est pas terminée."
            ], 422);
        }

        $validated['apprenant_id'] = $apprenant->id;
        $validated['date_demande'] = now()->toDateString();
        $validated['statut'] = 'en_attente';

        $demande = DiplomeAttestation::create($validated);

        try {
            $this->genererLettreDemande($demande);
        } catch (\Throwable $e) {
            Log::error('Erreur génération lettre de demande : ' . $e->getMessage());

            $demande->delete();

            return response()->json([
                'success' => false,
                'message' => 'Impossible de générer la lettre de demande.'
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Votre demande a été envoyée avec succès.',
            'data' => $demande->fresh()->load('apprenant')
        ], 201);
    }

    /**
     * Liste des demandes de l'apprenant connecté.
     * Indique aussi s'il peut faire une nouvelle demande.
     */
    public function mesDemandes()
    {
        $user = auth()->guard('api')->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Utilisateur non authentifié.'
            ], 401);
        }

        $apprenant = Apprenant::where('user_id', $user->id)->first();

        if (!$apprenant) {
            return response()->json([
                'success' => false,
                'message' => 'Profil apprenant introuvable.'
            ], 404);
        }

        $demandes = DiplomeAttestation::where('apprenant_id', $apprenant->id)
            ->with('apprenant')
            ->latest()
            ->get();

        $raison = $this->raisonBlocage($apprenant);

        return response()->json([
            'success' => true,
            'data' => $demandes,
            'peut_faire_demande' => $raison === null,
            'raison_blocage' => $raison,
        ]);
    }

    /**
     * L'apprenant modifie sa propre demande.
     * Possible uniquement tant que la demande est "en attente".
     */
    public function modifierDemande(Request $request, string $id)
    {
        $user = auth()->guard('api')->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Utilisateur non authentifié.'
            ], 401);
        }

        $apprenant = Apprenant::where('user_id', $user->id)->first();

        if (!$apprenant) {
            return response()->json([
                'success' => false,
                'message' => 'Profil apprenant introuvable.'
            ], 404);
        }

        // L'apprenant ne peut modifier que SES propres demandes.
        $demande = DiplomeAttestation::where('id', $id)
            ->where('apprenant_id', $apprenant->id)
            ->firstOrFail();

        if ($demande->statut !== 'en_attente') {
            return response()->json([
                'success' => false,
                'message' => 'Seules les demandes en attente peuvent être modifiées.'
            ], 422);
        }

        $validated = $request->validate([
            'type_document' => 'required|in:Diplome,Attestation',
            'prenom' => 'required|string|max:255',
            'nom' => 'required|string|max:255',
            'date_naissance' => 'required|date|before:today',
            'lieu_naissance' => 'required|string|max:255',
            'telephone' => 'required|string|max:20',
            'adresse' => 'required|string|max:255',
            'fonction' => 'nullable|string|max:255',
            'formation' => 'required|string|max:255',
            'duree_formation' => 'nullable|string|max:255',
            'periode_formation' => 'nullable|string|max:255',
            'module_suivi' => 'nullable|string|max:255',
            'annee_academique' => 'nullable|string|max:255',
            'lieu_demande' => 'nullable|string|max:255',
        ]);

        $demande->update($validated);

        // Régénérer la lettre avec les nouvelles informations.
        try {
            $this->genererLettreDemande($demande->fresh());
        } catch (\Throwable $e) {
            Log::error('Erreur régénération lettre de demande : ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Votre demande a été modifiée avec succès.',
            'data' => $demande->fresh()->load('apprenant')
        ]);
    }

    /**
     * Création d'un diplôme ou d'une attestation par l'administration.
     *
     * Si un PDF est envoyé, il est téléversé.
     * Sinon, le PDF officiel est généré automatiquement.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'apprenant_id' => 'required|exists:apprenants,id',
            'type_document' => 'required|in:Diplome,Attestation',
            'prenom' => 'required|string|max:255',
            'nom' => 'required|string|max:255',
            'date_naissance' => 'required|date|before:today',
            'lieu_naissance' => 'required|string|max:255',
            'telephone' => 'required|string|max:20',
            'adresse' => 'required|string|max:255',
            'fonction' => 'nullable|string|max:255',
            'formation' => 'required|string|max:255',
            'duree_formation' => 'nullable|string|max:255',
            'periode_formation' => 'nullable|string|max:255',
            'module_suivi' => 'nullable|string|max:255',
            'annee_academique' => 'nullable|string|max:255',
            'numero_document' => [
                'required',
                'string',
                'max:255',
                'unique:diplome_attestations,numero_document'
            ],
            'date_delivrance' => 'required|date',
            'fichier_pdf' => 'nullable|file|mimes:pdf|max:10240',
        ]);

        // Le fichier est traité plus bas, pas dans create().
        unset($validated['fichier_pdf']);

        $validated['date_demande'] = now()->toDateString();
        $validated['date_validation'] = now()->toDateString();
        $validated['statut'] = 'valide';

        $document = DiplomeAttestation::create($validated);
        $chemin = null;

        try {
            if ($request->hasFile('fichier_pdf')) {
                // Téléversement manuel du PDF.
                $chemin = $request->file('fichier_pdf')
                    ->store('diplomes', 'public');
            } else {
                // Génération automatique du PDF officiel.
                $chemin = $this->genererPdfOfficiel($document);
            }

            $document->update([
                'fichier_pdf' => $chemin
            ]);

        } catch (\Throwable $e) {
            Log::error('Erreur création PDF officiel : ' . $e->getMessage());

            if ($chemin) {
                Storage::disk('public')->delete($chemin);
            }

            $document->delete();

            return response()->json([
                'success' => false,
                'message' => 'Impossible de créer le document PDF.'
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Document créé avec succès.',
            'data' => $document->fresh()->load('apprenant')
        ], 201);
    }

    /**
     * Afficher les détails d'une demande.
     */
    public function show(string $id)
    {
        $demande = DiplomeAttestation::with('apprenant')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $demande
        ]);
    }

    /**
     * Valider ou refuser une demande.
     *
     * À la validation, si le numéro ou la date de délivrance ne sont pas
     * fournis, ils sont générés automatiquement.
     * Si aucun PDF n'est téléversé, le PDF officiel est généré.
     */
    public function update(Request $request, string $id)
    {
        $document = DiplomeAttestation::findOrFail($id);

        $validated = $request->validate([
            'statut' => 'required|in:valide,refuse,en_attente',

            'numero_document' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('diplome_attestations', 'numero_document')
                    ->ignore($document->id)
            ],

            'date_delivrance' => 'nullable|date',
            'motif_refus' => 'nullable|required_if:statut,refuse|string',
            'fichier_pdf' => 'nullable|file|mimes:pdf|max:10240',
        ]);

        // Le fichier est traité plus bas, pas dans fill().
        unset($validated['fichier_pdf']);

        // Valeurs automatiques si l'administrateur n'a rien saisi.
        if ($validated['statut'] === 'valide') {
            $validated['numero_document'] = $validated['numero_document']
                ?? $document->numero_document
                ?? $this->genererNumeroDocument($document);

            $validated['date_delivrance'] = $validated['date_delivrance']
                ?? $document->date_delivrance
                ?? now()->toDateString();
        }

        if (in_array($validated['statut'], ['valide', 'refuse'])) {
            $validated['date_validation'] = now()->toDateString();
        }

        $ancienFichier = $document->fichier_pdf;
        $nouveauFichier = null;

        try {
            // Enregistrer les nouvelles informations.
            $document->fill($validated);
            $document->save();

            if ($request->hasFile('fichier_pdf')) {
                // Téléversement manuel.
                $nouveauFichier = $request->file('fichier_pdf')
                    ->store('diplomes', 'public');

                $document->update([
                    'fichier_pdf' => $nouveauFichier
                ]);

            } elseif (
                $validated['statut'] === 'valide' &&
                !$document->fichier_pdf
            ) {
                // Génération automatique si aucun PDF n'existe.
                $nouveauFichier = $this->genererPdfOfficiel($document);

                $document->update([
                    'fichier_pdf' => $nouveauFichier
                ]);
            }

            // Supprimer l'ancien PDF uniquement après remplacement réussi.
            if (
                $ancienFichier &&
                $document->fichier_pdf !== $ancienFichier
            ) {
                Storage::disk('public')->delete($ancienFichier);
            }

        } catch (\Throwable $e) {
            Log::error('Erreur mise à jour PDF officiel : ' . $e->getMessage());

            if ($nouveauFichier) {
                Storage::disk('public')->delete($nouveauFichier);
            }

            return response()->json([
                'success' => false,
                'message' => 'Impossible de mettre à jour le document PDF.'
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Demande mise à jour avec succès.',
            'data' => $document->fresh()->load('apprenant')
        ]);
    }

    /**
     * Marquer un diplôme ou une attestation comme retiré.
     */
    public function marquerRetrait(string $id)
    {
        $document = DiplomeAttestation::findOrFail($id);

        if ($document->statut !== 'valide') {
            return response()->json([
                'success' => false,
                'message' => 'Seuls les documents validés peuvent être retirés.'
            ], 400);
        }

        if (!$document->fichier_pdf) {
            return response()->json([
                'success' => false,
                'message' => 'Le fichier PDF du document est introuvable.'
            ], 400);
        }

        $document->update([
            'statut' => 'retire',
            'date_retrait' => now()->toDateString()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Document marqué comme retiré.',
            'data' => $document->fresh()
        ]);
    }

    /**
     * Supprimer une demande et ses fichiers PDF.
     */
    public function destroy(string $id)
    {
        $document = DiplomeAttestation::findOrFail($id);

        if ($document->fichier_pdf) {
            Storage::disk('public')->delete($document->fichier_pdf);
        }

        if ($document->fichier_demande) {
            Storage::disk('public')->delete($document->fichier_demande);
        }

        $document->delete();

        return response()->json([
            'success' => true,
            'message' => 'Demande supprimée avec succès.'
        ]);
    }

    /**
     * Inscriptions validées dont la formation est terminée.
     * Seules celles-ci donnent droit à une demande de diplôme.
     */
    private function inscriptionsTerminees(Apprenant $apprenant)
    {
        return Inscription::with('formation')
            ->where('apprenant_id', $apprenant->id)
            ->where('statut', 'Valide')
            ->where('etat_formation', 'Terminée')
            ->latest('date_inscription')
            ->get()
            ->filter(fn ($inscription) => $inscription->formation)
            ->values();
    }

    /**
     * Vrai si l'apprenant a déjà une demande active
     * (en attente, validée ou retirée).
     * Les demandes refusées ne comptent pas : il peut en refaire une.
     */
    private function aDejaUneDemande(Apprenant $apprenant): bool
    {
        return DiplomeAttestation::where('apprenant_id', $apprenant->id)
            ->whereIn('statut', ['en_attente', 'valide', 'retire'])
            ->exists();
    }

    /**
     * Raison pour laquelle l'apprenant ne peut pas faire de demande,
     * ou null s'il peut en faire une.
     *
     * - demande_existante : il a déjà une demande
     * - formation_non_terminee : aucune formation marquée "Terminée"
     */
    private function raisonBlocage(Apprenant $apprenant): ?string
    {
        if ($this->aDejaUneDemande($apprenant)) {
            return 'demande_existante';
        }

        if ($this->inscriptionsTerminees($apprenant)->isEmpty()) {
            return 'formation_non_terminee';
        }

        return null;
    }

    /**
     * Générer (ou régénérer) la lettre de demande en PDF.
     */
    private function genererLettreDemande(DiplomeAttestation $demande): string
    {
        $pdf = Pdf::loadView(
            'pdf.diplomes.lettre-demande',
            ['demande' => $demande]
        )->setPaper('a4', 'portrait');

        $chemin = $demande->fichier_demande
            ?: 'demandes_diplomes/lettre_demande_' . $demande->id . '.pdf';

        Storage::disk('public')->put($chemin, $pdf->output());

        if ($demande->fichier_demande !== $chemin) {
            $demande->update([
                'fichier_demande' => $chemin
            ]);
        }

        return $chemin;
    }

    /**
     * Générer automatiquement le PDF officiel.
     */
    private function genererPdfOfficiel(DiplomeAttestation $document): string
    {
        $pdf = Pdf::loadView(
            'pdf.document-officiel',
            ['demande' => $document]
        )->setPaper('a4', 'landscape');

        $chemin = 'diplomes/document_' . $document->id . '.pdf';

        Storage::disk('public')->put($chemin, $pdf->output());

        return $chemin;
    }

    /**
     * Générer un numéro de document unique.
     * Exemple : CRE-DIP-2026-0010
     */
    private function genererNumeroDocument(DiplomeAttestation $document): string
    {
        $prefixe = $document->type_document === 'Diplome' ? 'DIP' : 'ATT';

        $base = 'CRE-' . $prefixe . '-' . now()->year . '-'
            . str_pad($document->id, 4, '0', STR_PAD_LEFT);

        $numero = $base;
        $compteur = 1;

        while (
            DiplomeAttestation::where('numero_document', $numero)
                ->where('id', '!=', $document->id)
                ->exists()
        ) {
            $numero = $base . '-' . $compteur++;
        }

        return $numero;
    }
}
