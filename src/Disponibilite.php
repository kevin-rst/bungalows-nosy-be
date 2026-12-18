<?php
declare(strict_types=1);

namespace Bungalows;
use Bungalows\Base;

final class Disponibilite
{
    public static function chevauche($demande)
    {
        $db = Base::ouvrir();
        $query = "SELECT * FROM reservation WHERE id_bungalow = ? AND arrivee < ? AND depart > ? AND statut = 'CONFIRMEE'";
        $stmt = $db->prepare($query);
        $stmt->execute([$demande['id_bungalow'], $demande['depart'], $demande['arrivee']]);
        $resultat = $stmt->fetchAll();

        if (!empty($resultat)) {
            return false;
        }

        return true;
    }

    public static function blocage($demande)
    {
        $db = Base::ouvrir();
        $query = "SELECT * FROM fermeture WHERE id_bungalow = ? AND debut < ? AND fin > ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$demande['id_bungalow'], $demande['depart'], $demande['arrivee']]);
        $resultat = $stmt->fetchAll();

        if (!empty($resultat)) {
            return false;
        }

        return true;
    }

    public static function estDisponible($demande) 
    {
        if (self::chevauche($demande)) {
            return ["Une réservation a déjà été confirmée à cette date."];
        } 

        if (self::blocage($demande)) {
            return ["Le bungalow est fermé à cette date"];
        }

        return [];
    }
}