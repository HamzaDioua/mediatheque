## ADDED Requirements

### Requirement: Cycle de vie d'un transfert
Le système SHALL faire passer un transfert par les états REQUESTED, IN_TRANSIT puis RECEIVED, et SHALL refuser toute autre transition.

#### Scenario: Transition valide
- **WHEN** un transfert REQUESTED est marqué envoyé
- **THEN** il passe à IN_TRANSIT et l'exemplaire passe à IN_TRANSIT

#### Scenario: Transition invalide
- **WHEN** un transfert REQUESTED est marqué reçu
- **THEN** l'opération est refusée

### Requirement: Exemplaire en transit
Le système SHALL refuser tout prêt d'un exemplaire au statut IN_TRANSIT.

#### Scenario: Prêt d'un exemplaire en transit
- **WHEN** un bibliothécaire tente de prêter un exemplaire IN_TRANSIT
- **THEN** le prêt est refusé

### Requirement: Réception
Le système SHALL, à la réception, mettre à jour le site actuel de l'exemplaire et le passer à AVAILABLE, ou à ON_HOLD si le transfert sert une réservation.

#### Scenario: Réception pour une réservation
- **WHEN** un transfert lié à une réservation est reçu
- **THEN** l'exemplaire devient ON_HOLD, la réservation devient READY et son échéance est fixée à 5 jours après la réception

### Requirement: Réservation à retirer dans l'autre site
Le système SHALL créer un transfert lorsqu'une réservation doit être servie par un exemplaire situé dans un autre site que le site de retrait.

#### Scenario: Retour dans l'autre site
- **WHEN** un exemplaire est rendu au site B alors que la réservation servie doit être retirée au site A
- **THEN** un transfert de B vers A est créé
