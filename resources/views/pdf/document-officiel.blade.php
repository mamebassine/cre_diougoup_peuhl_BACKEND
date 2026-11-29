<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{{ strtoupper($demande->type_document) }}</title>

    @php
        $estDiplome = $demande->type_document === 'Diplome';
        $typeLabel = $estDiplome ? 'Diplôme' : 'Attestation';

        $dateNaissance = $demande->date_naissance
            ? \Carbon\Carbon::parse($demande->date_naissance)->format('d/m/Y')
            : 'Non renseignée';

        $dateDelivrance = $demande->date_delivrance
            ? \Carbon\Carbon::parse($demande->date_delivrance)->format('d/m/Y')
            : 'Non renseignée';
    @endphp

    <style>
        @page {
            size: A4 landscape;
            margin: 18px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            color: #263238;
            margin: 0;
            padding: 0;
            font-size: 12px;
        }

        table {
            border-collapse: collapse;
        }

        /* ================= CADRE ================= */

        .cadre-externe {
            border: 5px solid #244b82;
            padding: 5px;
        }

        .cadre-interne {
            border: 1.5px solid #c49a36;
            padding: 14px 36px 12px 36px;
            text-align: center;
        }

        /* ================= EN-TÊTE ================= */

        .entete {
            width: 100%;
        }

        .entete td {
            vertical-align: middle;
        }

        .col-logo {
            width: 18%;
            text-align: left;
        }

        .col-drapeau {
            width: 18%;
            text-align: right;
        }

        .col-centre {
            width: 64%;
            text-align: center;
        }

        .logo {
            width: 62px;
            height: 62px;
        }

        .drapeau {
            width: 72px;
            height: 46px;
        }

        .republique {
            margin: 0;
            font-size: 9px;
            letter-spacing: 2px;
            color: #6b7685;
        }

        .centre-nom {
            margin: 4px 0 2px 0;
            font-size: 19px;
            font-weight: bold;
            color: #244b82;
        }

        .centre-sous {
            margin: 0;
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 1px;
            color: #21834a;
        }

        .centre-ville {
            margin: 3px 0 0 0;
            font-size: 10px;
            color: #6b7685;
        }

        /* ================= FILET ================= */

        .filet {
            height: 2px;
            margin: 10px 0 0 0;
            border-top: 2px solid #21834a;
            border-bottom: 1px solid #c49a36;
        }

        /* ================= TITRE ================= */

        .titre {
            margin: 14px 0 0 0;
            font-size: 30px;
            font-weight: bold;
            letter-spacing: 8px;
            text-transform: uppercase;
            color: #244b82;
        }

        .ornement {
            margin: 4px 0 10px 0;
            font-size: 11px;
            letter-spacing: 6px;
            color: #c49a36;
        }

        /* ================= TEXTE ================= */

        .texte {
            margin: 0;
            font-size: 13px;
            line-height: 1.7;
            color: #37474f;
        }

        .nom {
            margin: 8px 0 6px 0;
            font-size: 26px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #244b82;
        }

        .nom-soulignement {
            width: 240px;
            margin: 0 auto 8px auto;
            border-top: 1.5px solid #c49a36;
        }

        .formation {
            margin: 6px 0 12px 0;
            font-size: 18px;
            font-weight: bold;
            color: #21834a;
        }

        /* ================= INFORMATIONS ================= */

        .infos {
            width: 80%;
            margin: 0 auto;
            border-collapse: separate;
            border-spacing: 8px 0;
        }

        .infos td {
            width: 33%;
            padding: 7px 8px;
            background-color: #f6f8fc;
            border: 1px solid #dfe5f0;
            border-top: 3px solid #c49a36;
            text-align: center;
        }

        .infos .etiquette {
            display: block;
            font-size: 8.5px;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #7b8696;
        }

        .infos .valeur {
            display: block;
            margin-top: 3px;
            font-size: 12.5px;
            font-weight: bold;
            color: #244b82;
        }

        /* ================= CONCLUSION ================= */

        .conclusion {
            margin: 12px 0 0 0;
            font-size: 11.5px;
            font-style: italic;
            color: #55606e;
        }

        /* ================= SIGNATURE ================= */

        .bas {
            width: 100%;
            margin-top: 12px;
        }

        .bas td {
            vertical-align: top;
        }

        .bas .gauche {
            width: 50%;
            text-align: left;
            padding-top: 14px;
        }

        .bas .droite {
            width: 50%;
            text-align: center;
        }

        .numero-boite {
            display: inline-block;
            padding: 8px 16px;
            border: 1.5px solid #244b82;
            border-left: 5px solid #c49a36;
            text-align: left;
        }

        .numero-boite .etiquette {
            display: block;
            font-size: 8.5px;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #7b8696;
        }

        .numero-boite .valeur {
            display: block;
            margin-top: 3px;
            font-size: 13px;
            font-weight: bold;
            color: #244b82;
        }

        .direction {
            margin: 0;
            font-size: 13px;
            font-weight: bold;
            color: #244b82;
        }

        .fait-a {
            margin: 3px 0 0 0;
            font-size: 11px;
            color: #55606e;
        }

        .espace-signature {
            height: 42px;
        }

        .ligne-signature {
            width: 210px;
            margin: 0 auto;
            border-top: 1px solid #263238;
            padding-top: 4px;
            font-size: 9.5px;
            color: #6b7685;
        }

        /* ================= PIED ================= */

        .pied {
            margin-top: 10px;
            padding-top: 6px;
            border-top: 1px solid #21834a;
            font-size: 9px;
            color: #6b7685;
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
                <p class="republique">RÉPUBLIQUE DU SÉNÉGALQ</p>
                <p class="centre-nom">CENTRE DE RECHERCHE ET D'ESSAI</p>
                <p class="centre-sous">CRE DIOUGOUP PEULHD</p>
                <p class="centre-ville">Saint-Louis - Sénégal</p>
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
        Le Centre de Recherche et d'Essai CRE Diougoup Peulh certifie que :
    </p>

    <div class="nom">{{ $demande->prenom }} {{ $demande->nom }}</div>
    <div class="nom-soulignement"></div>

    <p class="texte">
        Né(e) le <strong>{{ $dateNaissance }}</strong>
        à <strong>{{ $demande->lieu_naissance ?: 'Non renseigné' }}</strong>,
        a suivi avec succès la formation :
    </p>

    <div class="formation">{{ $demande->formation ?: 'Non renseignée' }}</div>

    <!-- ================= INFORMATIONS ================= -->

    <table class="infos">
        <tr>
            <td>
                <span class="etiquette">Durée</span>
                <span class="valeur">{{ $demande->duree_formation ?: 'Non renseignée' }}</span>
            </td>
            <td>
                <span class="etiquette">Période</span>
                <span class="valeur">{{ $demande->periode_formation ?: 'Non renseignée' }}</span>
            </td>
            <td>
                <span class="etiquette">Année académique</span>
                <span class="valeur">{{ $demande->annee_academique ?: 'Non renseignée' }}</span>
            </td>
        </tr>
    </table>

    <p class="conclusion">
        En foi de quoi, le présent {{ mb_strtolower($typeLabel) }} lui est délivré
        pour servir et valoir ce que de droit.
    </p>

    <!-- ================= NUMÉRO ET SIGNATURE ================= -->

    <table class="bas">
        <tr>
            <td class="gauche">
                <div class="numero-boite">
                    <span class="etiquette">Numéro du document</span>
                    <span class="valeur">{{ $demande->numero_document ?: 'Non renseigné' }}</span>
                </div>
            </td>

            <td class="droite">
                <p class="direction">La Direction</p>
                <p class="fait-a">Fait à Saint-Louis, le {{ $dateDelivrance }}</p>

                <div class="espace-signature"></div>

                <div class="ligne-signature">Signature et cachet</div>
            </td>
        </tr>
    </table>

    <!-- ================= PIED ================= -->

    <div class="pied">
        CRE DIOUGOUP PEULH - Centre de Recherche et d'Essai - Saint-Louis, Sénégal
    </div>

</div>
</div>

</body>
</html>
