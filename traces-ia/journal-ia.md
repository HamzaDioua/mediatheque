# Journal des erreurs de l'IA

Chaque entrée : ce qui s'est passé, comment je l'ai détecté, comment c'est corrigé, ce que j'en retiens.

## Erreurs de l'IA

- **2026-12-01 — Relations Doctrine sans `inversedBy`.** L'IA a généré des relations bidirectionnelles sans `inversedBy` (4 relations).
  Détecté par `doctrine:schema:validate`, corrigé avant le commit (la migration restait correcte).
  Leçon : toujours valider le schéma avant de committer.

- **2026-12-01 — Page `/admin` vide.** Le `DashboardController` appelait `parent::index()`, ce qui affichait une page d'accueil vide.
  Détecté en ouvrant `/admin` dans le navigateur. Corrigé par une redirection vers la liste des prêts.
  Leçon : après un changement d'interface, ouvrir la page, pas seulement lancer les tests.

- **2026-12-01 — Test de réservation sans `flush()`.** Dans `testReservationCeilingIsEnforced`, une édition était créée puis utilisée dans une requête sans avoir été enregistrée en base.
  Doctrine a levé « Class Edition does not have an identifier ». Détecté par `phpunit` (1 échec sur 44) ; le service était correct, l'erreur était dans le test.
  Corrigé en ajoutant `flush()` avant les appels. Leçon : une entité sans identifiant ne peut pas servir de paramètre de requête.

## Constats de relecture (avant usage d'un agent)

- **2026-12-01 — `AGENTS.md` pas adapté à l'environnement.** Commandes `php bin/phpunit` sans Docker (PHP n'est pas installé sur la machine), chemin des specs `openspec/` au lieu de `openspec-pack/`, services cités qui n'existent pas (`ReturnService`, `RenewalService`, `PenaltyCalculator`), interface d'horloge différente de celle du code.
  Détecté à la relecture avant de lancer l'agent ; corrigé à la main.
  Leçon : relire les instructions données à un agent comme on relit du code.

## Problèmes d'environnement (pas des erreurs de l'IA)

- **2026-12-01 — Cache Symfony bloqué par le partage de fichiers Windows/Docker.** Corrigé avec `APP_CACHE_DIR=/tmp/symfony-cache`.
  Leçon : le cache d'une appli sous Docker ne doit pas être dans un volume partagé.
