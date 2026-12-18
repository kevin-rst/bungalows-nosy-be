<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Throwable;

final class Reservation
{
    public static function reserver(PDO $db, array $demande, string $jour, int $net, int $taxe, int $acompte): array
    {
        $db->exec('BEGIN IMMEDIATE');

        try {
            $erreurs = Disponibilite::estDisponible($demande, $db);
            if ($erreurs !== []) {
                $db->exec('ROLLBACK');
                return $erreurs;
            }

            $stmt = $db->prepare(
                "INSERT INTO reservation (
                    id_bungalow, nom_client, email, arrivee, depart,
                    adultes, enfants, statut, net, taxe, verse, cree_le
                ) VALUES (?, ?, ?, ?, ?, ?, ?, 'CONFIRMEE', ?, ?, ?, ?)"
            );
            $stmt->execute([
                $demande['id_bungalow'],
                $demande['nom_client'],
                $demande['email'],
                $demande['arrivee'],
                $demande['depart'],
                $demande['adultes'],
                $demande['enfants'],
                $net,
                $taxe,
                $acompte,
                $jour,
            ]);

            $db->exec('COMMIT');
            return [];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->exec('ROLLBACK');
            }
            throw $e;
        }
    }
}