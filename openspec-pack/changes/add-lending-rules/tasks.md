## 1. Prérequis
- [ ] 1.1 Ajouter `replacementPriceCents` à Edition (+ migration, fixtures)
- [ ] 1.2 Créer les exceptions métier dans `src/Exception/`

## 2. Prêt
- [ ] 2.1 `LoanService::checkout(Member, Copy)` : éligibilité, plafond, disponibilité, calcul de `dueAt`
- [ ] 2.2 Transaction + verrou pessimiste sur Copy
- [ ] 2.3 Tests : plafond, durée par formule, abonnement expiré, impayés, double prêt

## 3. Retour
- [ ] 3.1 `ReturnService::checkin(Copy, Site)` : clôture du prêt, mise à jour de `currentSite`
- [ ] 3.2 Tests : retour normal, retour dans l'autre site

## 4. Prolongation
- [ ] 4.1 `RenewalService::renew(Loan)` : refus si file d'attente, plafond atteint ou retard
- [ ] 4.2 Tests : chaque cas de refus et le cas accepté

## 5. Vérification
- [ ] 5.1 schema:validate, phpunit, lint:container verts
