## ADDED Requirements

### Requirement: Création d'une réservation
Le système SHALL permettre à un adhérent éligible de réserver une édition en choisissant un site de retrait, dans la limite du plafond de réservations de sa formule.

#### Scenario: Réservation acceptée
- **WHEN** un adhérent sous son plafond réserve une édition dont aucun exemplaire n'est disponible
- **THEN** une réservation WAITING est créée avec la date du jour

#### Scenario: Plafond de réservations atteint
- **WHEN** un adhérent de formule Découverte a déjà 2 réservations actives et en demande une troisième
- **THEN** la réservation est refusée

#### Scenario: Doublon
- **WHEN** un adhérent a déjà une réservation active sur la même édition
- **THEN** la nouvelle réservation est refusée

#### Scenario: Édition déjà empruntée par l'adhérent
- **WHEN** un adhérent a un prêt en cours sur un exemplaire de l'édition
- **THEN** la réservation de cette édition est refusée

### Requirement: File d'attente
Le système SHALL servir les réservations d'une même édition dans l'ordre de leur création.

#### Scenario: Premier servi
- **WHEN** deux adhérents attendent une édition et qu'un exemplaire est rendu
- **THEN** l'exemplaire est attribué à celui qui a réservé en premier

### Requirement: Attribution au retour
Le système SHALL, au retour d'un exemplaire, passer l'exemplaire à ON_HOLD, passer la réservation servie à READY et fixer son échéance de retrait à 5 jours.

#### Scenario: Retour avec file d'attente
- **WHEN** un exemplaire est rendu alors qu'une réservation WAITING existe pour son édition
- **THEN** la réservation devient READY avec une échéance de retrait à J+5 et l'exemplaire devient ON_HOLD

#### Scenario: Retour sans file d'attente
- **WHEN** un exemplaire est rendu sans réservation WAITING
- **THEN** l'exemplaire devient AVAILABLE

### Requirement: Expiration de la mise de côté
Le système SHALL faire expirer une réservation READY non retirée à son échéance et proposer l'exemplaire au réservant suivant.

#### Scenario: Échéance dépassée avec un suivant
- **WHEN** l'échéance d'une réservation READY est dépassée et qu'une autre réservation WAITING existe
- **THEN** la première passe à EXPIRED et la suivante passe à READY pour le même exemplaire

#### Scenario: Échéance dépassée sans suivant
- **WHEN** l'échéance est dépassée et que personne d'autre n'attend
- **THEN** la réservation passe à EXPIRED et l'exemplaire redevient AVAILABLE

### Requirement: Retrait d'un document réservé
Le système SHALL passer la réservation à FULFILLED lorsque le titulaire emprunte l'exemplaire mis de côté.

#### Scenario: Retrait
- **WHEN** le titulaire d'une réservation READY emprunte l'exemplaire mis de côté
- **THEN** le prêt est créé et la réservation passe à FULFILLED

### Requirement: Annulation
Le système SHALL permettre à l'adhérent ou à un bibliothécaire d'annuler une réservation WAITING ou READY, et SHALL libérer l'exemplaire mis de côté au profit du suivant.

#### Scenario: Annulation d'une réservation READY
- **WHEN** une réservation READY est annulée
- **THEN** elle passe à CANCELLED et l'exemplaire est proposé au suivant ou redevient AVAILABLE
