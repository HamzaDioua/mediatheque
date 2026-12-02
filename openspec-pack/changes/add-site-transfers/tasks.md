## 1. Cycle de vie
- [ ] 1.1 `TransferService::request`, `markSent`, `markReceived`
- [ ] 1.2 Tests : transitions valides et invalides

## 2. Lien avec les réservations
- [ ] 2.1 Réservation à retirer dans l'autre site : création du transfert
- [ ] 2.2 Réception : réservation READY (échéance à partir de la réception)
- [ ] 2.3 Tests du scénario complet

## 3. Vérification
- [x] 3.1 schema:validate, phpunit, lint:container, lint:twig verts

> L'entité `Transfer` et son CRUD existent, mais le service métier et les transitions ne sont pas encore implémentés.
