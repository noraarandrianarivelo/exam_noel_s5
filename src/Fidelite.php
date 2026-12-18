<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Fidelite
{
    public static function normaliserEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    public static function compterSejoursTermines(PDO $db, string $email, string $dateJour): int
    {
        if (Dates::lire($dateJour) === null) {
            throw new \InvalidArgumentException('La date du jour doit être valide au format AAAA-MM-JJ.');
        }

        $sql = <<<'SQL'
            SELECT COUNT(*)
            FROM reservation
            WHERE statut = 'CONFIRMEE'
              AND depart <= :date_jour
              AND lower(trim(email)) = :email
            SQL;

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':date_jour', $dateJour, PDO::PARAM_STR);
        $stmt->bindValue(':email', self::normaliserEmail($email), PDO::PARAM_STR);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public static function calculerPourcentage(int $nombreSejours, bool $hauteSaison): int
    {
        if ($nombreSejours < 0) {
            throw new \InvalidArgumentException('Le nombre de séjours doit être positif ou nul.');
        }

        if ($hauteSaison) {
            return 0;
        }

        return match (true) {
            $nombreSejours >= 5 => 8,
            $nombreSejours >= 2 => 5,
            default => 0,
        };
    }
}
