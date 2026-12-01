## ADDED Requirements

### Requirement: Création d'une fiche à partir d'un ISBN
Le système SHALL créer une édition à partir d'un ISBN en récupérant le titre, les auteurs, l'éditeur et la couverture depuis Open Library.

#### Scenario: ISBN connu
- **WHEN** un bibliothécaire saisit un ISBN valide connu d'Open Library
- **THEN** une édition est créée avec les données récupérées

#### Scenario: ISBN inconnu
- **WHEN** Open Library ne connaît pas l'ISBN
- **THEN** aucune édition n'est créée et un message d'erreur clair est affiché

### Requirement: Le catalogue local fait foi
Le système SHALL ne renseigner que les champs vides d'une édition existante et SHALL ne jamais écraser une donnée du catalogue.

#### Scenario: Édition déjà présente
- **WHEN** l'ISBN correspond à une édition existante dont le titre est renseigné et l'éditeur vide
- **THEN** seul l'éditeur est complété et le titre reste inchangé

### Requirement: Données incomplètes
Le système SHALL marquer à vérifier toute édition créée avec des données incomplètes.

#### Scenario: Auteur manquant
- **WHEN** Open Library renvoie une fiche sans auteur
- **THEN** l'édition est créée avec l'indicateur « à vérifier »

### Requirement: Import par lot
Le système SHALL importer une liste d'ISBN en poursuivant malgré les erreurs et SHALL produire un rapport final.

#### Scenario: Lot avec une erreur
- **WHEN** un lot de 10 ISBN contient 1 ISBN invalide
- **THEN** 9 fiches sont traitées et le rapport indique 1 erreur

### Requirement: Robustesse réseau
Le système SHALL gérer les erreurs et délais d'attente d'Open Library sans interrompre l'application.

#### Scenario: Délai dépassé
- **WHEN** Open Library ne répond pas dans le délai imparti
- **THEN** l'import de cet ISBN est signalé en erreur et l'application reste utilisable
