# Journal de bord individuel

**Nom et prénom :** RANDRIANARIVELO Mahatsangy Aaron
**Numéro étudiant :** ETU3886
**Binôme avec :** ANDRIAMANANTSOA Rado Michaël  (ETU4310)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 18/12 11h44 | 1 | Contrôle de disponibilité (R2) : comptage SQL des réservations confirmées et des fermetures, avec bornes de séjour et ID facultatif à ignorer | `02c614a` | reservation deja confirmee = refus | aucune |
| 2 | 18/12 12h45 | 2 | Remise de longue durée (R8) selon le nombre de nuits | `1345473` | aucune | 0 %, 10 % ou 15 % selon la durée |
| 3 | 18/12 12h53 | 2 | Remise de fidélité (R9) : normalisation du courriel, comptage des séjours terminés et exclusion en haute saison | `484a1f6` | aucune | `Fidelite.php` est créé |
| 4 | 18/12 12h58 | 2 | Choix de la remise (R10) : garder le pourcentage le plus élevé et privilégier la durée en cas d'égalité | `cbd9626` | aucune | Les montants des deux remises sont arrondis avant le choix |
| 5 | 18/12 13h01 | 2 | Calcul de la taxe de séjour (R11) : 2 000 Ar par adulte sur les sept premières nuits maximum | `394bdd3` | aucune | Les enfants sont exonérés et la taxe reste hors remise |
| 6 | 18/12 13h04 | 2 | Calcul de l'acompte (R12) : 30 % du net arrondis au millier supérieur, ou net entier si l'arrivée est dans moins de 7 jours | `5634d09b` | Non exécuté | Acompte plafonné au net et calculé hors taxe |
| 7 | 18/12 14h04 | 2 | Intégration du devis complet (R7 à R12) dans `POST /devis` | `96a980d` | Calculs A-H, prix unitaires et séjours minimaux : OK | tout marche |
| 8 | 18/12 14h53 | 3 | Réservation sûre (R9, R15) : réutilisation du devis et transaction `BEGIN IMMEDIATE` avec insertion atomique | `f0976e0` | PDO simulé : commit après succès, rollback après conflit et exception |  |
| 9 | 18/12 15h09 | 3 | Preuve de concurrence (B9) : script avec deux connexions SQLite et scénarios avec/sans `BEGIN IMMEDIATE` | `2d64306` | Syntaxe vérifiée | Base temporaire utilisée pour ne pas modifier la base de l'application |
| 10 | 18/12 15h28 | 3 | Test annulation et reservation complete | `2d64306` | Jeux d'essais annulation et reservation dans tp-etudiant.md | |



## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `f58d122` | tout marche bien | |
| 2 | `80452e0`| aucune remarque | |
| 3 | `be67fe0` | rien a dire | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `33e1c9f` |
| 2 | `niveau-2` | `f5c63b7` |
| 3 | `niveau-3` | `08c5ae6` |
