# Journal des décisions

## 2026-12-01 — Réponses aux « Questions à trancher »

### 1. Deux éditions d'un même roman sont-elles la même œuvre ?
**Décision :** une œuvre peut avoir plusieurs éditions ; je sépare `Work` et `Edition`.
**Pourquoi :** le prix de remplacement et l'ISBN dépendent de l'édition, et un adhérent réserve une version précise.
**Compromis :** une table de plus à gérer, et le rattachement d'une édition à la bonne œuvre reste manuel.
**Statut d'implémentation (2026-12-02) :** implémenté avec les entités `Work` et `Edition` et leur gestion dans le back-office.

### 2. Réserver un document disponible uniquement dans l'autre site ?
**Décision :** j'accepte la réservation ; un transfert amène l'exemplaire vers le site de retrait choisi.
**Pourquoi :** l'adhérent n'a pas à se déplacer, et le réseau de sites sert justement à mutualiser les documents.
**Compromis :** un délai de transport que l'adhérent doit connaître, et une entité de plus à gérer (`Transfer`).
**Statut d'implémentation (2026-12-02) :** partiel. L'entité `Transfer` et son écran CRUD existent, mais le transfert automatique lié à une réservation inter-sites n'est pas orchestré par un service métier.

### 3. Combien de temps un document réservé reste-t-il mis de côté ?
**Décision :** un document réservé reste mis de côté 5 jours à partir du moment où il est prêt ; ensuite la réservation expire et le document passe au suivant.
**Pourquoi :** 5 jours laissent le temps de venir (week-end compris) sans bloquer longtemps les autres adhérents.
**Compromis :** un adhérent absent plus de 5 jours perd sa place, et il faut une commande planifiée pour appliquer l'expiration.
**Statut d'implémentation (2026-12-02) :** la file applique les 5 jours et la commande `app:reservations:expire` traite les expirations ; son exécution n'est pas planifiée automatiquement.

### 4. Auteurs multiples, traducteurs, illustrateurs ?
**Décision :** je crée une entité `Contribution` qui relie une personne à une édition avec un rôle et un ordre d'affichage.
**Pourquoi :** une édition a souvent plusieurs contributeurs de rôles différents (auteur, traducteur, illustrateur), et un champ texte ne permet ni de les distinguer ni de les rechercher.
**Compromis :** deux tables de plus (`Contributor` et `Contribution`) et des jointures pour afficher une fiche.
**Statut d'implémentation (2026-12-02) :** implémenté avec les entités `Contributor` et `Contribution` et leur gestion dans le back-office.

### 5. Données Open Library incomplètes ou différentes du catalogue ?
**Décision :** le catalogue local fait foi ; l'import ne remplit que les champs vides et marque les fiches incomplètes `needsReview`.
**Pourquoi :** un bibliothécaire a pu corriger une fiche, et un import automatique ne doit pas annuler ce travail.
**Compromis :** une fiche peut rester incomplète tant que personne ne la vérifie, et une erreur d'Open Library sur un champ vide est copiée telle quelle.
**Statut d'implémentation (2026-12-02) :** non implémenté. Le champ `Edition.needsReview` existe, mais aucun client ni service d'import Open Library n'est présent.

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
- Un exemplaire rendu dans l'autre site y reste ; l'écran de retour permet au bibliothécaire de choisir le site (site de prêt présélectionné). Un transfert n'est créé que pour servir une réservation.
- Pour une réservation servie après transfert, les 5 jours de mise de côté courent à partir de la réception.
- Les montants sont des entiers en centimes ; le prix de remplacement est porté par l'édition.

## Choix techniques
- Environnement de développement : PHP et Composer dans Docker (pas d'installation locale), MySQL 8 en conteneur.
- Cache Symfony hors du volume partagé (`APP_CACHE_DIR=/tmp/symfony-cache`) : le partage Windows/Docker le bloquait.
- Tables `app_user`, `library_member`, `document_copy` : noms choisis pour éviter les mots réservés SQL.

## Erreurs de l'IA rencontrées
- Relations bidirectionnelles générées sans `inversedBy` (4 entités). Détecté par `doctrine:schema:validate`, corrigé avant le commit. Leçon : toujours valider avant de commiter.
- Cache Symfony bloqué sur un volume partagé Windows/Docker. Corrigé par `APP_CACHE_DIR`. Leçon : ne pas mettre le cache dans un volume partagé.
