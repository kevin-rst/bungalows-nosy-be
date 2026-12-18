<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use RuntimeException;

final class Tarification
{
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
