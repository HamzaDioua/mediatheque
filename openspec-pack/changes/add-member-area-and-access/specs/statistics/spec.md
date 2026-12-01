## ADDED Requirements

### Requirement: Statistiques de circulation
Le système SHALL fournir aux bibliothécaires le taux de rotation, la liste des documents les plus empruntés et la liste des documents jamais empruntés.

#### Scenario: Documents jamais empruntés
- **WHEN** une édition n'a aucun prêt dans l'historique
- **THEN** elle apparaît dans la liste des documents jamais empruntés

#### Scenario: Plus empruntés
- **WHEN** le bibliothécaire ouvre les statistiques
- **THEN** les éditions sont classées par nombre de prêts décroissant sur la période choisie
