# Journal de bord individuel

**Nom et prénom :** ANDRIAMANANTSOA Rado Mickael
**Numéro étudiant :** ETU4310
**Binôme avec :** RANDRIANARIVELO Mahatsangy Aaron (ETU3886)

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
| 1 | 18/12/2026 11h38 | 1 | Mise en place des validations R1, R3 et R4 dans `ValidationSejour.php` et raccordement à `POST /devis` | À compléter après commit | Date inexistante, arrivée passée, arrivée le jour même, départ identique, capacités 2/1, 2/4 et 2/5, absence d'adulte, séjour de 31 nuits | Cas vérifiés avec un script PHP. L'intégration de la disponibilité R2 reste à faire. |
| 2 | 18/12/2026 11h51 | 2 | Calcul des coefficients de saison et week-end, du prix par nuit et vérification de la durée minimale (R5 à R7) | À compléter après commit | Bornes saisonnières, passage décembre-janvier, nuits de vendredi/samedi, arrondi, nuits de fête, haute saison et basse saison | Contrat proposé selon l'architecture : `calculerTarification($arrivee, $depart, $prixBase)` renvoie le détail des nuits et le sous-total, avec les indicateurs utiles à R7. Validation avec B à confirmer. |
| 3 | 18/12/2026 14h14 | 3 | Calcul de la pénalité et des remboursements (R13, R14), puis annulation logique via `POST /annuler/@id` | À compléter après commit | Paliers normaux et haute saison, exemples du sujet à 456 000 Ar et 1 458 000 Ar, remboursement et reste dû | Calculs vérifiés en PHP. La persistance SQLite reste à vérifier : aucun pilote PDO n'est disponible dans l'environnement. |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 |02c614a | tout marche normalement mais peut mieux expliquer | |
| 2 |96a980d |tres bon raisonnement et efficacité | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
        
