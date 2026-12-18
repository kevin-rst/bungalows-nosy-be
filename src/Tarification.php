<?php
declare(strict_types=1);

namespace Bungalows;
use Bungalows\Base;
use Bungalows\Dates;

final class Tarification
{
    public static function getNbSejours($demande, $dateJour)
    {
        $db = Base::ouvrir();

        $client = trim(strtolower($demande['nom_client']));
        $query = "SELECT * FROM reservation WHERE nom_client = ? AND statut = 'CONFIRMEE' AND depart <= ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$client, $dateJour]);
        $resultat = $stmt->fetchAll();

        return count($resultat);
    }

    public static function getTypeRemise()
    {
        $db = Base::ouvrir();

        $query = "SELECT * FROM type_remise";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $resultat = $stmt->fetchAll();

        return $resultat;
    }

    private static function aUneNuitHauteSaison(array $nuits): bool
    {
        foreach ($nuits as $nuit) {
            $mmjj = substr($nuit, 5);
            if (($mmjj >= '07-15' && $mmjj <= '09-15') || $mmjj >= '12-15' || $mmjj <= '01-05') {
                return true;
            }
        }

        return false;
    }

    public static function getRemises($demande, $dateJour)
    {
        $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);
        $nbNuits = count($nuits);
        $nbSejour = self::getNbSejours($demande, $dateJour);
        $hauteSaison = self::aUneNuitHauteSaison($nuits);
        $types = self::getTypeRemise();

        $db = Base::ouvrir();
        $stmt = $db->prepare(
            "SELECT r.*, t.libelle
             FROM remise r
             JOIN type_remise t ON t.id = r.id_type_remise
             WHERE r.id_type_remise = ? AND r.condition <= ?"
        );

        $remises = [];
        foreach ($types as $type) {
            if ($type['libelle'] === 'longue duree') {
                $critere = $nbNuits;
            } elseif ($type['libelle'] === 'fidelite' && !$hauteSaison) {
                $critere = $nbSejour;
            } else {
                continue;
            }

            $stmt->execute([$type['id'], $critere]);
            $remises = array_merge($remises, $stmt->fetchAll());
        }

        return $remises;
    } 

    public static function getActualRemise($demande, $dateJour)
    {
        $remises = self::getRemises($demande, $dateJour);
        if (empty($remises)) {
            return null;
        }

        $meilleure = $remises[0];
        foreach ($remises as $remise) {
            if ( $remise['valeur_remise'] > $meilleure['valeur_remise']
                || ($remise['valeur_remise'] === $meilleure['valeur_remise'] && $remise['libelle'] === 'longue duree')
            ) {
                $meilleure = $remise;
            }
        }

        return $meilleure;
    }

    public static function net($sousTotal, $demande, $dateJour)
    {
        $remise = self::getActualRemise($demande, $dateJour);
        $valeurRemise = ($sousTotal * $remise['valeur_remise'])/100;

        return $sousTotal - $valeurRemise;
    }

    public static function getTaxes()
    {
        $db = Base::ouvrir();

        $query = "SELECT * FROM taxe";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $resultat = $stmt->fetchAll();

        return $resultat;
    }

    public static function total($demande, $dateJour)
    {
        $taxes = self::getTaxes();
        $net = self::net($demande, $dateJour);
        
        $nbJours = Dates::ecartJours($demande['arrivee'], $demande['depart']);

        $taxe = $taxes[0];
        if ($nbJours > 7) 
        {
            $taxe['valeur'] = $taxe['valeur']*7;
        } else {
            $taxe['valeur'] = $taxe['valeur']*$nbJours;
        }

        return $net+$taxe['valeur'];
    }

    public static function getAcompte()
    {
        $db = Base::ouvrir();

        $query = "SELECT * FROM acompte";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $resultat = $stmt->fetchAll();

        return $resultat;
    }

    public static function acompte($sousTotal, $demande, $dateJour)
    {
        $acomptes = self::getAcompte();
        $nbAvantArrivee = Dates::ecartJours($dateJour, $demande['arrivee']);
        $acompte = $acomptes[0];
        $net = self::net($sousTotal, $demande, $dateJour);

        if ($nbAvantArrivee <= 7)
        {
            $valeurAcompte = intdiv($net * $acompte['valeur'] + 50 , 100);
        } else {
            $valeurAcompte = $net;
        }

        return $valeurAcompte;
    }
}