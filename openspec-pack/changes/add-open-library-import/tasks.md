## 1. Client
- [ ] 1.1 Appel d'essai réel et documentation du format de réponse dans design.md
- [ ] 1.2 `OpenLibraryClient::fetchByIsbn` (404, timeout, JSON invalide)
- [ ] 1.3 Tests MockHttpClient

## 2. Import
- [ ] 2.1 `IsbnImportService::import(string $isbn)` : création ou complétion, jamais d'écrasement
- [ ] 2.2 Import par lot avec rapport (créés / complétés / ignorés / erreurs)
- [ ] 2.3 Tests : données incomplètes, ISBN invalide, doublon, erreur dans un lot

## 3. Interface
- [ ] 3.1 Écran admin : champ ISBN et zone de texte pour le lot
- [ ] 3.2 Affichage du rapport

## 4. Vérification
- [x] 4.1 schema:validate, phpunit, lint:container, lint:twig verts
