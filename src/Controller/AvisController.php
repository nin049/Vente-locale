<?php

namespace App\Controller;

use App\Service\Api\AvisApiService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class AvisController extends AbstractController
{
    public function __construct(
        private AvisApiService $avisApiService
    ) {
    }

    /**
     * Créer un nouvel avis
     */
    #[Route('/avis/creer', name: 'app_avis_creer', methods: ['POST'])]
    public function creerAvis(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        
        // Validation des données
        if (!isset($data['description'], $data['note'], $data['pour'])) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Données manquantes'
            ], 400);
        }

        /** @var \App\Entity\Utilisateur $utilisateurConnecte */
        $utilisateurConnecte = $this->getUser();
        
        // Préparation des données pour l'API Java
        $avisData = [
            'description' => $data['description'],
            'note' => (int) $data['note'],
            'de' => $utilisateurConnecte->getId(),
            'pour' => (int) $data['pour']
        ];

        try {
            $result = $this->avisApiService->creerAvis($avisData);
            
            if ($result !== null) {
                return new JsonResponse([
                    'success' => true,
                    'message' => 'Avis créé avec succès',
                    'id' => $result['id'] ?? null
                ]);
            } else {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Erreur lors de la création de l\'avis'
                ], 500);
            }
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur de communication avec l\'API : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprimer un avis
     */
    #[Route('/avis/{id}/supprimer', name: 'app_avis_supprimer', methods: ['DELETE'])]
    public function supprimerAvis(int $id): JsonResponse
    {
        try {
            $success = $this->avisApiService->supprimerAvis($id);
            
            if ($success) {
                return new JsonResponse([
                    'success' => true,
                    'message' => 'Avis supprimé avec succès'
                ]);
            } else {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Erreur lors de la suppression de l\'avis'
                ], 500);
            }
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur de communication avec l\'API : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupérer les avis d'un utilisateur (AJAX)
     */
    #[Route('/avis/utilisateur/{id}', name: 'app_avis_utilisateur', methods: ['GET'])]
    public function getAvisUtilisateur(int $id): JsonResponse
    {
        try {
            $avisStats = $this->avisApiService->getAvisByUtilisateur($id);
            
            return new JsonResponse([
                'success' => true,
                'data' => $avisStats
            ]);
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur de communication avec l\'API : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Page pour donner un avis à un utilisateur
     */
    #[Route('/avis/donner/{userId}', name: 'app_avis_donner')]
    public function donnerAvis(int $userId): Response
    {
        // On peut ajouter une vérification pour s'assurer que l'utilisateur existe
        // et que l'utilisateur connecté n'essaie pas de se donner un avis à lui-même
        
        /** @var \App\Entity\Utilisateur $utilisateurConnecte */
        $utilisateurConnecte = $this->getUser();
        
        if ($utilisateurConnecte->getId() === $userId) {
            $this->addFlash('error', 'Vous ne pouvez pas vous donner un avis à vous-même.');
            return $this->redirectToRoute('app_mon_compte');
        }

        return $this->render('avis/donner.html.twig', [
            'userId' => $userId,
        ]);
    }

    /**
     * Vérifier si l'API est disponible (pour le debug)
     */
    #[Route('/avis/status', name: 'app_avis_status')]
    public function status(): JsonResponse
    {
        $isAvailable = $this->avisApiService->isApiDisponible();
        
        return new JsonResponse([
            'api_available' => $isAvailable,
            'message' => $isAvailable ? 'API disponible' : 'API non disponible'
        ]);
    }
}
