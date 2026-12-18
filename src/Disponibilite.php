<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    
    public static function estDisponible(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorerId = null
    ): bool {
        return self::compterConflits($db, $idBungalow, $arrivee, $depart, $ignorerId) === 0;
    }

    public static function compterConflits(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorerId = null
    ): int {
        $sql = <<<'SQL'
            SELECT
                (SELECT COUNT(*)
                 FROM reservation
                 WHERE id_bungalow = :id_bungalow_reservation
                   AND statut = 'CONFIRMEE'
                   AND arrivee < :depart_reservation
                   AND depart > :arrivee_reservation
                   AND (:ignorer_id_reservation IS NULL OR id <> :ignorer_id_exclusion)
                )
                +
                (SELECT COUNT(*)
                 FROM fermeture
                 WHERE id_bungalow = :id_bungalow_fermeture
                   AND debut < :depart_fermeture
                   AND fin > :arrivee_fermeture
                ) AS conflits
            SQL;

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':id_bungalow_reservation', $idBungalow, PDO::PARAM_INT);
        $stmt->bindValue(':depart_reservation', $depart, PDO::PARAM_STR);
        $stmt->bindValue(':arrivee_reservation', $arrivee, PDO::PARAM_STR);
        $stmt->bindValue(
            ':ignorer_id_reservation',
            $ignorerId,
            $ignorerId === null ? PDO::PARAM_NULL : PDO::PARAM_INT
        );
        
        $stmt->bindValue(
            ':ignorer_id_exclusion',
            $ignorerId,
            $ignorerId === null ? PDO::PARAM_NULL : PDO::PARAM_INT
        );
        $stmt->bindValue(':id_bungalow_fermeture', $idBungalow, PDO::PARAM_INT);
        $stmt->bindValue(':depart_fermeture', $depart, PDO::PARAM_STR);
        $stmt->bindValue(':arrivee_fermeture', $arrivee, PDO::PARAM_STR);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }
}
