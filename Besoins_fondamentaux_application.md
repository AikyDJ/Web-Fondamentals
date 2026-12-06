
### 1. Authentification (Connexion & Sécurité)

* [ ] Créer la table `users` (`id`, `email`, `password_hash`, `role`, `login_attempts`, `locked_until`, `created_at`).
* [ ] Implémenter les routes `GET /login`, `POST /login`, `GET /register`, `POST /register` et `POST /logout`.
* [ ] Hacher les mots de passe avec `password_hash($pwd, PASSWORD_DEFAULT)` et vérifier avec `password_verify()`.
* [ ] Configurer les sessions PHP sécurisées (`session_regenerate_id(true)` à la connexion) ou un jeton JWT avec une date d'expiration (`exp`) stockée dans un fichier `.env` (jamais en dur dans le code).
* [ ] **Anti-pièges :** Afficher un message générique en cas d'échec (« Identifiants incorrects ») et bloquer temporairement après 5 tentatives échouées.

### 2. Autorisation (Rôles & Droits d'accès)

* [ ] Définir les rôles en base : `admin` (scolarité/professeur) et `etudiant`.
* [ ] Créer un middleware FlightPHP (`Flight::before('start', ...)` ou filtre de route) pour vérifier la session active sur les routes protégées (`/etudiants/*`, `/dashboard`).
* [ ] Restreindre les actions d'écriture (`POST`, `PUT`, `DELETE`) aux seuls rôles `admin`.
* [ ] **Anti-pièges :** Vérifier côté serveur que l'étudiant connecté ne peut consulter/modifier que son propre dossier (`$_SESSION['user_id'] === $etudiant['user_id']`) pour éviter les failles IDOR via l'URL.

### 3. Navigation & Structure des routes

* [ ] Organiser le routeur FlightPHP avec une URL claire par écran (`/`, `/dashboard`, `/etudiants`, `/etudiants/create`, `/etudiants/@id`, `/etudiants/@id/edit`).
* [ ] Créer un layout global (`views/layout.php`) incluant une barre de navigation dynamique selon le rôle (`admin` vs `etudiant`) et un fil d'Ariane (Breadcrumb).
* [ ] Surcharger la méthode `Flight::map('notFound', ...)` pour afficher une vue `views/404.php` propre avec un bouton de retour vers l'accueil.
* [ ] **Anti-pièges :** Éviter les liens morts et conserver les paramètres `GET` dans l'URL pour que le rafraîchissement (`F5`) ne casse pas la page.

### 4. Liste des étudiants (`/etudiants`)

* [ ] Créer une requête SQL paginée (`LIMIT` et `OFFSET`) pour afficher les étudiants par lots (ex. 20 par page) dans un tableau HTML.
* [ ] Ajouter une barre de recherche (par nom, prénom ou matricule) et des filtres (par filière, niveau ou statut) passés en paramètres `GET` (`?q=...&filiere=...`).
* [ ] Implémenter le tri dynamique côté SQL (`ORDER BY` sécurisé via une liste blanche de colonnes autorisées).
* [ ] **Anti-pièges :** Ajouter un *debounce* (délai de 300ms) si la recherche est en AJAX, préserver les filtres lors du changement de page, et afficher un bloc « Aucun étudiant trouvé » si la requête renvoie 0 résultat.

### 5. Fiche Détail d'un étudiant (`/etudiants/@id`)

* [ ] Charger les informations principales de l'étudiant (état civil, matricule, photo) et ses données liées (notes, absences, paiements) via des jointures SQL (`JOIN`) ou requêtes groupées.
* [ ] Ajouter un historique des modifications ou inscriptions annuelles.
* [ ] Afficher les boutons d'action (« Modifier », « Supprimer », « Retour à la liste ») uniquement si le rôle le permet.
* [ ] **Anti-pièges :** Gérer le cas où `@id` n'existe pas en base (renvoyer une erreur 404 propre) et éviter les requêtes N+1 dans les boucles d'affichage.

### 6. Formulaire (Ajout & Modification)

* [ ] Créer les vues `create.php` et `edit.php` avec des champs typés HTML5 (`type="email"`, `type="date"`, `select` pour les filières).
* [ ] Implémenter une validation stricte côté serveur dans FlightPHP (vérification des champs obligatoires, format d'e-mail, unicité du matricule).
* [ ] Ajouter un jeton CSRF caché dans chaque formulaire et le vérifier à la soumission.
* [ ] **Anti-pièges :** En cas d'erreur de validation, réinjecter les données déjà saisies (`old input`) et afficher des messages précis sous chaque champ concerné. Désactiver le bouton *Submit* au clic en JS pour éviter les doubles envois.

### 7. Suppression sécurisée

* [ ] Ajouter une colonne `deleted_at` (DATETIME nullable) dans la table `etudiants` pour pratiquer la **suppression logique (Soft Delete)**.
* [ ] Mettre en place une boîte de dialogue de confirmation avant toute suppression.
* [ ] Créer une vue « Corbeille » permettant à l'administrateur de restaurer un dossier supprimé par erreur ou de le purger définitivement.
* [ ] **Anti-pièges :** Vérifier les droits `admin` côté serveur sur la route `POST /etudiants/@id/delete` et gérer proprement les dépendances (notes/inscriptions liées) sans laisser d'enregistrements orphelins.

### 8. Tableau de bord (`/dashboard`)

* [ ] Afficher 3 à 4 indicateurs clés (KPI) via des requêtes `COUNT` / `SUM` optimisées : effectif total actif, taux de réussite/moyenne générale, nouveaux inscrits du mois, dossiers incomplets.
* [ ] Intégrer un graphique simple (ex. répartition des étudiants par filière via Chart.js) et un filtre par année universitaire.
* [ ] Ajouter une zone d'alertes (ex. étudiants en situation d'abandon ou paiements en retard) et des raccourcis (« + Nouvel étudiant »).
* [ ] **Anti-pièges :** S'assurer que les chiffres du dashboard utilisent exactement les mêmes filtres (`deleted_at IS NULL`) que la page de liste pour éviter toute incohérence.

### 9. Profil & Paramètres utilisateur (`/profil`)

* [ ] Permettre à l'utilisateur connecté de consulter et mettre à jour ses informations personnelles (téléphone, photo de profil, préférences d'affichage).
* [ ] Créer un formulaire dédié au changement de mot de passe exigeant la saisie de l'**ancien mot de passe** avant validation.
* [ ] **Anti-pièges :** Ne jamais inclure le champ `role` dans le formulaire de mise à jour du profil (même en `hidden`) et stocker les préférences (langue, thème) en base de données pour les conserver entre les sessions.

### 10. Retour utilisateur (Feedback & UX)

* [ ] Créer un système de **Flash Messages** en session (`$_SESSION['flash'] = ['type' => 'success', 'msg' => '...']`) affiché et vidé automatiquement au chargement du layout.
* [ ] Intercepter les exceptions PDO/PHP globalement via `Flight::map('error', ...)` pour logger l'erreur technique côté serveur et afficher un message propre à l'utilisateur.
* [ ] **Anti-pièges :** Accompagner les codes couleur (vert/rouge) d'icônes ou de textes explicites, et laisser les messages d'erreur visibles jusqu'à ce que l'utilisateur les ferme ou corrige son action.