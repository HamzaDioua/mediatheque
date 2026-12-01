## Why
Le cœur du métier : prêter et récupérer des documents en respectant les règles de la formule d'abonnement, sans jamais prêter deux fois le même exemplaire (niveau 2 de l'énoncé).

## What Changes
- Service de prêt (plafond, durée, éligibilité de l'adhérent, disponibilité de l'exemplaire).
- Service de retour.
- Service de prolongation (refusée si quelqu'un attend).
- Garantie d'exclusion mutuelle sur l'exemplaire (transaction + verrou pessimiste).
- Ajout de `replacementPriceCents` sur Edition (utile aux pénalités).

## Impact
- Capability : `lending`.
- Code : `src/Service/LoanService`, `ReturnService`, `RenewalService`, exceptions métier.
