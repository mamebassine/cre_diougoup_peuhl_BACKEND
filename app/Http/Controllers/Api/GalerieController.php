<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Galerie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GalerieController extends Controller
{
    /**
     * Afficher les contenus visibles sur le site public.
     */
    public function index()
    {
        $galeries = Galerie::where('is_active', true)
            ->orderBy('ordre')
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $galeries,
        ]);
    }

    /**
     * Afficher tous les contenus pour l'administration.
     */
    public function indexAdmin()
    {
        $galeries = Galerie::orderBy('ordre')
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $galeries,
        ]);
    }

    /**
     * Ajouter une photo, une vidéo ou une activité.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'titre' => 'required|string|max:255',

            'description' => 'nullable|string',

            'type' => 'required|in:photo,video,activite',

            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',

            'video' => 'nullable|file|mimes:mp4,mov,avi,webm|max:51200',

            'video_url' => 'nullable|url|max:2048',

            'ordre' => 'nullable|integer|min:0',

            'is_active' => 'nullable|boolean',
        ]);

        // Enregistrer la photo
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')
                ->store('galerie/images', 'public');
        }

        // Enregistrer la vidéo
        if ($request->hasFile('video')) {
            $data['video'] = $request->file('video')
                ->store('galerie/videos', 'public');
        }

        $data['ordre'] = $data['ordre'] ?? 0;

        $data['is_active'] = $request->boolean('is_active', true);

        $galerie = Galerie::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Contenu ajouté à la galerie avec succès.',
            'data' => $galerie,
        ], 201);
    }

    /**
     * Modifier une photo, une vidéo ou une activité.
     */
    public function update(Request $request, string $id)
    {
        $galerie = Galerie::findOrFail($id);

        $data = $request->validate([
            'titre' => 'sometimes|required|string|max:255',

            'description' => 'nullable|string',

            'type' => 'sometimes|required|in:photo,video,activite',

            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',

            'video' => 'nullable|file|mimes:mp4,mov,avi,webm|max:51200',

            'video_url' => 'nullable|url|max:2048',

            'ordre' => 'nullable|integer|min:0',

            'is_active' => 'sometimes|boolean',
        ]);

        // Remplacer l'ancienne image si une nouvelle est envoyée
        if ($request->hasFile('image')) {

            if ($galerie->image) {
                Storage::disk('public')->delete($galerie->image);
            }

            $data['image'] = $request->file('image')
                ->store('galerie/images', 'public');
        }

        // Remplacer l'ancienne vidéo si une nouvelle est envoyée
        if ($request->hasFile('video')) {

            if ($galerie->video) {
                Storage::disk('public')->delete($galerie->video);
            }

            $data['video'] = $request->file('video')
                ->store('galerie/videos', 'public');
        }

        // Modifier le statut de publication
        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }

        $galerie->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Galerie mise à jour avec succès.',
            'data' => $galerie->fresh(),
        ]);
    }

    /**
     * Supprimer un contenu et ses fichiers.
     */
    public function destroy(string $id)
    {
        $galerie = Galerie::findOrFail($id);

        // Supprimer l'image
        if ($galerie->image) {
            Storage::disk('public')->delete($galerie->image);
        }

        // Supprimer la vidéo
        if ($galerie->video) {
            Storage::disk('public')->delete($galerie->video);
        }

        $galerie->delete();

        return response()->json([
            'success' => true,
            'message' => 'Contenu supprimé de la galerie avec succès.',
        ]);
    }
}
