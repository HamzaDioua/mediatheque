## Approche
- Chaque cas d'usage = une méthode transactionnelle d'un service ; le verrou `PESSIMISTIC_WRITE` est pris sur la ligne `Copy` avant toute vérification de statut.
- Le temps vient de `ClockInterface` (jamais `new DateTime`).
- Les refus sont des exceptions typées (`LoanLimitReached`, `MemberNotEligible`, `CopyNotAvailable`, `RenewalNotAllowed`).
- Un prêt « en cours » est un `Loan` dont `returnedAt` est nul.

## Décisions
- Prolongation refusée si le prêt est déjà en retard (hypothèse à consigner dans DECISIONS.md).
- Un exemplaire rendu reste dans le site où il est rendu (voir add-site-transfers).
