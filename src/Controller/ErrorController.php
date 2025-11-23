<?php
// src/Controller/ErrorController.php
namespace App\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

class ErrorController
{
    /**
     * @Route("/404", name="error_404", methods={"GET"})
     */
    public function pageNotFound()
    {
        return new JsonResponse([
            'error' => 'Not Found',
            'message' => 'La route demandée n\'existe pas.'
        ], 404);
    }
}
