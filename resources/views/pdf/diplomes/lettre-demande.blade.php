<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Demande de diplome ou attestation</title>

    <style>
        @page {
            margin: 25px 40px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #333333;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .header {
            text-align: center;
            border-bottom: 3px solid #3B5998;
            padding-bottom: 9px;
            margin-bottom: 15px;
        }

        .header h2 {
            font-size: 15px;
            color: #3B5998;
            margin: 2px 0;
        }

        .header h3 {
            font-size: 13px;
            color: #2E7D32;
            margin: 2px 0;
        }

        .header p {
            font-size: 9px;
            margin: 2px 0;
        }

        .date {
            text-align: right;
            margin: 12px 0;
        }

        .document-title {
            text-align: center;
            border: 1px solid #3B5998;
            padding: 8px;
            margin: 12px 0 15px 0;
            color: #3B5998;
            font-size: 14px;
            font-weight: bold;
        }

        .objet {
            margin-bottom: 10px;
        }

        .objet strong {
            color: #3B5998;
        }

        p {
            margin: 7px 0;
        }

        .section-title {
            background-color: #eef2f8;
            padding: 5px 8px;
            margin: 12px 0 6px 0;
            color: #3B5998;
            font-size: 10px;
            font-weight: bold;
        }

        .info td {
            padding: 4px 6px;
            border-bottom: 1px solid #eeeeee;
            vertical-align: top;
        }

        .info td.label {
            width: 32%;
            font-weight: bold;
            color: #333333;
        }

        .signature {
            margin-top: 20px;
            text-align: right;
        }

        .signature-title {
            color: #3B5998;
            font-weight: bold;
        }

        .signature-line {
            margin-top: 28px;
        }

        .footer {
            border-top: 1px solid #2E7D32;
            margin-top: 22px;
            padding-top: 6px;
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

    <div class="header">
        @if (file_exists(public_path('images/logocre.png')))
            <img src="{{ public_path('images/logocre.png') }}" width="65" height="65" alt="Logo CRE">
        @endif

        <h2>CENTRE DE RECHERCHE ET D'ESSAI</h2>
        <h3>CRE DIOUGOUP PEULH</h3>
        <p>Saint-Louis - Sénégal</p>
    </div>

    <div class="date">
        <strong>
            {{ $demande->lieu_demande ?: 'Saint-Louis' }}, le
            {{ \Carbon\Carbon::parse($demande->date_demande ?: now())->format('d/m/Y') }}
        </strong>
    </div>

    <div class="document-title">
        DEMANDE DE {{ strtoupper($demande->type_document) }}
    </div>

    <div class="objet">
        <strong>Objet :</strong>
        Demande de délivrance d'un(e) {{ strtolower($demande->type_document) }}.
    </div>

    <p>Madame, Monsieur,</p>

    <p>
        Je soussigné(e), <strong>{{ $demande->prenom }} {{ $demande->nom }}</strong>,
        né(e) le {{ \Carbon\Carbon::parse($demande->date_naissance)->format('d/m/Y') }}
        à {{ $demande->lieu_naissance }}, ai l'honneur de solliciter
        auprès de votre établissement la délivrance de mon
        {{ strtolower($demande->type_document) }}, à la suite de la formation
        suivie au sein du CRE Diougoup Peulh.
    </p>

    <div class="section-title">I. INFORMATIONS PERSONNELLES DE L'APPRENANT</div>

    <table class="info">
        <tr>
            <td class="label">Prénom et nom :</td>
            <td>{{ $demande->prenom }} {{ $demande->nom }}</td>
        </tr>
        <tr>
            <td class="label">Date de naissance :</td>
            <td>{{ \Carbon\Carbon::parse($demande->date_naissance)->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td class="label">Lieu de naissance :</td>
            <td>{{ $demande->lieu_naissance }}</td>
        </tr>
        <tr>
            <td class="label">Téléphone :</td>
            <td>{{ $demande->telephone }}</td>
        </tr>
        <tr>
            <td class="label">Adresse :</td>
            <td>{{ $demande->adresse }}</td>
        </tr>
    </table>

    <div class="section-title">II. INFORMATIONS SUR LA FORMATION SUIVIE</div>

    <table class="info">
        <tr>
            <td class="label">Formation :</td>
            <td>{{ $demande->formation }}</td>
        </tr>
        <tr>
            <td class="label">Durée :</td>
            <td>{{ $demande->duree_formation ?: 'Non renseignée' }}</td>
        </tr>
        <tr>
            <td class="label">Période :</td>
            <td>{{ $demande->periode_formation ?: 'Non renseignée' }}</td>
        </tr>
        <tr>
            <td class="label">Module suivi :</td>
            <td>{{ $demande->module_suivi ?: 'Non renseigné' }}</td>
        </tr>
        <tr>
            <td class="label">Année académique :</td>
            <td>{{ $demande->annee_academique ?: 'Non renseignée' }}</td>
        </tr>
    </table>

    <p>
        Je vous remercie de l'attention portée à ma demande et vous prie
        de bien vouloir prendre les dispositions nécessaires à son traitement.
    </p>

    <p>
        Dans l'attente d'une suite favorable, veuillez agréer,
        Madame, Monsieur, l'expression de mes salutations respectueuses.
    </p>

    <div class="signature">
        <div class="signature-title">Signature de l'apprenant(e)</div>
        <div class="signature-line">__________________________</div>
        <strong>{{ $demande->prenom }} {{ $demande->nom }}</strong>
    </div>

    <div class="footer">
        <strong>CRE DIOUGOUP PEULH</strong><br>
        Centre de Recherche et d'Essai - Saint-Louis, Sénégal<br>
        Document généré automatiquement.
    </div>

</body>
</html>
