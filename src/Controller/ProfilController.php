<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Entity\Produit;
use App\Service\Api\AvisApiService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProfilController extends AbstractController
{
    public function __construct(
        private AvisApiService $avisApiService
    ) {
    }
    #[Route('/profil', name: 'app_profil')]
    public function index(): Response
    {
        return $this->render('profil/index.html.twig', [
            'controller_name' => 'ProfilController',
        ]);
    }

    #[Route('/profil/{id}', name: 'app_profil_public')]
    public function profilPublic(int $id, EntityManagerInterface $entityManager): Response
    {
        $utilisateur = $entityManager->getRepository(Utilisateur::class)->find($id);
        
        if (!$utilisateur) {
            throw $this->createNotFoundException('Utilisateur non trouvé.');
        }

        // Récupérer les annonces actives de cet utilisateur (exclure les vendues)
        $annonces = $entityManager->getRepository(Produit::class)->createQueryBuilder('p')
            ->leftJoin('p.appartients', 'a')
            ->leftJoin('p.etat', 'e')
            ->leftJoin('p.produitCategories', 'pc')
            ->leftJoin('pc.categorie', 'c')
            ->addSelect('a', 'e', 'pc', 'c')
            ->where('a.utilisateur = :utilisateur')
            ->andWhere('p.etat IS NOT NULL') // Exclure les produits supprimés
            ->andWhere('e.libelle != :vendu OR e.libelle IS NULL') // Exclure les produits vendus
            ->setParameter('utilisateur', $utilisateur)
            ->setParameter('vendu', 'Vendu')
            ->orderBy('p.id', 'DESC')
            ->getQuery()
            ->getResult();

        // Récupérer les avis de l'utilisateur
        $avisStats = $this->avisApiService->getAvisByUtilisateur($utilisateur->getId());

        return $this->render('profil/public.html.twig', [
            'utilisateur' => $utilisateur,
            'annonces' => $annonces,
            'avisStats' => $avisStats,
        ]);
    }
}
