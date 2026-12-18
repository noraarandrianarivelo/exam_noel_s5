<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\CalculDevis;
use Bungalows\Disponibilite;
use Bungalows\Reservation;
use Bungalows\TarificationNuits;

if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    fwrite(STDERR, "Ce script nécessite l'extension PDO SQLite.\n");
    exit(1);
}

/** Ouvre une connexion séparée sur le même fichier SQLite. */
function ouvrirConnexion(string $chemin): PDO
{
    $db = new PDO('sqlite:' . $chemin);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    // L'essai protégé doit afficher immédiatement le refus de verrouillage.
    $db->exec('PRAGMA busy_timeout = 0');
    return $db;
}

/** Insertion volontairement non protégée, pour démontrer la course. */
function insererSansVerrou(PDO $db, array $donnees): void
{
    $sql = <<<'SQL'
        INSERT INTO reservation (
            id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
            statut, net, taxe, verse, cree_le
        ) VALUES (
            :bungalow, :nom, :email, :arrivee, :depart, 2, 0,
            'CONFIRMEE', 100000, 4000, 30000, '2031-01-01'
        )
        SQL;
    $stmt = $db->prepare($sql);
    $stmt->execute([
        'bungalow' => $donnees['id_bungalow'],
        'nom' => $donnees['nom_client'],
        'email' => $donnees['email'],
        'arrivee' => $donnees['arrivee'],
        'depart' => $donnees['depart'],
    ]);
}

/** Compte les réservations confirmées qui chevauchent exactement la période donnée. */
function compterReservations(PDO $db, int $idBungalow, string $arrivee, string $depart): int
{
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM reservation
         WHERE id_bungalow = :bungalow AND statut = 'CONFIRMEE'
           AND arrivee < :depart AND depart > :arrivee"
    );
    $stmt->execute([
        'bungalow' => $idBungalow,
        'depart' => $depart,
        'arrivee' => $arrivee,
    ]);
    return (int) $stmt->fetchColumn();
}

$chemin = tempnam(sys_get_temp_dir(), 'bungalows-concurrence-');
if ($chemin === false) {
    throw new RuntimeException('Impossible de créer la base temporaire.');
}

$dbA = null;
$dbB = null;
$verrouAActif = false;
$exitCode = 0;

try {
    $dbA = ouvrirConnexion($chemin);
    $dbA->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $dbA->exec(file_get_contents(__DIR__ . '/seed.sql'));
    $dbB = ouvrirConnexion($chemin);

    $idBungalow = 2; // Vanille
    $arriveeLibre = '2031-02-01';
    $departLibre = '2031-02-03';
    $demandeA = [
        'id_bungalow' => $idBungalow,
        'nom_client' => 'Client A',
        'email' => 'client-a@example.test',
        'arrivee' => $arriveeLibre,
        'depart' => $departLibre,
        'adultes' => 2,
        'enfants' => 0,
    ];
    $demandeB = $demandeA;
    $demandeB['nom_client'] = 'Client B';
    $demandeB['email'] = 'client-b@example.test';

    echo "1) Sans verrou\n";
    $libreA = Disponibilite::estDisponible($dbA, $idBungalow, $arriveeLibre, $departLibre);
    $libreB = Disponibilite::estDisponible($dbB, $idBungalow, $arriveeLibre, $departLibre);
    if (!$libreA || !$libreB) {
        throw new RuntimeException('La période choisie pour la démonstration sans verrou devrait être libre.');
    }
    echo "   Connexion A vérifie : libre.\n";
    echo "   Connexion B vérifie avant toute insertion : libre.\n";

    insererSansVerrou($dbA, $demandeA);
    insererSansVerrou($dbB, $demandeB);
    $doubles = compterReservations($dbA, $idBungalow, $arriveeLibre, $departLibre);
    if ($doubles !== 2) {
        throw new RuntimeException('La démonstration sans verrou n’a pas produit les deux réservations attendues.');
    }
    echo "   Résultat : {$doubles} réservations confirmées sur la même période.\n\n";

    echo "2) Avec BEGIN IMMEDIATE et Reservation::reserver()\n";
    $arriveeProtegee = '2031-03-01';
    $departProtege = '2031-03-03';
    $demandeA['arrivee'] = $arriveeProtegee;
    $demandeA['depart'] = $departProtege;
    $demandeB['arrivee'] = $arriveeProtegee;
    $demandeB['depart'] = $departProtege;

    // A prend le verrou d'écriture. B tente ensuite la méthode de réservation protégée.
    $dbA->exec('BEGIN IMMEDIATE');
    $verrouAActif = true;
    try {
        Reservation::reserver($dbB, $demandeB, '2031-01-01');
        throw new RuntimeException('La seconde connexion aurait dû être bloquée par le verrou.');
    } catch (PDOException $e) {
        if (!str_contains(strtolower($e->getMessage()), 'locked')) {
            throw $e;
        }
        echo "   Connexion B est refusée pendant que A détient le verrou.\n";
    }

    if (!Disponibilite::estDisponible($dbA, $idBungalow, $arriveeProtegee, $departProtege)) {
        $dbA->exec('ROLLBACK');
        $verrouAActif = false;
        throw new RuntimeException('La période protégée n’est plus libre pour A.');
    }
    $tarification = TarificationNuits::calculerTarification(
        $arriveeProtegee,
        $departProtege,
        180000
    );
    $devis = CalculDevis::calculerDevis($dbA, $demandeA, $tarification, '2031-01-01');
    Reservation::enregistrerReservation($dbA, $demandeA, $devis, '2031-01-01');
    $dbA->exec('COMMIT');
    $verrouAActif = false;

    // Après le commit de A, B peut prendre le verrou, mais le contrôle R2 le refuse.
    $resultatB = Reservation::reserver($dbB, $demandeB, '2031-01-01');
    if ($resultatB['erreurs'] === []) {
        throw new RuntimeException('La seconde réservation aurait dû être refusée après le commit de A.');
    }
    $protegees = compterReservations($dbA, $idBungalow, $arriveeProtegee, $departProtege);
    if ($protegees !== 1) {
        throw new RuntimeException('La réservation protégée a produit un nombre inattendu de lignes.');
    }

    echo "   Après le commit de A, B est refusée par le contrôle de disponibilité.\n";
    echo "   Résultat : {$protegees} seule réservation confirmée sur cette période.\n";
} catch (Throwable $e) {
    $exitCode = 1;
    if ($verrouAActif && $dbA instanceof PDO) {
        try {
            $dbA->exec('ROLLBACK');
        } catch (Throwable) {
            // La démonstration reste en échec ; poursuivre le nettoyage du fichier temporaire.
        }
    }
    fwrite(STDERR, 'Échec de la démonstration : ' . $e->getMessage() . "\n");
} finally {
    $dbA = null;
    $dbB = null;
    foreach ([$chemin, $chemin . '-journal', $chemin . '-wal', $chemin . '-shm'] as $fichier) {
        if (is_file($fichier)) {
            unlink($fichier);
        }
    }
}

exit($exitCode);
