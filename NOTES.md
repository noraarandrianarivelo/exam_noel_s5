# Notes du binôme

**Binôme :** RANDRIANARIVELO Mahatsangy Aaron (A) et ANDRIAMANANTSOA Rado Michaël (B)
**Groupe / classe :** P18B

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation des dates, voyageurs et durée (R1, R3, R4) | Disponibilité et chevauchements (R2) |
| 2 | Tarifs par saison et week-end, durée minimale (R5, R6, R7) | Remises, taxe et acompte (R8 à R12) |
| 3 | Annulation et pénalités (R13, R14) | Réservation sûre, fidélité réutilisée et preuve de concurrence (R9, R15, B9) |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

| Classe / fichier | Rôle |
|---|---|
| `Base.php` | Ouvre les connexions PDO SQLite du projet. |
| `Dates.php` | Valide les dates, calcule les écarts et énumère les nuits d'un séjour. |
| `ValidationSejour.php` | Contrôle les dates, la capacité, les adultes, la durée et le séjour minimal (R1, R3, R4, R7). |
| `Disponibilite.php` | Compte en SQL les réservations confirmées et fermetures qui chevauchent un séjour (R2). |
| `TarificationNuits.php` | Calcule la saison, le week-end et le prix de chaque nuit (R5, R6). |
| `Fidelite.php` | Normalise les courriels et détermine le taux de fidélité selon les séjours terminés (R9). |
| `CalculDevis.php` | Calcule les remises, la taxe, l'acompte et assemble le devis (R8 à R12). |
| `Annulation.php` | Calcule pénalité, remboursement et reste dû, puis annule logiquement une réservation (R13, R14). |
| `Reservation.php` | Revalide et recalcule le devis, puis insère dans une transaction `BEGIN IMMEDIATE` (R15). |
| `public/index.php` | Contient les routes Flight et transmet les résultats à la vue. |
| `concurrence.php` | Compare une double réservation sans verrou à une réservation protégée par SQLite. |

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R2 | Un séjour se termine le jour de l'arrivée suivante. | Pas de chevauchement : les périodes sont `[arrivée, départ)`. | Comparer 10→14 janvier et 14→16 janvier ; le décompte de conflits doit rester à zéro. |
| 2 | R2 | Une fermeture se termine le jour de l'arrivée. | La réouverture permet une arrivée ce jour-là. | Essayer Vanille du 8 au 10 mars 2027 ; disponibilité attendue. |
| 3 | R1 | La date saisie n'existe pas, par exemple le 30 février. | Afficher uniquement le refus relatif aux dates. | Envoyer une date invalide par requête HTTP, car un champ HTML `date` la bloque. |
| 4 | R3 | Deux adultes et cinq enfants pour Vanille (capacité 4). | Besoin de 5 places (`2 + ceil(5/2)`), donc refus. | Essai niveau 1 : Vanille, 2 adultes, 5 enfants. |
| 5 | R4 | Séjour de 31 nuits. | Refuser au-delà de 30 nuits. | Essai niveau 1 : arrivée le 10 février, départ le 13 mars 2027. |
| 6 | R7 | Séjour de trois nuits du 24 au 27 décembre. | Refuser : au moins une nuit est dans la période des fêtes, minimum 5 nuits. | Appeler le contrôle minimal avec les nuits du séjour. |
| 7 | R9 | Client fidèle avec au moins une nuit de haute saison. | Aucune remise fidélité, même si le client a cinq séjours terminés. | Essai E du niveau 2 avec `faly@exemple.mg`. |
| 8 | R10 | Remise de durée et de fidélité au même taux. | Retenir la remise de durée ; ne jamais cumuler. | Appeler `choisirRemise()` avec deux taux identiques et vérifier `type = longue durée`. |
| 9 | R11 | Séjour de 14 nuits avec deux adultes et des enfants. | Taxer seulement les sept premières nuits adultes : 28 000 Ar. | Essai F du niveau 2 ; comparer la taxe affichée. |
| 10 | R12 | Arrivée dans moins de sept jours. | Demander le net entier comme acompte, hors taxe. | Essai G du niveau 2 avec date du jour simulée au 26 février 2027. |
| 11 | R15 | Exception après le début de transaction. | Faire `ROLLBACK` et ne laisser aucune insertion partielle. | Provoquer une erreur pendant l'insertion, puis vérifier la base et l'état de la transaction. |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 28 jours ou plus | 0 % | 0 % |
| 14 à 27 jours | 0 % | 30 % |
| 7 à 13 jours | 30 % | 70 % |
| 4 à 6 jours | 70 % | 70 % |
| 2 à 3 jours | 70 % | 100 % |
| 0 à 1 jour ou arrivée déjà passée | 100 % | 100 % |

## Réponses aux questions

1. arrivée1 < départ2  ET  départ1 > arrivée2
2. Un départ le jour même d’une nouvelle arrivée ne crée pas de chevauchement car le premier client libère le bungalow le matin, puis le suivant peut s’y installer après le ménage. Par exemple, le client A part le 16 janvier et le client B arrive le 16 janvier.
3. **Question 3.** Dans C, la fidélité est applicable, mais la remise de durée est plus forte ; R10 interdit leur cumul, donc seule la remise de durée est retenue. Dans E, la fidélité n'est pas applicable du tout, car le séjour comporte une nuit de haute saison (R9).
4. **Question 4.** La taxe est plafonnée aux sept premières nuits : `2 adultes × 7 nuits × 2 000 Ar = 28 000 Ar`. Les enfants sont exonérés.
5. **Question 5.** Pour une arrivée le 14 juillet, 13 jours avant relève du palier normal de 7 à 13 jours, soit 30 %. Pour une arrivée le 15 juillet, la nuit d'arrivée est en haute saison : les seuils sont doublés et 13 jours relève du palier de 4 à 13 jours, soit 70 %. Seule la saison de la nuit d'arrivée compte.
6. **Question 6.** Un `DELETE` ferait perdre l'historique de la réservation (client, dates, statut) et les données financières de l'annulation (pénalité et remboursement). L'annulation logique conserve ces informations.
7. **Question 7.** Sans verrou, A et B peuvent chacune vérifier que la période est libre avant qu'aucune insertion ait lieu, puis toutes deux insérer une réservation. Avec `BEGIN IMMEDIATE`, A prend le verrou d'écriture avant le contrôle ; B attend ou reçoit `SQLITE_BUSY`. Après le `COMMIT` de A, une nouvelle vérification de B détecte la réservation et la refuse.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.

**Symptôme :** une première vérification de disponibilité pouvait accepter une période de fermeture.

**Cause :** la requête initiale ne comptait que les réservations et ignorait la table `fermeture`.

**Correction :** ajouter le décompte des fermetures chevauchantes dans la même requête paramétrée.

**Test :** essayer Vanille du 2 au 4 mars 2027 (refus), puis du 8 au 10 mars (accepté).

**Leçon :** tester les périodes de fermeture et les bornes incluses/exclues, pas seulement les réservations.
