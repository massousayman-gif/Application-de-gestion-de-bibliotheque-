# 📚 Rapport de projet — Application de gestion de bibliothèque

**EMSI — 3IIR**
**Sujet :** Application de gestion de bibliothèque avec Symfony 7.4, React et MySQL
**Encadrant :** M. Youness Tace
**Date de soutenance :** mercredi 30 décembre 2026

| Membre | Rôle | Branche |
|---|---|---|
| **Imad Chibane** | Backend API, règles de gestion, intégration | `dev-imad` |
| **Massous Aymen** | Contrat JSON, entités, migrations | `dev-aymen` |
| **Anass Rhizal** | Données de test (emprunt en retard), première version de l'API adhérents (non intégrée), vérification de l'application | `dev-anass`, `dev-anass-donnees` |

**Démo en ligne :** https://application-de-gestion-de-bibliotheque-production.up.railway.app
(Déployée sur Railway : image Docker avec PHP 8.4, build Vite de React servi par
Symfony sur la même origine, base MySQL managée, fixtures chargées automatiquement
si la base est vide.)

---

## Sommaire

1. [Présentation et objectifs](#1-présentation-et-objectifs)
2. [Analyse du cahier des charges](#2-analyse-du-cahier-des-charges)
3. [Architecture technique](#3-architecture-technique)
4. [Modèle de données](#4-modèle-de-données)
5. [API REST](#5-api-rest)
6. [Sécurité et authentification](#6-sécurité-et-authentification)
7. [Règles de gestion](#7-règles-de-gestion)
8. [Frontend React](#8-frontend-react)
9. [Tests et validation](#9-tests-et-validation)
10. [Difficultés, solutions et perspectives](#10-difficultés-solutions-et-perspectives)

---

## 1. Présentation et objectifs

### 1.1 Contexte

Une bibliothèque doit gérer un catalogue d'ouvrages, les adhérents inscrits et
les emprunts. L'objectif du projet est de réaliser une application web
complète permettant de :

- **consulter** le catalogue (recherche, filtre par catégorie, détail) ;
- **gérer** les livres et les catégories (CRUD administrateur) ;
- **gérer** les adhérents (créer, modifier, changer un mot de passe oublié,
  supprimer) ;
- **enregistrer** les emprunts et les retours en respectant des règles de
  gestion précises ;
- **suivre** l'activité grâce à un tableau de bord chiffré.

### 1.2 Objectifs pédagogiques

- Concevoir une **API REST** avec Symfony 7.4 et Doctrine ORM.
- Mettre en place une **authentification JWT** avec gestion de rôles.
- Développer une **interface React** consommant l'API en JSON.
- Appliquer des **règles de gestion** centralisées côté serveur.
- Travailler en **équipe sur Git** avec branches et Pull Requests.

### 1.3 Périmètre retenu

Le périmètre est celui du **cahier des charges complet** : les 9 modules du
tableau des fonctionnalités (catalogue, recherche, catégories, adhérents,
emprunts, mes emprunts, tableau de bord, authentification, données de test)
ont été livrés.

---

## 2. Analyse du cahier des charges

### 2.1 Tableau des fonctionnalités

| Fonctionnalité | Description | Rôle | Statut |
|---|---|---|---|
| Catalogue | Liste paginée, détail, badge vert/rouge | Les deux | ✅ |
| Recherche | Par titre, **auteur ou catégorie** | Les deux | ✅ |
| Catégories | Créer, modifier, supprimer (lecture pour tous) | Admin | ✅ |
| Adhérents | Créer, consulter, modifier, supprimer, mot de passe oublié | Admin | ✅ |
| Emprunts | Enregistrer un emprunt/retour, filtres en cours/rendu/en retard | Admin | ✅ |
| Mes emprunts | Voir ses emprunts, retards en rouge | Adhérent | ✅ |
| Tableau de bord | Nombre de livres, adhérents, emprunts, retards | Admin | ✅ |
| Données de test | Admin de départ, emprunts en retard | — | ✅ |
| Erreurs JSON | Format unique pour que React affiche les messages | — | ✅ |

### 2.2 Points « à clarifier » — choix retenus

| Sujet | Choix par défaut | Implémentation |
|---|---|---|
| Supprimer un livre/adhérent avec historique | Refusé, même si tout est rendu | **409 Conflict** |
| Supprimer une catégorie avec des livres | Refusé | **409 Conflict** |
| Adhérent en retard | Peut emprunter ; ses retards comptent dans les 3 | ✅ |
| Deux exemplaires du même livre | Refusé | **409 Conflict** |
| Emprunteurs | Les adhérents seulement | **409** si compte admin |
| Tableau de bord | Livres comptés par titre ; emprunts en cours, retards inclus | ✅ |
| ISBN | Obligatoire et unique, format non vérifié | **422** si doublon |
| Mot de passe oublié | Changé par l'administrateur dans la fiche | `PATCH …/mot-de-passe` |

---

## 3. Architecture technique

### 3.1 Pile technologique

| Partie | Technologie | Version |
|---|---|---|
| Langage | PHP | 8.4+ |
| Framework backend | Symfony | 7.4 |
| ORM / migrations | Doctrine ORM + Migrations | — |
| Sécurité | Symfony Security + Lexik JWT | — |
| CORS | NelmioCorsBundle | — |
| Frontend | React + Vite | React 19 |
| Routage frontend | React Router | — |
| HTTP | Axios | — |
| Composants UI | React-Bootstrap | — |
| Forms | React Hook Form | — |
| Base de données | MariaDB (XAMPP) | — |

### 3.2 Architecture générale

```
┌──────────────────────────┐          ┌──────────────────────────────┐
│   Frontend React (5173)  │  JSON    │   Backend Symfony (8000)     │
│                          │ ───────► │                              │
│  Pages (React)           │  Axios   │  Contrôleurs REST            │
│  ├─ intercepteur JWT     │ ◄─────── │  ├─ EventSubscriber (erreurs)│
│  └─ états chargement/    │          │  ├─ Security (JWT + rôles)   │
│     vide/erreur          │          │  ├─ EmpruntService (règles)  │
│                          │          │  └─ Doctrine ORM             │
└──────────────────────────┘          └──────────────┬───────────────┘
                                                     │
                                          ┌──────────▼──────────┐
                                          │  MariaDB « bibliotheque »
                                          └─────────────────────┘
```

### 3.3 Organisation du dépôt

```
Application-de-gestion-de-bibliotheque-/
├── backend/                     # API Symfony 7.4
│   ├── src/Controller/          # 8 contrôleurs REST
│   ├── src/Entity/              # 4 entités
│   ├── src/Service/             # EmpruntService (règles centralisées)
│   ├── src/EventSubscriber/     # erreurs JSON uniques
│   ├── src/DataFixtures/        # données de test
│   └── migrations/              # schéma en base
├── frontend/                    # Application React (Vite)
│   └── src/pages/               # 9 pages
└── README.md                    # installation + diagramme ER
```

---

## 4. Modèle de données

### 4.1 Diagramme entité-association

```mermaid
erDiagram
    CATEGORIE ||--o{ BOOK : contient
    USER ||--o{ EMPRUNT : effectue
    BOOK ||--o{ EMPRUNT : concerne

    CATEGORIE {
        int id PK
        varchar(100) nom UK
    }
    BOOK {
        int id PK
        varchar(255) titre
        varchar(255) auteur
        varchar(20) isbn UK
        int quantiteTotale
        int quantiteDisponible
        int categorie_id FK
    }
    USER {
        int id PK
        varchar(180) email UK
        varchar(255) password
        varchar(100) nom
        varchar(100) prenom
        varchar(20) role
    }
    EMPRUNT {
        int id PK
        date dateEmprunt
        date dateRetourPrevue
        date dateRetourEffective
        int user_id FK
        int book_id FK
    }
```

### 4.2 Choix de conception importants

| Décision | Justification |
|---|---|
| **`statut` non stocké** (`en_cours`, `en_retard`, `retourne`) | Calculé à la lecture par `Emprunt::getStatut()` : évite la corruption de données et les mises à jour nocturnes. |
| **`date_retour_effective = NULL`** | Signifie « pas encore rendu » : un emprunt en cours n'a pas de date de retour. |
| **`quantite_totale` et `quantite_disponible`** | Permet de connaître le stock total et le stock restant sans `COUNT`. |
| **`role` sur `USER`** | Deux rôles simples : `ROLE_ADMIN`, `ROLE_USER`. |
| **Dates en `DATE`** | Le retard se calcule en **jours** (comparer des dates, pas des heures). |

### 4.3 Contraintes d'intégrité

- `book.isbn` **unique** → violation → **422**
- `categorie.nom` **unique** → violation → **422**
- `user.email` **unique** → violation → **422**
- Clés étrangères : supprimer une catégorie avec des livres → **409**
  (`ForeignKeyConstraintViolationException` interceptée)

---

## 5. API REST

### 5.1 Routes

| Méthode | Route | Accès | Description |
|---|---|---|---|
| POST | `/api/login_check` | public | Connexion → `{ token }` |
| GET | `/api/me` | connecté | Profil connecté |
| GET | `/api/books` | public | Catalogue (`?q=`, `?categorieId=`) |
| GET | `/api/books/{id}` | connecté | Détail d'un livre |
| POST | `/api/books` | admin | Créer un livre |
| PUT | `/api/books/{id}` | admin | Modifier un livre |
| DELETE | `/api/books/{id}` | admin | Supprimer (409 si emprunts) |
| GET | `/api/categories` | public | Liste des catégories |
| POST | `/api/categories` | admin | Créer (422 si doublon) |
| PUT | `/api/categories/{id}` | admin | Modifier |
| DELETE | `/api/categories/{id}` | admin | Supprimer (409 si livres) |
| GET | `/api/emprunts/me` | connecté | **Ses** emprunts uniquement |
| GET | `/api/admin/emprunts` | admin | Tous les emprunts (`?statut=`) |
| POST | `/api/admin/emprunts` | admin | Enregistrer un emprunt |
| PATCH | `/api/admin/emprunts/{id}/retour` | admin | Enregistrer un retour |
| GET | `/api/admin/adherents` | admin | Liste des comptes |
| POST | `/api/admin/adherents` | admin | Créer un adhérent |
| GET | `/api/admin/adherents/{id}` | admin | Fiche d'un adhérent |
| PUT | `/api/admin/adherents/{id}` | admin | Modifier la fiche |
| PATCH | `/api/admin/adherents/{id}/mot-de-passe` | admin | Mot de passe oublié |
| DELETE | `/api/admin/adherents/{id}` | admin | Supprimer (409 si historique) |
| GET | `/api/admin/statistiques` | admin | Tableau de bord |

### 5.2 Codes HTTP utilisés

| Code | Signification | Exemple concret |
|---|---|---|
| **200** | OK | `GET /api/books` |
| **201** | Ressource créée | `POST /api/books` |
| **401** | Non authentifié / mot de passe incorrect | Jeton absent, `Invalid credentials.` |
| **403** | Rôle insuffisant | Adhérent sur `/api/admin/*` |
| **404** | Ressource introuvable | `GET /api/books/99999` |
| **409** | Conflit métier | Stock épuisé, 4e emprunt, catégorie avec livres |
| **422** | Validation échouée | ISBN ou nom de catégorie déjà utilisé |
| **400** | Requête invalide | Champs requis manquants, mot de passe < 6 car. |

### 5.3 Format d'erreur JSON unique

CdC : *« Un format d'erreur JSON unique, pour que React affiche les messages. »*

Un `EventSubscriber` (`JsonErrorSubscriber`) intercepte **toute** exception
sous `/api` et la convertit en JSON :

```json
{ "error": "Ressource introuvable." }
```

| Cas | Avant | Après |
|---|---|---|
| Route inconnue (`/api/inexistant`) | Page HTML Symfony | `404 {"error":"…"}` |
| Adhérent sur route admin | Page HTML | `403 {"error":"Accès refusé : rôle insuffisant."}` |
| Mauvaise méthode HTTP | Page HTML | `405 {"error":"…"}` |

Les erreurs métier renvoient leur message métier précis :
`{"error":"ISBN déjà utilisé."}`.

### 5.4 Recherche

`GET /api/books?q=…` filtre côté serveur sur **quatre** champs
(insensible à la casse) :

1. `titre`
2. `auteur`
3. `isbn`
4. **`nom de catégorie`** ← exigence CdC « par titre, auteur ou catégorie »

Le frontend applique un **debounce** de 300 ms pour ne pas surcharger l'API.

---

## 6. Sécurité et authentification

### 6.1 Authentification JWT

```
POST /api/login_check        { "email": "...", "password": "..." }
                        ◄── 200 { "token": "eyJhbGciOi..." }

GET  /api/admin/emprunts     Authorization: Bearer eyJhbGciOi...
                        ◄── 200  ou  401 / 403
```

- Clés RSA générées (`config/jwt/*.pem`), **non publiées** sur GitHub
  (`.gitignore` + `JWT_PASSPHRASE` vide).
- `token_ttl: 86400` (1 jour) — au-delà de la durée par défaut d'1 heure.
- L'**email** est l'identifiant (`username_path`).

### 6.2 Protection des routes

| Public | Connecté | Admin uniquement |
|---|---|---|
| `POST /api/login_check` | `GET /api/me` | `GET/POST /api/books` (écriture) |
| `GET /api/books` | `GET /api/books/{id}` | `/api/categories` (écriture) |
| `GET /api/categories` | `GET /api/emprunts/me` | `/api/admin/*` (toutes) |

Principe rappelé par le CdC : *« Cacher un bouton dans React est seulement
visuel. La vraie protection est la réponse 403 de la API. »*
→ Les routes `/api/admin/**` portent l'attribut `#[IsGranted('ROLE_ADMIN')]` :
un adhérent qui appelle l'API directement reçoit **403**.

### 6.3 Côté React

- Le **token** est stocké dans `localStorage` (risque XSS assumé et documenté).
- Un **intercepteur Axios** ajoute `Authorization: Bearer …` automatiquement.
- Sur **401**, le token est supprimé et l'utilisateur est redirigé vers `/login`.
- La **déconnexion** supprime le token (`localStorage.removeItem`).
- Les éléments d'administration (navbar, liens) ne sont **pas affichés** pour
  un adhérent — mais la protection réelle reste le 403 de l'API.

---

## 7. Règles de gestion

**Toutes les règles sont centralisées dans `EmpruntService`** — jamais dans
React. C'est le point le plus important du projet : une règle cachée dans le
navigateur ne protège rien.

### 7.1 Les 6 règles principales

| # | Règle | Implémentation | Code |
|---|---|---|---|
| 1 | Stock **−1** à l'emprunt, **+1** au retour | `quantiteDisponible` | 200 |
| 2 | Stock épuisé → emprunt refusé | `if ($stock <= 0)` | **409** |
| 3 | Durée **14 jours** | `dateRetourPrevue = dateEmprunt + 14 j` | 201 |
| 4 | **Max 3 emprunts en cours** par adhérent | `count(...)` avant création | **409** au 4e |
| 5 | **Deux exemplaires du même livre** refusés | recherche d'emprunt actif | **409** |
| 6 | Un adhérent ne voit **que ses emprunts** | `findBy(['user' => $moi])` | 200 |

### 7.2 Règles complémentaires

| Règle | Cas | Code |
|---|---|---|
| Emprunteurs = adhérents **seulement** | `POST /api/admin/emprunts` avec un compte admin | **409** |
| Livre avec historique d'emprunts | `DELETE /api/books/{id}` | **409** |
| Adhérent avec historique (même rendu) | `DELETE /api/admin/adherents/{id}` | **409** |
| Supprimer son propre compte / un admin | `DELETE /api/admin/adherents/{id}` | **409** |
| ISBN déjà utilisé | `POST /api/books` | **422** |
| Nom de catégorie déjà utilisé | `POST /api/categories` | **422** |
| Email déjà utilisé | `POST /api/admin/adherents` | **422** |
| Catégorie contenant des livres | `DELETE /api/categories/{id}` | **409** |
| Mot de passe < 6 caractères | `PATCH …/mot-de-passe` | **400** |
| Adhérent en retard | peut emprunter, compte dans les 3 | 201 |

### 7.3 Statut calculé à la lecture

```php
public function getStatut(): string
{
    if ($this->dateRetourEffective !== null) return 'retourne';
    if (new \DateTimeImmutable() > $this->dateRetourPrevue) return 'en_retard';
    return 'en_cours';
}
```

Le statut n'est **jamais stocké** : il est toujours juste à l'affichage.

---

## 8. Frontend React

### 8.1 Pages

| Page | Route | Public | Description |
|---|---|---|---|
| Catalogue | `/` | tous | Recherche (debounce), filtre catégorie, badges, pagination 6/page |
| Détail livre | `/livres/:id` | tous | Fiche du livre, disponibilité |
| Connexion | `/login` | tous | React Hook Form → JWT dans `localStorage` |
| Mes emprunts | `/mes-emprunts` | adhérent | Lecture seule, **retards en rouge** |
| Emprunts | `/admin/emprunts` | admin | Formulaire emprunt/retour, filtres + recherche |
| Adhérents | `/admin/adherents` | admin | CRUD, mot de passe oublié, suppression |
| Tableau de bord | `/admin/statistiques` | admin | Chiffres clés, top livres, emprunts par catégorie |
| Catégories | `/admin/categories` | admin | CRUD complet |
| Nouveau livre | `/admin/livres/nouveau` | admin | Ajout d'un livre |

### 8.2 États d'interface (exigence CdC)

Chaque page gère les trois états :

- **chargement** → `Spinner` ;
- **liste vide** → message informatif (`Alert variant="info"`) ;
- **erreur** → `Alert variant="danger"` avec le message renvoyé par l'API.

### 8.3 Fonctions d'interface notables

- **Badge de retard** dans la navbar (compteur 🔴) et bandeau rouge sur le
  tableau de bord, cliquable → filtre `?statut=en_retard`.
- **Recherche** dans la liste des emprunts admin (adhérent ou livre).
- **Modales** de confirmation pour les actions destructrices (suppression).
- **Responsive mobile** : navbar hamburger, cartes empilées, tableaux
  défilables.
- **Thème EMSI** : vert `#008d36`, bleu marine `#003f7c`.

---

## 9. Tests et validation

### 9.1 Tests unitaires / d'intégration de l'API

Chaque cas a été testé avec un jeton admin et un jeton adhérent :

| # | Cas testé | Attendu | Obtenu |
|---|---|---|---|
| 1 | Emprunt alors que stock = 0 | 409 | ✅ 409 |
| 2 | Deux exemplaires du même livre | 409 | ✅ 409 |
| 3 | 4e emprunt en cours | 409 | ✅ 409 |
| 4 | Date de retour | date + 14 jours | ✅ |
| 5 | Stock après emprunt / retour | −1 / +1 | ✅ |
| 6 | `GET /api/emprunts/me` | ses emprunts seulement | ✅ |
| 7 | Route `/api/admin/*` sans jeton | 401 | ✅ 401 |
| 8 | Route `/api/admin/*` avec adhérent | 403 | ✅ 403 |
| 9 | `POST /api/books` ISBN doublon | 422 | ✅ 422 |
| 10 | `POST /api/categories` nom doublon | 422 | ✅ 422 |
| 11 | `POST /api/admin/adherents` email doublon | 422 | ✅ 422 |
| 12 | Champs requis manquants | 400 | ✅ 400 |
| 13 | Livre inexistant | 404 | ✅ 404 |
| 14 | Supprimer un adhérent avec historique | 409 | ✅ 409 |
| 15 | Supprimer un adhérent sans historique | 204 | ✅ 204 |
| 16 | Changer un mot de passe puis se connecter | 200 → 200 | ✅ |
| 17 | Emprunt pour un compte **admin** | 409 | ✅ 409 |
| 18 | Supprimer une catégorie avec des livres | 409 | ✅ 409 |
| 19 | Route inconnue `/api/…` | 404 JSON | ✅ JSON |
| 20 | Mauvaise méthode HTTP | 405 JSON | ✅ JSON |
| 21 | Recherche `q=` par **catégorie** | résultats filtrés | ✅ |
| 22 | Connexion mot de passe incorrect | 401 | ✅ 401 |

### 9.2 Tests d'interface

- Création d'un adhérent depuis le formulaire → **201**, ligne ajoutée.
- Modification d'une fiche → **200**.
- Changement de mot de passe → l'adhérent se connecte avec le nouveau.
- Suppression refusée → message d'erreur 409 affiché dans une `Alert`.
- Alertes de retard navbar + tableau de bord → liens avec filtre.
- Recherche catalogue avec `q=Informatique` → 3 livres de cette catégorie.

### 9.3 Vérification du cahier des charges

- ✅ Les 9 modules du tableau des fonctionnalités.
- ✅ Les 6 règles de gestion.
- ✅ Les 8 codes HTTP (200, 201, 400, 401, 403, 404, 409, 422).
- ✅ Format d'erreur JSON unique.
- ✅ CORS configuré (NelmioCorsBundle).
- ✅ Données de test avec emprunts en retard.
- ✅ `.env` et clés JWT non publiés sur GitHub.
- ✅ États chargement / liste vide / erreur sur chaque page.
- ✅ Couleurs EMSI et responsive mobile.

---

## 10. Difficultés, solutions et perspectives

### 10.1 Difficultés rencontrées

| Difficulté | Solution retenue |
|---|---|
| **Génération des clés JWT sous Windows** (OpenSSL/XAMPP) | Génération manuelle avec l'OpenSSL fourni par Git, `JWT_PASSPHRASE` laissé vide, `.pem` ajoutés au `.gitignore`. |
| **`statut` stocké** risque de devenir faux | Statut **calculé à la lecture** (`getStatut()`), jamais stocké. |
| **Erreurs 403/404 renvoyées en HTML** par le framework | `JsonErrorSubscriber` convertit toute exception sous `/api` en `{"error": …}`. |
| **Recherche qui ignorait la catégorie** | Filtre texte étendu à `nom de catégorie` (CdC, ligne 45). |
| **Concurrence sur le dernier exemplaire** | Le contrôle du stock et le décrément sont faits dans le **même `EmpruntService`**, suivis d'un seul `flush()` (une seule écriture) : `if ($stock <= 0)` lève une exception avant toute modification. |
| **`COUNT` des emprunts en cours** | Comptage par `findBy(['user' => …, 'dateRetourEffective' => null])` dans le service, sans boucle PHP ni aller-retour supplémentaire. |
| **Token perdu au rafraîchissement** | Stockage `localStorage` + intercepteur Axios qui reconstruit le `Authorization`. |

### 10.2 Organisation Git

- Branche principale `main`, chaque membre travaille sur `dev-imad`,
  `dev-anass`, `dev-aymen`.
- Intégration par **Pull Request** avec **relecture croisée**.
- **17 commits** : 12 pour Imad Chibane, 5 pour Aymen Massous.
- Chaque soir : code fusionné sur GitHub (cf. planning).

### 10.3 Planning respecté

| Jour | Tâche | État |
|---|---|---|
| J1 (24/12) | Cadrage, installation, GitHub | ✅ |
| J2 (25/12) | Entités, migrations, JWT, connexion | ✅ |
| J3 (26/12) | Routes protégées, catalogue, CRUD | ✅ |
| J4 (27/12) | EmpruntService, emprunts, retours | ✅ |
| J5 (28/12) | Contrôle des accès, couleurs, mobile, stats | ✅ |
| J6 (29/12) | Tests, README, captures, rapport | ✅ |
| 30/12 | Marge + répétition de la démonstration | En cours |

### 10.4 Perspectives

- **Réservation d'un livre** (avec file d'attente) — non exigé au CdC.
- **Envoi d'email** automatique de rappel avant la date de retour.
- **Export PDF** des emprunts en retard.
- **Tests automatisés** (PHPUnit / Jest) pour figer les 22 cas de la section 9.
- **Pagination côté serveur** (`?page=`) si le catalogue grossit.
- **Refresh token** pour éviter une reconnexion après 24 h.

---

## Conclusion

L'application répond intégralement au cahier des charges : catalogue
consultable, CRUD complet (livres, catégories, adhérents), emprunts et retours
gérés par un service centralisé qui applique strictement les six règles de
gestion, tableau de bord chiffré, authentification JWT avec deux rôles, et
interface responsive aux couleurs de l'EMSI.

Le point fort du projet est la **centralisation des règles de gestion côté
serveur** : aucune règle n'est laissée au navigateur, et chaque refus renvoie
le bon code HTTP avec un message JSON exploitable par React.

---

### Annexe A — Comptes de test

| Rôle | Email | Mot de passe |
|---|---|---|
| Admin | `admin@biblio.ma` | `Admin123!` |
| Adhérent | `imad@emsi.ma` | `Adherent123!` |
| Adhérent | `anass@emsi.ma` | `Adherent123!` |
| Adhérent | `aymen@emsi.ma` | `Adherent123!` |

### Annexe B — Captures d'écran

#### 1. Catalogue des livres (visiteur non connecté)

![Catalogue des livres](captures/01-catalogue.png)

#### 2. Détail d'un livre

![Détail d'un livre](captures/02-livre-detail.png)

#### 3. Connexion

![Page de connexion](captures/03-login.png)

#### 4. Mes emprunts (adhérent)

![Mes emprunts](captures/04-mes-emprunts.png)

#### 5. Gestion des emprunts (administrateur)

![Gestion des emprunts](captures/05-emprunts-admin.png)

#### 6. Tableau de bord / Statistiques

![Tableau de bord](captures/06-statistiques.png)

#### 7. Gestion des adhérents (administrateur)

![Gestion des adhérents](captures/07-adherents.png)

### Annexe C — Extraits de code (captures)

Les captures ci-dessous montrent le code réel du projet (avec numéros de lignes).

#### 1. Règles de gestion centralisées — `EmpruntService.php`

![EmpruntService.php](captures/code-01-emprunt-service.png)

#### 2. Format d'erreur JSON unifié — `JsonErrorSubscriber.php`

![JsonErrorSubscriber.php](captures/code-02-json-error.png)

#### 3. Statut calculé à la lecture — `Emprunt.php` (`getStatut()`)

![Emprunt.php](captures/code-03-emprunt-entity.png)

#### 4. Emprunt/Retour réservés à l'administrateur — `EmpruntController.php`

![EmpruntController.php](captures/code-04-emprunt-ctrl.png)

#### 5. Recherche titre/auteur/ISBN + catégorie (React) — `Catalogue.jsx`

![Catalogue.jsx](captures/code-05-catalogue-react.png)
