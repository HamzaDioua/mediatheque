## Why
Quand un document est indisponible, les adhérents doivent pouvoir se placer dans une file d'attente équitable (premier réservant servi en premier).

## What Changes
- Création et annulation de réservation au niveau de l'édition, avec site de retrait.
- File d'attente FIFO.
- Attribution automatique au retour d'un exemplaire.
- Mise de côté de 5 jours puis expiration vers le suivant (commande planifiée).

## Impact
- Capability : `reservations`. Code : `ReservationService`, commande `app:reservations:expire`.
