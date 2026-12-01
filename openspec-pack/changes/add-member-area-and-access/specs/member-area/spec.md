## ADDED Requirements

### Requirement: Espace adhérent
Le système SHALL présenter à l'adhérent connecté ses prêts en cours avec échéances, ses réservations avec leur position dans la file, son historique et ses pénalités.

#### Scenario: Position dans la file
- **WHEN** un adhérent a une réservation WAITING en deuxième position
- **THEN** son espace affiche la position 2

#### Scenario: Prolongation depuis l'espace
- **WHEN** l'adhérent demande la prolongation d'un prêt éligible
- **THEN** la nouvelle échéance est affichée
