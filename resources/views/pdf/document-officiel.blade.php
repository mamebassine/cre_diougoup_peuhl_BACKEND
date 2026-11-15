
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{{ strtoupper($demande->type_document) }}</title>

    <style>
        @page {
            size: A4 landscape;
            margin: 25px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            color: #263238;
            margin: 0;
            font-size: 12px;
        }

        .document {
            border: 6px double #244b82;
            outline: 2px solid #c49a36;
            padding: 20px 35px;
            min-height: 490px;
            text-align: center;
        }

        .header {
            border-bottom: 2px solid #21834a;
            padding-bottom: 10px;
        }

        .images {
            width: 100%;
            margin-bottom: 5px;
        }

        .images td {
            width: 50%;
            text-align: center;
        }

        .logo {
            width: 65px;
            height: 65px;
        }

        .drapeau {
            width: 75px;
            height: 48px;
        }

        .header h2 {
            color: #244b82;
            font-size: 18px;
            margin: 4px;
        }

        .header h3 {
            color: #21834a;
            font-size: 16px;
            margin: 4px;
        }

        .header p {
            margin: 3px;
            font-size: 11px;
        }

        .titre {
            color: #244b82;
            font-size: 25px;
            font-weight: bold;
            margin: 18px 0;
            text-transform: uppercase;
        }

        .texte {
            font-size: 13px;
            line-height: 1.7;
        }

        .nom {
            color: #244b82;
            font-size: 22px;
            font-weight: bold;
            text-transform: uppercase;
            margin: 12px 0;
        }

        .formation {
            color: #21834a;
            font-size: 17px;
            font-weight: bold;
            margin: 12px 0;
        }

        .informations {
            margin-top: 12px;
            line-height: 1.6;
        }

        .numero {
            margin-top: 12px;
            font-weight: bold;
            color: #244b82;
        }

        .signature {
            margin-top: 18px;
            text-align: right;
            padding-right: 20px;
            line-height: 1.7;
        }

        .espace-signature {
            height: 45px;
        }

        .signature strong {
            color: #244b82;
        }

        .footer {
            border-top: 1px solid #21834a;
            margin-top: 12px;
            padding-top: 7px;
            font-size: 9px;
            color: #555;
        }
    </style>
</head>

<body>
    <div class="document">

        <div class="header">
            <table class="images">
                <tr>
                    <td>
                        <img
                            src="{{ public_path('images/logocre.png') }}"
                            class="logo"
                            alt="Logo CRE"
                        >
                    </td>
                    <td>
                        <img
                            src="{{ public_path('images/drapeausenegal.png') }}"
                            class="drapeau"
                            alt="Drapeau du Sénégal"
                        >
                    </td>
                </tr>
            </table>

            <h2>CENTRE DE RECHERCHE ET D'ESSAI</h2>
            <h3>CRE DIOUGOUP PEULH</h3>
            <p>Saint-Louis - Sénégal</p>
        </div>

        <div class="titre">
            {{ $demande->type_document === 'Diplome' ? 'Diplôme' : 'Attestation' }}
        </div>

        <div class="texte">
            Le Centre de Recherche et d'Essai CRE Diougoup Peulh
            certifie que :
        </div>

        <div class="nom">
            {{ $demande->prenom }} {{ $demande->nom }}
        </div>

        <div class="texte">
            Né(e) le
            {{ $demande->date_naissance ? \Carbon\Carbon::parse($demande->date_naissance)->format('d/m/Y') : 'Non renseignée' }}
            à {{ $demande->lieu_naissance ?: 'Non renseigné' }},
            a suivi avec succès la formation :
        </div>

        <div class="formation">
            {{ $demande->formation ?: 'Non renseignée' }}
        </div>

        <div class="informations">
            <p><strong>Durée :</strong> {{ $demande->duree_formation ?: 'Non renseignée' }}</p>
            <p><strong>Période :</strong> {{ $demande->periode_formation ?: 'Non renseignée' }}</p>
            <p><strong>Module suivi :</strong> {{ $demande->module_suivi ?: 'Non renseigné' }}</p>
            <p><strong>Année académique :</strong> {{ $demande->annee_academique ?: 'Non renseignée' }}</p>
        </div>

        <div class="numero">
            Numéro du document : {{ $demande->numero_document ?: 'Non renseigné' }}
        </div>

        <div class="signature">
            <strong>La Direction</strong>
            <br>
            Fait à Saint-Louis, le
            {{ $demande->date_delivrance ? \Carbon\Carbon::parse($demande->date_delivrance)->format('d/m/Y') : 'Non renseignée' }}

            <div class="espace-signature"></div>

            Signature et cachet
        </div>

        <div class="footer">
            CRE DIOUGOUP PEULH - Centre de Recherche et d'Essai
            - Saint-Louis, Sénégal
        </div>

    </div>
</body>
</html>
