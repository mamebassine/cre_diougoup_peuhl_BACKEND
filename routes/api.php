<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ApprenantController;
use App\Http\Controllers\Api\DiplomeAttestationController;
use App\Http\Controllers\Api\BoiteIdeeController;
use App\Http\Controllers\Api\FormationController;
use App\Http\Controllers\Api\InscriptionController;
use App\Http\Controllers\Api\ActualiteController;


use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\ImpactStatistiqueController;
use App\Http\Controllers\StatistiqueSiteController;
use App\Http\Controllers\ImpactAnneeController;
use App\Http\Controllers\Api\GalerieController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\AdminStatistiqueController;

Route::prefix('auth')->group(function () {


    /*
    |--------------------------------------------------------------------------
    | AUTHENTIFICATION
    |--------------------------------------------------------------------------
    */

    // Routes publiques

    Route::post('/register', [
        AuthController::class,
        'register'
    ]);

    Route::post('/login', [
        AuthController::class,
        'login'
    ]);


    /*
    |--------------------------------------------------------------------------
    | FORMATIONS PUBLIQUES
    |--------------------------------------------------------------------------
    */

    Route::get('/formations', [
        FormationController::class,
        'index'
    ]);

    Route::get('/formations/{id}', [
        FormationController::class,
        'show'
    ]);
    Route::get('/statistiques-site', [ImpactStatistiqueController::class, 'index']);

/*
    |--------------------------------------------------------------------------
    | ACTUALITÉS PUBLIQUES
    |--------------------------------------------------------------------------
    |
    | Visibles par tous les visiteurs du site (articles publiés seulement).
    |
    */

    Route::get('/actualites', [
        ActualiteController::class,
        'index'
    ]);

    Route::get('/actualites/{id}', [
        ActualiteController::class,
        'show'
    ]);



    /*
    |--------------------------------------------------------------------------
    | INSCRIPTION PUBLIQUE À UNE FORMATION
    |--------------------------------------------------------------------------
    |
    | Cette route permet à un visiteur :
    | - de créer son compte
    | - de créer son dossier apprenant
    | - de s'inscrire à une formation
    |
    | Elle est volontairement en dehors de auth:api.
    |
    */

    Route::post('/inscription-formation', [
        InscriptionController::class,
        'inscriptionPublique'
    ]);

Route::get('/impact', [ImpactStatistiqueController::class, 'index']);
Route::get('/statistiques-site', [StatistiqueSiteController::class, 'index']);
Route::get('/galeries', [GalerieController::class, 'index']);




/*
    |--------------------------------------------------------------------------
    | ROUTES PROTEGEES JWT
    |--------------------------------------------------------------------------
    */

    Route::middleware('auth:api')->group(function () {


        Route::get('/profile', [
            AuthController::class,
            'profile'
        ]);


        Route::put('/profile', [
            AuthController::class,
            'updateProfile'
        ]);


        Route::post('/logout', [
            AuthController::class,
            'logout'
        ]);

        /*
        |--------------------------------------------------------------------------
        | NOTIFICATIONS
        |--------------------------------------------------------------------------
        */

        Route::get('/notifications', [
            NotificationController::class,
            'index'
        ]);

        Route::get('/notifications/unread', [
            NotificationController::class,
            'unread'
        ]);

        Route::put('/notifications/{id}/read', [
            NotificationController::class,
            'markAsRead'
        ]);

        Route::put('/notifications/read-all', [
            NotificationController::class,
            'markAllAsRead'
        ]);

        Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);
        Route::delete('/notifications', [NotificationController::class, 'destroyAll']);

        /*
        |--------------------------------------------------------------------------
        | APPRENANTS
        |--------------------------------------------------------------------------
        */

        // Apprenant crée son dossier

        Route::middleware('role:apprenant,admin,gestionnaire')->group(function () {

            Route::post('/apprenants', [
                ApprenantController::class,
                'store'
            ]);

            Route::get('/mon-profil-apprenant', [
                ApprenantController::class,
                'monProfil'
            ]);

            Route::put('/mon-profil-apprenant', [
                ApprenantController::class,
                'updateMonProfil'
            ]);

        });


        // Gestion apprenants par admin/gestionnaire

        Route::middleware('role:admin,gestionnaire')->group(function () {

            Route::get('/apprenants', [
                ApprenantController::class,
                'index'
            ]);

            Route::get('/apprenants/{id}', [
                ApprenantController::class,
                'show'
            ]);

            Route::put('/apprenants/{id}', [
                ApprenantController::class,
                'update'
            ]);

            Route::delete('/apprenants/{id}', [
                ApprenantController::class,
                'destroy'
            ]);

        });


        /*
        |--------------------------------------------------------------------------
        | FORMATIONS
        |--------------------------------------------------------------------------
        */

        // Gestion formations admin / gestionnaire

        Route::middleware('role:admin,gestionnaire')->group(function () {

            Route::post('/formations', [
                FormationController::class,
                'store'
            ]);

            Route::put('/formations/{id}', [
                FormationController::class,
                'update'
            ]);

            Route::delete('/formations/{id}', [
                FormationController::class,
                'destroy'
            ]);

        });


        /*
        |--------------------------------------------------------------------------
        | INSCRIPTIONS FORMATIONS
        |--------------------------------------------------------------------------
        */


        // =====================================================
        // ADMIN / GESTIONNAIRE
        // =====================================================

        /*
        | Création complète :
        | User + Apprenant + Inscription
        */

        Route::middleware('role:admin,gestionnaire')->group(function () {

            Route::post('/inscriptions/complete', [
                InscriptionController::class,
                'inscriptionCompleteAdmin'
            ]);

        });


        // =====================================================
        // APPRENANT CONNECTÉ
        // =====================================================

        // L'apprenant peut demander une inscription

        Route::middleware('role:apprenant')->group(function () {

            Route::post('/inscriptions', [
                InscriptionController::class,
                'store'
            ]);

        });


        // =====================================================
        // VOIR LES INSCRIPTIONS
        // =====================================================

        // Apprenant + Admin + Gestionnaire

        Route::middleware('role:apprenant,admin,gestionnaire')->group(function () {

            Route::get('/inscriptions', [
                InscriptionController::class,
                'index'
            ]);

            Route::get('/inscriptions/{id}', [
                InscriptionController::class,
                'show'
            ]);

        });


        // =====================================================
        // MODIFICATION D'UNE INSCRIPTION
        // =====================================================

        // Apprenant + Admin + Gestionnaire
        //
        // IMPORTANT :
        // L'apprenant pourra modifier sa propre inscription.
        // Le Controller vérifie ensuite qu'il est bien
        // propriétaire de cette inscription.

        Route::middleware('role:apprenant,admin,gestionnaire')->group(function () {

            Route::put('/inscriptions/{id}', [
                InscriptionController::class,
                'update'
            ]);

        });


        // =====================================================
        // SUPPRESSION D'UNE INSCRIPTION
        // =====================================================

        // Seulement Admin + Gestionnaire

        Route::middleware('role:admin,gestionnaire')->group(function () {

            Route::delete('/inscriptions/{id}', [
                InscriptionController::class,
                'destroy'
            ]);

        });


        /*
        |--------------------------------------------------------------------------
        | DIPLÔMES / ATTESTATIONS
        |--------------------------------------------------------------------------
        */

        // =====================================================
        // APPRENANT
        // =====================================================

        Route::middleware('role:apprenant')->group(function () {

            // Envoyer une demande de diplôme ou d'attestation
            Route::post('/diplomes/demande', [
                DiplomeAttestationController::class,
                'demande'
            ]);

            // Consulter ses propres demandes
            Route::get('/diplomes/mes-demandes', [
                DiplomeAttestationController::class,
                'mesDemandes'
            ]);

            // Informations pour préremplir le formulaire de demande
            Route::get('/diplomes/pre-remplissage', [
                DiplomeAttestationController::class,
                'preRemplissage'
            ]);

            // Modifier sa propre demande (seulement si elle est en attente)
            Route::put('/diplomes/{id}/modifier-demande', [
                DiplomeAttestationController::class,
                'modifierDemande'
            ]);

        });


        // =====================================================
        // ADMIN / GESTIONNAIRE
        // =====================================================

        Route::middleware('role:admin,gestionnaire')->group(function () {

            // Consulter toutes les demandes
            Route::get('/diplomes', [
                DiplomeAttestationController::class,
                'index'
            ]);

            // Créer directement un document
            Route::post('/diplomes', [
                DiplomeAttestationController::class,
                'store'
            ]);

            // Consulter les détails d'une demande
            Route::get('/diplomes/{id}', [
                DiplomeAttestationController::class,
                'show'
            ]);

            // Valider ou refuser une demande
            Route::put('/diplomes/{id}', [
                DiplomeAttestationController::class,
                'update'
            ]);

            // Enregistrer le retrait physique du document
            Route::put('/diplomes/{id}/retrait', [
                DiplomeAttestationController::class,
                'marquerRetrait'
            ]);

            // Supprimer une demande
            Route::delete('/diplomes/{id}', [
                DiplomeAttestationController::class,
                'destroy'
            ]);


            Route::put('/impact', [ImpactStatistiqueController::class, 'update']);
            Route::get('/impact/annees', [ImpactAnneeController::class, 'index']);
            Route::put('/impact/annees', [ImpactAnneeController::class, 'update']);

        });


        /*
        |--------------------------------------------------------------------------
        | BOITE A IDEES
        |--------------------------------------------------------------------------
        */

        // Tous les rôles

        Route::middleware('role:apprenant,admin,gestionnaire')->group(function () {

            Route::get('/boite-idees', [
                BoiteIdeeController::class,
                'index'
            ]);

            Route::get('/boite-idees/{id}', [
                BoiteIdeeController::class,
                'show'
            ]);

            Route::put('/boite-idees/{id}', [
                BoiteIdeeController::class,
                'update'
            ]);

        });


        // Apprenant seulement

        Route::middleware('role:apprenant')->group(function () {

            Route::post('/boite-idees', [
                BoiteIdeeController::class,
                'store'
            ]);

        });


        // Admin / Gestionnaire

        Route::middleware('role:admin,gestionnaire')->group(function () {

            Route::delete('/boite-idees/{id}', [
                BoiteIdeeController::class,
                'destroy'
            ]);

        });


/*
        |--------------------------------------------------------------------------
        | ACTUALITÉS (GESTION)
        |--------------------------------------------------------------------------
        */

        // Admin / Gestionnaire

        Route::middleware('role:admin,gestionnaire')->group(function () {

            // Toutes les actualités, y compris les brouillons
            Route::get('/gestion-actualites', [
                ActualiteController::class,
                'indexAdmin'
            ]);

            // Créer une actualité
            Route::post('/actualites', [
                ActualiteController::class,
                'store'
            ]);

            // Modifier une actualité
            Route::put('/actualites/{id}', [
                ActualiteController::class,
                'update'
            ]);

            // Supprimer une actualité
            Route::delete('/actualites/{id}', [
                ActualiteController::class,
                'destroy'
            ]);



                    /*
        |--------------------------------------------------------------------------
        | GALERIE (GESTION)
        |--------------------------------------------------------------------------
        */

        Route::middleware('role:admin,gestionnaire')->group(function () {

            Route::get('/gestion-galeries', [GalerieController::class, 'indexAdmin']);
            Route::post('/galeries', [GalerieController::class, 'store']);
            Route::put('/galeries/{id}', [GalerieController::class, 'update']);
            Route::delete('/galeries/{id}', [GalerieController::class, 'destroy']);

        });

        });

/*
|--------------------------------------------------------------------------
| STATISTIQUES DU TABLEAU DE BORD
|--------------------------------------------------------------------------
*/

Route::middleware('role:admin,gestionnaire')->group(function () {

    Route::get('/admin/statistiques', [
        AdminStatistiqueController::class,
        'index'
    ]);

});

/*
|--------------------------------------------------------------------------
| GESTION DES UTILISATEURS
|--------------------------------------------------------------------------
*/

// Réservé à l'administrateur
Route::middleware('role:admin')->group(function () {

    // Liste et recherche des utilisateurs
    Route::get('/users', [UserController::class, 'index']);

    // Consulter un utilisateur
    Route::get('/users/{id}', [UserController::class, 'show']);

    // Ajouter un utilisateur
    Route::post('/users', [UserController::class, 'store']);

    // Modifier un utilisateur
    Route::put('/users/{id}', [UserController::class, 'update']);

    // Activer ou désactiver un compte
    Route::put('/users/{id}/toggle-status', [UserController::class, 'toggleStatus']);

    // Supprimer un utilisateur
    Route::delete('/users/{id}', [UserController::class, 'destroy']);

});


    });

});
