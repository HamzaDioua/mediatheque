# Guide d'utilisation — Copilot CLI + OpenSpec + Git pour le PFE Challenge

Ce guide explique, pas à pas, comment utiliser ensemble les outils du kit. Lisez-le une fois en entier (15 min), puis gardez la section 6 sous les yeux : c'est la boucle que vous répéterez pour chaque tranche du projet.

## 1. Vue d'ensemble : qui fait quoi

| Outil | Rôle | Coût en crédits Copilot |
|---|---|---|
| **Git / GitHub** | Journal de bord du projet (15 pts : l'historique est noté) | 0 |
| **Symfony Maker, Composer, Doctrine** | Générer le mécanique (squelette, migrations, CRUD) | 0 |
| **OpenSpec (CLI)** | Écrire, valider et archiver les spécifications des règles métier | 0 |
| **Copilot CLI** | Agent qui lit le code, écrit les fichiers et lance les commandes | Oui |
| **Claude (chat)** | Conception, rédaction des specs/services/tests complexes, relecture | 0 pour Copilot |

Principe : **ce qui est gratuit d'abord, l'agent payant seulement pour ce qui est long à écrire**.

## 2. La chaîne de travail

```
Spec (OpenSpec)  ->  Tests (écrits depuis la spec)  ->  Implémentation  ->  Vérifications  ->  Relecture du diff  ->  Commit  ->  Archivage de la spec
```
La spec décrit le comportement attendu (« quand… alors… »). Les tests en sont la traduction exécutable. Le code vient en dernier. Si l'IA se trompe, la spec et les tests vous permettent de le voir tout de suite.

## 3. Mise en place (une seule fois)

1. Projet Symfony créé, kit copié, premier commit poussé (Phase 0 de `PLAN-48H.md`).
2. Installer OpenSpec (Node ≥ 20.19, vous avez la v24) :
   ```cmd
   npm install -g @fission-ai/openspec@latest
   openspec --version
   ```
3. Dans le dossier du projet :
   ```cmd
   openspec init --tools github-copilot --no-copilot-cloud --scope project
   ```
   Cela crée `openspec/` (specs, changes, `config.yaml`) et des « skills » dans `.agents/skills/` que Copilot sait lire. La commande affiche le nom exact de la commande de proposition (par exemple `/openspec-propose`) : **notez-la**, la forme varie selon la version.
4. Ouvrez `openspec/config.yaml` et collez à la fin le contenu de `openspec-pack/config-additions.yaml` (contexte du projet et règles d'écriture).
5. Copiez les 6 changes du kit :
   ```cmd
   xcopy /E /I openspec-pack\changes openspec\changes
   openspec list
   openspec validate --all --strict
   ```
   `openspec list` doit montrer 6 changes. Committez : `chore: spécifications OpenSpec des niveaux 2 à 4`.
6. Vérifiez que `AGENTS.md` n'a pas été modifié : `git diff AGENTS.md`.

## 4. Copilot CLI en pratique

Lancez `copilot` à la racine du projet (là où se trouve `AGENTS.md`). Il charge `AGENTS.md` tout seul.

- **Prompt** : écrivez en langage naturel. Soyez précis sur l'objectif, les fichiers à lire et le critère de fin.
- **`@fichier`** : désigne un fichier à inclure (ex. `@docs/MODELE.md`). Citez uniquement ce qui est utile : chaque fichier lu coûte des crédits.
- **`!commande`** : exécute une commande shell sans appeler le modèle, donc gratuitement (ex. `!git status`, `!docker compose exec -T app php bin/phpunit -c phpunit.dist.xml`).
- **Shift+Tab** : bascule en mode plan (l'agent propose un plan sans modifier le code). Lisez le plan, corrigez-le, puis demandez l'exécution.
- **`/compact`** : résume la conversation pour alléger le contexte. À faire entre deux tranches.
- **`/agent`** : liste vos agents personnalisés (`architect`, `symfony-dev`, `tester`, `reviewer`). Si la commande ne répond pas, tapez `/help` pour la forme exacte dans votre version.
- **Autorisations** : à chaque commande ou modification, Copilot demande confirmation. Lisez avant d'accepter. N'activez pas un mode « tout autoriser ».
- **Quitter proprement** : terminez la session, et relancez `copilot` pour repartir d'un contexte léger.

Ce que vous ne devez pas faire : demander « explique tout le projet » ou lui faire parcourir tout le dépôt. Donnez-lui toujours une tâche bornée.

## 5. OpenSpec en détail

### 5.1 Les concepts
- `openspec/specs/` : ce que le système fait **aujourd'hui** (vide au départ, rempli à l'archivage).
- `openspec/changes/<nom>/` : un changement **planifié**, avec :
  - `proposal.md` : pourquoi et quoi ;
  - `specs/<capacité>/spec.md` : le comportement exigé (le « delta ») ;
  - `design.md` : comment (choix techniques) ;
  - `tasks.md` : la checklist d'implémentation.
- **Archiver** un change = fusionner son delta dans `openspec/specs/` et ranger le dossier dans `changes/archive/`.

### 5.2 Format d'une exigence (testé avec l'outil)
```markdown
## ADDED Requirements

### Requirement: Plafond de prêts simultanés
Le système SHALL refuser un prêt lorsque ... .

#### Scenario: Plafond atteint
- **WHEN** un adhérent a 3 prêts en cours et en demande un quatrième
- **THEN** le prêt est refusé et aucun prêt n'est créé
```
Le texte est en français, mais les mots-clés `SHALL`/`MUST`, `## ADDED Requirements`, `### Requirement:`, `#### Scenario:`, `WHEN` et `THEN` restent en anglais pour que `openspec validate` les reconnaisse. Chaque exigence doit avoir au moins un scénario ; **un scénario = un test PHPUnit**.

### 5.3 Les 6 changes du kit
| Ordre | Change | Niveau | Contenu |
|---|---|---|---|
| 1 | `add-lending-rules` | 2 | Prêt, plafond, durée, éligibilité, retour, prolongation, exclusion mutuelle |
| 2 | `add-penalties` | 2 | Retard, perte, dégradation, règlement |
| 3 | `add-reservation-queue` | 2 | File FIFO, attribution au retour, expiration 5 jours |
| 4 | `add-site-transfers` | 2 | Circulation entre sites, lien avec les réservations |
| 5 | `add-member-area-and-access` | 3 | Rôles, catalogue, espace adhérent, statistiques |
| 6 | `add-open-library-import` | 4 | Import ISBN à l'unité et par lot |

L'ordre compte : les pénalités étendent le retour, les réservations s'appuient sur le retour, les transferts s'appuient sur les réservations.

### 5.4 Commandes du terminal (gratuites, utilisez-les sans compter)
```cmd
openspec list                              # changes en cours et avancement des tâches
openspec show add-lending-rules            # lire un change
openspec validate add-lending-rules --strict   # vérifier le format
openspec view                              # tableau de bord interactif
openspec archive add-lending-rules --yes   # archiver (fusionne le delta dans openspec/specs)
```
Après un archivage, ouvrez `openspec/specs/<capacité>/spec.md` et remplacez la phrase « Purpose » générée par une vraie phrase d'une ligne : l'outil l'exige.

### 5.5 Commandes IA (consomment des crédits)
Les skills OpenSpec pèsent 11 à 23 Ko chacun : les appeler coûte cher pour un petit quota. Pour cette raison :
- **Ne demandez pas à Copilot de proposer** (`/openspec-propose`) : les 6 changes sont déjà écrits dans le kit. Faites-les relire et ajuster par moi ici.
- **Utilisez Copilot pour implémenter** : la commande d'application s'appelle en général `/openspec-apply-change <nom>` (confirmez avec ce que `openspec init` a affiché ou en tapant `/` dans Copilot ; à défaut, dites en français : « Applique le change OpenSpec add-lending-rules »).
- **Archivez avec le terminal**, pas avec l'IA.

## 6. La boucle d'une tranche (à répéter)

Exemple avec `add-lending-rules` :

1. **Relire la spec** (5 min, vous-même) : `openspec show add-lending-rules`. Ajustez les chiffres si vous avez changé vos décisions, puis `openspec validate add-lending-rules --strict`. Mettez `docs/DECISIONS.md` en cohérence.
2. **Nouvelle session propre** : `copilot`, puis `/compact` si vous continuez une session.
3. **Plan** (Shift+Tab) : « Lis AGENTS.md et openspec/changes/add-lending-rules. Propose le plan d'implémentation en 10 lignes. » Corrigez-le si besoin.
4. **Tests d'abord** : « Écris les tests PHPUnit de chaque scénario de specs/lending/spec.md, sans lire src/Service. Ils doivent échouer. » Lancez `!docker compose exec -T app php bin/phpunit -c phpunit.dist.xml` pour confirmer le rouge. Commit `[ia] test: scénarios du prêt (rouge)`.
5. **Implémentation** : « Applique le change add-lending-rules : implémente tasks.md jusqu'à ce que les tests passent, sans modifier les tests. » (ou `/openspec-apply-change add-lending-rules`).
6. **Vérifications vous-même** :
   ```cmd
   docker compose exec -T app php bin/console doctrine:schema:validate
   docker compose exec -T app php bin/phpunit -c phpunit.dist.xml
   docker compose exec -T app php bin/console lint:container
   docker compose exec -T app php bin/console lint:twig templates
   ```
7. **Relire le diff** : `git diff`. Cherchez un test affaibli, une règle absente, un `new DateTime`, une logique dans un contrôleur. Si quelque chose vous échappe, copiez le diff dans le chat Claude pour une relecture.
8. **Commit et push** : `git add -A`, `git commit -m "[ia] feat: prêt, retour, prolongation (add-lending-rules)"`, `git push`.
9. **Archiver la spec** : `openspec archive add-lending-rules --yes`, éditer le « Purpose », puis `git commit -m "docs: archive du change add-lending-rules"`.
10. **Journal** : dans `traces-ia/journal-ia.md`, 2 lignes : ce que l'IA a bien fait, ce qu'elle a raté et comment vous l'avez vu.

Variante économique : à l'étape 4–5, c'est moi qui écris tests et services dans le chat à partir de la spec ; vous copiez les fichiers et exécutez l'étape 6. Même rigueur, zéro crédit Copilot.

## 7. Gérer vos crédits
- Avant la première session : notez votre solde sur le tableau de bord d'utilisation Copilot de GitHub. Après la première tranche, regardez ce qu'elle a coûté : vous saurez combien de tranches vous pouvez payer.
- Dépensez-les dans cet ordre de rentabilité : entités + migration, fixtures, back-office, Docker, application des changes les plus longs.
- Gardez une réserve pour le dernier jour (bug de dernière minute, Docker).
- Complétions dans VS Code : illimitées sur le plan Student et gratuites en crédits ; utilisez-les pour Twig, formulaires, petites requêtes.
- Crédits épuisés : travail dans le chat Claude (même boucle), et `!`-commandes pour tout ce qui est exécution.

## 8. Quand l'IA se trompe
1. N'acceptez pas la correction « à l'aveugle ». Reproduisez le défaut par un test qui échoue.
2. Demandez la correction du code, pas l'affaiblissement du test.
3. Si l'IA tourne en rond après 2 essais, arrêtez : reformulez avec le message d'erreur exact et le fichier concerné, ou passez au chat Claude.
4. Notez l'incident dans `journal-ia.md` : c'est du matériel pour vos « 3 enseignements » (bonus +15 points).

## 9. Traces IA à conserver
- Sessions Copilot : exportez-les en Markdown (`--share` en mode non interactif ; vérifiez la commande interactive avec `/help`).
- Conversation Claude : copiez ou exportez la conversation.
- `AGENTS.md`, `.github/agents/`, `openspec/` (specs, changes, archives) : montrent comment vous pilotez l'IA.
- `traces-ia/journal-ia.md` et `LISEZMOI.md` complété.
- **Avant l'envoi, relisez tout** : aucune clé, aucun mot de passe, aucune donnée personnelle.

## 10. Pièges fréquents sous Windows
- Dépôt hors de OneDrive (`C:\dev\…`).
- `copilot` ou `openspec` « non reconnu » : le dossier `%APPDATA%\npm` doit être dans le PATH ; rouvrez un terminal après modification.
- Fin de ligne : si Git signale des avertissements CRLF, `git config core.autocrlf true`.
- Docker : démarrez Docker Desktop avant `docker compose up`.

## 11. Check-list avant envoi (mardi/mercredi, objectif 20h00)
- [ ] Dépôt public, historique intact, dernier commit poussé
- [ ] `README.md`, `INSTALL.md`, `docs/MODELE.md`, `docs/DECISIONS.md` (vos réponses aux 5 questions), variables d'environnement cohérentes avec `compose*.yaml`
- [ ] `docker compose up` testé sur un dossier neuf
- [ ] Tests verts, `schema:validate` vert
- [ ] Note conceptuelle d'une page en PDF
- [ ] ZIP des traces IA nettoyé, avec `LISEZMOI.md`
- [ ] Email à pfe@educationmedia.ma : lien du dépôt, sujet 4, note PDF, ZIP
