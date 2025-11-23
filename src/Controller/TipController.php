<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Entity\Tip;
use App\Repository\TipRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class TipController extends AbstractController
{
    #[Route('/tips', name: 'app_tips', methods: ['GET'])]
    public function index(Request $request, TipRepository $repository, SerializerInterface $serializer): JsonResponse
    {
        $month = $request->query->getInt('month'); // récupère ?month=10

        if (empty($month))
        {
            $currentDate = new \DateTime();
            $month = $currentDate->format('m');
        }

        if ($month < 1 || $month > 12) {
            return new JsonResponse(['error' => 'Invalid month'], Response::HTTP_BAD_REQUEST);
        }

        $tips = $repository->findByMonth($month);

        $data = $serializer->serialize($tips, 'json');

        return new JsonResponse($data, Response::HTTP_OK);
    }

    /**
     * POST /tips
     * Création d’un nouveau conseil.
     * Attendu : un JSON contenant `content` (texte) et `months` (tableau d’entiers 1–12).
     * Réservé aux administrateurs (ROLE_ADMIN).
     */
    #[Route('/tips', name: 'tips_create', methods: ['POST'])]
    public function create(Request $request, EntityManagerInterface $em, SerializerInterface $serializer, ValidatorInterface $validator, Security $security): Response
    {
        // check si admin
        if (!$security->isGranted('ROLE_ADMIN')) {
            return new JsonResponse([
                'error' => 'Accès refusé, droits insuffisants',
            ], Response::HTTP_FORBIDDEN);
        }

        // $data = json_decode($request->getContent(), true);
        // if (!is_array($data) || !isset($data['content'], $data['months']) || !is_array($data['months']) || $data['months'] < 1 || $data['months'] > 12) {
        //     return new JsonResponse(['error' => 'Invalid request body'], Response::HTTP_BAD_REQUEST);
        // }

        try {
        $tip = $serializer->deserialize($request->getContent(), Tip::class, 'json', ['groups' => ['tip:write']]);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Invalid JSON format'], Response::HTTP_BAD_REQUEST);
        }

        $errors = $validator->validate($tip, null, ['tip:write']);
        if (count($errors) > 0) {
            return new JsonResponse(['error' => (string) $errors], Response::HTTP_BAD_REQUEST);
        }

        $em->persist($tip);
        $em->flush();

        $json = $serializer->serialize($tip, 'json');

        return new JsonResponse([
            'message' => "Conseil créé avec succés",
            'data' => json_decode($json, true),
        ], Response::HTTP_CREATED);
    }

    /**
     * PUT /tip/{id}
     * Mise à jour partielle d’un conseil existant.
     * Réservé aux admins
     */
    #[Route('/tips/{id}', name: 'tip_update', methods: ['PUT'])]
    public function update(Tip $tip, Request $request, EntityManagerInterface $em, Security $security, SerializerInterface $serializer, ValidatorInterface $validator): Response
    {
        // check si admin
        if (!$security->isGranted('ROLE_ADMIN')) {
            return new JsonResponse([
                'error' => 'Accès refusé, droits insuffisants',
            ], Response::HTTP_FORBIDDEN);
        }

        //$tip = $em->getRepository(Tip::class)->find($id);

        if (!$tip) {
            return new JsonResponse(['error' => 'Tip not found'], Response::HTTP_NOT_FOUND);
        }

        // Mise à jour partielle via le serializer
        try {
            $serializer->deserialize(
                $request->getContent(),
                Tip::class,
                'json',
                [
                    'groups' => ['tip:write'],
                    'object_to_populate' => $tip, // met à jour l’objet existant
                ]
            );
        } catch (\Throwable $e) {
            return new JsonResponse([
                'error' => 'Invalid JSON format',
            ], Response::HTTP_BAD_REQUEST);
        }

        // recheck après modif
        $errors = $validator->validate($tip, null, ['tip:write']);
        if (count($errors) > 0) {
            return new JsonResponse([
                'error' => (string) $errors,
            ], Response::HTTP_BAD_REQUEST);
        }

        $em->flush();

        return $this->json(
            [
                'message' => 'Conseil mis à jour avec succès',
                'data'    => $tip,
            ],
            Response::HTTP_OK,
            [],
            ['groups' => ['tip:read']]
        );
    }

    /**
     * DELETE /tip/{id}
     * Suppression d’un conseil par son id.
     * Réservé aux administrateurs.
     */
    #[Route('/tips/{id}', name: 'tip_delete', methods: ['DELETE'])]
    public function delete(Tip $tip, EntityManagerInterface $em, Security $security): Response
    {
        // check si admin
        if (!$security->isGranted('ROLE_ADMIN')) {
            return new JsonResponse([
                'error' => 'Accès refusé, droits insuffisants',
            ], Response::HTTP_FORBIDDEN);
        }

        if (!$tip) {
            return new JsonResponse(['error' => 'Tip not found'], Response::HTTP_NOT_FOUND);
        }

        $em->remove($tip);
        $em->flush();

        return new JsonResponse([
            'message' => 'Le conseil a bien été supprimé',
        ], Response::HTTP_OK);
    }
}