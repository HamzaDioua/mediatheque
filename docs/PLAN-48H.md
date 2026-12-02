# Plan 48 h — sujet 4 (échéance : mercredi 2 décembre, 22h00 Maroc → visez 20h00)

> Plan initial : les objectifs et étapes ci-dessous décrivent ce qui était prévu. L'état livré est résumé dans `README.md` ; les comptes et consignes de lancement à jour sont dans `INSTALL.md`.

## Principes d'économie et de fiabilité
1. **Un prompt = une tranche livrable**, vérifiable et committable. Gros prompts précis plutôt que beaucoup de petits : sur un quota limité, c'est le nombre de requêtes qui compte.
2. **Zéro IA pour le mécanique** : `composer create-project`, `composer require`, `make:*`, `git`. Gratuit et fiable.
3. **La spécification vit dans des fichiers** (`AGENTS.md`, `docs/`), pas dans les prompts : l'agent les lit, vous ne les retapez pas.
4. **Plan avant code** pour les tranches complexes (Shift+Tab ou `/plan`). Relisez le plan, corrigez-le, puis laissez exécuter.
5. **Sous-agents = contextes séparés** : `tester` écrit les tests depuis les règles (sans voir le code), `symfony-dev` implémente, `reviewer` relit le diff avec un regard neuf. Séquentiellement, jamais en parallèle (chaque agent consomme des crédits).
6. **Après chaque tranche** : vérifications vertes → vous relisez `git diff` → commit. Jamais l'inverse.
7. **`/compact`** entre deux tranches ; relancez une session neuve à chaque niveau pour garder un contexte léger.
8. **Pas de mode « tout autoriser »** : validez les commandes proposées, surtout `rm`, `drop`, `git`.
9. **Quand l'IA se trompe** : demandez un test qui reproduit le bug *avant* la correction. Notez-le dans `traces-ia/journal-ia.md` (2 lignes) : c'est le contenu de vos « 3 enseignements ».

## Budget Copilot Student (crédits limités, modèle choisi automatiquement)
Le plan Student a des complétions illimitées dans l'éditeur, mais une allocation mensuelle de crédits IA pour le chat et les agents (annoncée à 200 par GitHub ; vérifiez le chiffre actuel et la date de réinitialisation sur votre tableau de bord GitHub Copilot). Le modèle est choisi par la sélection automatique : on ne peut pas en forcer un.
Répartition conseillée :
- **Copilot CLI** : seulement les tâches mécaniques et volumineuses (prompts 1a, 1b, 1c, Docker).
- **Chat Claude** : le cœur logique du niveau 2 (services, tests, relecture). Copiez les fichiers, lancez les vérifications, committez avec `[ia]`.
- **Extension Copilot dans VS Code** : complétions illimitées pour le code de liaison (Twig, formulaires, requêtes simples).
- **Sous-agents** : chaque appel consomme des crédits. N'utilisez `reviewer` qu'une fois, en fin de niveau 2 ; `tester` et `symfony-dev` sont surtout utiles si vous avez assez de crédits (sinon, jouez ces rôles dans le chat Claude avec les mêmes instructions).
- Dernier recours : passer de Student à Pro (10 $/mois) en gardant les avantages du pack.

## Ordre recommandé (sécuriser les points d'abord)
Niveau 1 → 2 → **5 (Docker, 8 pts, testé tôt)** → 3 → 4 → documents finaux.

| Quand | Quoi |
|---|---|
| Ce soir (30/11) | Phase 0 + prompt 1a |
| Demain matin (01/12) | Prompts 1b, 1c, puis niveau 2 |
| Demain après-midi | Docker (5), début niveau 3 |
| 02/12 matin | Fin niveau 3, niveau 4 |
| 02/12 après-midi | Docs, note conceptuelle (PDF), ZIP traces, envoi à 20h au plus tard |

---

## Phase 0 — Squelette (sans IA, ~30 min)
Vérifiez : `php -v` (≥ 8.2), `composer -V`, `git --version`, `docker -v`.

```cmd
cd /d C:\dev
composer create-project symfony/skeleton:"7.4.*" mediatheque
cd mediatheque
git init
composer require webapp easycorp/easyadmin-bundle symfony/http-client
composer require --dev symfony/test-pack orm-fixtures fakerphp/faker
```
Copiez le contenu du kit (AGENTS.md, .github/, docs/, traces-ia/) à la racine. Créez `compose.yaml` pour MySQL seul (l'app tourne en local pendant le dev ; le Docker complet vient en phase 5) :
```yaml
services:
  db:
    image: mysql:8.0
    environment:
      MYSQL_ROOT_PASSWORD: root
      MYSQL_DATABASE: mediatheque
    ports: ["3306:3306"]
    volumes: [db_data:/var/lib/mysql]
volumes:
  db_data:
```
Dans `.env.local` (non versionné) : `DATABASE_URL="mysql://root:root@127.0.0.1:3306/mediatheque?serverVersion=8.0&charset=utf8mb4"`. Ne copiez pas `.env` tel quel vers `.env.example` ; un éventuel fichier d'exemple ne doit contenir que des valeurs fictives ou des placeholders. Dans le dépôt actuel, `compose.yaml` fournit la configuration du conteneur de développement.
```cmd
docker compose up -d db
git add -A
git commit -m "chore: squelette Symfony 7.4, MySQL, kit d'instructions IA"
```
Créez le dépôt public sur GitHub, `git remote add origin …`, `git push -u origin main`. **Poussez après chaque commit.**

Lancez `copilot` dans le dossier ; la première fois, `/login`. Ne lancez pas `/init` : AGENTS.md existe déjà et éviter un second fichier d'instructions évite de payer son contenu deux fois.

---

## Niveau 1 — Modéliser

### Prompt 1a — entités et migration (mode plan d'abord)
```
Lis AGENTS.md, docs/enonce/sujet-4-mediatheque.md, docs/MODELE.md, docs/DECISIONS.md.
Utilise l'agent architect pour valider que le modèle couvre le niveau 1 à 3 et liste les trous (réponse courte).
Puis implémente toutes les entités Doctrine (attributs PHP) du modèle, avec enums, contraintes d'unicité (barcode, isbn, memberNumber), index sur (copy, returnedAt) et (member, returnedAt), et UNE migration. Ne crée pas encore de fixtures ni d'écrans.
Vérifie : doctrine:schema:validate et doctrine:migrations:migrate sur la base locale. Résumé en 10 lignes.
```
Vérifiez la migration à la main (lisez le SQL), puis commit `[ia] feat: modèle de données et migration`.

### Prompt 1b — données de démonstration
```
Crée des fixtures DoctrineFixturesBundle + Faker (locale fr_FR) : 3 sites, 3 formules (voir DECISIONS.md), des œuvres, éditions (livres, BD, DVD) et exemplaires répartis sur les sites, 60 adhérents, des prêts passés, des prêts en cours dont certains en retard, quelques réservations en file d'attente, un transfert en cours, un exemplaire perdu et un abîmé. Seed fixe pour des données reproductibles. Comptes : admin@mediatheque.test, bibliothecaire@mediatheque.test, adherent@mediatheque.test (mot de passe documenté dans INSTALL.md, hash correct). Les données doivent respecter les règles (pas de prêt sur un exemplaire déjà prêté).
Vérifie : doctrine:fixtures:load puis requêtes de contrôle de cohérence. Résumé en 10 lignes.
```

### Prompt 1c — back-office
```
Avec EasyAdmin, crée un back-office /admin (accès ROLE_LIBRARIAN) pour : Work, Edition, Contributor, Copy, Member, MembershipPlan, Site, Loan (lecture seule pour l'instant), Reservation, Penalty. Recherche et filtres utiles (statut, site, ISBN, titre). Pas de logique métier ici.
Vérifie que /admin charge sans erreur (test fonctionnel minimal). Résumé en 10 lignes.
```

---

## Niveau 2 — Règles métier (le cœur : 15 pts + 10 pts de tests)

### Variante recommandée : OpenSpec (voir `docs/GUIDE-UTILISATION.md`)
Les règles du niveau 2 sont déjà rédigées et validées dans `openspec-pack/changes/` (6 changes). Suivez la boucle de la section 6 du guide, dans cet ordre : `add-lending-rules` → `add-penalties` → `add-reservation-queue` → `add-site-transfers`. Les prompts 2a/2b/2c ci-dessous restent valables si vous préférez ne pas utiliser OpenSpec ; ne faites pas les deux.

### Prompt 2a — tests d'abord (agent `tester`)
```
Utilise l'agent tester. À partir de l'énoncé (niveau 2) et de docs/DECISIONS.md, écris les tests PHPUnit des règles :
1. prêts simultanés et durée selon la formule ; refus au-delà du plafond ; abonnement expiré ; pénalités impayées au-dessus du seuil ;
2. un exemplaire ne peut pas être prêté deux fois ; deux demandes simultanées sur le dernier exemplaire (un seul gagne) ;
3. réservation : file FIFO par édition, premier servi au retour, délai de mise de côté puis expiration vers le suivant, réservation d'un document présent dans l'autre site → transfert ;
4. prolongation refusée si quelqu'un attend, ou si le plafond de prolongations est atteint ;
5. pénalité de retard (jour exact de l'échéance = 0, +1 jour = tarif), exemplaire perdu, exemplaire abîmé ;
6. circulation entre sites : statuts de l'exemplaire pendant le transfert.
Utilise MockClock. Ne lis pas src/Service. Ces tests peuvent échouer (services absents).
```
Commit `[ia] test: règles métier niveau 2 (rouge)`.

### Prompt 2b — implémentation (agent `symfony-dev`, en mode plan)
```
Utilise l'agent symfony-dev. Implémente uniquement les règles encore manquantes en réutilisant les services présents (`LoanService`, `LendingPolicy`, `ReservationService`, `ReservationQueue`, `PenaltyService`) et les exceptions métier ; ne réécris pas les règles déjà couvertes. Les transferts métier restent une tranche séparée (`add-site-transfers`). Transactions et verrou pessimiste selon `AGENTS.md`. Si un test te paraît faux, arrête-toi et explique.
Définition de « terminé » d'AGENTS.md ; cite les résultats réels.
```

### Prompt 2c — relecture (agent `reviewer`)
```
Utilise l'agent reviewer sur le diff du niveau 2.
```
Corrigez les « Bloquant », committez. Ajoutez ensuite l'écran bibliothécaire de prêt / retour / prolongation (prompt court, 1 requête).

---

## Niveau 5 — Docker (8 pts, à faire tôt)
```
Crée un environnement Docker complet : Dockerfile PHP 8.3 (extensions pdo_mysql, intl, opcache, zip), nginx ou FrankenPHP, MySQL 8, tout dans compose.yaml. Au premier `docker compose up` : composer install, attente de la base, migrations, fixtures de démonstration (idempotent). Variables dans .env.example. Rédige INSTALL.md : prérequis, installation, URL, comptes de démonstration, dépannage courant (ports occupés, base pas prête, droits de fichiers sous Windows). Ne touche pas au code métier.
```
**Testez sur une machine propre** (autre dossier, `docker compose down -v`, puis `docker compose up --build`). Commit seulement si ça marche.

---

## Niveau 3 — Produit
- Spécification déjà écrite : change `add-member-area-and-access` (rôles, catalogue, espace adhérent, statistiques).
- **3a** Authentification, rôles (ROLE_MEMBER, ROLE_LIBRARIAN, ROLE_ADMIN), `access_control`, inscription adhérent, tests d'accès (un adhérent ne voit pas les données d'un autre).
- **3b** Catalogue public avec recherche (titre, auteur, ISBN, support, site, disponibilité) + page document avec bouton « réserver ».
- **3c** Espace adhérent : prêts en cours, prolongation, réservations (position dans la file), historique, pénalités.
- **3d** Statistiques : taux de rotation, documents les plus empruntés, jamais empruntés (requêtes DQL/SQL agrégées, pas de calcul en PHP).
Un prompt par sous-tranche, chacun avec : « lis AGENTS.md ; vérifie ; résumé en 10 lignes ».

## Niveau 4 — Open Library
Spécification déjà écrite : change `add-open-library-import`. Prompt alternatif sans OpenSpec :
```
Crée un OpenLibraryClient (Symfony HttpClient, timeout, gestion 404/erreurs réseau) qui, à partir d'un ISBN, renvoie titre, auteurs, éditeur, couverture (vérifie le format exact des réponses avec un appel réel d'essai et décris-le avant de coder). Service d'import : crée ou complète une Edition selon la décision n°5 de DECISIONS.md (le catalogue fait foi, jamais d'écrasement, needsReview si incomplet). Import à l'unité (formulaire admin) et par lot (liste d'ISBN, rapport succès / ignorés / erreurs, une erreur n'arrête pas le lot). Tests avec MockHttpClient : aucun appel réseau dans les tests.
```

## Finitions
1. `README.md` (sujet, niveaux atteints, reste à faire, lancement), complétez `docs/MODELE.md` et `docs/DECISIONS.md` avec VOS choix.
2. Note conceptuelle d'une page (PDF) : pourquoi ce sujet, découpage, choix, ordre suivi, place de l'IA, une semaine de plus.
3. Archive des traces : sessions Copilot, conversation Claude, `AGENTS.md`, `.github/agents/`, `journal-ia.md`, `LISEZMOI.md` complété. Copilot CLI sait exporter une session en Markdown (`--share` en mode non interactif ; vérifiez la commande interactive avec `/help`). **Retirez clés, mots de passe, données personnelles.**
4. Envoi à pfe@educationmedia.ma : lien du dépôt, sujet 4, note PDF, ZIP des traces.
