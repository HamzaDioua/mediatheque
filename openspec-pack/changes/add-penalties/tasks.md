## 1. Calcul
- [ ] 1.1 `PenaltyCalculator::forLateReturn(Loan, DateTimeImmutable)` avec plafond au prix de remplacement
- [ ] 1.2 Tests : 0 jour, 1 jour, plafond

## 2. Enregistrement
- [ ] 2.1 `ReturnService` crée une Penalty DUE si retard
- [ ] 2.2 Tests d'intégration retour en retard

## 3. Perte et dégradation
- [ ] 3.1 `CopyConditionService::declareLost(Loan)` et `declareDamaged(Copy, int $amountCents)`
- [ ] 3.2 Tests : statuts de l'exemplaire, pénalité créée

## 4. Règlement
- [ ] 4.1 Marquer PAID ou WAIVED (rôle bibliothécaire)
- [ ] 4.2 Test : une pénalité PAID ne compte plus dans le seuil de blocage

## 5. Vérification
- [ ] 5.1 schema:validate, phpunit, lint:container verts
