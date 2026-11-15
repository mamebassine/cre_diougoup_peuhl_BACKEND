<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GeneralNotification extends Notification
{
    use Queueable;

    protected string $titre;
    protected string $message;
    protected string $type;
    protected ?string $statut;
    protected ?object $inscription;
    protected ?string $cheminLien;
    protected ?string $texteLien;

    /**
     * @param string      $titre        Titre de la notification
     * @param string      $message      Message de la notification
     * @param string      $type         Type (info, inscription...)
     * @param string|null $statut       Statut de l'inscription (Valide, Refuse, En attente)
     *                                  À renseigner seulement quand le STATUT change.
     * @param object|null $inscription  Inscription concernée (pour afficher la formation)
     * @param string|null $cheminLien   Chemin du bouton dans le site (ex. /espace-apprenant/diplomes)
     * @param string|null $texteLien    Texte du bouton
     */
    public function __construct(
        string $titre,
        string $message,
        string $type = 'info',
        ?string $statut = null,
        ?object $inscription = null,
        ?string $cheminLien = null,
        ?string $texteLien = null
    ) {
        $this->titre = $titre;
        $this->message = $message;
        $this->type = $type;
        $this->statut = $statut;
        $this->inscription = $inscription;
        $this->cheminLien = $cheminLien;
        $this->texteLien = $texteLien;
    }

    public function via(object $notifiable): array
    {
        $canaux = ['database'];

        if (!empty($notifiable->routeNotificationFor('mail'))) {
            $canaux[] = 'mail';
        }

        return $canaux;
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'titre' => $this->titre,
            'message' => $this->message,
            'type' => $this->type,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $sujet = $this->titre;
        $messagePrincipal = $this->message;

        // Récupérer le profil de l'apprenant.
        $apprenant = $notifiable->apprenant ?? null;

        // Récupérer le nom complet.
        $nomComplet = trim(
            ($notifiable->prenom ?? '') . ' ' .
            ($notifiable->nom ?? '')
        );

        if ($nomComplet === '') {
            $nomComplet = $notifiable->name
                ?? $notifiable->nom_complet
                ?? 'cher apprenant';
        }

        // Récupérer la formation liée à l'inscription.
        $formation = $this->inscription?->formation;

        $nomFormation = null;

        if ($formation) {
            $nomFormation = $formation->nom
                ?? $formation->titre
                ?? $formation->intitule
                ?? null;
        }

        // Horaire choisi par l'apprenant.
        $horaire = $this->inscription?->horaire;

        // Personnaliser le sujet et le message selon le statut.
        if ($this->type === 'inscription') {
            switch ($this->statut) {
                case 'Valide':
                    $sujet = 'Félicitations ! Votre inscription est acceptée';

                    $messagePrincipal =
                        'Félicitations ! Votre inscription au CRE de Diougoup Peulh est acceptée.';
                    break;

                case 'Refuse':
                    $sujet = 'Information concernant votre inscription';

                    $messagePrincipal =
                        'Nous vous remercions de votre intérêt pour le CRE de Diougoup Peulh. Votre demande n’a malheureusement pas été acceptée. Pour toute information complémentaire, nous vous invitons à contacter le centre.';
                    break;

                case 'En attente':
                    $sujet = 'Votre inscription est en cours de traitement';

                    $messagePrincipal =
                        'Votre demande d’inscription est en cours de traitement. Nous vous informerons dès qu’une décision sera prise. Merci pour votre confiance.';
                    break;
            }
        }

        // Message complémentaire pour une inscription acceptée.
        $messageAccueil = null;

        if (
            $this->type === 'inscription'
            && $this->statut === 'Valide'
        ) {
            $messageAccueil = [
                'Au CRE, nous croyons en votre potentiel et vous accompagnons vers l’apprentissage, l’innovation et la réussite.',
                'Nous vous invitons à vous présenter au centre pour préparer le démarrage de la prochaine cohorte.',
                'Bienvenue dans une aventure où vos ambitions prennent vie !',
            ];
        }

        // Bouton d'accès au site.
        $urlSite = rtrim(
            (string) env('FRONTEND_URL', 'http://localhost:5173'),
            '/'
        );

        $urlBouton = null;
        $texteBouton = null;

        if (
            $this->type === 'inscription'
            && $this->statut === 'Valide'
        ) {
            // Inscription validée : lien de connexion.
            $urlBouton = $urlSite;
            $texteBouton = 'Se connecter à mon espace';

        } elseif ($this->cheminLien && $this->texteLien) {
            // Bouton personnalisé (ex. formation terminée).
            $urlBouton = $urlSite . '/' . ltrim($this->cheminLien, '/');
            $texteBouton = $this->texteLien;
        }

        // Matricule de l'apprenant.
        $matricule = $apprenant?->matricule;

        // Utiliser le modèle HTML personnalisé.
        return (new MailMessage)
            ->subject($sujet)
            ->view('emails.notifications.general', [
                'titre' => $sujet,
                'nomComplet' => $nomComplet,
                'messagePrincipal' => $messagePrincipal,
                'type' => $this->type,
                'statut' => $this->statut,
                'nomFormation' => $nomFormation,
                'horaire' => $horaire,
                'matricule' => $matricule,
                'messageAccueil' => $messageAccueil,
                'urlBouton' => $urlBouton,
                'texteBouton' => $texteBouton,
                'adresseCentre' => 'Boston, Sénégal',
                'telephoneCentre' => '+221 77 106 51 56',
                'emailCentre' => 'bassinen13@gmail.com',
            ]);
    }
}
