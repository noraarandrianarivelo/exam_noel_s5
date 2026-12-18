<?php
declare(strict_types=1);

namespace Bungalows;

final class CalculDevis
{
    /**
     * R8 : remise de durée appliquée au sous-total des nuits.
     *
     * @return array{type:string,pourcentage:int,montant:int}
     */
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

        // Arrondi à l'ariary le plus proche, avec 0,5 vers le haut.
        $montant = intdiv($sousTotal * $pourcentage + 50, 100);

        return [
            'type' => 'longue durée',
            'pourcentage' => $pourcentage,
            'montant' => $montant,
        ];
    }

    /**
     * R10 : retient la meilleure remise ; en cas d'égalité, la remise de durée gagne.
     * Les deux montants doivent déjà être calculés sur le même sous-total et arrondis à l'ariary.
     *
     * @param array{type:string,pourcentage:int,montant:int} $remiseDuree
     * @param array{type:string,pourcentage:int,montant:int} $remiseFidelite
     * @return array{type:string,pourcentage:int,montant:int}
     */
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
}
