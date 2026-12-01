## Approche
- La position dans la file = rang de `createdAt` parmi les réservations WAITING de l'édition (pas de colonne position à maintenir).
- L'attribution se fait dans la transaction du retour, avec le verrou sur l'exemplaire.
- L'expiration est une commande Symfony idempotente exécutable à la main ou par cron.
- Durée de mise de côté : constante configurable (5 jours par défaut, voir DECISIONS.md n°3).
