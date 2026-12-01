## ADDED Requirements

### Requirement: Pénalité de retard
Le système SHALL calculer, au retour, une pénalité égale au nombre de jours de retard multiplié par le tarif journalier de la formule, plafonnée au prix de remplacement de l'édition.

#### Scenario: Retour le jour de l'échéance
- **WHEN** un document est rendu exactement à la date d'échéance
- **THEN** aucune pénalité n'est créée

#### Scenario: Retour avec retard
- **WHEN** un document est rendu 3 jours après l'échéance par un adhérent de formule Standard (0,20 € par jour)
- **THEN** une pénalité DUE de 0,60 € est créée avec le motif LATE

#### Scenario: Plafonnement
- **WHEN** le montant calculé dépasse le prix de remplacement de l'édition
- **THEN** la pénalité est égale au prix de remplacement

### Requirement: Exemplaire perdu
Le système SHALL, lorsqu'un exemplaire est déclaré perdu, passer son statut à LOST, clôturer le prêt en cours et créer une pénalité égale au prix de remplacement.

#### Scenario: Déclaration de perte
- **WHEN** un bibliothécaire déclare perdu un exemplaire en prêt
- **THEN** l'exemplaire est LOST, le prêt est clôturé et une pénalité LOST DUE est créée

### Requirement: Exemplaire abîmé
Le système SHALL retirer du prêt un exemplaire déclaré abîmé en passant son statut à DAMAGED et SHALL enregistrer une pénalité du montant saisi par le bibliothécaire.

#### Scenario: Déclaration de dégradation
- **WHEN** un bibliothécaire déclare un exemplaire abîmé avec un montant de 4,00 €
- **THEN** l'exemplaire est DAMAGED et une pénalité DUE de 4,00 € est créée

### Requirement: Règlement d'une pénalité
Le système SHALL permettre à un bibliothécaire de marquer une pénalité comme payée ou annulée, et SHALL ne compter que les pénalités DUE dans le seuil de blocage.

#### Scenario: Pénalité payée
- **WHEN** une pénalité de 5,00 € est marquée PAID
- **THEN** l'adhérent n'est plus bloqué par ce montant
