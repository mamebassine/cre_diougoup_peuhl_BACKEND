<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Demande de diplôme ou attestation</title>

    @php
        $typeDocument = $demande->type_document === 'Diplome'
            ? 'Diplôme'
            : $demande->type_document;

        $dateDemande = \Carbon\Carbon::parse($demande->date_demande ?: now())->format('d/m/Y');
        $dateNaissance = \Carbon\Carbon::parse($demande->date_naissance)->format('d/m/Y');
    @endphp

    <style>
        @page {
            margin: 0;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #333333;
            line-height: 1.5;
            margin: 0;
            padding: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        /* ================= EN-TÊTE ================= */

        .header {
            background-color: #3B5998;
            color: #ffffff;
            padding: 18px 45px;
        }

        .header td {
            vertical-align: middle;
        }

        .logo-cell {
            width: 80px;
        }

        .logo-box {
            background-color: #ffffff;
            border-radius: 10px;
            padding: 5px;
            width: 62px;
            height: 62px;
            text-align: center;
        }

        .header-text {
            padding-left: 15px;
        }

        .header-text .centre {
            font-size: 9px;
            letter-spacing: 1px;
            color: #dbe4f5;
            margin: 0;
        }

        .header-text .nom {
            font-size: 18px;
            font-weight: bold;
            margin: 3px 0;
            color: #ffffff;
        }

        .header-text .ville {
            font-size: 9px;
            color: #dbe4f5;
            margin: 0;
        }

        .stripe {
            background-color: #2E7D32;
            height: 5px;
        }

        /* ================= CONTENU ================= */

        .content {
            padding: 20px 45px 0 45px;
        }

        .date {
            text-align: right;
            font-size: 10px;
            color: #555555;
            margin-bottom: 14px;
        }

        .document-title {
            background-color: #eef2f8;
            border-left: 5px solid #2E7D32;
            padding: 11px 15px;
            margin-bottom: 16px;
        }

        .document-title .petit {
            font-size: 8px;
            letter-spacing: 1px;
            color: #777777;
            margin: 0 0 2px 0;
        }

        .document-title .grand {
            font-size: 16px;
            font-weight: bold;
            color: #3B5998;
            margin: 0;
        }

        .objet {
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 1px solid #e3e8f0;
        }

        .objet strong {
            color: #3B5998;
        }

        p {
            margin: 8px 0;
            text-align: justify;
        }

        /* ================= SECTIONS ================= */

        .section-title {
            margin: 16px 0 6px 0;
            padding: 6px 10px;
            background-color: #3B5998;
            color: #ffffff;
            font-size: 9.5px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        .info td {
            padding: 6px 10px;
            border-bottom: 1px solid #e8ecf3;
            vertical-align: top;
        }

        .info td.label {
            width: 30%;
            background-color: #f5f7fb;
            font-weight: bold;
            color: #3B5998;
        }

        .info td.valeur {
            color: #222222;
        }

        /* ================= SIGNATURE ================= */

        .signature-table {
            margin-top: 18px;
        }

        .signature-table td {
            vertical-align: top;
        }

        .signature-box {
            width: 230px;
            border: 1px solid #c9d3e6;
            border-radius: 6px;
            padding: 10px 14px;
            text-align: center;
        }

        .signature-title {
            font-size: 9px;
            font-weight: bold;
            color: #3B5998;
            margin: 0;
        }

        .signature-space {
            height: 42px;
        }

        .signature-name {
            font-weight: bold;
            color: #222222;
            margin: 0;
            border-top: 1px dashed #aab4c8;
            padding-top: 5px;
        }

        /* ================= PIED DE PAGE ================= */

        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 8px 45px 10px 45px;
            border-top: 3px solid #2E7D32;
            background-color: #f5f7fb;
            text-align: center;
            font-size: 8px;
            color: #555555;
        }

        .footer strong {
            color: #3B5998;
        }
    </style>
</head>

<body>

    <!-- ================= EN-TÊTE ================= -->

    <div class="header">
        <table>
            <tr>
                @if (file_exists(public_path('images/logocre.png')))
                    <td class="logo-cell">
                        <div class="logo-box">
                            <img src="{{ public_path('images/logocre.png') }}" width="52" height="52" alt="Logo CRE">
                        </div>
                    </td>
                @endif

                <td class="header-text">
                    <p class="centre">CENTRE DE RECHERCHE ET D'ESSAI</p>
                    <p class="nom">CRE DIOUGOUP PEULH</p>
                    <p class="ville">Saint-Louis - Sénégal</p>
                </td>
            </tr>
        </table>
    </div>

    <div class="stripe"></div>

    <!-- ================= CONTENU ================= -->

    <div class="content">

        <div class="date">
            {{ $demande->lieu_demande ?: 'Saint-Louis' }}, le <strong>{{ $dateDemande }}</strong>
        </div>

        <div class="document-title">
            <p class="petit">LETTRE DE DEMANDE</p>
            <p class="grand">DEMANDE DE {{ mb_strtoupper($typeDocument) }}</p>
        </div>

        <div class="objet">
            <strong>Objet :</strong>
            Demande de délivrance d'un(e) {{ mb_strtolower($typeDocument) }}.
        </div>

        <p>Madame, Monsieur,</p>

        <p>
            Je soussigné(e), <strong>{{ $demande->prenom }} {{ $demande->nom }}</strong>,
            né(e) le {{ $dateNaissance }} à {{ $demande->lieu_naissance }},
            ai l'honneur de solliciter auprès de votre établissement la délivrance
            de mon {{ mb_strtolower($typeDocument) }}, à la suite de la formation
            suivie au sein du CRE Diougoup Peulh.
        </p>

        <!-- ===== I. INFORMATIONS PERSONNELLES ===== -->

        <div class="section-title">I. INFORMATIONS PERSONNELLES DE L'APPRENANT</div>

        <table class="info">
            <tr>
                <td class="label">Prénom et nom</td>
                <td class="valeur">{{ $demande->prenom }} {{ $demande->nom }}</td>
            </tr>
            <tr>
                <td class="label">Date de naissance</td>
                <td class="valeur">{{ $dateNaissance }}</td>
            </tr>
            <tr>
                <td class="label">Lieu de naissance</td>
                <td class="valeur">{{ $demande->lieu_naissance }}</td>
            </tr>
            <tr>
                <td class="label">Téléphone</td>
                <td class="valeur">{{ $demande->telephone }}</td>
            </tr>
            <tr>
                <td class="label">Adresse</td>
                <td class="valeur">{{ $demande->adresse }}</td>
            </tr>
        </table>

        <!-- ===== II. FORMATION ===== -->

        <div class="section-title">II. INFORMATIONS SUR LA FORMATION SUIVIE</div>

        <table class="info">
            <tr>
                <td class="label">Formation</td>
                <td class="valeur"><strong>{{ $demande->formation }}</strong></td>
            </tr>
            <tr>
                <td class="label">Durée</td>
                <td class="valeur">{{ $demande->duree_formation ?: 'Non renseignée' }}</td>
            </tr>
            <tr>
                <td class="label">Période</td>
                <td class="valeur">{{ $demande->periode_formation ?: 'Non renseignée' }}</td>
            </tr>
            <tr>
                <td class="label">Année académique</td>
                <td class="valeur">{{ $demande->annee_academique ?: 'Non renseignée' }}</td>
            </tr>
        </table>

        <p style="margin-top: 14px;">
            Je vous remercie de l'attention portée à ma demande et vous prie
            de bien vouloir prendre les dispositions nécessaires à son traitement.
        </p>

        <p>
            Dans l'attente d'une suite favorable, veuillez agréer,
            Madame, Monsieur, l'expression de mes salutations respectueuses.
        </p>

        <!-- ===== SIGNATURE ===== -->

        <table class="signature-table">
            <tr>
                <td></td>
                <td style="width: 230px;">
                    <div class="signature-box">
                        <p class="signature-title">Signature de l'apprenant(e)</p>
                        <div class="signature-space"></div>
                        <p class="signature-name">{{ $demande->prenom }} {{ $demande->nom }}</p>
                    </div>
                </td>
            </tr>
        </table>

    </div>

    <!-- ================= PIED DE PAGE ================= -->

    <div class="footer">
        <strong>CRE DIOUGOUP PEULH</strong> - Centre de Recherche et d'Essai<br>
        Saint-Louis, Sénégal &nbsp;|&nbsp; Document généré automatiquement.
    </div>

</body>
</html>
