<?php
declare(strict_types=1);

namespace Bungalows;
use Bungalows\Base;
use Bungalows\Dates;

final class Tarification
{
    public static function getNbSejours($demande, $dateJour)
    {
        $client = trim(strtolower($demande['nom_client']));
        $query = "SELECT * FROM reservation WHERE nom_client = ? AND statut = 'CONFIRMEE' AND depart <= ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$client, $dateJour]);
        $resultat = $stmt->fetchAll();

        return $resultat.count();
    }
    
    // public static function getRemises($demande, $dateJour)
    // {
    //     $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);

    // } 
}