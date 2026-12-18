<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use RuntimeException;

final class Tarification
{
    public static function saisonPourNuit(PDO $db, string $nuit): array
    {
        $mmJj = substr($nuit, 5, 5);
        $stmt = $db->prepare('SELECT nom, coefficient FROM saison WHERE ? BETWEEN debut AND fin LIMIT 1');
        $stmt->execute([$mmJj]);
        $ligne = $stmt->fetch();

        if (!$ligne) {
            throw new RuntimeException("Aucune saison configurée pour la nuit $nuit.");
        }

        return [
            'nom' => (string) $ligne['nom'],
            'coefficient' => (int) $ligne['coefficient'],
        ];
    }

    public static function prixNuitSaison(PDO $db, int $prixBase, string $nuit): int
    {
        $saison = self::saisonPourNuit($db, $nuit);
        return intdiv($prixBase * $saison['coefficient'] + 50, 100);
    }

    public static function calculerPrixSaison(PDO $db, int $prixBase, string $arrivee, string $depart): array
    {
        $detail = [];
        $sousTotal = 0;

        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $prix = self::prixNuitSaison($db, $prixBase, $nuit);
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
        }

        return [
            'sous_total' => $sousTotal,
            'detail' => $detail,
        ];
    }
}
