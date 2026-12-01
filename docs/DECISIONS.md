# Journal des décisions

> Chaque réponse ci-dessous est une PROPOSITION de départ. Relisez, adoptez ou changez, puis datez et signez-la de votre raisonnement.

## 2026-11-30 — Réponses aux « Questions à trancher »

### 1. Deux éditions d'un même roman sont-elles la même œuvre ?
Proposition : oui, via `Work` (œuvre) → `Edition`. Les réservations visent l'édition : une édition poche et une édition grand format restent distinctes pour l'adhérent (ISBN, support, langue). Compromis : l'œuvre sert surtout au catalogue et aux statistiques.

### 2. Réserver un document disponible uniquement dans l'autre site ?
Proposition : oui. La réservation indique un site de retrait ; si l'exemplaire est ailleurs, un `Transfer` est créé et l'exemplaire passe IN_TRANSIT. Compromis : délai de transfert, assumé et affiché à l'adhérent.

### 3. Combien de temps un document réservé reste-t-il mis de côté ?
Proposition : 5 jours après passage à READY (valeur configurable). Passé ce délai : réservation EXPIRED, document proposé au suivant de la file. Un traitement planifié (commande Symfony) applique l'expiration.

### 4. Auteurs multiples, traducteurs, illustrateurs ?
Proposition : entité `Contribution` (personne, édition, rôle, position). Les rôles sont une énumération.

### 5. Données Open Library incomplètes ou différentes du catalogue ?
Proposition : le catalogue local fait foi. L'import ne remplit que les champs vides, jamais d'écrasement ; les fiches incomplètes sont marquées `needsReview`; en lot, une ligne en erreur n'arrête pas les autres et le rapport final liste succès / ignorés / erreurs.

## Hypothèses métier (à ajuster)
| Formule | Prêts simultanés | Durée | Prolongations | Réservations | Pénalité / jour |
|---|---|---|---|---|---|
| Découverte | 3 | 14 j | 1 (+7 j) | 2 | 0,10 € |
| Standard | 6 | 21 j | 1 (+14 j) | 4 | 0,20 € |
| Premium | 10 | 28 j | 2 (+14 j) | 6 | 0,20 € |

- Pénalité de retard = jours de retard × tarif de la formule, plafonnée au prix de remplacement.
- Un adhérent avec des pénalités impayées au-dessus d'un seuil, ou dont l'abonnement est expiré, ne peut plus emprunter.
- Exemplaire LOST : pénalité de remplacement, exemplaire sorti du circuit ; DAMAGED : retiré du prêt jusqu'à décision d'un bibliothécaire.
- Seuil de blocage : 5,00 € de pénalités impayées (DUE) interdisent un nouveau prêt.
- Prolongation refusée si le prêt est déjà en retard.
- Un exemplaire rendu dans l'autre site y reste ; un transfert n'est créé que pour servir une réservation.
- Pour une réservation servie après transfert, les 5 jours de mise de côté courent à partir de la réception.
- Les montants sont des entiers en centimes ; le prix de remplacement est porté par l'édition.
