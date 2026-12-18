<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Throwable;

final class Reservation
{
    public static function reserver(PDO $db, array $donnees, string $dateJour): array
    {
        $transactionOuverte = false;

        try {
            $db->exec('BEGIN IMMEDIATE');
            $transactionOuverte = true;

            $erreurs = ValidationSejour::verifierDates(
                $donnees['arrivee'],
                $donnees['depart'],
                $dateJour
            );

            if ($erreurs !== []) {
                self::rollback($db);
                $transactionOuverte = false;
                return ['erreurs' => $erreurs];
            }

            $requeteBungalow = $db->prepare(
                'SELECT capacite, prix_base FROM bungalow WHERE id = :id'
            );
            $requeteBungalow->execute(['id' => $donnees['id_bungalow']]);
            $bungalow = $requeteBungalow->fetch();

            if ($bungalow === false) {
                $erreurs[] = 'Le bungalow sélectionné est introuvable.';
            } else {
                $erreurs = array_merge(
                    $erreurs,
                    ValidationSejour::verifierVoyageurs(
                        $donnees['adultes'],
                        $donnees['enfants'],
                        (int) $bungalow['capacite']
                    )
                );
            }
            $erreurs = array_merge(
                $erreurs,
                ValidationSejour::verifierDuree($donnees['arrivee'], $donnees['depart'])
            );

            if ($erreurs !== []) {
                self::rollback($db);
                $transactionOuverte = false;
                return ['erreurs' => $erreurs];
            }

            if (!Disponibilite::estDisponible(
                $db,
                $donnees['id_bungalow'],
                $donnees['arrivee'],
                $donnees['depart']
            )) {
                $erreurs[] = 'Le bungalow n’est pas disponible pour ces dates.';
            }

            $nuits = Dates::nuits($donnees['arrivee'], $donnees['depart']);
            $erreurs = array_merge($erreurs, ValidationSejour::verifierSejourMinimal($nuits));

            if ($erreurs !== []) {
                self::rollback($db);
                $transactionOuverte = false;
                return ['erreurs' => $erreurs];
            }

            $tarification = TarificationNuits::calculerTarification(
                $donnees['arrivee'],
                $donnees['depart'],
                (int) $bungalow['prix_base']
            );
            $devis = CalculDevis::calculerDevis($db, $donnees, $tarification, $dateJour);
            $id = self::enregistrerReservation($db, $donnees, $devis, $dateJour);

            $db->exec('COMMIT');
            $transactionOuverte = false;

            return ['erreurs' => [], 'id' => $id, 'devis' => $devis];
        } catch (Throwable $e) {
            if ($transactionOuverte) {
                self::rollback($db);
            }
            throw $e;
        }
    }

    public static function enregistrerReservation(
        PDO $db,
        array $donnees,
        array $devis,
        string $dateJour
    ): int {
        $sql = <<<'SQL'
            INSERT INTO reservation (
                id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                statut, net, taxe, verse, cree_le
            ) VALUES (
                :id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants,
                'CONFIRMEE', :net, :taxe, :verse, :cree_le
            )
            SQL;

        $requete = $db->prepare($sql);
        $requete->execute([
            'id_bungalow' => $donnees['id_bungalow'],
            'nom_client' => $donnees['nom_client'],
            'email' => Fidelite::normaliserEmail($donnees['email']),
            'arrivee' => $donnees['arrivee'],
            'depart' => $donnees['depart'],
            'adultes' => $donnees['adultes'],
            'enfants' => $donnees['enfants'],
            'net' => $devis['net'],
            'taxe' => $devis['taxe'],
            'verse' => $devis['acompte'],
            'cree_le' => $dateJour,
        ]);

        return (int) $db->lastInsertId();
    }

    private static function rollback(PDO $db): void
    {
        try {
            $db->exec('ROLLBACK');
        } catch (Throwable) {
        }
    }
}
