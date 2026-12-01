## ADDED Requirements

### Requirement: Rôles
Le système SHALL distinguer les rôles adhérent, bibliothécaire et administrateur, l'administrateur héritant des droits du bibliothécaire.

#### Scenario: Accès au back-office
- **WHEN** un adhérent ouvre une page d'administration
- **THEN** l'accès est refusé

#### Scenario: Accès bibliothécaire
- **WHEN** un bibliothécaire ouvre l'écran de prêt et de retour
- **THEN** l'accès est autorisé

### Requirement: Isolation des données
Le système SHALL empêcher un adhérent de consulter ou modifier les prêts, réservations et pénalités d'un autre adhérent.

#### Scenario: Accès à la ressource d'autrui
- **WHEN** un adhérent demande l'URL d'un prêt appartenant à un autre adhérent
- **THEN** l'accès est refusé
