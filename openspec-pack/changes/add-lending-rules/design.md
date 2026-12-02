## Approche
- Chaque cas d'usage = une méthode transactionnelle d'un service ; le verrou `PESSIMISTIC_WRITE` est pris sur la ligne `Copy` avant toute vérification de statut.
- Le temps vient de `Psr\Clock\ClockInterface` (testable avec `Symfony\Component\Clock\MockClock`, jamais `new DateTime` en production).
- Les refus métier utilisent `LendingException` avec un code de refus dédié.
- Un prêt « en cours » est un `Loan` dont `returnedAt` est nul.

## Décisions
- Prolongation refusée si le prêt est déjà en retard (hypothèse à consigner dans DECISIONS.md).
- Un exemplaire rendu reste dans le site où il est rendu (voir add-site-transfers).
