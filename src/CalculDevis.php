<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class CalculDevis
{
    public static function calculerRemiseDuree(int $nuits, int $sousTotal): array
    {
        if ($nuits < 0 || $sousTotal < 0) {
            throw new \InvalidArgumentException('Le nombre de nuits et le sous-total doivent être positifs ou nuls.');
        }

        $pourcentage = match (true) {
            $nuits >= 14 => 15,
            $nuits >= 7 => 10,
            default => 0,
        };

        $montant = self::montantRemise($sousTotal, $pourcentage);

        return [
            'type' => 'longue durée',
            'pourcentage' => $pourcentage,
            'montant' => $montant,
        ];
    }

    public static function calculerRemiseFidelite(
        PDO $db,
        string $email,
        string $dateJour,
        bool $hauteSaison,
        int $sousTotal
    ): array {
        if ($sousTotal < 0) {
            throw new \InvalidArgumentException('Le sous-total doit être positif ou nul.');
        }

        $sejoursTermines = Fidelite::compterSejoursTermines($db, $email, $dateJour);
        $pourcentage = Fidelite::calculerPourcentage($sejoursTermines, $hauteSaison);

        return [
            'type' => 'fidélité',
            'pourcentage' => $pourcentage,
            'montant' => self::montantRemise($sousTotal, $pourcentage),
        ];
    }

    public static function choisirRemise(array $remiseDuree, array $remiseFidelite): array
    {
        if ($remiseDuree['pourcentage'] >= $remiseFidelite['pourcentage']) {
            return $remiseDuree;
        }

        return $remiseFidelite;
    }

    public static function calculerTaxe(int $adultes, int $nuits): int
    {
        if ($adultes < 0 || $nuits < 0) {
            throw new \InvalidArgumentException('Le nombre d’adultes et de nuits doit être positif ou nul.');
        }

        return $adultes * min($nuits, 7) * 2_000;
    }

    public static function calculerAcompte(int $net, string $arrivee, string $dateJour): int
    {
        if ($net < 0) {
            throw new \InvalidArgumentException('Le net doit être positif ou nul.');
        }
        if (Dates::lire($arrivee) === null || Dates::lire($dateJour) === null) {
            throw new \InvalidArgumentException('Les dates doivent être valides au format AAAA-MM-JJ.');
        }

        if (Dates::ecartJours($dateJour, $arrivee) < 7) {
            return $net;
        }

        // 30 % arrondis au millier supérieur, en arithmétique entière.
        $acompte = intdiv($net * 30 + 99_999, 100_000) * 1_000;

        return min($acompte, $net);
    }

    public static function calculerDevis(PDO $db, array $donnees, array $tarification, string $dateJour): array
    {
        $nuits = $tarification['nuits'];
        $sousTotal = $tarification['sous_total'];
        $hauteSaison = $tarification['nuits_haute_saison'] > 0;

        $remiseDuree = self::calculerRemiseDuree($nuits, $sousTotal);
        $remiseFidelite = self::calculerRemiseFidelite(
            $db,
            $donnees['email'],
            $dateJour,
            $hauteSaison,
            $sousTotal
        );
        $remise = self::choisirRemise($remiseDuree, $remiseFidelite);
        if ($remise['pourcentage'] === 0) {
            $remise['type'] = 'aucune';
        }

        $net = $sousTotal - $remise['montant'];
        $taxe = self::calculerTaxe($donnees['adultes'], $nuits);

        return [
            'nuits' => $nuits,
            'sous_total' => $sousTotal,
            'remise' => $remise,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $net + $taxe,
            'acompte' => self::calculerAcompte($net, $donnees['arrivee'], $dateJour),
            'detail' => $tarification['detail'],
        ];
    }

    /** Arrondi d'un pourcentage de montant à l'ariary le plus proche (0,5 vers le haut). */
    private static function montantRemise(int $sousTotal, int $pourcentage): int
    {
        return intdiv($sousTotal * $pourcentage + 50, 100);
    }
}
