<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use RuntimeException;

/** Calcul et enregistrement des annulations (R13 et R14). */
final class Annulation
{
    /** Nombre de jours entre l'annulation et l'arrivée (négatif si l'arrivée est passée). */
    public static function calculerJoursAvant(string $dateAnnulation, string $arrivee): int
    {
        if (Dates::lire($dateAnnulation) === null || Dates::lire($arrivee) === null) {
            throw new RuntimeException('La date d’annulation ou la date d’arrivée est invalide.');
        }

        return Dates::ecartJours($dateAnnulation, $arrivee);
    }

    /** Pourcentage de pénalité ; les paliers sont doublés si l'arrivée est en haute saison. */
    public static function calculerPourcentagePenalite(int $joursAvant, bool $hauteSaison): int
    {
        if ($hauteSaison) {
            return match (true) {
                $joursAvant >= 28 => 0,
                $joursAvant >= 14 => 30,
                $joursAvant >= 4 => 70,
                default => 100,
            };
        }

        return match (true) {
            $joursAvant >= 14 => 0,
            $joursAvant >= 7 => 30,
            $joursAvant >= 2 => 70,
            default => 100,
        };
    }

    /** Pourcentage du net arrondi à l'ariary le plus proche, 0,5 vers le haut. */
    public static function calculerPenalite(int $net, int $pourcentage): int
    {
        if ($net < 0 || $pourcentage < 0 || $pourcentage > 100) {
            throw new RuntimeException('Le net ou le pourcentage de pénalité est invalide.');
        }

        return intdiv($net * $pourcentage + 50, 100);
    }

    public static function calculerRemboursement(int $verse, int $penalite): int
    {
        return max(0, $verse - $penalite);
    }

    public static function calculerResteDu(int $penalite, int $verse): int
    {
        return max(0, $penalite - $verse);
    }

    /**
     * Annule logiquement une réservation confirmée et renvoie les montants calculés.
     *
     * @return array{id:int,jours_avant:int,haute_saison:bool,pourcentage:int,penalite:int,remboursement:int,reste_du:int}
     */
    public static function annuler(PDO $db, int $idReservation, string $dateAnnulation): array
    {
        $requete = $db->prepare('SELECT id, arrivee, depart, statut, net, verse FROM reservation WHERE id = :id');
        $requete->execute(['id' => $idReservation]);
        $reservation = $requete->fetch();

        if ($reservation === false) {
            throw new RuntimeException('La réservation demandée est introuvable.');
        }
        if ($reservation['statut'] !== 'CONFIRMEE') {
            throw new RuntimeException('Cette réservation est déjà annulée.');
        }
        if (Dates::lire($dateAnnulation) === null) {
            throw new RuntimeException('La date d’annulation doit être une vraie date au format AAAA-MM-JJ.');
        }
        if ($dateAnnulation >= $reservation['depart']) {
            throw new RuntimeException('L’annulation doit avoir lieu avant la date de départ du séjour.');
        }

        $joursAvant = self::calculerJoursAvant($dateAnnulation, $reservation['arrivee']);
        // R14 dépend uniquement de la nuit d'arrivée, pas des autres nuits du séjour.
        $hauteSaison = TarificationNuits::estHauteSaison($reservation['arrivee']);
        $pourcentage = self::calculerPourcentagePenalite($joursAvant, $hauteSaison);
        $penalite = self::calculerPenalite((int) $reservation['net'], $pourcentage);
        $verse = (int) $reservation['verse'];
        $remboursement = self::calculerRemboursement($verse, $penalite);
        $resteDu = self::calculerResteDu($penalite, $verse);

        // La condition sur le statut évite qu'une deuxième demande concurrente ne réannule la ligne.
        $miseAJour = $db->prepare(
            "UPDATE reservation
             SET statut = 'ANNULEE', penalite = :penalite, remboursement = :remboursement, annulee_le = :annulee_le
             WHERE id = :id AND statut = 'CONFIRMEE'"
        );
        $miseAJour->execute([
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'annulee_le' => $dateAnnulation,
            'id' => $idReservation,
        ]);

        if ($miseAJour->rowCount() !== 1) {
            throw new RuntimeException('Cette réservation a déjà été annulée.');
        }

        return [
            'id' => $idReservation,
            'jours_avant' => $joursAvant,
            'haute_saison' => $hauteSaison,
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste_du' => $resteDu,
        ];
    }
}
