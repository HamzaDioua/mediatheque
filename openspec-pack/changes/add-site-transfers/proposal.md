## Why
Le réseau compte deux sites : les exemplaires doivent circuler, notamment pour servir une réservation dont le retrait est dans l'autre site.

## What Changes
- Création de transferts (REQUESTED, IN_TRANSIT, RECEIVED).
- Déclenchement automatique d'un transfert pour servir une réservation.
- Un exemplaire en transit n'est pas prêtable.

## Impact
- Capability : `transfers`. Code : `TransferService`, écran bibliothécaire « transferts en cours ».
