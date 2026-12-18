<?php
declare(strict_types=1);

namespace Bungalows;
use Bungalows\Base;
use Bungalows\Dates;
use PDO;

final class Disponibilite
{
    public static function chevauche($demande, ?PDO $db = null)
    {
        $db = $db ?? Base::ouvrir();
        $query = "SELECT COUNT(*) FROM reservation WHERE id_bungalow = ? AND arrivee < ? AND depart > ? AND statut = 'CONFIRMEE'";
        $stmt = $db->prepare($query);
        $stmt->execute([$demande['id_bungalow'], $demande['depart'], $demande['arrivee']]);
        
        return $stmt->fetchColumn() > 0;
    }

    public static function blocage($demande, ?PDO $db = null)
    {
        $db = $db ?? Base::ouvrir();
        $query = "SELECT COUNT(*) FROM fermeture WHERE id_bungalow = ? AND debut < ? AND fin > ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$demande['id_bungalow'], $demande['depart'], $demande['arrivee']]);

        return $stmt->fetchColumn() > 0;
    }

    public static function estDisponible($demande, ?PDO $db = null) 
    {
        $erreurs = [];

        if (self::chevauche($demande)) {
            $erreurs[] = "Une réservation a déjà été confirmée à cette date.";
        }

        if (self::blocage($demande)) {
            $erreurs[] = "Le bungalow est fermé à cette date.";
        }

        return $erreurs;
    }
}