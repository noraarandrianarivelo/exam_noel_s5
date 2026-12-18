# Architecture et répartition des classes
## TP Flight PHP — Bungalows de Nosy Be

## 1. Objectif

Ce document définit les classes, les méthodes et les responsabilités de chaque membre du binôme afin de limiter les conflits Git et les doublons de code.

La répartition suit le sujet :

| Niveau | Personne A | Personne B |
|---|---|---|
| Niveau 1 — Validation et disponibilité | Validation : R1, R3, R4 | Disponibilité : R2 |
| Niveau 2 — Tarification | Saisons, week-end, séjour minimal : R5 à R7 | Remises, taxe, acompte : R8 à R12 |
| Niveau 3 — Annulation et réservation sûre | Annulation : R13, R14 | Réservation sûre : R9, R15 |

Les noms de classes et de méthodes ci-dessous sont une proposition d'organisation. Le sujet autorise le binôme à choisir ses classes dans `src/`.

---

## 2. Architecture proposée

Les fichiers `Base.php` et `Dates.php` existent déjà dans le projet. Ne les recréez pas.

```text
src/
├── Base.php                    # Existant : connexion SQLite
├── Dates.php                   # Existant : outils de dates
│
├── ValidationSejour.php        # Personne A
├── TarificationNuits.php       # Personne A
├── Annulation.php              # Personne A
│
├── Disponibilite.php           # Personne B
├── Fidelite.php                # Personne B
├── CalculDevis.php             # Personne B
└── Reservation.php             # Personne B

concurrence.php                 # Personne B
```

Toutes les classes doivent utiliser l'espace de noms `Bungalows`, conformément au sujet, et être chargées par l'autoload Composer déjà configuré.

---

# 3. Personne A — Classes et méthodes

## 3.1 `ValidationSejour.php`

**Responsabilité :** exigences R1, R3 et R4, ainsi que R7.

| Méthode proposée | Paramètres | Responsabilité |
|---|---|---|
| `verifierDates()` | `$arrivee, $depart, $dateJour` | R1 : vérifier le format et la validité des dates, l'arrivée non passée et le départ après l'arrivée. |
| `verifierVoyageurs()` | `$adultes, $enfants, $capacite` | R3 et R4 : vérifier la capacité et la présence d'au moins un adulte. |
| `verifierDuree()` | `$arrivee, $depart` | R4 : refuser un séjour de plus de 30 nuits. |
| `verifierSejourMinimal()` | `$nuits` | R7 : imposer 1, 3 ou 5 nuits selon les nuits du séjour. |

**Convention de retour :** les méthodes de validation retournent une liste de messages d'erreur. Une liste vide signifie qu'aucun refus n'a été détecté.

Exemple :

```php
[
    "Il faut au moins un adulte.",
    "La capacité du bungalow est dépassée."
]
```

Respecter la procédure du sujet : si une date est invalide, seul le refus relatif aux dates est affiché. Les refus concernant les adultes, la durée et la capacité peuvent être cumulés. Le séjour minimal n'est vérifié que si la demande est valide.

## 3.2 `TarificationNuits.php`

**Responsabilité :** exigences R5 et R6.

| Méthode proposée | Paramètres | Responsabilité |
|---|---|---|
| `coefficientSaison()` | `$date` | R5 : retourner 100, 120 ou 150. |
| `estHauteSaison()` | `$date` | Indiquer si la nuit est en haute saison. |
| `coefficientWeekend()` | `$date` | R6 : retourner 120 pour vendredi/samedi, sinon 100. |
| `calculerPrixNuit()` | `$prixBase, $date` | Calculer le prix d'une nuit avec les coefficients saison et week-end. |
| `calculerTarification()` | `$arrivee, $depart, $prixBase` | Calculer le détail de toutes les nuits et le sous-total. |

**Convention de retour proposée pour `calculerTarification()` :**

```php
[
    'nuits' => 3,
    'detail' => [
        ['date' => '2027-02-04', 'prix' => 180000],
        ['date' => '2027-02-05', 'prix' => 216000],
        ['date' => '2027-02-06', 'prix' => 216000]
    ],
    'sous_total' => 612000
]
```

B doit réutiliser cette classe pour le calcul du devis. B ne doit pas réimplémenter les coefficients saisonniers, week-end ou le prix des nuits.

## 3.3 `Annulation.php`

**Responsabilité :** exigences R13 et R14.

| Méthode proposée | Paramètres | Responsabilité |
|---|---|---|
| `calculerJoursAvant()` | `$dateAnnulation, $arrivee` | Calculer le nombre de jours entre l'annulation et l'arrivée. |
| `calculerPourcentagePenalite()` | `$joursAvant, $hauteSaison` | Déterminer le pourcentage de pénalité selon les seuils normaux ou doublés. |
| `calculerPenalite()` | `$net, $pourcentage` | Calculer la pénalité en ariary. |
| `calculerRemboursement()` | `$verse, $penalite` | Calculer `max(0, versé - pénalité)`. |
| `calculerResteDu()` | `$penalite, $verse` | Calculer `max(0, pénalité - versé)`. |
| `annuler()` | `$db, $idReservation, $dateAnnulation` | Vérifier la demande et effectuer l'annulation logique en base. |

La méthode `annuler()` doit refuser :
- une réservation inconnue ;
- une réservation déjà annulée ;
- une annulation à la date du départ ou après.

L'annulation est logique : conserver la ligne, passer le statut à `ANNULEE` et enregistrer la pénalité, le remboursement et la date d'annulation. Ne pas faire de `DELETE`.

Pour savoir si la nuit d'arrivée est en haute saison, A peut réutiliser `TarificationNuits::estHauteSaison()`.

---

# 4. Personne B — Classes et méthodes

## 4.1 `Disponibilite.php`

**Responsabilité :** exigence R2.

| Méthode proposée | Paramètres | Responsabilité |
|---|---|---|
| `estDisponible()` | `$db, $idBungalow, $arrivee, $depart, $ignorerId = null` | Retourner si le bungalow est disponible. |
| `compterConflits()` | `$db, $idBungalow, $arrivee, $depart, $ignorerId = null` | Compter les réservations et fermetures qui chevauchent le séjour. |

Contraintes :
- utiliser une requête SQL avec paramètres liés ;
- ne pas parcourir toutes les réservations avec une boucle PHP ;
- ne compter que les réservations `CONFIRMEE` ;
- considérer les périodes de fermeture comme indisponibles ;
- respecter les bornes : un départ le jour d'une nouvelle arrivée ne constitue pas un chevauchement ;
- permettre d'ignorer un identifiant de réservation précis.

`estDisponible()` retourne un booléen (`true` ou `false`).

## 4.2 `Fidelite.php`

**Responsabilité :** remise de fidélité R9.

| Méthode proposée | Paramètres | Responsabilité |
|---|---|---|
| `normaliserEmail()` | `$email` | Ignorer les majuscules et les espaces autour du courriel. |
| `compterSejoursTermines()` | `$db, $email, $dateJour` | Compter les séjours terminés du client. |
| `calculerPourcentage()` | `$nombreSejours, $hauteSaison` | Retourner le pourcentage de remise applicable. |

Règles :
- au moins 2 séjours terminés : 5 % ;
- au moins 5 séjours terminés : 8 % ;
- aucune remise de fidélité si au moins une nuit du séjour est en haute saison ;
- seuls les séjours `CONFIRMEE` dont le départ est à la date du jour ou avant sont terminés ;
- comparer les courriels sans tenir compte des majuscules et des espaces autour.

## 4.3 `CalculDevis.php`

**Responsabilité :** exigences R8 à R12. Cette classe utilise `TarificationNuits.php` de A et `Fidelite.php` de B.

| Méthode proposée | Paramètres | Responsabilité |
|---|---|---|
| `calculerRemiseDuree()` | `$nuits, $sousTotal` | R8 : calculer la remise de 10 % ou 15 %. |
| `calculerRemiseFidelite()` | `$db, $email, $dateJour, $hauteSaison, $sousTotal` | R9 : calculer la remise de fidélité applicable. |
| `choisirRemise()` | `$remiseDuree, $remiseFidelite` | R10 : choisir la remise la plus forte ; en cas d'égalité, retenir la remise de durée. |
| `calculerTaxe()` | `$adultes, $nuits` | R11 : calculer la taxe de séjour. |
| `calculerAcompte()` | `$net, $arrivee, $dateJour` | R12 : calculer l'acompte. |
| `calculerDevis()` | `$db, $donnees, $tarification, $dateJour` | Coordonner les calculs et retourner le devis complet. |

**Convention de retour proposée pour `calculerDevis()` :**

```php
[
    'nuits' => 7,
    'sous_total' => 1332000,
    'remise' => [
        'type' => 'longue durée',
        'pourcentage' => 10,
        'montant' => 133200
    ],
    'net' => 1198800,
    'taxe' => 28000,
    'total' => 1226800,
    'acompte' => 360000
]
```

Rappels :
- les remises ne se cumulent pas ;
- la taxe est de 2 000 Ar par adulte et par nuit, sur les 7 premières nuits seulement ;
- la taxe n'est pas remisée ;
- l'acompte est de 30 % du net, arrondi au millier supérieur, sans dépasser le net ;
- si l'arrivée est dans moins de 7 jours, l'acompte exigé est le net entier.

## 4.4 `Reservation.php`

**Responsabilité :** réservation sûre R15 et réutilisation de R9 pour le devis.

| Méthode proposée | Paramètres | Responsabilité |
|---|---|---|
| `reserver()` | `$db, $donnees, $dateJour` | Coordonner les contrôles, le devis et l'enregistrement dans une transaction. |
| `enregistrerReservation()` | `$db, $donnees, $devis` | Insérer la réservation dans SQLite. |

`reserver()` doit suivre cet ordre :

1. Démarrer une transaction avec `BEGIN IMMEDIATE`.
2. Vérifier les informations de la demande en réutilisant les classes de A.
3. Vérifier la disponibilité avec `Disponibilite.php`.
4. Vérifier le séjour minimal.
5. Recalculer le devis avec `CalculDevis.php`.
6. Enregistrer la réservation, le net, la taxe et l'acompte considéré comme versé.
7. Faire `COMMIT` en cas de réussite.
8. Faire `ROLLBACK` en cas de refus ou d'exception.

La transaction doit être fermée dans tous les cas. Ne pas recopier dans `Reservation.php` les règles déjà implémentées dans les autres classes.

B crée également le fichier `concurrence.php`, qui doit démontrer :
- le risque de double réservation sans verrou ;
- la protection apportée par `BEGIN IMMEDIATE` avec deux connexions SQLite.

---

# 5. Interfaces communes entre A et B

Ces interfaces doivent être validées ensemble avant le développement parallèle.

| Classe / méthode | Responsable | Utilisée par |
|---|---|---|
| `ValidationSejour.php` | A | B, réservation et devis |
| `TarificationNuits.php` | A | B, calcul du devis |
| `Annulation.php` | A | Route `/annuler/@id` |
| `Disponibilite.php` | B | Devis et réservation |
| `Fidelite.php` | B | `CalculDevis.php` |
| `CalculDevis.php` | B | Route `/devis` et `Reservation.php` |
| `Reservation.php` | B | Route `/reserver` |

## 5.1 Conventions de paramètres

- Toute méthode qui dépend de la date simulée reçoit `$dateJour` en paramètre.
- Ne pas utiliser `date('Y-m-d')` au milieu des règles métier.
- Les méthodes qui interrogent SQLite reçoivent une connexion PDO en paramètre, par exemple `$db`.
- Les montants sont des entiers en ariary : ne pas utiliser de `float`.
- Les dates sont au format `AAAA-MM-JJ`.
- Le jour du départ n'est pas une nuit.

## 5.2 Contrat indispensable entre A et B

Avant que B développe `CalculDevis.php`, A doit confirmer les signatures définitives de ces méthodes :

```php
TarificationNuits::calculerTarification(...)
TarificationNuits::estHauteSaison(...)
```

B doit utiliser exactement ces méthodes, sans inventer d'autres noms ni refaire les calculs.

A et B doivent aussi confirmer ensemble :
- la structure exacte du tableau retourné par `calculerTarification()` ;
- les noms des champs de `$donnees` ;
- la manière de transmettre les erreurs de validation ;
- la façon dont les classes sont instanciées et la connexion PDO obtenue.

---

# 6. Répartition des fichiers pour éviter les conflits Git

| Fichier | Responsable des modifications |
|---|---|
| `src/ValidationSejour.php` | A |
| `src/TarificationNuits.php` | A |
| `src/Annulation.php` | A |
| `src/Disponibilite.php` | B |
| `src/Fidelite.php` | B |
| `src/CalculDevis.php` | B |
| `src/Reservation.php` | B |
| `concurrence.php` | B |
| `public/index.php` | Intégration commune : une seule personne le modifie à la fois |
| `app/views/accueil.php` | Intégration commune : une seule personne le modifie à la fois |
| `NOTES.md` | Les deux, avec des sections réparties |
| `journal/journal-ETU<numéro>.md` | Chaque personne modifie son propre journal |
| `journal/journal-ia-ETU<numéro>.md` | Chaque personne modifie son propre journal IA |

**Important :** ne modifiez pas simultanément `public/index.php` ou `app/views/accueil.php`. Ce sont des fichiers partagés qui risquent de provoquer des conflits de fusion.

---

# 7. Ordre de développement recommandé

| Étape | Personne A | Personne B |
|---|---|---|
| Niveau 1 | Créer et tester `ValidationSejour.php` | Créer et tester `Disponibilite.php` |
| Intégration 1 | Relire et tester la disponibilité | Relire et tester les validations |
| Niveau 2 — première partie | Créer `TarificationNuits.php` | Créer `Fidelite.php` |
| Niveau 2 — deuxième partie | Confirmer les interfaces de tarification | Créer `CalculDevis.php` en réutilisant les méthodes de A |
| Intégration 2 | Tester les prix des nuits | Tester les remises, la taxe et l'acompte |
| Niveau 3 | Créer `Annulation.php` | Créer `Reservation.php` et `concurrence.php` |
| Intégration 3 | Tester les annulations | Tester les réservations et la concurrence |
| Finalisation | Relecture, tests, journal et captures | Relecture, tests, journal et captures |

Chaque personne doit faire au moins un commit par tâche, avec un message court en français, puis pousser ses commits.

---

# 8. Règles à ne pas oublier

1. Ne pas créer deux classes qui réalisent le même calcul.
2. Ne pas modifier le fichier de l'autre sans coordination.
3. Ne pas mettre les règles métier directement dans les routes Flight.
4. Ne pas dupliquer le calcul des prix des nuits dans la classe de devis.
5. Ne pas dupliquer les validations dans la classe de réservation : les réutiliser.
6. Toujours transmettre la date du jour simulée aux méthodes concernées.
7. Fermer la transaction de réservation par `COMMIT` ou `ROLLBACK`, y compris en cas d'exception.
8. Faire une relecture croisée avant de passer au niveau suivant.

## Résumé

| Personne A | Personne B |
|---|---|
| `ValidationSejour.php` | `Disponibilite.php` |
| `TarificationNuits.php` | `Fidelite.php` |
| `Annulation.php` | `CalculDevis.php` |
| | `Reservation.php` |
| | `concurrence.php` |

**Principe :** chacun développe ses propres classes ; vous vous mettez d'accord sur les interfaces ; l'intégration des routes et de la vue se fait ensemble, mais une seule personne modifie chaque fichier partagé à la fois.
