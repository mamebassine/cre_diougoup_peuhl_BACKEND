<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Actualite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ActualiteController extends Controller
{
    /**
     * PUBLIC : liste des actualités publiées (les plus récentes d'abord).
     * Le contenu complet n'est pas envoyé : il sert seulement aux cartes.
     */
    public function index()
    {
        $actualites = Actualite::where('is_published', true)
            ->orderByDesc('date_publication')
            ->orderByDesc('id')
            ->get([
                'id',
                'titre',
                'resume',
                'image',
                'date_publication',
            ]);

        return response()->json([
            'success' => true,
            'data' => $actualites
        ]);
    }

    /**
     * PUBLIC : une actualité publiée, avec son contenu complet.
     */
    public function show(string $id)
    {
        $actualite = Actualite::where('is_published', true)
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $actualite
        ]);
    }

    /**
     * ADMIN / GESTIONNAIRE : toutes les actualités,
     * y compris celles qui ne sont pas publiées.
     */
    public function indexAdmin()
    {
        $actualites = Actualite::orderByDesc('date_publication')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $actualites
        ]);
    }

    /**
     * ADMIN / GESTIONNAIRE : créer une actualité.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'titre' => 'required|string|max:255',
            'resume' => 'required|string|max:500',
            'contenu' => 'required|string',
            'date_publication' => 'nullable|date',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $data = [
            'titre' => $validated['titre'],
            'resume' => $validated['resume'],
            'contenu' => $validated['contenu'],
            'date_publication' => $validated['date_publication']
                ?? now()->toDateString(),
            'is_published' => $request->boolean('is_published', true),
            'created_by' => auth()->guard('api')->id(),
        ];

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')
                ->store('actualites', 'public');
        }

        $actualite = Actualite::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Actualité créée avec succès.',
            'data' => $actualite
        ], 201);
    }

    /**
     * ADMIN / GESTIONNAIRE : modifier une actualité.
     */
    public function update(Request $request, string $id)
    {
        $actualite = Actualite::findOrFail($id);

        $validated = $request->validate([
            'titre' => 'required|string|max:255',
            'resume' => 'required|string|max:500',
            'contenu' => 'required|string',
            'date_publication' => 'nullable|date',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $data = [
            'titre' => $validated['titre'],
            'resume' => $validated['resume'],
            'contenu' => $validated['contenu'],
            'date_publication' => $validated['date_publication']
?? optional($actualite->date_publication)->format('Y-m-d'),            'is_published' => $request->has('is_published')
                ? $request->boolean('is_published')
                : $actualite->is_published,
        ];

        if ($request->hasFile('image')) {
            // Nouvelle photo : on supprime l'ancienne.
            $this->supprimerImage($actualite->image);

            $data['image'] = $request->file('image')
                ->store('actualites', 'public');

        } elseif ($request->boolean('supprimer_image')) {
            // Retirer la photo sans en mettre une autre.
            $this->supprimerImage($actualite->image);

            $data['image'] = null;
        }

        $actualite->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Actualité mise à jour avec succès.',
            'data' => $actualite->fresh()
        ]);
    }

    /**
     * ADMIN / GESTIONNAIRE : supprimer une actualité et sa photo.
     */
    public function destroy(string $id)
    {
        $actualite = Actualite::findOrFail($id);

        $this->supprimerImage($actualite->image);

        $actualite->delete();

        return response()->json([
            'success' => true,
            'message' => 'Actualité supprimée avec succès.'
        ]);
    }

    /**
     * Supprimer le fichier d'une photo du stockage.
     * Une adresse externe (http...) n'est pas un fichier à supprimer.
     */
    private function supprimerImage(?string $chemin): void
    {
        if ($chemin && !preg_match('/^https?:\/\//', $chemin)) {
            Storage::disk('public')->delete($chemin);
        }
    }
}
