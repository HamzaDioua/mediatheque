## Why
Saisir à la main les fiches du catalogue est long : l'API Open Library permet de les créer à partir d'un ISBN (niveau 4).

## What Changes
- Client Open Library (titre, auteurs, éditeur, couverture).
- Import à l'unité et par lot depuis le back-office.
- Politique de fusion : le catalogue local fait foi.

## Impact
- Capability : `isbn-import`. Code : `OpenLibraryClient`, `IsbnImportService`, écran admin.
