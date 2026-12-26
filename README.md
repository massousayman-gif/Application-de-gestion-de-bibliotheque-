# 📚 Application de gestion de bibliothèque

Projet universitaire — **EMSI (3IIR)** : application complète de gestion de
bibliothèque développée avec **Symfony 7.4** (API REST) et **React** (Vite),
stockage **MySQL/MariaDB**, authentification **JWT**.

> Réalisé par **Imad Chibane** (branche `dev-imad`), en collaboration avec
> Massous Aymen et Anass Rhizal.

## 🌐 Démo en ligne

**https://application-de-gestion-de-bibliotheque-production.up.railway.app**

- Site + API sur une seule origine (build React servi par Symfony)
- Déployé sur **Railway** (Docker : PHP 8.4 + build Vite + MySQL)
- Comptes de test : voir section 3 ci-dessous

---

## 1. Stack technique

| Partie | Technologie |
|---|---|
| Backend | PHP 8.4+, Symfony 7.4, Doctrine ORM + Migrations |
| Sécurité | Symfony Security, Lexik JWT Authentication, NelmioCorsBundle |
| Frontend | React 19 + Vite, React Router, Axios, React-Bootstrap, React Hook Form |
| Base de données | MySQL / MariaDB (XAMPP) |
| Outils | Composer, npm, Git / GitHub, Postman |

---

## 2. Installation

### Prérequis
PHP 8.4+, Composer, Symfony CLI, Node.js 20+, MySQL/MariaDB (XAMPP), Git.

### 1) Backend (Symfony)

```bash
cd backend
composer install

# Base de données (une seule fois)
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n     # données de test

# Clés JWT (une seule fois) — nécessite openssl
php bin/console lexik:jwt:generate-keypair --overwrite
# puis laisser JWT_PASSPHRASE vide dans .env

# Lancer l'API sur http://127.0.0.1:8000
symfony serve --no-tls --port 8000
```

### 2) Frontend (React)

```bash
cd frontend
npm install
npm run dev          # http://localhost:5173
```

L'URL de l'API se configure dans `frontend/.env` :
```
VITE_API_URL=http://127.0.0.1:8000
```

---

## 3. Comptes de test (fixtures)

| Rôle | Email | Mot de passe |
|---|---|---|
| Admin | `admin@biblio.ma` | `Admin123!` |
| Adhérent | `imad@emsi.ma` | `Adherent123!` |
| Adhérent | `anass@emsi.ma` | `Adherent123!` |
| Adhérent | `aymen@emsi.ma` | `Adherent123!` |

---

## 4. Entités et schéma relationnel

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
        int categorie_id FK "nullable"
    }
    USER {
        int id PK
        varchar(180) email UK
        varchar(255) password
        varchar(100) nom
        varchar(100) prenom
        varchar(20) role "ROLE_ADMIN | ROLE_USER"
    }
    EMPRUNT {
        int id PK
        date dateEmprunt
        date dateRetourPrevue "emprunt + 14 jours"
        date dateRetourEffective "NULL = non rendu"
        int user_id FK
        int book_id FK
    }
```

**Remarque :** le `statut` d'un emprunt (`en_cours`, `en_retard`, `retourne`)
**n'est pas stocké** : il est calculé à la lecture par `Emprunt::getStatut()`.

---

## 5. API REST — routes principales

| Méthode | Route | Accès | Description |
|---|---|---|---|
| POST | `/api/login_check` | public | Connexion → `{ token }` |
| GET | `/api/me` | connecté | Profil de l'utilisateur connecté |
| GET | `/api/books` | public | Catalogue (`?q=`, `?categorieId=`) |
| GET | `/api/books/{id}` | connecté | Détail d'un livre |
| POST | `/api/books` | admin | Créer un livre |
| PUT | `/api/books/{id}` | admin | Modifier un livre |
| DELETE | `/api/books/{id}` | admin | Supprimer un livre |
| GET | `/api/categories` | public | Liste des catégories |
| POST | `/api/categories` | admin | Créer une catégorie |
| PUT | `/api/categories/{id}` | admin | Modifier une catégorie |
| DELETE | `/api/categories/{id}` | admin | Supprimer (409 si livres liés) |
| GET | `/api/emprunts/me` | connecté | **Ses** emprunts uniquement (lecture) |
| GET | `/api/admin/emprunts` | admin | Tous les emprunts (`?statut=`) |
| POST | `/api/admin/emprunts` | admin | Enregistrer un emprunt `{ userId, bookId }` |
| PATCH | `/api/admin/emprunts/{id}/retour` | admin | Enregistrer un retour |
| GET | `/api/admin/utilisateurs` | admin | Liste des adhérents |
| GET | `/api/admin/adherents` | admin | Liste des comptes (avec nb d'emprunts) |
| POST | `/api/admin/adherents` | admin | Créer un adhérent (422 email dupliqué) |
| GET | `/api/admin/adherents/{id}` | admin | Fiche d'un adhérent |
| PUT | `/api/admin/adherents/{id}` | admin | Modifier (422 email déjà pris) |
| PATCH | `/api/admin/adherents/{id}/mot-de-passe` | admin | Mot de passe oublié (400 si < 6 car.) |
| DELETE | `/api/admin/adherents/{id}` | admin | Supprimer (409 si historique / soi-même / admin) |
| GET | `/api/admin/statistiques` | admin | Tableau de bord |

### Codes HTTP utilisés

| Code | Signification |
|---|---|
| 200 | OK |
| 201 | Ressource créée |
| 401 | Non authentifié / mot de passe incorrect |
| 403 | Rôle insuffisant (adhérent sur route admin) |
| 404 | Ressource introuvable |
| 409 | Conflit métier (stock épuisé, emprunt interdit, catégorie avec livres) |
| 422 | Validation échouée (ISBN ou nom de catégorie déjà utilisé) |

---

## 6. Règles de gestion

Toutes les règles sont centralisées dans **`backend/src/Service/EmpruntService.php`**
( jamais dans React ) :

1. **Stock** : `quantiteDisponible` **-1** à l'emprunt, **+1** au retour.
2. **Stock épuisé** : emprunt refusé → **409**.
3. **Durée** : `dateRetourPrevue = dateEmprunt + 14 jours`.
4. **Maximum 3 emprunts en cours** par adhérent → le 4e est refusé (**409**).
5. **Deux exemplaires du même livre** refusés → **409**.
6. **Un adhérent ne voit que ses propres emprunts** (`/api/emprunts/me`).

Complément : un livre lié à des emprunts ne peut pas être supprimé (**409**) ;
l'ISBN et le nom de catégorie sont uniques (**422**).

---

## 7. Pages de l'application (React)

| Page | Route | Description |
|---|---|---|
| Catalogue | `/` | Recherche (debounce), filtre catégorie, badges disponibilité, pagination 6/page |
| Détail livre | `/livres/:id` | Fiche du livre (consultation) |
| Connexion | `/login` | Formulaire React Hook Form → stocke le JWT dans `localStorage` |
| Mes emprunts | `/mes-emprunts` | Tableau + statuts (lecture seule) |
| Emprunts | `/admin/emprunts` | Enregistrer un emprunt/retour, filtres (admin) |
| Adhérents | `/admin/adherents` | Créer, modifier, mot de passe oublié, supprimer (admin) |
| Tableau de bord | `/admin/statistiques` | Chiffres clés, top livres, emprunts par catégorie (admin) |
| Catégories | `/admin/categories` | CRUD complet (admin) |
| Nouveau livre | `/admin/livres/nouveau` | Ajout d'un livre (admin) |

L'intercepteur Axios ajoute `Authorization: Bearer <token>` automatiquement et
nettoie le jeton en cas de **401**.

---

## 8. Organisation Git

- Branche principale : `main`
- Chaque membre travaille sur sa propre branche : `dev-imad`, `dev-anass`, `dev-aymen`
- Intégration par **Pull Request** vers `main` avec relecture croisée.

---

## 9. Apparence

Thème aux **couleurs officielles EMSI** (relevées sur emsi.ma) :

- Vert EMSI `#008d36` : boutons, accents, soulignement du logo
- Bleu marine `#003f7c` : barre de navigation et titres

Responsive mobile : navbar repliée (hamburger), cartes empilées,
tableaux défilables horizontalement.
