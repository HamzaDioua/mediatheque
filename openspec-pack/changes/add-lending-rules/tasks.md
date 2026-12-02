## 1. Prérequis
- [x] 1.1 Ajouter `replacementPriceCents` à Edition (+ migration, fixtures)
- [x] 1.2 Créer les exceptions métier dans `src/Exception/`

## 2. Prêt
- [x] 2.1 `LoanService::checkout(Member, Copy)` : éligibilité, plafond, disponibilité, calcul de `dueAt`
- [x] 2.2 Transaction + verrou pessimiste sur Copy
- [x] 2.3 Tests : plafond, durée par formule, abonnement expiré, impayés, double prêt

## 3. Retour
- [x] 3.1 `LoanService::giveBack(Loan, Site)` : clôture du prêt, mise à jour de `currentSite`
- [x] 3.2 Tests : retour normal, retour dans l'autre site

## 4. Prolongation
- [x] 4.1 `LoanService::renew(Loan)` : refus si file d'attente, plafond atteint ou retard
- [x] 4.2 Tests : chaque cas de refus et le cas accepté

## 5. Vérification
- [x] 5.1 schema:validate, phpunit, lint:container, lint:twig verts
