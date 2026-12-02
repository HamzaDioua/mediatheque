# AGENTS.md — Réseau de médiathèques (PFE Challenge EMC, sujet 4)

Ce fichier est chargé automatiquement par Copilot CLI. Il est la source de vérité : ne pas le répéter dans les prompts.

## Projet
- Symfony 7.4, PHP 8.2+, MySQL 8, Doctrine ORM + migrations. Front : Twig (+ Turbo/Stimulus si utile).
- Énoncé : `docs/enonce/sujet-4-mediatheque.md` et `docs/enonce/00-demarche.md`.
- Modèle : `docs/MODELE.md`. Décisions et hypothèses : `docs/DECISIONS.md`. Lire ces deux fichiers avant de coder.
- Le kit OpenSpec est dans `openspec-pack/changes/`. Après `openspec init`, les changes actifs sont copiés dans `openspec/changes/` et les specs archivées vont dans `openspec/specs/`. La spec d'un change fait foi pour les règles : un scénario = un test.
- Si un point est ambigu : trancher, l'écrire (daté) dans `docs/DECISIONS.md`, continuer. Ne pas bloquer.

## Conventions de code
- Identifiants (classes, propriétés, tables) en anglais ; interface utilisateur et documentation en français.
- Contrôleurs fins. Les règles métier vivent dans `src/Service/` ; suivre les services existants (`LoanService`, `LendingPolicy`, `ReservationService`, `ReservationQueue`, `PenaltyService`) et ne pas créer un service prévu par une ancienne spec sans vérifier le code. Aucune règle dans les contrôleurs, templates ou entités Doctrine.
- Statuts = enums PHP backed (`src/Enum/`). Montants = entiers en centimes. Dates = `DateTimeImmutable`.
- Jamais `new \DateTime()` / `now()` en dur en production : injecter `Psr\Clock\ClockInterface` (testable avec `Symfony\Component\Clock\MockClock`).
- Toute opération qui modifie plusieurs entités = une transaction Doctrine. Prêt / retour / attribution de réservation : verrou pessimiste (`LockMode::PESSIMISTIC_WRITE`) sur l'exemplaire.
- Erreurs métier = exceptions dédiées (`src/Exception/`), jamais de `return false` silencieux.
- Sécurité : `access_control` + `#[IsGranted]` ; CSRF activé sur les formulaires ; jamais de secret dans le dépôt (`.env.local` est ignoré).

## Tests et vérifications (définition de « terminé »)
Une tâche n'est terminée que si ces commandes passent dans le conteneur de développement (`compose.yaml`), et la sortie doit être citée dans le résumé final :
1. `docker compose exec -T app php bin/console doctrine:schema:validate`
2. `docker compose exec -T app php bin/phpunit -c phpunit.dist.xml`
3. `docker compose exec -T app php bin/console lint:container` et `docker compose exec -T app php bin/console lint:twig templates`
Chaque règle métier a au moins un test (cas nominal + cas refusé). Ne pas affaiblir un test pour le faire passer.

## Git
- Commits petits et ciblés, message en français : `type: sujet` (feat, fix, test, docs, chore, refactor).
- Code produit avec l'IA : préfixer `[ia]` (ex. `[ia] feat: service de prêt`).
- Ne jamais `rebase`, `squash`, `commit --amend` après push, ni `push --force`. Ne pas committer sans que je le demande.

## Économie de quota (important)
- Le plan est limité en crédits : lire seulement les fichiers nécessaires à la tâche, ne jamais parcourir tout le dépôt.
- Ne pas relire des fichiers déjà lus ; ne pas réécrire un fichier entier pour une petite modification.
- Pas de refactor, de dépendance ou de fonctionnalité non demandés.
- Ne pas lancer toute la suite de tests après chaque micro-modification : une fois en fin de tâche, plus les tests ciblés en cours de route.
- Réponse finale : 10 lignes maximum (fichiers touchés, commandes de vérification et résultat, points à valider).

## Sécurité des actions
Demander confirmation avant : suppression de fichiers/dossiers, `doctrine:database:drop`, toute commande réseau hors Composer, toute modification de `.env`.
