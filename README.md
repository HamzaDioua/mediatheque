# Réseau de médiathèques

Application de gestion d'un réseau de médiathèques : catalogue, exemplaires, adhérents et circulation des prêts. Le projet utilise Symfony 7.4, PHP 8.2+, Doctrine ORM, MySQL 8 et EasyAdmin.

## État de l'implémentation

### Fonctionnalités présentes

- Modèle des œuvres, éditions, contributeurs, exemplaires, sites, adhérents et formules.
- Back-office EasyAdmin pour le catalogue et les données de circulation.
- Création de prêts, retours, prolongations et règles d'éligibilité.
- Au retour, choix du site de réception ; le site du prêt est sélectionné par défaut et l'exemplaire est déplacé vers le site choisi.
- Réservations en file d'attente, attribution au retour et mise de côté de 5 jours.
- Calcul et gestion des pénalités de retard, perte et dégradation.
- Connexion avec les rôles adhérent, bibliothécaire et administrateur. Les bibliothécaires et administrateurs accèdent au back-office ; les adhérents en sont exclus.
- Déploiement de démonstration Docker avec données de test.

### Limites connues et reste à faire

- Pas encore de catalogue public avec recherche ni d'espace personnel adhérent.
- Les transferts inter-sites sont modélisés et visibles dans le back-office, mais leur orchestration métier n'est pas implémentée.
- Le champ `needsReview` est présent, mais l'import Open Library n'est pas implémenté.
- La commande d'expiration des réservations existe ; elle doit être lancée manuellement, aucun planificateur n'est configuré.
- Pas encore de tableau de bord statistique.

## Installation

Suivre [`INSTALL.md`](INSTALL.md) pour lancer l'application et accéder aux comptes de démonstration. La connexion est disponible sur <http://localhost:8080/login> ; l'accès à `/admin` requiert un compte bibliothécaire ou administrateur.

## Vérifications

Avec le conteneur de développement démarré (`docker compose up -d`), lancez :

```sh
docker compose exec -T app php bin/console doctrine:schema:validate
docker compose exec -T app php bin/phpunit -c phpunit.dist.xml
docker compose exec -T app php bin/console lint:container
docker compose exec -T app php bin/console lint:twig templates
```
