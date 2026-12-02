## Why
Les retards, pertes et dégradations doivent être sanctionnés de façon traçable et cohérente (niveau 2).

## What Changes
- Calcul et enregistrement des pénalités de retard au retour.
- Déclaration d'un exemplaire perdu ou abîmé.
- Paiement ou annulation d'une pénalité par un bibliothécaire.

## Impact
- Capability : `penalties`. Code actuel : calcul de retard dans `LendingPolicy`, enregistrement au retour par `LoanService`, perte, dégradation et règlement par `PenaltyService`.
