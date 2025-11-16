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

        // checking fields
        if (!isset($data['email'], $data['password'], $data['city'])) {
            return new JsonResponse(['error' => 'Paramètres manquants', 'raw' => $data], Response::HTTP_BAD_REQUEST);
        }

        // check if username already exists
        if ($em->getRepository(User::class)->findOneBy(['email' => $data['email']])) {
            return new JsonResponse(['error' => 'email déjà utilisé'], Response::HTTP_BAD_REQUEST);
        }

        // create user
        $user = new User();
        $user->setEmail($data['email']);
        $user->setCity($data['city']);
        $user->setRoles([]); // on ne lui donne pas de rôle spécial par défaut
        $hashed = $passwordHasher->hashPassword($user, $data['password']);
        $user->setPassword($hashed);

        $em->persist($user);
        $em->flush();

        return new JsonResponse(['id' => $user->getId()], Response::HTTP_CREATED);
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
