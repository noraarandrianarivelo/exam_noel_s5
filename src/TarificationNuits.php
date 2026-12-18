<?php
declare(strict_types=1);

namespace Bungalows;

/** Calcul du prix de chaque nuit selon la saison et le jour de la semaine. */
final class TarificationNuits
{
    /** Coefficient saisonnier : 100 (basse), 120 (moyenne) ou 150 (haute). */
    public static function coefficientSaison(string $date): int
    {
        $jour = self::jourMois($date);

        if (($jour >= '07-15' && $jour <= '09-15') || $jour >= '12-15' || $jour <= '01-05') {
            return 150;
        }

        if (($jour >= '05-01' && $jour <= '07-14') || ($jour >= '09-16' && $jour <= '11-30')) {
            return 120;
        }

        return 100;
    }

    public static function estHauteSaison(string $date): bool
    {
        return self::coefficientSaison($date) === 150;
    }

    /** Coefficient week-end : vendredi et samedi à 120, autres jours à 100. */
    public static function coefficientWeekend(string $date): int
    {
        $jour = Dates::lire($date);
        if ($jour === null) {
            throw new \InvalidArgumentException('La date doit être valide au format AAAA-MM-JJ.');
        }

        return in_array((int) $jour->format('N'), [5, 6], true) ? 120 : 100;
    }

    /** Prix d'une nuit, arrondi à l'ariary le plus proche (0,5 vers le haut). */
    public static function calculerPrixNuit(int $prixBase, string $date): int
    {
        if ($prixBase < 0) {
            throw new \InvalidArgumentException('Le prix de base doit être positif ou nul.');
        }

        $produit = $prixBase * self::coefficientSaison($date) * self::coefficientWeekend($date);
        return intdiv($produit + 5_000, 10_000);
    }

    /**
     * @return array{
     *   nuits:int,
     *   detail:list<array{date:string,prix:int,haute_saison:bool,periode_fetes:bool}>,
     *   sous_total:int,
     *   nuits_haute_saison:int,
     *   nuits_periode_fetes:int
     * }
     */
    public static function calculerTarification(string $arrivee, string $depart, int $prixBase): array
    {
        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null || $depart <= $arrivee) {
            throw new \InvalidArgumentException('Les dates doivent être valides et le départ après l’arrivée.');
        }

        $detail = [];
        $sousTotal = 0;
        $nuitsHauteSaison = 0;
        $nuitsPeriodeFetes = 0;

        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $hauteSaison = self::estHauteSaison($nuit);
            $periodeFetes = self::estPeriodeFetes($nuit);
            $prix = self::calculerPrixNuit($prixBase, $nuit);
            $detail[] = [
                'date' => $nuit,
                'prix' => $prix,
                'haute_saison' => $hauteSaison,
                'periode_fetes' => $periodeFetes,
            ];
            $sousTotal += $prix;
            $nuitsHauteSaison += $hauteSaison ? 1 : 0;
            $nuitsPeriodeFetes += $periodeFetes ? 1 : 0;
        }

        return [
            'nuits' => count($detail),
            'detail' => $detail,
            'sous_total' => $sousTotal,
            'nuits_haute_saison' => $nuitsHauteSaison,
            'nuits_periode_fetes' => $nuitsPeriodeFetes,
        ];
    }

    private static function estPeriodeFetes(string $date): bool
    {
        $jour = self::jourMois($date);
        return $jour >= '12-24' || $jour <= '01-01';
    }

    private static function jourMois(string $date): string
    {
        if (Dates::lire($date) === null) {
            throw new \InvalidArgumentException('La date doit être valide au format AAAA-MM-JJ.');
        }

        return substr($date, 5);
    }
}
