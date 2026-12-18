<?php
declare(strict_types=1);

namespace Bungalows;

final class ValidationDemande
{
    public static function validerDates(array $demande, string $jour): array
    {
        $arrivee = (string) ($demande['arrivee'] ?? '');
        $depart = (string) ($demande['depart'] ?? '');

        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null) {
            return ["Les dates d'arrivée et de départ doivent être des dates valides au format AAAA-MM-JJ."];
        }

        if (Dates::lire($jour) === null) {
            return ["La date du jour doit être une date valide au format AAAA-MM-JJ."];
        }

        $erreurs = [];

        if ($arrivee < $jour) {
            $erreurs[] = "La date d'arrivée ne peut pas être dans le passé.";
        }

        if ($depart <= $arrivee) {
            $erreurs[] = "La date de départ doit être strictement postérieure à la date d'arrivée.";
        }

        return $erreurs;
    }
}