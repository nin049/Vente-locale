<?php

namespace App\Controller;

use App\Entity\Produit;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class RechercheController extends AbstractController
{
    #[Route('/recherche', name: 'app_recherche')]
    public function index(Request $request, EntityManagerInterface $entityManager): Response
    {
        /** @var \App\Entity\Utilisateur|null $user */
        $user = $this->getUser();
        
        // Vérifier si l'utilisateur est connecté
        if (!$user) {
            $this->addFlash('error', 'Vous devez être connecté pour effectuer une recherche.');
            return $this->redirectToRoute('app_login');
        }

        // Vérifier si l'utilisateur a une adresse
        $adresseManquante = !$user->getAdresse() || !$user->getAdresse()->getVille();

        $query = $request->query->get('q', '');
        $type = $request->query->get('type', 'all'); // all, annonces, profils
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 12;

        $resultats = [];
        $totalItems = 0;

        if (!empty($query)) {
            if ($type === 'all' || $type === 'annonces') {
                $annoncesData = $this->rechercherAnnonces($query, $entityManager, $page, $limit, $user, $adresseManquante);
                $resultats['annonces'] = $annoncesData['results'];
                if ($type === 'annonces') {
                    $totalItems = $annoncesData['total'];
                }
            }

            if ($type === 'all' || $type === 'profils') {
                $profilsData = $this->rechercherProfils($query, $entityManager, $page, $limit, $user, $adresseManquante);
                $resultats['profils'] = $profilsData['results'];
                if ($type === 'profils') {
                    $totalItems = $profilsData['total'];
                }
            }

            if ($type === 'all') {
                $totalItems = count($resultats['annonces'] ?? []) + count($resultats['profils'] ?? []);
            }
        }

        $totalPages = $totalItems > 0 ? ceil($totalItems / $limit) : 0;

        return $this->render('recherche/index.html.twig', [
            'query' => $query,
            'type' => $type,
            'resultats' => $resultats,
            'pagination' => [
                'page_courante' => $page,
                'total_pages' => $totalPages,
                'total_items' => $totalItems,
                'limit' => $limit,
            ],
            'ville_utilisateur' => $adresseManquante ? null : $user->getAdresse()->getVille(),
            'adresse_manquante' => $adresseManquante,
        ]);
    }

    #[Route('/api/recherche/suggestions', name: 'api_recherche_suggestions', methods: ['GET'])]
    public function suggestions(Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        /** @var \App\Entity\Utilisateur|null $user */
        $user = $this->getUser();
        
        // Vérifier si l'utilisateur est connecté
        if (!$user) {
            return new JsonResponse(['suggestions' => [], 'error' => 'Vous devez être connecté']);
        }

        $adresseManquante = !$user->getAdresse() || !$user->getAdresse()->getVille();
        
        $query = $request->query->get('q', '');
        
        if (strlen($query) < 2) {
            return new JsonResponse(['suggestions' => []]);
        }

        $suggestions = [];

        // Rechercher dans les annonces (avec ou sans filtre de ville)
        $annoncesQuery = $entityManager->getRepository(Produit::class)->createQueryBuilder('p')
            ->leftJoin('p.appartients', 'a')
            ->leftJoin('a.utilisateur', 'u')
            ->leftJoin('u.adresse', 'addr')
            ->where('p.nom LIKE :query OR p.libelle LIKE :query OR p.description LIKE :query')
            ->andWhere('p.etat IS NOT NULL') // Exclure les produits supprimés
            ->setParameter('query', '%' . $query . '%')
            ->setMaxResults(5);

        // Filtrer par ville seulement si l'utilisateur a une adresse
        if (!$adresseManquante) {
            $annoncesQuery->andWhere('addr.ville = :ville')
                          ->setParameter('ville', $user->getAdresse()->getVille());
        }

        $annonces = $annoncesQuery->getQuery()->getResult();

        foreach ($annonces as $annonce) {
            $suggestions[] = [
                'type' => 'annonce',
                'id' => $annonce->getId(),
                'titre' => $annonce->getNom(),
                'description' => substr($annonce->getDescription(), 0, 50) . '...',
                'prix' => $annonce->getPrixInitial(),
                'url' => $this->generateUrl('app_annonce_details', ['id' => $annonce->getId()]),
                'image' => !empty($annonce->getImages()) ? $annonce->getImages()[0] : null,
            ];
        }

        // Rechercher dans les profils utilisateurs (avec ou sans filtre de ville)
        $profilsQuery = $entityManager->getRepository(Utilisateur::class)->createQueryBuilder('u')
            ->leftJoin('u.adresse', 'addr')
            ->where('u.nom LIKE :query OR u.prenom LIKE :query OR CONCAT(u.prenom, \' \', u.nom) LIKE :query')
            ->setParameter('query', '%' . $query . '%')
            ->setMaxResults(5);

        // Filtrer par ville seulement si l'utilisateur a une adresse
        if (!$adresseManquante) {
            $profilsQuery->andWhere('addr.ville = :ville')
                         ->setParameter('ville', $user->getAdresse()->getVille());
        }

        $profils = $profilsQuery->getQuery()->getResult();

        foreach ($profils as $profil) {
            $suggestions[] = [
                'type' => 'profil',
                'id' => $profil->getId(),
                'titre' => $profil->getPrenom() . ' ' . $profil->getNom(),
                'description' => 'Profil utilisateur',
                'url' => $this->generateUrl('app_profil_public', ['id' => $profil->getId()]),
            ];
        }

        return new JsonResponse(['suggestions' => $suggestions]);
    }

    private function rechercherAnnonces(string $query, EntityManagerInterface $entityManager, int $page, int $limit, \App\Entity\Utilisateur $user, bool $adresseManquante): array
    {
        $qb = $entityManager->getRepository(Produit::class)->createQueryBuilder('p')
            ->leftJoin('p.etat', 'e')
            ->leftJoin('p.produitCategories', 'pc')
            ->leftJoin('pc.categorie', 'c')
            ->leftJoin('p.appartients', 'a')
            ->leftJoin('a.utilisateur', 'u')
            ->leftJoin('u.adresse', 'addr')
            ->addSelect('e', 'pc', 'c', 'a', 'u', 'addr')
            ->where('p.nom LIKE :query OR p.libelle LIKE :query OR p.description LIKE :query OR u.nom LIKE :query OR u.prenom LIKE :query')
            ->andWhere('p.etat IS NOT NULL') // Exclure les produits supprimés
            ->setParameter('query', '%' . $query . '%')
            ->orderBy('p.id', 'DESC');

        // Filtrer par la ville de l'utilisateur seulement s'il a une adresse
        if (!$adresseManquante) {
            $qb->andWhere('addr.ville = :ville')
               ->setParameter('ville', $user->getAdresse()->getVille());
        }

        // Compter le total
        $countQb = clone $qb;
        $total = $countQb->select('COUNT(DISTINCT p.id)')->getQuery()->getSingleScalarResult();

        // Récupérer les résultats avec pagination
        $results = $qb
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return ['results' => $results, 'total' => $total];
    }

    private function rechercherProfils(string $query, EntityManagerInterface $entityManager, int $page, int $limit, \App\Entity\Utilisateur $user, bool $adresseManquante): array
    {
        $qb = $entityManager->getRepository(Utilisateur::class)->createQueryBuilder('u')
            ->leftJoin('u.adresse', 'addr')
            ->addSelect('addr')
            ->where('u.nom LIKE :query OR u.prenom LIKE :query OR CONCAT(u.prenom, \' \', u.nom) LIKE :query')
            ->setParameter('query', '%' . $query . '%')
            ->orderBy('u.nom', 'ASC');

        // Filtrer par la ville de l'utilisateur seulement s'il a une adresse
        if (!$adresseManquante) {
            $qb->andWhere('addr.ville = :ville')
               ->setParameter('ville', $user->getAdresse()->getVille());
        }

        // Compter le total
        $countQb = clone $qb;
        $total = $countQb->select('COUNT(u.id)')->getQuery()->getSingleScalarResult();

        // Récupérer les résultats avec pagination
        $results = $qb
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return ['results' => $results, 'total' => $total];
    }
}
