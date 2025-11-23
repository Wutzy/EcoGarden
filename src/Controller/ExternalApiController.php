<?php
    // src\Controller\ExternalApiController.php
 
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

class ExternalApiController extends AbstractController
{
    /**
     * Cette méthode fait appel à la route https://api.github.com/repos/symfony/symfony-docs
     * récupère les données et les transmets telles quelles.
     *
     * Pour plus d'information sur le client http:
     * https://symfony.com/doc/current/http_client.html
     *
     * @param HttpClientInterface $httpClient
     * @param Request $request
     * @return JsonResponse
     */
    #[Route('/meteo', name: 'external_api', methods: 'GET')]
    public function getWeather(HttpClientInterface $httpClient, Request $request, TagAwareCacheInterface $cache, string $weatherApiKey): JsonResponse
    {

        $city = $request->query->get('city', $this->getUser()->getCity()); // récupère ?city=10

        $cacheKey = "cache_weather_" . $city;
        // dump de la clé pour debug
        dump($cacheKey);
        /** @var JsonResponse $data */
        try {
            $data = $cache->get($cacheKey, function (ItemInterface $item) use ($httpClient, $city, $weatherApiKey) {
            // dump de test pour voir si on met en cache comme il faut
            dump('CALLBACK EXECUTE : PAS EN CACHE');
                // durée de vie du cache (10 minutes)
                $item->expiresAfter(600);

                // tagging
                $item->tag(['weatherCache']);

                // API CALL
                $response = $httpClient->request(
                    'GET',
                    'http://api.weatherapi.com/v1/current.json?key=' . $weatherApiKey . '&q=' . $city . '&aqi=no'
                );

                $json = json_decode($response->getContent(), true);

                // Ce qu'on renvoie ici sera mis en cache
                return $json;
            
            });
        }
        catch (\RuntimeException $e) {
            return $this->json([
                'error'   => 'Erreur lors de la récupération de la météo',
                'message' => $e->getMessage(),
            ], 502);
        }

        dump('Temperature : ' . $data['current']['temp_c'] . ' °C');
        dump('Conditon : ' . $data['current']['condition']['text']);
        dump('Vent : ' . $data['current']['wind_kph'] . ' k/h');

        return new JsonResponse($data);        
    }
}