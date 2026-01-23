<?php

declare(strict_types=1);

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Service d'intégration avec l'API Brevo (anciennement Sendinblue).
 *
 * @see https://developers.brevo.com/docs
 */
readonly class BrevoService
{
    private const string BREVO_API_BASE_URL = 'https://api.brevo.com/v3';

    public function __construct(
        private HttpClientInterface $httpClient,
        private ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * Envoie un email transactionnel.
     *
     * @param string              $apiKey     Clé API Brevo
     * @param string              $to         Email du destinataire
     * @param string              $toName     Nom du destinataire
     * @param string              $subject    Sujet de l'email
     * @param string              $htmlContent Contenu HTML de l'email
     * @param string|null         $from       Email de l'expéditeur (optionnel)
     * @param string|null         $fromName   Nom de l'expéditeur (optionnel)
     *
     * @return bool True si l'email a été envoyé avec succès
     */
    public function sendTransactionalEmail(
        string $apiKey,
        string $to,
        string $toName,
        string $subject,
        string $htmlContent,
        ?string $from = null,
        ?string $fromName = null,
    ): bool {
        try {
            $payload = [
                'sender' => [
                    'email' => $from ?? 'noreply@endurance-labs.fr',
                    'name' => $fromName ?? 'Endurance Labs Campaign Manager',
                ],
                'to' => [
                    [
                        'email' => $to,
                        'name' => $toName,
                    ],
                ],
                'subject' => $subject,
                'htmlContent' => $htmlContent,
            ];

            $response = $this->httpClient->request('POST', self::BREVO_API_BASE_URL.'/smtp/email', [
                'headers' => [
                    'api-key' => $apiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => $payload,
            ]);

            $statusCode = $response->getStatusCode();

            return $statusCode >= 200 && $statusCode < 300;
        } catch (ExceptionInterface $e) {
            $this->logger?->error('Brevo API error while sending transactional email', [
                'error' => $e->getMessage(),
                'to' => $to,
                'subject' => $subject,
            ]);

            return false;
        }
    }

    /**
     * Envoie un code 2FA par email.
     *
     * @param string $apiKey Clé API Brevo
     * @param string $to     Email du destinataire
     * @param string $toName Nom du destinataire
     * @param string $code   Code 2FA à 6 chiffres
     *
     * @return bool True si l'email a été envoyé avec succès
     */
    public function send2FACode(string $apiKey, string $to, string $toName, string $code): bool
    {
        $subject = 'Votre code de vérification';
        $htmlContent = <<<HTML
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .code { font-size: 32px; font-weight: bold; letter-spacing: 5px; color: #46B6BF; text-align: center; padding: 20px; background: #f5f5f5; border-radius: 8px; margin: 20px 0; }
                    .footer { font-size: 12px; color: #999; margin-top: 30px; text-align: center; }
                </style>
            </head>
            <body>
                <div class="container">
                    <h2>Code de vérification</h2>
                    <p>Bonjour {$toName},</p>
                    <p>Voici votre code de vérification pour vous connecter à Endurance Labs Campaign Manager :</p>
                    <div class="code">{$code}</div>
                    <p>Ce code est valide pendant 10 minutes.</p>
                    <p>Si vous n'avez pas demandé ce code, veuillez ignorer cet email.</p>
                    <div class="footer">
                        <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                    </div>
                </div>
            </body>
            </html>
            HTML;

        return $this->sendTransactionalEmail($apiKey, $to, $toName, $subject, $htmlContent);
    }

    /**
     * Envoie une invitation à rejoindre une entreprise.
     *
     * @param string $apiKey      Clé API Brevo
     * @param string $to          Email du destinataire
     * @param string $toName      Nom du destinataire
     * @param string $companyName Nom de l'entreprise
     * @param string $invitedBy   Nom de la personne qui invite
     * @param string $inviteUrl   URL d'invitation
     *
     * @return bool True si l'email a été envoyé avec succès
     */
    public function sendInvitation(
        string $apiKey,
        string $to,
        string $toName,
        string $companyName,
        string $invitedBy,
        string $inviteUrl,
    ): bool {
        $subject = "Invitation à rejoindre {$companyName}";
        $htmlContent = <<<HTML
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .button { display: inline-block; padding: 12px 24px; background: #46B6BF; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
                    .footer { font-size: 12px; color: #999; margin-top: 30px; text-align: center; }
                </style>
            </head>
            <body>
                <div class="container">
                    <h2>Invitation à rejoindre {$companyName}</h2>
                    <p>Bonjour {$toName},</p>
                    <p>{$invitedBy} vous invite à rejoindre <strong>{$companyName}</strong> sur Endurance Labs Campaign Manager.</p>
                    <p>Cliquez sur le bouton ci-dessous pour accepter l'invitation :</p>
                    <a href="{$inviteUrl}" class="button">Accepter l'invitation</a>
                    <p>Si le bouton ne fonctionne pas, copiez et collez ce lien dans votre navigateur :</p>
                    <p style="word-break: break-all; color: #46B6BF;">{$inviteUrl}</p>
                    <div class="footer">
                        <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                    </div>
                </div>
            </body>
            </html>
            HTML;

        return $this->sendTransactionalEmail($apiKey, $to, $toName, $subject, $htmlContent);
    }

    /**
     * Envoie une notification de nouvelle campagne.
     *
     * @param string $apiKey       Clé API Brevo
     * @param string $to           Email du destinataire
     * @param string $toName       Nom du destinataire
     * @param string $campaignName Nom de la campagne
     * @param string $campaignUrl  URL de la campagne
     *
     * @return bool True si l'email a été envoyé avec succès
     */
    public function sendCampaignNotification(
        string $apiKey,
        string $to,
        string $toName,
        string $campaignName,
        string $campaignUrl,
    ): bool {
        $subject = "Nouvelle campagne : {$campaignName}";
        $htmlContent = <<<HTML
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .button { display: inline-block; padding: 12px 24px; background: #46B6BF; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
                    .footer { font-size: 12px; color: #999; margin-top: 30px; text-align: center; }
                </style>
            </head>
            <body>
                <div class="container">
                    <h2>Nouvelle campagne créée</h2>
                    <p>Bonjour {$toName},</p>
                    <p>Une nouvelle campagne <strong>{$campaignName}</strong> a été créée pour votre entreprise.</p>
                    <p>Vous pouvez consulter ses détails et suivre ses performances en temps réel :</p>
                    <a href="{$campaignUrl}" class="button">Voir la campagne</a>
                    <div class="footer">
                        <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                    </div>
                </div>
            </body>
            </html>
            HTML;

        return $this->sendTransactionalEmail($apiKey, $to, $toName, $subject, $htmlContent);
    }

    /**
     * Vérifie la validité de la clé API Brevo.
     *
     * @param string $apiKey Clé API Brevo
     *
     * @return bool True si la clé API est valide
     */
    public function validateApiKey(string $apiKey): bool
    {
        try {
            $response = $this->httpClient->request('GET', self::BREVO_API_BASE_URL.'/account', [
                'headers' => [
                    'api-key' => $apiKey,
                ],
            ]);

            $statusCode = $response->getStatusCode();

            return $statusCode === 200;
        } catch (ExceptionInterface $e) {
            $this->logger?->error('Brevo API error while validating API key', [
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
