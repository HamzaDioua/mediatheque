# Plan adapté à vos créneaux

> Plan initial de travail ; il ne décrit pas l'état livré. Voir `README.md` pour les fonctionnalités présentes et celles qui restent à faire.

Créneaux : **A** = nuit du 30/11 (2 h) · **B** = mardi 1/12 (2 h) · **C** = soirée du mercredi 2/12 (envoi avant 22h00 ; visez 21h00).
Total : environ 6 h. On ne fera pas les 5 niveaux à fond : on sécurise d'abord les points les plus rentables.

## Objectif réaliste
| Bloc | Cible | Pourquoi |
|---|---|---|
| Historique Git | Commits réguliers sur les 3 jours | 15 pts, c'est du temps déjà gagné |
| Niveau 1 | Complet (modèle, migration, fixtures, back-office) | 15 pts |
| Niveau 2 | Cœur complet avec tests : prêt, retour, prolongation, pénalités, réservations | 15 pts + 10 pts de tests |
| Niveau 5 | Docker + INSTALL.md | 8 pts |
| Docs + note | MODELE, DECISIONS, README, note d'une page | 20 pts |
| Niveau 3 | Minimum : connexion, 3 rôles, catalogue public | 10 pts, partiel |
| Niveau 4 | Seulement s'il reste du temps (import par ISBN à l'unité) | 7 pts |

## Créneau A — ce soir (2 h) : fondations
| Min | Tâche | Sans IA ? |
|---|---|---|
| 0–25 | Phase 0 : vérifier php/composer/git/docker, squelette Symfony, MySQL en Docker, premier commit, push | oui |
| 25–35 | Copier le kit, `openspec init`, copier les changes, `openspec validate --all --strict`, commit | oui |
| 35–75 | Entités, enums, migration (prompt 1a ou code fourni par Claude), `schema:validate`, relire la migration, commit | non |
| 75–105 | Fixtures de démonstration (1b), `fixtures:load`, commit | non |
| 105–120 | Relire `MODELE.md` et `DECISIONS.md`, les adapter à votre sauce, commit + push | oui |
**Fin du créneau A** : base MySQL peuplée, 4 à 6 commits poussés.

## Créneau B — demain (2 h) : règles métier
| Min | Tâche |
|---|---|
| 0–20 | Back-office EasyAdmin (1c), commit |
| 20–65 | `add-lending-rules` : tests des scénarios puis `LoanService` et `LendingPolicy`, commit |
| 65–90 | `add-penalties` : calcul, perte, dégradation, tests, commit |
| 90–120 | `add-reservation-queue` : file, attribution au retour, expiration, tests, commit |
**Fin du créneau B** : tests verts pour prêt, retour, prolongation, pénalités, réservations. Les transferts se limitent à ce que la réservation exige (exemplaire dans l'autre site) ; le détail de `add-site-transfers` passe en « reste à faire » dans le README.

## Créneau C — mercredi soir (jusqu'à l'envoi)
| Durée | Tâche |
|---|---|
| 40 min | Docker complet + `INSTALL.md`, **test sur dossier neuf** |
| 30 min | Connexion + 3 rôles + catalogue public (niveau 3 minimal) |
| 20 min | `README.md` (niveaux atteints, reste à faire) et `DECISIONS.md` final |
| 20 min | Note conceptuelle d'une page (PDF) |
| 15 min | ZIP des traces IA nettoyé + `LISEZMOI.md` |
| 15 min | Envoi du mail, **avant 21h00 pour garder 1 h de marge** |
Si le créneau C est plus court que 2 h : sautez le niveau 3 minimal ; si Docker échoue, décrivez l'installation manuelle dans `INSTALL.md` et dites-le honnêtement dans le README.

## Règles pour ne pas perdre de temps
1. Un problème qui résiste plus de 15 min : notez-le dans le README (« reste à faire ») et passez à la suite.
2. Commit et push à la fin de chaque ligne du tableau.
3. Ne démarrez jamais un nouveau bloc sans avoir commité le précédent.
4. Pas de refactor, pas de « petites améliorations » avant l'envoi.
