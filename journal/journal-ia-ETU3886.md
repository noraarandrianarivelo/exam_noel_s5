# Journal d'usage de l'IA individuel

**Nom et prénom :** RANDRIANARIVELO Mahatsangy Aaron
**Numéro étudiant :** ETU3886
**Binôme avec :** ANDRIAMANANTSOA Rado Michaël  (ETU4310)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 11h10 | ChatGPT | Créer des listes de tâches pour organiser l'ensemble du projet. | Gardées comme base de planification | Listes adaptées aux tâches et à la répartition du binôme | Comparaison avec le sujet et les deux documents de répartition | Aucun commit direct |
| 2 | 12h20 | Codex | Au niveau 1, relire et corriger du code ; pas d'aide IA pour concevoir les règles métier. | Suggestions de correction gardées après revue | Code relu et ajusté manuellement | Comparaison avec R1 à R4 et les cas du sujet | `f58d122`, `02c614a` |
| 3 | 13h45 | Codex | Expliquer le niveau 2 et générer les méthodes de remise, taxe, acompte et devis. | Code gardé comme point de départ, puis revu | Revue du code, vérification des résultats attendus et corrections faites à la main | Cas A à H, prix unitaires et séjours minimaux comparés au sujet | `1345473`, `484a1f6`, `cbd9626`, `394bdd3`, `5634d09`, `96a980d` |
| 4 | 15h30 | Codex | Expliquer et aider à écrire la réservation sûre et la preuve de concurrence du niveau 3. | Aide au code gardée puis relue | Code vérifié et adapté au projet | Syntaxe PHP et simulations de commit/rollback  | `f0976e0`, `2d64306` |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré : une réponse a signalé que l'import de `ValidationSejour` manquait ; la relecture d'`index.php` a montré qu'il était déjà présent.
2. Une chose comprise grâce à elle : deux séjours ne se chevauchent pas quand l'un se termine le jour où l'autre commence, car le jour du départ n'est pas une nuit réservée.
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle : R15 — `BEGIN IMMEDIATE` prend le verrou d'écriture avant de vérifier la disponibilité et d'insérer la réservation.

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
