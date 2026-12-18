# Journal d'usage de l'IA individuel

**Nom et prénom :** ANDRIAMANANTSOA Rado Mickael
**Numéro étudiant :** ETU4310
**Binôme avec :** RANDRIANARIVELO Mahatsangy Aaron (ETU3886)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 11h27 | copilot | Auster les changements que j'ai fais dans les validations R1, R3, R4 dans `ValidationSejour.php` et les raccorder à `POST /devis` | Gardée, avec la règle de n'afficher que l'erreur de date quand R1 échoue | Ajout des validations de dates, voyageurs et durée, puis raccordement de la route | Syntaxe PHP et cas date inexistante, passée, même jour, départ identique, capacité, absence d'adulte et 31 nuits | `f58d122` |
| 2 | 11h55 | copilot | Calculer les saisons, les prix des nuits et le séjour minimal R5 à R7 | Gardée, en suivant les signatures proposées dans l'architecture | Ajout des coefficients saison/week-end, prix en entiers arrondis, détail par nuit et vérification des nuits de haute saison et de fêtes | Syntaxe PHP, bornes saisonnières, passage décembre-janvier, vendredi/samedi, arrondi et seuils de durée minimale | `80452e0` |
| 3 | 14h30 | copilot | Calculer les pénalités R13/R14 et implémenter l'annulation logique avec `POST /annuler/@id` | Gardée | Ajout des seuils normaux et doublés en haute saison, des calculs remboursement/reste dû et de la mise à jour conditionnelle du statut | Syntaxe PHP et exemples numériques du sujet vérifiés; écriture SQLite non vérifiée, le pilote PDO est absent de l'environnement | `be67fe0` |

## Bilan personnel (trois à cinq lignes)

1. Dans une première version, l'interpolation du message de capacité était mal formée. Je l'ai repérée en relisant le code et elle a été remplacée par une concaténation avant la vérification de syntaxe.
2. J'ai travaillé les calculs d'argent sans flottants, avec un arrondi entier au plus proche et 0,5 vers le haut.
3. R14 : seule la nuit d'arrivée détermine la saison de l'annulation; les seuils sont doublés si elle est en haute saison.

## Déclaration

- [X] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [X] Je peux expliquer l'ensemble du code livré.
