## Approche
- Avant de coder le mapping, faire un appel réel d'essai et noter le format exact des réponses dans ce fichier.
- Client basé sur Symfony HttpClient avec timeout court ; les tests utilisent MockHttpClient (aucun appel réseau).
- Politique de fusion (DECISIONS.md n°5) : ne remplir que les champs vides ; fiche incomplète = `needsReview`.
