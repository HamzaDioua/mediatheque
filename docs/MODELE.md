# Modèle de données — Réseau de médiathèques

> BROUILLON de départ à relire, comprendre et adapter : c'est vous qui le défendrez à l'entretien.

```mermaid
erDiagram
    WORK ||--o{ EDITION : "regroupe"
    EDITION ||--o{ CONTRIBUTION : "a"
    CONTRIBUTOR ||--o{ CONTRIBUTION : "participe"
    EDITION ||--o{ COPY : "possède"
    SITE ||--o{ COPY : "site de rattachement"
    SITE ||--o{ COPY : "site actuel"
    MEMBERSHIP_PLAN ||--o{ MEMBER : "souscrit"
    USER ||--o| MEMBER : "compte"
    SITE ||--o{ MEMBER : "site habituel"
    MEMBER ||--o{ LOAN : "emprunte"
    COPY ||--o{ LOAN : "est prêté"
    MEMBER ||--o{ RESERVATION : "réserve"
    EDITION ||--o{ RESERVATION : "visée"
    SITE ||--o{ RESERVATION : "retrait"
    COPY ||--o{ TRANSFER : "circule"
    SITE ||--o{ TRANSFER : "origine / destination"
    LOAN ||--o{ PENALTY : "génère"
    MEMBER ||--o{ PENALTY : "doit"
```

## Entités principales (champs clés)
- **Work** : title, originalTitle, firstPublicationYear. Une œuvre regroupe plusieurs éditions (un même roman en poche et en grand format).
- **Edition** : work, isbn (unique, nullable : les DVD n'en ont pas toujours), title, publisher, language, publicationYear, medium (BOOK / COMIC / DVD), coverUrl, replacementPriceCents (prix de remplacement, sert au plafond des pénalités et à la perte), needsReview (bool).
- **Contributor** + **Contribution** : une personne, et son rôle (AUTHOR, TRANSLATOR, ILLUSTRATOR, DIRECTOR…) sur une édition, avec un ordre (position). Gère les auteurs multiples, traducteurs, illustrateurs.
- **Site** : name, address.
- **Copy** (exemplaire) : edition, homeSite, currentSite, barcode (unique), status (AVAILABLE, ON_LOAN, ON_HOLD, IN_TRANSIT, LOST, DAMAGED, WITHDRAWN).
- **MembershipPlan** : name, maxLoans, loanDays, maxRenewals, renewalDays, maxReservations, dailyPenaltyCents, annualFeeCents.
- **User** : email, roles (ROLE_MEMBER, ROLE_LIBRARIAN, ROLE_ADMIN), password. **Member** : memberNumber (unique), user (nullable), plan, homeSite, subscriptionStart / subscriptionEnd, blockedUntil.
- **Loan** : copy, member, checkoutSite, loanedAt, dueAt, returnedAt (null = en cours), returnSite, renewalsCount.
- **Reservation** : member, edition, pickupSite, createdAt, status (WAITING, READY, FULFILLED, CANCELLED, EXPIRED), readyAt, holdExpiresAt, assignedCopy. Position dans la file = ordre de createdAt parmi les WAITING d'une même édition.
- **Transfer** : copy, fromSite, toSite, status (REQUESTED, IN_TRANSIT, RECEIVED), requestedAt, receivedAt, reservation (nullable).
- **Penalty** : member, loan (nullable), amountCents, reason (LATE, LOST, DAMAGED), status (DUE, PAID, WAIVED), createdAt.

## Choix à justifier dans votre version
- Réservation au niveau **édition** (pas exemplaire) : le premier réservant est servi par le premier exemplaire disponible.
- Un prêt « en cours » = `returnedAt IS NULL`. Index sur (copy_id, returnedAt) et (member_id, returnedAt).
- Pénalités stockées (historisées) plutôt que recalculées, pour garder l'historique si les tarifs changent.
