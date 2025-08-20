<?php

namespace App\Controller;

use App\Entity\Conversation;
use App\Entity\Message;
use App\Entity\Produit;
use App\Entity\Utilisateur;
use App\Repository\ConversationRepository;
use App\Repository\MessageRepository;
use App\Repository\ProduitRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/messages')]
#[IsGranted('ROLE_USER')]
final class MessageController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ConversationRepository $conversationRepository,
        private MessageRepository $messageRepository,
        private ProduitRepository $produitRepository
    ) {
    }

    #[Route('/', name: 'app_messages_index')]
    public function index(): Response
    {
        /** @var Utilisateur $user */
        $user = $this->getUser();
        
        // Récupérer toutes les conversations de l'utilisateur
        $conversations = $this->conversationRepository->findConversationsByUtilisateur($user);
        
        // Compter les messages non lus
        $messagesNonLus = $this->conversationRepository->countMessagesNonLusByUtilisateur($user);

        return $this->render('message/index.html.twig', [
            'conversations' => $conversations,
            'messagesNonLus' => $messagesNonLus,
        ]);
    }

    #[Route('/conversation/{id}', name: 'app_messages_conversation', requirements: ['id' => '\d+'])]
    public function conversation(int $id): Response
    {
        /** @var Utilisateur $user */
        $user = $this->getUser();
        
        // Vérifier que l'utilisateur participe à cette conversation
        $conversation = $this->conversationRepository->findConversationAvecVerificationParticipation($id, $user);
        
        if (!$conversation) {
            $this->addFlash('error', 'Conversation introuvable ou accès non autorisé.');
            return $this->redirectToRoute('app_messages_index');
        }

        // Marquer les messages comme lus
        $this->messageRepository->marquerMessagesCommeLus($conversation, $user);
        $this->entityManager->flush();

        // Récupérer les messages de la conversation
        $messages = $this->messageRepository->findMessagesByConversation($conversation);

        return $this->render('message/conversation.html.twig', [
            'conversation' => $conversation,
            'messages' => $messages,
            'autreParticipant' => $conversation->getAutreParticipant($user),
        ]);
    }

    #[Route('/contacter/{produitId}', name: 'app_messages_contacter', requirements: ['produitId' => '\d+'])]
    public function contacter(int $produitId): Response
    {
        /** @var Utilisateur $acheteur */
        $acheteur = $this->getUser();
        
        $produit = $this->produitRepository->find($produitId);
        if (!$produit) {
            $this->addFlash('error', 'Produit introuvable.');
            return $this->redirectToRoute('app_annonces');
        }

        // Trouver le vendeur (propriétaire du produit)
        $vendeur = null;
        foreach ($produit->getAppartients() as $appartient) {
            $vendeur = $appartient->getUtilisateur();
            break;
        }

        if (!$vendeur) {
            $this->addFlash('error', 'Vendeur introuvable pour ce produit.');
            return $this->redirectToRoute('app_annonce_details', ['id' => $produitId]);
        }

        // Vérifier que l'acheteur n'est pas le vendeur
        if ($acheteur === $vendeur) {
            $this->addFlash('error', 'Vous ne pouvez pas vous contacter vous-même.');
            return $this->redirectToRoute('app_annonce_details', ['id' => $produitId]);
        }

        // Vérifier s'il existe déjà une conversation
        $conversationExistante = $this->conversationRepository->findConversationExistante($acheteur, $vendeur, $produit);
        
        if ($conversationExistante) {
            return $this->redirectToRoute('app_messages_conversation', ['id' => $conversationExistante->getId()]);
        }

        // Créer une nouvelle conversation
        $conversation = new Conversation();
        $conversation->setAcheteur($acheteur);
        $conversation->setVendeur($vendeur);
        $conversation->setProduit($produit);

        $this->entityManager->persist($conversation);

        // Créer un message initial automatique
        $messageInitial = new Message();
        $messageInitial->setConversation($conversation);
        $messageInitial->setAuteur($acheteur);
        $messageInitial->setContenu("Bonjour, je suis intéressé(e) par votre annonce : " . $produit->getNom());
        $messageInitial->setType('system');

        $this->entityManager->persist($messageInitial);
        $this->entityManager->flush();

        $this->addFlash('success', 'Conversation créée avec succès !');
        return $this->redirectToRoute('app_messages_conversation', ['id' => $conversation->getId()]);
    }

    #[Route('/envoyer', name: 'app_messages_envoyer', methods: ['POST'])]
    public function envoyerMessage(Request $request): JsonResponse
    {
        /** @var Utilisateur $user */
        $user = $this->getUser();
        
        $data = json_decode($request->getContent(), true);
        $conversationId = $data['conversationId'] ?? null;
        $contenu = trim($data['contenu'] ?? '');
<<<<<<< HEAD
        $type = $data['type'] ?? 'normal';
        $prixPropose = $data['prixPropose'] ?? null;
=======
>>>>>>> 05731ae21674250e4d93efa4198fb555bf8ba68e

        if (!$conversationId || !$contenu) {
            return $this->json(['success' => false, 'message' => 'Données manquantes'], 400);
        }

        // Vérifier la conversation
        $conversation = $this->conversationRepository->findConversationAvecVerificationParticipation($conversationId, $user);
        if (!$conversation) {
            return $this->json(['success' => false, 'message' => 'Conversation introuvable'], 404);
        }

        // Créer le message
        $message = new Message();
        $message->setConversation($conversation);
        $message->setAuteur($user);
        $message->setContenu($contenu);
<<<<<<< HEAD
        $message->setType($type);

        // Si c'est une négociation, on peut stocker le prix proposé dans les métadonnées du message
        // (Vous pourriez ajouter un champ JSON metadata à l'entité Message si nécessaire)
=======
>>>>>>> 05731ae21674250e4d93efa4198fb555bf8ba68e

        $this->entityManager->persist($message);
        
        // Mettre à jour la date de dernière activité de la conversation
        $conversation->setUpdatedAt(new \DateTime());
        $this->entityManager->persist($conversation);
        
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => [
                'id' => $message->getId(),
                'contenu' => $message->getContenu(),
                'createdAt' => $message->getCreatedAt()->format('Y-m-d H:i:s'),
                'auteur' => [
                    'id' => $user->getId(),
                    'nom' => $user->getNom(),
                    'prenom' => $user->getPrenom()
<<<<<<< HEAD
                ],
                'type' => $type
=======
                ]
>>>>>>> 05731ae21674250e4d93efa4198fb555bf8ba68e
            ]
        ]);
    }

    #[Route('/marquer-lu/{conversationId}', name: 'app_messages_marquer_lu', methods: ['POST'], requirements: ['conversationId' => '\d+'])]
    public function marquerLu(int $conversationId): JsonResponse
    {
        /** @var Utilisateur $user */
        $user = $this->getUser();
        
        $conversation = $this->conversationRepository->findConversationAvecVerificationParticipation($conversationId, $user);
        if (!$conversation) {
            return $this->json(['success' => false, 'message' => 'Conversation introuvable'], 404);
        }

        $messagesMarques = $this->messageRepository->marquerMessagesCommeLus($conversation, $user);
        $this->entityManager->flush();

        return $this->json(['success' => true, 'messagesMarques' => $messagesMarques]);
    }

<<<<<<< HEAD
    #[Route('/acheter-produit', name: 'app_messages_acheter_produit', methods: ['POST'])]
    public function acheterProduit(Request $request): JsonResponse
    {
        /** @var Utilisateur $acheteur */
        $acheteur = $this->getUser();
        
        $data = json_decode($request->getContent(), true);
        $conversationId = $data['conversationId'] ?? null;
        $produitId = $data['produitId'] ?? null;

        if (!$conversationId || !$produitId) {
            return $this->json(['success' => false, 'message' => 'Données manquantes'], 400);
        }

        // Vérifier la conversation
        $conversation = $this->conversationRepository->findConversationAvecVerificationParticipation($conversationId, $acheteur);
        if (!$conversation) {
            return $this->json(['success' => false, 'message' => 'Conversation introuvable'], 404);
        }

        // Vérifier le produit
        $produit = $this->produitRepository->find($produitId);
        if (!$produit || $produit !== $conversation->getProduit()) {
            return $this->json(['success' => false, 'message' => 'Produit introuvable ou non correspondant'], 404);
        }

        // Vérifier que le produit est encore disponible
        if ($produit->getEtat()->getLibelle() !== 'Disponible') {
            return $this->json(['success' => false, 'message' => 'Ce produit n\'est plus disponible'], 400);
        }

        // Vérifier que l'acheteur n'est pas le propriétaire
        $proprietaire = $produit->getProprietaire();
        if ($acheteur === $proprietaire) {
            return $this->json(['success' => false, 'message' => 'Vous ne pouvez pas acheter votre propre produit'], 400);
        }

        try {
            // Changer l'état du produit vers "Vendu"
            $etatVendu = $this->entityManager->getRepository(\App\Entity\Etat::class)->findOneBy(['libelle' => 'Vendu']);
            if (!$etatVendu) {
                return $this->json(['success' => false, 'message' => 'État "Vendu" non trouvé'], 500);
            }

            $produit->setEtat($etatVendu);

            // Créer un enregistrement de paiement
            $paiement = new \App\Entity\Paiement();
            $paiement->setUtilisateur($acheteur);
            $paiement->setProduit($produit);
            $paiement->setType('direct'); // ou autre type selon votre logique

            $this->entityManager->persist($paiement);

            // Créer un message système pour confirmer l'achat
            $messageConfirmation = new Message();
            $messageConfirmation->setConversation($conversation);
            $messageConfirmation->setAuteur($acheteur);
            $messageConfirmation->setContenu("✅ **Achat confirmé !**\n\nJ'ai acheté ce produit pour " . number_format($produit->getPrixInitial(), 2, ',', ' ') . " €.\n\nLe produit est maintenant marqué comme vendu.");
            $messageConfirmation->setType('system');

            $this->entityManager->persist($messageConfirmation);

            // Mettre à jour la conversation
            $conversation->setUpdatedAt(new \DateTime());
            $this->entityManager->persist($conversation);

            $this->entityManager->flush();

            // Préparer les données du message pour la réponse
            $messageData = [
                'id' => $messageConfirmation->getId(),
                'contenu' => $messageConfirmation->getContenu(),
                'createdAt' => $messageConfirmation->getCreatedAt()->format('Y-m-d H:i:s'),
                'auteur' => [
                    'id' => $acheteur->getId(),
                    'nom' => $acheteur->getNom(),
                    'prenom' => $acheteur->getPrenom()
                ],
                'type' => 'system',
                'lu' => false
            ];

            return $this->json([
                'success' => true,
                'message' => 'Achat confirmé avec succès',
                'produitVendu' => true,
                'messageConfirmation' => $messageData
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false, 
                'message' => 'Erreur lors du traitement de l\'achat : ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/repondre-proposition', name: 'app_messages_repondre_proposition', methods: ['POST'])]
    public function repondreProposition(Request $request): JsonResponse
    {
        /** @var Utilisateur $user */
        $user = $this->getUser();
        
        $data = json_decode($request->getContent(), true);
        $messageId = $data['messageId'] ?? null;
        $conversationId = $data['conversationId'] ?? null;
        $reponse = $data['reponse'] ?? null; // 'accepter' ou 'refuser'

        if (!$messageId || !$conversationId || !in_array($reponse, ['accepter', 'refuser'])) {
            return $this->json(['success' => false, 'message' => 'Données manquantes ou invalides'], 400);
        }

        // Vérifier la conversation
        $conversation = $this->conversationRepository->findConversationAvecVerificationParticipation($conversationId, $user);
        if (!$conversation) {
            return $this->json(['success' => false, 'message' => 'Conversation introuvable'], 404);
        }

        // Vérifier le message de négociation
        $messageNegociation = $this->messageRepository->find($messageId);
        if (!$messageNegociation || $messageNegociation->getConversation() !== $conversation) {
            return $this->json(['success' => false, 'message' => 'Message de négociation introuvable'], 404);
        }

        // Vérifier que c'est bien une négociation et que l'utilisateur n'est pas l'auteur
        if ($messageNegociation->getType() !== 'negociation' || $messageNegociation->getAuteur() === $user) {
            return $this->json(['success' => false, 'message' => 'Action non autorisée'], 403);
        }

        // Vérifier que le produit est encore disponible
        $produit = $conversation->getProduit();
        if ($produit->getEtat()->getLibelle() !== 'Disponible') {
            return $this->json(['success' => false, 'message' => 'Ce produit n\'est plus disponible'], 400);
        }

        try {
            if ($reponse === 'accepter') {
                // Extraire le prix proposé du message
                $contenu = $messageNegociation->getContenu();
                preg_match('/\*\*Proposition de prix : ([\d,]+) €\*\*/', $contenu, $matches);
                $prixPropose = null;
                if (isset($matches[1])) {
                    $prixPropose = (float) str_replace(',', '.', $matches[1]);
                }

                // Changer l'état du produit vers "Vendu"
                $etatVendu = $this->entityManager->getRepository(\App\Entity\Etat::class)->findOneBy(['libelle' => 'Vendu']);
                if (!$etatVendu) {
                    return $this->json(['success' => false, 'message' => 'État "Vendu" non trouvé'], 500);
                }

                $produit->setEtat($etatVendu);

                // Mettre à jour le prix du produit si nécessaire
                if ($prixPropose && $prixPropose != $produit->getPrixInitial()) {
                    $produit->setPrixInitial($prixPropose);
                }

                // Créer un enregistrement de paiement
                $paiement = new \App\Entity\Paiement();
                $paiement->setUtilisateur($messageNegociation->getAuteur()); // L'acheteur
                $paiement->setProduit($produit);
                $paiement->setType('negociation');

                $this->entityManager->persist($paiement);

                // Créer un message de confirmation d'acceptation
                $messageConfirmation = new Message();
                $messageConfirmation->setConversation($conversation);
                $messageConfirmation->setAuteur($user);
                $messageConfirmation->setContenu("✅ **Proposition acceptée !**\n\nJ'accepte votre proposition" . ($prixPropose ? " de " . number_format($prixPropose, 2, ',', ' ') . " €" : "") . ".\n\nLe produit est maintenant vendu !");
                $messageConfirmation->setType('system');

                $this->entityManager->persist($messageConfirmation);

                $message = 'Proposition acceptée ! Le produit est maintenant vendu.';
                $messageData = [
                    'id' => $messageConfirmation->getId(),
                    'contenu' => $messageConfirmation->getContenu(),
                    'createdAt' => (new \DateTime())->format('Y-m-d H:i:s'),
                    'auteur' => [
                        'id' => $user->getId(),
                        'nom' => $user->getNom(),
                        'prenom' => $user->getPrenom()
                    ],
                    'type' => 'system',
                    'lu' => false
                ];
            } else {
                // Créer un message de refus
                $messageRefus = new Message();
                $messageRefus->setConversation($conversation);
                $messageRefus->setAuteur($user);
                $messageRefus->setContenu("Proposition refusée\n\nJe ne peux pas accepter cette proposition de prix. N'hésitez pas à faire une nouvelle proposition.");
                $messageRefus->setType('system');

                $this->entityManager->persist($messageRefus);

                $message = 'Proposition refusée.';
                $messageData = [
                    'id' => $messageRefus->getId(),
                    'contenu' => $messageRefus->getContenu(),
                    'createdAt' => (new \DateTime())->format('Y-m-d H:i:s'),
                    'auteur' => [
                        'id' => $user->getId(),
                        'nom' => $user->getNom(),
                        'prenom' => $user->getPrenom()
                    ],
                    'type' => 'system',
                    'lu' => false
                ];
            }

            // Mettre à jour la conversation
            $conversation->setUpdatedAt(new \DateTime());
            $this->entityManager->persist($conversation);

            $this->entityManager->flush();

            // Assigner les IDs après le flush
            if ($reponse === 'accepter') {
                $messageData['id'] = $messageConfirmation->getId();
                $messageData['createdAt'] = $messageConfirmation->getCreatedAt()->format('Y-m-d H:i:s');
            } else {
                $messageData['id'] = $messageRefus->getId();
                $messageData['createdAt'] = $messageRefus->getCreatedAt()->format('Y-m-d H:i:s');
            }

            $responseData = [
                'success' => true,
                'message' => $message,
                'produitVendu' => $reponse === 'accepter'
            ];

            // Ajouter le message à la réponse selon le type de réponse
            if ($reponse === 'accepter') {
                $responseData['messageConfirmation'] = $messageData;
            } else {
                $responseData['messageRefus'] = $messageData;
            }

            return $this->json($responseData);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false, 
                'message' => 'Erreur lors du traitement : ' . $e->getMessage()
            ], 500);
        }
    }

=======
>>>>>>> 05731ae21674250e4d93efa4198fb555bf8ba68e
    #[Route('/derniers-messages/{conversationId}', name: 'app_messages_derniers', methods: ['GET'], requirements: ['conversationId' => '\d+'])]
    public function derniersMessages(int $conversationId, Request $request): JsonResponse
    {
        /** @var Utilisateur $user */
        $user = $this->getUser();
        
        $conversation = $this->conversationRepository->findConversationAvecVerificationParticipation($conversationId, $user);
        if (!$conversation) {
            return $this->json(['success' => false, 'message' => 'Conversation introuvable'], 404);
        }

        $dernierMessageId = $request->query->get('dernierMessageId', 0);
        
        // Récupérer les messages plus récents
        $messages = $this->entityManager->createQueryBuilder()
            ->select('m', 'a')
            ->from(Message::class, 'm')
            ->leftJoin('m.auteur', 'a')
            ->where('m.conversation = :conversation')
            ->andWhere('m.id > :dernierMessageId')
            ->setParameter('conversation', $conversation)
            ->setParameter('dernierMessageId', $dernierMessageId)
            ->orderBy('m.createdAt', 'ASC')
            ->getQuery()
            ->getResult();

        $messagesData = [];
        foreach ($messages as $message) {
            $messagesData[] = [
                'id' => $message->getId(),
                'contenu' => $message->getContenu(),
                'createdAt' => $message->getCreatedAt()->format('Y-m-d H:i:s'),
                'auteur' => [
                    'id' => $message->getAuteur()->getId(),
                    'nom' => $message->getAuteur()->getNom(),
                    'prenom' => $message->getAuteur()->getPrenom()
                ],
                'lu' => $message->isLu()
            ];
        }

        return $this->json(['success' => true, 'messages' => $messagesData]);
    }
}
