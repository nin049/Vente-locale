<?php

namespace App\Twig;

use App\Service\Api\AvisApiService;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class AvisExtension extends AbstractExtension
{
    public function __construct(
        private AvisApiService $avisApiService
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('get_user_rating', [$this, 'getUserRating']),
            new TwigFunction('format_rating_stars', [$this, 'formatRatingStars'], ['is_safe' => ['html']]),
            new TwigFunction('avis_api_available', [$this, 'isAvisApiAvailable']),
        ];
    }

    /**
     * Récupère la note moyenne d'un utilisateur
     */
    public function getUserRating(int $userId): float
    {
        return $this->avisApiService->getNoteMoyenneUtilisateur($userId);
    }

    /**
     * Formate l'affichage des étoiles pour une note
     */
    public function formatRatingStars(float $rating, bool $showNumber = true): string
    {
        if ($rating <= 0) {
            return '<span class="text-gray-400 text-sm">Aucun avis</span>';
        }

        $fullStars = floor($rating);
        $halfStar = ($rating - $fullStars) >= 0.5;
        $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);

        $html = '<span class="flex items-center gap-1">';
        $html .= '<span class="flex text-yellow-400">';
        
        // Étoiles pleines
        for ($i = 0; $i < $fullStars; $i++) {
            $html .= '<i class="fas fa-star text-sm"></i>';
        }
        
        // Étoile à moitié
        if ($halfStar) {
            $html .= '<i class="fas fa-star-half-alt text-sm"></i>';
        }
        
        // Étoiles vides
        for ($i = 0; $i < $emptyStars; $i++) {
            $html .= '<i class="far fa-star text-sm text-gray-300"></i>';
        }
        
        $html .= '</span>';
        
        if ($showNumber) {
            $html .= '<span class="text-sm text-gray-600">(' . number_format($rating, 1) . ')</span>';
        }
        
        $html .= '</span>';
        
        return $html;
    }

    /**
     * Vérifie si l'API des avis est disponible
     */
    public function isAvisApiAvailable(): bool
    {
        return $this->avisApiService->isApiDisponible();
    }
}
