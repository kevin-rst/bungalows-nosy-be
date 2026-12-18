<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use RuntimeException;

final class Annulation
{
    public static function pourcentagePenalite(PDO $db, int $joursAvant, bool $hauteSaison = false): int
    {
        if ($joursAvant < 0) {
            return 100;
        }

        $facteur = $hauteSaison ? 2 : 1;
        $stmt = $db->prepare(
            'SELECT pourcentage FROM penalite_annulation WHERE (jours_min * :facteur) <= :jours ORDER BY jours_min DESC LIMIT 1'
        );
        $stmt->bindValue(':facteur', $facteur, PDO::PARAM_INT);
        $stmt->bindValue(':jours', $joursAvant, PDO::PARAM_INT);
        $stmt->execute();
        $pourcentage = $stmt->fetchColumn();

        if ($pourcentage === false) {
            throw new RuntimeException('Table penalite_annulation vide ou incomplète.');
        }

        return (int) $pourcentage;
    }

    public static function calculer(
        PDO $db,
        int $net,
        int $verse,
        string $arrivee,
        string $dateAnnulation,
        bool $hauteSaison = false
    ): array {
        $joursAvant = Dates::ecartJours($dateAnnulation, $arrivee);
        $pourcentage = self::pourcentagePenalite($db, $joursAvant, $hauteSaison);
        $penalite = intdiv($net * $pourcentage + 50, 100);
        $remboursement = max(0, $verse - $penalite);
        $resteDu = max(0, $penalite - $verse);

        return [
            'jours_avant' => $joursAvant,
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste_du' => $resteDu,
        ];
    }

    public static function annuler(PDO $db, int $idReservation, string $dateAnnulation): array
    {
        if (Dates::lire($dateAnnulation) === null) {
            return ['ok' => false, 'erreur' => "La date d'annulation doit être valide au format AAAA-MM-JJ."];
        }

        $stmt = $db->prepare('SELECT * FROM reservation WHERE id = ?');
        $stmt->execute([$idReservation]);
        $reservation = $stmt->fetch();

        if (!$reservation) {
            return ['ok' => false, 'erreur' => 'Réservation inconnue.'];
        }

        if ($reservation['statut'] === 'ANNULEE') {
            return ['ok' => false, 'erreur' => 'Cette réservation est déjà annulée.'];
        }

        if ($dateAnnulation >= $reservation['depart']) {
            return ['ok' => false, 'erreur' => "Impossible d'annuler : le séjour est déjà terminé."];
        }

        $hauteSaison = Tarification::coefficientSaison($db, (string) $reservation['arrivee']) === 150;

        $calcul = self::calculer(
            $db,
            (int) $reservation['net'],
            (int) $reservation['verse'],
            (string) $reservation['arrivee'],
            $dateAnnulation,
            $hauteSaison
        );

        $update = $db->prepare(
            "UPDATE reservation SET statut = 'ANNULEE', penalite = ?, remboursement = ?, annulee_le = ? WHERE id = ?"
        );
        $update->execute([
            $calcul['penalite'],
            $calcul['remboursement'],
            $dateAnnulation,
            $idReservation,
        ]);

        return ['ok' => true, 'calcul' => $calcul];
    }
}
