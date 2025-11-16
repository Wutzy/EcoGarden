<?php

namespace App\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use App\Entity\Tip; // ou Conseil selon ton entité

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $tipsData = [
            ['Arrosez vos plantes tôt le matin.', [5, 6, 7]], // printemps-été
            ['Taillez les haies avant l’hiver.', [9, 10]], // automne
            ['Plantez les bulbes de printemps en automne.', [10, 11]], // automne
            ['Trier les rideaux entre 10h et 13h pour un soleil non agressif.', [7, 8]], // été
            ['Protégez vos plantes du gel avec un voile d’hivernage.', [11, 12, 1]], // hiver
            ['Fertilisez le sol avant les semis de printemps.', [3, 4]], // printemps
            ['Coupez les fleurs fanées pour stimuler la floraison.', [6, 7, 8]], // été
            ['Nettoyez vos outils de jardin avant de les ranger.', [10, 11, 12]], // automne-hiver
            ['Semez les légumes d’hiver comme les poireaux et choux.', [8, 9]], // fin d’été
            ['Aérez la terre après la pluie pour éviter le compactage.', [4, 5]], // printemps
        ];

        foreach ($tipsData as [$content, $months]) {
            $tip = new Tip();
            $tip->setContent($content);
            $tip->setMonths($months);
            $manager->persist($tip);
        }

        $manager->flush();
    }
}
