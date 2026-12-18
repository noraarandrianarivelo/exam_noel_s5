# Répartition des tâches --- TP Flight PHP : Bungalows de Nosy Be

## 1. Objectif et règle de répartition

Le travail est réalisé en binôme sur un dépôt Git public commun.

La répartition ci-dessous suit la consigne du sujet : chaque niveau est
partagé en deux parties indépendantes, puis chaque personne relit le
code de l'autre avant le niveau suivant.

  -----------------------------------------------------------------------
  Niveau                  Personne A              Personne B
  ----------------------- ----------------------- -----------------------
  Niveau 1 ---            Validation de la        Disponibilité (R2)
  Disponibilité et        demande (R1, R3, R4)    
  validation                                      

  Niveau 2 ---            Saisons, week-end,      Remises, taxe, acompte
  Tarification            séjour minimal (R5 à    (R8 à R12)
                          R7)                     

  Niveau 3 --- Annulation Annulation (R13, R14)   Réservation sûre (R9,
  et réservation sûre                             R15)
  -----------------------------------------------------------------------

> **Attention :** R9 (remise de fidélité) est mentionnée pour B au
> niveau 2 et dans la partie réservation sûre du niveau 3. B doit donc
> veiller à réutiliser le calcul de fidélité lors de la réservation.

------------------------------------------------------------------------

# 2. Tâches de la personne A

La personne A prend en charge la validation des demandes, le calcul du
prix des nuits et l'annulation.

## Niveau 1 --- Validation de la demande

### A1 --- R1 : validation des dates

Créer une logique qui vérifie que :

-   les dates sont de vraies dates ;
-   le format est `AAAA-MM-JJ` ;
-   la date d'arrivée n'est pas dans le passé (arriver le jour même est
    permis) ;
-   la date de départ est strictement après la date d'arrivée.

Cas à tester : date inexistante, arrivée passée, arrivée le jour même et
départ identique à l'arrivée.

### A2 --- R3 : contrôle de capacité

Vérifier que la capacité nécessaire ne dépasse pas celle du bungalow.

Formule :

``` text
adultes + ceil(enfants / 2)
```

Exemples :

-   2 adultes et 1 enfant nécessitent 3 places ;
-   2 adultes et 4 enfants nécessitent 4 places ;
-   2 adultes et 5 enfants nécessitent 5 places.

### A3 --- R4 : contrôle du nombre d'adultes et de la durée

Vérifier que :

-   la demande comporte au moins un adulte ;
-   le séjour ne dépasse pas 30 nuits.

**Résultat attendu :** les validations R1, R3 et R4 sont disponibles
pour la route `POST /devis`, avec les refus clairement formulés.

## Niveau 2 --- Calcul du prix des nuits

### A4 --- R5 : calcul de la saison

Déterminer le coefficient applicable à chaque nuit :

  Saison    Période                            Coefficient
  --------- -------------------------------- -------------
  Haute     Du 15 juillet au 15 septembre            150 %
  Haute     Du 15 décembre au 5 janvier              150 %
  Moyenne   Du 1er mai au 14 juillet                 120 %
  Moyenne   Du 16 septembre au 30 novembre           120 %
  Basse     Le reste de l'année                      100 %

Les bornes sont incluses. Faire attention aux périodes qui traversent
deux années.

### A5 --- R6 : majoration du week-end

Les nuits du vendredi et du samedi sont majorées de 20 %.

Formule :

``` text
prix_nuit = prix_base * coefficient_saison * coefficient_weekend / 10000
```

Le résultat est arrondi à l'ariary le plus proche, avec 0,5 arrondi vers
le haut. Les calculs d'argent doivent utiliser des entiers, pas des
nombres flottants.

### A6 --- R7 : durée minimale du séjour

Déterminer la durée minimale :

-   5 nuits si au moins une nuit tombe entre le 24 décembre et le 1er
    janvier inclus ;
-   sinon 3 nuits si au moins une nuit est en haute saison ;
-   sinon 1 nuit.

**Résultat attendu :** une méthode qui fournit le prix de chaque nuit et
les informations nécessaires au calcul du séjour minimal.

**Coordination obligatoire avec B :** convenir ensemble du nom, des
paramètres et du résultat de la méthode qui fournit les prix des nuits
avant de commencer le niveau 2. B dépend de ces prix pour calculer le
devis.

## Niveau 3 --- Annulation

### A7 --- R13 : calcul de la pénalité

Calculer la pénalité en fonction du nombre de jours entre la date
d'annulation et la date d'arrivée :

  Jours avant l'arrivée                Pénalité
  ---------------------------------- ----------
  14 jours ou plus                          0 %
  7 à 13 jours                             30 %
  2 à 6 jours                              70 %
  0 ou 1 jour, ou arrivée dépassée        100 %

La pénalité est calculée sur le **net** et arrondie à l'ariary le plus
proche (0,5 vers le haut).

Calculer ensuite :

``` text
remboursement = max(0, verse - penalite)
reste_du = max(0, penalite - verse)
```

### A8 --- R14 : seuils doublés en haute saison

Si la nuit d'arrivée est en haute saison, doubler les seuils :

  Jours avant l'arrivée                Pénalité en haute saison
  ---------------------------------- --------------------------
  28 jours ou plus                                          0 %
  14 à 27 jours                                            30 %
  4 à 13 jours                                             70 %
  0 à 3 jours, ou arrivée dépassée                        100 %

Seule la nuit d'arrivée détermine si le séjour relève de la haute saison
pour cette règle.

### A9 --- gestion de l'annulation

Développer la logique utilisée par `POST /annuler/@id` :

-   refuser une réservation inconnue ;
-   refuser une réservation déjà annulée ;
-   refuser une annulation à la date du départ ou après ;
-   calculer la pénalité, le remboursement et le reste dû ;
-   enregistrer la date d'annulation et les montants ;
-   effectuer une suppression logique : conserver la ligne et passer son
    statut à `ANNULEE`.

**Résultat attendu :** une annulation conforme aux règles R13 et R14 et
aux jeux d'essai du sujet.

------------------------------------------------------------------------

# 3. Tâches de la personne B

La personne B prend en charge la disponibilité, les remises, les
montants complémentaires et la réservation sécurisée.

## Niveau 1 --- Disponibilité

### B1 --- R2 : vérification des chevauchements

Créer une méthode qui vérifie si le bungalow est disponible en tenant
compte :

-   des réservations au statut `CONFIRMEE` ;
-   des périodes de fermeture ;
-   des séjours qui ont au moins une nuit en commun.

**Contrainte technique :** la disponibilité doit être vérifiée avec une
seule requête SQL comptant les conflits, en utilisant des paramètres
liés. Ne pas parcourir toutes les réservations avec une boucle PHP.

La méthode doit pouvoir ignorer une réservation précise, ce qui pourra
servir lors d'une modification de séjour.

Cas à tester :

-   un départ le jour de la nouvelle arrivée : pas de chevauchement ;
-   au moins une nuit commune : chevauchement ;
-   une arrivée le jour de la réouverture : disponible ;
-   une période qui chevauche une fermeture : indisponible.

**Résultat attendu :** une méthode de disponibilité utilisable par la
route `POST /devis`.

## Niveau 2 --- Remises et calcul des montants

### B2 --- R8 : remise de longue durée

Appliquer la remise suivante sur le sous-total des nuits :

  Durée du séjour      Remise
  ------------------ --------
  Moins de 7 nuits        0 %
  De 7 à 13 nuits        10 %
  14 nuits ou plus       15 %

### B3 --- R9 : remise de fidélité

Calculer le nombre de séjours terminés du client à partir de son
courriel et de la date du jour :

-   au moins 2 séjours terminés : 5 % ;
-   au moins 5 séjours terminés : 8 %.

La remise de fidélité ne s'applique pas si au moins une nuit du séjour
est en haute saison.

Pour identifier le client, ignorer les majuscules et les espaces autour
du courriel. Un séjour terminé est une réservation `CONFIRMEE` dont la
date de départ est égale ou antérieure à la date du jour.

### B4 --- R10 : choix de la remise

Les remises de durée et de fidélité ne se cumulent pas :

-   retenir la remise la plus élevée ;
-   en cas d'égalité, retenir la remise de longue durée.

La remise en ariary est calculée sur le sous-total et arrondie à
l'ariary le plus proche (0,5 vers le haut).

### B5 --- R11 : taxe de séjour

Calculer la taxe à raison de 2 000 Ar par adulte et par nuit, sur les 7
premières nuits seulement.

-   Les enfants sont exonérés.
-   La taxe n'est jamais remisée.
-   La taxe est payée sur place.

### B6 --- R12 : acompte

Calculer l'acompte à partir du net (total des nuits après remise, hors
taxe) :

-   normalement, 30 % du net ;
-   arrondir au millier d'ariary supérieur ;
-   ne pas dépasser le net ;
-   si l'arrivée est dans moins de 7 jours par rapport à la date du
    jour, demander le net entier.

**Résultat attendu :** le devis complet affiche le nombre de nuits, le
sous-total, la remise retenue, le net, la taxe, le total, l'acompte et
le détail nuit par nuit.

## Niveau 3 --- Réservation sûre

### B7 --- R9 : réutilisation du calcul de fidélité

La route de réservation doit réutiliser le calcul de fidélité du niveau
2 afin que le devis et la réservation appliquent les mêmes règles.

### B8 --- R15 : protection contre les doubles réservations

Développer `POST /reserver`.

La route doit :

1.  reprendre les données du formulaire ;
2.  refaire les validations du niveau 1 ;
3.  refaire le calcul du devis du niveau 2 ;
4.  vérifier la disponibilité ;
5.  enregistrer la réservation ;
6.  enregistrer le net, la taxe et l'acompte ;
7.  enregistrer l'acompte comme somme versée.

**Contrainte essentielle :** la vérification de disponibilité et
l'insertion doivent se dérouler dans la même transaction SQLite,
démarrée avec `BEGIN IMMEDIATE`.

-   En cas de réussite : `COMMIT`.
-   En cas d'erreur : `ROLLBACK`.
-   La transaction doit être terminée dans tous les cas, y compris
    lorsqu'une exception survient.

### B9 --- preuve de concurrence

Créer le fichier `concurrence.php`.

Le script doit ouvrir deux connexions SQLite sur le même fichier et
montrer :

-   qu'une vérification suivie d'une insertion sans verrou peut laisser
    passer une double réservation ;
-   que la méthode protégée par `BEGIN IMMEDIATE` empêche la seconde
    réservation tant que la première transaction est en cours.

**Résultat attendu :** une réservation sécurisée et une démonstration du
comportement en concurrence.

------------------------------------------------------------------------

# 4. Tâches communes aux deux personnes

## 4.1 --- Mise en place de Git et du dépôt public

Le dépôt public a déjà été créé par une personne du binôme.

### Personne A --- propriétaire du dépôt

-   Vérifier que le dépôt est public et vide, sans fichier
    d'initialisation.
-   Ajouter B comme collaborateur avec droit d'écriture.
-   Dans le dossier du projet, initialiser Git.
-   Ajouter les fichiers et effectuer le premier commit
    `Projet de départ`.
-   Associer le dépôt distant et pousser la branche `main`.

Commandes, si Git n'est pas encore initialisé dans le dossier du projet
:

``` bash
git init
git add .
git commit -m "Projet de départ"
git branch -M main
git remote add origin <adresse-du-depot>
git push -u origin main
```

Avant `git add .`, vérifier qu'aucun mot de passe, aucune clé ou donnée
personnelle réelle ne sera publié.

### Personne B --- collaborateur

-   Accepter l'invitation au dépôt.
-   Cloner le dépôt :

``` bash
git clone <adresse-du-depot>
```

-   Entrer dans le dossier cloné.
-   Configurer sa propre identité Git :

``` bash
git config user.name "NomGitHub"
git config user.email "adresse@example.com"
```

A configure également son identité Git avec ses propres informations.
Chaque membre doit pousser en s'authentifiant avec son propre compte.

### Travail quotidien à deux

Avant de commencer à travailler, récupérer les dernières modifications :

``` bash
git pull --rebase origin main
```

Après chaque tâche et chaque commit :

``` bash
git add .
git commit -m "Description courte de la tâche"
git push
```

Si des modifications distantes ont été poussées entre-temps, les
récupérer avant de pousser ses propres changements.

À la fin, ouvrir l'adresse du dépôt dans une fenêtre de navigation
privée, sans être connecté, et vérifier que les fichiers sont visibles.

## 4.2 --- Relecture croisée

À la fin de chaque niveau :

-   A relit le code de B.
-   B relit le code de A.
-   Chacun vérifie les règles, les cas d'essai et la cohérence avec le
    reste du projet.
-   Corriger les problèmes avant de passer au niveau suivant.

Chaque membre doit être capable d'expliquer et de modifier le code
livré, y compris les parties réalisées par l'autre.

## 4.3 --- Fichier `NOTES.md`

Compléter ensemble `NOTES.md`. Il doit contenir :

-   la répartition des tâches ;
-   l'architecture adoptée ;
-   au moins 5 cas limites, chacun avec l'exigence, le cas, la décision
    et la méthode de vérification ;
-   la table de décision de l'annulation ;
-   les réponses aux questions 1 à 7 du sujet ;
-   un bogue instructif rencontré pendant le développement.

## 4.4 --- Tests fonctionnels

  Fonctionnalité                   Responsable principal
  -------------------------------- -----------------------
  Validation des dates (R1)        A
  Capacité (R3)                    A
  Durée et nombre d'adultes (R4)   A
  Disponibilité (R2)               B
  Saison (R5)                      A
  Majoration week-end (R6)         A
  Séjour minimal (R7)              A
  Remise de durée (R8)             B
  Remise de fidélité (R9)          B
  Choix de la remise (R10)         B
  Taxe (R11)                       B
  Acompte (R12)                    B
  Annulation (R13, R14)            A
  Réservation sécurisée (R15)      B
  Preuve de concurrence            B

Les responsables principaux réalisent les tests de leurs tâches. Les
deux membres participent à la vérification de l'intégration.

------------------------------------------------------------------------

# 5. Journaux individuels

Chaque personne doit tenir son propre journal de bord et son propre
journal d'utilisation de l'IA.

Les numéros d'étudiant ci-dessous sont ceux du binôme ; vérifier qu'ils
correspondent bien à chacun avant de créer les fichiers.

## Personne A --- ETU003886

Créer :

``` text
journal/journal-ETU003886.md
journal/journal-ia-ETU003886.md
```

## Personne B --- ETU003966

Créer :

``` text
journal/journal-ETU003966.md
journal/journal-ia-ETU003966.md
```

## 5.1 --- Journal de bord

Chaque membre note lui-même :

-   la date et l'heure ;
-   le niveau ;
-   la tâche réalisée ;
-   les 7 premiers caractères du hash du commit ;
-   le jeu d'essai vérifié.

Pour consulter les commits :

``` bash
git log --oneline
```

Le hash inscrit doit correspondre à un commit de l'auteur, visible dans
l'historique du dépôt.

## 5.2 --- Journal d'usage de l'IA

Chaque membre déclare individuellement ses usages significatifs de l'IA
:

-   outil utilisé ;
-   demande faite ;
-   réponse gardée, modifiée ou rejetée ;
-   modifications apportées ;
-   vérification effectuée ;
-   hash du commit concerné.

Même si les deux membres utilisent le même assistant, les journaux
doivent décrire leurs usages respectifs.

Les journaux individuels sont placés dans `journal/` et poussés sur le
dépôt public avec le code.

------------------------------------------------------------------------

# 6. Commits et étiquettes Git

Le sujet demande au moins un commit par tâche, avec un message court en
français.

Exemples de messages pour A :

``` bash
git commit -m "Ajout de la validation des dates"
git commit -m "Ajout du contrôle de capacité"
git commit -m "Ajout du contrôle de durée"
git commit -m "Calcul des tarifs saisonniers"
git commit -m "Ajout de la majoration du week-end"
git commit -m "Contrôle du séjour minimal"
git commit -m "Gestion des pénalités d'annulation"
```

Exemples de messages pour B :

``` bash
git commit -m "Ajout du contrôle de disponibilité"
git commit -m "Calcul des remises de durée"
git commit -m "Calcul de la remise de fidélité"
git commit -m "Ajout de la taxe de séjour"
git commit -m "Calcul de l'acompte"
git commit -m "Sécurisation des réservations"
git commit -m "Ajout du test de concurrence"
```

À la fin de chaque niveau, créer et pousser l'étiquette correspondante :

``` bash
git tag niveau-1
git push --tags
```

Puis faire de même pour `niveau-2` et `niveau-3`.

Les étiquettes étant communes au dépôt, se coordonner : ne créer
l'étiquette d'un niveau qu'après la fin et la relecture croisée de ce
niveau.

------------------------------------------------------------------------

# 7. Architecture de fichiers proposée

L'organisation suivante est une proposition pratique, et non une
obligation imposée par le sujet :

``` text
src/
├── Base.php
├── Dates.php
├── Validation.php
├── Disponibilite.php
├── Tarification.php
├── Fidelite.php
├── Annulation.php
└── Reservation.php
```

  Fichier proposé       Responsable principal
  --------------------- -----------------------
  `Validation.php`      A
  `Disponibilite.php`   B
  `Tarification.php`    A
  `Fidelite.php`        B
  `Annulation.php`      A
  `Reservation.php`     B

Avant le niveau 2, A et B doivent convenir de l'interface de la méthode
de tarification : nom, paramètres et structure des données retournées.
Cela évite que B dépende d'une méthode dont le fonctionnement n'a pas
été défini ensemble.

------------------------------------------------------------------------

# 8. Planning de travail recommandé

  -----------------------------------------------------------------------
  Ordre                   Personne A              Personne B
  ----------------------- ----------------------- -----------------------
  Préparation             Vérifier le dépôt,      Accepter l'invitation
                          ajouter B et effectuer  et cloner
                          le premier push         

  Niveau 1                R1, R3, R4              R2

  Intégration 1           Relire et tester le     Relire et tester le
                          code de B               code de A

  Niveau 2                R5, R6, R7              R8, R9, R10, R11, R12

  Intégration 2           Relire et tester le     Relire et tester le
                          code de B               code de A

  Niveau 3                R13, R14                R9, R15 et
                                                  `concurrence.php`

  Intégration 3           Relire et tester le     Relire et tester le
                          code de B               code de A

  Finalisation            Compléter son journal,  Compléter son journal,
                          participer aux tests et participer aux tests et
                          aux captures            aux captures
  -----------------------------------------------------------------------

**Dépendance importante :** au niveau 2, B a besoin des prix des nuits
calculés par A. Il faut donc définir l'interface de la méthode ensemble
avant de développer les deux parties en parallèle.

------------------------------------------------------------------------

# 9. Liste de contrôle de la livraison finale

Le dépôt public doit contenir :

-   [ ] Le code complet du projet.
-   [ ] Les routes `POST /devis`, `POST /reserver` et
    `POST /annuler/@id`.
-   [ ] Les classes de gestion dans `src/`.
-   [ ] Le fichier `concurrence.php`.
-   [ ] Le fichier `NOTES.md` complété.
-   [ ] Le journal de bord de A : `journal/journal-ETU003886.md`.
-   [ ] Le journal de bord de B : `journal/journal-ETU003966.md`.
-   [ ] Le journal IA de A : `journal/journal-ia-ETU003886.md`.
-   [ ] Le journal IA de B : `journal/journal-ia-ETU003966.md`.
-   [ ] Les commits de chaque tâche poussés sur le dépôt.
-   [ ] Les étiquettes `niveau-1`, `niveau-2` et `niveau-3` poussées.
-   [ ] Une capture d'écran d'un devis.
-   [ ] Une capture d'écran d'un refus.
-   [ ] Une capture d'écran d'une réservation.
-   [ ] Une capture d'écran d'une annulation.
-   [ ] La vérification de l'accès public en navigation privée.

L'adresse du dépôt public du binôme est l'élément à remettre à
l'enseignant. Seuls les commits poussés avant la clôture annoncée en
séance seront pris en compte.

------------------------------------------------------------------------

# 10. Résumé rapide

  Personne A                  Personne B
  --------------------------- --------------------------
  Validation des dates (R1)   Disponibilité (R2)
  Capacité (R3)               Remise de durée (R8)
  Durée et adultes (R4)       Fidélité (R9)
  Saisons (R5)                Choix de la remise (R10)
  Week-end (R6)               Taxe (R11)
  Séjour minimal (R7)         Acompte (R12)
  Annulation (R13, R14)       Réservation sûre (R15)
                              Preuve de concurrence

**En commun :** dépôt Git, relectures croisées, intégration, tests,
`NOTES.md`, journaux individuels et livraison.

L'objectif est que chacun réalise sa partie, mais que les deux membres
comprennent et sachent expliquer l'ensemble du projet.
