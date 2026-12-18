<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Annulation;
use Bungalows\CalculDevis;
use Bungalows\Disponibilite;
use Bungalows\Dates;
use Bungalows\Reservation;
use Bungalows\TarificationNuits;
use Bungalows\ValidationSejour;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

Flight::route('POST /devis', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();
    $bungalow = $db->prepare('SELECT capacite, prix_base FROM bungalow WHERE id = :id');
    $bungalow->execute(['id' => $saisie['id_bungalow']]);
    $infosBungalow = $bungalow->fetch();

    $erreursDates = ValidationSejour::verifierDates($saisie['arrivee'], $saisie['depart'], $jour);
    $erreurs = $erreursDates;
    if ($erreursDates === []) {
        if ($infosBungalow !== false) {
            $erreurs = array_merge($erreurs, ValidationSejour::verifierVoyageurs(
                $saisie['adultes'],
                $saisie['enfants'],
                (int) $infosBungalow['capacite']
            ));
        } else {
            $erreurs[] = 'Le bungalow sélectionné est introuvable.';
        }

        $erreurs = array_merge($erreurs, ValidationSejour::verifierDuree($saisie['arrivee'], $saisie['depart']));

        // R2 et R7 ne s'appliquent qu'après validation complète des règles R1, R3 et R4.
        if ($erreurs === []) {
            if (!Disponibilite::estDisponible(
                $db,
                $saisie['id_bungalow'],
                $saisie['arrivee'],
                $saisie['depart']
            )) {
                $erreurs[] = 'Le bungalow n’est pas disponible pour ces dates.';
            }

            // Les deux contrôles sont effectués, afin de pouvoir cumuler leurs refus.
            $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
            $erreurs = array_merge($erreurs, ValidationSejour::verifierSejourMinimal($nuits));
        }
    }

    $resultat = ['erreurs' => $erreurs, 'lignes' => []];
    if ($erreurs === []) {
        $tarification = TarificationNuits::calculerTarification(
            $saisie['arrivee'],
            $saisie['depart'],
            (int) $infosBungalow['prix_base']
        );
        $devis = CalculDevis::calculerDevis($db, $saisie, $tarification, $jour);
        $remise = $devis['remise'];
        $texteRemise = $remise['type'] === 'aucune'
            ? 'aucune'
            : $remise['type'] . ' ' . $remise['pourcentage'] . ' % : '
                . number_format($remise['montant'], 0, ',', ' ') . ' Ar';

        $resultat = [
            'erreurs' => [],
            'lignes' => [
                ['Nombre de nuits', $devis['nuits'] . ' nuits'],
                ['Sous-total', $devis['sous_total']],
                ['Remise', $texteRemise],
                ['Net', $devis['net']],
                ['Taxe de séjour (payée sur place)', $devis['taxe']],
                ['Total', $devis['total']],
                ['Acompte', $devis['acompte']],
            ],
            'detail' => array_map(
                static fn (array $ligne): array => [$ligne['date'], $ligne['prix']],
                $devis['detail']
            ),
            'reservable' => true,
        ];
    }

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => $resultat,
    ]);
});

Flight::route('POST /reserver', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();

    try {
        $resultat = Reservation::reserver(Base::ouvrir(), $saisie, $jour);

        if ($resultat['erreurs'] !== []) {
            page([
                'saisie' => $saisie,
                'jour' => $jour,
                'resultat' => ['erreurs' => $resultat['erreurs'], 'lignes' => []],
            ]);
            return;
        }

        $devis = $resultat['devis'];
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'message' => [
                'type' => 'ok',
                'texte' => sprintf(
                    'Réservation n°%d confirmée. Net : %s Ar ; taxe à payer sur place : %s Ar ; acompte versé : %s Ar.',
                    $resultat['id'],
                    number_format($devis['net'], 0, ',', ' '),
                    number_format($devis['taxe'], 0, ',', ' '),
                    number_format($devis['acompte'], 0, ',', ' ')
                ),
            ],
        ]);
    } catch (\Throwable $e) {
        error_log('Échec de réservation : ' . $e->getMessage());
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'message' => [
                'type' => 'erreur',
                'texte' => 'La réservation n’a pas pu être enregistrée. Réessaie dans un instant.',
            ],
        ]);
    }
});

Flight::route('POST /annuler/@id', function (string $id): void {
    $jour = jourDuFormulaire();

    try {
        $annulation = Annulation::annuler(Base::ouvrir(), (int) $id, $jour);
        $message = [
            'type' => 'ok',
            'texte' => sprintf(
                'Réservation %d annulée : pénalité %s Ar (%d %%); remboursement %s Ar; reste dû %s Ar.',
                $annulation['id'],
                number_format($annulation['penalite'], 0, ',', ' '),
                $annulation['pourcentage'],
                number_format($annulation['remboursement'], 0, ',', ' '),
                number_format($annulation['reste_du'], 0, ',', ' ')
            ),
        ];
    } catch (\RuntimeException $e) {
        $message = ['type' => 'erreur', 'texte' => $e->getMessage()];
    }

    page(['jour' => $jour, 'message' => $message]);
});

Flight::start();
