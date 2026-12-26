{{--
    ============================================================
    E-MAIL CRE DE DIOUGOUP PEULH : un seul modèle, plusieurs variantes
    ============================================================
    Variables EXISTANTES (inchangées) :
      $titre, $nomComplet, $messagePrincipal, $type, $nomFormation,
      $horaire, $matricule, $messageAccueil, $urlBouton, $texteBouton,
      $adresseCentre, $telephoneCentre, $emailCentre

    Variables OPTIONNELLES (nouvelles, facultatives) :
      $infos          tableau ['Libellé' => 'Valeur'] : récapitulatif
                      (ex. fiche de l'apprenant pour le gestionnaire)
      $ancienStatut   ancien statut / ancien état
      $nouveauStatut  nouveau statut / nouvel état
      $badge          texte du badge (remplace celui par défaut)

    Valeurs de $type reconnues (la couleur et le badge changent) :
      'inscription'               → apprenant : inscription reçue
      'nouvelle_inscription'      → GESTIONNAIRE : un apprenant vient de s'inscrire
      'changement_statut'         → apprenant : son statut a changé
      'changement_etat_formation' → la formation a changé d'état
      (autre valeur)              → style neutre par défaut

    LOGO : placer le fichier dans  public/images/logocre.png
============================================================
--}}
@php
    // Valeurs par défaut pour éviter les erreurs si une variable n'est pas fournie
    $type           = $type ?? 'info';
    $nomFormation   = $nomFormation ?? null;
    $horaire        = $horaire ?? null;
    $matricule      = $matricule ?? null;
    $messageAccueil = $messageAccueil ?? [];
    $urlBouton      = $urlBouton ?? null;
    $texteBouton    = $texteBouton ?? null;
    $infos          = $infos ?? [];
    $ancienStatut   = $ancienStatut ?? null;
    $nouveauStatut  = $nouveauStatut ?? null;

    // Thème selon le type de message
    $themes = [
        'inscription'               => ['classe' => 'th-vert',   'badge' => 'Inscription reçue',      'icone' => '✔'],
        'nouvelle_inscription'      => ['classe' => 'th-orange', 'badge' => 'Nouvelle inscription',   'icone' => '●'],
        'changement_statut'         => ['classe' => 'th-bleu',   'badge' => 'Statut mis à jour',      'icone' => '↻'],
        'changement_etat_formation' => ['classe' => 'th-violet', 'badge' => 'Formation mise à jour',  'icone' => '↻'],
    ];
    $theme      = $themes[$type] ?? ['classe' => 'th-bleu', 'badge' => 'Information', 'icone' => 'i'];
    $classe     = $theme['classe'];
    $texteBadge = $badge ?? $theme['badge'];

    // Logo : intégré à l'e-mail (CID) si possible, sinon URL publique
    $cheminLogo = public_path('images/logocre.png');
    $logoSrc    = null;
    if (file_exists($cheminLogo)) {
        $logoSrc = isset($message) ? $message->embed($cheminLogo) : asset('images/logocre.png');
    }

    $afficherFormation = ($type === 'inscription' && $nomFormation);
    $afficherRecap = $afficherFormation || !empty($matricule) || !empty($infos) || ($ancienStatut || $nouveauStatut);
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{{ $titre }}</title>

    <style>
        /* ===== Base ===== */
        body {
            margin: 0;
            padding: 0;
            width: 100% !important;
            background-color: #eef1f7;
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
            color: #333333;
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
        }
        table { border-collapse: collapse; }
        img { border: 0; outline: none; text-decoration: none; display: block; }
        a { color: #3B5998; }

        .preheader {
            display: none !important;
            visibility: hidden;
            opacity: 0;
            color: transparent;
            height: 0;
            width: 0;
            max-height: 0;
            max-width: 0;
            overflow: hidden;
            mso-hide: all;
        }

        /* ===== Thèmes (couleur d'accent selon le type de message) ===== */
        .th-vert   .accent-bg { background-color: #2E7D32; }
        .th-vert   .accent-tx { color: #2E7D32; }
        .th-vert   .accent-bd { border-color: #2E7D32; }

        .th-orange .accent-bg { background-color: #E65100; }
        .th-orange .accent-tx { color: #E65100; }
        .th-orange .accent-bd { border-color: #E65100; }

        .th-bleu   .accent-bg { background-color: #3B5998; }
        .th-bleu   .accent-tx { color: #3B5998; }
        .th-bleu   .accent-bd { border-color: #3B5998; }

        .th-violet .accent-bg { background-color: #6A1B9A; }
        .th-violet .accent-tx { color: #6A1B9A; }
        .th-violet .accent-bd { border-color: #6A1B9A; }

        /* ===== Structure ===== */
        .wrapper { background-color: #eef1f7; padding: 28px 12px; }
        .container {
            width: 100%;
            max-width: 600px;
            background-color: #ffffff;
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid #dfe5f0;
        }

        /* ===== En-tête compact avec logo ===== */
        .header {
            background-color: #3B5998;
            background-image: linear-gradient(135deg, #3B5998 0%, #2b4378 100%);
            padding: 18px 24px;
        }
        .logo-tile {
            width: 58px;
            height: 58px;
            background-color: #ffffff;
            border-radius: 12px;
            text-align: center;
            vertical-align: middle;
        }
        .logo-img {
            width: 48px;
            height: 48px;
            margin: 0 auto;
        }
        .logo-fallback {
            font-size: 17px;
            font-weight: bold;
            color: #3B5998;
            letter-spacing: 1px;
        }
        .header-name {
            padding-left: 14px;
            vertical-align: middle;
        }
        .header-title {
            margin: 0;
            color: #ffffff;
            font-size: 14px;
            line-height: 1.4;
            font-weight: bold;
            letter-spacing: 0.4px;
        }
        .header-sub {
            margin: 2px 0 0;
            color: #cfdcf7;
            font-size: 11px;
            letter-spacing: 1.5px;
        }
        .header-line {
            height: 4px;
            background-color: #2E7D32;
            font-size: 0;
            line-height: 4px;
        }

        /* ===== Zone titre (visible dès l'ouverture) ===== */
        .hero { padding: 26px 30px 6px; }
        .badge {
            display: inline-block;
            padding: 5px 14px;
            border-radius: 20px;
            color: #ffffff;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .title {
            margin: 14px 0 0;
            font-size: 22px;
            line-height: 1.35;
            color: #1f2d4d;
            font-weight: bold;
        }

        /* ===== Corps du message ===== */
        .body { padding: 14px 30px 26px; }
        .greeting {
            margin: 0 0 8px;
            font-size: 15px;
            color: #333333;
        }
        .greeting strong { color: #1f2d4d; }
        .message {
            margin: 0 0 20px;
            font-size: 15px;
            line-height: 1.7;
            color: #4b5563;
        }

        /* ===== Carte récapitulatif ===== */
        .recap {
            width: 100%;
            margin: 0 0 20px;
            background-color: #f7f9fd;
            border: 1px solid #e1e7f3;
            border-top: 4px solid #3B5998;
            border-radius: 10px;
        }
        .recap-title {
            padding: 14px 18px 4px;
            font-size: 11px;
            font-weight: bold;
            color: #667085;
            text-transform: uppercase;
            letter-spacing: 1.2px;
        }
        .recap-label {
            padding: 9px 8px 9px 18px;
            width: 38%;
            font-size: 13px;
            color: #667085;
            border-top: 1px solid #e8edf6;
            vertical-align: top;
        }
        .recap-value {
            padding: 9px 18px 9px 8px;
            font-size: 14px;
            font-weight: bold;
            color: #1f2d4d;
            border-top: 1px solid #e8edf6;
            vertical-align: top;
        }
        .recap-matricule {
            font-family: 'Courier New', Courier, monospace;
            font-size: 17px;
            letter-spacing: 1.5px;
            color: #2E7D32;
        }

        /* Changement de statut : ancien → nouveau */
        .pill {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 14px;
            font-size: 12px;
            font-weight: bold;
        }
        .pill-old {
            background-color: #e9ecf2;
            color: #6b7482;
        }
        .pill-new {
            color: #ffffff;
        }
        .arrow {
            padding: 0 6px;
            color: #8a94a3;
            font-size: 14px;
        }

        /* ===== Message d'accueil ===== */
        .accueil {
            margin: 0 0 12px;
            font-size: 14px;
            line-height: 1.7;
            color: #4b5563;
        }
        .accueil-final {
            margin-top: 6px;
            padding: 12px 16px;
            background-color: #edf7ef;
            border-left: 4px solid #2E7D32;
            border-radius: 6px;
            font-weight: bold;
            color: #2E7D32;
        }

        /* ===== Bouton ===== */
        .btn-table { margin: 8px auto 0; }
        .btn-cell { border-radius: 10px; }
        .btn-link {
            display: inline-block;
            padding: 14px 32px;
            color: #ffffff !important;
            font-size: 15px;
            font-weight: bold;
            text-decoration: none;
            border-radius: 10px;
        }
        .btn-help {
            margin: 12px 0 0;
            text-align: center;
            font-size: 11px;
            line-height: 1.6;
            color: #8a94a3;
        }
        .btn-help a { color: #3B5998; word-break: break-all; }

        /* ===== Signature ===== */
        .signature {
            margin: 24px 0 0;
            padding-top: 16px;
            border-top: 1px solid #e5e9f0;
            color: #4b5563;
            font-size: 13px;
            line-height: 1.6;
        }
        .signature strong { color: #3B5998; }

        /* ===== Pied de page compact ===== */
        .footer {
            background-color: #f6f8fc;
            padding: 20px 24px 18px;
            border-top: 1px solid #e5e9f0;
            text-align: center;
        }
        .footer-line {
            margin: 4px 0;
            color: #555555;
            font-size: 12px;
            line-height: 1.6;
        }
        .footer-line strong { color: #2E7D32; }
        .footer-line a { color: #3B5998; text-decoration: none; }
        .footer-note {
            margin: 12px 0 0;
            font-size: 11px;
            line-height: 1.6;
            color: #8a94a3;
        }

        /* ===== Mobile ===== */
        @media only screen and (max-width: 480px) {
            .wrapper { padding: 12px 6px !important; }
            .hero { padding: 22px 18px 4px !important; }
            .body { padding: 12px 18px 22px !important; }
            .header { padding: 14px 16px !important; }
            .title { font-size: 19px !important; }
            .recap-label { width: 40% !important; padding-left: 14px !important; }
            .recap-value { padding-right: 14px !important; }
            .btn-link { padding: 13px 22px !important; }
        }
    </style>
</head>

<body>

{{-- Aperçu affiché dans la boîte de réception --}}
<div class="preheader">
    {{ \Illuminate\Support\Str::limit(strip_tags($messagePrincipal), 110) }}
</div>

<table role="presentation" width="100%" cellspacing="0" cellpadding="0" class="wrapper" bgcolor="#eef1f7">
    <tr>
        <td align="center">

            <table role="presentation" width="600" cellspacing="0" cellpadding="0"
                   class="container {{ $classe }}" bgcolor="#ffffff">

                <!-- En-tête : logo + nom du centre -->
                <tr>
                    <td class="header" bgcolor="#3B5998">
                        <table role="presentation" cellspacing="0" cellpadding="0">
                            <tr>
                                <td class="logo-tile" width="58" height="58">
                                    @if($logoSrc)
                                        <img src="{{ $logoSrc }}" alt="Logo CRE" width="48" height="48" class="logo-img">
                                    @else
                                        <span class="logo-fallback">CRE</span>
                                    @endif
                                </td>
                                <td class="header-name">
                                    <p class="header-title">
                                        CENTRE DE RECHERCHE ET D’ESSAI<br>DE DIOUGOUP PEULH
                                    </p>
                                    <p class="header-sub">FORMATION · INNOVATION · RÉUSSITE</p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="header-line">&nbsp;</td>
                </tr>

                <!-- Badge + titre : visibles dès l'ouverture -->
                <tr>
                    <td class="hero">
                        <span class="badge accent-bg">{{ $theme['icone'] }}&nbsp; {{ $texteBadge }}</span>
                        <h1 class="title">{{ $titre }}</h1>
                    </td>
                </tr>

                <!-- Contenu -->
                <tr>
                    <td class="body">

                        <p class="greeting">
                            Bonjour <strong>{{ $nomComplet }}</strong>,
                        </p>

                        <!-- Message principal -->
                        <p class="message">
                            {{ $messagePrincipal }}
                        </p>

                        <!-- Récapitulatif (une seule carte pour toutes les infos clés) -->
                        @if($afficherRecap)
                            <table role="presentation" cellspacing="0" cellpadding="0" class="recap accent-bd">
                                <tr>
                                    <td colspan="2" class="recap-title">Récapitulatif</td>
                                </tr>

                                {{-- Formation (inscription de l'apprenant) --}}
                                @if($afficherFormation)
                                    <tr>
                                        <td class="recap-label">Formation</td>
                                        <td class="recap-value">{{ $nomFormation }}</td>
                                    </tr>
                                    @if(!empty($horaire))
                                        <tr>
                                            <td class="recap-label">Horaire choisi</td>
                                            <td class="recap-value">{{ $horaire }}</td>
                                        </tr>
                                    @endif
                                @endif

                                {{-- Matricule --}}
                                @if(!empty($matricule))
                                    <tr>
                                        <td class="recap-label">Matricule apprenant</td>
                                        <td class="recap-value recap-matricule">{{ $matricule }}</td>
                                    </tr>
                                @endif

                                {{-- Lignes personnalisées (ex. fiche de l'apprenant pour le gestionnaire) --}}
                                @foreach($infos as $libelle => $valeur)
                                    @if(!empty($valeur))
                                        <tr>
                                            <td class="recap-label">{{ $libelle }}</td>
                                            <td class="recap-value">{{ $valeur }}</td>
                                        </tr>
                                    @endif
                                @endforeach

                                {{-- Changement de statut / d'état : ancien → nouveau --}}
                                @if($ancienStatut || $nouveauStatut)
                                    <tr>
                                        <td class="recap-label">Changement</td>
                                        <td class="recap-value">
                                            @if($ancienStatut)
                                                <span class="pill pill-old">{{ $ancienStatut }}</span>
                                                <span class="arrow">&rarr;</span>
                                            @endif
                                            <span class="pill pill-new accent-bg">{{ $nouveauStatut }}</span>
                                        </td>
                                    </tr>
                                @endif
                            </table>
                        @endif

                        <!-- Message d'accueil après acceptation -->
                        @if(!empty($messageAccueil))
                            @foreach($messageAccueil as $ligne)
                                <p class="accueil {{ $loop->last ? 'accueil-final' : '' }}">
                                    {{ $ligne }}
                                </p>
                            @endforeach
                        @endif

                        <!-- Bouton d'accès au site -->
                        @if(!empty($urlBouton) && !empty($texteBouton))
                            <table role="presentation" cellspacing="0" cellpadding="0" class="btn-table">
                                <tr>
                                    <td align="center" class="btn-cell accent-bg">
                                        <a href="{{ $urlBouton }}" class="btn-link">
                                            {{ $texteBouton }} &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p class="btn-help">
                                Si le bouton ne fonctionne pas, copiez ce lien
                                dans votre navigateur :<br>
                                <a href="{{ $urlBouton }}">{{ $urlBouton }}</a>
                            </p>
                        @endif

                        <p class="signature">
                            Cordialement,<br>
                            <strong>L’équipe du CRE de Diougoup Peulh</strong>
                        </p>

                    </td>
                </tr>

                <!-- Pied de page -->
                <tr>
                    <td class="footer">

                        <p class="footer-line">
                            <strong>Adresse :</strong> {{ $adresseCentre }}
                        </p>

                        <p class="footer-line">
                            <strong>Tél :</strong>
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $telephoneCentre) }}">{{ $telephoneCentre }}</a>
                            &nbsp;|&nbsp;
                            <strong>E-mail :</strong>
                            <a href="mailto:{{ $emailCentre }}">{{ $emailCentre }}</a>
                        </p>

                        <p class="footer-note">
                            Ce message vous est adressé dans le cadre de vos échanges avec le CRE de Diougoup Peulh.<br>
                            © {{ date('Y') }} CRE de Diougoup Peulh. Tous droits réservés.
                        </p>

                    </td>
                </tr>

            </table>

        </td>
    </tr>
</table>

</body>
</html>
