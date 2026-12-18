<?php
declare(strict_types=1);

namespace Bungalows;

/** Validations métier de la demande de séjour (R1, R3 et R4). */
final class ValidationSejour
{
    /** @return list<string> */
    public static function verifierDates(string $arrivee, string $depart, string $dateJour): array
    {
        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null || Dates::lire($dateJour) === null) {
            return ['Les dates doivent être de vraies dates au format AAAA-MM-JJ.'];
        }

        if ($arrivee < $dateJour) {
            return ["La date d'arrivée ne peut pas être dans le passé."];
        }

        if ($depart <= $arrivee) {
            return ['La date de départ doit être strictement après la date d’arrivée.'];
        }

        return [];
    }

    /** @return list<string> */
    public static function verifierVoyageurs(int $adultes, int $enfants, int $capacite): array
    {
        $erreurs = [];

        if ($adultes < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }

        if ($enfants < 0) {
            $erreurs[] = 'Le nombre d’enfants ne peut pas être négatif.';
        } else {
            $placesNecessaires = $adultes + intdiv($enfants + 1, 2);
            if ($placesNecessaires > $capacite) {
                $erreurs[] = 'La capacité du bungalow est dépassée : ' . $placesNecessaires
                    . ' places nécessaires pour ' . $capacite . ' disponibles.';
            }
        }

        return $erreurs;
    }

    /** @return list<string> */
    public static function verifierDuree(string $arrivee, string $depart): array
    {
        $nuits = Dates::ecartJours($arrivee, $depart);
        if ($nuits > 30) {
            return ['Le séjour ne peut pas dépasser 30 nuits.'];
        }

        return [];
    }

    /**
     * R7 : vérifie le séjour minimal à partir des dates des nuits (départ exclu).
     * @param list<string> $nuits
     * @return list<string>
     */
    public static function verifierSejourMinimal(array $nuits): array
    {
        $minimum = 1;
        foreach ($nuits as $nuit) {
            if (TarificationNuits::estHauteSaison($nuit)) {
                $minimum = max($minimum, 3);
            }

            $jour = substr($nuit, 5);
            if ($jour >= '12-24' || $jour <= '01-01') {
                $minimum = 5;
                break;
            }
        }

        if (count($nuits) < $minimum) {
            $unite = $minimum === 1 ? 'nuit' : 'nuits';
            return ["Ce séjour doit comporter au moins {$minimum} {$unite}."];
        }

        return [];
    }
}
