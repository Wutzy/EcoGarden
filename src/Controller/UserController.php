<?php



namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Bundle\SecurityBundle\Security;

class UserController extends AbstractController
{

    #[Route('/auth', name: 'api_login', methods: ['POST'])]
    public function login(): void
    {
        throw new \LogicException('Intercepted by security.');
    }

    #[Route('/user', methods: ['POST'])]
    public function createUser(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $passwordHasher): Response 
    {
        $data = json_decode($request->getContent(), true);

        // Check if body is JSON
        if (!is_array($data)) {
            return new JsonResponse(
                ['error' => 'Corps de requête invalide, JSON attendu'],
                Response::HTTP_BAD_REQUEST
            );
        }

        // Checking fields
        if (!isset($data['email'], $data['password'], $data['city'])) {
            return new JsonResponse(['error' => 'Paramètres manquants, les paramètres obligatoires sont email, password et city', 'raw' => $data], Response::HTTP_BAD_REQUEST);
        }

        // Check if username already exists
        if ($em->getRepository(User::class)->findOneBy(['email' => $data['email']])) {
            return new JsonResponse(['error' => 'Email déjà utilisé, veuillez en choisir un autre.'], Response::HTTP_BAD_REQUEST);
        }

        // Create user
        $user = new User();
        $user->setEmail($data['email']);
        $user->setCity($data['city']);
        $user->setRoles([]); // on ne lui donne pas de rôle spécial par défaut
        $hashed = $passwordHasher->hashPassword($user, $data['password']);
        $user->setPassword($hashed);

        $em->persist($user);
        $em->flush();

        return new JsonResponse(['message' => 'Utilisateur ' . $user->getEmail() . ' créer avec succés'], Response::HTTP_CREATED);
    }

    
    #[Route('/user/{id}', name: 'user_update', methods: ['PUT'])]
    public function update(User $user, Request $request, EntityManagerInterface $em, Security $security, SerializerInterface $serializer, ValidatorInterface $validator, UserPasswordHasherInterface $passwordHasher): Response 
    {
        // check admin
        if (!$security->isGranted('ROLE_ADMIN')) {
            return new JsonResponse([
                'error' => 'Accès refusé, droits insuffisants',
            ], Response::HTTP_FORBIDDEN);
        }

        // User non trouvé
        if (!$user) {
            return new JsonResponse(['error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return new JsonResponse(['error' => 'Invalid JSON body'], Response::HTTP_BAD_REQUEST);
        }

        // Gestion du password séparée
        $plainPassword = $data['password'] ?? null;
        if ($plainPassword) {
            unset($data['password']); // éviter de passer un password brut au serializer
        }

        // Mise à jour partielle
        try {
            $serializer->deserialize(
                json_encode($data),
                User::class,
                'json',
                [
                    'groups' => ['user:write'],
                    'object_to_populate' => $user,
                ]
            );
        } catch (\Throwable) {
            return new JsonResponse(['error' => 'Invalid JSON format'], Response::HTTP_BAD_REQUEST);
        }

        // Hash du password si présent
        if ($plainPassword) {
            $hashed = $passwordHasher->hashPassword($user, $plainPassword);
            $user->setPassword($hashed);
        }

        // Validation
        $errors = $validator->validate($user, null, ['user:write']);
        if (count($errors) > 0) {
            return new JsonResponse(['error' => (string) $errors], Response::HTTP_BAD_REQUEST);
        }

        $em->flush();

        return $this->json(
            [
                'message' => 'Utilisateur mis à jour avec succès',
                'data' => $user,
            ],
            Response::HTTP_OK,
            [],
            ['groups' => ['user:read']]
        );
    }

    #[Route('/user/{id}', name: 'user_delete', methods: ['DELETE'])]
    public function delete(User $user, EntityManagerInterface $em, Security $security): Response 
    {
        // Admin seulement
        if (!$security->isGranted('ROLE_ADMIN')) {
            return new JsonResponse([
                'error' => 'Accès refusé, droits insuffisants',
            ], Response::HTTP_FORBIDDEN);
        }

        // User non trouvé
        if (!$user) {
            return new JsonResponse(['error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        $id = $user->getId();

        $em->remove($user);
        $em->flush();

        return new JsonResponse([
            'message' => 'Utilisateur supprimé avec succès',
            'id' => $id
        ], Response::HTTP_OK);
    }    

    /**
     * Test le user pour voir si co et le rôle
     */
    #[Route('/user/me', name: 'user_me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->json(['error' => 'Utilisateur non connecté'], 401);
        }

        return $this->json([
            'email' => $user->getUserIdentifier(),
            'roles' => $user->getRoles(),
        ]);
    }
}
