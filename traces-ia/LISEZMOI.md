# Traces d'usage de l'IA — PFE Challenge EMC, sujet 4

Ce dossier présente comment les outils d'IA ont été utilisés pendant le développement du réseau de médiathèques. Le code et les propositions générés ont été relus et vérifiés ; les outils n'ont pas remplacé les décisions du développeur.

## Outils utilisés

- **GitHub Copilot CLI** : exploration ciblée du dépôt, aide à l'implémentation et mise à jour de la documentation.
- **Claude (chat)** : aide à la réflexion, à la rédaction de spécifications et à la relecture.

## Contenu de l'archive

- `sessions.md` : export de cette session Copilot CLI, anonymisé et débarrassé des mots de passe, adresses e-mail et chemins personnels.
- Export d'une éventuelle conversation Claude : à ajouter séparément si elle a été utilisée pour ce projet et doit figurer dans l'archive.
- `journal-ia.md` : incidents rencontrés, moyens de détection, corrections et leçons retenues.
- `LISEZMOI.md` : guide de lecture et synthèse des enseignements.

Avant l'envoi, vérifier les exports et retirer tout secret, mot de passe ou donnée personnelle.

## Mes trois enseignements

1. **Gain de temps** — L'IA accélère l'exploration du code et les tâches répétitives d'implémentation ou de documentation ; cela laisse plus de temps pour vérifier les règles métier.
2. **Limites** — Une réponse plausible peut contenir un défaut concret : associations Doctrine incomplètes, route EasyAdmin incorrecte ou consigne documentaire qui ne correspond plus au code.
3. **Vérification** — Je ne valide pas une proposition à sa seule apparence : je lance les tests et les linters, je valide le schéma, puis je vérifie le parcours dans l'application lorsque c'est pertinent.
