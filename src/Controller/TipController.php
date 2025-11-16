<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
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

        if ($month && ($month < 1 || $month > 12)) {
            return new JsonResponse(['error' => 'Invalid month'], Response::HTTP_BAD_REQUEST);
        }
        $tips = $month ? $repository->findByMonth($month) : $repository->findAll();

        $data = $serializer->serialize($tips, 'json');

        return new JsonResponse($data, Response::HTTP_OK);
    }

    /**
     * GET /tip
     * Renvoie les Tips du mois en cours (fuseau Europe/Paris).
     * Accessible à tout utilisateur authentifié.
     */
    // #[Route('/tip/currentMonth', name: 'tip_current_month', methods: ['GET'])]
    // public function getCurrentMonth(TipRepository $repository): Response
    // {
    //     $month = (int) (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')))->format('n');
    //     $tips = $repository->findByMonth($month);
    //     $data = array_map(fn(Tip $tip) => [
    //         'id'      => $tip->getId(),
    //         'content' => $tip->getContent(),
    //         'months'  => $tip->getMonths(),
    //     ], $tips);

    //     return new JsonResponse($data, Response::HTTP_OK);
    // }


    /**
     * GET /tips/{month}
     * Renvoie la liste des conseils applicables au mois donné (1 à 12).
     * Accessible à tout utilisateur authentifié.
     */
    // #[Route('/tips/{month}', name: 'tips_by_month', methods: ['GET'])]
    // public function getByMonth(int $month, TipRepository $repository): Response
    // {
    //     if ($month < 1 || $month > 12) {
    //         return new JsonResponse(['error' => 'Invalid month'], Response::HTTP_BAD_REQUEST);
    //     }
    //     $tips = $repository->findByMonth($month);
    //     $data = array_map(fn(Tip $tip) => [
    //         'id'      => $tip->getId(),
    //         'content' => $tip->getContent(),
    //         'months'  => $tip->getMonths(),
    //     ], $tips);

    //     return new JsonResponse($data, Response::HTTP_OK);
    // }

    /**
     * POST /tips
     * Création d’un nouveau conseil.
     * Attendu : un JSON contenant `content` (texte) et `months` (tableau d’entiers 1–12).
     * Réservé aux administrateurs (ROLE_ADMIN).
     */
    #[Route('/tips', name: 'tips_create', methods: ['POST'])]
    public function create(Request $request, EntityManagerInterface $em, SerializerInterface $serializer, ValidatorInterface $validator): Response
    {
        $data = json_decode($request->getContent(), true);
        if (!is_array($data) || !isset($data['content'], $data['months']) || !is_array($data['months'])) {
            return new JsonResponse(['error' => 'Invalid request body'], Response::HTTP_BAD_REQUEST);
        }

        try {
        $tip = $serializer->deserialize($request->getContent(), Tip::class, 'json');
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Invalid JSON format'], Response::HTTP_BAD_REQUEST);
        }

        $errors = $validator->validate($tip);
        if (count($errors) > 0) {
            return new JsonResponse(['error' => (string) $errors], Response::HTTP_BAD_REQUEST);
        }

        $em->persist($tip);
        $em->flush();

        $json = $serializer->serialize($tip, 'json', ['groups' => ['tip:read']]);

        return new JsonResponse([
            'message' => "Conseil créé avec succés",
            'data' => $json,
        ], Response::HTTP_CREATED);
    }

    /**
     * PUT /tip/{id}
     * Mise à jour partielle d’un conseil existant.
     * Les champs `content` et `months` sont facultatifs. Réservé aux administrateurs.
     */
    #[Route('/tips/{id}', name: 'tip_update', methods: ['PUT'])]
    public function update(Tip $tip, Request $request, EntityManagerInterface $em): Response
    {
        $tip = $em->getRepository(Tip::class)->find($id);
        if (!$tip) {
            return new JsonResponse(['error' => 'Tip not found'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return new JsonResponse(['error' => 'Invalid request body'], Response::HTTP_BAD_REQUEST);
        }

        if (isset($data['content'])) {
            $tip->setContent($data['content']);
        }
        if (isset($data['months']) && is_array($data['months'])) {
            $tip->setMonths(array_map('intval', $data['months']));
        }
        $em->flush();

        return new JsonResponse([
            'id'      => $tip->getId(),
            'content' => $tip->getContent(),
            'months'  => $tip->getMonths(),
        ], Response::HTTP_OK);
    }

    /**
     * DELETE /tip/{id}
     * Suppression d’un conseil par son identifiant.
     * Réservé aux administrateurs.
     */
    #[Route('/tips/{id}', name: 'tip_delete', methods: ['DELETE'])]
    public function delete(int $id, EntityManagerInterface $em): Response
    {
        $tip = $em->getRepository(Tip::class)->find($id);
        if (!$tip) {
            return new JsonResponse(['error' => 'Tip not found'], Response::HTTP_NOT_FOUND);
        }

        $em->remove($tip);
        $em->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}