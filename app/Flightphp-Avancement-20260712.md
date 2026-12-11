# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ                                       | Valeur |
| ------------------------------------------- | ------ |
| Membre 1 (nom, prénom)                      | …      |
| ETU 1 (numéro étudiant du membre 1)         | …      |
| Membre 2 (nom, prénom)                      | …      |
| ETU 2 (numéro étudiant du membre 2)         | …      |
| Contexte choisi (gargote, papeterie, autre) | …      |
| Nom du projet                               | …      |
| Adresse du dépôt Git                        | …      |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | À faire | … |
| 2 | Environnement installé | À faire | … |
| 3 | Premier « Hello » avec Flight | À faire | … |
| 4 | Cahier des charges lu et note de recherche commencée | À faire | … |
| 5 | Modèle de données et base SQLite | À faire | … |
| 6 | Première entité de bout en bout (clients) | À faire | … |
| 7 | Authentification et rôles | À faire | … |
| 8 | Maquettes et retours visuels | À faire | … |
| 9 | Jalon de fin de séance | À faire | … |

---

## Étape 1 : Organisation du binôme

- [ ] Contexte et nom du projet choisis
- [ ] Dépôt Git partagé créé, les deux membres y ont accès
- [ ] `.gitignore` en place (au minimum `vendor/`)
- [ ] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** …

**Difficultés rencontrées :** …

---

## Étape 2 : Environnement

- [ ] PHP installé (version : …)
- [ ] Composer installé (version : …)
- [ ] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [ ] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** …

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : minimal / squelette (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

…

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action                         | Visiteur | Utilisateur | Gestionnaire | Administrateur |
| ------------------------------ | -------- | ----------- | ------------ | -------------- |
| /acceuil                       | x        | x           | x            | x              |
| /tableau-de-bord               |          |             | x            | x              |
| /relever-compteur              |          | x           | x            | x              |
| /payement                      |          | x           |              |                |
| /list-client                   |          |             | x            | x              |
| Ajout-suppression(Client-User) |          |             |              | x              |
| Suppression-Relever            |          |             | x            | x              |
| Modification-information       |          |             | x            | x              |

**Pistes de recherche traitées :**

| Piste                      | Réponse en 3 à 5 lignes                                                                                                                                                                   | Source consultée           |
| -------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------- |
| Connexion anti brute force | Creation d'un model special pour identifier l'IP d'un user et compter le nombre d'attempt pour eviter un simple curl afin d'essayer de faire une brute force des connexion possible. <br> | PHP DOCS - GEMINI GOOGLE   |
| MidleWare                  | Ajout d'une fonction de middleware pour verifier a chaque route la connexion, le role et le reste de session de l'user                                                                    | PHP documentation officiel |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Relever Compteur -> Cle etrangere pour Client et Consommation. Aucune possibilite de suppression dans base, juste supprimer de liste, visible etat.
Tentative de Connexion -> Chercher IP comme identifiant et suppression toutes 24h de temps afin d'eviter brute force
**Difficultés rencontrées :** Chercher ou mettre la tentative au debut de la conception de base de donnee

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction                                            | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| --------------------------------------------------- | ---- | ---------- | -------------------------------------- |
| Liste                                               | [ x] | 9/12/2026  | 3936                                   |
| Pagination                                          | [ x] | 10/12/2026 | 3936                                   |
| Détail                                              | [ x] | 10/12/2026 | 3936                                   |
| Page 404 pour un identifiant inexistant             | [ x] | 10/12/2026 | 3936                                   |
| Formulaire de création avec validation côté serveur | [ x] | 9/12/2026  | 3936                                   |
| Modification                                        | [x ] | 11/12/2026 | 3936                                   |
| Suppression avec confirmation                       | [ x] | 11/12/2026 | 3936                                   |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

…

---

## Étape 7 : Authentification et rôles

| Fonction                             | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------ | ---- | ---------- | -------------------------------------- |
| Inscription                          | [ x] | 8/12/2026  | 4235                                   |
| Connexion avec mot de passe haché    | [ x] | 8/12/2026  | 4235                                   |
| Déconnexion                          | [ x] | 8/12/2026  | 4235                                   |
| Protection des pages selon le rôle   | [ x] | 11/12/2026 | 4235                                   |
| Contrôle des droits sur chaque route | [x ] | 11/12/2026 | 4235                                   |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Connexion multiple simplement via curl -> bloquer IP pendant 24h

---

## Étape 8 : Maquettes et retours visuels

- [x] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** 
utilisation d'un style arrondie pour prendre copie du style Apple -> page plus proffessionel 
Utilisation d'un style a couleur simple 2 ton -> Style minimale et mieux adapter pour la page pro


---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée (estimée entre commits) | Réalisé | Reste à faire | Blocages |
| ---- | ----------------------------- | ------- | ------------- | -------- |
| 39e9b26 — 07/12 00:45 · AikyDJ | — | Initialisation du squelette FlightPHP : structure `app/`, config/DI Dice, Twig, migrations posts, tests, documentation AGENTS/SECURITY | Adapter le squelette au contexte Jirama (modèle, seed, vues) — fait ensuite | Aucun |
| ee8e045 — 07/12 16:22 · AikyDJ | ~15 h 37 | Seeder et données de démo : `SeedCommand` (189 l.), schéma SQL Jirama, `SeedCommandTest` (99 l.) | Modèles ActiveRecord, pages Jirama, authentification | Aucun |
| aeefa92 — 08/12 07:15 · Toavina | ~14 h 53 | Maquettes Jirama intégrées : `JiramaController`, `JiramaCspMiddleware`, routes, 8 vues Twig (accueil, compteurs, connexion, facturation, mobile, tableau de bord, utilisateurs), assets, tests | Rendre Tailwind utilisable, passer les assets en offline, corriger les routes | Compréhension de Twig ; ressources Tailwind |
| 3d93b88 — 08/12 07:22 · Toavina | ~7 min | Renommage des vues `.twig` → `.html` (13 fichiers) pour obtenir du HTML utilisable | Revenir à Twig une fois la mise en page validée (fait plus tard) | Twig |
| 21a94cf — 08/12 07:23 · Toavina | ~1 min | Sorties Tailwind rendues visibles : ajout de `app.css`, adaptation du layout, services et vues, tests mis à jour | Passer polices/images en local et durcir la CSP (fait au commit suivant) | Dépendance au CDN Tailwind |
| 1773706 — 08/12 08:26 · Toavina | ~1 h 04 | Suppression de `public/assets/js/tailwind-config.js` pour préparer le build local/offline | Copier les polices et compiler le CSS localement | Connexion / CDN |
| 83dc2a2 — 08/12 08:27 · Toavina | ~1 min | Assets 100 % offline : `package.json` + `tailwind.config.js`, `resources/css`, copie des polices, images SVG, CSP locale, docs | Images de contenu (JPEG) et finitions des vues | Aucun |
| fe40560 — 08/12 10:23 · AikyDJ | ~18 h 01 | Modèles ActiveRecord (`User`, `Compteur`, `Consommation`, `ReleveConsommation`), schéma SQL ajusté, `JiramaModelsTest` | Repositories, services et seed alignés sur les modèles | Aucun |
| ae49ff9 — 08/12 10:24 · Toavina | ~1 h 57 | Correction des routes Jirama | Images de contenu et finitions front | Aucun |
| 65c8961 — 08/12 11:28 · Toavina | ~1 h 04 | Ajout des images de contenu (barrage, panneau solaire, hero) et mise à jour de la page d'accueil | Mise en page réelle en Twig | Aucun |
| 4e55b35 — 08/12 22:48 · Toavina | ~11 h 20 | Retour aux vues Twig (`.html` → `.twig`) pour un rendu dynamique | Adapter contrôleur et vues au moteur Twig | Twig |
| 14c81ed — 08/12 22:48 · Toavina | ~1 min | Adaptation `JiramaController` + vues à Twig, nettoyage CSS/Tailwind, tests vues/contrôleur | Authentification et protection des routes (commit suivant) | Twig |
| 5ab5954 — 08/12 23:15 · AikyDJ | ~12 h 52 | Liste clients : modèle `Client`, `ClientController`, `ClientService`, migration `create_client`, seed, route, vue utilisateurs | CRUD complet, validation, détail, pagination | Schéma SQLite de `client` incomplet (pas d'`id_user`) |
| eec57a2 — 08/12 23:44 · AikyDJ | ~29 min | Correction/réorganisation du `SeedCommand` (entités Jirama) et du seed SQL | Corriger l'affichage de la liste utilisateurs | Aucun |
| 0f55c92 — 08/12 23:45 · AikyDJ | ~1 min | Correction de la liste utilisateurs (contrôleur, vue, test) | Page détail utilisateur (commit suivant) | Aucun |
| 312076a — 09/12 00:45 · AikyDJ | ~1 h 00 | Détail utilisateur : route, `ClientService`, vue `utilisateur/detail.twig`, liste simplifiée | Création / modification / suppression | Aucun |
| 9b60932 — 09/12 03:33 · Toavina | ~4 h 45 | Noyau auth : `Auth` (login/logout/check via session), `UserRepository`, `AuthController` JSON, routes + wiring services, migration tables jirama, `AuthTest` (106 lignes) | Protéger les routes (fait au commit suivant) ; gestion d'erreurs côté vue connexion | Comprendre Twig |
| d0e6a03 — 09/12 03:42 · Toavina | ~9 min | `AuthMiddleware` : HTML → 302 vers `/connexion`, JSON/AJAX → 401 ; attachement sur les routes ; `AuthMiddlewareTest` (103 lignes) | Limiter les tentatives de connexion (fait au commit suivant) ; CSRF sur le formulaire | Comprendre Twig |
| 05d8c3d — 09/12 09:15 · AikyDJ | ~8 h 30 | Correction des namespaces/chemins des repositories (`Compteur`, `Consommation`, `ReleveConsommation`, `User`) et des routes | Implémenter le `ClientController` | Aucun |
| 827ce69 — 09/12 09:18 · AikyDJ | ~3 min | Implémentation du `ClientController` (liste) et ajustement des routes (63 lignes) | CRUD client complet (repository, service, formulaire) | Aucun |
| f6c6061 — 09/12 13:19 · AikyDJ | ~4 h 01 | CRUD client côté serveur : `ClientRepository` (162 l.), `ClientService` (176 l.), routes, formulaire `form.twig` (79 l.) | Validation, suppression/modification, interface | Aucun |
| 5f0075f — 09/12 22:58 · Toavina | ~19 h | Anti-brute-force : `LoginAttemptRepository` + table `login_attempt` + migration, `LoginResult`, `Auth::attempt()` (5 essais/24 h par IP), service `Csrf`, vues connexion/erreur, seed, tests étendus | Test du blocage dans `AuthControllerTest` (fait au commit suivant) | La partie IP prendre etc |
| eb1f2df — 09/12 23:02 · Toavina | ~4 min | Tests seulement : `AuthControllerTest` (224 lignes), `CsrfTest`, `LoginAttemptRepositoryTest` + petit correctif `ClientController`, README | Un débit only : rien de fonctionnel ne manque ici | Aucun visible |
| af4dfc8 — 10/12 00:23 · AikyDJ | ~11 h 04 | Validation client centralisée : `ValidationException`, `ClientService`, formulaire et liste mis à jour | Suppression et modification côté serveur | Aucun |
| a03b352 — 10/12 00:41 · AikyDJ | ~18 min | Suppression et modification côté serveur : `ClientController`, `ClientService`, `ClientRepository` (330 insertions) | Interface de suppression (confirmation) et d'édition | Aucun |
| 2f99846 — 10/12 00:41 · AikyDJ | ~1 min | Front suppression/modification : `_confirm_delete.twig`, `edit.twig`, JS (`jirama.js`), layout et vues | Pagination, tests, fusion finale | Aucun |
| 84a8d85 — 10/12 00:47 · AikyDJ | ~6 min | Mise à jour du `.gitignore` (ajout de `tests/Unit/`) | Retirer cette règle : les tests doivent rester versionnés | Tests `Unit` ignorés par Git |
| 38134d5 — 10/12 08:43 · AikyDJ | ~7 h 56 | Ajout de la route manquante `GET /{id}/edit` | Pagination | Aucun |
| f65bf07 — 10/12 08:58 · AikyDJ | ~15 min | Déplacement de `ClientService` vers `app/service/User/` (réorganisation) | Pagination et tests | Aucun |
| 60cdf30 — 10/12 11:40 · AikyDJ | ~2 h 42 | Pagination complète : repository (`LIMIT`/`OFFSET`, `countAll`), service (`totalPages`, `getTotalClients`), contrôleur (`?page`), vue (liens) | Fusion finale dans `main` (commit suivant) | Aucun |
| 6a2290e — 11/12 09:14 · AikyDJ | ~21 h 34 | Fusion de `dev` dans `main` via PR #1 : intégration complète du projet (auth, clients, pagination, vues, assets, tests) | — | — |

**Merges d'intégration non détaillés :** `0d55c9e` (front-end → entities), `36e6a7c` (auth → entities), `9401d47` (dev → front-end), `25736bb` (auth → entities), `f78b6cb` (auth → entities), `6a2290e` (dev → main, ligne ci-dessus).

**Points relevés pendant l'analyse :** la table `client` n'a qu'une migration `.mysql.sql` alors que le driver par défaut est SQLite (le script `script/jirama-8-12-2026.sql` crée une table sans `id_user`, alors que les requêtes font `JOIN users u ON c.id_user = u.id`) ; le commit `84a8d85` ajoute `tests/Unit/` au `.gitignore`, ce qui masque les nouveaux tests.

---

## Répartition globale du travail

| Membre | Principales contributions                                                    |
| ------ | ---------------------------------------------------------------------------- |
| 3936   | Surtout les partie qui sont visible dans le site Liste-Pagination-Conception |
| 4235   | Surtout les partie non visible sur le site, Auth-Middle-Maquette             |

---

## Bilan du binôme

**Points réussis :** Maquette, Conception, Les liste-Page, Les Authentification et gestion des pieges

**Difficultés principales du projet :** Conception

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** MiddleWare, Routage et Twig

**Points à reprendre avec l'enseignant :** Twig
