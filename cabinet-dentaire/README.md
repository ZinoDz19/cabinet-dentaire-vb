# DentaCare : gestion d'un cabinet dentaire

Mini-projet « PHP : les concepts fondamentaux ». PHP 8.2+ natif, POO, PDO/MySQL, sessions, HTML5, CSS3 pur et JavaScript vanilla.
Aucun framework, aucun Composer, aucune bibliothèque externe.

## 1. Installation sous XAMPP (Windows)

**Prérequis** : XAMPP avec **PHP 8.2 ou plus** (vérifiez dans le panneau XAMPP > Shell : `php -v`). Extensions `pdo_mysql` et `mbstring` activées (c'est le cas par défaut).

1. Démarrez **Apache** et **MySQL** dans le panneau de contrôle XAMPP.
2. Copiez le dossier `cabinet-dentaire` dans `C:\xampp\htdocs\`.
3. Ouvrez **http://localhost/phpmyadmin**, onglet **Importer**, choisissez `database/schema.sql`, cliquez sur **Importer**.
   (Le script crée la base `cabinet_dentaire`, les tables, les contraintes et les données de test. Il **supprime** les tables existantes.)
4. Vérifiez `config/database.php` : par défaut `root` sans mot de passe (réglage XAMPP). Adaptez si besoin.
5. Ouvrez **http://localhost/cabinet-dentaire/public/**

> Si PHP < 8.2 : l'application ne démarrera pas (enums, `readonly`...). Mettez XAMPP à jour.

### Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Secrétaire | secretaire@cabinet.dz | `Secret@2026` |
| Praticien (Dr Benali) | dr.benali@cabinet.dz | `Praticien@2026` |
| Praticien (Dr Haddad) | dr.haddad@cabinet.dz | `Praticien@2026` |
| Praticien (Dr Messaoud) | dr.messaoud@cabinet.dz | `Praticien@2026` |

Ces mots de passe sont publics : **à changer avant tout usage réel**. Pour créer un compte (hash généré par `password_hash()`) :

```
php database/create_users.php "Nom complet" email@exemple.dz "MotDePasse" secretaire
php database/create_users.php "Nom complet" email@exemple.dz "MotDePasse" praticien 2
```

### Réglages (`config/config.php`)
Devise (DA), fuseau horaire, jours d'ouverture (par défaut dimanche à jeudi), horaires (08:00-18:00), durées proposées, règle « réalisé seulement après l'heure de début », pagination.

## 2. Architecture

```
bootstrap.php        initialisation commune (autoload, config, erreurs, session)
config/              config.php (application), database.php (connexion)
src/Core/            Autoloader, Config, Database (PDO), Session, Csrf, Validator, Paginator, ErrorHandler, helpers.php
src/Enums/           Role, StatutRendezVous
src/Interfaces/      RepositoryInterface
src/Models/          AbstractModel > Personne > Patient / Praticien / Utilisateur ; Soin ; RendezVous
src/Repositories/    TOUT le SQL (requêtes préparées PDO) : un repository par entité + StatistiqueRepository
src/Services/        AuthService, RendezVousService (anti-chevauchement, transactions), FacturationService
src/Controllers/     AbstractController + un contrôleur par module (rôles, CSRF, validation, choix de la vue)
src/Exceptions/      AppException > Validation / Authentication / Authorization / NotFound / Conflict / Database
public/              seul dossier destiné à Apache : pages fines, api/ (JSON), assets/ (css, js)
templates/           vues HTML (header, sidebar, footer + une vue par page)
database/            schema.sql, create_users.php
tests/               e2e.sh (tests HTTP), concurrency.sh (réservations simultanées)
```

**Flux d'une requête** : `public/patients/index.php` charge `bootstrap.php` puis appelle `PatientController::handle()`. Le contrôleur vérifie connexion, rôle et CSRF, appelle Validator / Services / Repository (SQL via PDO), puis affiche un template. Les appels `fetch()` suivent le même chemin et reçoivent du JSON (`public/api/`) ou un fragment HTML (recherche de patients).

### Modifications par rapport au modèle du TP
| Ajout | Raison |
|---|---|
| `rendez_vous.date_fin` | Impossible de détecter un chevauchement sans heure de fin. |
| `rendez_vous_soins.tarif_applique` | Fige le tarif à la réalisation : modifier un tarif ne change pas les anciennes factures ni le chiffre d'affaires passé. |
| `NOT NULL` sur `patient_id` / `praticien_id` | Un rendez-vous sans patient ni praticien n'a pas de sens. |
| Contraintes `CHECK` | `date_fin > date_rdv`, `tarif >= 0`, cohérence rôle / `praticien_id` (ignorées par MySQL 5.7, appliquées par MySQL 8 et MariaDB). |
| Pas de table `factures` | Le montant est calculé depuis les soins ; la facture est une page imprimable d'un rendez-vous réalisé. |
| `src/Core`, `Enums`, `Interfaces`, `templates/<module>`, `public/api`, `bootstrap.php` | Séparation des responsabilités et absence de duplication. |

### Rôles
- **Secrétaire** : tout (patients, praticiens, soins, rendez-vous, agenda global, statistiques globales).
- **Praticien** : consulte patients et catalogue de soins ; voit uniquement **ses** rendez-vous, son agenda et ses statistiques ; peut saisir les soins et marquer « réalisé » **ses** rendez-vous. Le périmètre est imposé côté serveur (un paramètre `praticien_id` falsifié est ignoré).

### Règle anti-chevauchement
`RendezVousService` ouvre une **transaction**, verrouille la ligne du praticien (`SELECT ... FOR UPDATE`), vérifie le chevauchement (`début_existant < fin ET fin_existant > début`, annulés ignorés), insère, puis valide. Deux réservations simultanées pour un même praticien sont donc exécutées l'une après l'autre. Contrôle supplémentaire côté navigateur : l'API `api/disponibilite.php` informe l'utilisateur en direct.

### Notions POO illustrées
Classes/objets/constructeurs (promotion de propriétés PHP 8), propriétés typées, encapsulation (`private`, `protected`, `public`), héritage (`AbstractModel > Personne > Patient`), classes abstraites, interface (`RepositoryInterface`, `JsonSerializable`), polymorphisme (`getNomComplet()`, `httpStatus()` des exceptions), méthodes statiques (`Config::get`, `Patient::fromArray`, `Csrf::token`), enums, exceptions personnalisées avec `try/catch`, covariance des types de retour.

### Sécurité
Requêtes préparées PDO exclusivement (valeurs des filtres `LIKE` échappées) ; `htmlspecialchars` via `e()` ; validation serveur systématique (le JS n'est qu'un confort) ; `password_hash` / `password_verify` + re-hachage automatique ; `session_regenerate_id(true)` à la connexion ; cookie de session `HttpOnly` + `SameSite` ; expiration par inactivité ; jeton CSRF sur tous les POST (déconnexion comprise) ; limitation des tentatives de connexion (5 échecs = 5 min) ; message de connexion identique pour e-mail inconnu ou mot de passe faux ; contrôle de rôle et de propriété sur chaque action ; transactions PDO ; en-têtes CSP (aucun script ni style inline), `X-Frame-Options`, `nosniff` ; `.htaccess` interdisant l'accès direct à `src/`, `config/`, `templates/`, `database/` ; erreurs techniques journalisées, jamais affichées (sauf `APP_DEBUG=1`).

## 3. Tests réalisés

Exécutés pour de vrai avec PHP 8.3 + MariaDB 10.11 (serveur interne PHP) :

```
./tests/e2e.sh                 # 102 vérifications HTTP : authentification, rôles, CRUD, validation, XSS, injection SQL,
                               # CSRF, chevauchement, soins, tarifs figés, facture, statistiques, déconnexion
./tests/concurrency.sh URL 10  # 10 clients réservent le même créneau simultanément : 1 seul réussit
```
Voir la section « Limites » pour ce qui n'a PAS été testé.

## 4. Limites connues (honnêtes)
- **Affichage non testé dans un navigateur** : CSS, responsive, graphiques Canvas, modale de confirmation et validation JavaScript ont été écrits avec soin et leur syntaxe JavaScript vérifiée (`node --check`), mais je n'ai pas pu les voir s'afficher. Testez-les et signalez tout défaut visuel.
- Testé sur MariaDB 10.11 et non sur le MySQL/MariaDB exact de votre XAMPP.
- Pas d'écran d'administration des utilisateurs (comptes créés par `create_users.php`), pas de vérification de chevauchement côté patient, pas de HTTPS (à configurer sur Apache en production).
- La limitation des tentatives de connexion est liée à la session : un attaquant qui supprime son cookie la contourne (en production : limitation par IP côté base ou serveur).

## 5. Erreurs fréquentes et corrections
| Symptôme | Cause | Correction |
|---|---|---|
| « Connexion à la base de données impossible » | MySQL arrêté, base non importée, mauvais identifiants | Démarrer MySQL ; importer `schema.sql` ; corriger `config/database.php` |
| Page blanche / erreur 500 | PHP < 8.2 ou extension manquante | `php -v` ; activer `mbstring` et `pdo_mysql` dans `php.ini` |
| Liens et CSS cassés (404) | Mauvaise URL | Utiliser `http://localhost/cabinet-dentaire/public/` |
| « Jeton de sécurité invalide » | Session expirée ou page ouverte trop longtemps | Recharger la page |
| « Le cabinet est fermé ce jour-là » | Jour hors `open_days` | Adapter `config/config.php` |
| Suppression refusée | Clé étrangère `RESTRICT` : l'entité a un historique | Comportement voulu |
