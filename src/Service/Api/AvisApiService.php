<?php

namespace App\Service\Api;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;

class AvisApiService
{
    private const API_BASE_URL = 'http://localhost:8083/demo-api/api/avis';

    public function __construct(
        private HttpClientInterface $httpClient
    ) {
    }

    /**
     * Récupère tous les avis d'un utilisateur avec ses statistiques
     *
     * @param int $utilisateurId
     * @return array
     * @throws TransportExceptionInterface
     * @throws ClientExceptionInterface
     * @throws ServerExceptionInterface
     * @throws RedirectionExceptionInterface
     */
    public function getAvisByUtilisateur(int $utilisateurId): array
    {
        try {
            $response = $this->httpClient->request('GET', self::API_BASE_URL . "/{$utilisateurId}");
            
            if ($response->getStatusCode() !== 200) {
                return [
                    'avis' => [],
                    'noteMoyenne' => 0,
                    'nombreAvis' => 0
                ];
            }

            return $response->toArray();
        } catch (\Exception $e) {
            return [
                'avis' => [],
                'noteMoyenne' => 0,
                'nombreAvis' => 0
            ];
        }
    }

    /**
     * Crée un nouvel avis
     *
     * @param array $avisData
     * @return array|null
     * @throws TransportExceptionInterface
     * @throws ClientExceptionInterface
     * @throws ServerExceptionInterface
     * @throws RedirectionExceptionInterface
     */
    public function creerAvis(array $avisData): ?array
    {
        try {
            $response = $this->httpClient->request('POST', self::API_BASE_URL, [
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
                'json' => $avisData
            ]);

            if ($response->getStatusCode() === 201) {
                return $response->toArray();
            }

            return null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Supprime un avis par son ID
     *
     * @param int $avisId
     * @return bool
     * @throws TransportExceptionInterface
     * @throws ClientExceptionInterface
     * @throws ServerExceptionInterface
     * @throws RedirectionExceptionInterface
     */
    public function supprimerAvis(int $avisId): bool
    {
        try {
            $response = $this->httpClient->request('DELETE', self::API_BASE_URL . "/{$avisId}");
            return $response->getStatusCode() === 200;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Récupère tous les avis (pour debug)
     *
     * @return array
     * @throws TransportExceptionInterface
     * @throws ClientExceptionInterface
     * @throws ServerExceptionInterface
     * @throws RedirectionExceptionInterface
     */
    public function getTousLesAvis(): array
    {
        try {
            $response = $this->httpClient->request('GET', self::API_BASE_URL);
            
            if ($response->getStatusCode() !== 200) {
                return [];
            }

            return $response->toArray();
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Récupère seulement la note moyenne d'un utilisateur (plus rapide)
     *
     * @param int $utilisateurId
     * @return float
     */
    public function getNoteMoyenneUtilisateur(int $utilisateurId): float
    {
        try {
            $response = $this->httpClient->request('GET', self::API_BASE_URL . "/{$utilisateurId}");
            
            if ($response->getStatusCode() !== 200) {
                return 0.0;
            }

            $data = $response->toArray();
            return (float) ($data['noteMoyenne'] ?? 0.0);
        } catch (\Exception $e) {
            return 0.0;
        }
    }

    /**
     * Vérifie si l'API est disponible
     *
     * @return bool
     */
    public function isApiDisponible(): bool
    {
        try {
            $response = $this->httpClient->request('GET', self::API_BASE_URL, [
                'timeout' => 5
            ]);
            return $response->getStatusCode() === 200;
        } catch (\Exception $e) {
            return false;
        }
    }
}
