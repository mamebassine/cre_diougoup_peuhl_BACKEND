<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Demande de diplôme ou attestation</title>

    @php
        $typeDocument = $demande->type_document === 'Diplome'
            ? 'Diplôme'
            : $demande->type_document;

        $typeLower = mb_strtolower($typeDocument);

        // "DEMANDE DE DIPLÔME" / "DEMANDE D'ATTESTATION"
        $voyelle = preg_match('/^[aeiouyàâéèêëîïôùûh]/iu', $typeDocument);
        $titreDemande = 'DEMANDE ' . ($voyelle ? "D'" : 'DE ') . mb_strtoupper($typeDocument);

        $dateDemande = \Carbon\Carbon::parse($demande->date_demande ?: now())->format('d/m/Y');
        $dateNaissance = $demande->date_naissance
            ? \Carbon\Carbon::parse($demande->date_naissance)->format('d/m/Y')
            : 'Non renseignée';

        // Destinataire (modèle papier)
        $destinataire = 'Modou DIOUF';

        // Module suivi (valeur par défaut : la formation)
        $modules = $demande->modules ?? $demande->formation;

        // Signature de l'apprenant (Base64 enregistrée en base)
        $signature = optional(\App\Models\Apprenant::find($demande->apprenant_id))->signature;
    @endphp

    <style>
        @page {
            margin: 0;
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

        /* ================= EN-TÊTE ================= */

        .header {
            background-color: #3B5998;
            color: #ffffff;
            padding: 14px 45px;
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

        .header-text .ministere {
            font-size: 9px;
            font-weight: bold;
            color: #ffffff;
            margin: 0;
        }

        .header-text .direction {
            font-size: 7.5px;
            color: #dbe4f5;
            margin: 1px 0 0 0;
        }

        .header-text .centre {
            font-size: 9px;
            letter-spacing: 0.5px;
            color: #dbe4f5;
            margin: 5px 0 0 0;
        }

        .header-text .nom {
            font-size: 17px;
            font-weight: bold;
            margin: 2px 0;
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
            padding: 14px 45px 0 45px;
        }

        .date {
            text-align: right;
            font-size: 10px;
            color: #555555;
            margin-bottom: 10px;
        }

        .document-title {
            background-color: #eef2f8;
            border-left: 5px solid #2E7D32;
            padding: 8px 15px;
            margin-bottom: 8px;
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

        .separateur {
            border-top: 1px dashed #8a94a8;
            margin: 8px 0 0 0;
        }

        /* ================= DESTINATAIRE ================= */

        .destinataire {
            margin: 12px 0 0 0;
            text-align: right;
        }

        .destinataire .a {
            font-size: 11px;
            margin: 0;
            color: #333333;
        }

        .destinataire .fonction {
            font-size: 10.5px;
            font-weight: bold;
            margin: 2px 0 0 0;
            color: #3B5998;
        }

        /* ================= OBJET ================= */

        .objet {
            margin: 12px 0 10px 0;
            padding-bottom: 6px;
            border-bottom: 1px solid #e3e8f0;
            font-size: 11px;
        }

        .objet strong {
            color: #3B5998;
        }

        .objet .objet-texte {
            font-weight: bold;
            color: #222222;
        }

        p {
            margin: 7px 0;
            text-align: justify;
        }

        /* ================= SECTIONS ================= */

        .section-title {
            margin: 10px 0 5px 0;
            padding: 5px 10px;
            background-color: #3B5998;
            color: #ffffff;
            font-size: 9.5px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        .info td {
            padding: 4px 10px;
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
            margin-top: 12px;
        }

        .signature-table td {
            vertical-align: top;
        }

        .signature-box {
            width: 230px;
            border: 1px solid #c9d3e6;
            border-radius: 6px;
            padding: 8px 14px;
            text-align: center;
        }

        .signature-title {
            font-size: 10px;
            font-weight: bold;
            font-style: italic;
            text-decoration: underline;
            color: #3B5998;
            margin: 0;
            text-align: center;
        }

        .signature-space {
            height: 45px;
        }

        .signature-image {
            height: 45px;
            max-width: 190px;
        }

        .signature-name {
            font-weight: bold;
            color: #222222;
            margin: 0;
            border-top: 1px dashed #aab4c8;
            padding-top: 5px;
            text-align: center;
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

        /* ====================================================
           RESPONSIVE (écran uniquement : ignoré par DomPDF)
           ==================================================== */

        @media screen {
            body { background: #eef1f6; }
            img { max-width: 100%; }

            /* Aperçu en "feuille" centrée sur grand écran */
            .page {
                max-width: 800px;
                margin: 0 auto;
                background: #ffffff;
                box-shadow: 0 2px 12px rgba(0, 0, 0, 0.12);
                padding-bottom: 10px;
            }

            /* Le pied de page ne doit pas recouvrir le contenu à l'écran */
            .footer { position: static; margin-top: 18px; }
        }

        /* ---------- Tablette ---------- */
        @media screen and (max-width: 1024px) {
            .page { max-width: 100%; }
            .header { padding: 14px 28px; }
            .content { padding: 14px 28px 0 28px; }
            .footer { padding: 8px 28px 10px 28px; }
        }

        /* ---------- Mobile ---------- */
        @media screen and (max-width: 640px) {
            body { font-size: 11px; }

            .header { padding: 12px 16px; }

            /* En-tête empilé : logo puis textes */
            .header table,
            .header tbody,
            .header tr,
            .header td { display: block; width: 100%; }

            .logo-cell { width: 100%; margin-bottom: 8px; }
            .logo-box { margin: 0 auto; }

            .header-text { padding-left: 0; text-align: center; }
            .header-text .ministere { font-size: 9px; }
            .header-text .direction { font-size: 7.5px; }
            .header-text .nom { font-size: 15px; }

            .content { padding: 12px 16px 0 16px; }
            .date { text-align: left; }

            .document-title { padding: 8px 12px; }
            .document-title .grand { font-size: 14px; }

            .destinataire { text-align: left; }

            p { text-align: left; }

            /* Tableaux d'infos */
            .info td { padding: 5px 8px; word-wrap: break-word; }
            .info td.label { width: 40%; }

            /* Signature pleine largeur */
            .signature-table,
            .signature-table tbody,
            .signature-table tr,
            .signature-table td { display: block; width: 100% !important; }

            .signature-box { width: 100%; }

            .footer { padding: 8px 16px 10px 16px; }
        }

        /* ---------- Très petit écran : libellés au-dessus des valeurs ---------- */
        @media screen and (max-width: 420px) {
            .info,
            .info tbody,
            .info tr,
            .info td,
            .info td.label { display: block; width: 100%; }

            .info tr { margin-bottom: 4px; }
            .info td.valeur { padding-top: 2px; }
        }
    </style>
</head>

<body>
<div class="page">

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
                    <p class="ministere">Ministère de l'Enseignement Supérieur, de la Recherche et de l'Innovation</p>
                    <p class="direction">Direction de l'Innovation, de la Valorisation, de la Propriété Intellectuelle et du Transfert de Technologie</p>
                    <p class="centre">Centre de Recherche et d'Essais de Diougoup Peulh</p>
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
            <p class="grand">{{ $titreDemande }}</p>
        </div>

        <div class="separateur"></div>

        <!-- ===== INFORMATIONS DE L'APPRENANT ===== -->

        <div class="section-title">INFORMATIONS DE L'APPRENANT</div>

        <table class="info">
            <tr>
                <td class="label">Nom</td>
                <td class="valeur">{{ $demande->nom }}</td>
            </tr>
            <tr>
                <td class="label">Prénom</td>
                <td class="valeur">{{ $demande->prenom }}</td>
            </tr>
            <tr>
                <td class="label">Date et lieu de naissance</td>
                <td class="valeur">{{ $dateNaissance }} à {{ $demande->lieu_naissance ?: 'Non renseigné' }}</td>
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

        <!-- ===== DESTINATAIRE ===== -->

        <div class="destinataire">
            <p class="a">À Monsieur <strong>{{ $destinataire }}</strong></p>
            <p class="fonction">Gestionnaire du Centre de Recherche et d'Essais de Diougoup Peulh</p>
        </div>

        <!-- ===== OBJET ===== -->

        <div class="objet">
            <strong>Objet :</strong>
            <span class="objet-texte">Retrait {{ $typeLower }}</span>
        </div>

        <p><strong>Monsieur,</strong></p>

        <p>
            Je viens par la présente solliciter mon {{ $typeLower }} par rapport à la
            formation que j'ai suivie dans votre Centre de Recherche et d'Essais,
            placé sous la tutelle du Ministère de l'Enseignement Supérieur et de la Recherche.
        </p>

        <!-- ===== FORMATION SUIVIE ===== -->

        <div class="section-title">INFORMATIONS SUR LA FORMATION SUIVIE</div>

        <table class="info">
            <tr>
                <td class="label">Durée de la formation</td>
                <td class="valeur">{{ $demande->duree_formation ?: 'Non renseignée' }}</td>
            </tr>
            <tr>
                <td class="label">Période</td>
                <td class="valeur">{{ $demande->periode_formation ?: 'Non renseignée' }}</td>
            </tr>
            <tr>
                <td class="label">Module suivi</td>
                <td class="valeur"><strong>{{ $modules ?: 'Non renseigné' }}</strong></td>
            </tr>
            @if (!empty($demande->annee_academique))
            <tr>
                <td class="label">Année académique</td>
                <td class="valeur">{{ $demande->annee_academique }}</td>
            </tr>
            @endif
        </table>

        <p style="margin-top: 12px;">
            En espérant une suite favorable à ma requête, veuillez agréer, Monsieur,
            l'expression de mes sentiments les plus distingués.
        </p>

        <!-- ===== SIGNATURE ===== -->

        <table class="signature-table">
            <tr>
                <td></td>
                <td style="width: 230px;">
                    <div class="signature-box">
                        <p class="signature-title">Le titulaire</p>

                        @if ($signature && str_starts_with($signature, 'data:image'))
                            <img src="{{ $signature }}" class="signature-image" alt="Signature">
                        @else
                            <div class="signature-space"></div>
                        @endif

                        <p class="signature-name">{{ $demande->prenom }} {{ $demande->nom }}</p>
                    </div>
                </td>
            </tr>
        </table>

    </div>

    <!-- ================= PIED DE PAGE ================= -->

    <div class="footer">
        <strong>CRE DIOUGOUP PEULH</strong> - Centre de Recherche et d'Essais<br>
        Saint-Louis, Sénégal &nbsp;|&nbsp; Document généré automatiquement.
    </div>

</div>

</body>
</html>
