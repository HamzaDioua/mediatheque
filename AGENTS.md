# AGENTS.md — Réseau de médiathèques (PFE Challenge EMC, sujet 4)

Ce fichier est chargé automatiquement par Copilot CLI. Il est la source de vérité : ne pas le répéter dans les prompts.

## Projet
- Symfony 7.4, PHP 8.2+, MySQL 8, Doctrine ORM + migrations. Front : Twig (+ Turbo/Stimulus si utile).
- Énoncé : `docs/enonce/sujet-4-mediatheque.md` et `docs/enonce/00-demarche.md`.
- Modèle : `docs/MODELE.md`. Décisions et hypothèses : `docs/DECISIONS.md`. Lire ces deux fichiers avant de coder.
- Spécifications OpenSpec : `openspec/changes/<nom>/` (en cours) et `openspec/specs/` (archivées). La spec d'un change fait foi pour les règles : un scénario = un test.
- Si un point est ambigu : trancher, l'écrire (daté) dans `docs/DECISIONS.md`, continuer. Ne pas bloquer.

## Conventions de code
- Identifiants (classes, propriétés, tables) en anglais ; interface utilisateur et documentation en français.
- Contrôleurs fins. Toute règle métier vit dans `src/Service/` (une classe par cas d'usage : LoanService, ReturnService, RenewalService, ReservationService, PenaltyCalculator, TransferService). Aucune règle dans les contrôleurs, templates ou entités Doctrine.
- Statuts = enums PHP backed (`src/Enum/`). Montants = entiers en centimes. Dates = `DateTimeImmutable`.
- Jamais `new \DateTime()` / `now()` en dur : injecter `Symfony\Component\Clock\ClockInterface` (testable avec `MockClock`).
- Toute opération qui modifie plusieurs entités = une transaction Doctrine. Prêt / retour / attribution de réservation : verrou pessimiste (`LockMode::PESSIMISTIC_WRITE`) sur l'exemplaire.
- Erreurs métier = exceptions dédiées (`src/Exception/`), jamais de `return false` silencieux.
- Sécurité : `access_control` + `#[IsGranted]` ; CSRF activé sur les formulaires ; jamais de secret dans le dépôt (`.env.local` est ignoré).

## Tests et vérifications (définition de « terminé »)
Une tâche n'est terminée que si ces commandes passent, et la sortie doit être citée dans le résumé final :
1. `php bin/console doctrine:schema:validate`
2. `php bin/phpunit`
3. `php bin/console lint:container` et `php bin/console lint:twig templates`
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
