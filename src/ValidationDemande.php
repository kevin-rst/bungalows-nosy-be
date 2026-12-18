<?php
declare(strict_types=1);

namespace Bungalows;

final class ValidationDemande
{
    public static function valider(array $demande, string $jour, ?int $capacite): array
    {
        $arrivee = (string) ($demande['arrivee'] ?? '');
        $depart = (string) ($demande['depart'] ?? '');
        $erreurs = self::validerDates($demande, $jour);

        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null || Dates::lire($jour) === null) {
            return $erreurs;
        }

        array_push($erreurs, ...self::verifierDureeEtAdulte($demande));

        if ($capacite === null) {
            $erreurs[] = 'Bungalow inexistant.';
            return $erreurs;
        }

        $erreurCapacite = self::verifierCapacite($demande, $capacite);
        if ($erreurCapacite !== null) {
            $erreurs[] = $erreurCapacite;
        }

        return $erreurs;
    }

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

    public static function verifierCapacite(array $demande, int $capacite): ?string
    {
        $adultes = (int) ($demande['adultes'] ?? 0);
        $enfants = (int) ($demande['enfants'] ?? 0);

        if ($adultes < 0 || $enfants < 0) {
            return "Le nombre d'adultes et d'enfants ne peut pas être négatif.";
        }

        $places = $adultes + intdiv($enfants + 1, 2);
        if ($places > $capacite) {
            return "La capacité du bungalow ($capacite places) est dépassée ($places places nécessaires).";
        }

        return null;
    }


    public static function verifierDureeEtAdulte(array $demande): array
    {
        $erreurs = [];
        $arrivee = (string) ($demande['arrivee'] ?? '');
        $depart = (string) ($demande['depart'] ?? '');

        if (Dates::ecartJours($arrivee, $depart) > 30) {
            $erreurs[] = "Un séjour ne peut pas dépasser 30 nuits.";
        }

        if ((int) ($demande['adultes'] ?? 0) < 1) {
            $erreurs[] = "Il faut au moins un adulte.";
        }

        return $erreurs;
    }
}