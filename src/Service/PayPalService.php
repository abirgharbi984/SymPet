<?php

namespace App\Service;

use App\Entity\Commande;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class PayPalService
{
    private string $baseUrl;

    public function __construct(
        private HttpClientInterface $httpClient,
        private string $clientId,
        private string $clientSecret,
        private string $mode, // sandbox ou live
    ) {
        $this->baseUrl = $mode === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    // ── 1. Token d'accès ──────────────────────────────────────────────────
    private function getAccessToken(): string
    {
        $response = $this->httpClient->request('POST', $this->baseUrl . '/v1/oauth2/token', [
            'auth_basic' => [$this->clientId, $this->clientSecret],
            'body'       => ['grant_type' => 'client_credentials'],
        ]);

        return $response->toArray()['access_token'];
    }

    // ── 2. Créer un ordre PayPal ───────────────────────────────────────────
    public function creerOrdre(Commande $commande): array
    {
        $token = $this->getAccessToken();

        $response = $this->httpClient->request('POST', $this->baseUrl . '/v2/checkout/orders', [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Content-Type'  => 'application/json',
            ],
            'json' => [
                'intent' => 'CAPTURE',
                'purchase_units' => [
                    [
                        'amount' => [
                            'currency_code' => 'USD', // ← change en EUR si besoin
                            'value'         => number_format($commande->getTotal(), 2, '.', ''),
                        ],
                        'description' => 'Commande #' . $commande->getId(),
                    ]
                ],
                'application_context' => [
                    'return_url' => 'https://tonsite.com/commande/' . $commande->getId() . '/paypal/succes',
                    'cancel_url' => 'https://tonsite.com/commande/' . $commande->getId() . '/paypal/annulation',
                ],
            ],
        ]);

        return $response->toArray();
    }

    // ── 3. Récupérer l'URL d'approbation ──────────────────────────────────
    public function getApprovalUrl(array $ordre): string
    {
        foreach ($ordre['links'] as $link) {
            if ($link['rel'] === 'approve') {
                return $link['href'];
            }
        }

        throw new \RuntimeException('URL approbation PayPal introuvable.');
    }

    // ── 4. Capturer le paiement ───────────────────────────────────────────
    public function captureOrdre(string $orderId): array
    {
        $token = $this->getAccessToken();

        $response = $this->httpClient->request(
            'POST',
            $this->baseUrl . '/v2/checkout/orders/' . $orderId . '/capture',
            [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Content-Type'  => 'application/json',
                ],
            ]
        );

        return $response->toArray();
    }
}