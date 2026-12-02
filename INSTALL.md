# Installation de démonstration

## Prérequis

- Docker avec Docker Compose v2.
- Les ports `8080` (application) et `3306` (MySQL dans le conteneur) disponibles.

## Démarrage

À la racine du dépôt, lancez l'unique commande :

```sh
docker compose -f compose.prod.yaml up -d --build
```

L'application est accessible sur <http://localhost:8080/admin>. Le conteneur applique les migrations et charge les données de démonstration uniquement si la table des adhérents est vide.

## Comptes de test

Tous les comptes utilisent le mot de passe `password` :

| Rôle | Identifiant |
|---|---|
| Administrateur | `admin@mediatheque.test` |
| Bibliothécaire | `bibliothecaire@mediatheque.test` |
| Adhérent | `adherent@mediatheque.test` |

Ces identifiants et mots de passe sont réservés à la démonstration ; ne les utilisez pas en production réelle.

## Arrêt et réinitialisation

Arrêtez les conteneurs en conservant la base :

```sh
docker compose -f compose.prod.yaml down
```

Pour repartir de zéro, supprimez aussi le volume de données, puis redémarrez :

```sh
docker compose -f compose.prod.yaml down -v
docker compose -f compose.prod.yaml up -d --build
```
