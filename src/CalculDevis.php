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
}
