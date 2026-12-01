## 1. Création et annulation
- [ ] 1.1 `ReservationService::reserve(Member, Edition, Site)` avec toutes les règles de refus
- [ ] 1.2 `cancel(Reservation)`
- [ ] 1.3 Tests : plafond, doublon, édition déjà empruntée par l'adhérent

## 2. Attribution
- [ ] 2.1 À l'appel de `ReturnService`, servir le premier WAITING (exemplaire ON_HOLD, réservation READY, `holdExpiresAt`)
- [ ] 2.2 Tests : FIFO, une seule attribution par retour, file vide

## 3. Expiration
- [ ] 3.1 Commande `app:reservations:expire` (EXPIRED puis réattribution au suivant ou exemplaire AVAILABLE)
- [ ] 3.2 Tests avec MockClock : juste avant / juste après l'échéance

## 4. Vérification
- [ ] 4.1 schema:validate, phpunit, lint:container verts
