<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ strtoupper($demande->type_document) }}</title>

    @php
        $estDiplome = $demande->type_document === 'Diplome';
        $typeLabel = $estDiplome ? 'Diplôme' : 'Attestation de fin de formation';
        $typeCourt = $estDiplome ? 'diplôme' : 'attestation';

        $dateNaissance = $demande->date_naissance
            ? \Carbon\Carbon::parse($demande->date_naissance)->format('d/m/Y')
            : 'Non renseignée';

        $dateDelivrance = $demande->date_delivrance
            ? \Carbon\Carbon::parse($demande->date_delivrance)->format('d/m/Y')
            : 'Non renseignée';

        // Champs ajoutés (valeurs par défaut si absents de la base)
        $domaine = $demande->domaine ?? 'informatique';
        $niveau  = $demande->niveau ?? 'initial';
        $modules = $demande->modules ?? $demande->formation;

        $afficherInfos = !empty($demande->periode_formation) || !empty($demande->annee_academique);

        // Signature et cachet : dossier privé storage/app/cachets
        $image = function ($nom) {
            $chemin = storage_path('app/cachets/' . $nom);

            return is_file($chemin)
                ? 'data:image/png;base64,' . base64_encode(file_get_contents($chemin))
                : null;
        };

        // Image unique : cachet rond, nom du signataire et signature superposés
        $tampon = $image('tampon.png');
    @endphp

    <style>
        @page {
            size: A4 landscape;
            margin: 14px;
        }

        * { box-sizing: border-box; }

        body {
            font-family: DejaVu Sans, sans-serif;
            color: #263238;
            margin: 0;
            padding: 0;
            font-size: 13px;
        }

        table { border-collapse: collapse; }

        /* ================= CADRE ================= */

        .cadre-externe { border: 6px double #4a90d9; padding: 4px; }

        .cadre-interne {
            border: 1.5px solid #c49a36;
            padding: 8px 36px 6px 36px;
            text-align: center;
        }

        /* ================= EN-TÊTE ================= */

        .entete { width: 100%; }
        .entete td { vertical-align: middle; }
        .col-logo { width: 15%; text-align: left; }
        .col-drapeau { width: 15%; text-align: right; }
        .col-centre { width: 70%; text-align: center; }
        .logo { width: 66px; height: 66px; }
        .drapeau { width: 78px; height: 50px; }

        .republique { margin: 0; font-size: 12px; font-weight: bold; letter-spacing: 1px; }
        .devise { margin: 1px 0 0 0; font-size: 9px; font-weight: bold; color: #6b7685; }
        .devise .vert  { color: #00853f; }
        .devise .jaune { color: #f2b600; }
        .devise .rouge { color: #e31b23; }
        .ministere { margin: 8px 0 0 0; font-size: 10.5px; color: #55606e; }
        .centre-nom { margin: 4px 0 0 0; font-size: 15px; font-weight: bold; color: #244b82; }

        /* ================= FILET ET TITRE ================= */

        .filet {
            height: 2px;
            margin: 8px 0 0 0;
            border-top: 2px solid #21834a;
            border-bottom: 1px solid #c49a36;
        }

        .titre {
            margin: 8px 0 0 0;
            font-size: 27px;
            font-weight: bold;
            letter-spacing: 4px;
            text-transform: uppercase;
            color: #244b82;
        }

        .ornement { margin: 0 0 4px 0; font-size: 10px; letter-spacing: 6px; color: #c49a36; }

        /* ================= TEXTE ================= */

        .texte { margin: 0; font-size: 14px; line-height: 1.5; color: #37474f; }

        .nom {
            margin: 2px 0;
            font-size: 28px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #244b82;
        }

        .nom-soulignement { width: 240px; margin: 0 auto 4px auto; border-top: 1.5px solid #c49a36; }
        .modules { margin: 3px 0 5px 0; font-size: 17px; font-weight: bold; color: #21834a; }

        /* ================= INFORMATIONS ================= */

        .infos { width: 60%; margin: 0 auto; border-collapse: separate; border-spacing: 8px 0; }

        .infos td {
            padding: 4px 8px;
            background-color: #f6f8fc;
            border: 1px solid #dfe5f0;
            border-top: 3px solid #c49a36;
            text-align: center;
        }

        .infos .etiquette,
        .numero-boite .etiquette {
            display: block;
            font-size: 9.5px;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #7b8696;
        }

        .infos .valeur,
        .numero-boite .valeur {
            display: block;
            margin-top: 2px;
            font-size: 13.5px;
            font-weight: bold;
            color: #244b82;
        }

        .conclusion { margin: 6px 0 0 0; font-size: 13px; font-style: italic; color: #55606e; }

        /* ================= SIGNATURE ET CACHETS ================= */

        .bas { width: 100%; margin-top: 4px; }
        .bas td { vertical-align: top; }
        .bas .gauche { width: 50%; text-align: left; padding-top: 30px; }
        .bas .droite { width: 50%; text-align: center; }

        .numero-boite {
            display: inline-block;
            padding: 6px 14px;
            border: 1.5px solid #244b82;
            border-left: 5px solid #c49a36;
            text-align: left;
        }

        .fait-a { margin: 0 0 3px 0; font-size: 12.5px; color: #55606e; }

        .tampon { width: 165px; height: 165px; }

        /* ================= PIED ================= */

        .pied {
            margin-top: 4px;
            padding-top: 3px;
            border-top: 1px solid #21834a;
            font-size: 10px;
            color: #6b7685;
        }

        /* ====================================================
           RESPONSIVE (écran uniquement : ignoré par DomPDF)
           ==================================================== */

        @media screen {
            img { max-width: 100%; }
        }

        @media screen and (max-width: 1024px) {
            .cadre-interne { padding: 10px 22px 8px 22px; }
            .titre { font-size: 22px; letter-spacing: 3px; }
            .nom { font-size: 24px; }
            .modules { font-size: 15px; }
            .texte { font-size: 13px; }
            .conclusion { font-size: 12px; }
            .centre-nom { font-size: 14px; }
            .infos { width: 90%; }
        }

        @media screen and (max-width: 640px) {
            body { font-size: 12px; padding: 6px; }
            .cadre-externe { border-width: 4px; padding: 3px; }
            .cadre-interne { padding: 10px 12px 8px 12px; }

            .entete,
            .entete tbody,
            .entete tr,
            .entete td { display: block; width: 100%; }

            .col-logo,
            .col-drapeau,
            .col-centre { width: 100%; text-align: center; }

            .col-logo { margin-bottom: 6px; }
            .col-drapeau { margin-top: 8px; }
            .logo { width: 52px; height: 52px; }
            .drapeau { width: 60px; height: 38px; }
            .republique { font-size: 11px; }
            .ministere { font-size: 9.5px; }
            .centre-nom { font-size: 12.5px; }
            .titre { font-size: 17px; letter-spacing: 2px; line-height: 1.3; }
            .texte { font-size: 12.5px; }
            .nom { font-size: 20px; letter-spacing: 0; word-wrap: break-word; }
            .nom-soulignement { width: 60%; }
            .modules { font-size: 14px; }
            .conclusion { font-size: 11.5px; }

            .infos { width: 100%; border-spacing: 0; }
            .infos tbody,
            .infos tr,
            .infos td { display: block; width: 100%; }
            .infos td { margin-bottom: 8px; }

            .bas,
            .bas > tbody,
            .bas > tbody > tr,
            .bas > tbody > tr > td { display: block; width: 100%; }

            .bas .gauche,
            .bas .droite { width: 100%; text-align: center; padding-top: 0; }
            .bas .gauche { margin-bottom: 14px; }
            .numero-boite { text-align: left; }
            .pied { font-size: 9px; }
        }
    </style>
</head>

<body>

<div class="cadre-externe">
<div class="cadre-interne">

    <!-- ================= EN-TÊTE ================= -->

    <table class="entete">
        <tr>
            <td class="col-logo">
                @if (file_exists(public_path('images/logocre.png')))
                    <img src="{{ public_path('images/logocre.png') }}" class="logo" alt="Logo CRE">
                @endif
            </td>

            <td class="col-centre">
                <p class="republique">République du Sénégal</p>
                <p class="devise"><span class="vert">Un peuple</span>, <span class="jaune">un but</span>, <span class="rouge">une foi</span></p>
                <p class="ministere">Ministère de l'Enseignement Supérieur, de la Recherche et de l'Innovation</p>
                <p class="centre-nom">Centre de Recherche et d'Essais de Diougoup Peulh de Saint-Louis</p>
            </td>

            <td class="col-drapeau">
                @if (file_exists(public_path('images/drapeausenegal.png')))
                    <img src="{{ public_path('images/drapeausenegal.png') }}" class="drapeau" alt="Drapeau du Sénégal">
                @endif
            </td>
        </tr>
    </table>

    <div class="filet"></div>

    <!-- ================= TITRE ================= -->

    <div class="titre">{{ $typeLabel }}</div>
    <div class="ornement">&#9670; &#9670; &#9670;</div>

    <!-- ================= CORPS ================= -->

    <p class="texte">
        @if ($estDiplome)
            Le Centre de Recherche et d'Essais de Diougoup Peulh certifie que :
        @else
            Décernée à :
        @endif
    </p>

    <div class="nom">{{ $demande->prenom }} {{ $demande->nom }}</div>
    <div class="nom-soulignement"></div>

    <p class="texte">
        Né(e) le <strong>{{ $dateNaissance }}</strong>
        à <strong>{{ $demande->lieu_naissance ?: 'Non renseigné' }}</strong>,
        pour avoir suivi avec succès une formation en <strong>{{ $domaine }}</strong>
        de niveau <strong>{{ $niveau }}</strong>
        pour une durée de <strong>{{ $demande->duree_formation ?: 'Non renseignée' }}</strong>
        sur les modules suivants :
    </p>

    <div class="modules">&#8226; {{ $modules ?: 'Non renseignée' }}</div>

    <!-- ================= INFORMATIONS (si renseignées) ================= -->

    @if ($afficherInfos)
    <table class="infos">
        <tr>
            @if (!empty($demande->periode_formation))
            <td>
                <span class="etiquette">Période</span>
                <span class="valeur">{{ $demande->periode_formation }}</span>
            </td>
            @endif
            @if (!empty($demande->annee_academique))
            <td>
                <span class="etiquette">Année académique</span>
                <span class="valeur">{{ $demande->annee_academique }}</span>
            </td>
            @endif
        </tr>
    </table>
    @endif

    <p class="conclusion">
        En foi de quoi nous lui délivrons {{ $estDiplome ? 'ce présent' : 'cette présente' }}
        {{ $typeCourt }} pour servir et valoir ce que de droit.
    </p>

    <!-- ================= NUMÉRO ET SIGNATURE ================= -->

    <table class="bas">
        <tr>
            <td class="gauche">
                @if (!empty($demande->numero_document))
                <div class="numero-boite">
                    <span class="etiquette">Numéro du document</span>
                    <span class="valeur">{{ $demande->numero_document }}</span>
                </div>
                @endif
            </td>

            <td class="droite">
                <p class="fait-a">Fait à Saint-Louis, le {{ $dateDelivrance }}</p>

                <!-- Signature sur le cachet, avec le nom au centre -->
                @if ($tampon)
                    <img src="{{ $tampon }}" class="tampon" alt="Signature et cachet">
                @endif
            </td>
        </tr>
    </table>

    <!-- ================= PIED ================= -->

    <div class="pied">
        CRE DIOUGOUP PEULH - Centre de Recherche et d'Essais - Saint-Louis, Sénégal
    </div>

</div>
</div>

</body>
</html>
