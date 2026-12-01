## Approche
- Sécurité par `access_control` + `#[IsGranted]` ; un adhérent ne peut jamais lire les données d'un autre (vérifié par test).
- Statistiques calculées par requêtes agrégées SQL/DQL, pas en PHP.
- Taux de rotation = nombre de prêts sur la période / nombre d'exemplaires.
