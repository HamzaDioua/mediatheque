# Installation de démonstration

## Prérequis

- Docker avec Docker Compose v2.
- Le port `8080` disponible pour l'application.

## Démarrage

À la racine du dépôt, lancez l'unique commande :

```sh
docker compose -f compose.prod.yaml up -d --build
```

L'écran de connexion est accessible sur <http://localhost:8080/login> et le back-office sur <http://localhost:8080/admin>. Le conteneur applique les migrations et charge les données de démonstration uniquement si la table des adhérents est vide. Ouvrir `/admin` redirige vers la connexion si vous n'êtes pas authentifié.

MySQL reste accessible uniquement depuis le réseau Docker ; le port `3306` n'est pas publié sur l'hôte. Lors d'un retour, le bibliothécaire peut choisir le site de réception ; le site de prêt est présélectionné.

## Comptes de test

Tous les comptes utilisent le mot de passe `password` :

| Rôle | Identifiant |
|---|---|
| Administrateur | `admin@mediatheque.test` |
| Bibliothécaire | `bibliothecaire@mediatheque.test` |
| Adhérent | `adherent@mediatheque.test` |

Ces identifiants et mots de passe sont réservés à la démonstration ; ne les utilisez pas en production réelle.

Les comptes bibliothécaire et administrateur peuvent accéder au back-office `/admin`. Le compte adhérent peut se connecter, mais n'a pas accès au back-office.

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
