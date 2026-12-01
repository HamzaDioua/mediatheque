## ADDED Requirements

### Requirement: Plafond de prêts simultanés
Le système SHALL refuser un prêt lorsque l'adhérent a déjà atteint le nombre maximal de prêts simultanés de sa formule.

#### Scenario: Plafond atteint
- **WHEN** un adhérent de formule Découverte (3 prêts maximum) a 3 prêts en cours et demande un quatrième prêt
- **THEN** le prêt est refusé avec l'erreur « plafond atteint » et aucun prêt n'est créé

#### Scenario: Plafond non atteint
- **WHEN** le même adhérent a 2 prêts en cours et demande un troisième prêt sur un exemplaire disponible
- **THEN** le prêt est créé

### Requirement: Durée de prêt selon la formule
Le système SHALL fixer l'échéance d'un prêt à la date de prêt augmentée du nombre de jours de la formule de l'adhérent.

#### Scenario: Formule Standard
- **WHEN** un adhérent de formule Standard (21 jours) emprunte le 1er du mois
- **THEN** l'échéance est le 22 du mois

### Requirement: Éligibilité de l'adhérent
Le système SHALL refuser un prêt si l'abonnement est expiré, si l'adhérent est bloqué, ou si ses pénalités impayées atteignent 5,00 €.

#### Scenario: Abonnement expiré
- **WHEN** la date de fin d'abonnement est passée et l'adhérent demande un prêt
- **THEN** le prêt est refusé avec l'erreur « abonnement expiré »

#### Scenario: Pénalités impayées
- **WHEN** l'adhérent a 5,00 € de pénalités impayées et demande un prêt
- **THEN** le prêt est refusé avec l'erreur « pénalités impayées »

### Requirement: Un exemplaire n'est prêté qu'à une personne à la fois
Le système SHALL garantir qu'un exemplaire ne peut avoir qu'un seul prêt en cours, y compris lorsque deux demandes arrivent au même moment.

#### Scenario: Exemplaire déjà prêté
- **WHEN** un exemplaire au statut ON_LOAN fait l'objet d'une demande de prêt
- **THEN** le prêt est refusé avec l'erreur « exemplaire indisponible »

#### Scenario: Deux demandes simultanées
- **WHEN** deux bibliothécaires valident en même temps le prêt du dernier exemplaire à deux adhérents différents
- **THEN** un seul prêt est créé et l'autre demande est refusée

### Requirement: Exemplaire mis de côté
Le système SHALL réserver un exemplaire au statut ON_HOLD à l'adhérent dont la réservation est READY.

#### Scenario: Autre adhérent
- **WHEN** un adhérent sans réservation READY demande le prêt d'un exemplaire ON_HOLD
- **THEN** le prêt est refusé

### Requirement: Retour d'un exemplaire
Le système SHALL clôturer le prêt en renseignant la date de retour et le site de retour, et SHALL mettre à jour le site actuel de l'exemplaire.

#### Scenario: Retour dans l'autre site
- **WHEN** un exemplaire rattaché au site A est rendu au site B
- **THEN** le prêt est clôturé et le site actuel de l'exemplaire devient B

### Requirement: Prolongation
Le système SHALL accorder une prolongation seulement si personne n'attend le document, si le plafond de prolongations de la formule n'est pas atteint et si le prêt n'est pas en retard.

#### Scenario: Quelqu'un attend
- **WHEN** une réservation WAITING existe sur l'édition du document emprunté
- **THEN** la prolongation est refusée

#### Scenario: Prolongation accordée
- **WHEN** personne n'attend, le plafond n'est pas atteint et le prêt n'est pas en retard
- **THEN** l'échéance est repoussée du nombre de jours de prolongation de la formule

#### Scenario: Plafond de prolongations atteint
- **WHEN** l'adhérent a déjà utilisé toutes les prolongations de sa formule sur ce prêt
- **THEN** la prolongation est refusée
