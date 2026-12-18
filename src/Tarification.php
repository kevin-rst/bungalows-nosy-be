<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use RuntimeException;

final class Tarification
{
    public static function getNbSejours($demande, $dateJour)
    {
        $db = Base::ouvrir();

        $email = trim(strtolower((string) ($demande['email'] ?? '')));
        $query = "SELECT COUNT(*) FROM reservation WHERE LOWER(TRIM(email)) = ? AND statut = 'CONFIRMEE' AND depart <= ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$email, $dateJour]);

        return (int) $stmt->fetchColumn();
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

    public static function valeurRemise(int $sousTotal, $demande, $dateJour): int
    {
        $remise = self::getActualRemise($demande, $dateJour);
        if ($remise === null) {
            return 0;
        }

        return intdiv($sousTotal * (int) $remise['valeur_remise'] + 50, 100);
    }

    public static function net($sousTotal, $demande, $dateJour)
    {
        return $sousTotal - self::valeurRemise((int) $sousTotal, $demande, $dateJour);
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

    public static function taxe($demande): int
    {
        $taxes = self::getTaxes();
        $taxe = $taxes[0];

        $nbJours = Dates::ecartJours($demande['arrivee'], $demande['depart']);
        $maxNuits = (int) ($taxe['nbNuit'] ?? 7);
        $nuitsTaxables = min($nbJours, $maxNuits);

        return (int) $taxe['valeur'] * (int) $demande['adultes'] * $nuitsTaxables;
    }

    public static function total($sousTotal, $demande, $dateJour)
    {
        return self::net($sousTotal, $demande, $dateJour) + self::taxe($demande);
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

        if ($nbAvantArrivee < (int) $acompte['ecart_nuit']) {
            return $net;
        }

        $taux = (int) $acompte['taux'];
        $valeurAcompte = intdiv($net * $taux + 99999, 100000) * 1000;

        return min($net, $valeurAcompte);
    }
    
    public static function coefficientSaison(PDO $db, string $nuit): int
    {
        $mmJj = substr($nuit, 5, 5);
        $stmt = $db->prepare('SELECT nom, coefficient FROM saison WHERE ? BETWEEN debut AND fin LIMIT 1');
        $stmt->execute([$mmJj]);
        $ligne = $stmt->fetch();

        if (!$ligne) {
            throw new RuntimeException("Aucune saison configurée pour la nuit $nuit.");
        }

        return (int) $ligne['coefficient'];
    }

    public static function coefficientWeekEnd(PDO $db, string $nuit): int
    {
        $date = Dates::lire($nuit);
        if ($date === null) {
            throw new RuntimeException("Date de nuit invalide : $nuit.");
        }

        $jourSemaine = (int) $date->format('N');

        $stmt = $db->prepare('SELECT coefficient FROM weekend WHERE jour = ? LIMIT 1');
        $stmt->execute([$jourSemaine]);
        $ligne = $stmt->fetch();

        return $ligne ? (int) $ligne['coefficient'] : 100;
    }

    public static function prixNuit(PDO $db, int $prixBase, string $nuit): int
    {
        $saison = self::coefficientSaison($db, $nuit);
        $weekend = self::coefficientWeekEnd($db, $nuit);

        return intdiv($prixBase * $saison * $weekend + 5000, 10000);
    }

    public static function calculerPrixNuits(PDO $db, int $prixBase, string $arrivee, string $depart): array
    {
        $detail = [];
        $sousTotal = 0;

        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $prix = self::prixNuit($db, $prixBase, $nuit);
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
        }

        return [
            'sous_total' => $sousTotal,
            'detail' => $detail,
        ];
    }

    public static function sejourMinimal(PDO $db, string $arrivee, string $depart): int
    {
        $min = 1;
        $stmt = $db->prepare('
            SELECT MAX(
                COALESCE((SELECT sejour_min FROM saison WHERE ? BETWEEN debut AND fin LIMIT 1), 1),
                COALESCE((SELECT MAX(nuits_min) FROM sejour_minimal WHERE ? BETWEEN debut AND fin), 1)
            )
        ');

        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $mmJj = substr($nuit, 5, 5);
            $stmt->execute([$mmJj, $mmJj]);
            $min = max($min, (int) $stmt->fetchColumn());
        }

        return $min;
    }

    public static function verifierSejourMinimal(PDO $db, string $arrivee, string $depart): ?string
    {
        $nuits = Dates::ecartJours($arrivee, $depart);
        $min = self::sejourMinimal($db, $arrivee, $depart);

        if ($nuits < $min) {
            return "Séjour trop court : $min nuits minimum pour cette période ($nuits demandées).";
        }

        return null;
    }
}
