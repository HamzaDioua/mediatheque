## 1. Création et annulation
- [x] 1.1 `ReservationService::create(Member, Edition, Site)` avec toutes les règles de refus
- [x] 1.2 `cancel(Reservation)`
- [x] 1.3 Tests : plafond, doublon, édition déjà empruntée par l'adhérent

## 2. Attribution
- [x] 2.1 À l'appel de `LoanService::giveBack`, servir le premier WAITING (exemplaire ON_HOLD, réservation READY, `holdExpiresAt`)
- [x] 2.2 Tests : FIFO, une seule attribution par retour, file vide

## 3. Expiration
- [x] 3.1 Commande `app:reservations:expire` (EXPIRED puis réattribution au suivant ou exemplaire AVAILABLE)
- [x] 3.2 Tests avec MockClock : juste avant / juste après l'échéance

## 4. Vérification
- [x] 4.1 schema:validate, phpunit, lint:container, lint:twig verts
