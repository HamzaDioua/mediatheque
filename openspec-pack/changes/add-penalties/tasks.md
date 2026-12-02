## 1. Calcul
- [x] 1.1 `LendingPolicy::latePenaltyCents(Loan, DateTimeImmutable)` avec plafond au prix de remplacement
- [x] 1.2 Tests : 0 jour, 1 jour, plafond

## 2. Enregistrement
- [x] 2.1 `LoanService::giveBack` crée une Penalty DUE si retard
- [x] 2.2 Tests d'intégration retour en retard

## 3. Perte et dégradation
- [x] 3.1 `PenaltyService::declareLost(Loan)` et `declareDamaged(Loan, int $amountCents)`
- [x] 3.2 Tests : statuts de l'exemplaire, pénalité créée

## 4. Règlement
- [x] 4.1 Marquer PAID ou WAIVED (rôle bibliothécaire)
- [x] 4.2 Test : une pénalité PAID ne compte plus dans le seuil de blocage

## 5. Vérification
- [x] 5.1 schema:validate, phpunit, lint:container, lint:twig verts
