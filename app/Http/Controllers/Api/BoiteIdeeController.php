<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BoiteIdee;
use App\Models\Apprenant;
use App\Models\User;
use App\Notifications\GeneralNotification;
use Illuminate\Http\Request;

class BoiteIdeeController extends Controller
{
    /**
     * Liste des idées
     * - Admin et gestionnaire : toutes les idées (avec le nom de l'auteur)
     * - Apprenant : uniquement ses idées
     */
    public function index()
    {
        $user = auth()->guard('api')->user();

        if (in_array($user->role, ['admin', 'gestionnaire'])) {

            return response()->json(
                BoiteIdee::with('apprenant.user')->latest()->get()
            );
        }

        $apprenant = Apprenant::where('user_id', $user->id)->first();

        if (!$apprenant) {
            return response()->json([
                'message' => 'Dossier apprenant introuvable.'
            ], 404);
        }

        return response()->json(
            BoiteIdee::with('apprenant')
                ->where('apprenant_id', $apprenant->id)
                ->latest()
                ->get()
        );
    }

    /**
     * Envoyer un message
     * Apprenant uniquement
     */
    public function store(Request $request)
    {
        $request->validate([
            'type_message' => 'required|in:Suggestion,Reclamation,Question,Demande',
            'objet' => 'required|string|max:255',
            'message' => 'required|string'
        ]);

        $user = auth()->guard('api')->user();

        if ($user->role != 'apprenant') {
            return response()->json([
                'message' => 'Seul un apprenant peut envoyer un message.'
            ], 403);
        }

        $apprenant = Apprenant::where('user_id', $user->id)->first();

        if (!$apprenant) {
            return response()->json([
                'message' => 'Apprenant introuvable.'
            ], 404);
        }

        $idee = BoiteIdee::create([
            'apprenant_id' => $apprenant->id,
            'type_message' => $request->type_message,
            'objet' => $request->objet,
            'message' => $request->message,
            'is_read' => false,
            'statut' => 'Nouveau',
            'reponse' => null,
            'date_reponse' => null
        ]);

        // NOTIFICATION : prévenir l'administration.
        $this->notifierAdministration($idee, $user);

        return response()->json([
            'message' => 'Message envoyé avec succès.',
            'data' => $idee
        ], 201);
    }

    /**
     * Afficher une idée
     * Quand l'administration ouvre un message, il passe en "lu".
     */
    public function show(string $id)
    {
        $user = auth()->guard('api')->user();

        $idee = BoiteIdee::with('apprenant.user')->findOrFail($id);

        if ($user->role == 'apprenant') {

            $apprenant = Apprenant::where('user_id', $user->id)->first();

            if (!$apprenant || $idee->apprenant_id != $apprenant->id) {

                return response()->json([
                    'message' => 'Accès refusé.'
                ], 403);
            }
        }

        // Marquer comme lu quand l'administration consulte le message.
        if (
            in_array($user->role, ['admin', 'gestionnaire']) &&
            !$idee->is_read
        ) {
            $idee->update(['is_read' => true]);
        }

        return response()->json($idee);
    }

    /**
     * Modifier une idée
     * - Apprenant : modifie son propre message (tant qu'il n'est pas traité)
     * - Admin / gestionnaire : change le statut et répond
     */
    public function update(Request $request, string $id)
    {
        $user = auth()->guard('api')->user();

        $idee = BoiteIdee::findOrFail($id);

        /**
         * Cas de l'apprenant
         */
        if ($user->role == 'apprenant') {

            $apprenant = Apprenant::where('user_id', $user->id)->first();

            if (!$apprenant || $idee->apprenant_id != $apprenant->id) {

                return response()->json([
                    'message' => 'Accès refusé.'
                ], 403);
            }

            // Impossible de modifier un message déjà traité
            if ($idee->statut == 'Traite') {

                return response()->json([
                    'message' => 'Ce message a déjà été traité.'
                ], 403);
            }

            $request->validate([
                'type_message' => 'required|in:Suggestion,Reclamation,Question,Demande',
                'objet' => 'required|string|max:255',
                'message' => 'required|string'
            ]);

            $idee->update([
                'type_message' => $request->type_message,
                'objet' => $request->objet,
                'message' => $request->message,
                // Le message modifié doit être relu par l'administration.
                'is_read' => false,
            ]);

            return response()->json([
                'message' => 'Message mis à jour avec succès.',
                'data' => $idee->fresh()->load('apprenant')
            ]);
        }

        /**
         * Cas Admin / Gestionnaire
         */
        if (in_array($user->role, ['admin', 'gestionnaire'])) {

            $request->validate([
                'statut' => 'sometimes|in:Nouveau,En cours,Traite',
                'reponse' => 'sometimes|nullable|string',
                'is_read' => 'sometimes|boolean'
            ]);

            $ancienStatut = $idee->statut;
            $ancienneReponse = $idee->reponse;

            $data = [];

            if ($request->has('statut')) {
                $data['statut'] = $request->statut;
            }

            // La réponse n'est modifiée que si elle est envoyée.
            if ($request->has('reponse')) {
                $reponse = trim((string) $request->reponse);

                $data['reponse'] = $reponse !== '' ? $reponse : null;

                // La date change seulement si la réponse a changé.
                if ($data['reponse'] !== $ancienneReponse) {
                    $data['date_reponse'] = $data['reponse'] ? now() : null;
                }
            }

            $data['is_read'] = $request->input('is_read', true);

            $idee->update($data);

            $idee->refresh();

            // NOTIFICATION : prévenir l'apprenant.
            if (
                $idee->reponse &&
                $idee->reponse !== $ancienneReponse
            ) {
                // Une nouvelle réponse a été donnée.
                $this->notifierApprenant(
                    $idee,
                    'Réponse à votre message',
                    'Le centre a répondu à votre message « ' . $idee->objet .
                        ' » : ' . $idee->reponse
                );

            } elseif ($idee->statut !== $ancienStatut) {
                // Seul le statut a changé.
                $this->notifierApprenant(
                    $idee,
                    'Mise à jour de votre message',
                    'Le statut de votre message « ' . $idee->objet .
                        ' » est maintenant : ' .
                        $this->libelleStatut($idee->statut) . '.'
                );
            }

            return response()->json([
                'message' => 'Message mis à jour avec succès.',
                'data' => $idee->load('apprenant.user')
            ]);
        }

        return response()->json([
            'message' => 'Accès refusé.'
        ], 403);
    }

    /**
     * Supprimer une idée
     */
    public function destroy(string $id)
    {
        $user = auth()->guard('api')->user();

        $idee = BoiteIdee::findOrFail($id);

        // Cas de l'apprenant
        if ($user->role == 'apprenant') {

            $apprenant = Apprenant::where('user_id', $user->id)->first();

            if (!$apprenant || $idee->apprenant_id != $apprenant->id) {

                return response()->json([
                    'message' => 'Accès refusé.'
                ], 403);
            }

            // Impossible de supprimer un message déjà traité
            if ($idee->statut == 'Traite') {

                return response()->json([
                    'message' => 'Impossible de supprimer un message déjà traité.'
                ], 403);
            }
        }

        // Admin et gestionnaire peuvent supprimer tous les messages

        $idee->delete();

        return response()->json([
            'message' => 'Message supprimé avec succès.'
        ]);
    }

    /**
     * Libellé lisible d'un statut.
     */
    private function libelleStatut(string $statut): string
    {
        return match ($statut) {
            'Traite' => 'Traité',
            default => $statut,
        };
    }

    /**
     * Libellé lisible d'un type de message.
     */
    private function libelleType(string $type): string
    {
        return match ($type) {
            'Reclamation' => 'Réclamation',
            default => $type,
        };
    }

    /**
     * Prévenir les administrateurs et gestionnaires
     * qu'un nouveau message est arrivé.
     */
    private function notifierAdministration(BoiteIdee $idee, User $auteur): void
    {
        $nomAuteur = trim(
            ($auteur->prenom ?? '') . ' ' . ($auteur->nom ?? '')
        );

        $destinataires = User::whereIn('role', ['admin', 'gestionnaire'])
            ->where('is_active', true)
            ->get();

        foreach ($destinataires as $destinataire) {
            try {
                $destinataire->notify(
                    new GeneralNotification(
                        'Nouveau message dans la boîte à idées',
                        $nomAuteur . ' a envoyé un message (' .
                            $this->libelleType($idee->type_message) .
                            ') : « ' . $idee->objet . ' ».',
                        'boite_idee'
                    )
                );
            } catch (\Throwable $e) {
                // Une erreur de notification ne bloque pas l'envoi du message.
                report($e);
            }
        }
    }

    /**
     * Prévenir l'apprenant auteur du message.
     */
    private function notifierApprenant(
        BoiteIdee $idee,
        string $titre,
        string $message
    ): void {
        $idee->loadMissing('apprenant.user');

        $apprenantUser = $idee->apprenant?->user;

        if (!$apprenantUser) {
            return;
        }

        try {
            $apprenantUser->notify(
                new GeneralNotification(
                    $titre,
                    $message,
                    'boite_idee'
                )
            );
        } catch (\Throwable $e) {
            // La mise à jour reste enregistrée même si la
            // notification rencontre une erreur.
            report($e);
        }
    }
}
