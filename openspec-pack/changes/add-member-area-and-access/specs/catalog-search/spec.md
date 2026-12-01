## ADDED Requirements

### Requirement: Catalogue public
Le système SHALL afficher le catalogue sans authentification, avec une recherche par titre, auteur, ISBN et support, et la disponibilité par site.

#### Scenario: Recherche par auteur
- **WHEN** un visiteur recherche le nom d'un auteur
- **THEN** les éditions de cet auteur sont listées avec leur disponibilité dans chaque site

#### Scenario: Aucun résultat
- **WHEN** la recherche ne correspond à aucun document
- **THEN** un message « aucun résultat » est affiché
