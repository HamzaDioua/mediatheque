\# Journal des erreurs de l'IA



\- 2026-12-01 : l'IA a généré des relations bidirectionnelles sans `inversedBy`.

&#x20; Détecté par `doctrine:schema:validate`, corrigé avant le commit. Leçon : toujours valider avant de committer.

\- 2026-12-01 : cache Symfony bloqué par le partage de fichiers Windows/Docker.

&#x20; Corrigé avec `APP\_CACHE\_DIR=/tmp/symfony-cache`. Leçon : le cache d'une appli sous Docker ne doit pas être dans un volume partagé.

