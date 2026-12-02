# Journal des incidents et apprentissages liés à l'IA

Chaque entrée : ce qui s'est passé, comment je l'ai détecté, comment c'est corrigé, ce que j'en retiens.

## Erreurs de l'IA

- **2026-12-01 — Relations Doctrine sans `inversedBy`.** L'IA a généré des relations bidirectionnelles sans `inversedBy` (4 relations).
  Détecté par `doctrine:schema:validate`, corrigé avant le commit (la migration restait correcte).
  Leçon : toujours valider le schéma avant de committer.

- **2026-12-01 — Page `/admin` vide.** Le `DashboardController` appelait `parent::index()`, ce qui affichait une page d'accueil vide.
  Détecté en ouvrant `/admin` dans le navigateur. Corrigé par une redirection vers la liste des prêts.
  Leçon : après un changement d'interface, ouvrir la page, pas seulement lancer les tests.

- **2026-12-01 — Test de réservation sans `flush()`.** Dans `testReservationCeilingIsEnforced`, une édition était créée puis utilisée dans une requête sans avoir été enregistrée en base.
  Doctrine a levé « Class Edition does not have an identifier ». Détecté par `docker compose exec -T app php bin/phpunit -c phpunit.dist.xml` (1 échec sur 44) ; le service était correct, l'erreur était dans le test.
  Corrigé en ajoutant `flush()` avant les appels. Leçon : une entité sans identifiant ne peut pas servir de paramètre de requête.

## Constats de relecture (avant usage d'un agent)

- **2026-12-01 — `AGENTS.md` pas adapté à l'environnement.** Commandes `php bin/phpunit` sans Docker (PHP n'est pas installé sur la machine), chemin des specs `openspec/` au lieu de `openspec-pack/`, services cités qui n'existent pas (`ReturnService`, `RenewalService`, `PenaltyCalculator`), interface d'horloge différente de celle du code.
  Détecté à la relecture avant de lancer l'agent ; corrigé à la main.
  Leçon : relire les instructions données à un agent comme on relit du code.

## Corrections fonctionnelles vérifiées

- **2026-12-02 — Lien de déconnexion EasyAdmin incorrect.** La génération du lien avec `linkToRoute()` produisait une URL EasyAdmin erronée. Détecté en cliquant sur « Déconnexion » ; remplacé par un lien vers l'URL de la route et couvert par un test fonctionnel.

- **2026-12-02 — Jeton CSRF des actions de prêt.** Les boutons « Rendre » et « Prolonger » ne transmettaient pas le jeton comme attendu. Le jeton a été ajouté à l'URL générée et vérifié par le contrôleur ; le parcours POST a été testé.

- **2026-12-02 — Site de retour non sélectionnable.** Le service métier acceptait un site différent, mais l'interface imposait le site de prêt. Un formulaire permet désormais de choisir le site de retour, avec le site de prêt présélectionné ; un test fonctionnel vérifie la mise à jour de l'exemplaire.

## Préparation des traces

- **2026-12-02 — Chemin d'export Copilot inexistant.** Le premier chemin visait `traces-ia/sessions/`, dossier qui n'existait pas ; la commande a échoué avec `ENOENT`. L'export final se trouve dans `traces-ia/sessions.md`. Leçon : vérifier le chemin de destination et l'existence du fichier avant de préparer l'archive.

## Problèmes d'environnement (pas des erreurs de l'IA)

- **2026-12-01 — Cache Symfony bloqué par le partage de fichiers Windows/Docker.** Corrigé avec `APP_CACHE_DIR=/tmp/symfony-cache`.
  Leçon : le cache d'une appli sous Docker ne doit pas être dans un volume partagé.
